"""Копія сайту з відносними шляхами для перегляду як артефакт (python3 deploy/make_preview.py /tmp/preview)."""
import os,re,glob,shutil,sys,json
from urllib.parse import quote,unquote
SRC=os.path.dirname(os.path.dirname(os.path.abspath(__file__)));DST=sys.argv[1]
shutil.rmtree(DST,ignore_errors=True);os.makedirs(DST)
for n in ['index.html','assets','courses','projects','about','business','trainings','events','partners','blog','post','volunteer','career-consulting','404']:
    p=os.path.join(SRC,n);(shutil.copytree if os.path.isdir(p) else shutil.copy)(p,os.path.join(DST,n))
shutil.rmtree(os.path.join(DST,'assets/docs'),ignore_errors=True);os.chdir(DST)
for path in glob.glob('./**/*.html',recursive=True):
    rel=os.path.relpath('.',os.path.dirname(path));pre='' if rel=='.' else rel+'/'
    s=open(path,encoding='utf-8').read()
    def fx(m):
        a,u=m.group(1),m.group(2)
        if not u.startswith('/') or u.startswith('//'):return m.group(0)
        p,_,fr=u.partition('#');p=unquote(p).lstrip('/')
        if p.startswith('assets/docs/'):return f'{a}="https://www.setup.org.ua/"'
        if p=='send.php':return m.group(0)
        p='index.html' if p=='' else p+'index.html' if p.endswith('/') else p if '.' in p.rsplit('/',1)[-1] else p+'/index.html'
        return f'{a}="{pre}{quote(p)}{"#"+fr if fr else ""}"'
    s=re.sub(r'(href|src)="([^"]*)"',fx,s)
    s=re.sub(r"url\('(/assets/[^']+)'\)",lambda m:f"url('{pre}{m.group(1)[1:]}')",s)
    open(path,'w',encoding='utf-8').write(s)
CSS=open('assets/css/site.css').read()
for path in glob.glob('./**/*.html',recursive=True):
    rel=os.path.relpath('.',os.path.dirname(path));pre='' if rel=='.' else rel+'/'
    s=open(path,encoding='utf-8').read()
    css=CSS.replace('url(/assets/fonts/','url('+pre+'assets/fonts/')
    s=re.sub(r'<link rel="stylesheet" href="[^"]*site\.css">',lambda m:'<style>'+css+'</style>',s)
    s=re.sub(r'<link rel="preload"[^>]*>','',s)
    open(path,'w',encoding='utf-8').write(s)
fs=[{'as':os.path.join(d,f)[2:],'path':os.path.join(DST,os.path.join(d,f)[2:])} for d,_,ff in os.walk('.') for f in ff]
fs.sort(key=lambda x:(x['as']!='index.html',x['as']));json.dump(fs,open('/tmp/files.json','w'),ensure_ascii=False);print(len(fs))
