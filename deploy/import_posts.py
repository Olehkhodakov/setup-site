"""Одноразовий імпорт усіх записів блогу Wix (setup-posts.json + setup-post-imgs.json з браузера)
→ deploy/posts/*.html, deploy/blog_import.json, assets/img/wix/*.webp, deploy/images.json"""
import json, re, os, sys, base64, html as H
from urllib.parse import urlsplit, urlunsplit, parse_qsl, urlencode
ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__))); os.chdir(ROOT)
src, imgsrc = sys.argv[1], sys.argv[2]
D = json.load(open(src)); IM = json.load(open(imgsrc))
W = 'https://static.wixstatic.com/media/'
imap = json.load(open('deploy/images.json'))
for n, b64 in IM.items():
    dest = 'assets/img/wix/' + re.sub(r'\.(jpe?g|png|webp|gif)$', '.webp', n.replace('~mv2', ''))
    open(dest, 'wb').write(base64.b64decode(b64))
    imap[W + n] = '/' + dest
json.dump(imap, open('deploy/images.json', 'w'), indent=1)
def slug(s): return re.sub(r'[^0-9a-zа-яіїєґ]+', '-', s.lower()).strip('-')
def fix_url(m):
    u = H.unescape(m.group(1))
    p = urlsplit(u)
    if 'facebook.com' in p.netloc or 'instagram.com' in p.netloc:
        q = [(k, v) for k, v in parse_qsl(p.query) if not k.startswith('__') and k not in ('fbclid',)]
        u = urlunsplit((p.scheme, p.netloc, p.path, urlencode(q), ''))
    u = re.sub(r'^https?://(www\.)?setup\.org\.ua', '', u)
    ext = not u.startswith('/') and not u.startswith('#') and not u.startswith('mailto:')
    return f'<a href="{H.escape(u)}"' + (' target="_blank" rel="noopener"' if ext else '') + '>'
def clean(h):
    h = re.sub(r'<a href="([^"]*)">', fix_url, h)
    h = re.sub(r'<a [^>]*>(\s*)</a>', r'\1', h)            # порожні посилання
    def im(m):
        u = m.group(1)
        return f'<img src="{imap[u]}" alt="" loading="lazy">' if u in imap else ''
    h = re.sub(r'<img src="([^"]+)"[^>]*>', im, h)
    h = re.sub(r'<p>(\s|&nbsp;|​|<br>)*</p>\n?', '', h)
    h = h.replace('​', '')
    return h.strip()
existing = {f[:-5] for f in os.listdir('deploy/posts')}
out = []
for s, v in D['posts'].items():
    date = (v.get('pub') or '2022-01-01')[:10]
    cover = v.get('cover')
    out.append({'title': v['title'], 'date': date, 'slug': s, 'cover': cover if cover in imap else None,
                'cat': (v.get('cats') or [None])[0]})
    f = f'deploy/posts/{slug(s)}.html'
    if slug(s) in existing: continue
    body = clean(v['html'])
    # перший абзац часто дублює заголовок
    body = re.sub(r'^<p>(?:<strong>)?' + re.escape(H.escape(v['title'], False)) + r'\.?(?:</strong>)?</p>\n?', '', body)
    open(f, 'w', encoding='utf-8').write(body + '\n')
out.sort(key=lambda x: x['date'], reverse=True)
json.dump(out, open('deploy/blog_import.json', 'w', encoding='utf-8'), ensure_ascii=False, indent=1)
print(len(out), 'posts;', sum(1 for x in out if not x['cat']), 'without category;', sum(1 for x in out if not x['cover']), 'without cover')
