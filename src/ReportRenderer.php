<?php
declare(strict_types=1);
namespace APAR;

final class ReportRenderer
{
    private function e(mixed $value): string
    {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private function display(array $row, string $key, string $fallback = '—'): string
    {
        $value = $row[$key] ?? null;
        if ($value === null || $value === '') return $fallback;
        if (is_bool($value)) return $value ? 'Yes' : 'No';
        return (string)$value;
    }

    private function dateValue(array $row, string $key): string
    {
        $value = $row[$key] ?? null;
        if (!$value) return '—';
        $time = strtotime((string)$value);
        return $time ? date('d/m/Y', $time) : (string)$value;
    }

    private function table(array $rows, array $columns): string
    {
        $html = '<div class="table-wrap"><table><thead><tr>';
        foreach ($columns as $heading => $_field) $html .= '<th>' . $this->e($heading) . '</th>';
        $html .= '</tr></thead><tbody>';
        if (!$rows) {
            $html .= '<tr><td class="empty" colspan="' . count($columns) . '">No information reported.</td></tr>';
        } else {
            foreach (array_values($rows) as $index => $row) {
                $html .= '<tr>';
                foreach ($columns as $field) {
                    $value = is_callable($field) ? $field($row, $index + 1) : $this->display($row, $field);
                    $html .= '<td>' . nl2br($this->e($value), false) . '</td>';
                }
                $html .= '</tr>';
            }
        }
        return $html . '</tbody></table></div>';
    }

    private function subsection(string $title, array $rows, array $columns, string $note = ''): string
    {
        $html = '<h4>' . $this->e($title) . '</h4>';
        if ($note !== '') $html .= '<p class="form-note">' . $this->e($note) . '</p>';
        return $html . $this->table($rows, $columns);
    }

    private function by(array $rows, string $field, string $value): array
    {
        return array_values(array_filter($rows, static fn($r) => (string)($r[$field] ?? '') === $value));
    }

    public function html(array $a): string
    {
        $designation = trim((string)($a['designation'] ?? '') . (!empty($a['grade']) ? ' (' . $a['grade'] . ')' : ''));
        $html = '<article class="report apar-form">';
        $html .= '<header class="form-header">'
            . '<h1>DR B R AMBEDKAR NATIONAL INSTITUTE OF TECHNOLOGY JALANDHAR</h1>'
            . '<h2>Faculty Performance Appraisal Performa (APAR)</h2>'
            . '<p><strong>Appraisal Period: ' . $this->e($a['period_label'] ?? '') . '</strong></p>'
            . '<p><strong>Note:</strong> Please mention each and every information only for the appraisal period. (Attach additional sheet, if necessary)</p>'
            . '</header>';

        $html .= '<h4>Faculty Details</h4>' . $this->table([[
            'name' => $a['faculty_name'] ?? '', 'designation' => $designation,
            'department' => $a['dept_name'] ?? '', 'joint' => $a['joint_dept_name'] ?? '—',
            'status' => $a['status'] ?? ''
        ]], [
            'Name' => 'name', 'Designation' => 'designation', 'Department' => 'department',
            'Joint Department' => 'joint', 'Status' => 'status'
        ]);

        // I. Instructional element
        $html .= '<section><h3>I. INSTRUCTIONAL ELEMENT [Max marks: 25]</h3>';
        $html .= '<p class="form-note">[Max marks: 14 for both semesters. Distribution of mark: 02 mark @ 01 hour Lecture / Tutorial class and 0.5 marks @ 01 hour Practical class / Conduct of Seminar. At least one UG Subject per semester is compulsory for a faculty member.]</p>';
        $teachingColumns = [
            'Level' => fn($r) => $r['batch_year'] ?: '—',
            'Course No. & Title' => fn($r) => trim(($r['course_code'] ?? '') . "\n" . ($r['course_title'] ?? '')),
            'Core / Elective' => 'course_category', 'No. of Students' => 'num_students',
            'L' => 'lecture_hours', 'T' => 'tutorial_hours', 'P' => 'practical_hours',
            'Student Feedback' => fn($r) => trim(($r['student_feedback_score'] ?? '') . (!empty($r['student_feedback_remarks']) ? ' ' . $r['student_feedback_remarks'] : '')),
            'Sole / Shared (%age)' => fn($r) => trim(($r['delivery_mode'] ?? '') . (!empty($r['shared_percentage']) ? ' (' . number_format((float)$r['shared_percentage'], 2) . '%)' : '')),
            'Offering years' => 'years_offered_continuously'
        ];
        $html .= $this->subsection('Odd Semester (September to December)', $this->by($a['teaching'] ?? [], 'semester_type', 'Odd'), $teachingColumns);
        $html .= $this->subsection('Even Semester (January to June)', $this->by($a['teaching'] ?? [], 'semester_type', 'Even'), $teachingColumns);

        $innovation = $a['innovations'] ?? [];
        $html .= $this->subsection('Innovations in teaching (during the reported period)', $this->by($innovation, 'innovation_type', 'Teaching_Innovation'), ['Type' => 'innovation_type', 'Description' => 'description']);
        $labsAndExperiments = array_values(array_filter($innovation, static fn($r) => in_array($r['innovation_type'] ?? '', ['New_Lab', 'New_Experiment'], true)));
        $html .= $this->subsection('Details of new laboratory / new experiment developed', $labsAndExperiments, ['Type' => 'innovation_type', 'Description' => 'description']);
        $instructional = array_values(array_filter($innovation, static fn($r) => in_array($r['innovation_type'] ?? '', ['Other_Instructional_Task', 'Instructional_Resource'], true)));
        $html .= $this->subsection('Other instructional tasks / instructional resources', $instructional, ['Type' => 'innovation_type', 'Description' => 'description']);
        $html .= $this->subsection('Project and Thesis (Dissertation) Supervision [Max marks: 8]', $a['projects'] ?? [], [
            'Level' => 'level', 'Title of Project / Thesis / Dissertation' => 'project_title',
            'No. of groups / projects' => 'num_groups', 'Names / Roll Nos. of Students' => 'students',
            'Other supervisor(s)' => 'other_supervisor_name', 'External supervisor(s)' => 'external_supervisor_name'
        ]);
        $html .= '</section>';

        // II. Research guidance and publications
        $html .= '<section><h3>II. RESEARCH GUIDANCE / RESEARCH PUBLICATIONS etc. [Max. marks: 40]</h3>';
        $html .= '<p class="form-note">Research guidance / research papers having date of obtaining degree / publication after the appraisal period should not be included. In case of involvement of NITJ student, provide the name and Roll number.</p>';
        $html .= $this->subsection('(a) Ph.D Research Supervision [Max. marks: 10]', $a['phd'] ?? [], [
            'S. No.' => fn($r, $i) => $i, 'Name of Student' => 'student_name',
            'Registration Year and Status' => fn($r) => trim(($r['registration_year'] ?? '') . "\n" . ($r['registration_status'] ?? '')),
            'Area of research / Title of thesis' => 'research_area',
            'Other supervisor(s), department & institute' => fn($r) => trim(($r['other_supervisor_name'] ?? '') . ' ' . ($r['other_supervisor_dept_inst'] ?? '')),
            'SCI publications' => 'sci_pub_count', 'Scopus publications' => 'scopus_pub_count',
            'Current status' => 'current_status', 'Date of status' => fn($r) => $this->dateValue($r, 'status_date')
        ], '[Ph.D pursuing/submitted: 02 marks per Ph.D student till 05 years of registration. Ph.D Awarded: 04 marks per Ph.D awarded after 3 years of registration.]');

        $journalColumns = [
            'S. No.' => fn($r, $i) => $i, 'Details of paper (authors, title, journal, volume, year, pages)' => 'paper_citation',
            'Quartile' => 'quartile', 'Date of publication' => fn($r) => $this->dateValue($r, 'publication_date'),
            'NITJ student name' => 'nitj_student_name', 'Roll no.' => 'nitj_student_roll', 'URL / DOI' => 'url_doi'
        ];
        $html .= $this->subsection('(b) Refereed indexed journal papers in quartiles (Published during the appraisal period)', $this->by($a['journals'] ?? [], 'publication_type', 'Regular'), $journalColumns, '[04 marks for Q1, 03 for Q2, 02 for Q3, 01 for Q4 / eligible Scopus journal publication.]');
        $html .= $this->subsection('(c) Refereed journal papers with foreign researchers indexed in WOS quartiles', $this->by($a['journals'] ?? [], 'publication_type', 'Foreign_Collaboration'), $journalColumns, '[Not mentioned anywhere above. Claim only papers published during the appraisal period.]');
        $html .= $this->subsection('(d) Refereed Conference Research Papers (Published during the appraisal period) [Max marks: 05]', $a['conferences'] ?? [], [
            'S. No.' => fn($r, $i) => $i, 'Details of paper' => 'paper_citation', 'Indexed with' => 'conference_scope',
            'Date of publication' => fn($r) => $this->dateValue($r, 'publication_date'),
            'NITJ student name' => 'nitj_student_name', 'Roll no.' => 'nitj_student_roll', 'URL / DOI' => 'url_doi'
        ]);

        foreach ([
            'Text book authored [Max marks: 12]' => 'Textbook_Authored',
            'Book edited [Max marks: 8]' => 'Book_Edited',
            'Book chapter authored [Max marks: 4]' => 'Book_Chapter'
        ] as $title => $type) {
            $html .= $this->subsection($title, $this->by($a['books'] ?? [], 'pub_type', $type), [
                'Sr. no.' => fn($r, $i) => $i, 'Title / Chapter' => 'title', 'Author(s) / Editor(s)' => 'author_editor_names',
                'Book name' => 'book_name', 'Start-end page no.' => fn($r) => trim(($r['start_page'] ?? '') . ' - ' . ($r['end_page'] ?? '')),
                'Publisher name & country' => fn($r) => trim(($r['publisher_name'] ?? '') . ' ' . ($r['publisher_country'] ?? '')),
                'ISBN No. & Year' => fn($r) => trim(($r['isbn_no'] ?? '') . ' ' . ($r['publication_year'] ?? '')),
                'Scopus indexed' => fn($r) => !empty($r['scopus_indexed']) ? 'Yes' : 'No', 'URL / DOI' => 'url_doi'
            ]);
        }
        foreach ([
            'Detail of International collaborative projects' => 'Collaborative_Project',
            'Detail of International student exchange fellowship obtained' => 'Student_Exchange_Fellowship',
            'Detail of participation in faculty exchange programmes' => 'Faculty_Exchange'
        ] as $title => $type) {
            $html .= $this->subsection($title, $this->by($a['international'] ?? [], 'activity_type', $type), ['Details' => 'description']);
        }
        $html .= '</section>';

        // III. Sponsored R&D, consultancy and extension
        $html .= '<section><h3>III. SPONSORED R &amp; D, CONSULTANCY &amp; EXTENSION ELEMENTS [Max. marks: 14]</h3>';
        $html .= $this->subsection('(a) Sponsored Research Projects from any Govt. agency / Industry / Institute [Max 8 marks]', $a['sponsored'] ?? [], [
            'S. No.' => fn($r, $i) => $i, 'Title of Project' => 'title', 'Funding Agency' => 'funding_agency',
            'Financial Outlay' => 'financial_outlay', 'Submission date' => fn($r) => $this->dateValue($r, 'submission_date'),
            'Start date' => fn($r) => $this->dateValue($r, 'start_date'), 'End date' => fn($r) => $this->dateValue($r, 'end_date'),
            'Name of PI and other investigators' => fn($r) => trim(($r['pi_name'] ?? '') . ' ' . ($r['co_investigators'] ?? '')),
            'PI Institute name' => 'pi_institute', 'Status' => 'status',
            'Did NITJ receive funds? Amount' => fn($r) => (!empty($r['fund_received_by_nitj']) ? 'Yes: ' : 'No') . ($r['fund_received_amount'] ?? '')
        ]);
        $html .= $this->subsection('(b) Consultancy Projects [Max 06 marks]', $a['consultancy'] ?? [], [
            'S. No.' => fn($r, $i) => $i, 'Title of Project' => 'title', 'Funding Agency' => 'agency',
            'Financial Outlay' => 'amount', 'Year of start & total period' => fn($r) => trim(($r['start_date'] ?? '') . ' to ' . ($r['end_date'] ?? '')), 'Status' => 'status'
        ]);
        $html .= $this->subsection('(c) IPR and Technology Transfer [Max marks: 6]', $a['ipr'] ?? [], [
            'S. No.' => fn($r, $i) => $i, 'Title of IPR' => 'title', 'Date of registration / filing' => fn($r) => $this->dateValue($r, 'filing_date'),
            'Date of publication' => fn($r) => $this->dateValue($r, 'publication_date'), 'Date of grant' => fn($r) => $this->dateValue($r, 'grant_date'),
            'Name of Applicant' => 'applicant_name', 'Name of Inventor(s)' => 'inventors'
        ]);
        $html .= $this->subsection('(d) Startup [Max marks: 4]', $a['startups'] ?? [], [
            'S. No.' => fn($r, $i) => $i, 'Name of startup' => 'startup_name', 'Place of incubation' => 'incubation_place',
            'Date of registration' => fn($r) => $this->dateValue($r, 'registration_date'), 'Owner(s) / Founder(s)' => 'owner_founder_names',
            'Annual Income (INR)' => 'annual_income', 'PAN no.' => 'pan_no'
        ]);
        $html .= $this->subsection('(e) Internships offered during the appraisal period [Max marks: 02]', $a['internships'] ?? [], [
            'S. No.' => fn($r, $i) => $i, 'Name of registered student' => 'student_name', 'Qualification' => 'qualification',
            'Affiliation of student' => 'affiliation_institute', 'Title of project during training' => 'project_title',
            'Start date' => fn($r) => $this->dateValue($r, 'start_date'), 'End date' => fn($r) => $this->dateValue($r, 'end_date')
        ]);
        $html .= $this->subsection('(f) Setting-up of industry sponsored laboratory in the Institute [Max marks: 04]', $a['labs'] ?? [], [
            'S. No.' => fn($r, $i) => $i, 'Name of industry' => 'industry_name', 'Fund received in Institute account' => 'fund_received',
            'Name of equipment installed' => 'equipment_installed', 'Place of equipment installed' => 'place_installed'
        ]);
        $html .= '</section>';

        // IV. Organization, participation and extension
        $html .= '<section><h3>IV. ORGANIZATION/PARTICIPATION OF COURSES/CONFERENCES/SEMINAR/WORKSHOP AND OTHER EXTENSION WORKS [Max. marks: 13]</h3>';
        $html .= $this->subsection('(a) Organization of Courses / Conferences [Max marks: 6]', $a['events'] ?? [], [
            'National / International' => 'scope', 'Your role' => 'role', 'Name of event' => 'event_name', 'Sponsored by' => 'sponsor',
            'Start date' => fn($r) => $this->dateValue($r, 'start_date'), 'End date' => fn($r) => $this->dateValue($r, 'end_date'),
            'Duration' => 'duration_days', 'No. of participants' => 'num_participants'
        ]);
        $html .= $this->subsection('(b) Continuing Education / QIP Short Term Lectures / Special Lectures [Max marks: 03]', $a['lectures'] ?? [], [
            'S. No.' => fn($r, $i) => $i, 'Title of Lecture / Lecture Series' => 'lecture_title',
            'Date' => fn($r) => $this->dateValue($r, 'lecture_date'),
            'Place and Programme' => fn($r) => trim(($r['place'] ?? '') . ' ' . ($r['programme_name'] ?? '')), 'Other relevant information' => 'other_info'
        ]);
        $html .= $this->subsection('(c) MOOC / NPTEL / online courses like Coursera [Max. marks: 6]', $a['moocs'] ?? [], [
            'Course name' => 'course_name', 'Role' => 'role', 'Completion certificate' => fn($r) => !empty($r['completion_certificate']) ? 'Yes' : 'No'
        ]);
        $html .= $this->subsection('(d) Visit to Outside Institute for any academic activity [Max 03 marks]', $a['visits'] ?? [], [
            'Institute / Organization visited' => 'institute_visited', 'Purpose of visit' => 'purpose',
            'Start date' => fn($r) => $this->dateValue($r, 'start_date'), 'End date' => fn($r) => $this->dateValue($r, 'end_date'),
            'Approved / financed by Institute or project' => 'approved_financed_by'
        ]);
        $html .= $this->subsection('(e) Other Extension Tasks [Maximum 05 marks]', $a['extensions'] ?? [], ['Details of activity / task' => 'task_description']);
        $html .= '</section>';

        // V. Management
        $html .= '<section><h3>V. MANAGEMENT &amp; INSTITUTIONAL DEVELOPMENT ELEMENTS [Max. marks: 08]</h3>';
        foreach (['Department' => 'Department / Centre’s Level [Maximum 04 marks]', 'Institute' => 'Institute Level [Max 05 marks]', 'Other' => 'Other assignments [Maximum 03 marks]'] as $level => $title) {
            $html .= $this->subsection($title, $this->by($a['management'] ?? [], 'level', $level), ['Role / Assignment' => 'role_title', 'Description' => 'description']);
        }
        $html .= '</section>';

        // VI and VII
        $html .= '<section><h3>VI. SELF APPRAISAL</h3><p>(Comments on the work including particulars of circumstances for not being able to undertake activities in some elements)</p><div class="written-response">' . nl2br($this->e($a['self_appraisal_remarks'] ?? ''), false) . '</div></section>';
        $html .= '<section><h3>VII. COMMENTS / SUGGESTIONS FOR FUTURE WORK</h3><p>(Including difficulties faced, if any, and suggestions for improvement, training, infrastructure etc. for professional growth and for achievement of excellence)</p><div class="written-response">' . nl2br($this->e($a['future_work_suggestions'] ?? ''), false) . '</div></section>';

        // VIII and IX
        $html .= '<section><h3>VIII. MARKS CLAIMED BY FACULTY MEMBER</h3>' . $this->table($a['marks'] ?? [], [
            'S. No.' => fn($r, $i) => $i, 'Component' => 'component_name', 'Max. marks' => 'max_marks', 'Marks claimed' => 'marks_claimed'
        ]) . '<p class="sign">(Signature of faculty member with date) __________________________________________</p></section>';
        $html .= '<section><h3>IX. FORWARDING, APPRAISAL &amp; FOLLOW UP</h3>';
        $html .= '<h4>A) Forwarded by Head of Department / Centre</h4><p>(With comments, if necessary, about the information given)</p><div class="written-response">' . nl2br($this->e($a['hod_comments'] ?? ''), false) . '</div>';
        $html .= '<p class="sign">(Signature of H.O.D. with date) _________________________________________________</p>';
        $html .= '<h4>B) Comments of Appraisal Committee to be communicated to the faculty member</h4>' . $this->table($a['marks'] ?? [], [
            'S. No.' => fn($r, $i) => $i, 'Component' => 'component_name', 'Max. marks' => 'max_marks',
            'Marks claimed' => 'marks_claimed', 'Marks Awarded' => fn($r) => $r['marks_awarded'] ?? '—'
        ]);
        $html .= '<div class="written-response blank-space">' . nl2br($this->e($a['committee_comments'] ?? ''), false) . '</div>';
        $html .= '<p class="sign">(Counter sign of the faculty member with date) _________________________________</p>';
        $html .= '<p class="sign">Signature of Appraisal Committee with date _____________________________________</p>';
        $html .= '<h4>C) Follow up Action</h4><div class="written-response blank-space"></div>';
        $html .= '<h4>D) Comments of external expert(s)</h4><div class="written-response blank-space">' . nl2br($this->e($a['external_expert_comments'] ?? ''), false) . '</div>';
        $html .= '<p class="director">DIRECTOR / DIRECTOR’S NOMINEE</p></section></article>';
        return $html;
    }

    public function latex(array $a): string
    {
        return (new LatexExporter())->render($this->html($a));
    }

    public function pdf(array $a, string $css = ''): string
    {
        return (new PdfExporter())->render($this->html($a), $css);
    }

    public function word(array $a): string
    {
        return (new WordExporter())->render($this->html($a));
    }
}
