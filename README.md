# 🎮 GameZone — Ultimate Gaming Download Website

A **production-ready** gaming discovery & download platform where users can explore
**legally free** PC, Android, browser and open-source games — with verified official
download links, reviews, wishlist, gaming news and a complete admin control panel.

> **Legal first:** GameZone never hosts game files. Every download button redirects to an
> official store, developer website or authorized platform (Steam, Epic, Google Play,
> publisher sites, open-source project pages).

---

## ✨ Features

### Public website
- **Premium dark gaming theme** — black/grey base, neon green + purple highlights,
  glassmorphism, smooth hover animations, fully responsive (mobile-first)
- **Homepage** — hero with live search, trending, most downloaded, latest, featured PC,
  Android, browser & open-source sections, categories, recently added, news, newsletter
- **SEO-friendly game pages** — `/games/valorant`, unique titles/descriptions,
  canonical URLs, Open Graph, Twitter Cards, **Schema.org `VideoGame` JSON-LD**,
  breadcrumbs (BreadcrumbList JSON-LD), lazy-loaded WebP-ready images
- **12 game categories** + platform filters (PC / Android / Browser), sorting
  (newest, downloads, rating, views, release, A–Z) and pagination
- **Game details** — banner, logo, screenshots (+ video embeds), full description,
  developer/publisher, release date, version, file size, languages, system requirements
  (min/recommended), installation steps, **verified download links**, related games
- **Download & Install guide (`/install`)** — the legal way to download and
  install free games: four steps, platform-by-platform instructions (PC, Android,
  browser, open-source), safety checklist (what to do / never), and FAQs.
  Every game also carries its own `install_instructions` (admin-editable) — the
  starter catalog is all free-to-play links via FreeToGame, so no file is hosted.
- **🔥 Free Games Hub (`/free-games`)** — every limited-time giveaway in one place:
  - Manual giveaways for Steam / GOG / Prime Gaming / itch.io / Epic — no external sync
  - **Countdown timers** on each card, `100% FREE` pulse badge, "was ₹X" strike price
  - **Claim → My Free Library** gamification (AJAX, one per user) + **Freebie
    Champions** leaderboard on the hub
  - **Price alerts** — "notify me when [game] goes free" (email capture + admin inbox
    with CSV export & mark-notified)
  - Free-to-play spotlight, curated **"free games like GTA / FPS / puzzle"** lists,
    recently-ended archive, weekly digest newsletter CTA
  - Homepage section **"Claim Before It Ends"** + nav link `🔥 Free` + game-page
    **"100% FREE NOW" banner** when a giveaway is linked to that game
- **Ratings & reviews** — star distribution bars, AJAX review form (one per user/game)
- **User system** — register, login/logout, forgot/reset password, email verification
  tokens, profile dashboard with **wishlist, download history, my reviews,
  Free Library (claimed giveaways), settings**
- **Blog** — gaming news & articles with tags, share buttons, BlogPosting JSON-LD
- **Contact form** + **newsletter** (AJAX, rate-limited) + ad slots
- **Dynamic XML sitemap** (`/sitemap.xml`), `robots.txt`,404 page, dark/**light theme toggle**

### Admin panel (`/admin`)
- Secure admin login (bcrypt, rate limiting, session regeneration)
- **My Account** — view last login (time + IP), edit own email/name, and
  **change own password** (current-password required, min8 chars, session id
  regenerated after the change)
- **Admin accounts** (super admin only) — create editors/super-admins, change
  roles, reset anyone's password, enable/disable, delete; **lockout guards**
  prevent demoting or deleting the last active super admin (and yourself)
- Roles: `super_admin` = full control (everything incl. settings/users/ads/
  admins); `editor` = content only (games, blog, reviews, messages…)
- Dashboard — stats,14-day downloads bar chart, top games, recent reviews
- **Games CRUD** — all metadata, image uploads (logo/banner/screenshots), category
  checkboxes, repeatable download-link rows, SEO fields, featured/trending flags
- **🎮 Import from TheGamesDB** (`/admin/games/import`) — zero manual typing:
  - Search the TheGamesDB database by name → full record with description,
    genres→categories, release date, developer/publisher, banner, logo, screenshots
    — images downloaded & stored locally (no hotlinking)
  - Duplicates blocked (title+slug); the TheGamesDB API key is stored in Admin → Settings
  - TheGamesDB has no official store URL — add the download link manually in the game editor
- **Categories, Blog, Users (ban/activate), Reviews moderation, Contact messages,
  Newsletter (+ CSV export), Advertisements, Settings & SEO**
- **Giveaways** — manual CRUD (no Epic sync), claim counts, live / scheduled / hidden badges
- **Price Alerts inbox** — pending badge, mark notified, bulk action, CSV export
- Role support: `super_admin` / `editor`

### REST API (`/api`)
| Endpoint | Description |
|---|---|
| `GET /api/search?q=` | Live search suggestions |
| `GET /api/games?platform=pc&sort=downloads&page=1` | Filtered catalog |
| `GET /api/games/{slug}` | Full game payload + links |
| `GET /api/categories` · `GET /api/blog` · `GET /api/stats` | Taxonomy / news / stats |
| `GET /api/giveaways` | Live giveaways (claim links + countdowns) |
| `GET /admin/games/import-search?q=` | Admin: search TheGamesDB |
| `POST /admin/games/import-run` | Admin: create game |
| `POST /wishlist` · `POST /review` · `POST /newsletter/subscribe` | AJAX actions (CSRF) |
| `POST /giveaway/claim` · `POST /giveaway/alert` | Save to Free Library / price alert |

### Security
- `password_hash()` (bcrypt cost 12) + `password_needs_rehash()` rotation
- PDO **prepared statements** everywhere (no SQL string concatenation)
- **CSRF tokens** on every form + AJAX (`X-CSRF-Token`), `hash_equals()` timing-safe compare
- **XSS protection** — `htmlspecialchars(ENT_QUOTES)` on every output (`e()`)
- Session hardening — HttpOnly, SameSite=Lax, regeneration on login
- Login **rate limiting** (5 attempts / 10 min), contact & newsletter throttles
- Upload validation — real MIME sniffing, size cap, randomized names, no PHP execution in `uploads/`
- Security headers (nosniff, SAMEORIGIN, referrer policy) + `.htaccess` deny rules for
  `config/`, `includes/`, `models/`, `controllers/`, `database/`, `storage/`
- Admin routes gated by session role; JSON endpoints never leak stack traces

---

## 🛠 Tech Stack

| Layer | Technology |
|---|---|
| Frontend | HTML5 (semantic), CSS3 design system, JavaScript (ES6), **React18** (live search), **Tailwind CSS** (compiled utilities), **Bootstrap Icons** |
| Backend | **PHP8.2+** (runs on8.5), Core **MVC** architecture, REST API, AJAX/JSON |
| Database | **MySQL8 / MariaDB** (InnoDB, utf8mb4) via **PDO** |
| Server | Apache with mod_rewrite (**XAMPP**) — PHP built-in server also supported for dev |
| SEO | Semantic HTML5, dynamic metadata, JSON-LD, XML sitemap, robots.txt, canonical, OG/Twitter |
| Integrations | Google Search Console verification, Google Analytics 4 (admin-configurable) |

---

## 📁 Project Structure

```
/gamezone
├── index.php               # Front controller (all public routes)
├── router.php              # PHP built-in server router (dev)
├── games.php  game-details.php  categories.php  search.php
├── blog.php  contact.php  login.php  register.php  profile.php
├── logout.php  sitemap.php
├── robots.php  .htaccess
├── config/
│   ├── config.php          # Site + DB constants, settings cache
│   └── database.php        # PDO singleton + query helpers (db/q/qRow/qAll)
├── includes/
│   ├── bootstrap.php       # Loads everything, render()/json_out() helpers
│   ├── functions.php       # url(), e(), flash, rate-limit, uploads...
│   ├── auth.php            # User + admin session guards
│   ├── csrf.php            # Token generation / verification
│   └── seo.php             # meta/OG/Twitter/breadcrumbs/JSON-LD builders
├── controllers/            # Home, Game, Category, Blog, Auth, Profile,
│                           # Contact(+Newsletter), Sitemap, Admin*, AdminGame...
├── models/                 # Game, Category, User, Review, Blog,
│                           # Newsletter(+Contact), Setting(+Ads), Admin
├── views/
│   ├── layouts/            # header, footer, admin_header, admin_footer
│   ├── partials/           # game-card, pagination, stars, ad
│   ├── home/ games/ blog/ auth/ profile/ contact/ giveaways/ errors/
│   └── admin/              # login, dashboard, games/, blog/, categories,
│                           # users, reviews, messages, newsletter,
│                           # giveaways/, alerts/, ads, settings
├── admin/index.php         # Admin panel front controller
├── api/index.php           # REST API entry
├── assets/
│   ├── css/                # main.css, admin.css, tailwind.css, bootstrap-icons, fonts.css
│   ├── js/                 # main.js (UI + React search), vendor/react*.js
│   ├── fonts/              # Chakra Petch + Inter (woff2, self-hosted)
│   └── images/             # games/, blog/, ads/, favicon, og-default
├── uploads/                # Admin-uploaded media (avatars, banners...)
├── database/gamezone.sql   # Complete schema + sample data
├── storage/logs/           # PHP error log (not web-accessible)
├── tools/generate_placeholders.php  # GD art generator for demo media
└── tailwind.config.js      # Tailwind build configuration
```

---

## 🚀 Installation (XAMPP)

###1. Requirements
- [XAMPP](https://www.apachefriends.org/) with **PHP 8.2+** and MySQL/MariaDB
- (Optional) Node.js — only if you want to rebuild Tailwind CSS

###2. Copy the project
```
C:\xampp\htdocs\gamezone\     ← copy the whole project folder here
```
macOS/Linux: `/opt/lampp/htdocs/gamezone/`

###3. Create the database
1. Start **Apache** and **MySQL** from the XAMPP Control Panel.
2. Open <http://localhost/phpmyadmin> → **Import** → choose `database/gamezone.sql` → **Go**.
   (Or terminal: `mysql -u root -p < database/gamezone.sql`)

###4. Configure the connection
Edit `config/config.php` if needed (XAMPP defaults already work out of the box):
```php
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'gamezone');
define('DB_USER', 'root');
define('DB_PASS', '');          // XAMPP default = empty
define('BASE_URL', '');         // auto-detect; or 'http://localhost/gamezone'
```

###5. Open the site
- Website: <http://localhost/gamezone/>
- Admin:   <http://localhost/gamezone/admin/>
- API:     <http://localhost/gamezone/api/>

###6. Make `uploads/` writable (macOS/Linux)
```bash
chmod -R 775 uploads storage
```

### Demo accounts (local demo seed only)

| Role | Username |
|---|---|
| **Admin** | `admin` |
| Editor | `editor` |

> **Local/demo only.** The seed dump `database/gamezone.sql` creates these two
> accounts with a demo credential — see the SQL header for the one-time demo
> password. Change them immediately in any real deployment (Admin → My
> Account) or delete them. Never reuse or share the demo credential.
> The credential is shown on both login pages only when `GZ_DEBUG=1` is set
> (local dev) — it is never printed in production.
> A starter catalog ships with the dump: **40 free games imported from the
> free-to-game API** (all `published`, local banners/logos, free-to-play
> links via FreeToGame — an authorized platform, not the developer's own
> site).
> *Admin → Games → Import from TheGamesDB* (with your key in Admin → Settings)
> adds new titles by name.

### Production environment

Set these environment variables on the server (they override the local-dev
fallbacks — nothing is baked into the repo):

| Variable | Purpose | Example |
|---|---|---|
| `GZ_DB_HOST` / `GZ_DB_PORT` | MySQL host / port | `127.0.0.1` / `3306` |
| `GZ_DB_NAME` | Database name | `gamezone` |
| `GZ_DB_USER` / `GZ_DB_PASS` | Database credentials | `gz_app` / `<strong-secret>` |
| `GZ_BASE_URL` | Absolute base URL (beats auto-detect) | `https://games.example.com` |
| `GZ_SECURE_COOKIES` | Set `1` when serving over HTTPS | `1` |
| `GZ_DEBUG` | Set `1` for dev error display — **never** in prod | `0` |

See `.env.example` for the full list. Never commit real credentials.

---

## 🌐 Development without XAMPP

```bash
cd gamezone
php -S 0.0.0.0:8080 router.php     # router.php gives pretty URLs + blocks .sql
```

Rebuild Tailwind CSS after changing templates:
```bash
npm install
npx tailwindcss -i assets/css/tw-input.css -o assets/css/tailwind.css --minify
```

Regenerate demo artwork (banners/logos/screenshots/covers):
```bash
php tools/generate_placeholders.php
```

---

## 🚀 Deploy to Production (cPanel / shared hosting)

1. **Upload** the `gamezone/` folder to `public_html/` (FTP/File Manager or Git).
2. **Create a database** in cPanel → MySQL Databases (note name/user/password).
3. **Import** `database/gamezone.sql` via phpMyAdmin → *Import*.
4. **Point the DB config** — `config/database.php` reads environment variables
   (`GAMEZONE_DB_*`). On shared hosting either set them in cPanel → *Set Environment
   Variables*, or replace the fallbacks with your credentials (host is usually `localhost`).
5. **Permissions** — `storage/` must be writable (`chmod 775 storage` recursively);
   `assets/images/import/` too (API downloads land here).
6. **PHP version** — select **PHP 8.1+** in cPanel → *Select PHP Version* (8.2/8.3 ideal).
7. **SSL** — cPanel → *SSL/TLS Status* → Run AutoSSL (free), then uncomment the
   HTTPS + HSTS block at the top of `.htaccess`.
8. **Done** — `https://yourdomain.com/` should load; admin at `/admin`.

> **Upgrading an existing install** — if old code (pre-monetization) is already
> deployed, run the migration in `database/migrations/2026-12-12_monetization.sql`
> before loading the new code. It adds `games.affiliate_url` and
> `blog_posts.is_sponsored`/`sponsor_url` (idempotent — safe to re-run). Without
> it the pages that read those columns return **500** (the app logs the exact
> failing query + trace to `storage/logs/php-error.log` and visitors see a
> friendly "Something went wrong" page instead of a white screen).
   `BASE_URL` auto-detects the domain (works with or without `www`, HTTP or HTTPS),
   so canonical/OG/sitemap URLs are correct with zero config.

---

## 🔍 SEO & Google setup

1. **Search Console**
   - Admin → *Settings & SEO* → paste the verification code into
     `Google Search Console verification code`, or verify via DNS/HTML file.
   - Submit `https://yourdomain.com/sitemap.xml` (generated dynamically —
     all games, categories and posts are included automatically).
2. **Google Analytics 4**
   - Admin → *Settings & SEO* → `GA4 measurement ID` (`G-XXXXXXXXXX`).
     The gtag snippet is injected into every page once saved.
3. **Structured data** — validate with the [Rich Results Test](https://search.google.com/test/rich-results):
   `VideoGame` + `AggregateRating` on game pages, `BlogPosting` on articles,
   `BreadcrumbList` everywhere, `WebSite` + `SearchAction` on the homepage.
4. **On-page** — every game/page has unique title, meta description, canonical URL,
   semantic HTML5 headings, image `alt` text and internal links (related games).
5. **Launch checklist (day1):** fetch sitemap in GSC → *Request Indexing* for the
   homepage → inspect a few game URLs → fix any coverage errors GSC reports.
6. **What actually moves rankings (weeks1–12):** publish genuinely useful content
   (guides, top-10 lists, per-game pages with real info), earn backlinks from
   communities/forums/discord, keep pages fast (gzip + cache already on), and
   post consistently to the blog. Technical SEO (this project) removes the
   ceiling — content and links decide the ranking.
7. ⚠️ **Rank #1 is never guaranteed** — Google's ranking depends on competition,
   authority and content quality. This project ships the full technical
   foundation (crawlability, metadata, structured data, speed, security);
   the checklist above is what turns that foundation into rankings.

---

## 🗄 Database (18 tables)

`users` · `admins` · `categories` · `games` · `game_categories` · `game_screenshots`
· `download_links` · `reviews` · `wishlist` · `download_history` · `blog_posts`
· `contact_messages` · `newsletter_subscribers` · `settings` · `advertisements`
· `giveaways` · `giveaway_claims` · `price_alerts`

All foreign keys use `ON DELETE CASCADE` / `SET NULL` with proper indexes
(`slug` UNIQUE, `status+created` composites, `game_id+user_id` unique review,
`user_id+giveaway_id` unique claim, …).

**Sample data:**77 games across12 categories (89 verified download links,
92 screenshots — hand-picked seeds + TheGamesDB API imports),19 reviews,
4 users,2 admins,5 articles, **live giveaways**, settings & ads.

### Email delivery (verification, reset, contact)
Admin → *Settings & SEO* → **Email delivery**: `mail()` works out of the box on
most shared hosting; for reliable delivery fill the **SMTP** fields (Brevo /
Gmail app-password / Mailgun / Postmark — port587 + STARTTLS is typical).
Wired flows: **registration verification link**, **password-reset link**
(1-hour single-use token), **contact-form admin notification**. Failures are
logged to `storage/logs/php-error.log` and never break the user flow.

### Social login (Google + GitHub OAuth)
Admin → *Settings & SEO* → **Social login (OAuth)** — paste a **Google** and/or
**GitHub** Client ID/Secret. When set, the login & registration pages show
"Continue with Google" / "Continue with GitHub" buttons; when empty they are
hidden (email+password stays the default, and OAuth is simply not offered).

**Setup**
1. **Google** — Google Cloud Console → *APIs & Services → Credentials* →
   "Create Credentials" → **OAuth 2.0 Client ID** (Web application). Authorize
   JavaScript origins = your site's origin (e.g. `https://yoursite.com`).
   Authorized redirect URI = the exact URL shown under the section, e.g.
   `https://yoursite.com/auth/google/callback`.
2. **GitHub** — GitHub → *Settings → Developer settings → OAuth Apps* →
   **New OAuth App**. The Settings page shows the exact callback URL for
   copy-paste (e.g. `https://yoursite.com/auth/github/callback`).
3. Paste **Client ID** + **Client Secret** into the settings form and save.

**What happens under the hood**
- Standard OAuth2 authorization-code flow. Callback URL registered with the
  provider must match exactly.
- **CSRF-safe `state`**: a 32-byte single-use token (10-minute expiry) is
  stored in the session and verified on the callback — replayed/forged state
  is rejected.
- **Account linking**: if the provider email matches an existing account,
  the account is *linked* (never duplicated). If it's new, the user is created
  with `email_verified=1`, no password and `active` status. The provider
  proves identity — an OAuth user's password-login is always invalid and the
  account is reachable via the provider button.
- **Email-verified is enforced**: Google users must have `email_verified=true`;
  GitHub users must supply a primary *verified* email (via the public
  `email` or `/user/emails` fallback).
- **Suspended accounts are blocked** (same 1-status check as password login).
- Tokens are exchanged **over TLS only**; loopback HTTP is allowed solely for
  local integration tests. The client secret is never shown in browsers or
  logs.
- Rate-limited (10 start attempts / 10 min, per IP) — provider calls are
  made server-side only.

**Security notes**
- Enable `SECURE_COOKIES=true` and serve over **HTTPS** on production —
  OAuth requires it for outbound redirects.
- The callback URLs depend on the request host, so registering the exact
  public `https://…` URLs (shown in the settings form) avoids "redirect_uri
  mismatch" errors when you have more than one host.
- Local testing: the project includes `tools/stub-oauth-server.py` (loopback
  stub provider) and `tools/e2e-oauth.py` (full flow driver) for end-to-end
  verification without real credentials. These files are denied by the web
  server (`.htaccess` + `router.php`) and are never deployed.

### Cookie consent (GDPR)
A consent banner appears on every public page until the visitor chooses.
**GA4 and all Adsterra units stay unloaded until "Accept"** (server-side gate —
the scripts are simply not emitted, so nothing runs pre-consent). "Reject" stores
a `denied` cookie and the site runs essential-cookies-only.

### PWA (installable)
`manifest.json` (served dynamically) + generated app icons + `sw.js`
(cache-first static assets, network-only for HTML/API, never touches
third-party domains). Android/Chrome shows the "Install app" prompt;
iOS gets the apple-touch-icon home-screen tile.

### Adsterra monetization (7 slots)
Admin → *Settings & SEO* → **Adsterra monetization** — paste the embed code for
each placement (left empty = hidden): **header banner**, **sidebar banner**
(game pages), **in-content banner** (game + article body), **footer banner**,
plus three site-wide units: **Social Bar**, **push notifications**,
**interstitial/vignette**. Codes render on public pages only (never in the
admin panel), are stored raw (super-admin-only field), and self-track on
Adsterra's side — no extra counting needed. House ads (Admin → Ads, image
banners with impression/click tracking) remain separate and can run alongside.

### Affiliate store links (games)
Admin → *Games → Edit game* → **Monetization**: paste your own affiliate URL for
the game (Amazon / Humble Bundle / publisher tracked URL / etc.). When set, the
game page shows a clearly-labelled **"Affiliate link — we may earn a small
commission"** CTA next to the Download button — even on mobile. We never invent
an affiliate URL; the field stays empty (and hidden) until you paste one. The URL
is validated (http/https only, no whitespace) at save time.

### Sponsored posts
Admin → *Blog → Edit post* → **Monetization**: tick **"This is a sponsored
post"** and (optionally) paste a sponsor URL. When set, the article shows:
- an amber **Sponsored** badge (article page, blog list, homepage latest articles,
  admin list),
- a **disclosure box** at the top of the article,
- an optional **Sponsored-by CTA** at the bottom (`rel="sponsored nofollow"`).

Only mark sponsored posts if a brand actually pays you for the placement —
that's the legally-enforceable disclosure rule. A post that isn't sponsored
never carries a sponsor link.

### Ad placement polish
Sidebar and inline ad slots are responsive-sized (728px max, 300px on desktop-
sidebar), the sidebar is sticky with `top` offset, and header/footer ads are
max-width-capped. House ads and Adsterra slots still never render in the admin
panel.

### Giveaways (manual)
Admin → *Giveaways* → **New giveaway** adds a 100%-off / free-game entry
(store, regular price, claim URL, end date). No external sync — the feed
is added manually so the catalog stays under your control.

### Game import (TheGamesDB)
Admin → *Games* → **Import from TheGamesDB**:
- Set the API key first (Admin → Settings → TheGamesDB API key).
- Search by name and import — metadata, boxart/banner/logo, screenshots,
  genres, release date, developer/publisher. Images are downloaded to
  `assets/images/import/` (mime-verified, size-capped) so the site stays
  offline-safe — no hotlinking.
- Duplicates are detected by title & slug. TheGamesDB exposes no official
  store URL — add the download link manually in the game editor after import.

---

## ✅ Quality checklist

- [x] All pages/forms/buttons functional — no dummy links
- [x] Responsive from360px →4K, mobile navigation included
- [x] Pages return200 with zero PHP warnings/notices (debug sweep)
- [x] Fresh-database import verified (`database/gamezone.sql`)
- [x] CSRF, XSS, SQLi, brute-force protections active
- [x] Only official/authorized download sources in the catalog

---

## 📜 License & content note

Code: free to use for your projects. Game titles, trademarks and artwork belong to
their respective owners; this project only **links to official sources** and ships
generated placeholder artwork for demo purposes.
