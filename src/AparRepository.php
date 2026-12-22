<?php
declare(strict_types=1);

namespace APAR;

use PDO;

final class AparRepository
{
    public function __construct(private PDO $db) {}

    public function departments(): array
    {
        return $this->db->query(
            "SELECT dept_id, dept_name
             FROM Department
             ORDER BY dept_name"
        )->fetchAll();
    }

    public function faculties(int $deptId): array
    {
        $stmt = $this->db->prepare(
            "SELECT faculty_id, name, designation, grade
             FROM Faculty
             WHERE dept_id = :dept_id
             ORDER BY name"
        );

        $stmt->execute(['dept_id' => $deptId]);
        return $stmt->fetchAll();
    }

    public function periods(): array
    {
        return $this->db->query(
            "SELECT period_id, label, start_date, end_date
             FROM AppraisalPeriod
             ORDER BY start_date DESC"
        )->fetchAll();
    }

    public function report(int $facultyId, int $periodId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT
                a.*,
                f.faculty_id,
                f.name AS faculty_name,
                f.designation,
                f.grade,
                f.email,
                d.dept_name,
                jd.dept_name AS joint_dept_name,
                p.label AS period_label,
                p.start_date AS period_start,
                p.end_date AS period_end
             FROM APAR a
             INNER JOIN Faculty f
                ON f.faculty_id = a.faculty_id
             INNER JOIN Department d
                ON d.dept_id = f.dept_id
             LEFT JOIN Department jd
                ON jd.dept_id = f.joint_dept_id
             INNER JOIN AppraisalPeriod p
                ON p.period_id = a.period_id
             WHERE a.faculty_id = :faculty_id
               AND a.period_id = :period_id
             LIMIT 1"
        );

        $stmt->execute([
            'faculty_id' => $facultyId,
            'period_id'  => $periodId
        ]);

        $apar = $stmt->fetch();

        if (!$apar) {
            return null;
        }

        $aparId = (int)$apar['apar_id'];

        /*
         * Every child query uses the selected APAR ID.
         * This prevents data from another faculty or appraisal
         * period from appearing in the generated report.
         */
        $queries = [
            'teaching' => "
                SELECT *
                FROM TeachingEngagement
                WHERE apar_id = ?
                ORDER BY
                    CASE semester_type
                        WHEN 'Odd' THEN 1
                        WHEN 'Even' THEN 2
                        ELSE 3
                    END,
                    teaching_id
            ",

            'innovations' => "
                SELECT *
                FROM TeachingInnovation
                WHERE apar_id = ?
                ORDER BY innovation_id
            ",

            'projects' => "
                SELECT
                    ps.*,
                    COALESCE(
                        GROUP_CONCAT(
                            CONCAT(
                                pgs.student_name,
                                CASE
                                    WHEN pgs.roll_no IS NOT NULL
                                         AND pgs.roll_no <> ''
                                    THEN CONCAT(' (', pgs.roll_no, ')')
                                    ELSE ''
                                END
                            )
                            ORDER BY pgs.student_id
                            SEPARATOR '; '
                        ),
                        ''
                    ) AS students
                FROM ProjectSupervision ps
                LEFT JOIN ProjectGroupStudent pgs
                    ON pgs.project_sup_id = ps.project_sup_id
                WHERE ps.apar_id = ?
                GROUP BY ps.project_sup_id
                ORDER BY ps.project_sup_id
            ",

            'phd' => "
                SELECT *
                FROM PhDSupervision
                WHERE apar_id = ?
                ORDER BY phd_sup_id
            ",

            'journals' => "
                SELECT *
                FROM JournalPublication
                WHERE apar_id = ?
                ORDER BY publication_date, pub_id
            ",

            'conferences' => "
                SELECT *
                FROM ConferencePublication
                WHERE apar_id = ?
                ORDER BY publication_date, conf_pub_id
            ",

            'books' => "
                SELECT *
                FROM BookPublication
                WHERE apar_id = ?
                ORDER BY publication_year, book_id
            ",

            'international' => "
                SELECT *
                FROM InternationalActivity
                WHERE apar_id = ?
                ORDER BY activity_id
            ",

            'sponsored' => "
                SELECT *
                FROM SponsoredProject
                WHERE apar_id = ?
                ORDER BY sponsored_project_id
            ",

            'consultancy' => "
                SELECT *
                FROM ConsultancyProject
                WHERE apar_id = ?
                ORDER BY consultancy_id
            ",

            'ipr' => "
                SELECT *
                FROM IPR
                WHERE apar_id = ?
                ORDER BY ipr_id
            ",

            'startups' => "
                SELECT *
                FROM Startup
                WHERE apar_id = ?
                ORDER BY startup_id
            ",

            'internships' => "
                SELECT *
                FROM Internship
                WHERE apar_id = ?
                ORDER BY internship_id
            ",

            'labs' => "
                SELECT *
                FROM IndustrySponsoredLab
                WHERE apar_id = ?
                ORDER BY lab_id
            ",

            'events' => "
                SELECT *
                FROM EventOrganized
                WHERE apar_id = ?
                ORDER BY event_id
            ",

            'moocs' => "
                SELECT *
                FROM MOOC_Course
                WHERE apar_id = ?
                ORDER BY mooc_id
            ",

            'lectures' => "
                SELECT *
                FROM GuestLecture
                WHERE apar_id = ?
                ORDER BY lecture_date, lecture_id
            ",

            'visits' => "
                SELECT *
                FROM OutsideVisit
                WHERE apar_id = ?
                ORDER BY start_date, visit_id
            ",

            'extensions' => "
                SELECT *
                FROM ExtensionTask
                WHERE apar_id = ?
                ORDER BY task_id
            ",

            'management' => "
                SELECT *
                FROM ManagementRole
                WHERE apar_id = ?
                ORDER BY
                    FIELD(level, 'Department', 'Institute', 'Other'),
                    role_id
            ",

            'marks' => "
                SELECT *
                FROM MarksSummary
                WHERE apar_id = ?
                ORDER BY summary_id
            "
        ];

        foreach ($queries as $key => $sql) {
            $child = $this->db->prepare($sql);
            $child->execute([$aparId]);
            $apar[$key] = $child->fetchAll();
        }

        /*
         * Helpful diagnostic counts. These can be used to check
         * whether a selected APAR has related records in MySQL.
         */
        $apar['record_counts'] = [];

        foreach ($queries as $key => $_sql) {
            $apar['record_counts'][$key] = count($apar[$key]);
        }

        return $apar;
    }
}