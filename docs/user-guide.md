# ScholarMatch Pakistan user guide

This guide explains what is included and how to use it after installation. For download, XAMPP, database configuration, admin creation, startup and recovery commands, begin with [SETUP.md](../SETUP.md). The recommended local address is `http://localhost:8088`.

## First successful run

1. Start MySQL in XAMPP and run `start-local.ps1` from the project directory.
2. Open the homepage. The supplied catalogue contains 20 programme references from 13 providers.
3. Open Scholarships and search for a provider such as HEC. Open a programme to inspect its recorded requirements and official source.
4. Open the guidance assistant and ask an English or Roman Urdu question. Built-in assistance works without an API key.
5. Create an administrator with `setup-admin.ps1`, sign in through the Admin link and open the dashboard.

Initial application windows deliberately show **Dates unconfirmed / Verification Required**. An empty open-deadline calendar is expected until an administrator verifies a real current call. Never add fictional dates to make the public catalogue appear populated.

## Features and how to use them

| Module | How to use it | Result |
| --- | --- | --- |
| Scholarship catalogue | Search by programme/provider and select filters | A filtered, paginated list with dates and verification status |
| Programme details | Open a card or View details | Recorded benefits, requirements, documents, procedure and official links |
| Scholarship Matcher | Complete four steps and submit | Ranked recommendations with criteria explanations |
| Saved | Select Save on a programme | A list retained in the same browser |
| Comparison | Select up to three programmes | A table of benefits, requirements, dates and source links |
| Deadline calendar | Change month or filter by provider/type | Events for recorded dates and related programme links |
| ScholarMatch Advisor | Ask in English or Roman Urdu | Built-in guidance and relevant programme/source cards |
| Contact | Submit a valid name, email, subject and message | An inquiry available in the administrator inbox |
| Admin workspace | Sign in using your own created account | Dashboard, catalogue management, inquiries, settings and activity log |

## Student workflow

### Browse and research

Students do not create an account. Start with homepage search or Scholarships. Available filters include provider, domicile, field, education level, funding type, gender, institution type and application status. Use Reset to remove filters, sorting to reorder results and pagination to move through them.

Read each programme's details, verification note, benefits, required documents and application procedure. Follow its official source/application link to confirm current rules. Applications are submitted to the provider, not through ScholarMatch.

### Find your matches

1. **Academics:** enter education level, field, degree, study year, marks or CGPA/scale, and institution information.
2. **Eligibility:** enter relevant domicile, residence, income and other criteria. Unknown or sensitive fields may be left blank.
3. **Preferences:** choose a funding preference and optionally require verified currently open calls. Location/benefit preferences are review notes and do not add score points.
4. **Review:** check your entries, return to edit if needed, then submit.

The results show the Top 5 first, other suitable programmes, missing information and explanations for excluded programmes. Select Edit profile to adjust your entries and match again. Your profile is transient and clears on navigation/reload; it is not a saved student account.

Read the eligibility label together with the score:

- **Eligible:** submitted details satisfy recorded mandatory rules and required verification is available.
- **Potentially Eligible:** no known mandatory failure, but information or cycle verification is missing.
- **Not Eligible:** a recorded mandatory requirement fails; the programme is excluded from recommendations.

The six default weights are academics 25, field 20, income 20, domicile 15, education 10 and funding preference 10. A high score is criteria alignment, not award probability. Mandatory conditions can exclude a programme even at 100 points. Official domicile is different from residence, and incompatible CGPA scales are not automatically converted.

### Save, compare and plan

Select Save on programme cards, then visit Saved to reopen or remove entries. Clear asks for confirmation. Saved records remain in the same browser only; clearing browser storage removes them. Up to 100 IDs can be saved.

Use Add to comparison on up to three programmes, then open Compare. A fourth selection is rejected. Compare recorded requirements, benefits and dates; remove individual selections or clear the list when finished. Archived or missing selections are explained.

Open Deadlines to navigate months and filter recorded calls. Closing dates are inclusive in Pakistan time. The calendar does not send email, SMS or push reminders.

### Ask the advisor

Open the floating guidance button. Select a starter card or type a question, for example:

- `What documents are recorded for HEC Need Based Scholarships?`
- `Mujhe HEC Need Based ke baare mein batao`
- `Deadline?` as a follow-up to a programme question.

Auto language follows English or Roman Urdu wording. You can select a language explicitly. Short follow-ups retain relevant prior context. Official programme names remain unchanged, and some recorded factual descriptions remain in English.

Enter sends; Shift+Enter adds a new line. Use Stop for a pending request, Copy reply to copy an answer, expand/restore for more space and New chat to clear the conversation after confirmation. Escape closes the panel. Chat history clears on reload.

Built-in guidance reports unknown information and links official sources. Optional Groq/Gemini replies require your own server configuration and administrator enable setting; see [AI_SETUP.md](../AI_SETUP.md). Never enter private identifiers, API keys or application documents into chat.

## Administrator workflow

### Sign in and dashboard

Provision your account using [administrator setup](../SETUP.md#administrator-setup-and-recovery). There is no shared default login and no public admin registration. Open `http://localhost:8088/index.php?page=login` for the recommended local setup.

The dashboard shows nine summary statistics, four charts with table alternatives, recorded deadlines and recent activity. Use the sidebar to access Scholarships, Inquiries, Settings and Activity log. On phones, open the navigation drawer from the header.

### Add or update a scholarship

1. In Settings, add a provider and official website if it is not already listed. A provider logo is optional. Existing provider/document names produce validation messages instead of duplicate records.
2. Add short required-document labels in Settings if necessary.
3. Open Scholarships → Add scholarship.
4. Enter the programme's identity, provider/type, descriptions, benefits, instructions, application procedure and official source/application links.
5. Select applicable education levels, fields, domiciles and documents. Enter only confirmed academic, financial, institution, degree, study-year and special-category requirements.
6. Record real opening/closing dates and last-verification information when confirmed. Leave unknown values unknown. A verified cycle requires appropriate dates; last verification cannot be in the future.
7. Choose relevant featured/status options and save. Check the resulting public details page.

Use Edit for corrections. Archive hides a record publicly; Restore makes it available again. Permanent deletion requires archiving first and confirmation. Archive when you may need the record later.

Uploads accept actual PNG, JPEG or WebP images up to 2 MB and 4000 × 4000 pixels. Renaming another file to an image extension does not make it valid.

### Inquiries, settings and activity

- **Inquiries:** search/filter incoming contact messages, inspect them and mark them read. The system stores inquiries; it does not automatically send email replies.
- **Matching weights:** adjust the six whole-number weights, which must sum to 100. Hard eligibility checks remain independent of scoring.
- **AI guidance:** configure the provider, model and key privately in `.env`, then enable online AI in Settings. Built-in guidance remains available if online AI is off or unavailable.
- **Password:** provide the current password and matching new values. For forgotten credentials, use the local recovery instructions in SETUP.
- **Activity log:** review recorded administrator actions.
- **Sign out:** use the administrator account menu when finished.

## Maintenance and troubleshooting

Back up your database and `public/uploads/` separately; the source ZIP does not contain live data or uploaded content. Keep `.env`, sessions and logs private. Run `php bin/maintenance.php` with the correct PHP executable to prune expired request limits and old AI outcome logs.

| Problem | First action |
| --- | --- |
| Website does not open | Start MySQL, run the launcher, then use the URL matching `.env` |
| Service/database unavailable | Check DB credentials, imported tables and protected error logs |
| Incorrect login | Use the account you provisioned, check case/extra spaces, or use local password recovery |
| Login temporarily blocked | Wait for the failed-attempt limit to expire |
| Session/CSRF error | Refresh the form and keep hostname/path consistent with `APP_URL` |
| Missing styles or icons | Check `APP_URL`, local assets/fonts and refresh the page |
| Empty calendar or open-only results | Confirm whether any current application cycle has been verified |
| Advisor uses built-in mode | Verify optional provider configuration and the admin AI-enable setting |

See [SETUP.md](../SETUP.md) for exact recovery commands and [TESTING.md](../TESTING.md) for checks. Mutation tests must target the separate `_test` database. The recorded final local verification passed 241 assertions on 25 October 2026; live remote AI, public hosting and formal penetration testing are not established by those results.
