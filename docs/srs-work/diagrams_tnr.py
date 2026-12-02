from pathlib import Path
from PIL import Image, ImageDraw, ImageFont
import math

class Shape:
 def __init__(self,*args,**kw):self.args=args;self.kw=kw
class Rectangle(Shape):pass
class FancyBboxPatch(Shape):pass
class Ellipse(Shape):pass
class Polygon(Shape):pass
class Circle(Shape):pass
class Canvas:
 def __init__(self,h):
  self.im=Image.new('RGB',(2000,int(2000*h/8)),'white');self.draw=ImageDraw.Draw(self.im);self.w,self.h=self.im.size
 def xy(self,p):return (p[0]*self.w/100,(100-p[1])*self.h/100)
 def set_xlim(self,*a):pass
 def set_ylim(self,*a):pass
 def axis(self,*a):pass
 def subplots_adjust(self,*a):pass
 def text(self,x,y,t,fontsize=10,**kw):
  font=ImageFont.truetype('C:/Windows/Fonts/timesbd.ttf' if kw.get('weight')=='bold' else 'C:/Windows/Fonts/times.ttf',int(fontsize*self.w/(8*72)))
  b=self.draw.multiline_textbbox((0,0),t,font=font,align='center',spacing=4);w=b[2]-b[0];h=b[3]-b[1];xx,yy=self.xy((x,y));pos=(xx-w/2,yy-h/2-b[1])
  if kw.get('bbox'):self.draw.rectangle((xx-w/2-3,yy-h/2-3,xx+w/2+3,yy+h/2+3),fill='white')
  self.draw.multiline_text(pos,t,font=font,fill='black',align='center',spacing=4)
 def add_patch(self,s):
  fill=s.kw.get('facecolor',s.kw.get('color','white'));fill=None if s.kw.get('fill')==False else fill
  outline=s.kw.get('edgecolor','black');width=3
  if isinstance(s,Polygon):self.draw.polygon([self.xy(x) for x in s.args[0]],fill=fill,outline=outline,width=width);return
  if isinstance(s,Circle):
   (x,y),r=s.args;coords=[self.xy((x-r,y+r)),self.xy((x+r,y-r))];self.draw.ellipse(coords,fill=fill,outline=outline,width=width);return
  (x,y),w,h=s.args[:3]
  if isinstance(s,Ellipse):x-=w/2;y-=h/2
  coords=[self.xy((x,y+h)),self.xy((x+w,y))]
  if isinstance(s,Ellipse):self.draw.ellipse(coords,fill=fill,outline=outline,width=width)
  elif isinstance(s,FancyBboxPatch):self.draw.rounded_rectangle(coords,radius=22,fill=fill,outline=outline,width=width)
  else:self.draw.rectangle(coords,fill=fill,outline=outline,width=width)
 def line(self,a,b,dash=False,color='#333333'):
  a=self.xy(a);b=self.xy(b)
  if not dash:self.draw.line([a,b],fill=color,width=3);return
  length=math.dist(a,b);n=max(1,int(length/15))
  for i in range(0,n,2):self.draw.line([(a[0]+(b[0]-a[0])*i/n,a[1]+(b[1]-a[1])*i/n),(a[0]+(b[0]-a[0])*min(i+1,n)/n,a[1]+(b[1]-a[1])*min(i+1,n)/n)],fill=color,width=2)
 def plot(self,x,y,*args,**kw):
  for a,b in zip(list(zip(x,y)),list(zip(x,y))[1:]):self.line(a,b,'--' in args,kw.get('c',kw.get('color','#333333')))
 def annotate(self,t,xy,xytext,arrowprops):
  self.line(xytext,xy,arrowprops.get('linestyle')=='--')
  if arrowprops['arrowstyle']=='->':
   a=self.xy(xytext);b=self.xy(xy);ang=math.atan2(b[1]-a[1],b[0]-a[0]);L=17
   self.draw.line([(b[0]-L*math.cos(ang-.4),b[1]-L*math.sin(ang-.4)),b,(b[0]-L*math.cos(ang+.4),b[1]-L*math.sin(ang+.4))],fill='#333333',width=3)
 def savefig(self,path,**kw):self.im.save(path)

OUT=Path(__file__).parent/'diagrams-tnr'; OUT.mkdir(exist_ok=True)
def canvas(h=9):
 fig=Canvas(h);return fig,fig
def box(ax,x,y,w,h,text,kind='box',fs=10):
 kw=dict(facecolor='#f4f4f4',edgecolor='#222222',linewidth=1.2)
 if kind=='ellipse': p=Ellipse((x+w/2,y+h/2),w,h,**kw)
 elif kind=='diamond': p=Polygon([(x+w/2,y),(x+w,y+h/2),(x+w/2,y+h),(x,y+h/2)],**kw)
 elif kind=='round': p=FancyBboxPatch((x,y),w,h,boxstyle='round,pad=.25,rounding_size=2',**kw)
 else: p=Rectangle((x,y),w,h,**kw)
 ax.add_patch(p);ax.text(x+w/2,y+h/2,text,ha='center',va='center',fontsize=fs)
def arrow(ax,a,b,label='',dashed=False,via=None,fs=9):
 pts=[a]+(via or [])+[b]
 for i in range(len(pts)-1):
  ax.annotate('',xy=pts[i+1],xytext=pts[i],arrowprops=dict(arrowstyle='->' if i==len(pts)-2 else '-',color='#333',lw=1.15,linestyle='--' if dashed else '-'))
 if label:
  x,y=pts[len(pts)//2-1]; xx,yy=pts[len(pts)//2];ax.text((x+xx)/2,(y+yy)/2+1.4,label,ha='center',va='center',fontsize=fs,bbox=dict(facecolor='white',edgecolor='none',pad=1))
def text(ax,x,y,t,fs=10,**kw):ax.text(x,y,t,fontsize=fs,ha='center',va='center',**kw)
def actor(ax,x,y,name):
 ax.add_patch(Circle((x,y+5),1.6,fill=False));ax.plot([x,x],[y+3.4,y-3],c='black');ax.plot([x-3,x+3],[y+1,y+1],c='black');ax.plot([x-3,x,x+3],[y-7,y-3,y-7],c='black');text(ax,x,y-11,name,9)
def save(fig,name):fig.savefig(OUT/(name+'.png'))

# UML use cases: authentication is a precondition, not a spurious include on every case.
fig,ax=canvas();ax.add_patch(Rectangle((21,4),59,93,fill=False,lw=1.3));text(ax,50,94,'ScholarMatch Pakistan',12,weight='bold');actor(ax,8,73,'Student /\npublic visitor');actor(ax,8,28,'Administrator');actor(ax,92,42,'External AI\n(optional)')
cases=[(68,'UC1 Browse and inspect'),(56,'UC2 Match eligibility'),(44,'UC3 Save compare calendar'),(32,'UC4 Ask advisor'),(20,'UC5 Submit inquiry')]
for y,t in cases:
 box(ax,28,y,44,8,t,'ellipse',10);ax.plot([11,28],[73,y+4],c='#555',lw=.7)
box(ax,25,7,25,8,'UC6 Manage\ncatalogue','ellipse',9);ax.plot([11,25],[28,11],c='#555',lw=.7)
box(ax,52,7,25,8,'UC7 Administer\nsystem','ellipse',9);ax.plot([11,19,64,64],[28,5,5,7],c='#555',lw=.7)
arrow(ax,(72,36),(87,42),'HTTPS',fs=8)
text(ax,50,84,'Public functions require no account.\nUC6 and UC7 require an active admin session.',9)
save(fig,'01-usecase')

fig,ax=canvas(7)
box(ax,34,36,32,25,'0\nScholarMatch\nPakistan','round',13)
box(ax,1,39,22,18,'Student /\npublic visitor');box(ax,38,81,25,12,'Administrator');box(ax,77,39,22,18,'External AI\n(optional)')
arrow(ax,(23,53),(34,53),'Queries, profile,\nquestion, inquiry',fs=8)
arrow(ax,(34,41),(23,41),'Records, results,\nreply, receipt',fs=8)
arrow(ax,(45,81),(45,61),'Credentials, edits,\nsettings, review',fs=8)
arrow(ax,(57,61),(57,81),'Admin status,\nrecords, metrics',fs=8)
arrow(ax,(66,53),(77,53),'Bounded prompt',fs=8)
arrow(ax,(77,41),(66,41),'Reply / failure',fs=8)
text(ax,50,19,'Official provider pages are external navigation destinations.\nAdministrators review sources manually; there is no scraping feed.',10)
save(fig,'02-context')

fig,ax=canvas(9)
box(ax,1,86,22,10,'Student / visitor');box(ax,77,86,22,10,'Administrator')
for x,y,w,h,t,k in [(1,63,27,12,'1.0 Discover and\nshortlist','round'),(36,63,27,12,'2.0 Evaluate\neligibility','round'),(1,32,27,12,'3.0 Advise','round'),(36,32,27,12,'4.0 Handle\ninquiries','round'),(72,63,27,12,'5.0 Administer\nand verify','round'),(34,51,32,6,'D1 Catalogue + criteria','box'),(72,32,27,12,'D3 Admin + settings\n+ operational logs','box'),(36,17,27,6,'D2 Inquiries','box'),(1,6,27,9,'External AI\n(optional)','box')]:box(ax,x,y,w,h,t,k,9)
arrow(ax,(10,86),(10,75),'Query / IDs',fs=8);arrow(ax,(22,75),(22,86),'Records',fs=8)
arrow(ax,(23,90),(49,75),'Profile',fs=8);arrow(ax,(55,75),(23,95),'Results',fs=8)
arrow(ax,(4,86),(4,44),'Question',via=[(0,81),(0,47)],fs=8)
arrow(ax,(28,38),(31,90),'Reply',via=[(31,38)],fs=8)
arrow(ax,(23,88),(63,44),'Inquiry',via=[(67,88),(67,44)],fs=8)
arrow(ax,(59,44),(23,92),'Receipt',via=[(64,80)],fs=8)
arrow(ax,(85,86),(85,75),'Edits / login',fs=8);arrow(ax,(96,75),(96,86),'Admin views',fs=8)
arrow(ax,(34,54),(21,63),'Records',fs=8);arrow(ax,(49,57),(49,63),'Criteria',fs=8)
arrow(ax,(39,51),(23,44),'Public context',fs=8)
arrow(ax,(77,63),(66,55),'Updates',fs=8);arrow(ax,(66,57),(77,68),'Records',fs=8)
arrow(ax,(49,32),(49,23),'Inquiry',fs=8);arrow(ax,(63,20),(85,63),'Review data',via=[(69,20),(69,59)],fs=8)
arrow(ax,(89,63),(89,44),'Audit / settings',fs=8);arrow(ax,(78,44),(78,63),'Auth / config',fs=8)
arrow(ax,(9,32),(9,15),'Prompt',fs=8);arrow(ax,(22,15),(22,32),'Reply / failure',fs=8)
text(ax,62,6,'Browser stores IDs only. Matching and chat\ncontent have no persistent data store.',9)
save(fig,'03-dfd1')

fig,ax=canvas(8)
box(ax,1,81,22,10,'Student');box(ax,73,81,26,10,'D1 Catalogue\nand criteria')
for x,y,w,h,t in [(33,79,32,13,'2.1 Validate profile'),(33,58,32,13,'2.2 Evaluate mandatory\nrules and uncertainty'),(33,36,32,13,'2.3 Assign label and\ncalculate six weights'),(33,14,32,13,'2.4 Sort and explain\nrecommendations')]:box(ax,x,y,w,h,t,'round',10)
arrow(ax,(23,86),(33,86),'Profile');arrow(ax,(33,82),(20,82),'Errors',via=[(27,75),(20,75)],fs=8)
arrow(ax,(49,79),(49,71),'Valid profile');arrow(ax,(73,81),(65,65),'Rules / dates',fs=8)
arrow(ax,(49,58),(49,49),'Passed / failed / unknown',fs=9)
arrow(ax,(49,36),(49,27),'Label, points, reasons',fs=9)
arrow(ax,(33,20),(12,81),'Results',via=[(12,20)],fs=9)
box(ax,73,38,26,12,'D3 Settings');arrow(ax,(73,44),(65,44),'Weights',fs=8)
text(ax,50,4,'All profile processing is transient. Failed rules cannot be overridden by scores.',9)
save(fig,'04-dfd2')

fig,ax=canvas(9)
box(ax,30,58,40,33,'scholarships\n──────────────────\nPK id\nFK provider_id, type_id\nFK institution_provider_id (nullable)\nname, thresholds, income_limit\nopening_date, closing_date\nis_verified, record_status',fs=9)
box(ax,0,77,25,16,'providers\n────────────\nPK id\nname, website',fs=9);box(ax,75,77,25,16,'scholarship_types\n────────────\nPK id, name',fs=9)
arrow(ax,(25,85),(30,85),'1 : 0..*',fs=8);arrow(ax,(75,85),(70,85),'1 : 0..*',fs=8)
arrow(ax,(25,79),(30,65),'0..1 : 0..*\ninstitution',via=[(27,72)],fs=7)
for x,jn,lookup,fk in [(0,'scholarship_fields','fields_of_study','field_id'),(26,'scholarship_domiciles','domiciles','domicile_id'),(52,'scholarship_education_\nlevels','education_levels','education_level_id'),(78,'scholarship_documents','required_documents','document_id')]:
 box(ax,x,30,22,19,jn+'\n────────────\nPK id\nFK scholarship_id\nFK '+fk,fs=7.7)
 box(ax,x,5,22,13,lookup+'\n────────────\nPK id, name',fs=8)
 arrow(ax,(x+11,18),(x+11,30),'1 : 0..*',fs=8)
 arrow(ax,(40+(x/78)*20,58),(x+11,49),'1 : 0..*',fs=8)
text(ax,50,97,'Catalogue relationships and eligibility junctions',12,weight='bold')
text(ax,50,23,'Unique pair in each junction: (scholarship_id, related_id)',8)
save(fig,'05-erd-core')

fig,ax=canvas(8)
box(ax,1,73,30,23,'admin_users\n────────────────\nPK id; UNIQUE email\npassword_hash\nrole, active',fs=10)
box(ax,65,76,32,17,'scholarships\n────────────────\nPK id; name',fs=10)
box(ax,32,45,38,23,'admin_activity_logs\n────────────────\nPK id\nFK admin_id (nullable)\nFK scholarship_id (nullable)\naction, created_at',fs=9)
arrow(ax,(20,73),(40,68),'0..1 : 0..*',fs=9);arrow(ax,(80,76),(61,68),'0..1 : 0..*',fs=9)
box(ax,1,8,30,27,'contact_inquiries\n────────────────\nPK id\nname, email\nsubject, message\nis_read, timestamps',fs=9)
box(ax,36,8,28,27,'system_settings\n────────────────\nPK id\nUNIQUE setting_key\nvalue, timestamps',fs=9)
box(ax,70,29,29,23,'ai_request_logs\n────────────────\nPK id\nprovider, outcome\ncreated_at',fs=9)
box(ax,70,1,29,23,'rate_limits\n────────────────\nPK id\nUNIQUE bucket_key\nhits, expires_at',fs=9)
text(ax,35,39,'Log foreign keys use ON DELETE SET NULL.\nThe four standalone tables have no schema foreign keys.',9)
save(fig,'06-erd-ops')

fig,ax=canvas(9)
ax.add_patch(Circle((49,96),1.4,color='black'))
box(ax,31,83,36,8,'Collect and validate profile','round');arrow(ax,(49,94),(49,91))
box(ax,31,69,36,8,'Load next active programme','round');arrow(ax,(49,83),(49,77))
box(ax,33,51,32,13,'Mandatory rule\nfailed?','diamond');arrow(ax,(49,69),(49,64))
box(ax,74,51,24,13,'Not Eligible\nExclude with reason','round',9);arrow(ax,(65,57),(74,57),'Yes')
box(ax,33,31,32,13,'Required data or\nverification missing?','diamond');arrow(ax,(49,51),(49,44),'No')
box(ax,6,30,23,13,'Potentially\nEligible','round',9);arrow(ax,(33,37),(29,37),'Yes',fs=8)
box(ax,74,30,24,13,'Eligible','round',10);arrow(ax,(65,37),(74,37),'No')
box(ax,31,14,36,9,'Score and retain explanation','round',9)
arrow(ax,(14,30),(31,18),via=[(14,18)]);arrow(ax,(86,30),(67,18),via=[(86,18)])
arrow(ax,(86,51),(67,18),via=[(99,47),(99,18)])
box(ax,34,1,30,9,'More records?','diamond',9);arrow(ax,(49,14),(49,10));arrow(ax,(34,5),(31,73),'Yes',via=[(3,5),(3,73)],fs=9)
arrow(ax,(64,5),(76,5),'No');box(ax,76,1,18,8,'Sort / show\nresults','round',8)
arrow(ax,(94,5),(97,5));ax.add_patch(Circle((98,5),1.4,fill=False));ax.add_patch(Circle((98,5),.8,color='black'))
save(fig,'07-activity')

def sequence(name,lanes,msgs,notes):
 fig,ax=canvas(8);xs=[8+i*84/(len(lanes)-1) for i in range(len(lanes))]
 for x,l in zip(xs,lanes):box(ax,x-8,88,16,9,l,fs=9);ax.plot([x,x],[13,88],'--',color='#777',lw=.8)
 for y,i,j,t,ret in msgs:arrow(ax,(xs[i],y),(xs[j],y),t,ret,fs=8.7)
 text(ax,50,5,notes,9);save(fig,name)
sequence('08-sequence-match',['Student','Browser','PHP endpoint','Matching\nservice','Database'],[(81,0,1,'Complete four steps',False),(73,1,2,'POST validated profile',False),(65,2,4,'Read active records and weights',False),(57,4,2,'Catalogue and settings',True),(49,2,3,'Evaluate(profile, records, weights)',False),(41,3,2,'Labels, points, reasons',True),(33,2,1,'JSON results or validation errors',True),(25,1,0,'Display and allow edits',True)],'Profile exists only in browser/request memory. No profile INSERT or session write.\nInvalid input returns errors before matching; a database failure returns a safe error.')
sequence('09-sequence-advisor',['Student','Browser','Advisor\nservice','External AI'],[(81,0,1,'Ask question',False),(72,1,2,'Question + bounded history',False),(63,2,1,'If rejected: validation / rate error',True),(54,2,3,'If enabled: bounded public context',False),(45,3,2,'Reply OR failure / timeout',True),(36,2,1,'Safe reply; built-in on failure',True),(27,1,0,'Render text and source links',True)],'Before the optional request: validate roles, limits and sensitive-data patterns.\nDisabled AI skips the remote call. Log provider, outcome and time only.')

fig,ax=canvas(8)
for x,y,w,h,t in [(1,69,29,24,'PublicController\n──────────────\n+ catalogue(filters)\n+ match(profile)\n+ contact(inquiry)'),(35,69,30,24,'MatchingService\n──────────────\n- weights\n+ evaluate(record, profile)\n+ rank(results)'),(70,69,29,24,'ScholarshipModel\n──────────────\n+ findPublic(filters)\n+ findById(id)\n+ saveWithRelations()'),(1,24,29,25,'AdvisorService\n──────────────\n+ reply(question, history)\n+ builtInReply(context)\n+ validateInput()'),(35,24,30,25,'AIService\n──────────────\n+ request(context)\n+ parseReply()\n+ handleFailure()'),(70,24,29,25,'AdminController\n──────────────\n+ authenticate()\n+ updateScholarship()\n+ updateSettings()')]:box(ax,x,y,w,h,t,fs=9)
arrow(ax,(30,81),(35,81),'uses',True,fs=8);arrow(ax,(15,93),(84,93),'reads catalogue',True,via=[(15,98),(84,98)],fs=8)
arrow(ax,(14,69),(14,49),'uses',True,fs=8);arrow(ax,(30,37),(35,37),'optional',True,fs=8)
arrow(ax,(84,49),(84,69),'uses',True,fs=8)
text(ax,50,10,'Design-level responsibilities; controller names group related PHP handlers.\nDashed arrows denote dependencies, not inheritance.\nMatchingService and advisor services remain separate.',10)
save(fig,'10-class')

fig,ax=canvas(8)
box(ax,3,73,94,23,'Client device\nBrowser: HTML, CSS, Bootstrap, JavaScript, Fetch\nMemory: matcher profile and chat | localStorage: saved / comparison IDs',fs=11)
box(ax,3,35,61,24,'Application host\nApache 2.4 + PHP 8.1+\nControllers, models, matching and advisor services\nServer-side configuration and credentials',fs=10)
box(ax,71,35,27,24,'Optional external\nGroq / Gemini\nHTTPS endpoint',fs=10)
box(ax,3,1,61,21,'Database host or same local machine\nMySQL 8 / compatible MariaDB\nInnoDB, utf8mb4, 17 tables',fs=10)
arrow(ax,(28,73),(28,59),'HTTP local demo / HTTPS deployment',fs=9);arrow(ax,(48,59),(48,73),'HTML / JSON / local assets',fs=8)
arrow(ax,(64,48),(71,48),'HTTPS',fs=8)
arrow(ax,(27,35),(27,22),'PDO queries / transactions',fs=9)
text(ax,83,10,'No browser access\nto database or\nAPI credentials.',10)
save(fig,'11-deployment')

fig,ax=canvas(7)
box(ax,2,60,25,16,'Archived');box(ax,38,60,25,16,'Active');box(ax,74,60,24,16,'Deleted')
arrow(ax,(38,72),(27,72),'Archive',fs=9);arrow(ax,(27,63),(38,63),'Restore',fs=9);arrow(ax,(63,69),(74,69),'Confirm delete',fs=8)
arrow(ax,(14,60),(85,60),'Confirm delete',via=[(14,53),(85,53)],fs=8)
for x,t in [(0,'Unconfirmed'),(26,'Upcoming'),(52,'Open'),(78,'Closed')]:box(ax,x,18,22,13,t,fs=9)
arrow(ax,(50,60),(50,43),'Derive public status from dates and verification',fs=9)
for x in [11,37,63,89]:arrow(ax,(50,43),(x,31))
text(ax,50,6,'Record lifecycle is stored. Public date status is computed, not stored.\nArchived records are excluded; deletion is irreversible after confirmation.',10)
save(fig,'12-state')
print('Created',len(list(OUT.glob('*.png'))),'diagrams')

# Clean DFD layout uses repeated entities/stores, a standard way to avoid crossings.
fig,ax=canvas(9)
def flowpair(a,b,up,down):
 arrow(ax,(a[0],a[1]+1.8),(b[0],b[1]+1.8),up,fs=8)
 arrow(ax,(b[0],b[1]-1.8),(a[0],a[1]-1.8),down,fs=8)
for y,num,label,inp,out in [(88,'1.0','Discover and\nshortlist','Query / IDs','Records'),(69,'2.0','Evaluate\neligibility','Profile','Results'),(48,'3.0','Advise','Question','Reply'),(27,'4.0','Handle inquiries','Inquiry','Receipt'),(10,'5.0','Administer\nand verify','Login / edits','Admin views')]:
 box(ax,1,y-5,20,10,'Administrator' if num=='5.0' else 'Student / visitor',fs=9)
 box(ax,40,y-5,23,10,num+'\n'+label,'round',9)
 flowpair((21,y),(40,y),inp,out)
 if num=='1.0':
  box(ax,82,y-5,17,10,'D1\nCatalogue',fs=9);arrow(ax,(82,y),(63,y),'Records',fs=8)
 elif num=='2.0':
  box(ax,82,y,17,8,'D1 Catalogue',fs=8);box(ax,82,y-9,17,6,'D3 Settings',fs=8)
  arrow(ax,(82,y+4),(63,y+2),'Rules',fs=8);arrow(ax,(82,y-6),(63,y-2),'Weights',fs=8)
 elif num=='3.0':
  box(ax,82,y+4,17,6,'D1 Catalogue',fs=8);box(ax,82,y-4,17,7,'External AI',fs=8);box(ax,82,y-13,17,7,'D3 Settings/logs',fs=7.5)
  arrow(ax,(82,y+8),(63,y+4),'Context',fs=8)
  flowpair((63,y),(82,y),'Prompt','Reply')
  arrow(ax,(63,y-4),(82,y-10),'Outcome / config',fs=8);arrow(ax,(82,y-10),(63,y-4))
 elif num=='4.0':
  box(ax,82,y-4,17,9,'D2 Inquiries',fs=8);arrow(ax,(63,y),(82,y),'New inquiry',fs=8)
 else:
  box(ax,82,y+5,17,6,'D1 Catalogue',fs=8);box(ax,82,y-2,17,6,'D2 Inquiries',fs=8);box(ax,82,y-9,17,6,'D3 Admin / logs',fs=8)
  for a,b,label in [((63,y+4),(82,y+8),'Records / edits'),((63,y),(82,y+1),'Inquiries / state'),((63,y-4),(82,y-6),'Auth / settings / log')]:
   arrow(ax,a,b,label,fs=8);arrow(ax,b,a)
text(ax,50,98,'Level 1 DFD — repeated boxes refer to the same entity or store',10)
save(fig,'03-dfd1')
