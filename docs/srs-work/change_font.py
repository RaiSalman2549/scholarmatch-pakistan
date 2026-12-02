from pathlib import Path
from zipfile import ZipFile, ZIP_DEFLATED
from lxml import etree
import hashlib, subprocess, sys
root=Path('docs/srs-work')
script=(root/'diagrams.py').read_text(encoding='utf-8-sig').replace("arialbd.ttf","timesbd.ttf").replace("arial.ttf","times.ttf").replace("parent/'diagrams'","parent/'diagrams-tnr'")
(root/'diagrams_tnr.py').write_text(script,encoding='utf-8')
subprocess.run([sys.executable,str(root/'diagrams_tnr.py')],check=True)
images={hashlib.sha256(p.read_bytes()).hexdigest():(root/'diagrams-tnr'/p.name).read_bytes() for p in (root/'diagrams').glob('*.png')}
ns={'w':'http://schemas.openxmlformats.org/wordprocessingml/2006/main'}
W='{'+ns['w']+'}'
src=Path('docs/deliverables/ScholarMatch_Pakistan_SRS.docx')
out=src.with_name('ScholarMatch_Pakistan_SRS_Times_New_Roman.docx')
count=0
with ZipFile(src) as z, ZipFile(out,'w',ZIP_DEFLATED) as dest:
 for info in z.infolist():
  data=z.read(info.filename)
  if info.filename.startswith('word/media/'):
   key=hashlib.sha256(data).hexdigest()
   if key in images:data=images[key];count+=1
  if info.filename.startswith('word/') and info.filename.endswith('.xml'):
   tree=etree.fromstring(data)
   for run in tree.findall('.//w:r',ns):
    pr=run.find('w:rPr',ns)
    if pr is None:pr=etree.Element(W+'rPr');run.insert(0,pr)
    if pr.find('w:rFonts',ns) is None:pr.insert(0,etree.Element(W+'rFonts'))
   for font in tree.findall('.//w:rFonts',ns):
    for key in list(font.attrib):
     if key.endswith('Theme'):del font.attrib[key]
    for key in ['ascii','hAnsi','eastAsia','cs']:font.set(W+key,'Times New Roman')
   data=etree.tostring(tree,encoding='UTF-8',xml_declaration=True,standalone=True)
  dest.writestr(info,data)
assert count==12,count
print(out.resolve());print('Diagram fonts updated:',count)
