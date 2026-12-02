from PIL import Image,ImageDraw
from pathlib import Path
files=sorted(Path('docs/srs-work/render-approved').glob('page-*.png'),key=lambda p:int(p.stem.split('-')[1]))
for k in range(0,len(files),8):
 out=Image.new('RGB',(1600,1100),'#ddd')
 for i,p in enumerate(files[k:k+8]):
  im=Image.open(p);im.thumbnail((390,515));out.paste(im,((i%4)*400,(i//4)*550));ImageDraw.Draw(out).text(((i%4)*400+10,(i//4)*550+520),p.name,fill='black')
 out.save(f'docs/srs-work/approved-sheet-{k//8+1}.png')


