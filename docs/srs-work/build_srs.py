from pathlib import Path
from copy import deepcopy
from zipfile import ZipFile,ZIP_DEFLATED
import hashlib,json
from docx import Document
from docx.shared import Inches,Pt,RGBColor
from docx.oxml import OxmlElement
from docx.oxml.ns import qn
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.enum.table import WD_TABLE_ALIGNMENT,WD_CELL_VERTICAL_ALIGNMENT
from docx.enum.style import WD_STYLE_TYPE
from content import FR,NFR,RULES,USECASES,TESTS

ROOT=Path(__file__).resolve().parent
REF=Path('C:/Users/Rai/Downloads/Sample for Software Requirement Specification - Copy.docx')
FINAL=ROOT.parent/'deliverables/ScholarMatch_Pakistan_SRS.docx'
d=Document(REF)
cover_end=d.paragraphs[28]._p
body=d._element.body
for el in list(body)[list(body).index(cover_end)+1:]:
 if el.tag!=qn('w:sectPr'):body.remove(el)
# Keep cover section and final body section. Preserve all original package furniture.
ps=d.paragraphs
def replace(p,t):
 runs=p.runs
 if runs:runs[0].text=t
 else:p.add_run(t)
 for r in runs[1:]:r.text=''
replace(ps[9],'ScholarMatch Pakistan')
replace(ps[17],'Dr. Shahbaz Hassan Wasti')
replace(ps[23],'CS-UEM-BSP-F25M7')
replace(ps[25],'')
# Cover metadata table is retained and resized to the source body width.
t=d.tables[0]
names=[('Mtf25001615','Ujala Waseem (Group Leader)'),('Mtf25001610','Amna Nawaz'),('Mtf25001628','Bushra Meraj')]
while len(t.rows)<3:t.add_row()
for row,vals in zip(t.rows,names):
 for c,v in zip(row.cells,vals):
  c.text=v
  for p in c.paragraphs:
   p.paragraph_format.space_after=Pt(0);p.paragraph_format.space_before=Pt(0)
   for r in p.runs:r.font.name='Times New Roman';r.font.size=Pt(13)
# Compact spare cover whitespace only; leave the institutional layout and logo.
for idx in [12,13,15,16,18,19,21,22,24]:
 p=ps[idx];p.paragraph_format.space_after=Pt(0);p.paragraph_format.space_before=Pt(0)
 if not p.text.strip():
  p.paragraph_format.line_spacing=1;p.paragraph_format.line_spacing_rule=None
  for r in p.runs:r.font.size=Pt(4)
  if not p.runs:p.add_run().font.size=Pt(4)
for idx in [18,19,22]:
 ps[idx]._p.getparent().remove(ps[idx]._p)
# Source body pattern: Arial headings and requirement tables.
for name,size,bold in [('SRS Body',11,False),('SRS Heading',14,True),('SRS Subheading',11,True),('SRS Caption',10,False)]:
 s=d.styles.add_style(name,WD_STYLE_TYPE.PARAGRAPH) if name not in d.styles else d.styles[name]
 s.font.name='Arial';s.font.size=Pt(size);s.font.bold=bold;s.font.color.rgb=RGBColor(0,0,0)
 s.paragraph_format.space_after=Pt(7);s.paragraph_format.line_spacing=1.08
 if name in ['SRS Heading','SRS Subheading']:s.paragraph_format.keep_with_next=True
 if name=='SRS Heading':s.paragraph_format.space_after=Pt(12)
sect=d.sections[-1]
sect.page_width=Inches(8.5);sect.page_height=Inches(11)
sect.top_margin=sect.bottom_margin=sect.left_margin=sect.right_margin=Inches(1)
sect.header_distance=sect.footer_distance=Inches(.4916667)
# Continue original cover footer instead of inheriting empty specimen sections.
coversect=d.sections[0]._sectPr
for e in list(sect._sectPr):
 if e.tag in [qn('w:footerReference'),qn('w:headerReference'),qn('w:pgNumType')]:sect._sectPr.remove(e)
for e in coversect:
 if e.tag in [qn('w:footerReference'),qn('w:headerReference')]:sect._sectPr.insert(0,deepcopy(e))

pages=[]
def p(t,style='SRS Body'):
 return d.add_paragraph(t,style)
def heading(t):p(t,'SRS Subheading')
def page(title):
 newpage=bool(pages)
 pages.append((len(pages)+2,title))
 q=p(title,'SRS Heading')
 q.paragraph_format.page_break_before=newpage
 return q
def table(headers,rows,widths=None,size=10.5):
 t=d.add_table(rows=1,cols=len(headers));t.alignment=WD_TABLE_ALIGNMENT.CENTER;t.autofit=False
 widths=widths or [6.5/len(headers)]*len(headers)
 for col,w in zip(t.columns,widths):col.width=Inches(w)
 for i,h in enumerate(headers):t.rows[0].cells[i].text=h
 for vals in rows:
  cells=t.add_row().cells
  for c,v in zip(cells,vals):c.text=str(v)
 for ri,row in enumerate(t.rows):
  trPr=row._tr.get_or_add_trPr();trPr.append(OxmlElement('w:cantSplit'))
  if ri==0:
   repeat=OxmlElement('w:tblHeader');trPr.append(repeat)
  for ci,c in enumerate(row.cells):
   c.width=Inches(widths[ci]);c.vertical_alignment=WD_CELL_VERTICAL_ALIGNMENT.CENTER
   pr=c._tc.get_or_add_tcPr();mar=OxmlElement('w:tcMar')
   for side in ['top','left','bottom','right']:
    z=OxmlElement('w:'+side);z.set(qn('w:w'),'80');z.set(qn('w:type'),'dxa');mar.append(z)
   pr.append(mar);b=OxmlElement('w:tcBorders')
   for side in ['top','left','bottom','right']:
    z=OxmlElement('w:'+side);z.set(qn('w:val'),'single');z.set(qn('w:sz'),'4');z.set(qn('w:color'),'808080');b.append(z)
   pr.append(b)
   if ri==0:
    sh=OxmlElement('w:shd');sh.set(qn('w:fill'),'D0D0D0');pr.append(sh)
   for q in c.paragraphs:
    q.paragraph_format.space_after=Pt(3);q.paragraph_format.space_before=Pt(2);q.paragraph_format.line_spacing=1.05
    for r in q.runs:r.font.name='Arial';r.font.size=Pt(size);r.bold=ri==0;r.font.color.rgb=RGBColor(0,0,0)
 return t
def figure(title,file,caption,explanation):
 page(title)
 q=d.add_paragraph();q.paragraph_format.space_after=Pt(4);q.alignment=WD_ALIGN_PARAGRAPH.CENTER
 q.add_run().add_picture(str(ROOT/'diagrams'/file),width=Inches(6.4))
 cap=p(caption,'SRS Caption');cap.alignment=WD_ALIGN_PARAGRAPH.CENTER
 p(explanation)

page('Contents')
p('ScholarMatch Pakistan', 'SRS Subheading')
p('Software Requirements Specifications | Version 1.0 | 27 November 2026')
toc_anchor=len(d.tables)
toc=table(['Section','Page'],[],[5.8,.7],10)
p('Document basis: the supplied updated proposal defines project scope and identity. The supplied SRS specimen defines the university cover and the No / Requirement / Description format. Its examination-system examples are replaced with ScholarMatch requirements.')
p('“Shall” identifies a required behaviour. Optional external AI and production hosting are explicitly separated from core acceptance. Numerical quality targets introduced here are proposed acceptance criteria, not claims of measured performance.')

page('1 Introduction and Scope')
heading('1.1 Purpose')
p('This Software Requirements Specification defines the public and administrative behaviour, quality requirements, data boundaries and acceptance criteria for ScholarMatch Pakistan, an AI-Assisted Scholarship Finder and Eligibility Matching System. It provides the project team, supervisor and examiners with a consistent basis for implementation, testing and assessment of the diagrams.')
heading('1.2 Project identity')
table(['Item','Value'],[('Project ID','CS-UEM-BSP-F25M7'),('Team','Ujala Waseem — Mtf25001615 (Group Leader)\nAmna Nawaz — Mtf25001610\nBushra Meraj — Mtf25001628'),('Supervisor','Dr. Shahbaz Hassan Wasti'),('Institution','Department of Information Sciences\nUniversity of Education, Lahore, Multan Campus')],[1.4,5.1])
heading('1.3 Product scope')
p('The system organizes scholarship and educational financial-aid records, supports searchable discovery, evaluates recorded eligibility rules, explains alignment scores and assists shortlisting. Students use the application without accounts. Administrators maintain programme content and source verification. The initial proposal identifies seven representative programme references; catalogue size is configurable and is not evidence of current availability.')
heading('1.4 Scope exclusions')
p('The system shall not submit applications, transfer student documents, verify identity/income, collect payments, allocate awards or disburse funds. It shall not scrape provider websites, train an award-prediction model, provide student accounts or cross-device synchronization, send email/SMS reminders or provide a completely translated Urdu interface. Applications and final decisions remain with official providers.')

page('2 Overall Description and Interfaces')
heading('2.1 Users and operating context')
table(['Role','Responsibilities and access'],[('Student / public visitor','Browse, match, save, compare, view calendar, ask advisor and submit inquiries without registration.'),('Administrator','Authenticated catalogue maintenance, source review, dashboard, inquiries, settings and logs.'),('Local operator','Install, provision/recover administrator accounts and run maintenance through documented CLI tools.'),('External AI provider','Optional explanation service. No application authority, database access or control over eligibility.')],[1.5,5])
heading('2.2 Product perspective')
p('A browser communicates with Apache/PHP page and API handlers. Models use PDO to access MySQL. MatchingService evaluates deterministic rules; advisor services provide built-in guidance with an optional external path. Bootstrap, icons and Chart.js assets are served locally. Browser memory holds the current profile and chat; localStorage holds saved/comparison IDs only.')
heading('2.3 Software and communication interfaces')
table(['Interface','Required contract'],[('Browser to application','HTML pages and Fetch JSON requests; server validates all inputs. HTTP is acceptable for the loopback demonstration; deployed access requires HTTPS.'),('Application to database','PDO MySQL, parameterized queries, InnoDB transactions and utf8mb4 encoding. Browser clients have no direct database access.'),('Application to optional AI','Server-to-server HTTPS using configured Groq/Gemini credentials and model. Send bounded public context and limited history only.'),('Provider website','Open official source/application links for manual review. No automated application transfer or source-crawling integration.')],[1.6,4.9])
heading('2.4 Assumptions and dependencies')
p('Administrators must review official sources and distinguish verified cycles from historical programmes. Core use requires PHP/database services and a modern JavaScript-capable browser. Internet is needed for external links and optional AI. Public hosting, backup policy and a live external-provider demonstration require separate operational validation.')

for start in range(0,30,5):
 page(f'3 Functional Requirements {start+1} to {start+5}')
 p('All requirements are core unless explicitly described as optional. Acceptance statements specify expected results, not completed test outcomes.','SRS Caption')
 table(['No','Requirement','Description'],[(f'FR{i+1}',*FR[i]) for i in range(start,start+5)],[.55,1.38,4.57],10.5)
for start in [0,6]:
 page(f'4 Non-Functional Requirements {start+1} to {start+6}')
 table(['No','Requirement','Description'],[(f'NFR{i+1}',*NFR[i]) for i in range(start,start+6)],[.65,1.35,4.5],10.5)

page('5 Business Rules and Matching Decisions')
table(['No','Rule','Required interpretation'],RULES,[.5,1.25,4.75],10)
p('Score = academic points + field points + income points + domicile points + education points + funding-preference points. The maximum is 100. Gender, institution, degree, study year and special categories can reject a programme even though they do not have separate score weights.','SRS Caption')

for start,end in [(0,3),(3,5),(5,7)]:
 page(f'6 Use Case Specifications UC{start+1} to UC{end}')
 for name,actor,pre,flow,alt,post,refs in USECASES[start:end]:
  heading(name)
  p('Actor: '+actor+'\nPrecondition: '+pre)
  p('Main flow: '+flow)
  p('Alternative and exception flow: '+alt)
  p('Postcondition: '+post+'\nTraceability: '+refs)

figure('7 System Models Use Case Diagram','01-usecase.png','Figure 1  UML use case diagram','The system boundary separates public and administrator functions from the optional external service. UC6 and UC7 require authentication; authentication is a precondition rather than a repeated mandatory login during each action. The local operator performs CLI tasks described in UC7 outside the public web interface.')
figure('7 System Models Context Diagram','02-context.png','Figure 2  Context DFD with external entities','Process 0 represents the whole application. Inputs and outputs cover public discovery, matching, advisor and contact tasks plus administration. Official source pages are destinations reached through links; manual source review becomes administrator input. The optional AI exchange is bounded explanation content.')
figure('7 System Models Level One DFD','03-dfd1.png','Figure 3  Level one data flow diagram','Rounded rectangles are processes, rectangles identify external actors or named data stores, and arrows show data direction. D1 covers catalogue and criteria; D2 stores inquiries; D3 groups admin identities, settings and operational metadata. Read-state updates are part of inquiry administration. Browser-only IDs are not a student database.')
figure('7 System Models Matching DFD','04-dfd2.png','Figure 4  Level two decomposition of process 2.0','The decomposition preserves the parent profile input, result output and catalogue reads, and makes the settings dependency explicit. Process 2.1 rejects malformed input; 2.2 evaluates hard conditions and unknowns; 2.3 assigns labels and points; 2.4 sorts results and explains exclusions. No profile data store is introduced.')
figure('7 System Models Catalogue ERD','05-erd-core.png','Figure 5  Catalogue entity relationship diagram','PK identifies a primary key; FK identifies a foreign key. Multiplicity labels describe the parent-to-child relationship, not data flow: 1 : 0..* means one parent may have zero or many children. Each scholarship has exactly one provider and type; its named-institution provider is optional. Junction foreign keys are mandatory and unique in pairs. Deleting a scholarship cascades to its four junction tables.')
figure('7 System Models Operational ERD','06-erd-ops.png','Figure 6  Administrative and operational entity relationships','An audit row may reference zero or one administrator and zero or one scholarship; either parent may have many audit rows. Deletion sets these references to NULL. Contact inquiries, settings, AI metadata and rate-limit buckets have their own keys without invented user relationships. Together Figures 5 and 6 cover all 17 schema tables; scholarships appears in both for continuity.')
figure('7 System Models Matching Activity','07-activity.png','Figure 7  Eligibility matching activity diagram','The filled circle marks entry. Decisions have explicit Yes/No branches. Failed mandatory checks create excluded results with reasons; absent required evidence creates uncertainty. Scoring occurs without changing those labels. After all active records are evaluated, the system ranks and displays recommendations and accessible exclusions. Profile-validation errors return to the four-step form before iteration.')
figure('7 System Models Matching Sequence','08-sequence-match.png','Figure 8  Matching request sequence diagram','Vertical dashed lines are participant lifelines; horizontal arrows are calls and dashed arrows are returned data. The database is read for programme data and weights. There is no profile write. The browser renders field errors when validation fails and permits revision of the same transient profile.')
figure('7 System Models Advisor Sequence','09-sequence-advisor.png','Figure 9  Advisor sequence with conditional external guidance','Only an enabled and configured external path reaches the provider. Invalid input and rate-limit failures terminate before that call. A remote failure returns built-in guidance. If the external path is disabled, the service immediately uses its built-in logic. Responses do not grant authority to change matching rules or records.')
figure('7 System Models Class Responsibilities','10-class.png','Figure 10  Design-level class and responsibility diagram','The compartments separate responsibility names and operations. These are logical design responsibilities, not a claim that every controller is a PHP class. Public and administrative handlers validate and orchestrate requests; models handle persistence; MatchingService owns rules; AdvisorService and AIService own explanations and optional provider calls. Dashed arrows denote dependencies.')
figure('7 System Models Deployment Architecture','11-deployment.png','Figure 11  Deployment and data boundary diagram','The local demonstration may place application and database on one machine. A hosted environment may separate them while preserving the same trust boundaries. The optional provider is outside the deployment. Local vendor assets keep the core interface independent of a CDN, and external AI credentials remain on the application host.')
figure('7 System Models Record Lifecycle','12-state.png','Figure 12  Stored lifecycle and derived application status','Archive and restore are reversible stored-state transitions. Confirmed deletion removes a record permanently. Open, Upcoming, Closed and Unconfirmed are derived views of an active record; they are not stored lifecycle values. A verified coherent window is Upcoming before opening, Open through closing day and Closed afterwards; incomplete/unverified cycle data remains Unconfirmed.')

page('8 Data Requirements and Dictionary')
table(['Entity or data group','Key fields and integrity rules'],[
('scholarships','PK id; FK provider_id and type_id; optional institution_provider_id. Name, descriptions, benefits, procedure, links, thresholds, dates, verification and active/archived state.'),
('providers and scholarship_types','Unique names; provider website and optional logo. Each scholarship references a valid provider and funding type.'),
('education_levels, fields_of_study, domiciles, required_documents','Controlled lookup IDs and unique names. Referenced by the four scholarship junction tables.'),
('Four scholarship junctions','PK id; scholarship_id plus education_level_id, field_id, domicile_id or document_id. Unique pair and foreign keys; cascade on scholarship deletion.'),
('admin_users','Unique email; password_hash; active flag; admin role; timestamps. No public registration or plaintext password.'),
('contact_inquiries','Name ≤100, email ≤190, subject ≤160 characters; message, read flag and timestamps. Retained intentionally for review; never sent to external AI.'),
('system_settings','Unique setting_key and value. Six validated score weights and advisor enable state. No API credentials.'),
('admin_activity_logs','Actor/action/time and nullable scholarship reference. Retain records when related entities are deleted.'),
('ai_request_logs and rate_limits','Provider/outcome/time only; 30-day AI-log maintenance. Hashed unique rate-limit bucket, hit count and expiry; expired buckets removed.'),
('Transient profile and conversation','Request/page memory only. Profile includes screening fields; chat is bounded. Neither has a persistent database table.'),
('Browser shortlist and comparison','Numeric IDs only; unique saved IDs ≤100 and comparison IDs ≤3. Device/browser specific; removable stale entries.')],[1.9,4.6],10)
p('Database dates are stored separately from displayed state. Foreign keys protect referential integrity; server checks also enforce business validity. Contact-data retention beyond active inquiry handling and production backup retention must be defined before public operation.','SRS Caption')

page('9 Input Validation and Interface Behaviour')
table(['Input or event','Validation and expected response'],[
('Marks and CGPA','Percentage 0–100 inclusive. CGPA ≥0 and ≤ declared scale; scale 1–10. Unknown remains unknown. Never convert incompatible scales automatically.'),
('Income and study year','Monthly income in PKR must be non-negative; zero is valid. Study year must be a valid integer in the supported form range; min/max programme years must be ordered.'),
('Lookup selections','Require valid controlled IDs for supplied education, field, domicile, provider and funding choices. Do not trust display labels or arbitrary client IDs.'),
('Dates and verification','Closing date cannot precede opening date. Verification/source dates cannot assert a future review. Unknown application dates remain empty, not fabricated.'),
('URLs and images','Allow supported HTTP/HTTPS URLs. Reject script/data URL payloads. Validate image size/type/content and generate safe filenames; never execute uploads.'),
('Public write requests','Validate fields, CSRF and applicable rate limits. Return correction feedback on validation failure and retry guidance on infrastructure failure.'),
('Protected mutations','Require active admin authorization and valid CSRF. Confirm destructive operations. Reject invalid requests before starting changes.'),
('Advisor payload','Question 2–1,000 characters; history ≤3 user/assistant pairs; reject system-role input and common sensitive-data patterns. Enforce 10 requests/IP/10 minutes.'),
('JSON responses','Provide success data or a safe error state appropriate to the condition. Distinguish validation, unauthorized, rate-limit, missing record and service failure. Do not expose SQL, stack traces or secrets.'),
('User feedback','Show pending activity, prevent accidental duplicate submission while pending, retain suitable input for correction, and announce errors near the relevant field. Do not confirm success before commit.')],[1.6,4.9],10.5)
heading('9.1 Consistent handling of missing information')
p('No results, no recorded restriction, unknown input and unavailable programme are different states. The interface shall label them separately. A blank personal answer cannot be presented as a negative declaration, and a programme without current-cycle evidence cannot be presented as verified open.')

page('10 Requirements Traceability Matrix')
p('The matrix links proposal scope to requirement groups, use cases, models and acceptance checks. Every functional requirement appears below; the test set is a minimum acceptance baseline.')
table(['Proposal area','Requirements','Use cases / figures','Tests'],[
('Catalogue and sources','FR1–FR5, FR14','UC1; F1–F3, F5, F11–F12','AT1, AT4'),
('Profile and matcher','FR6–FR10','UC2; F1–F5, F7–F8, F10','AT2–AT5, AT12'),
('Shortlisting and calendar','FR11–FR13','UC3; F1–F3, F11','AT4, AT6'),
('Contact and inquiry review','FR15, FR26','UC5, UC7; F2–F3, F6','AT7, AT10'),
('Bilingual advisor and AI','FR16–FR19','UC4; F1–F3, F9–F11','AT8–AT9, AT12'),
('Authentication/dashboard','FR20–FR21','UC6–UC7; F1, F3, F6','AT10'),
('Catalogue administration','FR22–FR25','UC6; F3, F5–F6, F10–F12','AT1, AT10–AT11'),
('Settings and maintenance','FR27–FR28','UC7; F3–F4, F6, F11','AT5, AT11, AT13'),
('Responses and validation','FR29–FR30','UC1–UC7; F7–F9','AT1–AT15'),
('Security/privacy/integrity','NFR1–NFR3, NFR9','F3–F6, F8–F11','AT7, AT9–AT12'),
('Usability/performance','NFR4–NFR5','UC1–UC7','AT14'),
('Reliability/operations','NFR6–NFR12','F6, F9–F11','AT8, AT11, AT13, AT15')],[1.7,1.55,1.7,1.55],10)
heading('10.1 Review and change control')
p('A change to a mandatory rule must update its requirement, decision logic, matching diagrams and test fixtures together. A new persistent student entity, automatic application flow or provider integration changes the approved scope and requires a revised baseline. Dataset additions do not automatically change functional scope.')

for start,end in [(0,8),(8,15)]:
 page(f'11 Acceptance Tests AT{start+1} to AT{end}')
 table(['ID','Setup or action','Expected result','Coverage'],TESTS[start:end],[.45,1.65,3.25,1.15],9.6)
 p('Execution status: specified, not executed as part of preparing this SRS. Record actual result, evidence, tester, environment and date when the project is validated. Run mutation cases against a dedicated test database only.','SRS Caption')

page('12 Acceptance Conditions and References')
heading('12.1 Core completion criteria')
p('Core acceptance requires successful public catalogue, matching, shortlisting, calendar, contact, built-in advisor and authorized administration demonstrations; passing mandatory-rule and uncertainty cases; verified data boundaries; and an installation that can be reproduced from the handover instructions. No critical defect may remain that exposes private data, permits unauthorized changes or produces incorrect mandatory eligibility decisions.')
p('The project team shall retain test evidence for AT1–AT15 and assess NFR targets in the stated environment. A live Groq/Gemini call, public hosting and user-impact study are optional evidence. They are not substitutes for deterministic matcher correctness or source verification.')
heading('12.2 Assumptions requiring operational confirmation')
p('The proposal is the authority for scope and identity. The current repository describes six seed programmes whereas the updated proposal lists seven examples; this SRS treats catalogue coverage as configurable and does not assert that all seven are installed or currently open. The proposed load target, contact-data retention policy, public backup schedule and hosted availability commitment must be agreed before production use. They do not prevent local core-function assessment.')
heading('12.3 Glossary')
table(['Term','Meaning'],[('Eligible','Submitted profile satisfies recorded mandatory conditions and required verification; not an award guarantee.'),('Potentially Eligible','No failed rule, but required evidence or information is missing.'),('Not Eligible','At least one mandatory rule failed; excluded with explanation.'),('Alignment score','Sum of six configured category points; not award probability.'),('SRS / FR / NFR','Software Requirements Specification / Functional Requirement / Non-Functional Requirement.'),('DFD / ERD / PK / FK','Data Flow Diagram / Entity Relationship Diagram / Primary Key / Foreign Key.')],[1.5,5],10)
heading('12.4 Source documents')
p('[S1] ScholarMatch_Proposal_Updated .docx, supplied updated project proposal. Primary source for names, scope, matching rules, privacy and technology choices.\n[S2] Sample for Software Requirement Specification - Copy.docx, supplied University of Education specimen. Used for cover and requirement-table structure; sample examination requirements are not ScholarMatch requirements.\n[S3] Local project repository: README.md, DATABASE.md, database/schema.sql and services/MatchingService.php, inspected 27 November 2026. Used to cross-check terminology, table relationships and rule interpretation.', 'SRS Caption')

# Populate concise grouped contents with exact planned page numbers.
groups=[('1 Introduction and Scope',3),('2 Overall Description and Interfaces',4),('3 Functional Requirements FR1 to FR30',5),('4 Non-Functional Requirements NFR1 to NFR12',11),('5 Business Rules and Matching Decisions',13),('6 Use Case Specifications UC1 to UC7',14),('7 System Models and Diagrams',17),('8 Data Requirements and Dictionary',29),('9 Input Validation and Interface Behaviour',30),('10 Requirements Traceability Matrix',31),('11 Acceptance Tests AT1 to AT15',32),('12 Acceptance Conditions and References',34)]
for title,n in groups:
 row=deepcopy(toc.rows[0]._tr);toc._tbl.append(row)
 for c,v in zip(toc.rows[-1].cells,[title,str(n)]):
  c.text=v
  for q in c.paragraphs:
   q.paragraph_format.space_after=Pt(4);q.paragraph_format.space_before=Pt(4)
   for r in q.runs:r.font.name='Arial';r.font.size=Pt(10)
  for sh in c._tc.xpath('./w:tcPr/w:shd'):sh.getparent().remove(sh)
d.core_properties.title='ScholarMatch Pakistan Software Requirements Specification'
d.core_properties.author='Ujala Waseem; Amna Nawaz; Bushra Meraj'
d.core_properties.subject='CS-UEM-BSP-F25M7'
d.save(FINAL)
# Restore untouched source package parts byte-for-byte after python-docx serialization.
with ZipFile(REF) as src,ZipFile(FINAL) as z:
 parts={n:z.read(n) for n in z.namelist()}
 for n in src.namelist():
  if n.startswith(('word/theme/','word/media/','word/header')) or n in ['word/numbering.xml','word/fontTable.xml']:
   parts[n]=src.read(n)
# Source footer's page-number text box clips two-digit numbers. Preserve its
# copyright/rule appearance but use an unrestricted paragraph PAGE field.
from lxml import etree
for n in list(parts):
 if n.startswith('word/footer') and n.endswith('.xml'):
  root=etree.Element(qn('w:ftr'),nsmap={'w':'http://schemas.openxmlformats.org/wordprocessingml/2006/main'})
  q=OxmlElement('w:p');pr=OxmlElement('w:pPr');border=OxmlElement('w:pBdr');top=OxmlElement('w:top')
  for k,v in [('val','single'),('sz','16'),('space','3'),('color','000000')]:top.set(qn('w:'+k),v)
  border.append(top);pr.append(border)
  tabs=OxmlElement('w:tabs');tab=OxmlElement('w:tab');tab.set(qn('w:val'),'right');tab.set(qn('w:pos'),'9072');tabs.append(tab);pr.append(tabs)
  spacing=OxmlElement('w:spacing');spacing.set(qn('w:before'),'0');spacing.set(qn('w:after'),'0');pr.append(spacing);q.append(pr)
  run=OxmlElement('w:r');rpr=OxmlElement('w:rPr');font=OxmlElement('w:rFonts');font.set(qn('w:ascii'),'Arial');rpr.append(font);sz=OxmlElement('w:sz');sz.set(qn('w:val'),'16');rpr.append(sz);run.append(rpr);txt=OxmlElement('w:t');txt.text='© University of Education';run.append(txt);q.append(run)
  run=OxmlElement('w:r');run.append(OxmlElement('w:tab'));q.append(run)
  field=OxmlElement('w:fldSimple');field.set(qn('w:instr'),' PAGE ');run=OxmlElement('w:r');txt=OxmlElement('w:t');txt.text='1';run.append(txt);field.append(run);q.append(field);root.append(q)
  parts[n]=etree.tostring(root,encoding='UTF-8',xml_declaration=True,standalone=True)
with ZipFile(FINAL,'w',ZIP_DEFLATED) as z:
 for n,v in parts.items():z.writestr(n,v)
(ROOT/'planned-pages.json').write_text(json.dumps(pages,indent=2))
print(str(FINAL));print('Planned pages',len(pages)+1)
