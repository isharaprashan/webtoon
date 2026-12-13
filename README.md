# ToonLanka

A modern, unified Laravel + Bootstrap 5 online story platform. Anyone can browse and read published stories, and registered writers can create stories, upload cover images, and publish chapters in English, Sinhala, or both.

- **Framework**: Laravel 12 (unified full-stack in the main folder)
- **UI**: Bootstrap 5.3 + Bootstrap Icons + Blade Templates, with React 19 "islands" (Writer Studio, story reader, Focus Mode) built by Vite
- **Editor**: TipTap rich-text editor
- **Database**: MySQL (XAMPP), database `toonlanka`

## Running locally

1. Start **MySQL** in the XAMPP control panel.
2. Start the app from the main folder (`c:\xampp\htdocs\webtoon`):
   ```bash
   php artisan serve
   ```
   Open **http://127.0.0.1:8000** (or configure Apache to point to `public/`).

### First-time setup on a new machine
```bash
composer install
copy .env.example .env      # set DB_CONNECTION=mysql, DB_DATABASE=toonlanka, DB_USERNAME=root
php artisan key:generate
php artisan migrate
php artisan db:seed          # creates the default admin account (see below)
npm install
npm run build               # builds the React pages into public/build
```

While changing React code (`resources/js/`), run `npm run dev` next to `php artisan serve` for live reload.
Set `APP_URL` in `.env` to the address you open the site at: uploaded image URLs are built from it.

**Images (uploads):** every uploaded picture (profile photos, story covers, chapter images, logo/favicon) is saved straight into `public/uploads/{avatars,covers,chapters,site}/` and served by the web server: no `storage:link` symlink. The database stores the relative path (`uploads/covers/7_1734000000_ab12cd34.jpg`). Pictures saved by older versions are moved there by `php artisan migrate` (or `php artisan toonlanka:move-uploads`, safe to run again; the old copies are kept).

**Shared hosting (cPanel / Namecheap):** if the site's web folder is `public_html` rather than Laravel's own `public/` folder, add `UPLOADS_PATH=/home/USER/public_html/uploads` to `.env` (use your real path), then run `php artisan config:clear` and `php artisan migrate`. Without it, uploads would be saved in Laravel's `public/uploads`, which visitors can't reach.

**Google sign-in:** in Google Cloud Console → APIs & Services → Credentials, create an *OAuth client ID* (Web application) and add `{APP_URL}/auth/google/callback` (for example `http://127.0.0.1:8000/auth/google/callback`) as an *Authorized redirect URI*. Put the values in `.env` as `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET` and `GOOGLE_REDIRECT_URI`, then run `php artisan config:clear`. Until these are set, the Google button shows "Google sign-in is not available right now".

Local test accounts (this machine only):
- Author: username `demowriter`, password `password123`
- Reader: username `demoreader`, password `password123`
- Admin panel (`/admin/login`): username `admin`, password `admin123`. **Change it** in Admin → Site Settings → Admin password before going live.

## Features

- **Home & Discovery**: Spotlight story, genre pills with counts, Popular Stories, and Recently Updated feeds
- **Browse**: Search by title/description/author, filter by genre and completion status, sort, and paginate
- **Two-step publishing**: (1) **Create Story** (`/writer/stories/create`) is a details-only form: bilingual title and description, genre, cover image, tags and Ongoing/Completed. Creating it goes to (2) **Manage Story** (`/writer/stories/{slug}/edit`): the same details on top with Save / Publish / Unpublish, and a **Chapters** table of contents below (number, title, status, views, Edit, Read, Delete, **+ Add New Chapter**). All reading content lives in chapters
- **Story Page**: breadcrumb, genre badge, description, author, date, chapter count, views, Share, the **Read in: English | සිංහල** switch (hidden when only one language exists), cover, **Start Reading** and the chapter list
- **Sinhala-first reading**: readers start in සිංහල unless they have picked English by hand (saved in `localStorage`). If a chapter only exists in the other language, it opens in that language. The chapter reader and Focus Mode always show the `සිංහල | English` switch; choosing a language the chapter was not published in shows a friendly "not available" card with a one-click button to the language that exists
- **Single-language publishing**: a chapter can be Sinhala only, English only, or both (at least one language needs a title and content). Chapter lists show `සිංහල`, `EN` or `සිං | EN` badges
- **Portrait covers**: covers are uploaded and previewed as 2:3 book covers (e.g. 800 × 1200 px), matching the story cards
- **Focus Mode** (on chapters): distraction-free overlay with reading progress and time left, EN/සිං switch, Light/Sepia/Dark themes and font size controls
- **Bilingual chapters**: `title_en/_si` and rich-HTML `content_en/_si` per chapter, `chapter_number`, `status` (draft/published), `views_count`
- **Chapter Writing Studio** (`/writer/stories/{slug}/chapters/create`, `…/chapters/{id}/edit`): a full-focus, document-style page (no story metadata). Action bar with Back, story name + chapter number, Preview, Save Draft and Publish Chapter; English / සිංහල tabs; centred document page; toolbar with undo/redo, H1/H2/H3/Normal, font family and size, bold/italic/underline/strike, text colour and highlight, alignment, lists, blockquote, divider, link and **Insert Image**. Click an image for Word-style resize handles (aspect ratio kept) and a mini toolbar to align left/centre/right, reset size or delete; the width and alignment are saved in the HTML. On phones the toolbar shows the core tools with a "More tools" button
- **Import from Word (.docx)**: a bar above the editor takes a `.docx` (pick or drag-and-drop, up to 10 MB) and fills the active language tab. The first Title line, or a Heading 1 at the top, becomes the chapter title; headings, bold/italic/underline/strike, colours, highlights, alignment, links, nested lists, tables (as paragraphs) and pictures are kept. Pictures are saved to `public/uploads/chapters/` and stay resizable (wider than 720 px starts at 720 px; EMF/WMF/SVG are skipped and reported). If the tab already has text, the author confirms before it is replaced. **Download Word Template** gives `ToonLanka_Chapter_Template.docx` with English and Sinhala samples; its grey instruction notes are ignored on import. The parser is built in (ZipArchive + DOMDocument), so no extra Composer package is needed
- **Chapter Reader**: story link, chapter number and title, author, published date, read time, views, Share, Previous/Next chapter, chapter switcher, progress bar, arrow-key navigation, the **Read in: English | සිංහල** switch and **Focus Mode**
- **Writer Dashboard**: stats, story list, delete, and chapters per story

### Readers, authors and admins
- **Guests** can browse, search and read every published story and chapter (language switch and Focus Mode included) without an account
- **Readers** (every new sign-up) get a **Profile** (`/profile`) with **My Library** (stories saved with **Save to Favorites**) and **Authors I Follow**, can **rate** stories 1–5 ★ and **comment**, and get **in-app notifications** (navbar bell with unread badge, `/notifications`) when an author they follow publishes a new story or chapter. Guests who try any of these are sent to log in and brought back afterwards
- **Sign in with Google**: "Continue with Google" on Log In and "Sign up with Google" on Create Account (Laravel Socialite, same session login as the forms). A new Google user becomes a reader with a generated username and no local password; an existing account with the same Google-verified email is linked, and the Google profile picture is used if the account has none. Banned accounts are refused; cancelling or a failure returns to Log In with a message
- **Account Settings** (`/profile/settings`, also in the navbar menu and on My Profile): change the display name, `@username` (live "available / taken" check; letters, numbers and underscores), short bio and **profile picture** (JPG/PNG/WEBP/GIF up to 5 MB, uploaded right away to `public/uploads/avatars/` with a spinner and instant preview, Remove Photo). Change the password (current password required), or **set a first password** for Google-only accounts, which also signs out other devices. **Danger Zone**: deleting the account needs the word `DELETE` (plus the password, if the account has one) and removes the profile, library, follows, ratings, comments, the author's stories and chapters and their uploaded pictures. Admin accounts can't be deleted here. Name and picture changes update the navbar, profile page and story comments right away, including in other open tabs
- **Join as an Author**: the profile shows a "Join as an Author" card; the form (pen name, short bio, primary writing language, optional social link) turns on **Author Mode** (`is_author`), unlocking the Writer Studio, Create Story and chapter publishing. Writer routes and publishing APIs require Author Mode
- **Author pages** (`/authors/{username}`): bio, followers, stories, **Follow Author**, and the blue **verified ✓** badge (also shown on story cards, story and chapter headers, and comments)
- **Ratings & Reviews** on each story page: average (e.g. `4.8 ★`), count, a 5→1 star breakdown, and all comments with avatar, time and the commenter's star rating

### Admin panel (`/admin`)
Separate sign-in at `/admin/login` on its own `admin` session guard (an admin session does not sign you in or out of the public site). All `/admin` pages and `/admin/api/stats` use the `admin` middleware.
- **Dashboard**: total site visits and unique visitors (logged by the `TrackVisit` middleware as a salted hash, never the raw IP; bots and API calls are skipped), story and chapter views, users, authors, stories, chapters, comments and ratings, a 14-day page-view chart with a table view, top pages, most-read stories, new users and latest comments
- **Users & Authors**: search/filter, **Ban / Activate** (banned users are signed out and cannot log in), **Verify Author** (verified badge) and grant/revoke Author Mode
- **Stories**: search/filter by status and genre, **Feature**, **Publish/Unpublish**, **Delete**
- **Genres**: add, rename (English + සිංහල), reorder, delete (only when no story uses it)
- **Comments**: search and delete
- **Site Settings** (`site_settings` table): site name, tagline, logo and favicon upload, footer text, contact email, social links, home hero headline/subheadline, featured stories and **Maintenance Mode** (visitors see a "back soon" page; signed-in admins still see the site). Changes show on the public site immediately
- **Favicon**: `public/favicon.svg` (the ToonLanka mark) by default; an uploaded favicon, or otherwise the uploaded logo, replaces it in every page's `<link rel="icon">`

## Story API (Laravel Sanctum: bearer token or the logged-in web session)

| Method | Path | Notes |
|---|---|---|
| POST | `/api/upload-image` | **The one upload endpoint.** Multipart `image` (JPG/PNG/WEBP/GIF ≤ 5 MB; ICO too for `site`) + `folder`: `avatars` (any signed-in user), `covers` / `chapters` (authors), `site` (admins, using their /admin login). Saves to `public/uploads/{folder}/` and returns `{ success, path, url, width, height }`. Forms then save the `path` as JSON |
| POST | `/api/stories` | Create story details: `title_en/_si`, `summary_en/_si`, `category_id`, `tags`, `cover_image` (path from `/api/upload-image`, folder `covers`), `is_completed`, `status` = `draft`/`published` |
| PUT | `/api/stories/{slug}` | Update (author only) |
| GET | `/api/stories/{slug}` | Both language versions; increments `views_count` for readers |
| GET | `/api/categories` | Category list (English + Sinhala names) |
| POST | `/api/chapters/import-docx` | Authors: `file` = .docx up to 10 MB; returns `{ title, content_html, images, skipped_images, words }` |
| GET | `/api/chapters/docx-template` | Downloads `ToonLanka_Chapter_Template.docx` (public) |
| GET | `/api/profile` | The signed-in user's account details, including `has_password` |
| GET | `/api/profile/username-check?username=` | `{ available, message }` |
| POST | `/api/profile/update` | JSON: `name`, `username`, `bio`, optional `avatar` (a path from `/api/upload-image`, or `null` to remove) |
| POST | `/api/profile/password` | `current_password` (when the account has one), `new_password`, `new_password_confirmation` |
| DELETE | `/api/profile/delete` | `confirm=DELETE` plus `password` when the account has one; logs out and returns `{ redirect }` |
| POST | `/api/stories/{slug}/chapters` | Create a chapter: `title_en/_si`, `content_en/_si`, `status`; the chapter number is assigned automatically |
| PUT | `/api/stories/{slug}/chapters/{id}` | Update a chapter (author only) |
| DELETE | `/api/stories/{slug}/chapters/{id}` | Delete; later chapters are renumbered |
| GET | `/api/stories/{slug}/chapters/{id}` | Both language versions plus previous/next; increments `views_count` for readers |

Publishing a story needs a title and a genre; a chapter needs at least one language with both a title and content. Story and chapter HTML is sanitised on the server (`app/Support/HtmlSanitizer.php`).

Run the tests with `php artisan test`.
