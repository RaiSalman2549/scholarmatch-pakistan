from pypdf import PdfReader
from pathlib import Path
p=Path('docs/srs-work/render-approved/ScholarMatch_Pakistan_SRS.pdf')
doc=PdfReader(p).pages
for i,p in enumerate(doc):
 t=p.extract_text();lines=[s for s in t.splitlines() if s.strip()];print(i+1,' | '.join(lines[2:4]),'...',len(t))




