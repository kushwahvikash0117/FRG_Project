USE nitj_apar;
INSERT INTO Department(dept_name) VALUES
('Electrical Engineering'),('Mechanical Engineering'),('Civil Engineering'),('Mathematics and Computing');

SELECT *
FROM Department;

INSERT INTO Faculty(name,designation,grade,dept_id,email) VALUES
('Aarav Sharma','Professor',NULL,1,'aarav.sharma@example.edu'),
('Dr Meera Kapoor','Associate Professor',NULL,1,'meera.kapoor@example.edu'),
('Dr Rohan Verma','Assistant Professor','Grade-I',1,'rohan.verma@example.edu'),
('Dr Nisha Gupta','Assistant Professor','Grade-II',1,'nisha.gupta@example.edu'),
('Dr Kunal Bansal','Assistant Professor','Grade-III',1,'kunal.bansal@example.edu'),
('Dr Ananya Rao','Professor',NULL,2,'ananya.rao@example.edu'),
('Dr Vivek Saini','Associate Professor',NULL,2,'vivek.saini@example.edu'),
('Dr Pooja Malik','Assistant Professor','Grade-II',2,'pooja.malik@example.edu'),
('Dr Arjun Nair','Professor',NULL,15,'arjun.nair@example.edu'),
('Dr Isha Khanna','Associate Professor',NULL,15,'isha.khanna@example.edu'),
('Dr Mohit Jain','Assistant Professor','Grade-I',15,'mohit.jain@example.edu'),
('Dr Kavita Singh','Professor',NULL,16,'kavita.singh@example.edu'),
('Dr Aditya Joshi','Associate Professor',NULL,16,'aditya.joshi@example.edu'),
('Dr Ritu Yadav','Assistant Professor','Grade-II',16,'ritu.yadav@example.edu'),
('Dr Saurabh Mishra','Professor',NULL,17,'saurabh.mishra@example.edu'),
('Dr Neha Chawla','Associate Professor',NULL,17,'neha.chawla@example.edu'),
('Dr Prateek Shah','Assistant Professor','Grade-I',18,'prateek.shah@example.edu'),
('Dr Simran Kaur','Assistant Professor','Grade-II',18,'simran.kaur@example.edu');

INSERT INTO AppraisalPeriod(start_date,end_date,label) VALUES
('2024-09-01','2025-06-30','2024-25'),('2025-07-01','2026-06-30','2025-26');


-- One illustrative APAR per sample faculty for both periods.
INSERT INTO APAR (
    faculty_id,
    period_id,
    submission_date,
    self_appraisal_remarks,
    future_work_suggestions,
    hod_comments,
    committee_comments,
    external_expert_comments,
    status
)
SELECT
    f.faculty_id,
    1,
    '2025-07-05',
    'Contributed to teaching, student mentoring, research and departmental activities during the appraisal period.',
    'Strengthen interdisciplinary research, improve laboratory infrastructure and develop new teaching resources.',
    'Forwarded for appraisal. Details may be verified against supporting documents.',
    'Illustrative committee remarks: subject to verification.',
    '',
    'Submitted'
FROM Faculty f
WHERE NOT EXISTS (
    SELECT 1
    FROM APAR a
    WHERE a.faculty_id = f.faculty_id
      AND a.period_id = 1
);

INSERT INTO APAR (
    faculty_id,
    period_id,
    submission_date,
    self_appraisal_remarks,
    future_work_suggestions,
    hod_comments,
    committee_comments,
    external_expert_comments,
    status
)
SELECT
    f.faculty_id,
    2,
    '2026-07-05',
    'Contributed to teaching, student mentoring, research and departmental activities during the appraisal period.',
    'Strengthen interdisciplinary research, improve laboratory infrastructure and develop new teaching resources.',
    'Forwarded for appraisal. Details may be verified against supporting documents.',
    'Illustrative committee remarks: subject to verification.',
    '',
    'Submitted'
FROM Faculty f
WHERE NOT EXISTS (
    SELECT 1
    FROM APAR a
    WHERE a.faculty_id = f.faculty_id
      AND a.period_id = 2
);

INSERT INTO TeachingEngagement(apar_id,semester_type,program_level,batch_year,course_code,course_title,course_category,num_students,lecture_hours,tutorial_hours,practical_hours,student_feedback_score,delivery_mode,shared_percentage,years_offered_continuously)
SELECT apar_id,'Odd','UG','III','CS-301','Database Management Systems','Core',62,3,0,2,8.4,'Sole',100,2
FROM APAR WHERE period_id=1;
INSERT INTO TeachingEngagement(apar_id,semester_type,program_level,batch_year,course_code,course_title,course_category,num_students,lecture_hours,tutorial_hours,practical_hours,student_feedback_score,delivery_mode,shared_percentage,years_offered_continuously)
SELECT apar_id,'Even','PG',NULL,'CS-542','Advanced Computing','Elective',28,3,1,0,8.7,'Sole',100,1
FROM APAR WHERE period_id=1;

INSERT INTO TeachingInnovation(apar_id,innovation_type,description)
SELECT apar_id,'Teaching_Innovation','Integrated case studies, formative quizzes and active-learning exercises were introduced.'
FROM APAR WHERE period_id=1;
INSERT INTO ProjectSupervision(apar_id,level,project_title,num_groups,other_supervisor_name)
SELECT apar_id,'BTech','Applied Research and Systems Project',2,'Dr Co-Supervisor'
FROM APAR WHERE period_id=1;
INSERT INTO ProjectGroupStudent(project_sup_id,student_name,roll_no)
SELECT project_sup_id,'Sample Student A','2210001' FROM ProjectSupervision;
INSERT INTO PhDSupervision(apar_id,student_name,registration_year,registration_status,research_area,sci_pub_count,scopus_pub_count,current_status)
SELECT apar_id,'Research Scholar A',2023,'Full_Time_Stipend','Artificial Intelligence and Data Systems',1,2,'Comprehensive_Done'
FROM APAR WHERE period_id=1;
INSERT INTO JournalPublication(apar_id,publication_type,paper_citation,quartile,publication_date,url_doi)
SELECT apar_id,'Regular','A sample research article in an indexed journal. Authors, title, journal, volume and pages to be replaced with verified details.','Q2','2025-02-10','https://doi.org/10.0000/example'
FROM APAR WHERE period_id=1;
INSERT INTO ConferencePublication(apar_id,paper_citation,conference_scope,publication_date)
SELECT apar_id,'A sample conference publication; replace with verified citation.','International','2025-03-12'
FROM APAR WHERE period_id=1;
INSERT INTO BookPublication(apar_id,pub_type,title,author_editor_names,publisher_name,publisher_country,publication_year,scopus_indexed)
SELECT apar_id,'Book_Chapter','Sample Book Chapter','Faculty Author','Academic Press','India',2025,0
FROM APAR WHERE period_id=1;
INSERT INTO InternationalActivity(apar_id,activity_type,description)
SELECT apar_id,'Collaborative_Project','Illustrative international collaboration activity.'
FROM APAR WHERE period_id=1;
INSERT INTO SponsoredProject(apar_id,title,funding_agency,financial_outlay,submission_date,pi_name,pi_institute,status,fund_received_by_nitj,fund_received_amount)
SELECT apar_id,'Sample Sponsored Research Proposal','Government Funding Agency',1250000,'2025-04-10','Faculty PI','NIT Jalandhar','Ongoing',1,500000
FROM APAR WHERE period_id=1;
INSERT INTO ConsultancyProject(apar_id,title,agency,amount,start_date,end_date,status)
SELECT apar_id,'Sample Consultancy Assignment','Industry Partner',75000,'2025-01-01','2025-05-31','Completed'
FROM APAR WHERE period_id=1;
INSERT INTO IPR(apar_id,ipr_type,title,filing_date,publication_date,applicant_name,inventors)
SELECT apar_id,'Patent','Illustrative Patent Title','2025-02-20','2025-03-07','NIT Jalandhar','Faculty Inventor'
FROM APAR WHERE period_id=1;
INSERT INTO Startup(apar_id,startup_name,incubation_place,registration_date,owner_founder_names,annual_income)
SELECT apar_id,'Sample Innovation Venture','TBI NITJ','2025-01-15','Faculty Founder',100000
FROM APAR WHERE period_id=1;
INSERT INTO Internship(apar_id,student_name,qualification,affiliation_institute,is_internal_nitj,project_title,start_date,end_date)
SELECT apar_id,'Intern Student','BTech','NIT Jalandhar',1,'Applied Computing Internship','2025-05-01','2025-06-15'
FROM APAR WHERE period_id=1;
INSERT INTO IndustrySponsoredLab(apar_id,industry_name,fund_received,equipment_installed,place_installed)
SELECT apar_id,'Industry Partner',250000,'Computing and measurement equipment','Department Laboratory'
FROM APAR WHERE period_id=1;
INSERT INTO EventOrganized(apar_id,scope,role,event_name,sponsor,start_date,end_date,duration_days,num_participants)
SELECT apar_id,'National','Coordinator','National Faculty Development Programme','Institute','2025-02-10','2025-02-14',5,85
FROM APAR WHERE period_id=1;
INSERT INTO MOOC_Course(apar_id,course_name,role,completion_certificate)
SELECT apar_id,'Advanced Data Science','Attended',1 FROM APAR WHERE period_id=1;
INSERT INTO GuestLecture(apar_id,lecture_title,lecture_date,place,programme_name,other_info)
SELECT apar_id,'Emerging Trends in Computing','2025-03-05','NIT Jalandhar','Department Seminar','Invited lecture'
FROM APAR WHERE period_id=1;
INSERT INTO OutsideVisit(apar_id,institute_visited,purpose,start_date,end_date,approved_financed_by)
SELECT apar_id,'Partner Institute','Academic collaboration','2025-04-02','2025-04-03','Institute'
FROM APAR WHERE period_id=1;
INSERT INTO ExtensionTask(apar_id,task_description)
SELECT apar_id,'Peer review, academic committee contribution and student mentoring.'
FROM APAR WHERE period_id=1;
INSERT INTO ManagementRole(apar_id,level,role_title,description)
SELECT apar_id,'Department','Department Activity Coordinator','Coordinated academic and departmental activities.'
FROM APAR WHERE period_id=1;
INSERT INTO MarksSummary(apar_id,component_name,max_marks,marks_claimed,marks_awarded)
SELECT apar_id,'INSTRUCTIONAL ELEMENT',25,20,NULL FROM APAR WHERE period_id=1;
INSERT INTO MarksSummary(apar_id,component_name,max_marks,marks_claimed,marks_awarded)
SELECT apar_id,'RESEARCH PAPERS/PUBLICATIONS',40,12,NULL FROM APAR WHERE period_id=1;
INSERT INTO MarksSummary(apar_id,component_name,max_marks,marks_claimed,marks_awarded)
SELECT apar_id,'SPONSORED R&D, CONSULTANCY & EXTENSION ELEMENTS',14,8,NULL FROM APAR WHERE period_id=1;
INSERT INTO MarksSummary(apar_id,component_name,max_marks,marks_claimed,marks_awarded)
SELECT apar_id,'ORGANIZATION / PARTICIPATION / EXTENSION WORKS',13,7,NULL FROM APAR WHERE period_id=1;
INSERT INTO MarksSummary(apar_id,component_name,max_marks,marks_claimed,marks_awarded)
SELECT apar_id,'MANAGEMENT & INSTITUTIONAL DEVELOPMENT',8,4,NULL FROM APAR WHERE period_id=1;
