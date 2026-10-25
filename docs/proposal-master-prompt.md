# ScholarMatch Pakistan — Complete Proposal Master Prompt

Copy the prompt below into an AI writing assistant. Attach your university's proposal guidelines, if available, and replace the bracketed academic details. This prompt describes the implemented project; optional integrations and future features are identified separately.

---

Act as a senior software engineering FYP supervisor, academic proposal writer, requirements analyst and database architect. Prepare a complete, professional university Final Year Project proposal and requirements guide for the following project. Write in clear academic English suitable for a BS Computer Science, Software Engineering or Information Technology submission and viva.

PROJECT TITLE
ScholarMatch Pakistan: An AI-Assisted Scholarship Finder and Eligibility Matching System.

ACADEMIC DETAILS
University: [University Name]
Department: [Department Name]
Degree: [Degree Programme]
Student(s): [Names and Registration Numbers]
Supervisor: [Supervisor Name]
Session: [Academic Session]
Submission date: [Date]

FOLLOW THESE WRITING RULES
- Use the project facts below as the source of truth. If attached university guidelines specify a format, page limit or heading order, follow them while retaining all relevant features.
- Produce the actual proposal, not merely an outline, generic advice or another prompt. Add a feature-completeness appendix when the main proposal has a strict length limit.
- Separate implemented capabilities, optional integrations requiring configuration, implementation limitations and proposed future enhancements.
- The implementation already exists. Use present tense for its actual behaviour. If a university template requires proposal-style future tense, use it consistently for the proposed scope and identify existing prototype evidence separately. Do not invent a development history.
- Do not invent institutional affiliations, official endorsements, deployment results, user studies, research citations, measured time savings, performance benchmarks, scholarship deadlines or award success rates.
- The eligibility engine is a deterministic rule-based system with configurable weighted scoring. It is not a trained machine-learning model, neural network, collaborative filtering system or prediction of scholarship success.
- The optional language model provides guidance. It does not determine eligibility, change the database, decide awards or submit applications.
- Describe benefits as intended or supported by implemented functionality; distinguish these from outcomes that would require a user study.
- Keep private credentials, API keys, personal contact details and developer-machine paths out of the proposal.

1. PROJECT PURPOSE, PROBLEM AND USERS
ScholarMatch Pakistan is a responsive web application that helps students in Pakistan discover scholarship and educational financial-aid programmes, understand recorded eligibility criteria, build a shortlist, compare opportunities and find official application information. Its primary audience is undergraduate students, with configurable education-level lookup values also including associate and postgraduate categories.

The problem addressed is fragmented scholarship information, time-consuming manual comparison, difficulty understanding eligibility and documents, unclear verification status and the risk of missing recorded deadlines. Present these as the project's motivating problems without unsupported national statistics.

The two application roles are public visitors/students and authenticated administrators. Students do not need registration. Scholarship providers and optional AI providers are external entities, not existing portal account roles. The site is an independent academic project, not a government application or scholarship-awarding authority.

2. PUBLIC WEBSITE AND DESIGN
Public pages include Home, All Scholarships, Scholarship Details, Scholarship Matcher, Matching Results, Comparison, Saved Scholarships, Deadline Calendar, How It Works, About, FAQ, Contact, Privacy Policy, Disclaimer and Administrator Login. Dedicated not-found, access-denied, service-unavailable and empty states are included.

The homepage contains a hero, search, calls to action, catalogue statistics, featured programmes, funding categories, matching-process explanation, deadline information, benefits, assistant access, FAQ preview and footer navigation. The interface uses a professional navy/blue/green design with consistent typography, spacing, cards, badges, responsive grids, mobile navigation, loading feedback, notifications, confirmation dialogs and form-progress indicators.

Benefit: students can navigate the complete research journey through a consistent interface on desktop, tablet and mobile.

3. SCHOLARSHIP CATALOGUE AND DETAILS
- Keyword search across programme names, providers and short descriptions.
- Filters for provider, official domicile, field of study, funding type, education level, gender, institution type and application status.
- Status categories include Open, Upcoming, Closed and Dates unconfirmed; archived records are hidden from the public catalogue.
- Sorting by deadline, name, verification date and newest records; pagination, filter reset, no-results feedback, Fetch/AJAX updates and browser history handling.
- Cards show programme/provider identity, logo or initials fallback, summary, type, education, recorded domicile restrictions, benefits, dates, verification, details, save and compare controls.
- Details show descriptions, benefits, marks/CGPA and scale, income ceiling, degree, study year, named-institution requirements, gender and special-category restrictions, education/field/domicile relations, documents, procedure, instructions, official source, application URL when recorded, verification information and related programmes.
- External application/source links use safe new-tab attributes. Applying happens on the official provider's site.

Benefit: centralized exploration and comparable fields reduce repeated manual searching while preserving access to official sources.

4. FOUR-STEP PRIVATE MATCHER
Step 1, Academics: education level, current degree, field of study, current study year, percentage marks, CGPA and scale, institution type and current/confirmed admitting institution.
Step 2, Eligibility: province of residence, official domicile, gender, monthly family income in PKR, disability, orphan and minority status. Unknown or sensitive fields may be left blank.
Step 3, Preferences: preferred funding type, preferred location, preferred benefits and an option to include only verified currently open programmes.
Step 4, Review: review entered details, go back to edit and submit for matching.

The form has client/server validation, progress indicators and clear errors. No student name, CNIC, phone number or account is required. Profiles are processed for the current request and are not saved in the database, PHP session, localStorage or sessionStorage. Results and entered profile data clear when the page is left or reloaded.

Province of residence does not substitute for official domicile. Location and benefit preferences are review notes and do not alter the numerical score. The form uses study year, not an implemented semester-to-year conversion.

Benefit: students obtain a relevant shortlist with limited data entry and without maintaining a permanent sensitive profile.

5. MATCHING ALGORITHM AND EXPLAINABLE RESULTS
The PHP matching service checks active record status, elapsed deadline, education, restricted field, official domicile, academic threshold, income ceiling, gender, institution type, required institution admission/enrolment, degree, study year and special categories. The open-only preference excludes programmes without a verified current window.

One failed mandatory condition makes the result Not Eligible and excludes it from recommendations. Missing required information or an unverified cycle produces Potentially Eligible when no mandatory condition fails. Eligible means the submitted profile satisfies all recorded mandatory requirements and necessary verification is available; it does not establish an award.

Default score weights, total 100:
- Academic threshold: 25.
- Field of study: 20.
- Household income: 20.
- Official domicile: 15.
- Education level: 10.
- Funding-type preference: 10.

Explain the score as the sum of weights for satisfied scored categories. Admins can configure the six weights, which must total 100. An unrestricted recorded category earns its weight; this does not establish that a provider has no additional conditions. Mandatory checks outside scored categories can exclude a programme even when the score is 100. Scores do not override eligibility status.

Marks and CGPA are alternative qualifying measures. Comparisons use the recorded CGPA scale; unsupported conversions are not invented. Missing thresholds and dates remain unknown in the records.

Results prioritize Eligible before Potentially Eligible, then higher scores, earlier recorded closing dates and name. Show the Top 5 first, followed by other suitable programmes. Results include percentage alignment, eligibility label, why recommended, matched/missing/failed requirements, per-category points, deadline, remaining days, documents, details, official application link and save control. Excluded programmes have an expandable explanation. Users can edit their profile and rematch.

Benefit: explainable rule-based recommendations support informed research and make uncertainty visible. A score is criteria alignment, not award probability or measured predictive accuracy.

6. SAVING, COMPARISON AND DEADLINES
Saved programmes: save, remove, view, clear with confirmation and synchronized saved state on cards. Only numeric programme IDs are held in browser localStorage, with a limit of 100 saved programmes. The list persists on the same browser; cross-device synchronization and student accounts are not implemented. Disabled storage has an in-page fallback with a notice.

Comparison: select up to three programmes; reject a fourth; compare provider, funding type, status, verification, education/degree, marks/CGPA, income, gender/institution, special restrictions, study years, benefits, documents, opening/closing dates, domicile, fields, instructions and source links. Remove individual selections or clear them. Missing/archived selections are explained.

Deadlines: monthly calendar, previous/next navigation, upcoming deadline list, countdowns, provider/type filters and detail links. Status is calculated from recorded dates and verification without a scheduled status-update job. Dates use Pakistan time; closing dates are inclusive. Unknown deadlines are not invented.

Benefits: save research effort, compare opportunities consistently and plan around recorded deadlines. Calendar functionality does not imply email/SMS/push reminders.

7. SCHOLARMATCH ADVISOR
The redesigned assistant has a premium navy/sage panel, floating launcher, four starter-question cards, responsive phone layout, expand/restore, language selector, typing/pending feedback, stop, copy reply, clear/new-chat confirmation, suggested follow-ups, programme cards, official-source disclosures and friendly error/retry states. Enter sends, Shift+Enter adds a line and Escape closes with focus restoration. Expanded/mobile views manage keyboard focus.

Languages: English and Roman Urdu according to the user's message, with explicit language override. Short follow-ups such as “Documents?” can retain the prior programme and language. Official programme names remain unchanged; built-in responses may quote factual catalogue descriptions in English within Roman Urdu guidance. The entire website is not fully Urdu-translated.

Built-in mode works without an external AI key. It recognizes relevant programme/provider names and acronyms and guides users about documents, application procedures, recorded requirements, benefits, deadlines, matching concepts and navigation. It states when information is unknown and directs users to official confirmation. This mode is rule-based, not a general-purpose language model or live web search.

Optional Groq or Google Gemini integration exists in the PHP backend. Activation requires a valid provider key, an available model, network access and the admin AI-enable setting. Keys remain in server configuration. It sends the question, selected language, up to three recent question/reply pairs and bounded public catalogue context, with relevant programmes first and a maximum of 40 records. Matcher profiles and contact inquiries are not included.

Input controls include 2–1,000-character questions, a six-message alternating user/assistant history limit, bounded history text and 10 requests per IP per 10 minutes. Common CNIC, Pakistan phone and email patterns are rejected in the current question/history, but detection is not guaranteed to recognize every kind of personal information. Client-provided system roles are rejected. Responses are rendered as text.

History stays in page memory; it is not permanently stored. The visible conversation is bounded to 20 turns. AI logs contain provider, outcome and time, not questions or replies. Remote failures, quotas or unavailable configuration retain built-in guidance. The remote model has no database-writing tools or application-submission ability.

Benefit: approachable bilingual guidance, contextual questions and links help students understand their next step. Optional AI augments the deterministic matcher rather than replacing it. Live third-party response success was not established in the recorded verification because no enabled private key was configured. Do not claim unlimited or permanently free API use.

8. ADMINISTRATOR WORKSPACE
Secure login/logout, password show/hide, hashed passwords, administrator role/active checks, inactivity expiry, account/IP login throttling, session regeneration and password changes requiring the current password. Administrators are provisioned/recovered through local CLI/setup scripts; there is no public administrator registration or shared default password.

Separate responsive admin layout with sidebar, top navigation, mobile drawer, cards, charts, tables, notifications, search, filters and pagination where applicable.

Nine dashboard statistics: total scholarships, open, upcoming, closed, featured, verified, requiring verification, deadlines in seven days and total inquiries. Four charts: scholarships by type, provider, status and province/domicile, with accessible chart-data views. Recent activity and recorded deadline summaries are available.

Scholarship management includes create, edit, search/filter, archive, restore, and confirmed permanent deletion after archiving. Editable data includes identity/provider/type, programme logo, short/full descriptions, benefits, instructions, application procedure, source/application URLs, contact information, education/field/domicile/document relations, degree, academic thresholds and scale, income, gender, institution type, required institution, study-year bounds, special categories, dates, featured flag, verification date/note and active/archive status. Database changes and relation replacements use transactions.

Settings include provider creation with official website and optional logo, required-document label creation, weight configuration and online-AI enable control. The admin can search/filter inquiries, view them, mark them read and review activity logs. Do not invent provider login accounts, bulk verification workflows or full CRUD for every lookup table.

Benefit: maintainable, accountable catalogue administration and visibility into records that require review.

9. CONTACT AND INFORMATION
The contact form collects name, email, subject and message, validates them on client/server, checks CSRF, uses a honeypot and limits requests. It stores inquiries in MySQL for the administrator; automatic email delivery is not configured. Privacy, disclaimer, FAQ, About and How It Works explain data handling, matching limitations and official-source responsibility.

Benefit: users can ask questions or flag outdated information through a functioning local inquiry channel.

10. TECHNOLOGY, ARCHITECTURE AND DATA MODEL
Frontend: HTML5, CSS3, Bootstrap 5, Bootstrap Icons, vanilla JavaScript, Fetch API and Chart.js. Vendor assets are served locally; there is no mandatory CDN during normal local use.
Backend: Core PHP 8.1+, tested with XAMPP PHP 8.2.12; PDO MySQL, sessions, validation and reusable services. No Laravel, React, Node backend or Python backend is used.
Database/server: MySQL 8 or MariaDB 10.4+, InnoDB, utf8mb4, Apache 2.4 and XAMPP. PHP cURL is used for remote AI and HTTP tests. Node was only a development syntax-check tool and is not required to run the application.

Architecture: browser → public PHP page/API entry points → controllers/services/models → MySQL. A separate optional server-to-server HTTPS path connects AIService to Groq/Gemini. The PHP matcher produces eligibility results independently of the external model.

Directories: admin, bin, config, controllers, database, docs, includes, models, public/assets, public/uploads, services, storage and tests. Main endpoints: public/index.php, public/api.php and public/sitemap.php. Describe this as an organized layered PHP application with reusable components, not a full MVC framework or microservices system.

Database name: scholarmatch_pakistan. Exactly 17 tables:
1. admin_users — administrator identity, role, active flag and password hash.
2. providers — official provider name, website and optional logo.
3. scholarship_types — funding categories, including interest-free loans as a distinct category.
4. education_levels — education lookup.
5. fields_of_study — subject lookup.
6. domiciles — province/territory lookup; not district-level eligibility.
7. required_documents — reusable document labels.
8. scholarships — programme content, criteria, dates, sources and verification.
9. scholarship_fields — scholarship/subject relation.
10. scholarship_domiciles — scholarship/domicile relation.
11. scholarship_education_levels — scholarship/education relation.
12. scholarship_documents — scholarship/document relation.
13. contact_inquiries — submitted questions and read state.
14. system_settings — weights and AI-enable settings, not API secrets.
15. ai_request_logs — provider/outcome/time.
16. admin_activity_logs — administrator actions and optional programme reference.
17. rate_limits — hashed buckets, hit counts and expiry.

Explain primary/foreign keys, many-to-many junctions, unique constraints, indexes, timestamps, appropriate nullability, referential actions and transactions. Distinguish active/archive record status from computed application-window status. Source-review dates are separate from verified application-cycle dates. No permanent student-profile or student-account table exists.

11. CATALOGUE CONTENT AND VERIFICATION POLICY
The supplied seed contains 20 real programme references across 13 providers with official URLs and source-review notes. Examples include HEC Need Based and regional programmes, the Benazir undergraduate programme reference, Pakistan Bait-ul-Mal, Ihsan Trust, Scotland Pakistan support through the British Council, LUMS aid/NOP/merit programmes, NUST, IBA Karachi, GIKI alumni assistance, Habib HU TOPS/YOHSIN, AKU, Namal, Honhaar and BEEF.

These are programme references, not 20 verified currently open opportunities. Initial cycles are marked Verification Required, with unknown opening/closing dates and no invented numerical thresholds. Open-only views can legitimately be empty until a current call is verified. Administrative verification needs the appropriate dates and official confirmation.

Loan programmes remain labelled loans; grants, fee waivers and mixed grant/loan packages must not be conflated. University-specific awards require the relevant admission/enrolment. Providers' complex conditions and source text still require human interpretation. Fictional dates and profiles belong only to tests.

Benefit: source transparency and explicit uncertainty support more responsible research than presenting stale or invented calls as current.

12. SECURITY, PRIVACY, ACCESSIBILITY AND OPERATIONS
Security controls: PDO prepared statements; password_hash/password_verify; CSRF on mutations; client/server validation; output escaping; admin authorization; session regeneration, HttpOnly and SameSite cookies; Secure cookies for HTTPS configuration; login/request throttling; safe link schemes; security headers including CSP; protected configuration/storage; disabled directory listing; and generic production errors with protected technical logs. Explain these as implemented controls, not proof of immunity to every attack.

Uploads accept validated PNG/JPEG/WebP images up to 2 MB and 4,000 × 4,000 pixels, checking extension, MIME and image dimensions. Filenames are randomized and execution in the upload directory is blocked. The site does not accept student scholarship-application documents through the assistant.

Privacy: transient matcher profiles and chat, numeric saved/comparison IDs in browser storage, stored contact inquiries, protected administrator sessions and limited operational logs. No advertising trackers or advertising cookies are included. Necessary session cookies still exist.

Accessibility/usability features: semantic markup, labels, keyboard interaction, visible focus, relevant ARIA/status announcements, confirmation handling, reduced-motion support, responsive layouts, text/table alternatives for charts and clear errors/empty states. Do not claim formal WCAG certification or a completed accessibility audit.

SEO/performance: page titles/descriptions, canonical URLs, Open Graph metadata, favicon, robots.txt, dynamic sitemap, pagination, database indexes, local assets, image-loading optimizations, asset compression/caching and modified-file versioning. Sensitive dynamic responses use no-store caching.

Operations/delivery: schema and seed scripts, environment example, local launcher, CLI installer, administrator setup/recovery, maintenance script, README, SETUP, DATABASE, TESTING, AI_SETUP, third-party notices, source-research notes, screenshots and verification report. The installer preserves populated databases. Maintenance removes expired rate-limit entries and AI logs older than 30 days. The package script creates a source ZIP excluding live environment secrets, sessions, logs, test credentials and user uploads; it is not a complete live-database backup. Local startup is documented for XAMPP at localhost:8088. Public hosting/HTTPS deployment has not been completed.

13. TESTING AND EVIDENCE
The completed final verification, dated 25 October 2026, records 241 passed assertions: 53 general unit checks, 40 advisor checks, 79 isolated HTTP integration checks and 69 Apache/navigation/asset checks. It also records syntax validation of 49 PHP files and the two custom JavaScript files. The final review fixed duplicate provider/document submissions that previously caused a generic server error; friendly validation and cleanup of rejected provider uploads now have regression coverage. Browser checks covered catalogue search, matching, administrator flows, mobile layouts and contextual Roman Urdu guidance. Temporary test data was removed and the main local installation remained available. Treat these as recorded functional test evidence, not user studies, 100% predictive accuracy, a penetration test or proof that no defects remain.

Testing uses 20 fictional student profiles, date-boundary and missing-data cases, incompatible CGPA scales, mandatory rejection and weighted-score checks. Integration coverage includes authentication, authorization, login throttling, CRUD/archive/restore/delete, uploads, filtering/pagination, matching, inquiry storage, settings, password changes, CSRF, SQL-injection payload handling, stored-XSS escaping, sitemap and assistant fallback/history validation. Mutation tests use a separate scholarmatch_pakistan_test database and remove temporary records.

Recorded browser checks cover desktop, 390px phone, 768px tablet, catalogue navigation, saving/comparison, the four-step matcher, admin screens, bilingual follow-ups, keyboard/focus behaviour and assistant failure/stop/retry recovery. External provider response success, public deployment, production load testing and formal penetration testing are not established by these results.

14. BENEFITS AND SCOPE BOUNDARIES
Develop a feature-to-benefit table covering centralized discovery, relevant shortlists, explainable criteria, document preparation, deadline planning, saved research, side-by-side comparison, bilingual assistance, mobile access, privacy, human verification, administrative accountability, local affordability and maintainability. Explain benefits separately for students, administrators and academic project evaluation.

Current boundaries: no student registration/profile persistence, cross-device synchronization, automatic scholarship scraping, external application submission, payment collection, award allocation, email/SMS/push reminders, OCR document checking, automated credential verification or trained ML recommender. Complex provider rules remain subject to official confirmation. Do not describe any of these as existing functionality.

Future work may propose opt-in reminders, optional student accounts with consent, cross-device lists, additional providers, full Urdu interface translation, a human source-review queue, institution verification roles, official API-based data updates, backups/monitoring, improved large-catalogue retrieval and relation-query optimization, and user-based usability evaluation. Clearly label them future work.

REQUIRED PROPOSAL OUTPUT
Create a coherent, submission-ready document with these sections, adapting the order to attached university guidelines:
1. Title page with the supplied academic placeholders.
2. Executive summary/abstract of approximately 150–250 words.
3. Introduction and background in the Pakistani student context.
4. Problem statement and motivation.
5. Aim and specific, testable objectives.
6. Stakeholders, target users and needs.
7. Existing approaches/literature review and a carefully qualified comparison with manual research, provider pages and generic listing portals. Do not invent competitor features or citations.
8. Proposed solution and distinct contribution, without claiming unprecedented novelty.
9. Scope: implemented, optional configuration, out of scope and future enhancements.
10. Detailed modules with feature, input, processing, output and benefit.
11. Functional requirements table using FR identifiers, actor, requirement and acceptance criterion.
12. Non-functional requirements table covering usability, accessibility, security, privacy, reliability, maintainability, portability and performance. Mark unmeasured performance targets as proposed evaluation criteria.
13. System architecture and component responsibilities.
14. Database design, 17-table dictionary and ERD relationships.
15. Matching method: mandatory gates, scoring equation, default weights, uncertainty, tie-breaking and concise pseudocode. Include one clearly fictional worked example demonstrating why score and eligibility are different.
16. Assistant design, language handling, context, optional provider path, fallback, privacy and limitations.
17. Use cases with actors, preconditions, main steps, alternate paths and outcomes; include browsing, matching, saving, comparison, guidance, contact, admin login and catalogue management.
18. Diagrams: use-case representation, context/Level-0 and Level-1 data flow, ERD, matching activity flow and a matching/assistant sequence. Supply editable Mermaid where appropriate, or diagram specifications if the template does not support it. Show transient profiles and optional third-party data flows accurately.
19. Development methodology with incremental phases, work breakdown, deliverables and an illustrative 12-week schedule; label it proposed/illustrative rather than historical. Include technical, operational, schedule and economic feasibility, separating local costs from possible hosting/API costs.
20. Testing/validation plan, representative cases, acceptance criteria and accurately dated existing evidence.
21. Risks and mitigations: outdated sources, missing criteria, misunderstanding scores, AI errors/quotas, privacy, service availability, storage limitations and modest-catalogue scalability.
22. Expected outcomes and benefits, limitations and future work.
23. Conclusion, references and appendices containing the feature checklist and a module-to-requirement-to-test traceability matrix.

Include a short supervisor presentation/viva summary after the proposal: what the system does, why it is useful, how matching works, where AI is optional, what has been tested and what remains outside scope.

Use consistent names and accurate terms. Explain technical details plainly. Use tables where they improve comparison. Only cite real, verified references; use supplied project documentation and official provider/technology documentation when available. If a reference cannot be verified, mark it as needing verification instead of fabricating author names, dates, paper titles or URLs. Do not claim user satisfaction or impact results without collected evidence. Do not silently omit any major module above.

Before finalizing, audit your proposal against the full feature list, table count, weight total, role definitions, privacy rules, optional-AI status and test-evidence dates. Then return the complete proposal and requested appendices.
