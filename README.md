# SetUp site

Static site for setup.org.ua (moved from Wix). Ukrainian only.

- Content: `deploy/content.py`, blog post bodies: `deploy/posts/<slug>.html`
- Build: `python3 deploy/build.py` → generates all `index.html` pages, `.htaccess` (301 redirects from old Wix URLs), `sitemap.xml`
- Images: `python3 deploy/fetch_images.py` downloads Wix images into `assets/img/wix/`
- Forms post to `send.php` → email to office@setup.org.ua
- Deploy: a CRON job on CityHost runs `deploy/deploy.php` every few minutes, same as okstudio-site.
  `deploy/` and this README are not uploaded to the site.

## LMS (/lms/)
PHP 8 + SQLite. Courses: `lms/content/*.json` (lessons, YouTube IDs, quizzes, homework) — edit JSON to change lessons.
On first request `lms/config.php` is created with a random `setup_key`; open `/lms/admin.php` and use that key to create the admin.
The `lms/data/` folder must be writable by PHP (database `lms.sqlite`). Config and data are not in git.
Password reset emails use PHP `mail()` — check that CityHost sends mail from `no-reply@setup.org.ua`.

## SEO при переїзді з Wix
- Блог: усі 79 записів за ТИМИ Ж адресами, що на Wix: `/post/<slug>`, категорії `/blog/categories/<назва>`, `/blog`.
  Адреси без слеша в кінці працюють завдяки `DirectorySlash Off` + внутрішньому rewrite у `.htaccess`.
- Сторінки, що змінили адресу, мають 301 (див. `.htaccess`); `/volunteer` і `/career-consulting` лишились на місці.
- Форум Wix (`/groups`, `/group/*`, `/members`) віддає 410 Gone — там був спам.
- Перевірка всіх старих адрес: `python3 deploy/check_urls.py` (потрібен локальний Apache з цим `.htaccess`).
- Після переключення DNS: подати `sitemap.xml` у Google Search Console, стежити за «Індексуванням» 2–3 тижні.

## Адмінка (/admin/) і кабінет учасника (/lms/)
Усе працює на PHP 8 + SQLite (файл `lms/data/lms.sqlite`), без окремої бази даних і без сторонніх CMS.

**Перший запуск на хостингу**
1. Залийте файли. Папки `lms/`, `lms/data/` і `assets/uploads/` мають бути доступні PHP для запису.
2. Відкрийте `/admin/` — створиться `lms/config.php` з ключем `setup_key`. Введіть ключ, свій email і пароль — ви адміністратор.
3. При першому запуску в базу автоматично імпортуються: 79 записів блогу, 2 курси з уроками і контакти зі старого сайту (`lms/data/wix_contacts.json`, у git не потрапляє).

**Розділи адмінки**
- Огляд — заявки, нові учасники, домашки без відгуку, відвідуваність.
- Контакти — усі люди (Wix, реєстрації, форми), пошук, фільтри, картка людини, запис на курс, CSV-експорт.
- Заявки — усі форми сайту (`send.php` пише в базу й дублює листом).
- Блог — редактор записів, обкладинки, планування за датою, SEO-поля з передпереглядом Google. Адреси `/post/<slug>` як на Wix.
- Курси — створення курсу (отримує сторінку `/courses/<id>/`), уроки, конспект, тест, домашка, відео, порядок перетягуванням.
- Домашні завдання — відповіді учасників і відгук тренера (видно в уроці, кабінеті й листом).
- Аналітика — вбудована статистика без cookie + підключення GA4, GTM, Meta Pixel, Search Console.
- SEO сторінок — заголовок, опис, картинка для соцмереж і noindex для будь-якої сторінки.
- Команда — ролі: Редактор (контент, курси, домашки, SEO) і Адміністратор (+ контакти, заявки, коди, команда).

**Кабінет учасника**: курси з прогресом, відгуки тренера, профіль (дані, пароль, розсилка), сертифікати, видалення акаунта.
Люди зі старого сайту не мають пароля: при реєстрації чи «Забули пароль» з тим самим email вони отримують лист для активації.

**Як це влаштовано**: статичні сторінки віддаються через `_page.php`, який підставляє SEO з адмінки, коди аналітики, актуальні картки курсів, програму уроків і свіжі записи блогу. Блог — `blog.php`, нові курси — `course-page.php`, `sitemap.xml` — `sitemap.php`.
