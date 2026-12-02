from docx import Document
from pathlib import Path
from zipfile import ZipFile
import json
out=Path('docs/srs-work')
for tag,filename in [('template','Sample for Software Requirement Specification - Copy.docx'),('proposal','ScholarMatch_Proposal_Updated .docx')]:
 p=Path('C:/Users/Rai/Downloads')/filename
 d=Document(p)
 lines=[]
 for i,x in enumerate(d.paragraphs):
  lines.append(f'P{i} [{x.style.name}] {x.text} '+str([(r.text,r.font.name,r.font.size.pt if r.font.size else None,r.bold) for r in x.runs]) if tag=='template' else x.text)
 for i,t in enumerate(d.tables):
  lines.append(f'TABLE {i} rows={len(t.rows)} cols={len(t.columns)} widths={[c.width.inches for c in t.columns]}')
  lines.extend(' | '.join(c.text for c in row.cells) for row in t.rows)
 for s in d.sections: lines.append('SECTION '+str([getattr(s,k).inches if getattr(s,k) else None for k in ['page_width','page_height','top_margin','bottom_margin','left_margin','right_margin','header_distance','footer_distance']]))
 (out/(tag+'.txt')).write_text('\n'.join(lines),encoding='utf8')
 if tag=='template':
  print('\n'.join(lines[:80]))
  print('STYLES',[(s.name,s.font.name,s.font.size.pt if s.font.size else None) for s in d.styles if s.type==1])
