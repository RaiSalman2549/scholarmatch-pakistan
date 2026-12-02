from pathlib import Path
from pypdf import PdfReader
from PIL import Image,ImageDraw
from zipfile import ZipFile
from lxml import etree
import json
root=Path('docs/srs-work');pdf=PdfReader(root/'render-tnr/ScholarMatch_Pakistan_SRS_Times_New_Roman.pdf')
assert len(pdf.pages)==34,len(pdf.pages)
for n,title in json.loads((root/'planned-pages.json').read_text()):assert title in pdf.pages[n-1].extract_text(),(n,title)
with ZipFile('docs/deliverables/ScholarMatch_Pakistan_SRS_Times_New_Roman.docx') as z:
 for name in z.namelist():
  if name.startswith('word/') and name.endswith('.xml'):
   tree=etree.fromstring(z.read(name));ns={'w':'http://schemas.openxmlformats.org/wordprocessingml/2006/main'}
   for f in tree.findall('.//w:rFonts',ns):assert f.get('{'+ns['w']+'}ascii')=='Times New Roman'
files=sorted((root/'render-tnr').glob('page-*.png'),key=lambda p:int(p.stem.split('-')[1]))
for k in range(0,len(files),8):
 out=Image.new('RGB',(1600,1100),'#ddd')
 for i,p in enumerate(files[k:k+8]):
  im=Image.open(p);im.thumbnail((390,515));out.paste(im,((i%4)*400,(i//4)*550));ImageDraw.Draw(out).text(((i%4)*400+10,(i//4)*550+520),p.name,fill='black')
 out.save(root/f'tnr-sheet-{k//8+1}.png')
print('Verified Times New Roman throughout; 34 pages; contents page numbers unchanged.')
