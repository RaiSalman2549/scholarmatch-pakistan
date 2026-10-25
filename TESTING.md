# Testing and verification

Use PHP from XAMPP; no testing framework or dependency manager is required. Actual executed results and browser evidence are recorded in [docs/verification.md](docs/verification.md).

## Unit suite

```powershell
& C:\xampp\php\php.exe tests\run.php
& C:\xampp\php\php.exe tests\assistant.php
```

This suite does not connect to MySQL. It checks 20 prepared fictional profiles, weighted scoring, mandatory rejection, deadline boundaries, CGPA handling, profile validation, HTML escaping, URL schemes, CSRF, password handling and image MIME/size/extension validation. The reference fixture is a fictional public-institution, female, undergraduate, Punjab, Computer Science, need-based programme with 70% minimum marks and PKR 50,000 maximum household income. Its test date is fixed at 17 October 2026 so results are reproducible.

| Prepared profile | Expected status | Score |
| --- | --- | ---: |
| Complete eligible information | Eligible | 100 |
| Marks 55% | Not Eligible | 75 |
| Income PKR 80,000 | Not Eligible | 80 |
| Sindh domicile | Not Eligible | 85 |
| Postgraduate education | Not Eligible | 90 |
| Engineering subject | Not Eligible | 80 |
| Marks unknown | Potentially Eligible | 75 |
| Income unknown | Potentially Eligible | 80 |
| Merit preference instead of need | Eligible | 90 |
| Male where female required | Not Eligible | 100 |
| CGPA 4.2/5 against 3/4 threshold | Potentially Eligible | 75 |
| CGPA 3.5/4 against 3/4 threshold | Eligible | 100 |
| Required disability absent | Not Eligible | 100 |
| Required orphan information missing | Potentially Eligible | 100 |
| Unverified programme cycle | Potentially Eligible | 100 |
| Private institution | Not Eligible | 100 |
| Named university enrolment unknown | Potentially Eligible | 100 |
| First year where second year required | Not Eligible | 100 |
| Degree does not match restriction | Not Eligible | 100 |
| Open only selected; cycle unverified | Not Eligible | 100 |

An excluded record can retain 100 scored points because some mandatory gates are outside the six scoring categories. It is still removed from recommendations. The score is not an eligibility decision by itself.

The separate advisor suite uses fictional catalogue fixtures without connecting to MySQL. It checks language detection/overrides, provider acronyms, contextual follow-ups, topic changes, recorded facts, unknown dates, safe source URLs, identifier rejection, history roles and size limits.

## Isolated HTTP integration suite

Never run mutation tests against the user-facing database. The script refuses to run unless `DB_NAME` ends with `_test`. Its fixtures use a random temporary administrator and are cleaned up afterwards.

In a **separate PowerShell terminal**:

```powershell
$env:DB_NAME='scholarmatch_pakistan_test'
$env:APP_URL='http://localhost:8091'
& C:\xampp\php\php.exe bin\install.php
& C:\xampp\php\php.exe -S 127.0.0.1:8091 -t public
```

Leave that terminal running. In a second terminal in this project:

```powershell
$env:DB_NAME='scholarmatch_pakistan_test'
$env:APP_URL='http://localhost:8091'
& C:\xampp\php\php.exe tests\http.php
```

The test server and test runner must target the **same database**. Do not merely override `APP_URL` to an existing production server. Environment variables override `.env`; close these terminals when done so test overrides do not affect normal startup. Stop the PHP test server with Ctrl+C. Do not use PHP's development server for public hosting.

Tests cover public/admin pages, authorization, security headers, valid/invalid login, CSRF, scholarship create/edit/archive/restore/delete, relation validation, stored-XSS escaping, canonical metadata, filtering, SQL-injection payload handling, pagination, collection lookup, matching endpoints, AI fallback, identifier protection, contact storage/honeypot, inquiry read state, XML sitemap, logout and login throttling. Duplicate provider names (including case differences) and document labels must produce usable validation messages; a rejected provider insert must remove its newly uploaded logo.

IP/account request limits are deliberately active in tests. Repeated runs within 15 minutes may hit throttling. Wait, or clear `rate_limits` **only in the disposable test database** before rerunning:

Successful sign-in clears the account's attempt counter; failed attempts still trigger the account limit, and the independent IP limit remains active. The HTTP suite verifies both successful-login recovery and brute-force rejection.

```sql
DELETE FROM scholarmatch_pakistan_test.rate_limits;
```

## Browser verification

For the read-only Apache navigation, local-asset and protected-path audit, run `php tests/audit.php` with the normal `.env` and the main Apache server running. It samples three calendar months, avoiding the intentionally unlimited month links.

For disposable admin/calendar browser data, set both test environment variables as above, then run `php tests/ui-fixture.php`. The credentials are written to ignored `tests/output/ui-account.json`. Finish with `php tests/ui-fixture.php cleanup`; the command refuses to use a database without the `_test` suffix. Do not publish the fixture or its credentials.

Use the actual UI with fictional inputs, not real student identity/financial data. Verify:

1. Desktop home and catalogue, mobile menu, 390px phone layout and 768px tablet layout. Check horizontal overflow, labels, contrast and visible focus.
2. Enter catalogue keywords, select/reset filters, change pages and use browser Back/Forward.
3. Save a record, navigate to Saved, reload, remove it and confirm Clear. Data should remain in that browser only.
4. Select three comparisons, reject a fourth, inspect the comparison table, remove and clear selections.
5. Complete all four matcher steps, verify validation and review, submit, inspect Top 5/missing requirements, edit the profile and verify reload clears it.
6. Open the advisor, ask an English and Roman Urdu programme question, then “Documents?” to check context. Test language selection, suggestions, source cards, copy reply, expand/restore, New chat cancel/confirm, reload clearing and Escape focus return. At 390px, check the composer stays visible and keyboard focus remains within the panel. Simulate a slow/offline connection to verify stop and edit/retry recovery, then restore the connection.
7. On an isolated test catalogue, inspect dated calendar events, navigate months and filter by provider/type.
8. Sign in to an isolated admin account, inspect four charts/data tables and the mobile sidebar, open the scholarship editor and validate required fields.
9. Test a valid PNG upload and reject a renamed script/oversized file. Verify output URLs cannot execute uploaded code.
10. Confirm no JavaScript exceptions, failed local assets, CSP violations or new PHP warnings appear during normal flows.

Check Apache-specific denial/rewrite/compression behavior on the XAMPP launcher or normal Apache, as the PHP development server does not interpret `.htaccess`. Current-cycle seed data remains unverified; never invent public dates merely to populate a screenshot.

## Optional AI smoke test

After configuring your own key as described in [AI_SETUP.md](AI_SETUP.md), verify a successful provider reply. Also test with AI disabled, an unavailable model and a disconnected network. The core site and built-in guidance must remain usable. External quota/availability cannot be established without an enabled account.
