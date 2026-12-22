# APAR Faculty Report Portal (PHP + MySQL)

A PHP 8.1+ application with a MySQL database. Select a department, then a faculty member, then an appraisal period. It renders the APAR in the browser and exports PDF and LaTeX source.

## Included
- MySQL schema based on the supplied APAR 3NF schema (corrected malformed `CREATE TABLE APAR` line).
- 6 sample departments and 18 illustrative faculty records.
- Two appraisal periods and sample APAR records for all 18 faculty.
- Department-dependent faculty dropdown.
- Full report view covering the APAR sections and related data tables.
- Download PDF using Dompdf.
- Download `.tex` LaTeX source.

> The names and academic details in `database/sample_data.sql` are fictional demonstration data. Replace them with authorized, verified records before institutional use.

## Requirements
- PHP 8.1+
- MySQL 8+
- Composer
- PHP extensions: `pdo_mysql`, `mbstring`, `dom`, `gd`, `zip`

## Setup on Windows / Git Bash

1. Create the database and import schema:

```sql
CREATE DATABASE nitj_apar CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Then in Git Bash (from the extracted project folder):

```bash
mysql -u root -p nitj_apar < database/schema.sql
mysql -u root -p nitj_apar < database/sample_data.sql
```

The sample file also contains `USE nitj_apar;`, so you can import it after schema.

2. Configure credentials in `config/config.php` (or set `APAR_DB_HOST`, `APAR_DB_PORT`, `APAR_DB_NAME`, `APAR_DB_USER`, `APAR_DB_PASS` environment variables).

3. Install PHP dependency:

```bash
composer install
```

4. Start the app:

```bash
php -S localhost:8000 -t public
```

5. Open http://localhost:8000

## Workflow
Department → Faculty → Appraisal Period → Generate report → Download PDF / LaTeX.

## Notes
- This project intentionally uses PHP and MySQL only for the application and data store. Dompdf is the PHP library used for PDF rendering.
- LaTeX download produces editable `.tex` source. To compile it independently, use a LaTeX distribution such as TeX Live or MiKTeX.
- The browser report is a structured APAR rendering based on the supplied database fields and reference form. Exact page-for-page typography and pagination may need additional tuning against the institution's final approved DOCX.
