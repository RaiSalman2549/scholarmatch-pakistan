# ScholarMatch Pakistan

**AI-Assisted Scholarship Finder and Eligibility Matching System** — a complete Core PHP Final Year Project for Pakistani undergraduate students.

Browse source-backed scholarship programmes, build a private eligibility shortlist, compare opportunities and manage the catalogue through a separate administrator workspace. Runs locally on XAMPP without paid services, Node.js, Composer or a frontend build step.

**New to the project?** Follow the installation steps below, then read the [student and administrator user guide](docs/user-guide.md). This repository contains downloadable PHP source; the running application needs PHP, Apache and MySQL/MariaDB.

## Documentation guide

| What you need | Guide |
| --- | --- |
| Install, configure, start/stop, create an admin and troubleshoot | [SETUP.md](SETUP.md) |
| Browse, match, save, compare, use the chatbot and manage records | [User guide](docs/user-guide.md) |
| Database tables, relationships and imports | [DATABASE.md](DATABASE.md) |
| Optional Groq/Gemini API setup and privacy | [AI_SETUP.md](AI_SETUP.md) |
| Run unit and isolated integration tests | [TESTING.md](TESTING.md) |
| Recorded results and browser screenshots | [Verification report](docs/verification.md) |
| Complete academic proposal prompt, features and benefits | [Proposal master prompt](docs/proposal-master-prompt.md) |
| Catalogue source references | [Source research](database/source-research.md) |
| Included vendor asset notices | [THIRD_PARTY.md](THIRD_PARTY.md) |

## Start here

1. Install XAMPP with **PHP 8.1 or newer** and MySQL/MariaDB. The default Windows location used by these commands is `C:\xampp`.
2. Clone the repository using Git:

```powershell
git clone https://github.com/RaiSalman2549/scholarmatch-pakistan.git
cd scholarmatch-pakistan
```

   Alternatively, use GitHub's **Code → Download ZIP**, extract it, and open PowerShell in the extracted project directory containing `start-local.ps1`. Rename `scholarmatch-pakistan-main` to `scholarmatch-pakistan` if following the standard `htdocs` instructions.

3. Start **MySQL** in the XAMPP Control Panel. From the project directory, run:

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File .\start-local.ps1
```

4. Open **http://localhost:8088**. The launcher creates `.env` if absent and installs the schema and seed into an empty database: **17 tables, 13 providers and 20 programme references**. Existing records are preserved. Do not separately re-import the seed after using the launcher.

The launcher starts a separate, loopback-only XAMPP Apache instance and does not modify other XAMPP websites. If your database uses a password or different port, copy `.env.example` to `.env`, update `DB_*` and set `APP_URL=http://localhost:8088` before starting. See [SETUP.md](SETUP.md) for a custom XAMPP location, alternate port, standard `htdocs` installation and troubleshooting.

5. Create your administrator locally. To choose a password without displaying it:

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File .\setup-admin.ps1
```

Alternatively, generate a random password:

```powershell
& C:\xampp\php\php.exe bin\admin.php create your-email@example.com
```

The alternative command prints a cryptographically generated password once. Sign in at **http://localhost:8088/index.php?page=login**, then manage records from the dashboard. There is no shared default email/password, and the local XAMPP database account is not an administrator login.

To stop only this project's Apache instance:

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File .\start-local.ps1 -Stop
```

For your next session, start MySQL and run `start-local.ps1` again. Detailed operating instructions and common errors are in [SETUP.md](SETUP.md).

## Implemented features

- Responsive home page with search, programme categories, featured records, guidance, FAQs and deadline information.
- Searchable scholarship catalogue: provider, domicile, field, funding type, education, gender, institution and date-status filters; AJAX updates, pagination and sorting.
- Detailed programme pages with source links, requirements, benefits, documents, application procedure, verification status and related opportunities.
- Four-step private matcher, review/edit flow, configurable weighted scores, Top 5 recommendations, other suitable records, missing-information explanations and hard rejection reasons.
- Browser-local favourites and removal/clear controls; comparison of up to three programmes in a responsive table.
- Monthly deadline calendar, provider/type filters, navigation, countdowns and automatic date-based status.
- About, How It Works, FAQ, Contact, Privacy, Disclaimer, custom error and empty states.
- Secure administrator login/logout, inactivity expiry, account/IP login throttling and password changes.
- Dashboard with nine statistics, four Chart.js charts and accessible chart-data tables.
- Scholarship creation, editing, archiving, restoring, confirmed deletion, image uploads, eligibility relations, dates, featured flags and verification management.
- Inquiry search, unread filtering and read status; provider/document creation; AI settings, weight settings and activity logs.
- ScholarMatch Advisor with English/Roman Urdu auto detection, contextual follow-ups, programme cards, official sources, suggested questions, copy, stop, expand and new-chat controls. Responsive, keyboard-accessible and private to the current page session.
- Optional backend-only Groq/Gemini guidance. Built-in programme/document/navigation assistance works without an API key and when remote AI fails.
- Prepared statements, CSRF, validation, output escaping, secure session settings, restricted uploads, production error messages and protected server folders.
- Local Bootstrap, Bootstrap Icons and Chart.js assets. No CDN is needed during normal use.
- Page metadata, canonical links, Open Graph tags, robots rules and dynamic XML sitemap.
- CLI installer, administrator provisioning/recovery, maintenance command, isolated automated tests and documentation.

## Stack and requirements

PHP **8.1+** (tested with XAMPP PHP 8.2.12), Apache 2.4, MySQL 8 or MariaDB 10.4+, PDO MySQL, `mbstring`, `fileinfo`, `openssl`, `session`; `curl` for remote AI and HTTP tests. Modern browser with JavaScript and localStorage for interactive features. Bootstrap 5, Bootstrap Icons, Chart.js, HTML5, CSS3 and vanilla JavaScript.

The original brief says PHP 8+; this implementation uses `never` return types and therefore requires **8.1 or newer**. No PHP framework, React, Node backend, Python backend or WordPress is used.

## Project structure

```text
admin/                  Dashboard, CRUD, inquiries, settings, logs and admin layout
bin/                    Safe CLI installation, administrator and maintenance commands
config/                 Environment configuration, PDO connection and default weights
controllers/            Validated public/admin form handlers
database/               schema.sql, seed.sql, reproducible generator, source research
includes/               Bootstrap, security, helpers, reusable layouts and public views
models/                 Scholarship queries and relation hydration
public/                 Web root: index.php, api.php, sitemap.php, robots.txt
  assets/               Custom CSS/JS, favicon and local vendor assets/fonts
  uploads/              Validated image uploads; executable files denied
services/               Matching, profile validation, CRUD, AI and upload services
storage/                Protected sessions and technical logs (ignored by Git)
tests/                  Unit tests, 20 prepared profiles, HTTP integration tests
docs/                   Verification evidence and screenshots
.env.example            Safe configuration template
start-local.ps1         Dedicated local XAMPP Apache launcher
setup-admin.ps1         Interactive administrator setup
build-package.ps1       Source ZIP excluding secrets, runtime data and uploads
```

The database is **`scholarmatch_pakistan`**, with **17 normalized tables**. [DATABASE.md](DATABASE.md) describes the relationships and constraints.

To recreate the handover ZIP, run `powershell -NoProfile -ExecutionPolicy Bypass -File .\build-package.ps1`. It includes the source, schema, seed, tests and documentation; it excludes `.env`, sessions, logs, test credentials and user uploads. Back up an existing installation's database and uploads separately.

## Matching model

Active-record, deadline, education, domicile, subject, academics, income, gender, institution, named university, study-year, degree and special-category checks run before ranking. One failed mandatory condition excludes a record. Unknown required information produces **Potentially Eligible**. Programmes with unverified cycles cannot become **Eligible**.

| Scored category | Default points |
| --- | ---: |
| Academic threshold | 25 |
| Field of study | 20 |
| Household income | 20 |
| Domicile | 15 |
| Education level | 10 |
| Funding type preference | 10 |

Satisfied categories receive their points. An unrestricted recorded category earns its weight, so always read the eligibility status and missing-information list alongside the score. A 100% score is **not** an award probability or a guarantee. Marks and CGPA are alternatives; incompatible scales are never converted. Residence does not substitute for official domicile. Free-text location/benefit preferences are review notes, not hidden scoring rules.

## Catalogue integrity

The seed contains **20 real programme references from 13 providers**, with official URLs and source-review notes in [source-research.md](database/source-research.md). Every initial application cycle is **Verification Required**, with `NULL` opening/closing dates and no invented numerical thresholds. No initial programme is advertised as currently open. The source-review date is separate from a verified application-cycle date.

The calendar and open-only matcher may therefore be empty until an administrator verifies a current call. Fictional test windows and student profiles belong only in `tests/` and the separate test database. Provider initials are used when a licensed official logo has not been uploaded.

## Configuration, AI and testing

Copy `.env.example` to `.env` and set the database credentials and `APP_URL`. The launcher creates this file only if it is missing. Do not commit it. Detailed instructions: [SETUP.md](SETUP.md), [AI_SETUP.md](AI_SETUP.md), [TESTING.md](TESTING.md).

```powershell
& C:\xampp\php\php.exe tests\run.php
```

See [verification evidence](docs/verification.md) for the actual test results and browser checks. Test changes against the isolated `_test` database, not real inquiries or catalogue records.

The final local verification on **25 October 2026** passed **241 automated assertions**: 53 unit, 40 advisor, 79 isolated HTTP and 69 Apache/navigation checks. All 49 PHP files and both custom JavaScript files passed syntax validation. Live remote AI responses require separate verification with a configured key.

For academic documentation, the [complete proposal master prompt](docs/proposal-master-prompt.md) covers implemented modules, benefits, database design, matching rules, testing evidence and clearly labelled future work.

## Screenshots and demonstration

![ScholarMatch Pakistan homepage](docs/screenshots/home-desktop.jpg)

Screenshots are stored under `docs/screenshots/` when captured during visual verification. The verification document identifies the checked screens and viewport sizes. A useful demonstration is: browse → filter → save/compare → match → inspect explanations → sign in → manage a programme → review an inquiry.

## Security and maintenance

Serve `public/` as the document root where possible. Keep `storage/` and `public/uploads/` writable by the PHP account, restrict other code/configuration files, and require HTTPS for any public installation. `Secure` cookies follow an HTTPS `APP_URL`. Forms and mutations require CSRF; administrator access is checked server-side. Uploads accept validated PNG/JPEG/WebP images up to 2 MB and 4000 × 4000 pixels. SQL values are bound; dynamic columns and table names are internal allowlists.

Matcher profiles are processed for the current request only. Favourites store IDs, not profiles. Contact inquiries are stored locally; no email service is required. AI logs store only provider/outcome/time. Run `php bin/maintenance.php` to remove expired rate-limit records and AI logs older than 30 days. Back up the database and uploads before deployment or changing schemas.

## Genuine limitations and future improvements

- Live Groq/Gemini responses require your own enabled key/model and network access; no paid account is required by this project, but provider availability and free quotas are external policies.
- Current scholarship calls require ongoing human verification. The catalogue is not a live scraper, application portal or award decision system.
- The matcher implements recorded structured criteria; complex provider-specific conditions remain in descriptions and require confirmation.
- Local favourites do not synchronize across devices. Matcher results clear on reload by design.
- Contact form submissions enter the admin inbox; automatic email delivery is not configured.
- This FYP is intended for a modest catalogue. At institutional scale, add bulk relation loading, a review workflow, scheduled source checks, backups, audit retention policy and operational monitoring.

Future extensions could include opt-in reminders, Urdu translations, institution-level verification roles and an official-source review queue. These are not represented as current features.
