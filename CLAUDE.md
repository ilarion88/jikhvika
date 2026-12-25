# jikhvika: Ilia's Homepage

A personal website in two languages (Georgian and English), with an admin backend for managing its content.

**Keep the "Project structure" section below up to date: update it every time a file or folder is added, removed or renamed.** Front-end rules (design, footer, badges, languages) are in `ilia-homepage/CLAUDE.md`.

## How it fits together
- **Pages are routes, not .html files.** Slim renders each page from a PHP view (`backend/views/`): `/`, `/projects`, `/albums`, `/albums/{id}`, `/ambebi`, `/ambebi/{id}`, and the admin pages (`/admin...`). Georgian has no prefix; English is under `/en/...`. The header, nav and footer exist once, in `views/layout.php`.
- **Content comes from the API.** Views render the frame; the page scripts (`ilia-homepage/*.js`) `fetch('/api/...')` the content. Plain JS, no libraries or frameworks.
- **Static files** (CSS, JS, images) are in `ilia-homepage/` and served directly by Caddy.
- **Backend:** PHP 8.5, Slim 4, MVC (Controllers → Services → Repositories, with DTOs/Entities, Views), MySQL 8.4. Based on the PHP part of `D:/projects/slim-api-template`, **without Redis and without Phinx**. Rate limits live in a MySQL table, and the schema is plain SQL files.
- **Docker** (`backend/docker-compose.yml`), Caddy routes requests:
  1. `/api/*` → Slim (JSON)
  2. `/uploads/*` → uploaded photos
  3. an existing file in `ilia-homepage/` → served as is (`*.md` hidden)
  4. everything else → Slim (pages)
- **Hosting:** AWS, planned. The production setup (domain `.ge`, HTTPS in Caddy, `APP_ENV=production`, `SMS_DRIVER=ubill`, secrets) is still to do.

## Running it
```
cd backend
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
- Interface text: `App/Lang/{ka,en}.php` via `Translator`. Views use `$t('key')`. `js.*` keys go to the page scripts as JSON (`#i18n`).
- Content: one column per language (`title_ka`, `title_en`). An empty one falls back to the other language (`LanguageContext::pick`).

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
- Pages: `/albums` (covers) and `/albums/{id}` (all photos as thumbnails, several per row; a click opens the photo large in a lightbox over the page with Previous/Next, "Photo 3 of 12", ←/→ keys, Esc / × / backdrop click to close; `#3` opens photo 3 directly); both via `ilia-homepage/albums.js`. Unknown or unpublished id → 404.

## Photos (uploads)
- `App/Services/ImageService`: checks the real type from the content (JPG, PNG, WebP; never SVG), max 15 MB and 36 megapixels, then decodes and re-encodes. That fixes the EXIF orientation, makes transparency white, and drops all metadata (GPS).
- Saves `<random>.jpg` (max 2000px) and `<random>_t.jpg` (600px wide thumbnail). The database stores only the first path; `ImageService::thumbPath/thumbUrl` derive the thumbnail.
- Storage locations `ambebi`, `albums` in `PathResolver` → `storage/files/uploads/<name>/`.
- One photo per request (multipart field `photo`); the admin uploads several one after another, with progress.
- PHP `memory_limit` is 512M (`docker/php/uploads.ini`) for decoding big photos. Changing that file needs `docker compose up -d --build app`.

## Admin pages
- `/admin/login` (`/en/admin/login`): step 1 username + password, step 2 the SMS code (with "« Start over"). Already logged in → goes to `/admin`.
- The admin is separate from the public site: its own layout `views/admin-layout.php` and stylesheet `ilia-homepage/admin.css` (the public `layout.php` / `style.css` are not used). Top bar: brand, "View site ↗", language switch, logged-in user, Log out. Left sidebar: Dashboard, Ambebi, Albums (a row of tabs on narrow screens). Controllers pass `'layout' => 'admin-layout'` and `'section'` (active sidebar item); the login page passes `'bare' => true` (centered box only).
- `/admin`: dashboard with counts from `GET /api/admin/stats` (published / draft / scheduled stories, albums and how many are visible, photos) and quick actions. Not logged in → `/admin/login`.
- `/admin/ambebi`: list (title, status: published / draft / scheduled, date, photo count). `/admin/ambebi/new`, `/admin/ambebi/{id}`: both languages side by side, published + date, cover photo, more photos with captions (ka/en), delete.
- `/admin/albums`: list. `/admin/albums/new`, `/admin/albums/{id}`: title and place in both languages, published, photos with captions, "Make cover", delete.
- A new story or album is saved first (to get an id), then the page reloads as its edit page, where photos can be added.
- Scripts: `ilia-homepage/admin.js` (shared core `window.Admin`: `ready`, `api`, `uploadAll`, `photoGrid`; login; log out) + `admin-dashboard.js` / `admin-ambebi.js` / `admin-albums.js`.
- The access token is kept only in page memory (never localStorage); every admin page gets a fresh one from `POST /api/auth/refresh` using the httpOnly cookie. `Admin.api` refreshes once on a 401 (the token lasts 15 minutes), so long editing sessions keep working.
- Logging out → `/admin/login?logged_out` shows "You have logged out."
- Admin API (JWT + admin role), JSON except uploads:
  - Dashboard: `GET /api/admin/stats` → `{posts: {published, draft, scheduled}, albums: {total, visible}, photos: {albums, ambebi}}`
  - Ambebi: `GET|POST /api/admin/ambebi`, `GET|PUT|DELETE /api/admin/ambebi/{id}`, `POST|DELETE …/{id}/cover`, `POST …/{id}/photos`, `PUT|DELETE …/{id}/photos/{photoId}`
  - Albums: `GET|POST /api/admin/albums`, `GET|PUT|DELETE /api/admin/albums/{id}`, `PUT …/{id}/cover {photo_id}`, `POST …/{id}/photos`, `PUT|DELETE …/{id}/photos/{photoId}`
  - Form checks (`Services/ContentInput`) and their messages follow `?lang=`. PUT replaces all fields, like the forms send them.
- Admin pages have `noindex` and no link from the public site.
- API messages for login (wrong password, wrong code, session ended, rate limit) and the SMS text are translated (`auth.*`, `rate.*`, `sms.*` in `App/Lang`), following `?lang=`.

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
- Errors: `App\Exceptions\ApiErrorHandler`. It returns JSON for `/api/*` and an HTML error page (in the URL's language) for pages. 5xx details are hidden unless `APP_DEBUG=true`.
- New API feature: route in `config/routes.php` → Controller (validates with `Services\Validator` + Respect rules) → Service (logic) → Repository + Interface (SQL via PDO, bound in `config/container.php`).
- New page: route in the `$pages` group (`config/routes.php`) → `PageController` method → `views/pages/<name>.php`; texts in `App/Lang`.
- Views: escape everything with `$e()`. Links via `$url('/path')`, so they keep the language.
- Timezone: `APP_TIMEZONE=Asia/Tbilisi`. PHP uses it, and every MySQL connection is set to the same offset, so `NOW()`, stored dates and dates typed in the admin are all Georgian time. Rows created before this change (25 Dec 2026, e.g. the first admin user) have UTC timestamps.
- Time maths in SQL (`NOW() + INTERVAL ...`).
- Never commit `.env`. `env.sample` lists every setting.
- Uploads go under `storage/files/uploads` through `Infrastructure/Storage` (random names, type checked from content; named paths in `PathResolver`).
- Git: repository on `main`, nothing committed yet. Commit only when Ilia asks.

## Project structure
```
jikhvika/
├── CLAUDE.md                      this file: overview + structure
├── .gitignore                     OS/editor files (backend has its own)
├── ilia-homepage/                 static front-end files (served by Caddy at /)
│   ├── CLAUDE.md                  front-end rules (design, footer, badges, languages)
│   ├── style.css                  public site styles
│   ├── admin.css                  admin panel styles (separate look)
│   ├── albums.js                  album list + album page (photo grid + lightbox), from /api/albums
│   ├── ambebi.js                  Ambebi list + story, from /api/ambebi
│   ├── admin.js                   admin core (window.Admin), login (2 steps), log out
│   ├── admin-dashboard.js         admin: dashboard counts
│   ├── admin-ambebi.js            admin: Ambebi list + edit (texts, cover, photos)
│   ├── admin-albums.js            admin: albums list + edit (texts, photos, cover)
│   ├── favicon.ico
│   └── images/                    photos, my-photo.jpg, edelweiss.svg, badges/
└── backend/                       Slim 4 app (pages + API) + Docker
    ├── App/
    │   ├── Controllers/           PageController (pages), PostController + AlbumController (public API),
    │   │                          AdminPostController + AdminAlbumController + AdminDashboardController (admin API),
    │   │                          UserController (API: login, verify, refresh, logout, me)
    │   ├── DTOs/                  LoginRequest, VerifyCodeRequest, UserAuth, RefreshToken, LoginCode
    │   ├── Entities/              UserEntity, PostEntity, AlbumEntity, PhotoEntity
    │   ├── Enums/                 Role
    │   ├── Exceptions/            ApiErrorHandler (JSON + HTML error pages) + typed exceptions
    │   │                          (incl. ServiceUnavailable: 503 with a safe, translated message)
    │   ├── Helpers/               ApiResponse, RefreshCookie, LanguageContext, Translator, View
    │   ├── Infrastructure/
    │   │   ├── Sms/               SmsSenderInterface, UbillSmsSender (uBill), LogSmsSender (dev),
    │   │   │                      SmsNotSentException, SmsRateLimitedException
    │   │   └── Storage/           FileStorageInterface, LocalFileStorage, PathResolver
    │   ├── Lang/                  ka.php, en.php (interface text)
    │   ├── Middleware/            Auth (JWT), Role, RateLimit (MySQL), RequestLogger,
    │   │                          Language (API), PathLanguage (pages)
    │   ├── Repositories/          Base, UnitOfWork, User, Token (sessions), LoginCode, Post, Album, Dashboard (+ interfaces),
    │   │                          Photo (base) → PostPhoto, AlbumPhoto
    │   └── Services/              UserService (login flow), PostService + AlbumService (public),
    │                              AdminPostService + AdminAlbumService + AdminDashboardService, ImageService (uploads),
    │                              ContentInput (admin form checks), RateLimiter, Validator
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
    ├── public/index.php           Slim entry point
    ├── storage/                   logs/ and files/uploads/ (git-ignored contents)
    ├── Dockerfile                 php:8.5-fpm + pdo_mysql, gd, exif, zip
    ├── docker-compose.yml         app, web (Caddy :8080), db (MySQL 8.4), phpmyadmin
    ├── composer.json / .lock      slim, psr7, php-di, dotenv, php-jwt, monolog, respect/validation, ip-address-middleware
    ├── env.sample                 every setting, documented (.env is git-ignored)
    └── .gitignore, .dockerignore
```
