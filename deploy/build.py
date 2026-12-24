"""Збирає статичний сайт SetUp з deploy/content.py за макетом Figma «SetUP Website».
Запуск з кореня репозиторію: python3 deploy/build.py   (папка deploy/ на сайт не потрапляє)"""
import os, html, json, re, datetime, sys
from urllib.parse import quote
ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__))); os.chdir(ROOT)
sys.path.insert(0, 'deploy')
from content import *

E = lambda t: html.escape(str(t), quote=True)
IMGMAP = json.load(open('deploy/images.json')) if os.path.exists('deploy/images.json') else {}
def img(u): return IMGMAP.get(u, u) if u else u
MON = ['січня','лютого','березня','квітня','травня','червня','липня','серпня','вересня','жовтня','листопада','грудня']
def ud(d): y, m, dd = map(int, d.split('-')); return f'{dd} {MON[m-1]} {y}'
def slug(s): return re.sub(r'[^0-9a-zа-яіїєґ]+', '-', s.lower()).strip('-')
PAGES = []
LASTMOD = {}
LMSID = {'debate': 'debate', 'human-rights': 'hr'}
LMS = {k: json.load(open(f'lms/content/{v}.json', encoding='utf-8'))['lessons'] for k, v in LMSID.items()}

NAV = [
    ('Навчання', '/courses/', [('Усі курси', '/courses/', 'Онлайн і офлайн, із сертифікатом'), ('Debate+', '/courses/debate/', 'Дебати, аргументація, публічний виступ'), ('Human Rights+', '/courses/human-rights/', 'Права людини через дебати · безкоштовно')]),
    ('Командам', '/business/', [('Дебати для бізнесу', '/business/', 'Корпоративні програми від $1000'), ('Тренінги', '/trainings/', 'Soft skills: від півдня до тижня'), ('SetUp events', '/events/', 'Турніри, You talk, квізи під ключ')]),
    ('Про нас', '/about/', [('Хто ми', '/about/', 'Місія, історія, команда'), ('Проєкти і звіти', '/projects/', 'Для донорів і партнерів'), ('Партнери', '/partners/', 'Наші крила')]),
    ('Блог', '/blog', []),
]
ICON = {
 'Telegram': '<path d="M21.5 4.5 2.9 11.7c-1 .4-1 1.6 0 1.9l4.6 1.4 1.8 5.5c.2.7 1.1.9 1.6.4l2.6-2.4 4.7 3.5c.6.4 1.4.1 1.6-.6l3.2-15.2c.2-.9-.6-1.6-1.5-1.3ZM9.6 14.6l8.3-7.4-6.6 8.6-.3 3-1.4-4.2Z"/>',
 'Instagram': '<path d="M12 7.3a4.7 4.7 0 1 0 0 9.4 4.7 4.7 0 0 0 0-9.4Zm0 7.7a3 3 0 1 1 0-6 3 3 0 0 1 0 6Zm4.9-8.9a1.1 1.1 0 1 0 0 2.2 1.1 1.1 0 0 0 0-2.2ZM12 3c-2.4 0-2.7 0-3.7.1-3.4.2-5 1.8-5.2 5.2C3 9.3 3 9.6 3 12s0 2.7.1 3.7c.2 3.4 1.8 5 5.2 5.2 1 .1 1.3.1 3.7.1s2.7 0 3.7-.1c3.4-.2 5-1.8 5.2-5.2.1-1 .1-1.3.1-3.7s0-2.7-.1-3.7c-.2-3.4-1.8-5-5.2-5.2C14.7 3 14.4 3 12 3Zm0 1.6c2.4 0 2.6 0 3.6.1 2.4.1 3.6 1.3 3.7 3.7.1 1 .1 1.2.1 3.6s0 2.6-.1 3.6c-.1 2.4-1.3 3.6-3.7 3.7-1 .1-1.2.1-3.6.1s-2.6 0-3.6-.1c-2.4-.1-3.6-1.3-3.7-3.7-.1-1-.1-1.2-.1-3.6s0-2.6.1-3.6c.1-2.4 1.3-3.6 3.7-3.7 1-.1 1.2-.1 3.6-.1Z"/>',
 'Facebook': '<path d="M13.5 21v-7.6h2.6l.4-3h-3V8.5c0-.9.2-1.5 1.5-1.5h1.6V4.3c-.3 0-1.2-.1-2.3-.1-2.3 0-3.9 1.4-3.9 4v2.2H7.8v3h2.6V21h3.1Z"/>',
 'YouTube': '<path d="M21.6 7.2a2.5 2.5 0 0 0-1.8-1.8C18.3 5 12 5 12 5s-6.3 0-7.8.4A2.5 2.5 0 0 0 2.4 7.2 26 26 0 0 0 2 12a26 26 0 0 0 .4 4.8 2.5 2.5 0 0 0 1.8 1.8c1.5.4 7.8.4 7.8.4s6.3 0 7.8-.4a2.5 2.5 0 0 0 1.8-1.8A26 26 0 0 0 22 12a26 26 0 0 0-.4-4.8ZM10 15V9l5.2 3L10 15Z"/>'}
ARROW = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>'
AR = f'<span class="ar">{ARROW}</span>'
SPARK = '<svg class="spark" width="{s}" height="{s}" viewBox="0 0 24 24" fill="currentColor" style="{st}"><path d="M12 0c.6 6.4 5.6 11.4 12 12-6.4.6-11.4 5.6-12 12-.6-6.4-5.6-11.4-12-12C6.4 11.4 11.4 6.4 12 0Z"/></svg>'
TOPICS = ['Аргументація', 'Критичне мислення', 'Публічний виступ', 'Лідерство', 'Права людини', 'Дебати', 'Активне слухання', 'Фасилітація', 'Менеджмент']

# ---------- layout ----------
def header(active):
    items = ''
    for name, url, sub in NAV:
        on = ' class="on"' if (active == url or any(active == u or (u != '/' and active.startswith(u)) for _, u, _ in sub) or active.startswith(url) or (url == '/blog' and active.startswith('/post/'))) else ''
        subs = ''.join(f'<li><a href="{u}">{E(n)}<small>{E(d)}</small></a></li>' for n, u, d in sub)
        items += f'<li{" class=dd" if sub else ""}><a href="{url}"{on}>{E(name)}</a>' + (f'<ul>{subs}</ul>' if subs else '') + '</li>'
    return f'''<header class="hdr" id="hdr"><div class="wrap">
<a class="logo" href="/" aria-label="SetUp — головна"><img src="{img(SITE['logo'])}" alt="SetUp" width="120" height="38"></a>
<ul class="nav" id="nav">{items}</ul>
<div class="hdr-cta"><a class="btn o sm" href="/lms/">Кабінет</a><a class="btn sm" href="{SITE['donate']}" target="_blank" rel="noopener">Підтримати</a></div>
<button class="burger" aria-label="Меню" aria-controls="nav" aria-expanded="false" onclick="document.body.classList.toggle('menu-open');this.setAttribute('aria-expanded',document.body.classList.contains('menu-open'))"><span></span><span></span><span></span></button>
</div></header>'''

def footer():
    cols = ''.join(f'<div><h4>{E(n)}</h4><ul>' + ''.join(f'<li><a href="{u}">{E(x)}</a></li>' for x, u, _ in (sub or [(n, url, '')])) + '</ul></div>' for n, url, sub in NAV[:3])
    soc = ''.join(f'<a href="{u}" target="_blank" rel="noopener" aria-label="{n}"><svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor">{ICON[n]}</svg></a>' for n, u in SITE['social'])
    return f'''<footer class="ftr"><div class="wrap"><div class="fg">
<div class="sub"><img src="{img(SITE['logo'])}" alt="SetUp" style="height:40px;width:auto;align-self:flex-start;filter:brightness(0) invert(1)"><p>Освітня платформа з Вінниці. Вчимо аргументувати, слухати й вести за собою — з 2014 року.</p>
<p style="color:#fff">{E(SITE['address'])}<br><a href="mailto:{SITE['email']}">{SITE['email']}</a><br><a href="tel:{SITE['phone_href']}">{SITE['phone']}</a></p><div class="soc">{soc}</div></div>
{cols}</div>
<div class="big" aria-hidden="true">SetUp<span class="o">.</span></div>
<div class="bottom"><span>© {datetime.date.today().year} ГО «SetUp». Неприбуткова організація.</span><span><a href="/blog">Блог</a> · <a href="{SITE['offer']}">Договір публічної оферти</a> · <a href="/volunteer">Стати волонтером</a></span></div>
</div></footer>'''

JS = '''<script>
{const h=document.getElementById('hdr'),pb=document.querySelector('.progress');const sc=()=>{h.classList.toggle('sc',scrollY>20);if(pb){const d=document.documentElement;pb.style.width=(scrollY/(d.scrollHeight-innerHeight)*100)+'%'}};addEventListener('scroll',sc,{passive:true});sc();
document.querySelectorAll('.nav a').forEach(a=>a.addEventListener('click',()=>document.body.classList.remove('menu-open')));
const R=matchMedia('(prefers-reduced-motion: reduce)').matches;
document.querySelectorAll('.split').forEach(el=>{let i=0;const walk=n=>{[...n.childNodes].forEach(c=>{if(c.nodeType===3){const f=document.createDocumentFragment();c.textContent.split(/(\\s+)/).forEach(w=>{if(!w)return;if(/^\\s+$/.test(w)){f.append(w);return}const o=document.createElement('span');o.className='w';const s=document.createElement('span');s.textContent=w;s.style.setProperty('--d',(i++*0.06)+'s');o.append(s);f.append(o)});c.replaceWith(f)}else if(c.nodeType===1&&!c.classList.contains('w')){if(c.matches('.o,.nw')){const o=document.createElement('span');o.className='w';c.replaceWith(o);c.style.setProperty('--d',(i++*0.06)+'s');const s=document.createElement('span');s.append(c);o.append(s)}else walk(c)}})};walk(el)});
const sel='.sh,.card,.course,.vcard,.person,.post,.proj,.report,.ev,.tcol,.faq details,.bx,.stats>div,.mvv,.tl>div,.svcard,.infobox,.vol,.sbox>div,.fbox,.quote,.partners a,.why>*,.cta>div,.ph-panel>*,.dh-panel>*';
const io=new IntersectionObserver(es=>es.forEach(e=>{if(e.isIntersecting){e.target.classList.add('in');io.unobserve(e.target)}}),{threshold:.12,rootMargin:'0px 0px -40px 0px'});
if(!R){document.querySelectorAll(sel).forEach(el=>{if(el.closest('.track,.marq'))return;const sib=[...el.parentNode.children].filter(x=>x.matches(sel));el.classList.add('rv');el.style.setProperty('--d',Math.min(sib.indexOf(el),6)*0.08+'s');io.observe(el)});document.querySelectorAll('.split').forEach(el=>io.observe(el))}else document.querySelectorAll('.split').forEach(el=>el.classList.add('in'));
const cnt=new IntersectionObserver(es=>es.forEach(e=>{if(!e.isIntersecting)return;const el=e.target,t=+el.dataset.to,suf=el.dataset.suf||'',t0=performance.now(),D=1600;cnt.unobserve(el);const f=n=>{const p=Math.min((n-t0)/D,1),v=Math.round(t*(1-Math.pow(1-p,4)));el.textContent=v+suf;if(p<1)requestAnimationFrame(f)};R?el.textContent=t+suf:requestAnimationFrame(f)}),{threshold:.5});
document.querySelectorAll('[data-to]').forEach(el=>cnt.observe(el));
document.querySelectorAll('.marq').forEach(m=>{const t=m.querySelector('.mt');if(t)m.append(t.cloneNode(true))});
document.querySelectorAll('.side').forEach(nav=>{const ls=[...nav.querySelectorAll('a')],ss=ls.map(a=>document.querySelector(a.getAttribute('href'))).filter(Boolean);const so=new IntersectionObserver(es=>es.forEach(e=>{if(e.isIntersecting)ls.forEach(a=>a.classList.toggle('on',a.getAttribute('href')==='#'+e.target.id))}),{rootMargin:'-40% 0px -55% 0px'});ss.forEach(s=>so.observe(s))});
document.querySelectorAll('form[data-ajax]').forEach(f=>f.addEventListener('submit',async e=>{e.preventDefault();const b=f.querySelector('button[type=submit]');b.disabled=true;
try{const r=await fetch(f.action,{method:'POST',body:new FormData(f)});if(!r.ok)throw 0;f.querySelectorAll('input,textarea,button,select,.inl,label,small').forEach(x=>x.style.display='none');f.querySelector('.ok').style.display='block'}
catch(_){b.disabled=false;const m=f.querySelector('.err')||f.appendChild(Object.assign(document.createElement('p'),{className:'err'}));m.textContent='Не вдалося надіслати. Напишіть нам: EMAIL'}}));
document.querySelectorAll('.slider').forEach(w=>{const t=w.querySelector('.track'),n=w.querySelector('.next'),p=w.querySelector('.prev');if(!t)return;
const step=()=>t.clientWidth*0.8;n&&n.addEventListener('click',()=>t.scrollBy({left:step(),behavior:'smooth'}));p&&p.addEventListener('click',()=>t.scrollBy({left:-step(),behavior:'smooth'}));
const upd=()=>{p&&p.classList.toggle('show',t.scrollLeft>10);n&&n.classList.toggle('show',t.scrollLeft+t.clientWidth<t.scrollWidth-10)};t.addEventListener('scroll',upd,{passive:true});upd()});
document.querySelectorAll('.tabs [data-f]').forEach(b=>b.addEventListener('click',()=>{const f=b.dataset.f;b.parentNode.querySelectorAll('[data-f]').forEach(x=>x.classList.toggle('on',x===b));
document.querySelectorAll('[data-cat]').forEach(c=>c.style.display=(f==='all'||c.dataset.cat.split(' ').includes(f))?'':'none')}));}
</script>'''.replace('EMAIL', SITE['email'])

def page(path, title, desc, body, og=None, article=None):
    doc = render_doc(path, title, desc, body, og, article)
    out = path.strip('/')
    if out: os.makedirs(out, exist_ok=True)
    open(os.path.join(out, 'index.html') if out else 'index.html', 'w', encoding='utf-8').write(doc)
    PAGES.append(path)
    if article: LASTMOD[path] = article[1]

def render_doc(path, title, desc, body, og=None, article=None):
    url = SITE['url'] + path
    og = img(og) or img(SITE['logo'])
    if og.startswith('/'): og = SITE['url'] + og
    prog = '<div class="progress"></div>' if path.startswith('/post/') else ''
    ld = ''
    if article:
        ld = '<script type="application/ld+json">' + json.dumps({'@context': 'https://schema.org', '@type': 'BlogPosting', 'headline': article[0], 'datePublished': article[1],
              'image': og, 'mainEntityOfPage': url, 'author': {'@type': 'Organization', 'name': 'ГО «SetUp»'}, 'publisher': {'@type': 'Organization', 'name': 'ГО «SetUp»', 'logo': {'@type': 'ImageObject', 'url': SITE['url'] + img(SITE['logo'])}}}, ensure_ascii=False) + '</script>'
    elif path == '/':
        ld = '<script type="application/ld+json">' + json.dumps({'@context': 'https://schema.org', '@type': 'NGO', 'name': 'ГО «SetUp»', 'url': SITE['url'], 'logo': SITE['url'] + img(SITE['logo']), 'email': SITE['email'],
              'address': {'@type': 'PostalAddress', 'addressLocality': 'Вінниця', 'addressCountry': 'UA'}}, ensure_ascii=False) + '</script>'
    doc = f'''<!DOCTYPE html><html lang="uk"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>{E(title)}</title><meta name="description" content="{E(desc)}"><link rel="canonical" href="{url}"><meta name="theme-color" content="#4444FC">
<meta property="og:type" content="{'article' if article else 'website'}"><meta property="og:site_name" content="SetUp"><meta property="og:title" content="{E(title)}"><meta property="og:description" content="{E(desc)}">
<meta property="og:url" content="{url}"><meta property="og:image" content="{og}"><meta property="og:locale" content="uk_UA">
<link rel="preload" href="/assets/fonts/montserrat-cyrillic-700-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="/assets/css/site.css"><link rel="icon" href="/assets/img/favicon.png">{ld}
</head><body>{prog}{header(path)}<main>{body}</main>{footer()}{JS}</body></html>'''
    return doc

# ---------- blocks ----------
def hero_blue(title, sub, photo, extra=''):
    return f'''<section class="phero"><div class="ph-img" style="background-image:url('{img(photo)}')"></div><div class="wrap"><div class="ph-panel">
<h1>{title}</h1>{f'<p>{sub}</p>' if sub else ''}{extra}</div></div></section>'''
def hero_dark(title, text, photo, extra='', back=None):
    b = f'<a class="back" href="{back[1]}">← {E(back[0])}</a>' if back else ''
    return f'''<section class="dhero"><div class="dh-img" style="background-image:url('{img(photo)}')"></div><div class="wrap"><div class="dh-panel">{b}
<h1>{title}</h1>{f'<p>{text}</p>' if text else ''}{extra}</div></div></section>'''
def sh(h2, lead='', right='', eyebrow=''):
    return f'<div class="sh"><div>' + (f'<div class="eyebrow">{eyebrow}</div>' if eyebrow else '') + f'<h2>{h2}</h2>' + (f'<p class="lead">{lead}</p>' if lead else '') + f'</div>{right}</div>'
def chips(items): return '<div class="chips">' + ''.join(f'<span>{E(x)}</span>' for x in items) + '</div>'
def slider(cards, cls=''):
    return f'<div class="slider {cls}"><button class="prev" aria-label="Назад">{ARROW}</button><div class="track">{cards}</div><button class="next" aria-label="Далі">{ARROW}</button></div>'
def course_cards():
    return ''.join(f'''<a class="course" href="{c['url']}" data-cat="courses"><span class="tag">{E(c['price'])}</span><div class="pic"><img src="{img(c['img'])}" alt="{E(c['title'])}" loading="lazy"></div><div class="body">
<h3>Курс {E(c['title'])}</h3>{chips(c['facts'][:3])}<p>{E(c['text'])}</p><span class="btn w">Дивитись курс{AR}</span></div></a>''' for c in COURSES)
def person(name, role, photo, text=''):
    return f'<div class="person"><div class="av"><img src="{img(photo)}" alt="{E(name)}" loading="lazy"></div><h3>{E(name)}</h3>' + (f'<span>{E(role)}</span>' if role else '') + (f'<p>{E(text)}</p>' if text else '') + '</div>'
def speakers(keys): return slider(''.join(person(SPEAKERS[k][0], '', SPEAKERS[k][2], SPEAKERS[k][1]) for k in keys), 'people')
def quotes(rev=False, items=None):
    items = items or TESTIMONIALS
    cards = ''.join(f'<figure class="qc"><p>{E(q)}</p><figcaption class="who"><img src="{img(u)}" alt="" loading="lazy"><b>{E(n)}</b></figcaption></figure>' for n, u, q in items)
    return f'<div class="marq quotes{" rev" if rev else ""}" style="--t:{len(items)*9}s"><div class="mt">{cards}</div></div>'
def testimonials(): return quotes(False, TESTIMONIALS[:5]) + '<div style="height:20px"></div>' + quotes(True, TESTIMONIALS[5:])
def team(): return slider(''.join(person(n, r, u) for n, r, u in TEAM), 'people team')
def faq(items, dark=True):
    rows = ''.join(f'<details><summary>{E(q)}</summary><p>{E(a)}</p></details>' for q, a in items)
    return f'<div class="faq{"" if dark else " light"}">{rows}</div>'
def faq_section():
    return f'''<section class="s dark round"><div class="wrap faqgrid"><div><div class="eyebrow">FAQ</div><h2>Є питання?</h2><p class="lead" style="margin-top:18px">Не знайшли відповіді — напишіть нам на <a href="mailto:{SITE['email']}" style="color:#fff;text-decoration:underline">{SITE['email']}</a>.</p></div>{faq(FAQ)}</div></section>'''
def partners(n=None):
    return '<div class="partners">' + ''.join(f'<a href="{u}" target="_blank" rel="noopener" title="{E(nm)}"><img src="{img(l)}" alt="{E(nm)}" loading="lazy"></a>' for nm, u, l in PARTNERS) + '</div>'
def logos():
    seen, items = set(), []
    for nm, u, l in PARTNERS:
        if l in seen: continue
        seen.add(l); items.append(f'<a href="{u}" target="_blank" rel="noopener" title="{E(nm)}"><img src="{img(l)}" alt="{E(nm)}" loading="lazy"></a>')
    return f'<div class="marq logos" style="--t:60s"><div class="mt">{"".join(items)}</div></div>'
def partners_section():
    return f'<section class="s"><div class="wrap">{sh("Нам довіряють.", "", "<a class=\"btn o\" href=\"/partners/\">Усі партнери" + AR + "</a>", "Партнери")}</div>{logos()}</section>'
def ticker(words=None, dark=False):
    words = words or TOPICS
    return f'<div class="ticker{" dk" if dark else ""}"><div class="marq" style="--t:38s"><div class="mt">{"".join(f"<span>{E(w)}</span>" for w in words)}</div></div></div>'
def stat_boxes(items): return '<div class="sbox">' + ''.join(f'<div><b>{a}</b><span>{E(b)}</span></div>' for a, b in items) + '</div>'
def counters_raw(items): return '<div class="stats">' + ''.join(f'<div><b>{E(a)}</b><span>{E(b)}</span></div>' for a, b in items) + '</div>'
def counters(items): return '<div class="stats">' + ''.join(f'<div><b data-to="{n}" data-suf="{suf}">{n}{suf}</b><span>{E(t)}</span></div>' for n, suf, t in items) + '</div>'
STATS2 = [(5000, '+', 'учасників курсів, тренінгів і подій'), (1000, '', 'випускників наших курсів'), (90, '', 'проведених майстер-класів'), (datetime.date.today().year - 2014, '', 'років працюємо з людьми')]
def results_section():
    return f'''<section class="s dark round photo-bg" style="background-image:linear-gradient(rgba(22,22,29,.9),rgba(22,22,29,.9)),url('{img(HEROES['projects'])}')"><div class="wrap">
{sh('Пишаємось результатами.', '', '', 'Цифри')}{stat_boxes([('1000 студентів', 'Ми змінюємо світ на краще, випускаючи з наших курсів людей, обізнаних у правах людини та дебатах.'), ('15 потоків курсів', 'Скільки-скільки? 15! Неймовірно. Ми йдемо тільки вперед.'), ('90 майстеркласів', 'Ми зробили країну кращою стільки разів.')])}</div></section>'''
def reports():
    cards = ''.join(f'''<a class="report" href="{u}" target="_blank" rel="noopener"><div class="cover"><img src="{img(SITE['logo'])}" alt="" style="filter:brightness(0) invert(1)"><b>{E(t)}</b><small>{y} рік</small></div>
<h3>{E(t)} {y}</h3><span class="more">Завантажити PDF →</span></a>''' for y, t, u in REPORTS)
    cards += '<div class="report"><div class="cover soon"><b>2021: довоєнний звіт відновлюється…</b></div></div>'
    return f'<section class="s"><div class="wrap">{sh("Річні звіти.", "Відкрита звітність — щороку.", "", "Прозорість")}<div class="g4">{cards}</div></div></section>'
def volunteer():
    return f'''<section class="s alt"><div class="wrap">{sh('Волонтерство.', 'Коли почалась повномасштабна війна, ми стали ще й волонтерами.', '', 'Разом')}<div class="vol"><div><b>Передали</b><span>10 генераторів</span></div><div><b>Задонатили</b><span>Купу грошей, яку не можна уявити</span></div><div><b>Зробили</b><span>Країну кращою</span></div></div>
<div class="row" style="margin-top:32px"><a class="btn" href="/volunteer">Стати волонтером{AR}</a><a class="btn o" href="{SITE['donate']}" target="_blank" rel="noopener">Зробити внесок</a></div></div></section>'''
def form(kind, title, sub, photo=None, button='Надіслати'):
    pic = f'<img class="fpic" src="{img(photo)}" alt="" loading="lazy">' if photo else ''
    return f'''<div class="fbox">{pic}<form class="form" action="/send.php" method="post" data-ajax><div class="eyebrow">Заявка</div><h3>{title}</h3><p class="help" style="color:var(--grey2)">{sub}</p>
<input type="hidden" name="kind" value="{E(kind)}"><input name="website" tabindex="-1" autocomplete="off" class="hp" aria-hidden="true">
<label>Ім'я та прізвище<input name="name" placeholder="Ім'я Прізвище" required autocomplete="name"></label><label>Email<input type="email" name="email" placeholder="example@gmail.com" required autocomplete="email"></label>
<label>Номер телефону<input name="phone" placeholder="+380" type="tel" autocomplete="tel"></label><label>Коментар<textarea name="message" rows="3" placeholder="Коротко про ваш запит"></textarea></label>
<small>Натискаючи «{button}», ви погоджуєтесь на обробку персональних даних.</small><button class="btn" type="submit">{button}{AR}</button><p class="ok">Дякуємо! Ми скоро зв'яжемося ✦</p></form></div>'''
def subscribe(title="Будемо на зв'язку.", sub='Анонси курсів, подій і нові статті — без спаму. Підпишись і слідкуй за актуальним.'):
    return f'''<section class="band"><div class="cta"><i class="blob a"></i><i class="blob b"></i><i class="blob c"></i><div><div class="eyebrow">Розсилка</div><h2>{title}</h2><p>{sub}</p>
<form class="form" action="/send.php" method="post" data-ajax><input type="hidden" name="kind" value="Розсилка"><input name="website" tabindex="-1" autocomplete="off" class="hp" aria-hidden="true">
<div class="inl"><input type="email" name="email" placeholder="example@gmail.com" required aria-label="Email"><button class="btn" type="submit">Підписатись</button></div><p class="ok">Дякуємо, що підписалися ✦</p></form></div>
<div class="bust"><img src="{img(HERO_IMGS[1])}" alt="" loading="lazy"></div></div></section>'''
def svc_tabs(active):
    return '<section class="tabs-row"><div class="wrap"><div class="chips">' + ''.join(f'<a href="{u}"{" class=on" if u == active else ""}>{E(n)}</a>' for n, u, _ in NAV[1][2]) + '</div></div></section>'
def blog_card(t, d, s, c):
    return (f'<a class="post" href="/post/{s}"><div class="pic">' + (f'<img src="{img(c)}" alt="" loading="lazy">' if c else '<i></i>') +
            f'</div><div class="pb"><time datetime="{d}">{ud(d)}</time><h3>{E(t)}</h3></div></a>')

def pcard(p, cls=''):
    return (f'<a class="pcard {cls}" href="/projects/{p["slug"]}/" data-cat="{p["theme"]}"><div class="pic"><img src="{img(p["imgs"][0])}" alt="{E(p["title"])}" loading="lazy"><span class="yr">{E(p["years"])}</span></div>'
            f'<div class="pb"><span class="dn">{E(p["donor"])}</span><h3>{E(p["title"])}</h3><p>{E(p["lead"])}</p><span class="more">Детальніше {ARROW}</span></div></a>')
def project_cards(n=None):
    items = PROJECTS2[:n] if n else PROJECTS2
    return '<div class="pgrid">' + ''.join(pcard(p) for p in items) + '</div>'

# ---------- Головна ----------
badge_txt = 'DEBATE+ • HUMAN RIGHTS+ • SETUP EVENTS • ТРЕНІНГИ • '
badge = f'''<div class="badge"><svg viewBox="0 0 150 150" aria-hidden="true"><defs><path id="cp" d="M75 75m-58 0a58 58 0 1 1 116 0a58 58 0 1 1-116 0"/></defs><text font-family="Montserrat" font-weight="700" font-size="11.5" letter-spacing="2.2" fill="#fff"><textPath href="#cp">{badge_txt}</textPath></text></svg><b>{datetime.date.today().year-2014}</b></div>'''
bento = f'''<div class="bento">
<a class="bx c4 ph" href="/courses/"><img src="{img(HEROES['courses'])}" alt="" loading="lazy"><span class="go">{ARROW}</span><span class="k">Навчання</span><h3>Курси Debate+ і Human Rights+</h3><p>Перевернутий клас: теорія у зручний час, щотижня — практика й дебати з тренером. Сертифікат для всіх випускників.</p></a>
<a class="bx c2 blue" href="/business/"><span class="go">{ARROW}</span><span class="k">Командам</span><h3>Дебати для бізнесу</h3><p>Аргументація, переговори, лідерство. Від $1000.</p></a>
<a class="bx c2 green" href="/trainings/"><span class="go">{ARROW}</span><span class="big">85%</span><h3>Тренінги</h3><p>професійного успіху визначають гнучкі навички.</p></a>
<a class="bx c3 ph" href="/events/"><img src="{img(HEROES['events'])}" alt="" loading="lazy"><span class="go">{ARROW}</span><span class="k">Події</span><h3>SetUp events</h3><p>Турніри, You talk, ідеатони, квізи — під ключ.</p></a>
<a class="bx c3 red" href="/projects/"><span class="go">{ARROW}</span><span class="k">Для донорів</span><h3>Проєкти, звіти, волонтерство</h3><p>ПРООН, ЄС, Human Rights House, House of Europe — і відкрита звітність.</p></a>
</div>'''
page('/', 'SetUp — курси дебатів, тренінги з комунікацій, інтелектуальні події', 'Освітня платформа SetUp: курси дебатів і прав людини, тренінги для команд, інтелектуальні події. Неприбуткова організація з Вінниці, 5000+ учасників.', f'''
<section class="hero"><i class="bgdot a"></i><i class="bgdot b"></i><div class="wrap"><div><div class="chips"><a href="/courses/">Курси</a><a href="/trainings/">Тренінги</a><a href="/business/">Дебати</a><a href="/events/">Події</a></div>
<h1 class="split">Твоя <span class="nw">платф<span class="o">о</span>рма</span> для розвитку.</h1><p class="lead">{E(MISSION)}</p>
<div class="row"><a class="btn" href="/courses/">Обрати курс{AR}</a><a class="btn o" href="/business/">Тренінг для команди</a></div>
<div class="meta"><div><b>5000+</b><span>учасників</span></div><div><b>1000</b><span>випускників</span></div><div><b>з 2014</b><span>у Вінниці й онлайн</span></div></div></div>
<div class="collage">{SPARK.format(s=44, st='left:44%;top:4%')}{SPARK.format(s=26, st='left:6%;top:6%;color:var(--red)')}
<div class="bl b1"><img src="{img(HERO_IMGS[0])}" alt="Учасники SetUp на дебатах" fetchpriority="high"></div><div class="bl b2"><img src="{img(HERO_IMGS[1])}" alt=""></div><div class="bl b3"><img src="{img(HERO_IMGS[2])}" alt=""></div>
{badge}<a class="pill" href="/events/"><i>✦</i>Приєднуйся до дебатного клубу!</a></div></div></section>
{ticker()}{ticker(['Говори', 'Слухай', 'Переконуй', 'Сумнівайся', 'Дій', 'Говори', 'Слухай', 'Переконуй'], True)}
<section class="s"><div class="wrap">{sh('Обери свій шлях.', 'Ми створюємо можливості для інтелектуального і культурного розвитку суспільства — в офісі, в залі чи онлайн.', '', 'Що ми робимо')}{bento}</div></section>
<section class="s alt round"><div class="wrap">{sh('Курси, після яких хочеться говорити.', 'Розвивайся разом з освітньою платформою SetUp. Отримуй нові знання та навички із задоволенням.', f'<a class="btn o" href="/courses/">Усі курси{AR}</a>', 'Навчання')}<!--dyn:courses-->{course_cards()}<!--/dyn:courses--></div></section>
<section class="s"><div class="wrap">{sh('SetUp у цифрах.', '', '', 'Результати')}{counters(STATS2)}</div></section>
<section class="s alt round"><div class="wrap">{sh('Проєкти, якими пишаємось.', 'Освіта, права людини, підтримка переселенців і міжнародні діалоги — з ПРООН, ЄС, IREX/USAID, GMF та House of Europe.', f'<a class="btn o" href="/projects/">Усі проєкти{AR}</a>', 'Проєкти')}{project_cards(3)}</div></section>
<section class="s"><div class="wrap">{sh('Три правила SetUp.', '', '', 'Цінності')}<div class="g3">{''.join(f'<div class="vcard"><img src="{img(u)}" alt="" loading="lazy"><div><b>0{i+1}</b><span>{E(a)}</span></div></div>' for i,(a,_,u) in enumerate(VALUES))}</div></div></section>
<section class="s dark round"><div class="wrap">{sh('Випускники говорять самі.', '', '', 'Відгуки')}</div>{testimonials()}</section>
<section class="s"><div class="wrap">{sh('Наша к<span class="o">о</span>манда.', 'Люди, які роблять SetUp.', f'<a class="btn o" href="/about/">Про нас{AR}</a>', 'Хто ми')}{team()}</div></section>
<section class="s alt round"><div class="wrap">{sh('Свіже в блозі.', '', f'<a class="btn o" href="/blog">Усі статті{AR}</a>', 'Блог')}<div class="g3"><!--dyn:blog-latest-->{''.join(blog_card(*b) for b in BLOG[:3])}<!--/dyn:blog-latest--></div></div></section>
{partners_section()}{faq_section()}<div style="height:clamp(8px,1.2vw,16px)"></div>{subscribe()}''', HERO_IMGS[0])

# ---------- Курси ----------
page('/courses/', 'Курси дебатів і прав людини — SetUp', 'Онлайн-курси Debate+ і Human Rights+: аргументація, критичне мислення, публічний виступ, права людини. Сертифікат для всіх випускників.',
     hero_blue('Усі курси.<br>Знайди свій', '', HEROES['courses']) +
     f'''<section class="s"><div class="wrap"><div class="tabs chips" style="margin-bottom:40px"><button data-f="all" class="on">Всі курси</button><button data-f="courses">Курси</button><a href="/trainings/">Тренінги</a><a href="/events/">Майстер-класи</a></div>
{sh('Курси.', 'Розвивайся разом з освітньою платформою SetUp. Отримуй нові знання та навички із задоволенням.')}<!--dyn:courses-->{course_cards()}<!--/dyn:courses--></div></section>
<section class="s alt"><div class="wrap">{sh('Наші спікери.')}{speakers(['kotov','khodakov','bohatchenko','kris','boiarskyi','burov','kuvaieva','voitenko','popadiuk'])}</div></section>
{subscribe()}<section class="s"><div class="wrap">{sh('Нашими випускниками.', '', '', 'Пишаємось')}{testimonials()}</div></section>{faq_section()}{partners_section()}''', HEROES['courses'])

def course_page(c, gains, about, spk, extra_prog, reg_kind):
    info = [('Старт', '20 вересня 2023' if c['id'] == 'debate' else 'Постійно діючий'), ('Вартість', c['price']), ('Формат', 'Офлайн і онлайн: теорія — відео, статті та тести; практика — заняття у форматі діалогу та дебатів')]
    side = '<nav class="side"><a href="#about">Про курс</a><a href="#lessons">Уроки</a><a href="#speakers">Спікери</a><a href="#program">Програма</a><a href="#faq">Питання</a><a href="#join">Реєстрація</a></nav>'
    return (hero_dark(f'Курс {E(c["title"])}', E(c['text']), c['hero'], chips(c['facts'][:3]) + f'<div class="row"><a class="btn" href="/lms/register.php?c={LMSID[c["id"]]}">Пройти курс{AR}</a><a class="btn ghost" href="#about">Про курс</a></div>', ('Назад до курсів', '/courses/')) +
      f'''<section class="s"><div class="wrap cwrap">{side}<div class="cmain">
<div id="about"><h2>Про курс</h2><p class="lead" style="margin-top:16px">{E(about)}</p>
<h3 style="margin-top:40px">Що я отримаю?</h3><ul class="ticks">{''.join(f'<li>{E(g)}</li>' for g in gains)}</ul><p class="lead">{E(FAMILY)}</p>
<div class="chips" style="margin-top:20px">{''.join(f'<span>{E(s)}</span>' for s in SKILLS[:8])}</div>
<div class="infobox">{''.join(f'<div><b>{E(a)}</b><span>{E(b)}</span></div>' for a,b in info)}</div></div>
<div id="lessons" style="margin-top:80px"><h2 style="margin-bottom:28px">Програма уроків</h2><div class="lessons pub"><!--dyn:program:{LMSID[c["id"]]}-->{''.join(f'<a class="ls open" href="/lms/register.php?c={LMSID[c["id"]]}"><span class="no">{i+1}</span><div><b>Урок {i+1}. {E(l["title"])}</b><small>{E(l["summary"])}</small></div><span class="st">{"🔓 Відкрито" if i == 0 else "🔒 Після реєстрації"}</span></a>' for i, l in enumerate(LMS[c['id']]))}<!--/dyn:program:{LMSID[c["id"]]}--></div></div>
<div id="speakers" style="margin-top:80px"><h2 style="margin-bottom:32px">Спікери</h2><div class="g4">{''.join(person(SPEAKERS[k][0], '', SPEAKERS[k][2], SPEAKERS[k][1]) for k in spk)}</div></div>
</div></div></section>
<section class="s dark" id="program"><div class="wrap cwrap"><div></div><div class="cmain"><h2>Програма курсу</h2><p class="lead" style="margin:16px 0 32px">Навчання відбувається за методикою перевернутого класу. Кожен урок складається з двох частин.</p>
<div class="g2"><div class="card"><span class="n">01</span><h3>Перша частина — теоретична</h3><p>{extra_prog[0]}</p></div><div class="card"><span class="n">02</span><h3>Друга частина — практична</h3><p>{extra_prog[1]}</p></div></div></div></div></section>
<section class="s alt" id="faq"><div class="wrap cwrap"><div></div><div class="cmain"><h2 style="margin-bottom:32px">Питання</h2>{faq(FAQ, False)}</div></div></section>
<section class="s" id="join"><div class="wrap cwrap"><div></div><div class="cmain"><div class="fbox"><img class="fpic" src="{img(c['hero'])}" alt="" loading="lazy"><div class="form"><div class="eyebrow">Реєстрація</div><h3>Готовий розпочати?</h3><p class="help" style="color:var(--grey2)">Зареєструйся в кабінеті SetUp — і перший урок відкриється одразу. Наступні уроки відкриваються по черзі після тесту, у кінці — іменний сертифікат.</p><ul class="ticks"><li>{len(LMS[c['id']])} уроків з конспектами та відео</li><li>Тест на самоперевірку в кожному уроці</li><li>Домашні завдання з перевіркою</li><li>Сертифікат з номером для перевірки</li></ul><div class="row"><a class="btn" href="/lms/register.php?c={LMSID[c['id']]}">Зареєструватися{AR}</a><a class="btn o" href="/lms/login.php?next=/lms/course.php?c={LMSID[c['id']]}">Я вже маю акаунт</a></div></div></div></div></div></section>''')

page('/courses/debate/', 'Debate+ — курс дебатів онлайн і офлайн · SetUp', 'Чотиримісячний курс дебатів: критичне й аналітичне мислення, аргументація, публічний виступ. 5 спікерів, практика щотижня, сертифікат.',
     course_page(COURSES[0], DEBATE_GAINS, DEBATE_ABOUT, ['kotov','khodakov','bohatchenko','kris','boiarskyi'],
                 ('Відео, статті та тести. Студенти самостійно вивчають теоретичний матеріал на сайті перед практичним уроком.',
                  'Після теорії студенти відвідують заняття, де у форматі діалогу та дебатів закріплюють матеріал. Практична частина містить вправи та рекомендації для кураторів.'),
                 'Реєстрація на Debate+'), COURSES[0]['hero'])
page('/courses/human-rights/', 'Human Rights+ — права людини через дебати · SetUp', 'Безкоштовний курс: права людини через дебатні технології. Свобода самовираження, порушення прав онлайн і офлайн, аргументація.',
     course_page(COURSES[1], HR_GAINS, COURSES[1]['text'] + ' ' + DEBATE_ABOUT, ['burov','kuvaieva','voitenko','popadiuk'],
                 ('Коротке відео про суть теми, статті для поглиблення, презентація (опційно) та домашнє завдання — переважно кейси, які розглянемо на занятті.',
                  'Вступ і налаштування на навчання, обговорення вивченого матеріалу, дебати та вправи для поглиблення теми.'),
                 'Реєстрація на Human Rights+'), COURSES[1]['hero'])

# ---------- Послуги ----------
page('/business/', 'Дебати для бізнесу — корпоративні тренінги SetUp', 'Корпоративні тренінги з аргументації, публічних виступів, лідерства, фасилітації та грант-менеджменту. Від $1000, онлайн і офлайн.',
     hero_dark('Дебати для бізнесу', E(BUSINESS_LEAD), HEROES['business'], f'<div class="row"><a class="btn" href="#order">Замовити</a><a class="btn w" href="tel:{SITE["phone_href"]}">Зателефонувати</a></div>') + svc_tabs('/business/') +
     f'''<section class="s"><div class="wrap">{sh('Дебатні технології©', 'Ми допомагаємо компаніям створювати чіткі стратегії, покращувати роботу співробітників, посилюємо аргументацію і комунікацію.')}
<div class="infobox big"><div><b>5 років досвіду</b><span>Ми маємо п'ятирічний досвід роботи з людьми.</span></div><div><b>&gt; 5 000 людей</b><span>Наші курси, тренінги й заходи відвідали понад 5000 людей. 80% досі користуються отриманими навичками.</span></div><div><b>Індивідуальний підхід</b><span>Формуємо програми на базі ваших потреб — актуальна й сучасна інформація.</span></div></div></div></section>
<section class="s alt"><div class="wrap">{sh('Ціни і послуги.')}<div class="g3">{''.join(f'<div class="card price{" hot" if i==1 else ""}">' + ('<span class="tag">Популярне</span>' if i==1 else '') + f'<h3>{E(a)}</h3><b>{E(b)}</b><p>{E(c)}</p><a class="btn{"" if i==1 else " o"} sm" href="#order" style="margin-top:auto;align-self:flex-start">{E(d)}</a></div>' for i,(a,b,c,d) in enumerate(BUSINESS_PRICES))}</div></div></section>
<section class="s dark"><div class="wrap">{sh('SetUp business', 'Наші спеціалізовані послуги.')}<div class="g2 svc">{''.join(f'<div class="svcard"><img src="{img(BUSINESS_IMGS[i % 4])}" alt="" loading="lazy"><div><h3>{E(a)}</h3><p>{E(b)}</p></div></div>' for i,(a,b) in enumerate(BUSINESS_SERVICES))}</div></div></section>
<section class="s"><div class="wrap">{sh('Спробуйте — і ви помітите <span style="color:var(--blue)">дивовижні результати.</span>', 'Наш підхід базується на:')}<div class="g3">{''.join(f'<div class="card"><span class="n">0{i+1}</span><h3>{E(a)}</h3><p>{E(b)}</p></div>' for i,(a,b) in enumerate(BUSINESS_APPROACH))}</div></div></section>
<section class="strip"><div class="wrap">Ми старанно працювали над тим, щоб забезпечити якість Дебатів для бізнесу.</div></section>
<section class="s"><div class="wrap">{sh('Atlassian', 'Atlassian теж рекомендує тренінги з використанням дебатів для роботи. З нашою експертизою ви набагато глибше дізнаєтесь про широкий спектр гнучких навичок, які необхідно розвивати:')}<div class="chips">{''.join(f'<span>{E(s)}</span>' for s in SKILLS)}</div></div></section>
<section class="s alt"><div class="wrap">{sh('Відгуки.')}{testimonials()}</div></section>
<section class="s"><div class="wrap">{sh('Правда така:', E(BUSINESS_PRIDE))}</div></section>
<section class="s alt" id="order"><div class="wrap">{form('Дебати для бізнесу', 'Замовити дебати для бізнесу', 'Опишіть команду й задачу — підготуємо пропозицію.', BUSINESS_IMGS[2])}</div></section>''', HEROES['business'])

page('/trainings/', 'Тренінги з soft skills для команд — SetUp', 'Ненудні тренінги з комунікації, критичного мислення, аргументації та лідерства. Формати від півдня до тижня, тренер під ваш запит.',
     hero_dark('Тренінги', 'Посильте навички команди і підвищте її продуктивність.', HEROES['trainings'], '<a class="btn" href="#order">Замовити</a>') + svc_tabs('/trainings/') +
     f'''<section class="s"><div class="wrap">{sh('Ненудні тренінги. <span class="stk">Змінюйтесь у грі</span>', E(TRAINING_LEAD))}
<div class="g2 why"><div class="card d"><h3>{E(TRAINING_WHY[0][0])}</h3>{chips(['Не про запам\'ятовування'])}<p>{E(TRAINING_WHY[0][1])}</p></div><img src="{img(TRAINING_IMGS[0])}" alt="" loading="lazy">
<img src="{img(TRAINING_IMGS[1])}" alt="" loading="lazy"><div class="card"><h3>{E(TRAINING_WHY[1][0])}</h3>{chips(['Активна участь', 'Ігри й симуляції'])}<p>{E(TRAINING_WHY[1][1])}</p></div></div>
<div class="quote">Згідно з дослідженнями Гарвардського університету, гнучкі навички визначають 85% професійного успіху людини.</div></div></section>
<section class="s alt"><div class="wrap">{sh('Тренінги.', 'Більшість наших тренінгів розвивають навички, визначені Всесвітнім економічним форумом у Давосі. Можемо підготувати тренінг за вашим запитом і підібрати тренера з відповідним досвідом.')}
<div class="g2 tmenu"><div class="tcol"><div class="th">З гнучких навичок</div><ul>{''.join(f'<li>{E(t)}</li>' for t in TRAINING_TOPICS)}</ul></div><div>{''.join(f'<div class="tcol"><div class="th">{E(a)}</div><ul>{"".join(f"<li>{E(x)}</li>" for x in xs)}</ul></div>' for a,xs in TRAINING_CATS)}<div class="tcol"><div class="th">З корпоративної культури</div><ul><li>Під ваш запит</li></ul></div></div></div></div></section>
<section class="s"><div class="wrap">{sh('Оберіть ваш формат:', 'Вартість тренінгу залежить від кількості учасників, тривалості, кількості тем, локації, гонорару тренера, наявності фуршету тощо.')}<div class="g3">{''.join(f'<div class="card fmt{" hot" if hot else ""}">' + ('<span class="tag">Популярний</span>' if hot else '') + f'<h3>{E(n)}</h3><ul class="ticks">{"".join(f"<li>{E(x)}</li>" for x in xs)}</ul><a class="btn{"" if hot else " o"} sm" href="#order" style="margin-top:auto">Замовити</a></div>' for n,xs,hot in TRAINING_FORMATS)}</div></div></section>
<section class="s alt" id="order"><div class="wrap">{form('Тренінг', 'Замовити тренінг', 'Не знайшли, що шукали? Підготуємо тренінг під вашу команду.', TRAINING_IMGS[1])}</div></section>{subscribe('Не знайшли, що шукали?', 'Давайте будемо на зв\'язку.')}''', HEROES['trainings'])

page('/events/', 'SetUp events — інтелектуальні події під ключ', 'Дебатні турніри, You talk, ідеатони, квізи, кемпи, акваріум і світове кафе. Усі кошти йдуть на молодіжні програми.',
     hero_dark('SetUp events', E(EVENTS_NOTE), HEROES['events'], '<a class="btn" href="#order">Замовити подію</a>') + svc_tabs('/events/') +
     f'''<section class="s"><div class="wrap">{sh('SetUp events <span class="stk">Під ключ</span>', '', '', 'Інтелектуальні івенти')}<div class="g2 evs">{''.join(f'<div class="ev"><div class="evh">{i+1}. {E(n)}</div><div class="evb"><p>{E(t)}</p>' + (f'<img src="{img(u)}" alt="{E(n)}" loading="lazy">' if u else '') + '</div></div>' for i,(n,t,u) in enumerate(EVENTS))}</div></div></section>
<section class="s dark"><div class="wrap">{sh('Відгуки')}{testimonials()}</div></section>
<section class="s" id="order"><div class="wrap">{form('SetUp events', 'Замовити SetUp events', 'Розкажіть про формат, аудиторію й дату.', HEROES['events'])}</div></section>''', HEROES['events'])

# ---------- Для донорів + сторінки проєктів ----------
DONOR_STATS = [(len(PROJECTS2), '', 'проєктів за останні роки'), (10, '+', 'міжнародних і державних донорів'), (512, '', 'учасників міжнародних діалогів'), (500, '', 'учасників курсів 2023–2024')]
tabs = '<div class="tabs chips" style="margin-bottom:36px">' + ''.join(f'<button data-f="{k}"{" class=on" if k == "all" else ""}>{E(v)}</button>' for k, v in THEMES) + '</div>'
page('/projects/', 'Проєкти та звіти для донорів — SetUp', 'Проєкти SetUp з ПРООН, ЄС, IREX/USAID, GMF, House of Europe: результати, фото, річні й фінансові звіти.',
     hero_blue('Проєкти<br>і звіти.', 'Що ми робимо, з ким і з яким результатом. Відкрита звітність щороку.', HEROES['projects'], f'<div class="row"><a class="btn w" href="#list">Дивитись проєкти{AR}</a><a class="btn ghost" href="{SITE["donate"]}" target="_blank" rel="noopener">Зробити внесок</a></div>') +
     f'''<section class="s"><div class="wrap">{counters(DONOR_STATS)}</div></section>
<section class="s alt round" id="list"><div class="wrap">{sh('Наші проєкти.', 'Освіта, дебати, права людини, підтримка переселенців і міжнародні діалоги.', '', 'Портфоліо')}{tabs}{project_cards()}</div></section>''' +
     reports() + results_section() + volunteer() + partners_section() +
     f'<section class="s"><div class="wrap">{form("Партнерство", "Станьмо партнерами", "Розкажіть про вашу програму чи грант — запропонуємо формат співпраці. Відповідаємо протягом 2 робочих днів.", HEROES["about"])}</div></section>', HEROES['projects'])

for i, p in enumerate(PROJECTS2):
    others = [q for q in PROJECTS2 if q['slug'] != p['slug']]
    others = (others[i:] + others[:i])[:3]
    meta = f'<div class="pmeta"><div><b>Роки</b><span>{E(p["years"])}</span></div><div><b>Донор / партнер</b><span>{E(p["donor"])}</span></div><div><b>Де</b><span>{E(p["place"])}</span></div></div>'
    gal = ''.join(f'<figure class="gi gi{j}"><img src="{img(u)}" alt="{E(p["title"])} — фото {j+1}" loading="lazy"></figure>' for j, u in enumerate(p['imgs']))
    qs = ''.join(f'<figure class="qc" style="width:auto"><p>{E(q)}</p><figcaption class="who"><b>{E(n)}</b></figcaption></figure>' for n, q in p.get('quotes', []))
    link = f'<a class="btn" href="{p["link"][1]}">{E(p["link"][0])}{AR}</a>' if p['link'] else ''
    page(f'/projects/{p["slug"]}/', f'{p["title"]} — проєкт SetUp', p['lead'],
         hero_dark(E(p['title']), E(p['lead']), p['imgs'][0], f'<div class="row">{link}<a class="btn ghost" href="#results">Результати</a></div>', ('Усі проєкти', '/projects/')) +
         f'''<section class="s"><div class="wrap">{meta}
<div class="pabout"><div><div class="eyebrow">Про проєкт</div><h2>Навіщо ми це робили.</h2></div><p class="lead">{E(p['about'])}</p></div></div></section>
<section class="s dark round" id="results"><div class="wrap">{sh('Результати.', '', '', 'У цифрах')}{counters_raw(p['stats'])}</div></section>
<section class="s"><div class="wrap pdone"><div><div class="eyebrow">Що зробили</div><h2>Крок за кроком.</h2></div><ul class="ticks big">{''.join(f'<li>{E(x)}</li>' for x in p['done'])}</ul></div></section>
<section class="s alt round"><div class="wrap">{sh('Фото.', '', '', 'Галерея')}<div class="gallery n{len(p["imgs"])}">{gal}</div>''' + (f'<div class="g2" style="margin-top:40px">{qs}</div>' if qs else '') + f'''</div></section>
<section class="s"><div class="wrap">{sh('Інші проєкти.', '', f'<a class="btn o" href="/projects/">Усі проєкти{AR}</a>', 'Дивіться також')}<div class="pgrid">{''.join(pcard(q) for q in others)}</div></div></section>
<section class="band"><div class="cta"><i class="blob a"></i><i class="blob b"></i><i class="blob c"></i><div><div class="eyebrow">Підтримати</div><h2>Хочете, щоб таких проєктів було більше?</h2><p>Станьте партнером, донором або волонтером SetUp. Кожна гривня й кожна година роблять різницю.</p>
<div class="row" style="margin-top:28px"><a class="btn w" href="{SITE['donate']}" target="_blank" rel="noopener">Зробити внесок{AR}</a><a class="btn ghost" href="mailto:{SITE['email']}?subject=Партнерство: {E(p['title'])}">Написати нам</a></div></div>
<div class="bust"><img src="{img(p['imgs'][-1])}" alt="" loading="lazy"></div></div></section>''', p['imgs'][0])

# ---------- Про нас ----------
ABOUT_STATS = [(20, '', 'дебатних шкіл'), (11, '', 'всеукраїнських і обласних турнірів'), (5000, '+', 'учасників за всі роки'), (datetime.date.today().year - 2014, '', 'років роботи')]
page('/about/', 'Про нас — SetUp, громадська організація з Вінниці', 'SetUp — громадська організація з Вінниці з 2014 року. Місія, історія, команда, проєкти та звітність.',
     hero_blue('Про нас.<br>Історія SetUP', 'Від ініціативної групи «Вінницький дебатний клуб» до освітньої платформи, яка працює по всій Україні.', HEROES['about']) +
     f'''<section class="s"><div class="wrap">{sh('Хто такі Set<span style="color:var(--blue)">UP</span>.', E(ABOUT), '', 'Ми')}<div class="g3">{''.join(f'<div class="mvv"><b>{E(a)}</b><p>{E(b)}</p></div>' for a,b in MVV)}</div></div></section>
<section class="s"><div class="wrap">{counters(ABOUT_STATS)}</div></section>
<section class="s alt round"><div class="wrap">{sh('Історія.', 'Дванадцять років, які змінили тисячі людей — і нас самих.', '', 'Шлях')}<div class="tl">{''.join(f'<div><b>{y}</b><p>{E(t)}</p></div>' for y,t in HISTORY)}</div></div></section>
<section class="s"><div class="wrap">{sh('Наша к<span class="o">о</span>манда.', '', '', 'Люди')}{team()}</div></section>
<section class="s alt round"><div class="wrap">{sh('Проєкти.', '', f'<a class="btn o" href="/projects/">Усі проєкти{AR}</a>', 'Що ми зробили')}{project_cards(3)}</div></section>''' + reports() + volunteer() + partners_section(), HEROES['about'])

# ---------- Партнери ----------
DONORS = [('ПРООН / Європейський Союз', 'Діалог+, Human Rights+', 'dialogue-plus'), ('IREX / USAID (UNITY)', "Let's Discuss, Розвиток навичок молоді", 'lets-discuss'),
          ('German Marshall Fund — Black Sea Trust', 'SetUp Development+, Кубок Фенікса 7', 'setup-development'), ('House of Europe', 'Debate+', 'debate-plus'),
          ('Human Rights House Foundation', 'Human Rights+', 'human-rights-plus'), ('Вінницька ОДА та міська рада', 'Debate+, Кубок Фенікса, молодіжні програми', 'kubok-feniksa')]
HOW = [('Грантові проєкти', 'Пишемо й реалізуємо проєкти під цілі програми донора: освіта, діалог, підтримка ВПО. Звітуємо вчасно й прозоро.'),
       ('Освітні партнерства', 'Даємо доступ до курсів Debate+ і Human Rights+, проводимо спільні школи, ліги й турніри.'),
       ('Корпоративна співпраця', 'Тренінги й дебати для команд — дохід іде на молодіжні програми.')]
page('/partners/', 'Партнери — SetUp', 'Донори й партнери SetUp: ПРООН, ЄС, IREX/USAID, GMF, House of Europe, Human Rights House та інші. Як ми співпрацюємо.',
     hero_blue('Наші<br>партнери.', 'Наші крила — організації й програми, з якими ми робимо проєкти з навчання, дебатів і прав людини.', HEROES['partners'], f'<div class="row"><a class="btn w" href="#join">Стати партнером{AR}</a></div>') +
     f'''<section class="s"><div class="wrap">{sh('Нам довіряють.', 'Міжнародні донори, державні установи, бізнес і громадські організації.', '', 'Логотипи')}{partners()}</div></section>
<section class="s dark round"><div class="wrap">{sh('Донори й проєкти.', '', '', 'З ким і що')}<div class="dlist">{''.join(f'<a href="/projects/{s}/"><b>{E(a)}</b><span>{E(b)}</span><i>{ARROW}</i></a>' for a,b,s in DONORS)}</div></div></section>
<section class="s"><div class="wrap">{sh('Як ми співпрацюємо.', '', '', 'Формати')}<div class="g3">{''.join(f'<div class="card"><span class="n">0{i+1}</span><h3>{E(a)}</h3><p>{E(b)}</p></div>' for i,(a,b) in enumerate(HOW))}</div></div></section>
<section class="s alt round" id="join"><div class="wrap">{form('Партнерство', 'Станьмо партнерами', 'Розкажіть про вашу організацію чи програму — запропонуємо формат співпраці.', HEROES['about'])}</div></section>''' + volunteer(), HEROES['partners'])

# ---------- Блог ----------
# Усі 79 записів зі старого блогу Wix. Адреси лишаються ТІ САМІ, що на Wix: /post/<slug> та /blog/categories/<категорія>
CATS = {'Анонси': ['let-s-discuss', 'let-s-discuss-1', 'let-s-discuss-міжнародні-діалоги', 'старт-курсу-human-rights', 'всеукраїнський-турнір-кубок-фенікса', 'вінницька-дебатна-ліга-статті'],
        'Конкурси': ['конкурс-послуг-моніторингу-і-оцінки', 'конкурс-на-закупівлю-послуг-smm', 'конкурс-на-закупівлю-послуг-постачання-реклами'],
        'Новини': ['тренінги-з-дебатів-та-ефективної-комунікації-для-команд-червоного-хреста-україни', 'завершення-курсу-human-rights', 'вінницька-дебатна-ліга-2023']}
_old = {b[2]: b for b in BLOG}
_cat = {}
_all = []
for x in json.load(open('deploy/blog_import.json', encoding='utf-8')):
    b = _old.get(x['slug']) or (x['title'], x['date'], x['slug'], x['cover'])
    _all.append(b)
    _cat[x['slug']] = next((k for k, v in CATS.items() if x['slug'] in v), None) or x['cat'] or ('Статті' if x['slug'] in _old else 'Анонси')
BLOG = sorted(_all, key=lambda b: b[1], reverse=True)
def cat_of(s): return _cat.get(s, 'Статті')
order = ['Статті', 'Новини', 'Анонси', 'Конкурси']
CATURL = {c: f'/blog/categories/{c.lower()}' for c in order}
def cat_chips(active):
    return '<div class="chips bcats">' + f'<a href="/blog"{" class=on" if active is None else ""}>Усі</a>' + ''.join(
        f'<a href="{CATURL[c]}"{" class=on" if c == active else ""}>{c} <small>{sum(1 for b in BLOG if cat_of(b[2]) == c)}</small></a>' for c in order) + '</div>'
side = '<nav class="side">' + ''.join(f'<a href="#{slug(c)}">{c}</a>' for c in order) + '</nav>'
secs = ''.join(f'<div id="{slug(c)}" class="bsec"><div class="bsh"><h2>{c}</h2><a class="btn o sm" href="{CATURL[c]}">Усі {sum(1 for b in BLOG if cat_of(b[2]) == c)}{AR}</a></div>{slider("".join(blog_card(*b) for b in [b for b in BLOG if cat_of(b[2]) == c][:9]), "posts")}</div>' for c in order)
# Блог тепер живе в БД (адмінка): сторінки /blog, /blog/categories/*, /post/* віддає blog.php.
# Тут лише експортуємо початкові дані (сід), які lms/lib.php імпортує при першому запуску.
os.makedirs('lms/seed', exist_ok=True)
_seed = []
for (t, d, s_, c) in BLOG:
    f = f'deploy/posts/{slug(s_)}.html'
    body = open(f, encoding='utf-8').read() if os.path.exists(f) else ''
    _seed.append({'slug': s_, 'title': t, 'date': d, 'cat': cat_of(s_), 'cover': img(c) if c else '', 'body': body})
json.dump(_seed, open('lms/seed/posts.json', 'w', encoding='utf-8'), ensure_ascii=False)
for c in order: PAGES.append(CATURL[c])
_cs = []
for cid, landing in (('debate', 'debate'), ('hr', 'human-rights')):
    d = json.load(open(f'lms/content/{cid}.json', encoding='utf-8'))
    cat = next(x for x in COURSES if x['id'] == landing)
    d.update({'page': cat['url'], 'card_img': img(cat['img']), 'price': cat['price'], 'facts': cat['facts'], 'text': cat['text']})
    _cs.append(d)
json.dump(_cs, open('lms/seed/courses.json', 'w', encoding='utf-8'), ensure_ascii=False)
open('lms/seed/.htaccess', 'w').write('Require all denied\n')

# ---------- Шаблони для PHP-сторінок (блог, курси, кабінет) ----------
os.makedirs('lms/partials', exist_ok=True)
def _layout(active):
    d = render_doc(active, '@@TITLE@@', '@@DESC@@', '{{BODY}}')
    d = re.sub(r'<link rel="canonical" href="[^"]*">', '<link rel="canonical" href="{{CANON}}">', d)
    d = re.sub(r'<meta property="og:url" content="[^"]*">', '<meta property="og:url" content="{{CANON}}">', d)
    d = re.sub(r'<meta property="og:image" content="[^"]*">', '<meta property="og:image" content="{{OGIMG}}">', d)
    d = re.sub(r'<meta property="og:type" content="[^"]*">', '<meta property="og:type" content="{{OGTYPE}}">', d)
    d = re.sub(r'<script type="application/ld\+json">.*?</script>', '', d)
    d = d.replace('@@TITLE@@', '{{TITLE}}').replace('@@DESC@@', '{{DESC}}').replace('</head>', '{{HEAD}}</head>').replace('<body>', '<body{{BODYATTR}}>{{PROGRESS}}', 1)
    return d
for name, active in (('layout', '/'), ('layout-blog', '/blog'), ('layout-courses', '/courses/'), ('layout-lms', '/lms/')):
    open(f'lms/partials/{name}.html', 'w', encoding='utf-8').write(_layout(active))
for old in ('head.html', 'foot.html'):
    if os.path.exists('lms/partials/' + old): os.remove('lms/partials/' + old)
# шаблон картки курсу для динамічних блоків
open('lms/partials/AR.html', 'w', encoding='utf-8').write(AR)
open('lms/partials/subscribe.html', 'w', encoding='utf-8').write(subscribe())
open('lms/partials/hero-blog.html', 'w', encoding='utf-8').write(hero_blue('{{H1}}', '{{SUB}}', HEROES['blog']))
open('lms/partials/hero-courses.html', 'w', encoding='utf-8').write(hero_dark('{{H1}}', '{{SUB}}', HEROES['courses'], '{{EXTRA}}', back=('Усі курси', '/courses/')))

# ---------- Сторінки зі старого сайту, що лишаються за тими ж адресами ----------
DIRS = ['HR', 'Проєктний менеджмент', 'SMM', 'Монтаж / motion design', 'Методист', 'Менеджер заходів', 'Content writer', 'Маркетинг', 'Робота з сайтом', 'YouTube-канал', 'Фандрейзинг']
VOL_WHY = [('Навички', 'Розвиваєш свої навички й здібності на реальних задачах.'), ('Проєкти', 'Береш участь у проєктах і подіях: курси, турніри, форуми, ідеатони.'),
           ('Команда', 'Підтримуюча команда, яка робить освіту для молоді з 2014 року.'), ('Вплив', 'Робиш реальний внесок у розвиток молоді України.')]
inp = lambda n, l, ph='', req=True, t='text': f'<label>{l}<input name="{n}" type="{t}" placeholder="{ph}"{" required" if req else ""}></label>'
page('/volunteer', 'Стати волонтером SetUp — долучитись до команди', 'Допомога в організації заходів, дебатних турнірів і навчальних програм. Розкажіть про себе — і ми підберемо напрям.',
     hero_blue('Стати<br>волонтером.', 'Ми шукаємо людей з різним досвідом і навичками. Головна вимога — готовність працювати разом заради спільних цілей.', HEROES['about'], f'<div class="row"><a class="btn w" href="#anketa">Заповнити анкету{AR}</a></div>') +
     f'''<section class="s"><div class="wrap">{sh('Що ти отримаєш.', '', '', 'Переваги')}<div class="g4">{''.join(f'<div class="card"><span class="n">0{i+1}</span><h3>{E(a)}</h3><p>{E(b)}</p></div>' for i,(a,b) in enumerate(VOL_WHY))}</div></div></section>
<section class="s alt round"><div class="wrap">{sh('Напрями.', 'Обери, де тобі цікаво допомагати. Можна кілька — напиши в анкеті.', '', 'Де потрібна допомога')}{chips(DIRS)}</div></section>
<section class="s" id="anketa"><div class="wrap" style="max-width:760px"><div class="fbox"><form class="form" action="/send.php" method="post" data-ajax><div class="eyebrow">Анкета</div><h3>Стати волонтером команди SetUp</h3>
<input type="hidden" name="kind" value="Волонтерство"><input name="website" tabindex="-1" autocomplete="off" class="hp" aria-hidden="true">
<label>Ім'я та прізвище<input name="name" required autocomplete="name"></label>{inp('email', 'Email', 'example@gmail.com', t='email')}{inp('phone', 'Телефон', '+380', t='tel')}
{inp('x_Соцмережі', 'Акаунт у соціальних мережах', 'instagram.com/…')}{inp('x_Місто', 'Місце проживання', 'Вінниця')}{inp('x_Діяльність', 'Рід діяльності (місце навчання / роботи)')}{inp('x_Мови', 'Рівень володіння іноземними мовами', 'англійська B2')}
<label>Напрям<select name="x_Напрям" required><option value="">Обери напрям</option>{''.join(f'<option>{E(d)}</option>' for d in DIRS)}</select></label>
<label>Мотивація долучитися до SetUp (від 50 слів)<textarea name="message" rows="5" required minlength="250"></textarea></label>
<label class="chk"><input type="checkbox" name="x_Розсилка" value="так"> Підпишіть мене на розсилку</label>
<small>Натискаючи «Надіслати», ви погоджуєтесь на обробку персональних даних.</small><button class="btn" type="submit">Надіслати{AR}</button><p class="ok">Дякуємо! Ми зв'яжемося з тобою найближчим часом ✦</p></form></div></div></section>''', HEROES['about'])

CC_FAQ = [('Який формат курсу?', 'Перевернутий клас: теорію (відео, статті, тести) вивчаєте самостійно, а на заняттях практикуєте з викладачем у форматі діалогу.'),
          ('Хто створив курс?', 'Beetroot Academy — шведсько-українська неприбуткова IT-школа. З 2014 року понад 6500 випускників по всій Україні.'),
          ('Чи отримаю я сертифікат?', 'Так, усі випускники отримували сертифікат.'), ('Чи буде новий набір?', 'Наразі курс завершено. Підпишіться на розсилку — повідомимо, якщо відкриємо набір знову.')]
page('/career-consulting', "Кар'єрна консультація — підготовка до співбесіди в IT | SetUp", "Курс SetUp і Beetroot Academy: як орієнтуватися в IT-галузі, підготуватися до співбесіди, написати резюме й супровідний лист. Курс завершено.",
     hero_dark("Кар'єрне<br>консультування.", 'Курс допоможе краще орієнтуватися в різних галузях IT, компаніях і посадах: як підготуватися до етапів співбесіди, написати якісне резюме та супровідний лист.', HEROES['courses'],
               chips(['Онлайн', '2 тижні', '3 спікери', '10 занять', 'Домашні завдання', 'від Beetroot Academy', 'Курс завершено']), back=('Усі курси', '/courses/')) +
     f'''<section class="s"><div class="wrap">{sh('Про курс.', '13 коротких уроків. У кожному — одне чи кілька відео, додаткові матеріали й домашнє завдання для підготовки до пошуку роботи.', '', 'Програма')}
<div class="g3"><div class="card"><span class="n">01</span><h3>Фідбек</h3><p>Кожен учасник отримує регулярний зворотний зв'язок від тренерок.</p></div><div class="card"><span class="n">02</span><h3>Теорія + практика</h3><p>Відео, статті й тести — самостійно; практика — на заняттях у форматі діалогу та дебатів.</p></div><div class="card"><span class="n">03</span><h3>Результат</h3><p>Готове резюме, супровідний лист і відпрацьовані відповіді на питання співбесіди.</p></div></div></div></section>
<section class="s alt round"><div class="wrap">{sh('Спікерки.', '', '', 'Хто веде')}<div class="g2"><div class="card"><span class="n">ІІ</span><h3>Ірина Ільченко</h3><p>Керівниця напрямку освіти дорослих фонду «Професійний розвиток Харкова», фахівчиня з професійної освіти, інтеграційна коучка, психологиня.</p></div><div class="card"><span class="n">НШ</span><h3>Наталія Шокурова</h3><p>Керівниця проєкту «Перспектива» фонду «Професійний розвиток Харкова», тренерка з розвитку soft skills, спеціалістка з навчання та розвитку персоналу.</p></div></div></div></section>
<section class="s dark round"><div class="wrap faqgrid"><div><div class="eyebrow">FAQ</div><h2>Є питання?</h2><p class="lead" style="margin-top:18px">Шукаєте актуальний курс? <a href="/courses/" style="color:#fff;text-decoration:underline">Дивіться всі курси SetUp</a>.</p></div>{faq(CC_FAQ)}</div></section>''' + subscribe(), HEROES['courses'])

# ---------- 404, .htaccess, sitemap ----------
page('/404/', 'Сторінку не знайдено — SetUp', 'Сторінку не знайдено',
     hero_blue('Такої сторінки<br>немає.', 'Можливо, вона переїхала разом зі старим сайтом.', HEROES['blog'], '<div class="row"><a class="btn w" href="/">На головну</a><a class="btn w" href="/blog">Блог</a></div>'))
PAGES.remove('/404/')

rules = ['# --- згенеровано deploy/build.py ---', 'Options -MultiViews -Indexes', 'AddDefaultCharset UTF-8', 'ErrorDocument 404 /404/index.html', 'ErrorDocument 410 /404/index.html',
         '# Адреси без слеша в кінці, як на Wix (/post/..., /blog, /volunteer): не додаємо слеш і не робимо зайвий редирект', 'DirectorySlash Off', 'RewriteEngine On',
         'RewriteCond %{HTTP_HOST} ^www\\.(.+)$ [NC]', 'RewriteRule ^ https://%1%{REQUEST_URI} [R=301,L]',
         '# https: CityHost працює через nginx-проксі, тому дивимось і на X-Forwarded-Proto; тестовий домен *.chost.com.ua не чіпаємо', 'RewriteCond %{HTTP_HOST} !\\.chost\\.com\\.ua$ [NC]', 'RewriteCond %{HTTPS} !=on', 'RewriteCond %{HTTP:X-Forwarded-Proto} !https [NC]', 'RewriteCond %{HTTP:X-Forwarded-Ssl} !on [NC]', 'RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [R=301,L]',
         '# Wix-адреси, що лишились такими самими: /post/x/ та /blog/ → без слеша',
         'RewriteRule ^(post/[^/]+|blog|blog/categories/[^/]+|volunteer|career-consulting)/$ /$1 [R=301,L]']
for old, new in REDIRECTS.items():
    if old.strip('/') == new.strip('/'): continue
    rules.append(f'RewriteRule ^{re.escape(old.strip("/"))}/?$ {new} [R=301,L]')
rules += ['# Сторінки Wix, яких більше немає → найближчі нові',
          'RewriteRule ^servicesdebate/?$ /business/ [R=301,L]', 'RewriteRule ^challenges/?$ /courses/ [R=301,L]', 'RewriteRule ^challenge-page/.*$ /courses/human-rights/ [R=301,L]',
          'RewriteRule ^dialogue/?$ /projects/dialogue-plus/ [R=301,L]', 'RewriteRule ^lets-discuss/?$ /projects/lets-discuss/ [R=301,L]',
          'RewriteRule ^blog/categories/' + re.escape('інтерв-ю') + '/?$ /blog [R=301,L]', 'RewriteRule ^blog/page/\\d+/?$ /blog [R=301,L]', 'RewriteRule ^blog/hashtags/.*$ /blog [R=301,L]',
          '# Форум Wix (спам) і профілі — прибрано назавжди', 'RewriteRule ^(groups|members|group|profile)(/.*)?$ - [G,L]',
          'RewriteRule ^_files/.*$ /projects/ [R=301,L]',
          '# Блог із БД (адмінка) — ті самі адреси, що на Wix',
          'RewriteRule ^blog$ /blog.php [L,QSA]', 'RewriteRule ^blog/categories/([^/]+)$ /blog.php?cat=$1 [B,L,QSA]', 'RewriteRule ^post/([^/]+)$ /blog.php?slug=$1 [B,L,QSA]',
          'RewriteRule ^sitemap\\.xml$ /sitemap.php [L]',
          '# Нові курси, створені в адмінці (без статичної сторінки)',
          'RewriteCond %{DOCUMENT_ROOT}/courses/$1/index.html !-f', 'RewriteRule ^courses/([a-z0-9-]+)/?$ /course-page.php?slug=$1 [L,QSA]',
          '# Статичні сторінки віддаються через _page.php: SEO з адмінки, аналітика, свіжі курси й записи блогу',
          'RewriteCond %{REQUEST_URI} !^/(lms|admin|assets)/', 'RewriteCond %{REQUEST_FILENAME} -d', 'RewriteCond %{REQUEST_FILENAME}/index.html -f', 'RewriteRule ^(.*)$ /_page.php?p=$1 [B,L,QSA]',
          '<IfModule mod_expires.c>\nExpiresActive On\nExpiresByType text/css "access plus 7 days"\nExpiresByType image/webp "access plus 30 days"\n</IfModule>',
          '<IfModule mod_deflate.c>\nAddOutputFilterByType DEFLATE text/html text/css application/javascript image/svg+xml\n</IfModule>']
open('.htaccess', 'w', encoding='utf-8').write('\n'.join(rules) + '\n')
today = datetime.date.today().isoformat()
# sitemap.xml генерує sitemap.php (статичні сторінки звідси + блог і курси з БД)
json.dump([{'path': p, 'lastmod': LASTMOD.get(p, today)} for p in PAGES if not p.startswith('/blog')], open('lms/seed/pages.json', 'w', encoding='utf-8'), ensure_ascii=False)
if os.path.exists('sitemap.xml'): os.remove('sitemap.xml')
open('robots.txt', 'w').write(f'User-agent: *\nAllow: /\nSitemap: {SITE["url"]}/sitemap.xml\n')
print(f'built {len(PAGES)} pages')
