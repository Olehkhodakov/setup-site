"""Скачує всі картинки static.wixstatic.com, згадані в content.py, у assets/img/wix/
і пише deploy/images.json (URL → локальний шлях). Потім build.py підставляє локальні копії.
Запускати на комп'ютері з доступом до інтернету: python3 deploy/fetch_images.py && python3 deploy/build.py"""
import os, re, json, urllib.request
ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__))); os.chdir(ROOT)
src = open('deploy/content.py', encoding='utf-8').read()
W = 'https://static.wixstatic.com/media/'
names = sorted(set(re.findall(r"'((?:d1c1d1|7b52d6|11062b)_[^']+)'", src)))
os.makedirs('assets/img/wix', exist_ok=True)
out = json.load(open('deploy/images.json')) if os.path.exists('deploy/images.json') else {}
for n in names:
    url = W + n
    dest = 'assets/img/wix/' + n.replace('~mv2', '')
    if not os.path.exists(dest):
        try:
            req = urllib.request.Request(url, headers={'User-Agent': 'Mozilla/5.0'})
            open(dest, 'wb').write(urllib.request.urlopen(req, timeout=60).read())
            print('ok  ', n)
        except Exception as e:
            print('FAIL', n, e); continue
    out[url] = '/' + dest
json.dump(out, open('deploy/images.json', 'w'), indent=1)
print(f'{len(out)} images mapped')
