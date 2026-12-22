
# APAR Faculty Report Portal (PHP + MySQL)

A web-based Faculty Performance Appraisal Report (APAR) management system developed for Dr. B. R. Ambedkar National Institute of Technology, Jalandhar.

The application allows users to select a department, faculty member, and appraisal period to generate an APAR report using records stored in a MySQL database. Reports can be viewed in the browser and exported as PDF or LaTeX source.

## Features

- PHP 8.1+ application with MySQL database integration.
- Department-wise faculty selection.
- Appraisal period selection.
- Dynamic faculty dropdown based on the selected department.
- APAR report generation using database records.
- Structured report preview covering Sections I–IX.
- PDF export using Dompdf.
- Editable LaTeX (`.tex`) source export.
- Normalized MySQL database based on the supplied APAR 3NF schema.
- Support for teaching, research, publications, sponsored projects, IPR, events, institutional activities, and appraisal marks.

## Database Structure

The database is organized into master tables and related APAR data tables.

Major tables include:

- `Department`
- `Faculty`
- `AppraisalPeriod`
- `APAR`
- `TeachingEngagement`
- `TeachingInnovation`
- `ProjectSupervision`
- `ProjectGroupStudent`
- `PhDSupervision`
- `JournalPublication`
- `ConferencePublication`
- `BookPublication`
- `InternationalActivity`
- `SponsoredProject`
- `ConsultancyProject`
- `IPR`
- `Startup`
- `Internship`
- `IndustrySponsoredLab`
- `EventOrganized`
- `MOOC_Course`
- `GuestLecture`
- `OutsideVisit`
- `ExtensionTask`
- `ManagementRole`
- `MarksSummary`

The schema maintains relationships using primary keys and foreign keys to keep faculty, appraisal periods, and report data connected.

## Requirements

- PHP 8.1 or higher
- MySQL 8.0 or higher
- Composer
- PHP extensions:
  - `pdo_mysql`
  - `mbstring`
  - `dom`
  - `gd`
  - `zip`

## Installation and Setup

### 1. Create the Database

Create the database in MySQL:

```sql
CREATE DATABASE nitj_apar
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;
```

### 2. Import the Database Schema

Import the schema file:

```bash
mysql -u root -p nitj_apar < database/schema.sql
```

Alternatively, open MySQL Workbench, select the `nitj_apar` database, and execute the contents of `database/schema.sql`.

### 3. Configure Database Credentials

Open:

```text
config/config.php
```

Update the database connection details according to your MySQL configuration.

The application supports the following environment variables:

```text
APAR_DB_HOST
APAR_DB_PORT
APAR_DB_NAME
APAR_DB_USER
APAR_DB_PASS
```

Default database name:

```text
nitj_apar
```

### 4. Install Dependencies

From the project root directory, run:

```bash
composer install
```

This installs the required PHP dependencies, including Dompdf for PDF generation.

### 5. Start the Application

Run the PHP development server:

```bash
php -S localhost:8000 -t public
```

### 6. Open the Portal

Visit:

[http://localhost:8000](http://localhost:8000)

## Current Database Setup

The database has been configured with the following records for the current APAR implementation:

- Department ID `1` is used for the Computer Science and Engineering department.
- Faculty ID `21` belongs to Dr. Sumit Kumar.
- Designation: Assistant Professor.
- Grade: Grade-II.
- Appraisal Period ID `1` corresponds to 1 September 2024 – 30 June 2025.

The APAR data for Dr. Sumit Kumar is being populated using the supplied faculty appraisal document. Only information available in the source document should be entered; blank fields are not filled with assumed information.

## Application Workflow

1. Select a department.
2. Select a faculty member from the department-wise list.
3. Select the required appraisal period.
4. Generate the APAR report.
5. Review the report in the browser.
6. Download the report as PDF or LaTeX source.

## Report Export

### PDF

The application uses **Dompdf** to generate downloadable PDF reports from the report rendering.

### LaTeX

The application generates an editable `.tex` file containing the APAR report structure and data.

The LaTeX source can be compiled independently using a LaTeX distribution such as:

- TeX Live
- MiKTeX

## Project Structure

```text
APAR_Faculty_Report_Portal/
│
├── config/
│   └── config.php
│
├── database/
│   └── schema.sql
│
├── public/
│   ├── index.php
│   └── style.css
│
├── src/
│   ├── Database.php
│   ├── AparRepository.php
│   └── ReportRenderer.php
│
├── composer.json
├── composer.lock
└── README.md
```

## Important Notes

- The application uses PHP and MySQL as its core technology stack.
- Dompdf is used for PDF generation.
- Faculty and appraisal records should be entered only after verification against authorized institutional documents.
- The database schema supports the APAR sections and their associated records.
- Exact page-wise formatting, typography, and pagination may require further refinement against the institution's approved APAR document.
- The PHP built-in development server is intended for local testing. Production deployment should use an appropriately configured web server and secure database credentials.

## Development Status

The portal currently supports database connectivity, department-wise faculty selection, appraisal period selection, report rendering, and PDF/LaTeX export.

Database population and validation of faculty-specific APAR records are ongoing.
