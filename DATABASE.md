# Database design

Database: `scholarmatch_pakistan`. Character set: `utf8mb4`; collation: `utf8mb4_unicode_ci`; engine: InnoDB. PDO uses native prepared statements and throws database exceptions. The application uses Asia/Karachi and sets the connection timezone to `+05:00`.

## Tables

| Table | Purpose / relationships |
| --- | --- |
| `admin_users` | Unique email, password hash, administrator role, active flag, created/updated timestamps. |
| `providers` | Unique provider name, official website and optional local logo. |
| `scholarship_types` | Funding classifications; includes interest-free loan as a distinct category. |
| `education_levels` | Undergraduate, associate degree and postgraduate lookup values. |
| `fields_of_study` | Subject-area lookup. |
| `domiciles` | Province/territory lookup; not a district-level eligibility model. |
| `required_documents` | Reusable document labels. |
| `scholarships` | Programme identity, source/application URLs, descriptions, benefits, numerical/enum eligibility, dates, verification and record status. FK to provider/type and optionally a required institution provider. |
| `scholarship_fields` | Unique scholarship/field pair; FK cascade when a scholarship is deleted. |
| `scholarship_domiciles` | Unique scholarship/domicile pair; cascade on scholarship deletion. |
| `scholarship_education_levels` | Unique scholarship/education pair; cascade on scholarship deletion. |
| `scholarship_documents` | Unique scholarship/document pair; cascade on scholarship deletion. |
| `contact_inquiries` | Name, email, subject, message, read flag and timestamps. |
| `system_settings` | Unique key/value settings for weights and AI enable status. Secrets are not stored here. |
| `ai_request_logs` | Provider, outcome and timestamp. No question, answer or matcher profile. |
| `admin_activity_logs` | Administrator/action/time and optional scholarship reference. Deleted referenced entities become NULL so the audit entry remains. |
| `rate_limits` | Unique hash of endpoint bucket and client/account identity, hit count and expiry. Atomic row locking prevents simultaneous-request bypass. |

Every table has a primary key and created timestamp. Mutable entities also have updated timestamps. Reference/junction tables use unique keys and foreign-key indexes. Useful additional indexes cover scholarship status/dates, verification, featured flag/name, inquiry read state and log/rate-limit dates.

## Relationship diagram

```mermaid
erDiagram
    providers ||--o{ scholarships : provides
    scholarship_types ||--o{ scholarships : classifies
    scholarships ||--o{ scholarship_fields : has
    fields_of_study ||--o{ scholarship_fields : restricts
    scholarships ||--o{ scholarship_domiciles : has
    domiciles ||--o{ scholarship_domiciles : restricts
    scholarships ||--o{ scholarship_education_levels : has
    education_levels ||--o{ scholarship_education_levels : restricts
    scholarships ||--o{ scholarship_documents : requires
    required_documents ||--o{ scholarship_documents : describes
    admin_users ||--o{ admin_activity_logs : performs
    scholarships o|--o{ admin_activity_logs : concerns
```

## Constraints and missing data

Minimum marks are 0–100. CGPA is non-negative and cannot exceed its recorded scale (1–10). Income cannot be negative. Closing cannot precede opening; maximum study year cannot precede minimum year. PHP enforces integer years, URL schemes, selection membership and verified-cycle requirements in addition to SQL constraints.

`NULL` means unknown/unrecorded for numerical limits and dates; zero is a real supplied value. A missing academic measure is never converted to a fabricated grade. Empty eligibility junctions mean **no recorded restriction**. They do not prove that a provider has no additional conditions.

`record_status` controls active versus archived. Open/upcoming/closed/unconfirmed is calculated from dates and verification status, so no scheduled status update is needed. Closing dates are inclusive in Pakistan time. `source_checked_date` records source research; `last_verified_date` records verification of a specific cycle. They must not be confused.

## Import and changes

Import `schema.sql` first, `seed.sql` once afterwards, or use `bin/install.php`. Neither file is a schema migration for an already deployed database. `database/build-seed.php` regenerates the SQL file only; it does not touch an installed database. Preserve source notes when changing seed content. Test fixtures live outside this seed.

The catalogue contains six programmes: Honhaar, Pakistan Bait-ul-Mal Education Assistance, HEC Gilgit-Baltistan, BEEF within Balochistan, NUST Need Based Financial Aid and LUMS NOP. Original record IDs are retained. For an existing installation, run `php bin/restrict-catalogue.php` explicitly to remove all other scholarships. This command saves the affected tables to `storage/catalogue-backup-*.json` before applying the change in a transaction; administrator accounts, inquiries and settings are preserved. MySQL must be running. Do not re-import the seed over an existing installation.

Scholarship writes and relation replacements run in one transaction. Request-rate counters use a transaction and `SELECT ... FOR UPDATE`. A matching request performs reads and holds its profile in memory. Student accounts, CNICs, phone numbers and permanent matcher profiles have no database table.

Back up before structural changes. The dedicated `scholarmatch_pakistan_test` database is for integration testing; scripts refuse mutation tests against a database name without the `_test` suffix.
