import json, sys, ssl, http.client
from urllib.parse import quote, urlsplit
d = json.load(open('/home/claude/import/setup-posts.json'))
paths = ['/' ] + ['/post/' + s for s in d['posts']] + ['/blog', '/blog/categories/новини', '/blog/categories/анонси', '/blog/categories/конкурси', '/blog/categories/статті', '/blog/categories/інтерв-ю',
  '/career-consulting', '/for-donors-setup', '/dialogue', '/partners', '/debate', '/all-courses-setup', '/volunteer', '/groups', '/trainings', '/human-rights-registration', '/members',
  '/servicesdebate', '/human-rights-setup', '/trainingsforcompanies', '/about-us-setup', '/challenges', '/events', '/lets-discuss', '/lesson1', '/hr-lesson1',
  '/challenge-page/110fc9f6-0408-4d41-999d-476f6bdd8ad1', '/group/grupa-setap/discussion', '/post/leadership/']
ctx = ssl._create_unverified_context()
def get(host, path):
    c = http.client.HTTPSConnection('127.0.0.1', 8443, context=ctx); c.request('GET', quote(path, safe="/%?=&-_.~"), headers={'Host': host}); r = c.getresponse(); r.read(); return r.status, r.getheader('Location')
bad = []; stats = {}
for p in paths:
    host, path, hops, chain = 'setup.org.ua', p, 0, []
    while True:
        st, loc = get(host, path); chain.append(st)
        if st in (301, 302) and hops < 5:
            u = urlsplit(loc); host = u.hostname or host; path = (u.path or '/') ; hops += 1
            from urllib.parse import unquote; path = unquote(path)
        else: break
    key = f'{"→".join(map(str, chain))}'; stats[key] = stats.get(key, 0) + 1
    if chain[-1] not in (200, 410) or len(chain) > 2: bad.append((p, chain, path))
    if '-v' in sys.argv: print(p, chain, path)
print(len(paths), 'URLs', stats); print('PROBLEMS:', bad)
# www + http variant
print('www:', get('www.setup.org.ua', '/post/leadership'))
