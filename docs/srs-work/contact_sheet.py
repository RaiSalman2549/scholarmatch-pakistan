from PIL import Image,ImageOps,ImageDraw
from pathlib import Path
files=list(Path('docs/srs-work/template-render').glob('page-*.png'))
out=Image.new('RGB',(4*480,2*660),'#ddd')
for i,p in enumerate(files):
 im=Image.open(p); im.thumbnail((470,625)); out.paste(im,((i%4)*480,(i//4)*660)); ImageDraw.Draw(out).text(((i%4)*480+10,(i//4)*660+630),p.name,fill='black')
out.save('docs/srs-work/template-contact.png')
