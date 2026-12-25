# Jikhvika

A personal website in two languages (Georgian and English), with an admin backend for managing its content.

**Keep the "Project structure" section below up to date: update it every time a file or folder is added, removed or renamed.** Front-end rules (design, footer, badges, scripts) are in "Front-end" below.

## How it fits together
- **Pages are routes, not .html files.** Slim renders each page from a PHP view (`views/`): `/`, `/projects`, `/albums`, `/albums/{id}`, `/ambebi`, `/ambebi/{id}`, and the admin pages (`/admin...`). Georgian has no prefix; English is under `/en/...`. The header, nav and footer exist once, in `views/layout.php`.
- **Content comes from the API.** Views render the frame; the page scripts (`public/js/`) `fetch('/api/...')` the content. Plain JS, no libraries or frameworks.
- **Static files** (CSS, JS, images, favicon) are in `public/` (the web root, next to `index.php`) and served directly by Caddy. No `.js` or `.css` in `views/`.
- **Scripts, standard layout:** each layout loads its stylesheet in `<head>` and, at the bottom of `<body>`, its **global** script (`js/site.js` public, `js/admin/admin.js` admin), then the **page's own** scripts. Controllers pass those as `'scripts' => ['/js/<section>/<page>.js']` (our `@stack('scripts')`). Page scripts live in a folder per section: `index.js` for a list, `show.js` for one item, `edit.js` for an admin form.
- **Backend:** PHP 8.5, Slim 4, MVC (Controllers → Services → Repositories, with DTOs/Entities, Views), MySQL 8.4. Based on the PHP part of `D:/projects/slim-api-template`, **without Redis and without Phinx**. Rate limits live in a MySQL table, and the schema is plain SQL files.
- **Docker** (`docker-compose.yml`), Caddy routes requests:
  1. `/api/*` → Slim (JSON)
  2. `/uploads/*` → uploaded photos
  3. an existing file in `public/` → served as is. Never a folder, `*.php` (index.php would be sent as source), a dotfile (`.htaccess`, `.env`) or `*.md`: those go on to Slim, which answers 404
  4. everything else → Slim (pages)
- **Hosting:** AWS, planned. The production setup (domain `.ge`, HTTPS in Caddy, `APP_ENV=production`, `SMS_DRIVER=ubill`, secrets) is still to do.

## Running it
```
cd jikhvika                     # the repository root: the Slim project lives at the top level
cp env.sample .env              # then fill in DB_PASS, DB_ROOT_PASS, JWT_SECRET
docker compose up -d --build
docker compose exec app php bin/create-admin.php --username=<name> --phone=+995...
```
- Site and API: http://localhost:8080 (API health: `/api/health`)
- phpMyAdmin: http://localhost:8081 (bound to 127.0.0.1)
- MySQL from the host: `127.0.0.1:3307`
- `vendor/` lives in a Docker volume, so the IDE flags Composer classes as unknown. That is expected; check syntax with `docker compose exec app php -l <file>`.
- The SQL in `docker/mysql/initdb/` only runs on an empty database. For an existing one, run a new file by hand: `docker compose exec -T db sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" jikhvika' < docker/mysql/initdb/0X-....sql`. To start over in development: `docker compose down -v`.
- After editing `docker/Caddyfile`: `docker compose restart web`.
- Caching: `.js`/`.css` are sent with `Cache-Control: no-cache` (the browser revalidates every time, a 304 when unchanged), so a changed script is never run against new pages from a stale copy. `/uploads/*` is cached for a year (random file names never change content).

## Languages
- `App/Helpers/LanguageContext`: `SUPPORTED = ['ka', 'en']`, `DEFAULT = 'ka'` (no URL prefix).
- Pages: language from the URL (`PathLanguageMiddleware`). API: `?lang=`, then `Accept-Language` (`LanguageMiddleware`).
- Interface text: `lang/{ka,en}.php` via `Translator`. Views use `$t('key')`. `js.*` keys go to the page scripts as JSON (`#i18n`).
- Content: one column per language (`title_ka`, `title_en`). An empty one falls back to the other language (`LanguageContext::pick`).

## Front-end
Static files live in `public/` and are served at the same URLs (`/css/site.css`, `/js/site.js`, `/images/...`, `/favicon.ico`). Always use absolute paths: pages live at nested addresses like `/en/ambebi/3`. Everything runs through Docker at http://localhost:8080; nothing works opened from disk.

### Files
- `css/site.css`: the public site's styles, with colors as variables at the top. `css/admin.css`: the admin panel (loaded only by `views/admin-layout.php`).
- `js/site.js`: **public global**, loaded by `views/layout.php` on every public page. `window.Site`: `T` (interface text), `lang`, `el`, `fill`, `niceDate`, `api` (GET `/api/...` in the page language; resolves to `data`, rejects with `error.status`), `message`.
- `js/albums/index.js` (album list), `js/albums/show.js` (photo grid + lightbox), `js/ambebi/index.js` (story list with page links), `js/ambebi/show.js` (one story).
- `js/admin/admin.js`: **admin global**, loaded by `views/admin-layout.php` on every admin page. `js/admin/login.js`, `dashboard.js`, `ambebi/{index,edit}.js`, `albums/{index,edit}.js`: the admin's pages.
- `favicon.ico`: the edelweiss at 16, 32 and 48px, for browsers that do not use the SVG. If `images/edelweiss.svg` changes, re-render it.
- `images/`: banner and card photos, `my-photo.jpg` (Ilia's portrait), `edelweiss.svg` (the site icon), `badges/` (88x31 footer badges, original SVGs). Album and Ambebi photos are uploads, in `storage/files/uploads/`.

### JavaScript
- Ilia prefers JavaScript where it makes the site nicer to use. Keep it small and plain, with no libraries or frameworks.
- One global script per side, loaded by the layout at the bottom of `<body>`; page scripts in a folder per section, passed by the controller as `'scripts'`, so a page loads only what it needs. Shared helpers belong in the global script, not copied into page scripts.
- Each script is a self-contained `(function () { ... })();` that uses `window.Site` or `window.Admin`. Content comes from the API (`Site.api('/albums')`, `Admin.api('GET', '/admin/albums')`) in the page's language.
- Interface text comes from the page's `#i18n` JSON (`Site.T` / `Admin.T`): the `js.*` strings from `lang/`. Never hard-code visible text in a script.
- Insert API text with `textContent`, never `innerHTML`.
- Show and hide things with the `hidden` attribute. Both stylesheets make `[hidden]` always win, even over `display: flex`.

### Design rules (public site)
- Mid-2000s to early 2010s personal website look: photo banner, glossy gradient tabs, centered white box, framed photos, blue underlined links, orange headings. Not modern or minimal.
- Verdana for text, Trebuchet MS for headings, plus `Sylfaen` in the font stacks for Georgian letters (Windows; other systems fall back on their own).
- The edelweiss (`images/edelweiss.svg`, original drawing) is the site icon: the favicon, and beside the site name ("Jikhvika") in the banner.
- On desktop the home page must fit a small laptop screen without scrolling, in both languages. Its footer ends at about 640px; do not make it taller.
- It must also work on phones.
- Album pages: every photo as a thumbnail (`.photo-grid`, about 4 per row on desktop, 2 on phones); a click opens a `.lightbox` (dark backdrop, white framed box, the classic 2000s style). Thumbnails use the 600px `_t.jpg` versions; the lightbox loads the full photo.

### Admin look
- A management panel, separate from the public site (the design rules above are for the public site only). `css/admin.css`, layout `views/admin-layout.php`.
- Navy top bar (brand with the edelweiss, View site, language switch, user, Log out), dark sidebar (Dashboard, Ambebi, Albums; the active item has an orange edge; a row of tabs below 760px wide), light grey work area with white panels.
- Pieces: `.adm-head` (page title + main button), `.adm-stats` tiles, `.admin-section` panels, `.admin-form`, `.lang-columns` (ქართული and English side by side), `.admin-table` (`.status-published/draft/scheduled` badges), `.admin-photos` (the cover has an orange frame), `.button` / `.button-small` / `.button-danger` / `.link-button`, `.error` (red) / `.notice` (green).
- Login: the bare layout, a centered white box over a navy band. Colors and type stay in the site's family (navy, orange accent, Verdana / Trebuchet MS / Sylfaen).

### Footer
- Built once in `views/layout.php`. Left: "© year Ilia · Send me an email" and "Last updated: …". Right: the badge row. Settings in `config/site.php`: `updated`, `email`, `badges`.
- **Last updated:** the date Ilia last changed the site, not today's date. Whenever you change anything on the site, set `updated` to that day ("YYYY-MM-DD").
- **Badges:** Edelweiss powered, No cookies / no trackers, and Ilia / link to me! (links to the home page). "Best viewed in hiking boots" is commented out by Ilia; "Hand-coded" was removed at Ilia's request. Leave them off unless asked. To add one: an 88x31 image in `images/badges/` and a line in `badges`.
- Keep "No cookies / no trackers" true: public pages never set cookies (the admin's login cookie exists only under `/api/auth`). No analytics or third-party embeds while the badge is shown.
- The footer is one 45px bar on desktop, so the home page stays short. Do not give the badges their own row on desktop.

### Content rules
- The Georgian interface text is Claude's translation; Ilia should check it.
- Never make up posts, hikes, albums or places. Use only what Ilia gives.
- A hike map (Leaflet + OpenStreetMap) was built and removed; Ilia does not need it for now. Do not add it back unless asked.

### Still to do
- Replace the text in [brackets] (projects) and the GitHub links.
- Replace the sample photos in `images/` (banner, cards). They are Unsplash photos, taken from the Minimal Mistakes theme repo, not Ilia's own (except `my-photo.jpg`).

## Ambebi (replaced the Hiking Diary)
- Tables `posts` (title/body per language, cover, `is_published`, `published_at`, soft delete) and `post_photos` (path, caption per language, `sort_order`).
- Public: only published, not deleted, `published_at <= NOW()`. A future date means scheduled.
- `GET /api/ambebi?page=N` → `{items: [{id, title, excerpt, cover, published_at}], page, pages, total}`, 10 per page.
- `GET /api/ambebi/{id}` → `{id, title, body, cover, photos: [{url, thumb, caption}], published_at}`. `body` is plain text; a blank line starts a paragraph. The list's `cover` is the thumbnail.
- The story page returns a real 404 for unknown or unpublished ids, and uses the post title as the page `<title>`.
- Photos are stored in `storage/files/uploads/ambebi/` and served at `/uploads/ambebi/...`.
- Deleting is a real delete (rows and files); `is_deleted` is unused for now.

## Albums
- Tables `albums` (title/place per language, `cover_photo_id`, `is_published`) and `album_photos` (path, caption per language, `sort_order`). Schema: `03-albums.sql`.
- On the site an album shows only when it is published **and** has at least one photo. Newest first.
- Cover: the chosen photo (`cover_photo_id`), else the first photo. Deleting the cover photo sets it back to the first (`ON DELETE SET NULL`).
- `GET /api/albums` → `[{id, title, place, cover (thumbnail), photo_count}]`. `GET /api/albums/{id}` → `{id, title, place, photos: [{url, thumb, caption}]}`.
- Pages: `/albums` (covers, `js/albums/index.js`) and `/albums/{id}` (all photos as thumbnails, several per row; a click opens the photo large in a lightbox over the page with Previous/Next, "Photo 3 of 12", ←/→ keys, Esc / × / backdrop click to close; `#3` opens photo 3 directly; `js/albums/show.js`). Unknown or unpublished id → 404.

## Photos (uploads)
- `App/Services/ImageService`: checks the real type from the content (JPG, PNG, WebP; never SVG), max 15 MB and 36 megapixels, then decodes and re-encodes. That fixes the EXIF orientation, makes transparency white, and drops all metadata (GPS).
- Saves `<random>.jpg` (max 2000px) and `<random>_t.jpg` (600px wide thumbnail). The database stores only the first path; `ImageService::thumbPath/thumbUrl` derive the thumbnail.
- Storage locations `ambebi`, `albums` in `PathResolver` → `storage/files/uploads/<name>/`.
- One photo per request (multipart field `photo`); the admin uploads several one after another, with progress.
- PHP `memory_limit` is 512M (`docker/php/uploads.ini`) for decoding big photos. Changing that file needs `docker compose up -d --build app`.

## Admin pages
- `/admin/login` (`/en/admin/login`): step 1 username + password, step 2 the SMS code (with "« Start over"). Already logged in → goes to `/admin`.
- The admin is separate from the public site: its own layout `views/admin-layout.php` and stylesheet `public/css/admin.css` (the public `layout.php` / `css/site.css` are not used). Top bar: brand, "View site ↗", language switch, logged-in user, Log out. Left sidebar: Dashboard, Ambebi, Albums (a row of tabs on narrow screens). Controllers pass `'layout' => 'admin-layout'` and `'section'` (active sidebar item); the login page passes `'bare' => true` (centered box only).
- `/admin`: dashboard with counts from `GET /api/admin/stats` (published / draft / scheduled stories, albums and how many are visible, photos) and quick actions. Not logged in → `/admin/login`.
- `/admin/ambebi`: list (title, status: published / draft / scheduled, date, photo count). `/admin/ambebi/new`, `/admin/ambebi/{id}`: both languages side by side, published + date, cover photo, more photos with captions (ka/en), delete.
- `/admin/albums`: list. `/admin/albums/new`, `/admin/albums/{id}`: title and place in both languages, published, photos with captions, "Make cover", delete.
- A new story or album is saved first (to get an id), then the page reloads as its edit page, where photos can be added.
- Scripts: `js/admin/admin.js` (global, loaded by the admin layout: `window.Admin` with `ready`, `request`, `refresh`, `api`, `uploadAll`, `photoGrid`, `titleOf`, `shortDate`; log out) + the page's own: `login.js`, `dashboard.js`, `ambebi/index.js` / `ambebi/edit.js`, `albums/index.js` / `albums/edit.js`.
- The access token is kept only in page memory (never localStorage); every admin page gets a fresh one from `POST /api/auth/refresh` using the httpOnly cookie. `Admin.api` refreshes once on a 401 (the token lasts 15 minutes), so long editing sessions keep working.
- Logging out → `/admin/login?logged_out` shows "You have logged out."
- Admin API (JWT + admin role), JSON except uploads:
  - Dashboard: `GET /api/admin/stats` → `{posts: {published, draft, scheduled}, albums: {total, visible}, photos: {albums, ambebi}}`
  - Ambebi: `GET|POST /api/admin/ambebi`, `GET|PUT|DELETE /api/admin/ambebi/{id}`, `POST|DELETE …/{id}/cover`, `POST …/{id}/photos`, `PUT|DELETE …/{id}/photos/{photoId}`
  - Albums: `GET|POST /api/admin/albums`, `GET|PUT|DELETE /api/admin/albums/{id}`, `PUT …/{id}/cover {photo_id}`, `POST …/{id}/photos`, `PUT|DELETE …/{id}/photos/{photoId}`
  - Form checks (`Services/ContentInput`) and their messages follow `?lang=`. PUT replaces all fields, like the forms send them.
- Admin pages have `noindex` and no link from the public site.
- API messages for login (wrong password, wrong code, session ended, rate limit) and the SMS text are translated (`auth.*`, `rate.*`, `sms.*` in `lang/`), following `?lang=`.

## Admin login API (two steps)
1. `POST /api/auth/login {username, password}`: sends a 6-digit code by SMS and returns `{challenge, phone (masked), expires_in}`.
2. `POST /api/auth/verify {challenge, code}`: returns `{access_token, expires_in, user}` and sets the refresh token as an httpOnly cookie (`jikhvika_refresh`, `Path=/api/auth`, `SameSite=Strict`).
- `POST /api/auth/refresh` (cookie): new access token, and the refresh token is rotated. `POST /api/auth/logout` (cookie): ends the session at once.
- Protected routes need `Authorization: Bearer <access_token>`. `GET /api/me` returns the logged-in user.
- Codes: valid `LOGIN_CODE_TTL` seconds (300), max `LOGIN_CODE_MAX_ATTEMPTS` tries (5), single use. Only hashes are stored.
- `/api/auth/login` and `/verify` are limited to `AUTH_LIMIT_MAX` requests per `AUTH_LIMIT_WINDOW` per IP (10 per 15 min). `/refresh` and `/logout` use the normal API limit, because every admin page load refreshes. To reset the counters in development: `DELETE FROM rate_limits`.
- Admin users are created only with `bin/create-admin.php`. There is no sign-up route.
- Cookies exist only under `/api/auth`, for the admin. Public visitors get none (the "No cookies / no trackers" badge must stay true).

## SMS
- `App/Infrastructure/Sms/SmsSenderInterface` is chosen by `SMS_DRIVER` in `config/container.php`:
  - `ubill`: real SMS through uBill (`UbillSmsSender`, docs https://ubill.ge/api-docs). Needs `UBILL_API_KEY` and `UBILL_BRAND_ID` in `.env`; the app refuses to start the driver without them.
  - `log`: development only. Writes the message, including the code, to `storage/logs/app-<date>.log`. Refused when `APP_ENV=production`.
- uBill call: `POST https://api.ubill.dev/v1/sms/send`, header `key`, JSON `{brandID, numbers: ["995599123456"], text, otp: true}`. Numbers go without `+`. `otp: true` gives top priority and uBill's per-number OTP protection; use it only for login codes.
- `UBILL_BRAND_ID` is the ID of a sender name registered in uBill and **approved** by them. `docker compose exec app php bin/ubill-check.php` shows the balance and the sender names with IDs and approval status; `--send=+995...` sends one test SMS.
- Failures: uBill's OTP cooldown (statusID 47) → `SmsRateLimitedException` → 429 "wait N seconds" (`sms.cooldown`, `Retry-After`). Anything else (wrong key or brand, no balance, uBill down; statusIDs 10–99, HTTP 401/403/429) → `SmsNotSentException` → 503 "the SMS code could not be sent" (`sms.failed`, shown via `ServiceUnavailableException`). The real reason is in the log.
- The uBill driver never logs the message text (it holds the code) and masks the number.
- `UBILL_BASE_URL` points the driver at a fake server for tests; leave it empty.
- Differs from the docs: `GET /v1/sms/brandNames` answers `{"statusID": 0, "brands": [...]}`. The key goes in the `key` header (works there; keep it out of URLs).
- uBill may refuse calls from IP addresses not allowed in the account (HTTP 403): on AWS, allow the server's IP in uBill if needed.

## Conventions
- Responses: `App\Helpers\ApiResponse` (`{success, status, data, error}`).
- Errors: `App\Handlers\ApiErrorHandler` (the typed exceptions it maps to HTTP codes stay in `App\Exceptions`). It returns JSON for `/api/*` and an HTML error page (in the URL's language) for pages. 5xx details are hidden unless `APP_DEBUG=true`.
- New API feature: route in `config/routes.php` → Controller (validates with `Services\Validator` + Respect rules) → Service (logic) → Repository + Interface (SQL via PDO, bound in `config/container.php`).
- New page: route in the `$pages` group (`config/routes.php`) → `PageController` method → `views/pages/<name>.php`; texts in `lang/`. Its script goes in `public/js/<section>/<page>.js` and is passed as `'scripts'`; it uses `window.Site` (public) or `window.Admin` (admin) instead of its own helpers.
- Views: escape everything with `$e()`. Links via `$url('/path')`, so they keep the language.
- Timezone: `APP_TIMEZONE=Asia/Tbilisi`. PHP uses it, and every MySQL connection is set to the same offset, so `NOW()`, stored dates and dates typed in the admin are all Georgian time. Rows created before this change (25 Dec 2026, e.g. the first admin user) have UTC timestamps.
- Time maths in SQL (`NOW() + INTERVAL ...`).
- Never commit `.env`. `env.sample` lists every setting.
- Uploads go under `storage/files/uploads` through `Infrastructure/Storage` (random names, type checked from content; named paths in `PathResolver`).
- Git: repository on `main`. Commit only when Ilia asks.

## Project structure
```
jikhvika/
├── CLAUDE.md                  this file: overview + structure
├── .gitignore                 .env, vendor/, logs and uploads, OS/editor files
├── App/
│   ├── Controllers/           PageController (pages), PostController + AlbumController (public API),
│   │                          AdminPostController + AdminAlbumController + AdminDashboardController (admin API),
│   │                          UserController (API: login, verify, refresh, logout, me)
│   ├── DTOs/                  LoginRequest, VerifyCodeRequest, UserAuth, RefreshToken, LoginCode
│   ├── Entities/              UserEntity, PostEntity, AlbumEntity, PhotoEntity
│   ├── Enums/                 Role
│   ├── Exceptions/            typed exceptions mapped to HTTP codes
│   │                          (incl. ServiceUnavailable: 503 with a safe, translated message)
│   ├── Handlers/              ApiErrorHandler (JSON for /api, HTML error pages otherwise)
│   ├── Helpers/               ApiResponse, RefreshCookie, LanguageContext, Translator, View
│   ├── Infrastructure/
│   │   ├── Database/          UnitOfWork + UnitOfWorkInterface (transactions)
│   │   ├── Sms/               SmsSenderInterface, UbillSmsSender (uBill), LogSmsSender (dev),
│   │   │                      SmsNotSentException, SmsRateLimitedException
│   │   └── Storage/           FileStorageInterface, LocalFileStorage, PathResolver
│   ├── Middleware/            Auth (JWT), Role, RateLimit (MySQL), RequestLogger,
│   │                          Language (API), PathLanguage (pages)
│   ├── Repositories/          Base, User, Token (sessions), LoginCode, Post, Album, Dashboard (+ interfaces),
│   │                          Photo (base) → PostPhoto, AlbumPhoto
│   └── Services/              UserService (login flow), PostService + AlbumService (public),
│                              AdminPostService + AdminAlbumService + AdminDashboardService, ImageService (uploads),
│                              ContentInput (admin form checks), RateLimiter, Validator
├── lang/                      ka.php, en.php (interface text, plain arrays; loaded by Translator)
├── views/
│   ├── layout.php             public: head, banner + language switch, tabs, footer
│   ├── admin-layout.php       admin: top bar, sidebar, content (or the bare login box)
│   └── pages/                 home, projects, albums, album, ambebi, ambebi-post, error,
│                              admin, admin-login, admin-posts, admin-post-edit,
│                              admin-albums, admin-album-edit
├── bin/
│   ├── create-admin.php       create/update the admin user
│   └── ubill-check.php        uBill setup check: balance, sender names (IDs), optional test SMS
├── config/                    bootstrap, container (DI), app (middleware), routes, site (footer settings)
├── docker/
│   ├── Caddyfile              routing (api / uploads / static / pages), security headers
│   ├── mysql/initdb/          01-schema.sql (users, login_codes, user_sessions, rate_limits),
│   │                          02-ambebi.sql (posts, post_photos), 03-albums.sql (albums, album_photos)
│   └── php/uploads.ini        15 MB uploads, 512M memory
├── public/                    web root (Caddy): index.php for PHP, everything else served as files
│   ├── index.php              Slim entry point
│   ├── .htaccess              rewrite rule for Apache hosting (not used by Caddy)
│   ├── css/                   site.css (public), admin.css (admin panel)
│   ├── js/
│   │   ├── site.js            public global (window.Site), loaded by layout.php on every public page
│   │   ├── albums/            index.js (album list), show.js (photo grid + lightbox)
│   │   ├── ambebi/            index.js (story list + pages), show.js (one story)
│   │   └── admin/
│   │       ├── admin.js       admin global (window.Admin), loaded by admin-layout.php on every admin page
│   │       ├── login.js       login (2 steps)
│   │       ├── dashboard.js   dashboard counts
│   │       ├── ambebi/        index.js (list), edit.js (texts, cover, photos)
│   │       └── albums/        index.js (list), edit.js (texts, photos, cover)
│   ├── images/                banner, cards, my-photo.jpg, edelweiss.svg, badges/
│   └── favicon.ico
├── storage/                   logs/ and files/uploads/ (git-ignored contents)
├── Dockerfile                 php:8.5-fpm + pdo_mysql, gd, exif, zip
├── docker-compose.yml         app, web (Caddy :8080), db (MySQL 8.4), phpmyadmin
├── composer.json / .lock      slim, psr7, php-di, dotenv, php-jwt, monolog, respect/validation, ip-address-middleware
├── env.sample                 every setting, documented (.env is git-ignored)
└── .dockerignore
```
