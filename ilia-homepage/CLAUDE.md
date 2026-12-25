# Ilia's Homepage: front-end

A personal (not professional) website for Ilia, a software developer who enjoys photography and hiking.

This folder holds the front-end's **static files**: CSS, page scripts, images. Caddy serves them directly at `/` (e.g. `/style.css`). The **pages' HTML** is in `../backend/views/` (PHP templates rendered by Slim routes). See `../CLAUDE.md` for how it all fits together and for the project structure. Everything runs through Docker at http://localhost:8080; nothing works opened from disk.

## Files here
- `style.css`: the public site's styles, with colors as variables at the top
- `admin.css`: the admin panel's styles (a separate look, loaded only by `backend/views/admin-layout.php`)
- `albums.js`: album list, and the album page: all photos as a thumbnail grid; a click opens a lightbox (Previous/Next links, "Photo 3 of 12" counter, left/right arrow keys, Esc / × / backdrop to close). Loaded from `/api/albums`
- `ambebi.js`: Ambebi list and story pages, loaded from `/api/ambebi`
- `admin.js`: shared admin core (`window.Admin`), login (password, then SMS code), log out
- `admin-dashboard.js`, `admin-ambebi.js`, `admin-albums.js`: the admin's dashboard, Ambebi and album pages (see `../CLAUDE.md`, "Admin pages")
- `favicon.ico`: the edelweiss at 16, 32 and 48px, for browsers that do not use the SVG. If `images/edelweiss.svg` changes, re-render it
- `images/`: banner and card photos, `my-photo.jpg` (Ilia's portrait), `edelweiss.svg` (the site icon), `badges/` (88x31 footer badges, original SVGs). Album and Ambebi photos are not here: they are uploaded in the admin and live in `backend/storage/files/uploads/`

Always use absolute paths (`/images/x.jpg`, `/style.css`): pages live at nested addresses like `/en/ambebi/3`.

## JavaScript
- Ilia prefers JavaScript where it makes the site nicer to use. Keep it small and plain, with no libraries or frameworks.
- Page content comes from the API with `fetch('/api/...?lang=' + document.documentElement.lang)`.
- Interface text for scripts comes from the page: `JSON.parse(document.getElementById('i18n').textContent)`, which holds the `js.*` strings from `backend/App/Lang`. Never hard-code visible text in a script.
- Insert API text with `textContent`, never `innerHTML`.
- Show and hide things with the `hidden` attribute. `style.css` makes `[hidden]` always win, even over `display: flex`.

## Admin look
- A management panel, separate from the public site (the mid-2000s design rules below are for the public site only). `admin.css`, layout `backend/views/admin-layout.php`.
- Navy top bar (brand with the edelweiss, View site, language switch, user, Log out), dark sidebar (Dashboard, Ambebi, Albums; the active item has an orange edge; a row of tabs below 760px wide), light grey work area with white panels.
- Pieces: `.adm-head` (page title + main button), `.adm-stats` tiles, `.admin-section` panels (grey header strip), `.admin-form`, `.lang-columns` (ქართული and English side by side), `.admin-table` (hover rows, `.status-published/draft/scheduled` badges), `.admin-photos` (the cover has an orange frame), `.button` / `.button-small` / `.button-danger` / `.link-button`, `.error` (red) / `.notice` (green).
- Login: the bare layout, a centered white box over a navy band.
- The admin's colors and type stay in the site's family (navy, orange accent, Verdana / Trebuchet MS / Sylfaen).

## Languages
- Georgian is the default and has no URL prefix (`/ambebi`). English is under `/en/` (`/en/ambebi`). The switch sits at the top right of the banner.
- All interface text is in `backend/App/Lang/ka.php` and `en.php`, with the same keys in both. The Georgian text is Claude's translation; Ilia should check it.
- Georgian needs a font with Georgian letters: the font stacks include `Sylfaen` (Windows). Other systems fall back on their own.

## Footer
- Built once in `backend/views/layout.php`. Left: "© year Ilia · Send me an email" and "Last updated: …". Right: the badge row.
- Settings are in `backend/config/site.php`: `updated` (the "Last updated" date), `email`, `badges`.
- **Last updated:** the date Ilia last changed the site, not today's date. Whenever you change anything on the site, set `updated` to that day ("YYYY-MM-DD").
- **Badges:** Edelweiss powered, No cookies / no trackers, and Ilia / link to me! (links to the home page). "Best viewed in hiking boots" is commented out by Ilia; "Hand-coded" was removed at Ilia's request. Leave them off unless asked. To add one: put an 88x31 image in `images/badges/` and add a line to `badges`.
- Keep "No cookies / no trackers" true: public pages never set cookies (the admin's login cookie exists only under `/api/auth`). No analytics or third-party embeds while the badge is shown.
- The footer is one 45px bar on desktop, so the home page stays short. Do not give the badges their own row on desktop.

## Albums
- Stored in MySQL and managed in the admin (`/admin/albums`). `/albums` lists covers; `/albums/<id>` shows every photo of the album as thumbnails (`.photo-grid`, about 4 per row on desktop, 2 on phones, as many rows as needed). A click opens the photo large in a `.lightbox` over the page (dark backdrop, white framed box, the classic 2000s style).
- Thumbnails use the 600px `_t.jpg` versions; the lightbox loads the full photo.
- Only published albums with photos show. With none, the page says "No albums yet." The static sample albums are gone.

## Ambebi
- Replaced the Hiking Diary. News-like posts: title, cover photo, text and more photos, in Georgian and English. Stored in MySQL (`posts`, `post_photos`) and managed in the admin (`/admin/ambebi`).
- `/ambebi` lists them, 10 per page (`?page=2`), newest first. `/ambebi/<id>` shows one story.
- An empty translation falls back to the other language.
- Never make up posts, hikes or places. Use only what Ilia gives.
- A hike map (Leaflet + OpenStreetMap) was built and removed; Ilia does not need it for now. Do not add it back unless asked.

## Design rules
- Mid-2000s to early 2010s personal website look: photo banner, glossy gradient tabs, centered white box, framed photos, blue underlined links, orange headings. Not modern or minimal.
- Verdana for text, Trebuchet MS for headings (plus Sylfaen for Georgian).
- The edelweiss (`images/edelweiss.svg`, original drawing) is the site icon: the favicon, and beside the site name in the banner.
- On desktop the home page must fit a small laptop screen without scrolling, in both languages. Its footer ends at about 640px; do not make it taller.
- It must also work on phones.

## Still to do
- Replace the text in [brackets] (projects)
- Replace the GitHub links
- Replace the sample photos in `images/` (banner, cards). They are Unsplash photos, taken from the Minimal Mistakes theme repo, not Ilia's own (except `my-photo.jpg`)
- Upload albums and Ambebi in the admin
