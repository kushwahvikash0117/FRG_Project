-- ============================================================
-- APAR (Annual Performance Appraisal Report) — Database Schema
-- Dr B R Ambedkar NIT Jalandhar — Faculty Appraisal System
-- Normalized to 3NF | MySQL
-- ============================================================

CREATE DATABASE nitj_apar
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 1. MASTER / REFERENCE TABLES
-- ------------------------------------------------------------

CREATE TABLE Department (
    dept_id       INT AUTO_INCREMENT PRIMARY KEY,
    dept_name     VARCHAR(100) NOT NULL UNIQUE
);

CREATE TABLE Faculty (
    faculty_id       INT AUTO_INCREMENT PRIMARY KEY,
    name             VARCHAR(100) NOT NULL,
    designation      ENUM('Assistant Professor','Associate Professor','Professor') NOT NULL,
    grade            ENUM('Grade-I','Grade-II','Grade-III') NULL,  -- mainly applies to Assistant Professor
    dept_id          INT NOT NULL,
    email            VARCHAR(100) UNIQUE,
    is_joint_faculty BOOLEAN DEFAULT FALSE,
    joint_dept_id    INT NULL,                -- department where jointly attached (if any)
    FOREIGN KEY (dept_id) REFERENCES Department(dept_id),
    FOREIGN KEY (joint_dept_id) REFERENCES Department(dept_id)
);

CREATE TABLE AppraisalPeriod (
    period_id   INT AUTO_INCREMENT PRIMARY KEY,
    start_date  DATE NOT NULL,
    end_date    DATE NOT NULL,
    label       VARCHAR(50)              -- e.g. '2024-25'
);

-- ------------------------------------------------------------
-- 2. CORE APAR RECORD (one per faculty per appraisal period)
-- ------------------------------------------------------------

CREATE TABLE APAR (
    apar_id                  INT AUTO_INCREMENT PRIMARY KEY,
    faculty_id               INT NOT NULL,
    period_id                INT NOT NULL,
    submission_date          DATE,
    self_appraisal_remarks   TEXT,          -- Section VI
    future_work_suggestions  TEXT,          -- Section VII
    hod_comments             TEXT,          -- Section IX-A
    hod_signed_date          DATE,
    committee_comments       TEXT,          -- Section IX-B
    external_expert_comments TEXT,          -- Section IX-D
    status                   ENUM('Draft','Submitted','Under Review','Finalized') DEFAULT 'Draft',
    FOREIGN KEY (faculty_id) REFERENCES Faculty(faculty_id),
    FOREIGN KEY (period_id)  REFERENCES AppraisalPeriod(period_id),
    UNIQUE (faculty_id, period_id)
);

-- ------------------------------------------------------------
-- 3. SECTION I — INSTRUCTIONAL ELEMENT
-- ------------------------------------------------------------

CREATE TABLE TeachingEngagement (
    teaching_id             INT AUTO_INCREMENT PRIMARY KEY,
    apar_id                 INT NOT NULL,
    semester_type           ENUM('Odd','Even') NOT NULL,
    program_level           ENUM('UG','PG','PhD') NOT NULL,
    batch_year              VARCHAR(10),              -- e.g. 'I','II','III','VI' (UG year taking the course)
    course_code             VARCHAR(30),
    course_title            VARCHAR(150),
    course_category         ENUM('Core','Elective'),
    num_students            INT,
    lecture_hours           DECIMAL(4,1) DEFAULT 0,   -- L
    tutorial_hours          DECIMAL(4,1) DEFAULT 0,   -- T
    practical_hours         DECIMAL(4,1) DEFAULT 0,   -- P
    student_feedback_score  DECIMAL(5,2),             -- NULL when not applicable
    student_feedback_remarks VARCHAR(150),            -- e.g. 'NA - winter course for branch change students'
    delivery_mode           ENUM('Sole','Shared'),
    shared_percentage       DECIMAL(5,2),
    years_offered_continuously INT DEFAULT 0,
    FOREIGN KEY (apar_id) REFERENCES APAR(apar_id)
);

CREATE TABLE TeachingInnovation (
    innovation_id   INT AUTO_INCREMENT PRIMARY KEY,
    apar_id         INT NOT NULL,
    innovation_type ENUM('Teaching_Innovation','New_Lab','New_Experiment',
                          'Other_Instructional_Task','Instructional_Resource') NOT NULL,
    description     TEXT,
    FOREIGN KEY (apar_id) REFERENCES APAR(apar_id)
);

CREATE TABLE ProjectSupervision (          -- UG/PG project & thesis supervision (Sec I-b)
    project_sup_id        INT AUTO_INCREMENT PRIMARY KEY,
    apar_id               INT NOT NULL,
    level                 ENUM('BTech','MTech_MSc_MBA') NOT NULL,
    project_title         VARCHAR(200),
    num_groups            INT DEFAULT 1,
    other_supervisor_name VARCHAR(100),
    external_supervisor_name VARCHAR(100),
    FOREIGN KEY (apar_id) REFERENCES APAR(apar_id)
);

-- One project group can have multiple students — was wrongly stored as one
-- text blob earlier; split out so each student is its own atomic row (1NF).
CREATE TABLE ProjectGroupStudent (
    student_id      INT AUTO_INCREMENT PRIMARY KEY,
    project_sup_id  INT NOT NULL,
    student_name    VARCHAR(100) NOT NULL,
    roll_no         VARCHAR(30),
    FOREIGN KEY (project_sup_id) REFERENCES ProjectSupervision(project_sup_id)
);

-- ------------------------------------------------------------
-- 4. SECTION II — RESEARCH GUIDANCE / PUBLICATIONS
-- ------------------------------------------------------------

CREATE TABLE PhDSupervision (
    phd_sup_id                INT AUTO_INCREMENT PRIMARY KEY,
    apar_id                   INT NOT NULL,
    student_name              VARCHAR(100) NOT NULL,
    registration_year         YEAR,              -- form column is 'Registration Year AND Status' — year was missing before
    registration_status       ENUM('Full_Time_Stipend','Full_Time_No_Stipend',
                                    'Part_Time','TEQIP','Project'),
    research_area             VARCHAR(200),
    other_supervisor_name     VARCHAR(100),
    other_supervisor_dept_inst VARCHAR(150),
    sci_pub_count             INT DEFAULT 0,
    scopus_pub_count          INT DEFAULT 0,
    current_status            ENUM('Comprehensive_Done','Pre_Submission_Done',
                                    'Thesis_Submitted','Awarded'),
    status_date               DATE,
    FOREIGN KEY (apar_id) REFERENCES APAR(apar_id)
);

CREATE TABLE JournalPublication (
    pub_id             INT AUTO_INCREMENT PRIMARY KEY,
    apar_id            INT NOT NULL,
    publication_type   ENUM('Regular','Foreign_Collaboration') DEFAULT 'Regular',
    paper_citation      TEXT NOT NULL,     -- authors, title, journal, vol, year, pages
    quartile            ENUM('Q1','Q2','Q3','Q4','Non_Indexed'),
    publication_date    DATE,
    nitj_student_name   VARCHAR(100),
    nitj_student_roll   VARCHAR(30),
    url_doi             VARCHAR(255),
    FOREIGN KEY (apar_id) REFERENCES APAR(apar_id)
);

CREATE TABLE ConferencePublication (
    conf_pub_id        INT AUTO_INCREMENT PRIMARY KEY,
    apar_id            INT NOT NULL,
    paper_citation     TEXT NOT NULL,
    conference_scope   ENUM('International','National') NOT NULL,
    publication_date   DATE,
    nitj_student_name  VARCHAR(100),
    nitj_student_roll  VARCHAR(30),
    url_doi            VARCHAR(255),
    FOREIGN KEY (apar_id) REFERENCES APAR(apar_id)
);

CREATE TABLE BookPublication (
    book_id             INT AUTO_INCREMENT PRIMARY KEY,
    apar_id             INT NOT NULL,
    pub_type            ENUM('Textbook_Authored','Book_Edited','Book_Chapter') NOT NULL,
    title               VARCHAR(200) NOT NULL,
    author_editor_names TEXT NOT NULL,
    book_name           VARCHAR(200),      -- only applicable when pub_type = Book_Chapter
    start_page          INT,
    end_page            INT,
    publisher_name      VARCHAR(150),
    publisher_country   VARCHAR(100),
    isbn_no             VARCHAR(30),
    publication_year    YEAR,
    scopus_indexed      BOOLEAN DEFAULT FALSE,
    url_doi             VARCHAR(255),
    FOREIGN KEY (apar_id) REFERENCES APAR(apar_id)
);

CREATE TABLE InternationalActivity (
    activity_id     INT AUTO_INCREMENT PRIMARY KEY,
    apar_id         INT NOT NULL,
    activity_type   ENUM('Collaborative_Project','Student_Exchange_Fellowship',
                          'Faculty_Exchange') NOT NULL,
    description     TEXT,
    FOREIGN KEY (apar_id) REFERENCES APAR(apar_id)
);

-- ------------------------------------------------------------
-- 5. SECTION III — SPONSORED R&D, CONSULTANCY & EXTENSION
-- ------------------------------------------------------------

CREATE TABLE SponsoredProject (
    sponsored_project_id INT AUTO_INCREMENT PRIMARY KEY,
    apar_id              INT NOT NULL,
    title                VARCHAR(200) NOT NULL,
    funding_agency       VARCHAR(150),
    financial_outlay     DECIMAL(12,2),
    submission_date      DATE,
    start_date           DATE,
    end_date             DATE,
    pi_name              VARCHAR(100),
    co_investigators     TEXT,
    pi_institute         VARCHAR(150),
    status               ENUM('Proposal_Submitted','Not_Started','Ongoing','Completed'),
    fund_received_by_nitj BOOLEAN DEFAULT FALSE,
    fund_received_amount DECIMAL(12,2),
    FOREIGN KEY (apar_id) REFERENCES APAR(apar_id)
);

CREATE TABLE ConsultancyProject (
    consultancy_id INT AUTO_INCREMENT PRIMARY KEY,
    apar_id        INT NOT NULL,
    title          VARCHAR(200),
    agency         VARCHAR(150),
    amount         DECIMAL(12,2),
    start_date     DATE,
    end_date       DATE,
    status         ENUM('Ongoing','Completed'),
    FOREIGN KEY (apar_id) REFERENCES APAR(apar_id)
);

CREATE TABLE IPR (
    ipr_id            INT AUTO_INCREMENT PRIMARY KEY,
    apar_id           INT NOT NULL,
    ipr_type          ENUM('Patent','Design','Copyright','Technology_Transfer') NOT NULL,
    title             VARCHAR(200) NOT NULL,
    filing_date       DATE,
    publication_date  DATE,
    grant_date        DATE,
    applicant_name    VARCHAR(150),
    inventors         TEXT,
    FOREIGN KEY (apar_id) REFERENCES APAR(apar_id)
);

CREATE TABLE Startup (
    startup_id          INT AUTO_INCREMENT PRIMARY KEY,
    apar_id             INT NOT NULL,
    startup_name        VARCHAR(150) NOT NULL,
    incubation_place    VARCHAR(150),
    registration_date   DATE,
    owner_founder_names TEXT,
    annual_income       DECIMAL(12,2),
    pan_no              VARCHAR(20),
    FOREIGN KEY (apar_id) REFERENCES APAR(apar_id)
);

CREATE TABLE Internship (
    internship_id INT AUTO_INCREMENT PRIMARY KEY,
    apar_id       INT NOT NULL,
    student_name         VARCHAR(100) NOT NULL,
    qualification        ENUM('BTech','MTech','PhD'),
    affiliation_institute VARCHAR(150),          -- actual institute the student belongs to
    is_internal_nitj      BOOLEAN NOT NULL,      -- drives the 01 vs 02 marks rule
    project_title         VARCHAR(200),
    start_date    DATE,
    end_date      DATE,
    FOREIGN KEY (apar_id) REFERENCES APAR(apar_id)
);

CREATE TABLE IndustrySponsoredLab (
    lab_id               INT AUTO_INCREMENT PRIMARY KEY,
    apar_id              INT NOT NULL,
    industry_name        VARCHAR(150),
    fund_received        DECIMAL(12,2),
    equipment_installed  VARCHAR(200),
    place_installed      VARCHAR(150),
    FOREIGN KEY (apar_id) REFERENCES APAR(apar_id)
);

-- ------------------------------------------------------------
-- 6. SECTION IV — ORGANIZATION/PARTICIPATION & EXTENSION WORK
-- ------------------------------------------------------------

CREATE TABLE EventOrganized (
    event_id        INT AUTO_INCREMENT PRIMARY KEY,
    apar_id         INT NOT NULL,
    scope           ENUM('National','International') NOT NULL,
    role            VARCHAR(100),      -- Convener / Coordinator / etc.
    event_name      VARCHAR(200),
    sponsor         VARCHAR(150),
    start_date      DATE,
    end_date        DATE,
    duration_days   INT,
    num_participants INT,
    FOREIGN KEY (apar_id) REFERENCES APAR(apar_id)
);

CREATE TABLE MOOC_Course (
    mooc_id               INT AUTO_INCREMENT PRIMARY KEY,
    apar_id               INT NOT NULL,
    course_name           VARCHAR(200),
    role                  ENUM('Organized','Attended') NOT NULL,
    completion_certificate BOOLEAN DEFAULT FALSE,
    FOREIGN KEY (apar_id) REFERENCES APAR(apar_id)
);

CREATE TABLE GuestLecture (
    lecture_id      INT AUTO_INCREMENT PRIMARY KEY,
    apar_id         INT NOT NULL,
    lecture_title   VARCHAR(200),
    lecture_date    DATE,
    place           VARCHAR(150),
    programme_name  VARCHAR(150),
    other_info      TEXT,
    FOREIGN KEY (apar_id) REFERENCES APAR(apar_id)
);

CREATE TABLE OutsideVisit (
    visit_id             INT AUTO_INCREMENT PRIMARY KEY,
    apar_id              INT NOT NULL,
    institute_visited    VARCHAR(150) NOT NULL,
    purpose              VARCHAR(250),
    start_date           DATE,
    end_date             DATE,
    approved_financed_by VARCHAR(150),
    FOREIGN KEY (apar_id) REFERENCES APAR(apar_id)
);

CREATE TABLE ExtensionTask (
    task_id          INT AUTO_INCREMENT PRIMARY KEY,
    apar_id          INT NOT NULL,
    task_description TEXT NOT NULL,
    FOREIGN KEY (apar_id) REFERENCES APAR(apar_id)
);

-- ------------------------------------------------------------
-- 7. SECTION V — MANAGEMENT & INSTITUTIONAL DEVELOPMENT
-- ------------------------------------------------------------

CREATE TABLE ManagementRole (
    role_id      INT AUTO_INCREMENT PRIMARY KEY,
    apar_id      INT NOT NULL,
    level        ENUM('Department','Institute','Other') NOT NULL,
    role_title   VARCHAR(150) NOT NULL,   -- Dean / HOD / Warden / Committee member ...
    description  TEXT,
    FOREIGN KEY (apar_id) REFERENCES APAR(apar_id)
);

-- ------------------------------------------------------------
-- 8. SECTION VIII/IX — MARKS SUMMARY
-- ------------------------------------------------------------

CREATE TABLE MarksSummary (
    summary_id      INT AUTO_INCREMENT PRIMARY KEY,
    apar_id         INT NOT NULL,
    component_name  VARCHAR(150) NOT NULL,   -- e.g. INSTRUCTIONAL ELEMENT
    max_marks       DECIMAL(5,2) NOT NULL,
    marks_claimed   DECIMAL(5,2),
    marks_awarded   DECIMAL(5,2),
    FOREIGN KEY (apar_id) REFERENCES APAR(apar_id),
    UNIQUE (apar_id, component_name)
);


