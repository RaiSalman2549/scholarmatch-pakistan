from pathlib import Path
from zipfile import ZipFile
from docx import Document
from pypdf import PdfReader
import hashlib,json,re
r=Path('C:/Users/Rai/Downloads/Sample for Software Requirement Specification - Copy.docx');f=Path('docs/deliverables/ScholarMatch_Pakistan_SRS.docx');d=Document(f)
text='\n'.join(p.text for p in d.paragraphs)+'\n'+'\n'.join(c.text for t in d.tables for row in t.rows for c in row.cells)
assert all(f'FR{i}' in text for i in range(1,31))
assert all(f'NFR{i}' in text for i in range(1,13))
assert all(f'AT{i}' in text for i in range(1,16))
assert 'Online Examination System' not in text
pdf=PdfReader('docs/srs-work/render-approved/ScholarMatch_Pakistan_SRS.pdf');assert len(pdf.pages)==34
plan=json.loads(Path('docs/srs-work/planned-pages.json').read_text())
for n,title in plan:assert title in pdf.pages[n-1].extract_text(),(n,title)
with ZipFile(r) as a,ZipFile(f) as b:
 keep=[n for n in a.namelist() if n.startswith(('word/media/','word/theme/')) or n in ['word/numbering.xml','word/fontTable.xml']]
 assert all(a.read(n)==b.read(n) for n in keep)
summary={'pages':34,'functional_requirements':30,'nonfunctional_requirements':12,'figures':12,'usecases':7,'acceptance_tests':15,'template_sha256':hashlib.sha256(r.read_bytes()).hexdigest(),'final_bytes':f.stat().st_size,'toc_checked':True,'source_preserve_parts_checked':keep,'notes':'Footer replaced to avoid two-digit page-number clipping. Blank template pages removed. Diagram and table page images reviewed.'}
Path('docs/srs-work/qa-result.json').write_text(json.dumps(summary,indent=2))
print(json.dumps(summary,indent=2))
