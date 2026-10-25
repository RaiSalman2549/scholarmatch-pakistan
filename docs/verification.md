# Executed verification

All four automated suites passed on **25 October 2026**, using Windows, XAMPP PHP **8.2.12**, MariaDB **10.4.32**, Apache 2.4 and Chrome. Browser checks were completed on **18 and 20 October**, with the final review continued on **22–25 October 2026**, as detailed below. The working public installation is `http://localhost:8088`; mutation tests ran against `http://localhost:8091` and the separate `scholarmatch_pakistan_test` database.

## Automated results

| Check | Result |
| --- | --- |
| `php tests/run.php` | **53 passed, 0 failed** |
| `php tests/assistant.php` | **40 passed, 0 failed** |
| `php tests/http.php` against the isolated test database | **79 passed, 0 failed** |
| `php tests/audit.php` against the main Apache installation | **69 passed, 0 failed** |
| PHP syntax validation across all 49 PHP files | No syntax errors |
| `node --check` for `app.js` and `assistant.js` (development checks only) | Passed |
| Dedicated Apache launcher start/stop | Configuration valid, home returned HTTP 200, existing database preserved, only the verified project process tree stopped |

**241 automated assertions passed across the recorded suites.** The navigation audit checked **47 public URLs** and **13 local assets**, sensitive/missing path denial and CSS gzip compression. It samples the current and adjacent calendar months because month navigation is intentionally unlimited. External provider websites were not included in this local-link audit.

The unit suite includes 20 fictional student profiles and checks weighted scores, mandatory gates, missing information, incompatible CGPA scales, unverified cycles, date boundaries, CSRF, escaping, passwords and image validation. The HTTP suite exercises database-backed authentication, scholarship CRUD/archive/restore, relation validation, actual multipart image uploads, metadata, search, filters, pagination, matching, contact storage and throttling, inquiry read status, settings, password change, assistant fallback, sitemap and logout. See [TESTING.md](../TESTING.md) for reproducible commands and the expected profile results.

## Browser checks

- Inspected the homepage at desktop, **390px phone** and **768px tablet** widths. The phone/tablet document width matched the viewport, without horizontal page overflow.
- Checked the mobile navigation, catalogue filters, search, pagination and programme details.
- Completed all four matcher steps with fictional inputs, checked review and explanations, and observed suitable recommendations labelled Potentially Eligible for unverified programmes.
- Saved a programme, opened Saved, checked persistence across navigation, removed/cleared saved records and confirmed the empty state.
- Compared three programmes; a fourth selection was rejected. Checked the comparison table and clear control.
- Used built-in document guidance with AI disabled. Escape closed the assistant and returned focus to its launch button.
- Inspected the dated calendar with an explicitly fictional record in the isolated test database. Confirmed month navigation, event display and provider filtering.
- Signed into a temporary isolated administrator, inspected dashboard charts/tables, the editor, and the mobile sidebar.
- No application JavaScript errors or warnings were reported in the final browser log. No new PHP warnings occurred during the final checks. Historical setup warnings from the shared XAMPP session directory were fixed by using protected project-local sessions.

Issues found and fixed include a confirmation-modal transition race, a mobile admin drawer obscured by its backdrop, stale custom-asset caching, detail-page canonical metadata being changed by related cards, invalid relation handling, session-directory permissions, calendar results being limited by catalogue pagination and stopping console-mode Apache without an installed Windows service.

## Screenshots

Public homepage images use the actual 20-programme catalogue. Admin images use an isolated database containing one visibly labelled fictional programme so that the open-deadline and chart states can be demonstrated. That fixture and its temporary administrator were removed after verification.

| View | Evidence |
| --- | --- |
| Desktop homepage | [home-desktop.jpg](screenshots/home-desktop.jpg) |
| Phone homepage, 390 × 844 | [home-mobile.jpg](screenshots/home-mobile.jpg) |
| Tablet homepage, 768 × 1024 | [home-tablet.jpg](screenshots/home-tablet.jpg) |
| Administrator dashboard | [admin-desktop.jpg](screenshots/admin-desktop.jpg) |
| Phone administrator navigation | [admin-mobile.jpg](screenshots/admin-mobile.jpg) |
| Login with show/hide password | [login.jpg](screenshots/login.jpg) |
| Redesigned advisor, desktop | [assistant-desktop.jpg](screenshots/assistant-desktop.jpg) |
| Redesigned advisor, 390 × 844 phone | [assistant-mobile.jpg](screenshots/assistant-mobile.jpg) |
| Contextual Roman Urdu conversation | [assistant-conversation.jpg](screenshots/assistant-conversation.jpg) |
| Duplicate-provider validation, 25 October | [final-validation.png](screenshots/final-validation.png) |
| Mobile contextual follow-up, 25 October | [final-mobile.jpg](screenshots/final-mobile.jpg) |

Browser-extension overlays visible at the edge of some screenshots belong to the local browser, not the website. These checks are functional and visual verification, not a formal accessibility certification or penetration test.

## Login recovery follow-up

Following a reported incorrect-password message on the correct URL, the previous credentials passed a separate HTTP sign-in check; the original credential mismatch was not reproduced. The authorized local administrator password was reset through the CLI, then verified by signing out and signing in again through the browser. Credentials are not included in this document or the source package.

Account attempt counters now clear after successful authentication and local CLI provisioning/recovery. Previously, successful sign-ins also accumulated against the account limit. The IP limit and failed-password protections remain enabled. The updated HTTP suite passed all **72** checks, including the new success-counter regression assertion and the existing brute-force rejection check. Show/hide password was tested in the browser, with no password value changed or stored by the toggle; copy/paste guidance was added beside the field.

## Advisor redesign follow-up — 20 October 2026

The previous basic chat panel was replaced by ScholarMatch Advisor with a navy/sage design, four starter cards, programme links, official-source disclosures and contextual follow-up buttons. Built-in responses support English and Roman Urdu; original factual catalogue text is preserved in English where quoted. Programme matching, unknown dates and document checklists are covered by the new pure PHP suite. The HTTP suite also checks bilingual programme cards, follow-up context, forged history roles and identifiers in history.

Browser verification completed:

- Desktop compact and expanded panels; phone at **390 × 844**; tablet at **768 × 1024**. Phone and tablet document widths matched their viewport widths. The phone panel measured 374 × 828 within 8px margins, with the composer inside the viewport.
- English “Hi”, automatic Roman Urdu programme guidance, and a “Documents?” follow-up that retained HEC and Roman Urdu. Unknown HEC document/deadline data was explicitly reported as unknown.
- English/Roman Urdu language selection and translated starter cards; suggested follow-up submission; official-source disclosure and correct HEC source URL.
- Copy reply, New chat cancel/confirm, conversation cleared on reload, expand/restore, Escape focus restoration and mobile Tab cycling inside the panel. Closing restored normal page focus and removed temporary inert states.
- A deliberately offline request produced a friendly connection message. Edit and try again restored the question; a deliberately delayed request showed the pending state, Stop cancelled it, and a subsequent retry completed successfully. Network and viewport overrides were restored.
- No application JavaScript warnings/errors were reported in the final normal browser session. PHP and JavaScript syntax checks passed. The temporary test server was stopped; the existing main Apache installation remains running.

Chat history is held only in page memory, bounded to three pairs for requests and 20 visible turns. The privacy page and AI setup documentation now explain this and the optional forwarding of recent turns to the configured provider. The source ZIP was rebuilt with the updated code, documentation and screenshots; private environment data and test credentials remain excluded.

## Final review — 22–25 October 2026

The review reproduced an admin-settings defect: submitting an existing provider name caused a generic HTTP 503 page. Provider and required-document inserts now translate duplicate-key failures into clear HTTP 422 validation messages. Failed provider inserts also remove the newly uploaded logo. Both messages were verified in Chrome; three additional HTTP assertions cover case-insensitive duplicate providers, uploaded-image cleanup and duplicate document labels.

The 22 October browser review checked HEC catalogue search, the four-step matcher with fictional inputs, recommendation explanations, profile editing and clearing on reload, administrator charts and the scholarship editor. On 25 October, temporary administrator sign-in, duplicate validation, the 390px admin layout and opening/closing its mobile navigation were verified. The main homepage and advisor were also checked at 390 × 844: document width was 390px, and the question box remained within the viewport. A Roman Urdu HEC documents question and a subsequent “Deadline?” retained the programme and language, correctly reporting the missing checklist and unconfirmed date.

All four suites were rerun after the fix: 53 general unit, 40 advisor, 79 isolated HTTP and 69 Apache audit assertions passed. All 49 PHP files and both custom JavaScript files passed syntax checks. The final browser sessions reported no JavaScript warnings/errors. The PHP error log did not grow after the original duplicate-provider reproduction on 22 October.

The temporary browser administrator, fictional programme and credential file were removed. The test database returned to 20 programmes and zero administrators, and its test server was stopped. The main installation still returned HTTP 200 with its 20 programmes and 13 providers. Temporary browser viewport overrides were cleared. The source package and proposal prompts were updated with this verification evidence.

## Boundaries

- No live Groq/Gemini key was configured, so successful remote-provider responses have **not** been live-tested. Built-in assistance, identifier rejection and the integration's configuration/error paths are implemented. Follow [AI_SETUP.md](../AI_SETUP.md) to enable and smoke-test a provider with your own account.
- The main seed has **20 programmes**, **13 providers** and **17 tables**. Current calls remain unverified, with unknown dates. This is deliberate; test deadlines were never added to the main catalogue.
- No administrator password or live environment file is included in the source package. Create your own account using [setup-admin.ps1](../setup-admin.ps1).
- Public HTTPS deployment, hosted backups and external email delivery were not performed. The delivered installation runs locally on XAMPP.
