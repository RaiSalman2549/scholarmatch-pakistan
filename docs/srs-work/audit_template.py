from docx import Document
from lxml import etree
from zipfile import ZipFile
from pathlib import Path
import hashlib,json
p=Path('C:/Users/Rai/Downloads/Sample for Software Requirement Specification - Copy.docx');d=Document(p)
for i,t in enumerate(d.tables): print(i,len(t.rows),len(t.columns),[c.width.inches for c in t.columns])
for i,p1 in enumerate(d.paragraphs):
 if p1._p.xpath('./w:pPr/w:sectPr'): print('SECTION END',i)
print('footer',[(i,s.footer.paragraphs[0].text) for i,s in enumerate(d.sections)])
parts={n:{'size':len(v),'sha256':hashlib.sha256(v).hexdigest()} for n in ZipFile(p).namelist() for v in [ZipFile(p).read(n)]}
Path('docs/srs-work/package-baseline.json').write_text(json.dumps(parts,indent=2))
Path('docs/srs-work/artifact.md').write_text('''# ScholarMatch SRS template contract
Reference: C:/Users/Rai/Downloads/Sample for Software Requirement Specification - Copy.docx
SHA256: '''+hashlib.sha256(p.read_bytes()).hexdigest()+'''
Reference has 8 rendered pages and 8 section definitions. Render evidence: template-render/page-1.png through page-8.png. Package inventory: package-baseline.json. Text/style inventory: template.txt.
Preserve university logo image, university name, cover labels and academic layout, footer copyright and page number presentation. Cover uses US Letter, 1.0972 inch side margins, 1.0417 inch top and 1.0278 inch bottom. Body reuses final reference section's Letter page and 1-inch margins. Source intermediate sections are artifacts of the specimen pagination and will be replaced with the final body pattern as content expands. Empty pages and isolated specimen title are removed as editable content slots.
Cover semantic slots: document.xml body paragraphs 9 project name, 17 supervisor, 23 project ID, table 0 member rows. Replace with proposal cover names and IDs; clone member row for third member. Retain logo and source cover typography (Times New Roman, 14 point metadata; 18 point title). Remove spare blank paragraphs if required for third member and longer project title. Keep university footer.
Body slots: all content after cover is editable. Replace exam FR and NFR tables with ScholarMatch FR/NFR tables using the same No, Requirement, Description columns, gray header, Arial body, thin grid. Add introduction, numbered diagrams, use cases, data requirements, traceability and acceptance pages for requested full SRS. Use 12 point Arial text and 14 point bold section headings derived from source body. Tables may use 10.5 to 11 point Arial with adequate padding. Repeat column headers.
Preserve-only package parts: theme, numbering, fontTable, logo media, original footer/header parts, styles unless additional heading style required. document.xml, document relationships, content types, core properties and settings may change for content and figures. Source file is never modified. Footer rels retained. New diagrams are embedded high-resolution PNGs; captions and explanations remain editable Word text.
Use explicit content page breaks for stable navigation. Body content and diagram pages replace specimen content; additional sections/pages are expected scope expansion. Compare page geometry, cover identity, footer and tables to reference; inspect all rendered final pages. Numeric requirements beyond proposal are labelled acceptance targets rather than achieved measurements.
''',encoding='utf8')
