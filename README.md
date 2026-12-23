# StreamRip

A collectible card catalog for stream viewers — cards drop while you watch a
live broadcast, and viewers build their collection and compete on the leaderboard.

## Table of Contents

- [Features](#features)
- [Tech stack](#tech-stack)
- [Quick start](#quick-start)
  - [Public access via ngrok](#public-access-via-ngrok)
- [Project structure](#project-structure)
- [Localization](#localization)
- [Architecture overview](#architecture-overview)
- [Routing](#routing)
  - [Filtering](#filtering)
  - [Admin logs](#admin-logs)
  - [JSON API](#json-api)
- [Project status](#project-status)
  - [Known limitations](#known-limitations)
- [Authentication and roles](#authentication-and-roles)
  - [Sessions](#sessions)
  - [Passwords](#passwords)
  - [Email verification](#email-verification)
  - [CSRF](#csrf)
  - [Roles](#roles)
  - [Demonstration accounts (seed data)](#demonstration-accounts-seed-data)
  - [How to verify](#how-to-verify)
- [Kick login](#kick-login)
  - [OAuth 2.1 with PKCE](#oauth-21-with-pkce)
  - [Linking rules](#linking-rules)
  - [Database table](#database-table)
  - [What is not shown](#what-is-not-shown)
- [Kick bot and chat points](#kick-bot-and-chat-points)
  - [Configuration](#configuration)
  - [Admin panel and webhook setup](#admin-panel-and-webhook-setup)
  - [Points and commands](#points-and-commands)
  - [Spending Kick and site points](#spending-kick-and-site-points)
  - [Cron container](#cron-container)
  - [Local simulation](#local-simulation)
  - [Bot tables](#bot-tables)
  - [Pack buying and opening](#pack-buying-and-opening)
  - [Tuning packs](#tuning-packs)
  - [Pack opening settings](#pack-opening-settings)
  - [Fetch API and JSON API](#fetch-api-and-json-api)
  - [Entity-relationship diagram](#entity-relationship-diagram)
  - [Foreign keys](#foreign-keys)
  - [`leaderboard_view`](#leaderboard_view)
  - [Route → repository method → SQL](#route--repository-method--sql)
  - [Configuration](#configuration-1)
  - [Seed data and database reset](#seed-data-and-database-reset)
  - [Avatar storage](#avatar-storage)
  - [Card artwork storage](#card-artwork-storage)
- [Security Bingo](#security-bingo)
  - [Security bingo verification](#security-bingo-verification)
- [Tests](#tests)
- [Verification](#verification)
- [Development guidelines](#development-guidelines)
- [WCAG report](#wcag-report)
- [Authors](#authors)

## Features

| Area | What it does |
|---|---|
| Home | Stream banner, live stats and a card catalog with rarity filters |
| Card catalog | All cards (`/cards`) and card details (`/cards/{id}`) |
| Profile | Collection stats, owned cards and pack wallet (requires login); the promo code form has no POST route yet |
| Public profile | Player card and, when visible, the collection at `/users/{id}` |
| Account settings | Change password, upload or remove an avatar and manage the Kick connection from `/settings/account` (login, JSON envelope, CSRF on POST) |
| Packs | Buy packs and open them from stock (`/packs`, requires login). Buying and opening are separate transactions; results are stored per user |
| Pack opening result | Read-only opening view (`/packs/{id}`, owner only) with revealed cards, NEW markers, rarity glow and the opening date |
| Card tiles and preview | Shared card tiles show artwork or a rarity-aware placeholder, code, quantity and acquired date; clicking a card opens an accessible preview with rarity glow, shine, drag/keyboard tilt, and a static fallback in lite mode or reduced motion |
| JSON API | `/api/packs/buy`, `/api/packs/open`, `/api/settings/packs`, `/api/settings/privacy`, `/api/settings/performance`, `/api/settings/password`, `/api/settings/avatar`, `/api/settings/avatar/delete`, `/api/settings/kick/disconnect`, `/api/packs/history`, `/api/collection` and `/api/users/{id}/collection` (JSON envelope, CSRF on POST; most routes require login, public collections are readable without one) |
| Leaderboard | Podium and the full collector ranking with avatars, including packs opened per user |
| Admin panel | Overview with live statistics and log cleanup status, card list with add/edit/delete and artwork upload, users and roles, filterable system logs with collapsible day groups and entry details, and Kick bot management (requires `admin` role) |
| Login / register | Login and registration with backend (POST `/login`, POST `/register`), CSRF-protected |
| Email verification | Registration sends a confirmation link (PHPMailer over SMTP); login is blocked until the address is verified, with a rate-limited resend form |
| Kick login | Log in with Kick (OAuth 2.1 + PKCE) and connect or disconnect Kick from account settings |
| About | Project information and how it works (`/about`) |
| 404 | Consistent error screen for unknown routes and missing cards |

## Tech stack

| Layer | Technology |
|---|---|
| Backend | PHP 8.3 (no framework, custom router and controllers) |
| HTTP server | Nginx + php-fpm |
| Autoload | Composer (PSR-4) |
| Containerization | Docker Compose |
| Database | PostgreSQL (PDO, pdo_pgsql) |
| Mail | PHPMailer over SMTP (Mailpit locally, any SMTP server in production) |
| Public tunnel | ngrok (optional, exposes the app on a static domain) |

## Quick start

Docker with Docker Compose is required. Create a `.env` file in the project root
(kept out of the repository) and fill in the variables:

```dotenv
APP_PORT=8080
APP_HTTP_PORT=8081
APP_ENV=production
APP_DEBUG=false
POSTGRES_PORT=5433
POSTGRES_DB=streamrip
POSTGRES_USER=streamrip
POSTGRES_PASSWORD=change-me
MAILPIT_PORT=8025
PGADMIN_PORT=5050
PGADMIN_CONTAINER_NAME=pg-admin
PGADMIN_DEFAULT_EMAIL=admin@example.com
PGADMIN_DEFAULT_PASSWORD=change-me
KICK_CLIENT_ID=your-kick-client-id
KICK_CLIENT_SECRET=your-kick-client-secret
KICK_REDIRECT_URI=https://localhost:8080/auth/kick/callback
BOT_KICK_CLIENT_ID=your-bot-client-id
BOT_KICK_CLIENT_SECRET=your-bot-client-secret
BOT_KICK_REDIRECT_URI=https://localhost:8080/admin/bot/callback
BOT_KICK_BROADCASTER_ID=
BOT_TOKEN_ENCRYPTION_KEY=generate-a-long-random-string
BOT_PUBLIC_URL=https://localhost:8080
APP_URL=https://localhost:8080
MAIL_HOST=mailpit
MAIL_PORT=1025
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_ENCRYPTION=none
MAIL_FROM_ADDRESS=no-reply@streamrip.local
MAIL_FROM_NAME=StreamRip
NGROK_AUTHTOKEN=your-ngrok-authtoken
NGROK_DOMAIN=your-static-domain.ngrok-free.dev
```

Those mail values target the bundled Mailpit service. To use a real SMTP server in
production, change only the `MAIL_*` variables (and `APP_URL` to the public site
URL), for example Gmail with an app password:

```dotenv
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=your-address@gmail.com
MAIL_PASSWORD=your-app-password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=your-address@gmail.com
MAIL_FROM_NAME=StreamRip
```

`MAIL_ENCRYPTION` accepts `none`, `tls` (STARTTLS, usually port 587) or `ssl`
(SMTPS, usually port 465). Leave `MAIL_USERNAME` and `MAIL_PASSWORD` empty to
disable SMTP authentication (as with Mailpit).

Nginx needs a certificate before the first build. Generate a self-signed pair for
local development (the private key is ignored by git and never committed):

```bash
sh docker/nginx/certs/generate.sh
```

If `openssl` is not installed on the host, run the same script through a container:

```bash
docker run --rm -v "$PWD/docker/nginx/certs:/certs" alpine:3.20 sh -c "apk add --no-cache openssl >/dev/null && sh /certs/generate.sh"
```

Then:

```bash
docker compose up --build -d
```

Application: https://localhost:8080 (port follows `APP_PORT`). Plain HTTP on
http://localhost:8081 (`APP_HTTP_PORT`) redirects to HTTPS. The browser warns about
the self-signed certificate until you accept it; production deployments terminate
TLS with a trusted certificate on the same ports.

The one-shot `composer` service installs dependencies into `vendor/` before
`php` and `cron` start, so a fresh clone does not need a local `composer` or a
committed `vendor/` directory. The service receives no application secrets.

Locally, Mailpit captures every outgoing message. Open http://localhost:8025 to read
the registration e-mail and click the verification link (the link uses `APP_URL`).

The default `docker compose up --build -d` starts every service, including the
`cron` worker. To run only the worker, use `docker compose up -d --build cron`.
When the tunnel runs, the ngrok web inspector is available at http://localhost:4040.

### Public access via ngrok

The `ngrok` service in `docker-compose.yaml` tunnels `server:443` (HTTPS) to a static
ngrok domain, so the app can be reached from the internet. Set `NGROK_AUTHTOKEN`
and `NGROK_DOMAIN` in `.env`, then start it with:

```bash
docker compose up -d ngrok
```

Setup notes:

- Copy the authtoken from https://dashboard.ngrok.com/get-started/your-authtoken; a
  truncated or invalid token makes the container restart in a loop (`ERR_NGROK_105`).
- Reserve the static domain under **Domains** in the ngrok dashboard (the free plan
  includes one). A domain not claimed by your account will not start.
- The agent uses `--url=${NGROK_DOMAIN}` (`--domain` is deprecated). Free-plan browser
  traffic shows ngrok's "You are about to visit…" interstitial; removing it requires a
  paid plan.
- `NGROK_AUTHTOKEN` and `NGROK_DOMAIN` are not passed to the PHP container; only the
  `ngrok` service reads them.

Exposing the app publicly is paired with these safeguards:

- `APP_ENV=production` and `APP_DEBUG=false` keep debug output off.
- PostgreSQL (`5432`) and Mailpit (`8025`, `1025`) are bound to `127.0.0.1` only, so
  they are not reachable from the local/academic network or the tunnel.
- Nginx denies hidden files (`location ~ /\.(?!well-known).* { deny all; }`), so `.env`
  and `.git` cannot be downloaded.
- Authorization to `/admin` is handled by application sessions and roles; no Basic Auth
  is added at the tunnel level.

Before using Kick login, register a Kick app at https://kick.com/settings/developer. Set its redirect URI to the exact callback used by the deployment: `https://localhost:8080/auth/kick/callback` locally or `https://<public-domain>/auth/kick/callback` when the app is exposed through ngrok; the value must match `KICK_REDIRECT_URI` in `.env` character for character. Copy the app's client ID and client secret into `.env` as `KICK_CLIENT_ID` and `KICK_CLIENT_SECRET`.

For a public deployment, `BOT_KICK_REDIRECT_URI` must use the same public domain with `/admin/bot/callback`, and `BOT_PUBLIC_URL` must be the public HTTPS base URL. Register that bot callback in the bot's Kick app as well. A `localhost` callback only works in the browser running on the Docker host; it cannot complete the flow from another device.

After changing any `*_REDIRECT_URI` or `*_PUBLIC_URL` value, recreate the affected containers with `docker compose up -d php cron`. `docker compose restart` does not reload environment variables from `.env`.

After changing `composer.json` or the namespace structure:

```bash
docker compose run --rm composer
docker compose exec php composer dump-autoload
```

The first command reinstalls dependencies (and regenerates the autoloader); the
second is only needed after autoload/namespace changes.

Stop the stack: `docker compose down` (including volume data: `docker compose down -v`).

## Project structure

```
public/index.php              # front controller — the only HTTP entry point
public/css/style.css          # styles (tokens + components)
public/js/                    # ES modules (no build step)
public/js/api.js              # Fetch API client: CSRF header, timeout, JSON envelope mapping
public/js/i18n.js             # JS translation helper: t()/tn(), Intl.PluralRules, current language
public/js/theme.js            # light/dark theme toggle and password visibility helper
public/js/sound.js            # Web Audio hook (currently a placeholder: configure/play are no-ops)
public/js/packs/              # packs page modules: index, state, buy, open, settings, history, stage, ui, messages
public/js/settings/           # settings page modules: account, packs, privacy, performance, password, avatar, kick
public/js/ui/                 # shared UI helpers: index, dropdown, nav-toggle, responsive-details, live search, lite mode detection
public/js/users/              # public user profile modules: collection
public/js/shared/             # shared card art and card tile DOM components
public/js/cards/              # card preview dialog and rarity/drag interactions
public/js/admin/              # admin panel modules: card icon preview and delete confirmation
public/views/*.html.php       # views (content fragments inserted into the layout)
public/views/layout.html.php  # shared layout (header, content, footer, card preview dialog)
public/views/partials/*.php   # partials: header, footer, card-list, card-art, card-tile, card-preview-dialog
public/uploads/avatars/       # avatar files (ignored by git except .gitkeep)
public/uploads/cards/         # uploaded card artwork files (ignored by git except .gitkeep)
public/img/cards/             # full-card artwork by code: {code}.webp (ignored by git except .gitkeep)
public/img/flags/             # language flag SVGs (GB, PL)
src/Routing.php               # route registration and dispatch
src/controllers/              # controllers (App\Controller namespace)
src/Model/                    # data models (App\Model namespace)
src/Database.php              # PDO connection factory with a static cache
src/Container.php             # shared PDO and UserRepository accessors
src/Session.php               # native PHP session management (start, login, logout, CSRF, Kick OAuth state)
src/Translator.php            # translation lookup, plural rules and JS catalog
src/Formatter.php             # localized date, datetime, number and percent formatting
src/i18n.php                  # global t(), tn(), format_* and current_lang() helpers
src/lang/                     # language catalogs (en, pl)
src/Service/                  # external service clients
src/Service/KickClient.php    # Kick OAuth 2.1 client (authorize URL, token exchange, current user)
src/Service/AuthValidationService.php # shared login/registration validation and input limits
src/Service/LoginThrottleService.php  # failed-login thresholds and block duration
src/Service/MailService.php   # PHPMailer SMTP transport configured from MAIL_* environment variables
src/Service/EmailVerificationService.php # verification token issuing, localized e-mail composition and sending
src/Service/CardImageProcessor.php # card artwork validation, 600x840 crop, WebP encoding, storage and deletion
src/Service/CardArtwork.php   # card artwork URL resolution by code with legacy upload fallback and cache busting
src/Repository/               # data sources (App\Repository namespace)
src/Repository/PackRepository.php           # pack buying/opening transactions, openings and history
src/Repository/UserSettingsRepository.php   # per-user pack opening settings
src/Repository/RarityRepository.php         # rarities and drop odds (LEFT JOIN cards)
src/Repository/KickAccountRepository.php    # kick_accounts table access
src/Repository/EmailVerificationRepository.php # verification tokens (SHA-256 hash, TTL, single use, resend cooldown)
src/Repository/LoginAttemptRepository.php # failed login attempts for throttling
src/controllers/EmailVerificationController.php # verify link and rate-limited resend pages
bin/check-lang.php            # language catalog checks (keys, placeholders, plurals, unused keys)
bin/check-format.php          # localized date/number/percent formatter checks
bin/cron.php                  # cron entry point (purge-events, refresh-token, check-subscriptions, purge-logs, purge-email-tokens, purge-login-attempts)
bin/simulate-kick-event.php   # local Kick event simulation (chat, live, link, unlink)
src/Service/KickBotClient.php # Kick bot OAuth, chat sending and event subscriptions
src/Service/BotEventProcessor.php # chat points, commands and live status from webhook payloads
src/Service/BotCommandHandler.php # command parsing, cooldowns and chat replies
src/Service/BotTokenService.php   # encrypted bot token storage and refresh
src/Service/BotMessageRenderer.php # localized bot chat responses
src/Service/BotPointsService.php   # chat point awards, cooldowns and live-only checks
src/Service/BotTokenCipher.php     # AES-256-GCM encryption for bot tokens
src/Service/KickWebhookVerifier.php # Kick webhook signature verification
src/controllers/KickWebhookController.php # signed Kick webhook endpoint
src/Repository/PointTransactionRepository.php # points ledger and idempotent awards
src/Repository/BotSettingsStore.php # interface for bot settings access and public key cache
src/Service/KickPublicKeyFetcher.php # interface for fetching Kick's public key
src/Service/Cron/             # scheduled maintenance tasks
tests/                        # PHPUnit unit tests (App\Tests namespace)
tests/Support/                # test helpers (e.g. controller fixture for router tests)
tests/Service/                # service tests (token cipher, webhook verifier, validation, bot renderer)
phpunit.xml.dist              # PHPUnit configuration (bootstrap, cache, strict warnings/risky)
database/                     # numbered SQL scripts (schema, views, seed data)
database/04-kick-accounts.sql # kick_accounts table
database/05-packs.sql         # pack_settings, pack_openings, pack_opening_cards and rarity drop weights
database/06-leaderboard-packs.sql # leaderboard_view with packs_opened column
database/07-pack-stock-and-settings.sql # users.unopened_packs, pack_purchases, user_settings, is_new
database/08-pack-purchase-limit.sql    # pack_settings.max_purchase_packs
database/09-avatar.sql                 # users.avatar_path
database/10-privacy.sql                # user_settings.collection_visibility
database/11-lite-mode.sql             # user_settings.lite_mode
database/12-kick-points.sql           # users.kick_points
database/13-pack-purchase-points-split.sql # split spending and point_transactions ledger
database/14-bot-schema.sql            # bot settings, credentials, commands, events and logs
database/15-cron.sql                  # cron_runs
database/16-point-transaction-reference-text.sql # point transaction reference ids as text
database/17-bot-public-url-and-notices.sql # public_url and unlinked notices
database/18-bot-command-log-reason.sql # command log reason, delivery type and HTTP status
database/19-email-verification.sql # users.email_verified_at and email_verification_tokens
database/20-card-image.sql          # cards.image_path
database/22-login-attempts.sql      # login_attempts for login throttling
docker/cron/root              # crontab for the cron service
docker/nginx/certs/           # certificate generation script; generated cert and key stay outside git
docker/ngrok/ngrok.yml        # ngrok agent configuration
docker/                       # nginx, php, db, cron and ngrok configuration
```

## Localization

- Supported languages: `en` (default and fallback) and `pl`.
- Catalogs live in `src/lang/en.php` and `src/lang/pl.php`. They are flat arrays with dotted English keys (`nav.about`, `auth.login.invalid_credentials`, `api.error.csrf_failed`, `js.packs.saving`).
- PHP helpers in `src/i18n.php`: `t()`, `tn()`, `flash_message()`, `current_lang()`, `format_date()`, `format_datetime()`, `format_number()` and `format_percent()`. `App\Translator` loads catalogs, resolves keys and handles plurals and the JS catalog; `App\Formatter` formats dates, numbers and percentages with catalog tokens (no `intl` PHP extension).
- Use `htmlspecialchars(t(...), ENT_QUOTES, 'UTF-8')` for view output and `tn()` for counts. Plural entries are arrays with CLDR categories: `en` uses `one` and `other`; `pl` uses `one`, `few`, `many` and `other`. `{count}` is added automatically. Dates and numbers use `Formatter` in PHP and `Intl` with the current language in JS.
- A missing key falls back to the English catalog, then to the key itself.
- Language selection uses the `lang` cookie (`en` or `pl`), default `en`, without `Accept-Language` detection. It is changed through `POST /language` with a CSRF token and a local-only redirect. `<html lang>` always reflects the current language, including `/overlay`.
- API errors keep `error.code` stable and untranslated (`snake_case`). `error.message` and `fields` messages are translated by key (`api.error.<code>`, `api.validation.<field>.<rule>`), and every API response sends `Content-Language` with the active language.
- JS texts come from the `js.*` keys. The layout injects them as `<script type="application/json" id="i18n-data">`; `public/js/i18n.js` exposes `t()`/`tn()` using `Intl.PluralRules` and reads the current language from `<html lang>`.
- To add a text, add the same key to both catalogs, use `t()`/`tn()` with `{name}` placeholders, escape the output and run `docker compose exec -T php php bin/check-lang.php`.
- To add a language, add its code to `Translator::SUPPORTED`, copy an existing catalog, add its plural rules in `Translator::pluralCategory`, add a flag in `public/img/flags/<code>.svg`, add `lang.name.<code>` entries and extend `public/views/partials/lang-menu.html.php` (language list and flag fallback).
- Not translated: card names, descriptions and rarities from the database, `system_logs` entries, error codes and CSS classes.
- Native HTML5 validation messages (`required`, `type=email`, `min`/`max`) are rendered by the browser in the browser UI language. Server-side validation and application messages follow the page language.

## Architecture overview

Flow: **nginx → `public/index.php` → `Routing::dispatch()` → controller → view**.

- Routes are registered only in `public/index.php`:

  ```php
  $routing->get('/about', AboutController::class, 'index');
  ```

- A controller extends `App\Controller\AppController`, is `final`, and its action
  returns `void` and passes data through `render()`:

  ```php
  $this->render('about', ['pageTitle' => t('page.about.title')]);
  ```

- Array keys become variables inside the view. Partials are rendered with
  `$this->partial('header', ['pageTitle' => $pageTitle])`.
- Every value coming from data is escaped with `htmlspecialchars(...)`.
- Route parameters use the `{id}` syntax (only numeric values are supported).
- Unknown route → `404` and `DefaultController::notFound()`.

## Routing

| Method | Path | Access | Action |
|---|---|---|---|
| GET | `/` | public | `DefaultController::index` |
| GET | `/about` | public | `AboutController::index` |
| GET | `/cards` | public | `CardController::index` |
| GET | `/cards/{id}` | public | `CardController::show` |
| GET | `/profile` | logged in | `ProfileController::index` |
| GET | `/leaderboard` | public | `LeaderboardController::index` |
| GET | `/users/{id}` | public | `UserProfileController::show` |
| GET | `/login` | public | `SecurityController::login` |
| POST | `/login` | public | `SecurityController::loginSubmit` |
| GET | `/register` | public | `SecurityController::register` |
| POST | `/register` | public | `SecurityController::registerSubmit` |
| GET | `/verify-email?token=` | public | `EmailVerificationController::verify` |
| GET | `/verify-email/resend` | public | `EmailVerificationController::resendForm` |
| POST | `/verify-email/resend` | public + CSRF | `EmailVerificationController::resend` |
| GET | `/admin` | admin | `AdminController::index` |
| GET | `/admin/cards` | admin | `AdminController::cards` |
| POST | `/admin/cards` | admin + CSRF | `AdminController::createCard` |
| GET | `/admin/cards/{id}/edit` | admin | `AdminController::editCard` |
| POST | `/admin/cards/{id}` | admin + CSRF | `AdminController::updateCard` |
| POST | `/admin/cards/{id}/delete` | admin + CSRF | `AdminController::deleteCard` |
| GET | `/admin/users` | admin | `AdminController::users` |
| GET | `/admin/logs` | admin | `AdminController::logs` |
| POST | `/admin/users/{id}/points` | admin | `AdminController::grantPoints` |
| POST | `/admin/users/{id}/role` | admin + CSRF | `AdminController::changeRole` |
| GET | `/admin/bot` | admin | `AdminBotController::index` |
| GET | `/admin/bot/connect` | admin | `AdminBotController::connect` |
| GET | `/admin/bot/callback` | admin | `AdminBotController::callback` |
| POST | `/admin/bot/settings` | admin + CSRF | `AdminBotController::saveSettings` |
| POST | `/admin/bot/commands` | admin + CSRF | `AdminBotController::createCommand` |
| POST | `/admin/bot/commands/{id}` | admin + CSRF | `AdminBotController::updateCommand` |
| POST | `/admin/bot/commands/{id}/delete` | admin + CSRF | `AdminBotController::deleteCommand` |
| POST | `/admin/bot/disconnect` | admin + CSRF | `AdminBotController::disconnect` |
| POST | `/admin/bot/cron` | admin + CSRF | `AdminBotController::runCron` |
| POST | `/webhooks/kick` | public (signed) | `KickWebhookController::handle` |
| GET | `/overlay` | public | `OverlayController::index` |
| POST | `/logout` | logged in | `SecurityController::logout` |
| POST | `/language` | public + CSRF | `LanguageController::switch` |
| GET | `/packs` | logged in | `PackController::index` |
| GET | `/packs/{id}` | logged in (owner only) | `PackController::show` |
| GET | `/settings` | logged in | `SettingsController::index` (redirects to `/settings/account`) |
| GET | `/settings/account` | logged in | `SettingsController::account` |
| GET | `/settings/packs` | logged in | `SettingsController::packs` |
| GET | `/settings/privacy` | logged in | `SettingsController::privacy` |
| GET | `/settings/performance` | logged in | `SettingsController::performance` |
| GET | `/auth/kick/login` | public | `KickController::login` |
| GET | `/auth/kick/callback` | public | `KickController::callback` |
| GET | `/profile/kick/connect` | logged in | `KickController::connect` |

### Filtering

Catalog, profile and leaderboard filters are GET query parameters rendered on the server:

- `/` and `/cards` accept `q` (card name, up to 100 characters) and `rarity` (`common`, `rare`, `epic`, `legendary`). Links and the search form preserve the other parameter, and the filtering happens in `CardRepository::filter()`.
- `/profile` accepts `sort` (`rarity`, `name`, `newest`) and `filter` (`all`, `owned`). `all` lists the whole catalog with locked cards for missing entries; `owned` lists only cards the user has. The sort select and filter links refresh the collection in place, with a no-JS submit fallback.
- `/leaderboard` accepts `q` (username) and `filter` (`top50`, `legendary`, `partners`). `legendary` requires at least one legendary card; `partners` lists users with a linked Kick account. Filtering happens in `LeaderboardRepository::filtered()`; the podium comes from `LeaderboardRepository::top(3)` and stays independent of search and filters.
- `/packs` and `/users/{id}` already filter their collections through `/api/collection` and `/api/users/{id}/collection` using `rarity`, `q`, `sort` and `offset`.
- Catalog, profile and leaderboard filters refresh their results live through `public/js/ui/live-search.js` (debounced search, in-place replacement of `data-live-search-results` regions, `replaceState` for search and `pushState` for filters, `popstate` for back/forward, focus and `aria-busy` preserved).

### Admin logs

`/admin/logs` accepts `user`, `user_id`, `level` (`info`, `warning`, `error`), `q` (message, up to 100 characters), `from` and `to` (`YYYY-MM-DD`), plus `page` and `log` (entry id to focus). Filtering stays in `LogFilterFactory` and `LogRepository`; invalid values are ignored.

Entries are grouped by day: today's group is open by default, older groups are collapsed, and an active filter opens every group. Each entry expands into the full message, id, full timestamp and pretty-printed context JSON, with copy and focus-link actions. `?log={id}` resolves the page containing the entry on the server and opens it after the page loads. `Expand all` / `Collapse all` are client-side only.

Initial pages render 50 entries (25 in lite mode); `Load more` calls `GET /api/admin/logs` with the same filters and appends the next page without a full reload.

### JSON API

Every `/api/...` route answers JSON only (`Cache-Control: no-store`,
`Content-Language`), never redirects, and the Post/Redirect/Get rule does not
apply. Most routes require login, checked
before the body is read; `GET /api/users/{id}/collection` is public when the target
collection is public. POST routes also require the `X-CSRF-Token` header.

| Method | Path | Access | Action | Status codes |
|---|---|---|---|---|
| `POST` | `/api/packs/buy` | logged in + CSRF | `PackApiController::buy` | 200, 400 `invalid_json`, 401 `unauthenticated`, 403 `csrf_failed`, 409 `insufficient_points`, 422 `validation_failed` / `invalid_quantity`, 500 `internal_error` |
| `POST` | `/api/packs/open` | logged in + CSRF | `PackApiController::open` | 200, 400 `invalid_json`, 401 `unauthenticated`, 403 `csrf_failed`, 409 `no_unopened_packs`, 422 `validation_failed` / `invalid_quantity`, 500 `internal_error` |
| `POST` | `/api/settings/packs` | logged in + CSRF | `PackApiController::saveSettings` | 200, 400 `invalid_json`, 401 `unauthenticated`, 403 `csrf_failed`, 422 `validation_failed`, 500 `internal_error` |
| `GET` | `/api/settings/packs` | logged in | `PackApiController::getSettings` | 200, 401 `unauthenticated`, 500 `internal_error` |
| `GET` | `/api/settings/privacy` | logged in | `AccountApiController::getPrivacy` | 200, 401 `unauthenticated`, 500 `internal_error` |
| `POST` | `/api/settings/privacy` | logged in + CSRF | `AccountApiController::savePrivacy` | 200, 400 `invalid_json`, 401 `unauthenticated`, 403 `csrf_failed`, 422 `validation_failed`, 500 `internal_error` |
| `GET` | `/api/settings/performance` | logged in | `AccountApiController::getPerformance` | 200, 401 `unauthenticated`, 500 `internal_error` |
| `POST` | `/api/settings/performance` | logged in + CSRF | `AccountApiController::savePerformance` | 200, 400 `invalid_json`, 401 `unauthenticated`, 403 `csrf_failed`, 422 `validation_failed`, 500 `internal_error` |
| `POST` | `/api/settings/password` | logged in + CSRF | `AccountApiController::changePassword` | 200, 400 `invalid_json`, 401 `unauthenticated`, 403 `csrf_failed`, 422 `validation_failed`, 500 `internal_error` |
| `POST` | `/api/settings/avatar` | logged in + CSRF | `AccountApiController::uploadAvatar` | 200, 401 `unauthenticated`, 403 `csrf_failed`, 422 `avatar_missing` / `avatar_invalid_type` / `avatar_too_large` / `avatar_invalid_image` / `avatar_dimensions_too_large` / `avatar_upload_failed` / `avatar_processing_failed`, 500 `internal_error` |
| `POST` | `/api/settings/avatar/delete` | logged in + CSRF | `AccountApiController::deleteAvatar` | 200, 401 `unauthenticated`, 403 `csrf_failed`, 409 `avatar_not_found`, 500 `internal_error` |
| `POST` | `/api/settings/kick/disconnect` | logged in + CSRF | `AccountApiController::disconnectKick` | 200, 401 `unauthenticated`, 403 `csrf_failed`, 409 `kick_not_connected` / `password_required`, 500 `internal_error` |
| `GET` | `/api/packs/history?offset=&limit=` | logged in | `PackApiController::history` | 200, 401 `unauthenticated`, 422 `validation_failed`, 500 `internal_error` |
| `GET` | `/api/collection?rarity=&q=&sort=&offset=` | logged in | `CollectionApiController::collection` | 200, 401 `unauthenticated`, 422 `validation_failed`, 500 `internal_error` |
| `GET` | `/api/users/{id}/collection?rarity=&q=&sort=&offset=` | public collection, or owner/admin when private | `CollectionApiController::userCollection` | 200, 403 `forbidden`, 404 `not_found`, 422 `validation_failed`, 500 `internal_error` |
| `GET` | `/api/admin/logs?user=&user_id=&level=&q=&from=&to=&page=` | admin | `AdminLogsApiController::index` | 200, 401 `unauthenticated`, 403 `forbidden_admin`, 500 `internal_error` |

`GET /api/users/{id}/collection` returns the same payload as `/api/collection` plus
`data.owner` (`id`, `username`). Access checks run in order: missing user `404`,
private collection `403`, then filter validation `422`. Private collections are
visible to the owner and admins; public collections need no session.
Collection items and pack-opening cards include `image_url` (`null` when the card has
no artwork). Collection items also include `acquired_at` (ISO 8601 timestamp) and
`acquired_at_label` (localized short date).

`GET /api/admin/logs` returns `data.items` with the entry fields plus `time_label`,
`day`, `day_label` and `context_json` (pretty-printed JSON, `null` when the entry has
no context), together with `total`, `page`, `page_count`, `has_more` and `next_page`.

## Project status

The project is under active development. Known placeholders:

- **Profile form** — the promo code form still renders but has no POST route (`/profile/redeem`). Avatar upload lives in `/settings/account`. Packs are bought and opened on `/packs`.
- **Shared layout** — views are rendered inside `public/views/layout.html.php`, which includes the `header` and `footer` partials. Views do not call them directly.
- **Numeric route parameters only** (`\d+`).
- The `src/controllers` directory deviates from PSR-4 (`src/Controller`); it works through a mapping in `composer.json`, and renaming is planned.

### Known limitations

- Chat points are awarded only from `chat.message.sent` webhooks. The app does not track watch time or backfill messages missed while the bot, webhook endpoint or tunnel was offline.
- The free ngrok plan shows a browser interstitial before the app; removing it requires a paid plan (see [Public access via ngrok](#public-access-via-ngrok)).

## Authentication and roles

### Sessions

- Sessions are native PHP, started exclusively through `App\Session` (`src/Session.php`). `session_start()` is not called anywhere else.
- Session cookie settings: `HttpOnly`, `SameSite=Lax`, `Secure`, `session.use_strict_mode=1`, `session.use_only_cookies=1`. Plain HTTP is redirected to HTTPS by Nginx, and login/registration additionally enforce HTTPS in `SecurityController::requireHttps()`.
- The session stores only `user_id` (int) and the CSRF token. The user's role and other data are read from the database on every request through `App\Repository\UserRepository` obtained from `App\Container`. Role or id coming from POST, GET, cookie, or headers are never trusted.
- After successful login: `session_regenerate_id(true)`. Logout is a POST with CSRF and clears `$_SESSION`, calls `session_destroy()`, and expires the session cookie.
- Protected pages send `Cache-Control: no-store`.
- Login is throttled: five failed attempts within 15 minutes block the IP/e-mail pair for 15 minutes with HTTP 429 and `Retry-After`. Attempts are stored in `login_attempts` and purged after 30 days by the `purge-login-attempts` cron task.
- Failed logins are written to `system_logs` with the e-mail and IP only; the password is never logged, echoed, or passed to a view.
- Input lengths are enforced server-side by `App\Service\AuthValidationService` (e-mail max 255, password 8-72 characters) and mirrored with `maxlength` in the forms.

### Passwords

- Passwords are hashed exclusively with `password_hash(..., PASSWORD_DEFAULT)` and verified with `password_verify()`.
- Failed login returns the same generic message regardless of whether the e-mail exists.
- Changing a password on `/settings/account` requires the current password, a new password of at least 8 characters, and a matching confirmation; on success the session id is regenerated, other devices stay logged in, and an `info` entry is written to `system_logs` without any password or hash.

### Email verification

Registration creates the account but does not log the user in. Instead it creates a
single-use verification token and sends a confirmation e-mail through PHPMailer over
SMTP:

- The raw token comes from `random_bytes(32)` (base64url); only its SHA-256 hash is
  stored in `email_verification_tokens`. Tokens expire after 24 hours and are marked
  used on the first successful click; comparison and lookup always use the hash.
- `GET /verify-email?token=...` shows a generic success or error page. Invalid,
  expired and already-used tokens share the same error message.
- `GET /verify-email/resend` and `POST /verify-email/resend` let the user request a
  new link. The POST requires CSRF and is rate-limited to one send per 60 seconds
  per account. Its flash message is identical whether or not the address exists and
  whether or not a message was actually sent, so accounts cannot be enumerated.
- Unverified accounts cannot log in with a password or Kick; after a correct
  password they see a message with a link to the resend form.
- If SMTP fails during registration, the account stays created, the error is written
  to `system_logs` without passwords or tokens, and the user sees a translated
  message and can resend later. PDO and SMTP exceptions are never rendered.
- The e-mail has HTML and plain-text (`AltBody`) parts in UTF-8. Subject and body
  come from the language catalogs (`mail.verification.*`) using the `lang` cookie.
- The verification link is built from `APP_URL` (falling back to `BOT_PUBLIC_URL`,
  then `http://localhost:8080`), never from the request `Host` header.
- Existing accounts and all seed users are marked verified by
  `database/19-email-verification.sql`.

SMTP settings are read only from environment variables (`MAIL_HOST`, `MAIL_PORT`,
`MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_ENCRYPTION`, `MAIL_FROM_ADDRESS`,
`MAIL_FROM_NAME`). Locally they point at the `mailpit` service and every message is
visible at http://localhost:8025. In production change the same variables to a real
SMTP server; no code changes are needed.

### CSRF

- Every POST route requires a valid CSRF token (hidden field `csrf_token`, compared with `hash_equals`). Logout is a POST route.

### Roles

- Two roles exist: `viewer` and `admin`. They are stored in the `users.role` column (`VARCHAR(20)`) with a `CHECK` constraint allowing only `viewer` or `admin`.
- `viewer` can access `/profile` and public pages. `admin` can additionally access `/admin`.
- Role is read from the database on every request, never from the session or request parameters.

### Demonstration accounts (seed data)

All seed users share the developer-only password `StreamRip123!`. This password is for local development only and must not be used in production. `database/19-email-verification.sql` marks every existing and seed account as e-mail verified, so they can log in without a confirmation step.

| Username | E-mail | Role |
|---|---|---|
| `ClipMaster` | `ClipMaster@example.com` | viewer |
| `HypeConductor` | `HypeConductor@example.com` | viewer |
| `LurkerLarry99` | `LurkerLarry99@example.com` | viewer |
| `EmoteGoblin` | `EmoteGoblin@example.com` | viewer |
| `RageQuitRhino` | `RageQuitRhino@example.com` | viewer |
| `StreamerBoss` | `StreamerBoss@example.com` | admin |
| `ViewerOne` | `ViewerOne@example.com` | viewer |
| `ModMaria` | `ModMaria@example.com` | viewer |

### How to verify

| User | `/profile` | `/admin` |
|---|---|---|
| Not logged in | 302 redirect to `/login` | 302 redirect to `/login` |
| Viewer | 200 | 403 |
| Admin | 200 | 200 |

## Kick login

Kick is used only for logging in and linking to an existing StreamRip account. There is no registration directly through Kick, and a Kick account without a link cannot log in.

### OAuth 2.1 with PKCE

- `GET /auth/kick/login` starts the flow. The controller generates `state` and `code_verifier` from `random_bytes`, computes `code_challenge` (SHA-256, base64url), stores them in the session with purpose `login`, and redirects to `https://id.kick.com/oauth/authorize` with `response_type=code`, `scope=user:read`, `code_challenge`, `code_challenge_method=S256` and `state`.
- `GET /profile/kick/connect` (requires login) does the same with purpose `link` and the current user's id stored in the session.
- `GET /auth/kick/callback` receives the authorization code. The stored `state` is consumed once and compared with `hash_equals`; a missing, expired or mismatched `state` aborts the flow with a generic error. The code is exchanged for an access token via `POST /oauth/token`, then the current Kick user is fetched from `GET /public/v1/users` (scope `user:read`).
- Access tokens are never stored. From the API response only `kick_user_id` and `kick_username` are saved.

### Linking rules

- Login (`purpose=login`): the Kick user id is looked up in `kick_accounts`. If a link exists, the linked StreamRip user is logged in (`Session::login`, which regenerates the session id). If no link exists, the user is shown an error and redirected to `/login`.
- Link (`purpose=link`): requires the session user to match the user id stored in the OAuth state. A new row is inserted into `kick_accounts`. If the Kick account is already linked to another StreamRip account (unique violation `23505`), an error is shown. On success an `info` entry is written to `system_logs` with the user id. Success and error flashes redirect back to `/settings/account`.
- `POST /api/settings/kick/disconnect` (requires login + CSRF) deletes the link and writes an `info` entry to `system_logs`. It returns `409 kick_not_connected` when there is no link and `409 password_required` when the account has no password to log in with.

### Database table

`kick_accounts` stores the link between a StreamRip user and a Kick account:

| Column | Type | Notes |
|---|---|---|
| `user_id` | `BIGINT` | PK, references `users.id` ON DELETE CASCADE |
| `kick_user_id` | `BIGINT` | NOT NULL, UNIQUE |
| `kick_username` | `VARCHAR(100)` | NOT NULL |
| `linked_at` | `TIMESTAMPTZ` | NOT NULL, default `CURRENT_TIMESTAMP` |

The foreign key uses `ON DELETE CASCADE`: when a StreamRip user is deleted, their Kick link is removed automatically. The `user_id` primary key enforces at most one link per user (1:0..1 relationship).

### What is not shown

Kick login does not fetch or display Kick's own points balance. Bot-earned Kick points are tracked separately in `users.kick_points` (see below).

## Kick bot and chat points

The bot runs on Kick signed webhooks (there is no public Kick websocket API). Kick sends `chat.message.sent` and `livestream.status.updated` events to `POST /webhooks/kick`; the bot verifies the RSA-SHA256 signature over `{messageId}.{timestamp}.{rawBody}` using Kick's public key before processing anything.

### Configuration

Set these variables in `.env` (they are passed to both the `php` and `cron` services):

| Variable | Purpose |
|---|---|
| `BOT_KICK_CLIENT_ID` | Kick app client id (the app that owns and authorizes the bot) |
| `BOT_KICK_CLIENT_SECRET` | Kick app client secret |
| `BOT_KICK_REDIRECT_URI` | OAuth callback, e.g. `https://your-domain/admin/bot/callback` |
| `BOT_KICK_BROADCASTER_ID` | Optional fallback broadcaster Kick user ID for event subscriptions |
| `BOT_TOKEN_ENCRYPTION_KEY` | Long random string used with AES-256-GCM to encrypt bot tokens at rest |
| `BOT_PUBLIC_URL` | Public site URL used in chat links and the default webhook URL |

The bot app needs the `chat:write`, `events:subscribe` and `user:read` scopes. Tokens are stored encrypted in `bot_credentials`; they are never rendered or logged.

The OAuth **user token** from the connected Kick account sends chat messages; Kick posts them as the app's bot account (`@StreamRipBot`), not as the OAuth account. The short-lived **app access token** (`client_credentials`) is used only for event subscriptions and subscription status checks. Add the bot account as a moderator in the broadcaster's chat, otherwise Kick rejects sends.

`BOT_KICK_BROADCASTER_ID` is only a fallback. Set the numeric Kick user ID of the broadcaster channel (not a slug) on `/admin/bot`; the admin value wins over the environment variable.

### Admin panel and webhook setup

1. Open `/admin/bot` as an admin, set the numeric broadcaster Kick user ID (the channel, not the bot or OAuth account), slug, public URL, points rules and cooldowns, then save.
2. Use **Connect Kick bot** to run the OAuth flow (`/admin/bot/connect` → `/admin/bot/callback`). This authorizes the app with the broadcaster account; Kick creates and owns the bot account. PKCE `state` and `verifier` are kept in the session and consumed once.
3. Register the webhook URL `https://your-domain/webhooks/kick` in the Kick app settings. The same URL is shown on the admin page.
4. The cron task `check-subscriptions` subscribes to both events when the broadcaster id is known. `refresh-token` keeps the access token fresh; `purge-events` and `purge-logs` apply the retention settings.

The admin page also lists command logs, cron history, and lets you edit built-in commands or add custom responses. The command prefix, language, per-message points, subscriber multiplier, live-only mode, muted-until date and all cooldowns are stored in `bot_settings`, not in PHP.

### Points and commands

- Two balances exist: site points (`users.points`) and Kick points (`users.kick_points`). Chat awards only Kick points. Every linked viewer earns `points_per_message` Kick points per chat message, multiplied by `subscriber_multiplier` for subscribers. Cooldowns, live-only mode, muted-until and the idempotency ledger (`point_transactions`, source `chat`) prevent double awards.
- Built-in commands: `points`, `buy`, `open`, `stock`, `collection`, `top`, `commands`, `link`. Responses use the bot language and `BOT_PUBLIC_URL`; empty response templates fall back to localized defaults.
- Custom commands and aliases are managed on `/admin/bot`; aliases are unique across all commands.
- Unlinked viewers get one link prompt per `unlinked_notice_cooldown_seconds`; `!link` and `!commands` work without a linked account.
- The bot ignores anonymous messages, its own messages and duplicate event ids.

### Spending Kick and site points

Pack purchases spend both balances according to `pack_settings.point_spend_order` (`kick_first` by default, or `site_first`). The purchase row stores `kick_points_spent` and `site_points_spent`, and `point_transactions` records every balance change. `GET /packs`, `/profile` and the packs API expose both `points` and `kick_points`.

### Cron container

The `cron` service runs `crond` with `docker/cron/root` and executes `bin/cron.php`:

| Task | Schedule | Purpose |
|---|---|---|
| `refresh-token` | every 5 minutes | Refresh the bot token before expiry |
| `purge-events` | every 15 minutes | Delete processed webhook events older than `event_retention_days` |
| `check-subscriptions` | every 30 minutes | Ensure both Kick event subscriptions exist |
| `purge-logs` | daily at 04:00 | Delete command logs and cron runs older than `log_retention_days` |
| `purge-email-tokens` | daily at 04:30 | Delete used or expired e-mail verification tokens |

Start it with `docker compose up -d --build cron`. Every run is recorded in `cron_runs`; admins can also trigger a task manually from `/admin/bot#cron`.

Run a task manually with:

```bash
docker compose exec -T cron php bin/cron.php refresh-token
docker compose exec -T cron php bin/cron.php all
```

Task output goes to the `cron` container logs (`docker compose logs -f cron`). History and errors live in `cron_runs` and are shown at `/admin/bot#cron`; failures are also written to `system_logs`.

### Local simulation

Use `bin/simulate-kick-event.php` inside the `php` container to exercise the pipeline without Kick. It bypasses the HTTP signature (it calls `BotEventProcessor` directly) but keeps all business rules:

```bash
docker compose exec -T php php bin/simulate-kick-event.php live 1
docker compose exec -T php php bin/simulate-kick-event.php link 990001 testviewer 7
docker compose exec -T php php bin/simulate-kick-event.php chat 990001 testviewer "hello" 1
docker compose exec -T php php bin/simulate-kick-event.php chat 990001 testviewer "!points" 1
docker compose exec -T php php bin/simulate-kick-event.php unlink 7
```

The `chat` command takes `<kick_user_id> <username> <message> [subscriber=0] [live=1]`. Chat replies need connected bot credentials; without them the response is rendered and logged but delivery fails with `bot_not_connected`. Enable the bot on `/admin/bot` and run `live 1` first when `live_only` is on.

### Bot tables

| Table | Purpose |
|---|---|
| `bot_settings` | Single row with prefix, language, points rules, cooldowns, retention, live state, broadcaster and cached public key |
| `bot_credentials` | Single row with encrypted access/refresh tokens and bot identity |
| `bot_commands`, `bot_command_aliases` | Built-in and custom commands with cooldowns and aliases |
| `bot_processed_events` | Idempotency ledger for webhook message ids |
| `bot_command_log` | Command attempts, cooldowns, responses and errors |
| `bot_unlinked_notices` | Last unlinked prompt per Kick user |
| `cron_runs` | Cron task history and errors |

### Pack buying and opening

Packs are bought and opened in separate transactions. Every `\Throwable` triggers
`rollBack()` (if a transaction is still active) and is re-thrown. Business errors are
`\DomainException` values with a stable code in the message: `insufficient_points`,
`no_unopened_packs`, `invalid_quantity`, `user_not_found`, `pack_not_configured`.

#### Buying (`PackRepository::buy()`)

1. `beginTransaction()`.
2. `SELECT points, kick_points, unopened_packs FROM users WHERE id = :id FOR UPDATE` — locks the user's row; if the user does not exist, throws `user_not_found`.
3. Reads `cards_per_pack`, `cost_points`, `max_bulk_packs` and `max_purchase_packs` from `pack_settings` (`id = 1`); if missing, throws `pack_not_configured`.
4. Rejects a quantity outside `1..max_purchase_packs` with `invalid_quantity`.
5. Computes `total = cost_points * quantity` and splits it between Kick and site points according to `pack_settings.point_spend_order` (`kick_first` or `site_first`). If both balances cannot cover `total`, throws `insufficient_points` — nothing is spent and no purchase row is written.
6. `UPDATE users SET kick_points = kick_points - :kick_spent, points = points - :site_spent, unopened_packs = unopened_packs + :quantity WHERE id = :id`, then inserts one `point_transactions` row per affected pool.
7. `INSERT INTO pack_purchases (user_id, quantity, points_spent, kick_points_spent, site_points_spent)`.
8. Writes an `info` entry to `system_logs` on the same connection.
9. `commit()`.

#### Opening (`PackRepository::openFromStock()`)

1. `beginTransaction()`.
2. `SELECT unopened_packs FROM users WHERE id = :id FOR UPDATE`; a missing user throws `user_not_found`.
3. Reads the same `pack_settings` row; rejects a count outside `1..max_bulk_packs` with `invalid_quantity`, and a count above the stock with `no_unopened_packs`.
4. `UPDATE users SET unopened_packs = unopened_packs - :count WHERE id = :id`.
5. Loads the draw pool: rarities with `drop_weight > 0` joined with their cards.
6. For each opened pack: `INSERT INTO pack_openings (user_id) ... RETURNING id`; draws `cards_per_pack` cards; upserts each drawn card into `user_cards ... ON CONFLICT (user_id, card_id) DO UPDATE ... RETURNING quantity`; inserts `pack_opening_cards (opening_id, slot, card_id, is_new)`, where `is_new` is true when the upsert returns quantity `1`.
7. Writes an `info` entry with the opening ids to `system_logs`.
8. `commit()`.

**Why `FOR UPDATE`**: without the row lock, two concurrent requests could both read the same balance or stock, both pass the check, and both deduct — causing an overdraft or negative stock. The lock serializes the check-and-deduct per user. Buying and opening are independent, so buying never draws cards and opening never spends points.

**Randomness**: each card is drawn independently. First the rarity is selected by cumulative weight using `random_int(1, $totalWeight)` (rarities without weight or without cards are skipped); then a card from that rarity is selected with `random_int(0, count($cards) - 1)`. Cards may repeat across packs and within a pack. `rand()`/`mt_rand()` are never used.

**Reading results**: `GET /packs/{id}` loads one opening with its cards and `is_new` flags. Only the owner can see it; a missing or foreign opening returns `404`. The page is read-only: all cards are rendered already revealed, with the same card component, NEW marker and rarity glow as the opening scene.

### Tuning packs

Pack parameters live in the database, not in PHP. Adjust them with SQL:

```sql
-- Change pack cost, cards per pack, bulk open limit and purchase limit
UPDATE pack_settings
SET cards_per_pack = 5, cost_points = 150, max_bulk_packs = 10, max_purchase_packs = 500
WHERE id = 1;

-- Change rarity drop weights (sum should stay 100 for percentage-like distribution)
UPDATE rarities SET drop_weight = 50 WHERE code = 'common';
UPDATE rarities SET drop_weight = 30 WHERE code = 'rare';
UPDATE rarities SET drop_weight = 15 WHERE code = 'epic';
UPDATE rarities SET drop_weight = 5 WHERE code = 'legendary';

-- Make a rarity never drop (weight 0 means it is skipped)
UPDATE rarities SET drop_weight = 0 WHERE code = 'legendary';
```

After changing weights, verify the total: `SELECT code, drop_weight FROM rarities ORDER BY sort_order;`.

### Pack opening settings

Settings are per user in `user_settings` (`user_id` primary key). `UserSettingsRepository::find()` returns the defaults when no row exists (`auto`, `queue`, sound on, volume `70`, visibility `public`, lite mode off); saving is an UPSERT. The defaults in PHP match the column defaults and `CHECK` constraints in the migration files.

| Column | Values | Default | Effect |
|---|---|---|---|
| `reveal_mode` | `auto`, `manual` | `auto` | Auto reveals cards one by one; manual lets the viewer click each card in any order |
| `multi_open_mode` | `queue`, `all_at_once` | `queue` | Queue reveals one pack at a time; all-at-once builds every pack on one stage |
| `sound_enabled` | boolean | `true` | Passed to the sound module |
| `sound_volume` | `0..100` | `70` | Passed to the sound module |
| `collection_visibility` | `public`, `private` | `public` | Controls whether other users can see the card list on `/users/{id}` and `/api/users/{id}/collection` |
| `lite_mode` | boolean | `false` | Enables lite mode: disables glows, animations and transitions, and uses smaller page sizes (collections 12 instead of 24, admin logs 25 instead of 50) |

The pack opening values are managed on the pack opening settings page (`/settings/packs`) and saved through `POST /api/settings/packs`; the opening flow reads them via `GET /api/settings/packs` at the start of `/packs`. The sound module (`public/js/sound.js`) is currently a placeholder whose `configure()` and `play()` functions do nothing, so no audio is synthesized yet even though the settings are stored. The `collection_visibility` value is managed on `/settings/privacy` through `GET` and `POST /api/settings/privacy`, and is enforced by `GET /api/users/{id}/collection`. The `lite_mode` value is managed on `/settings/performance` through `GET` and `POST /api/settings/performance`.

The `collection_visibility` column is added by `database/10-privacy.sql` and `lite_mode` by `database/11-lite-mode.sql`. A fresh database volume applies them automatically; an existing database needs the migrations run manually:

```bash
docker compose exec -T db sh -c 'psql -U $POSTGRES_USER -d $POSTGRES_DB' < database/10-privacy.sql
docker compose exec -T db sh -c 'psql -U $POSTGRES_USER -d $POSTGRES_DB' < database/11-lite-mode.sql
```

On PowerShell:

```powershell
Get-Content database\10-privacy.sql | docker compose exec -T db sh -c 'psql -U $POSTGRES_USER -d $POSTGRES_DB'
Get-Content database\11-lite-mode.sql | docker compose exec -T db sh -c 'psql -U $POSTGRES_USER -d $POSTGRES_DB'
```

With `prefers-reduced-motion: reduce` or lite mode, the CSS disables the reveal/tear transitions and burst animations; in auto mode the stage reveals the remaining cards immediately instead of animating them. Lite mode adds the `is-lite` class to `<html>`, which turns off glows, blur, animations and transitions and replaces rarity glows with 2px rarity-coloured borders. It also shrinks server-side page sizes: collections return 12 items instead of 24 for the logged-in viewer, the pack history uses 12 instead of 10 both on the initial render and on `Load more`, and `/admin/logs` returns 25 entries instead of 50.

### Fetch API and JSON API

The packs page is rendered by the server; plain ES modules only extend it and there is no build step. Every request goes through `public/js/api.js`:

- `credentials: 'same-origin'`, with `Accept: application/json` and `Content-Type: application/json` headers; `FormData` bodies are sent without setting `Content-Type` so the browser adds the multipart boundary.
- `X-CSRF-Token` copied from `<meta name="csrf-token">` (rendered by the layout only for logged-in users).
- 10-second timeout implemented with `AbortController`.
- The body is parsed as JSON; a non-JSON body, a non-`2xx` status or a missing envelope becomes an `ApiError` with `status`, `code`, `message` and `fields`.

The modules are split by responsibility: `api.js` (transport), `theme.js` (theme toggle), `sound.js` (audio hook), and under `public/js/packs/`: `index.js` (bootstrap), `state.js` (sliders and counters), `buy.js`, `open.js`, `settings.js`, `history.js`, `stage.js` (reveal scene and timers), `ui.js` (busy/status helpers) and `messages.js` (error text). UI always exposes a loading state with `aria-busy`, a success message and an error message.

Response envelope:

```json
{"ok": true, "data": {}}
{"ok": false, "error": {"code": "snake_case", "message": "English text", "fields": {}}}
```

`fields` is present only for `422 validation_failed` (and `invalid_quantity`). Every response carries `Cache-Control: no-store`. `error.message` and `error.fields` texts follow the `lang` cookie (`en` fallback), while `error.code` stays stable and untranslated; `Content-Language` reports the active language. Validation is strict: integers must be JSON numbers (not strings), ranges are enforced and unknown fields are rejected.

| Status | `code` | When |
|---|---|---|
| 400 | `invalid_json` | Body is not a JSON object |
| 401 | `unauthenticated` | No valid session (JSON, no redirect) |
| 403 | `csrf_failed` | Missing or invalid `X-CSRF-Token` on a POST |
| 404 | `not_found` | Unknown `/api/...` route |
| 409 | `insufficient_points` | Buying costs more than the current balance |
| 409 | `no_unopened_packs` | Opening more packs than the stock |
| 409 | `kick_not_connected` | Disconnecting Kick when no link exists |
| 409 | `password_required` | Disconnecting Kick when the account has no password to log in with |
| 422 | `validation_failed` | Missing/invalid fields or unknown fields |
| 422 | `invalid_quantity` | Quantity outside `1..max_purchase_packs` or `1..max_bulk_packs` |
| 500 | `internal_error` | Uncaught server exception (details go to `system_logs`) |

Example request and response:

```http
POST /api/packs/buy
Content-Type: application/json
X-CSRF-Token: <token from <meta name="csrf-token">>

{"quantity": 3}
```

```json
{
  "ok": true,
  "data": {
    "points": 550,
    "unopened_packs": 3,
    "purchased": 3,
    "points_spent": 450
  }
}
```

### Entity-relationship diagram

```mermaid
erDiagram
    rarities ||--o{ cards : contains
    users ||--o{ user_cards : owns
    cards ||--o{ user_cards : collected_as
    users ||--o{ system_logs : generates
    users ||--o{ email_verification_tokens : verifies
    users ||--o{ pack_openings : opens
    users ||--o{ pack_purchases : buys
    users ||--o| user_settings : configures
    users ||--o{ point_transactions : records
    users ||--o| kick_accounts : links
    users |o--o{ bot_processed_events : triggers
    users |o--o{ bot_command_log : logs
    pack_openings ||--|{ pack_opening_cards : contains
    cards ||--o{ pack_opening_cards : appears_in
    bot_commands ||--o{ bot_command_aliases : has

    rarities {
        smallint id PK
        varchar code UK
        varchar name
        smallint sort_order UK
        integer drop_weight
    }
    users {
        bigint id PK
        varchar username UK
        varchar email UK
        varchar password_hash
        varchar role
        integer points
        integer kick_points
        integer unopened_packs
        varchar avatar_path
        timestamptz email_verified_at
        timestamptz created_at
    }
    email_verification_tokens {
        bigint id PK
        bigint user_id FK
        char token_hash UK
        timestamptz created_at
        timestamptz expires_at
        timestamptz used_at
    }
    pack_settings {
        smallint id PK
        smallint cards_per_pack
        integer cost_points
        smallint max_bulk_packs
        integer max_purchase_packs
        varchar point_spend_order
    }
    pack_purchases {
        bigint id PK
        bigint user_id FK
        integer quantity
        integer points_spent
        integer kick_points_spent
        integer site_points_spent
        timestamptz purchased_at
    }
    point_transactions {
        bigint id PK
        bigint user_id FK
        varchar pool
        integer delta
        integer balance_after
        varchar source
        varchar reference_id
        timestamptz created_at
    }
    user_settings {
        bigint user_id PK,FK
        varchar reveal_mode
        varchar multi_open_mode
        boolean sound_enabled
        smallint sound_volume
        varchar collection_visibility
        boolean lite_mode
        timestamptz updated_at
    }
    pack_openings {
        bigint id PK
        bigint user_id FK
        timestamptz opened_at
    }
    pack_opening_cards {
        bigint opening_id PK,FK
        smallint slot PK
        bigint card_id FK
        boolean is_new
    }
    cards {
        bigint id PK
        varchar name
        smallint rarity_id FK
        varchar code UK
        numeric drop_chance
        varchar icon
        varchar image_path
        text description
        timestamptz created_at
    }
    user_cards {
        bigint user_id PK,FK
        bigint card_id PK,FK
        integer quantity
        timestamptz acquired_at
    }
    system_logs {
        bigint id PK
        varchar level
        text message
        jsonb context
        bigint user_id FK
        timestamptz created_at
    }
    kick_accounts {
        bigint user_id PK,FK
        bigint kick_user_id UK
        varchar kick_username
        timestamptz linked_at
    }
    login_attempts {
        integer id PK
        text email
        text ip
        timestamptz attempted_at
    }
    cron_runs {
        bigint id PK
        varchar task
        varchar status
        timestamptz started_at
        timestamptz finished_at
        jsonb details
        text error
    }
    bot_settings {
        smallint id PK
        boolean enabled
        varchar command_prefix
        varchar language
        integer points_per_message
        integer message_cooldown_seconds
        numeric subscriber_multiplier
        boolean live_only
        integer unlinked_notice_cooldown_seconds
        integer command_cooldown_seconds
        integer global_command_cooldown_seconds
        timestamptz muted_until
        boolean is_live
        timestamptz live_updated_at
        timestamptz last_webhook_at
        bigint broadcaster_user_id
        varchar broadcaster_slug
        integer event_retention_days
        integer log_retention_days
        text public_key
        timestamptz public_key_fetched_at
        text public_url
        timestamptz created_at
        timestamptz updated_at
    }
    bot_credentials {
        smallint id PK
        text access_token
        text refresh_token
        timestamptz token_expires_at
        text scopes
        bigint bot_user_id
        varchar bot_username
        timestamptz connected_at
        timestamptz last_refresh_at
        text last_refresh_error
        timestamptz created_at
        timestamptz updated_at
    }
    bot_commands {
        bigint id PK
        varchar command UK
        boolean is_builtin
        boolean enabled
        integer cooldown_seconds
        text response_template
        timestamptz created_at
        timestamptz updated_at
    }
    bot_command_aliases {
        varchar alias PK
        bigint command_id FK
    }
    bot_processed_events {
        varchar event_id PK
        varchar event_type
        varchar result
        bigint user_id FK
        jsonb details
        timestamptz processed_at
    }
    bot_command_log {
        bigint id PK
        varchar event_id
        bigint user_id FK
        varchar username
        varchar command
        text arguments
        text response
        varchar status
        varchar reason
        varchar delivery_type
        smallint http_status
        timestamptz created_at
    }
    bot_unlinked_notices {
        bigint kick_user_id PK
        timestamptz last_notice_at
    }
```

### Foreign keys

| Foreign key | Target | On delete | Justification |
|---|---|---|---|
| `user_cards.user_id` → `users.id` | `users` | `CASCADE` | A collection entry makes no sense without its owner. |
| `user_cards.card_id` → `cards.id` | `cards` | `RESTRICT` | A card cannot be removed while a user still owns it. |
| `cards.rarity_id` → `rarities.id` | `rarities` | `RESTRICT` | A rarity is a dictionary value; it cannot be deleted while cards reference it. |
| `system_logs.user_id` → `users.id` | `users` | `SET NULL` | Event history must survive user deletion; the user reference becomes NULL. |
| `pack_openings.user_id` → `users.id` | `users` | `CASCADE` | A pack opening record belongs to its opener; removing the user removes their opening history. |
| `pack_purchases.user_id` → `users.id` | `users` | `CASCADE` | A purchase belongs to its buyer; removing the user removes their purchase history. |
| `user_settings.user_id` → `users.id` | `users` | `CASCADE` | Opening settings only make sense for an existing user. |
| `pack_opening_cards.opening_id` → `pack_openings.id` | `pack_openings` | `CASCADE` | Opening cards make no sense without the opening record they came from. |
| `pack_opening_cards.card_id` → `cards.id` | `cards` | `RESTRICT` | A card cannot be removed while an opening record references it. |
| `kick_accounts.user_id` → `users.id` | `users` | `CASCADE` | Removing a StreamRip user also removes their Kick link. |
| `email_verification_tokens.user_id` → `users.id` | `users` | `CASCADE` | Verification tokens make no sense without the account they belong to. |
| `point_transactions.user_id` → `users.id` | `users` | `CASCADE` | The points ledger belongs to the user account. |
| `bot_processed_events.user_id` → `users.id` | `users` | `SET NULL` | Event idempotency records survive user deletion; the user reference becomes NULL. |
| `bot_command_log.user_id` → `users.id` | `users` | `SET NULL` | Command history survives user deletion; the user reference becomes NULL. |
| `bot_command_aliases.command_id` → `bot_commands.id` | `bot_commands` | `CASCADE` | Aliases have no meaning without their command. |

`ON UPDATE` is the default (no action) everywhere because primary keys are `GENERATED ALWAYS AS IDENTITY` and never change.

### `leaderboard_view`

Defined in `database/02-views.sql` and extended by `database/06-leaderboard-packs.sql`. Aggregates each user's total card quantity, unique card count, join date, rarest card (highest rarity sort order, lowest card id on ties), packs opened (correlated count from `pack_openings`), and assigns a `RANK()` position ordered by total cards descending, then unique cards descending. Used by `LeaderboardController` via `LeaderboardRepository::top(3)` for the podium and `LeaderboardRepository::filtered()` for the table. The view intentionally has no `ORDER BY`; sorting is applied by the repository query.

### Route → repository method → SQL

| Route | Controller action | Repository method | SQL query |
|---|---|---|---|
| `GET /` | `DefaultController::index` | `CardRepository::filter()` | Card query with optional `r.code = :rarity_code` and `c.name ILIKE :query`, ordered by `c.id` |
| `GET /` | `DefaultController::index` | `RarityRepository::all()` | `SELECT id, code, name, sort_order FROM rarities ORDER BY sort_order` |
| `GET /cards` | `CardController::index` | `CardRepository::filter()` | Same card query as above |
| `GET /cards/{id}` | `CardController::show` | `CardRepository::find(int)` | Same card query with `WHERE c.id = :id` (named parameter) |
| `GET /profile` | `ProfileController::index` | `CollectionRepository::forUser()`, `collectionSummary()`, `LeaderboardRepository::findByUserId()` | Cards `LEFT JOIN user_cards` with optional `uc.quantity > 0`, ordered by rarity, name or newest; summary counts |
| `GET /leaderboard` | `LeaderboardController::index` | `LeaderboardRepository::top(int)`, `LeaderboardRepository::filtered()` | Top query: `SELECT ... FROM leaderboard_view lv JOIN users u ... ORDER BY lv.rank_position, lv.username LIMIT :limit`; table query: same with optional `lv.username ILIKE :query`, legendary/Kick-connected `EXISTS`, and `LIMIT 50` for top 50 |
| `GET /admin` | `AdminController::index` | `CardRepository::all()` | Card query (JOIN rarities) |
| `GET /admin` | `AdminController::index` | `UserRepository::all()` | `SELECT id, username, email, role, points, unopened_packs, avatar_path, created_at FROM users ORDER BY id` |
| `GET /admin` | `AdminController::index` | `LogRepository::latest(50)` | `SELECT l.id, l.level, l.message, u.username, l.created_at FROM system_logs l LEFT JOIN users u ON u.id = l.user_id ORDER BY l.created_at DESC, l.id DESC LIMIT :limit` |
| `GET /admin` | `AdminController::index` | `RarityRepository::all()` | Rarity query |
| Error 500 | `public/index.php` catch | `LogRepository::add()` | `INSERT INTO system_logs (level, message, context, user_id) VALUES (:level, :message, CAST(:context AS JSONB), :user_id)` |
| `GET /packs` | `PackController::index` | `PackRepository::settings()`, `UserSettingsRepository::find(int)`, `RarityRepository::odds()`, `PackRepository::historyByUser(int, int, int)` | `SELECT cards_per_pack, cost_points, max_bulk_packs, max_purchase_packs FROM pack_settings WHERE id = 1`; `SELECT reveal_mode, multi_open_mode, sound_enabled, sound_volume, collection_visibility, lite_mode FROM user_settings WHERE user_id = :user_id`; `SELECT r.code, r.name, r.drop_weight, COUNT(c.id) AS card_count FROM rarities r LEFT JOIN cards c ON c.rarity_id = r.id GROUP BY r.id ORDER BY r.sort_order`; history queries below |
| `GET /packs/{id}` | `PackController::show` | `PackRepository::findOpening(int)`, `RarityRepository::odds()` | `SELECT po.id AS opening_id, po.user_id, po.opened_at, poc.slot, poc.is_new, c..., r.code AS rarity_code, r.name AS rarity_name FROM pack_openings po LEFT JOIN pack_opening_cards poc ON poc.opening_id = po.id LEFT JOIN cards c ON c.id = poc.card_id LEFT JOIN rarities r ON r.id = c.rarity_id WHERE po.id = :id ORDER BY poc.slot`; odds query above |
| `POST /api/packs/buy` | `PackApiController::buy` | `PackRepository::buy(int, int)` | `SELECT points, kick_points, unopened_packs FROM users WHERE id = :id FOR UPDATE`; `UPDATE users SET kick_points = kick_points - :kick_spent, points = points - :site_spent, unopened_packs = unopened_packs + :quantity WHERE id = :id`; `INSERT INTO point_transactions (...)` per pool; `INSERT INTO pack_purchases (user_id, quantity, points_spent, kick_points_spent, site_points_spent) VALUES (...)`; `LogRepository::add()` |
| `POST /api/packs/open` | `PackApiController::open` | `PackRepository::openFromStock(int, int)`, `PackRepository::findOpeningsByIds(int, array)`, `UserRepository::findById(int)` | `SELECT unopened_packs FROM users WHERE id = :id FOR UPDATE`; `UPDATE users SET unopened_packs = unopened_packs - :count WHERE id = :id`; `INSERT INTO pack_openings (user_id) VALUES (:user_id) RETURNING id`; `INSERT INTO user_cards (user_id, card_id) VALUES (...) ON CONFLICT (user_id, card_id) DO UPDATE SET quantity = user_cards.quantity + 1 RETURNING quantity`; `INSERT INTO pack_opening_cards (opening_id, slot, card_id, is_new) VALUES (...)`; openings query with `po.user_id = :user_id AND po.id IN (...)`; `SELECT id, username, email, role, points, unopened_packs, avatar_path, created_at FROM users WHERE id = :id` |
| `POST /api/settings/packs` | `PackApiController::saveSettings` | `UserSettingsRepository::save(int, UserSettings)` | `INSERT INTO user_settings (user_id, reveal_mode, multi_open_mode, sound_enabled, sound_volume, updated_at) VALUES (...) ON CONFLICT (user_id) DO UPDATE SET reveal_mode, multi_open_mode, sound_enabled, sound_volume, updated_at` |
| `GET /api/settings/privacy` | `AccountApiController::getPrivacy` | `UserSettingsRepository::find(int)` | `SELECT reveal_mode, multi_open_mode, sound_enabled, sound_volume, collection_visibility, lite_mode FROM user_settings WHERE user_id = :user_id` |
| `POST /api/settings/privacy` | `AccountApiController::savePrivacy` | `UserSettingsRepository::find(int)`, `UserSettingsRepository::saveCollectionVisibility(int, string)`, `LogRepository::add()` | `SELECT ... FROM user_settings WHERE user_id = :user_id`; `INSERT INTO user_settings (user_id, collection_visibility, updated_at) VALUES (...) ON CONFLICT (user_id) DO UPDATE SET ...`; `INSERT INTO system_logs ...` |
| `GET /api/settings/performance` | `AccountApiController::getPerformance` | `UserSettingsRepository::find(int)` | `SELECT reveal_mode, multi_open_mode, sound_enabled, sound_volume, collection_visibility, lite_mode FROM user_settings WHERE user_id = :user_id` |
| `POST /api/settings/performance` | `AccountApiController::savePerformance` | `UserSettingsRepository::find(int)`, `UserSettingsRepository::saveLiteMode(int, bool)`, `LogRepository::add()` | `SELECT ... FROM user_settings WHERE user_id = :user_id`; `INSERT INTO user_settings (user_id, lite_mode, updated_at) VALUES (...) ON CONFLICT (user_id) DO UPDATE SET ...`; `INSERT INTO system_logs ...` |
| `POST /api/settings/password` | `AccountApiController::changePassword` | `UserRepository::findPasswordHashById(int)`, `UserRepository::updatePasswordHash(int, string)`, `LogRepository::add()` | `SELECT password_hash FROM users WHERE id = :id`; `UPDATE users SET password_hash = :password_hash WHERE id = :id`; `INSERT INTO system_logs ...` |
| `POST /api/settings/avatar` | `AccountApiController::uploadAvatar` | `AvatarProcessor::process(string, int, int)`, `UserRepository::updateAvatarPath(int, ?string)`, `LogRepository::add()` | `UPDATE users SET avatar_path = :avatar_path WHERE id = :id`; `INSERT INTO system_logs ...` |
| `POST /api/settings/avatar/delete` | `AccountApiController::deleteAvatar` | `UserRepository::updateAvatarPath(int, ?string)`, `LogRepository::add()` | `UPDATE users SET avatar_path = :avatar_path WHERE id = :id`; `INSERT INTO system_logs ...` |
| `POST /api/settings/kick/disconnect` | `AccountApiController::disconnectKick` | `KickAccountRepository::findByUserId(int)`, `UserRepository::findPasswordHashById(int)`, `KickAccountRepository::unlink(int)`, `LogRepository::add()` | `SELECT user_id, kick_user_id, kick_username, linked_at FROM kick_accounts WHERE user_id = :user_id`; `SELECT password_hash FROM users WHERE id = :id`; `DELETE FROM kick_accounts WHERE user_id = :user_id`; `INSERT INTO system_logs ...` |
| `GET /api/packs/history` | `PackApiController::history` | `PackRepository::historyByUser(int, int, int)` | `SELECT id FROM pack_openings WHERE user_id = :user_id ORDER BY opened_at DESC, id DESC OFFSET :offset LIMIT :limit`; `SELECT ... FROM pack_openings po LEFT JOIN ... WHERE po.user_id = :user_id AND po.id IN (...) ORDER BY po.id, poc.slot` |
| `GET /api/users/{id}/collection` | `CollectionApiController::userCollection` | `UserRepository::findById(int)`, `UserSettingsRepository::find(int)`, `CollectionRepository::collectionPage(...)`, `CollectionRepository::collectionSummary(int)`, `RarityRepository::all()` | `SELECT id, username, email, role, points, unopened_packs, avatar_path, created_at FROM users WHERE id = :id`; `SELECT reveal_mode, multi_open_mode, sound_enabled, sound_volume, collection_visibility, lite_mode FROM user_settings WHERE user_id = :user_id`; collection page query with `uc.user_id = :user_id`; summary queries; rarity query |
| `POST /admin/users/{id}/points` | `AdminController::grantPoints` | `UserRepository::addPoints(int, int)`, `LogRepository::add()` | `UPDATE users SET points = points + :amount WHERE id = :id`, `INSERT INTO system_logs ...` |

### Configuration

Database connection parameters are passed exclusively through environment variables, never hardcoded:

- `.env` defines `POSTGRES_DB`, `POSTGRES_USER`, `POSTGRES_PASSWORD` (and `POSTGRES_PORT` for the host mapping).
- The `php` service in `docker-compose.yaml` maps them to `DB_NAME`, `DB_USER`, `DB_PASSWORD`, and adds `DB_HOST: db` and `DB_PORT: 5432` (the internal container port).
- `App\Database::connect()` reads all five via `getenv()` and builds the PDO DSN `pgsql:host=%s;port=%d;dbname=%s`.

Other environment variables in `.env`:

- `APP_ENV` and `APP_DEBUG` — set `APP_ENV=production` and `APP_DEBUG=false` for any
  public deployment so PHP never prints errors to the response.
- `NGROK_AUTHTOKEN` and `NGROK_DOMAIN` — read only by the `ngrok` service; see
  [Public access via ngrok](#public-access-via-ngrok).
- `APP_URL` — public base URL used to build verification links (no request `Host`
  header involved). Falls back to `BOT_PUBLIC_URL`, then `http://localhost:8080`.
- `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_ENCRYPTION`,
  `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` — SMTP settings for `App\Service\MailService`.
  The bundled defaults point at the `mailpit` service (`mailpit:1025`, no encryption,
  no authentication, web UI at http://localhost:8025). Change only these values to
  switch to a real SMTP server.

### Seed data and database reset

The schema (`database/01-schema.sql`), view (`database/02-views.sql`) and seed data (`database/03-seed.sql`) are mounted into the db container at `/docker-entrypoint-initdb.d` and run only on an empty volume. To reset everything:

```bash
docker compose down -v
docker compose up --build -d
```

All seed users share the developer-only password `StreamRip123!` (hashed once with `password_hash()`). This password is for local development only and must not be used in production.

### Avatar storage

The `php` image includes the `gd` extension with JPEG, PNG and WebP support, plus `fileinfo`. Avatar files live in `public/uploads/avatars/` (ignored by git except `.gitkeep`), are served statically by nginx, and PHP files under `/uploads/` are blocked. Avatars are limited to 2 MB in the application; PHP and nginx limits are set higher (512 MB and 3 MB).

The `users.avatar_path` column is added by `database/09-avatar.sql`. A fresh database volume applies it automatically; an existing database needs the migration run manually:

```bash
docker compose exec -T db sh -c 'psql -U $POSTGRES_USER -d $POSTGRES_DB' < database/09-avatar.sql
```

On PowerShell:

```powershell
Get-Content database\09-avatar.sql | docker compose exec -T db sh -c 'psql -U $POSTGRES_USER -d $POSTGRES_DB'
```

### Card artwork storage

Admins can upload optional artwork while creating or editing a card on `/admin/cards`. The image is validated in `App\Service\CardImageProcessor` (JPG, PNG or WebP, max 2 MB, max 4000 px per side), center-cropped to 600x840, converted to WebP quality 85 and stored as `public/uploads/cards/{card_id}.webp`. The relative path lives in `cards.image_path` (nullable); the original `icon` stays as the fallback and is always required. The admin form can replace or remove the artwork, and deleting a card removes its file.

`App\Service\CardArtwork` resolves the display URL for every card: a full-card file at `public/img/cards/{code}.webp` (with a `?v=filemtime` cache buster) takes priority, falling back to the uploaded `cards.image_path` artwork. Both directories are ignored by git except `.gitkeep`. When a card has no image, the shared `card-art` partial/module renders a decorative rarity-aware placeholder with pattern, frame, icon and rarity bar. The shared `card-tile` partial/module renders artwork, code badge, quantity, name, rarity, acquired date or `Not owned` state across the catalog, home, profiles, packs, overlays and admin tables.

Clicking a card tile opens a single native `<dialog>` preview (`card-preview-dialog` partial, `public/js/cards/preview.js`) with the large card art, rarity, name, description, quantity, acquired date, code and a details link. The dialog traps focus, closes on Escape/backdrop/close button and restores focus to the trigger. For rare, epic and legendary cards the preview adds a rarity-based glow, shine and legendary idle effect; interactive cards can be tilted by dragging with a pointer or with the arrow keys, resetting on release. In lite mode or with `prefers-reduced-motion: reduce`, the preview stays static with a 2px rarity border and no shine, glow, tilt or animations.

The `cards.image_path` column is added by `database/20-card-image.sql`. A fresh database volume applies it automatically; an existing database needs the migration run manually:

```bash
docker compose exec -T db sh -c 'psql -U $POSTGRES_USER -d $POSTGRES_DB' < database/20-card-image.sql
```

On PowerShell:

```powershell
Get-Content database\20-card-image.sql | docker compose exec -T db sh -c 'psql -U $POSTGRES_USER -d $POSTGRES_DB'
```

## Security Bingo

| | A | B | C | D | E |
|---|---|---|---|---|---|
| 1 | ✅ SQL injection: every query in `src/Repository` uses `prepare()`/`execute()` with bound parameters (`UserRepository::findById`). | ✅ No account enumeration: unknown e-mail and wrong password share `auth.error.invalid_credentials` (`SecurityController::loginSubmit`). | ✅ Server-side e-mail format validation with `FILTER_VALIDATE_EMAIL` and max 255 characters (`AuthValidationService::validateRegistration`). | ✅ Repository dependency injection: one shared `PDO` and `UserRepository` through `App\Container::userRepository()`. | ✅ Login and registration are HTTPS-only: Nginx redirects port 80 to 443 and `SecurityController::requireHttps()` rejects plain HTTP. |
| 2 | ✅ Login and registration use POST for state changes; GET only renders the form (`public/index.php`, `SecurityController`). | ✅ Login form carries a hidden `csrf_token`, verified by `AppController::verifyCsrfOrAbort()`. | ✅ Registration form carries a hidden `csrf_token`, verified by `AppController::verifyCsrfOrAbort()`. | ✅ Input max lengths: `EMAIL_MAX`/`PASSWORD_MAX` in `AuthValidationService`, controller checks and `maxlength` in `login.html.php`/`register.html.php`. | ✅ Passwords hashed with `password_hash()` and checked with `password_verify()` (`SecurityController`, `AccountApiController`). |
| 3 | ✅ Failed-login audit stores only e-mail and IP, never the password (`SecurityController::registerFailedLogin`). | ✅ Session id regenerated after login with `session_regenerate_id(true)` (`Session::login`). | ✅ Session cookie is `HttpOnly` (`Session::start`). | ✅ Session cookie is `Secure` (`Session::start`). | ✅ Session cookie uses `SameSite=Lax` (`Session::start`). |
| 4 | ✅ Login throttling: 5 failures in 15 minutes block for 15 minutes and return 429 with `Retry-After` (`LoginThrottleService`, `LoginAttemptRepository`). | ✅ Password policy enforced server-side: minimum 8 and maximum 72 characters (`AuthValidationService`). | ✅ Registration rejects an existing e-mail or username before insert (`SecurityController::registerSubmit`, `UserRepository`). | ✅ Output escaped with `htmlspecialchars()` in views such as `login.html.php` and `layout.html.php`. | ✅ Uncaught exceptions render a generic 500 page; details go to `system_logs` (`public/index.php`, `LogRepository`). |
| 5 | ✅ Correct HTTP statuses: 422 validation, 429 throttle, 403/404/500 (`SecurityController`, `public/index.php`). | ✅ Passwords stay in local controller variables; they are never passed to views, echoed, or `var_dump`ed. | ✅ User queries select explicit columns and map to models without password hashes (`UserRepository::mapRowToUserWithoutPassword`). | ✅ Logout is POST with CSRF, clears `$_SESSION`, calls `session_destroy()` and expires the cookie (`Session::logout`). | ✅ Failed logins are logged to `system_logs` with e-mail and IP but without passwords (`SecurityController::registerFailedLogin`). |

### Security bingo verification

- `docker compose down -v && docker compose up --build -d` after adding `database/22-login-attempts.sql`; the `login_attempts` table exists and `docker compose exec -T db psql -U streamrip -d streamrip -c "SELECT count(*) FROM login_attempts;"` returns the number of attempts.
- Five failed logins return 422, the sixth returns 429 with `Retry-After: 900`; `login_attempts` grows to 5 and `system_logs` contains a `warning` with context `{"ip": "...", "email": "..."}` and no password.
- A successful login returns 302 to `/profile` and clears the attempt counter for that e-mail/IP.
- `curl -I http://localhost:8081/login` returns 301 to `https://localhost:8080/login`; `curl -k -s -o /dev/null -w "%{http_code}" https://localhost:8080/login` returns 200, and `curl -k -I https://localhost:8080/login` shows the HSTS header and a `Secure; HttpOnly; SameSite=Lax` cookie.
- `curl -s -o /dev/null -w "%{http_code}" https://localhost:8080/login` returns 200; the same address through the ngrok domain also responds (the free plan shows an interstitial).
- `docker compose exec -T php sh -c 'for f in $(find src bin public/views -name "*.php"); do php -l "$f" >/dev/null || exit 1; done; echo LINT_OK'` ends with `LINT_OK`, and `docker compose exec -T php php bin/check-lang.php` reports `OK`.
- The generated `docker/nginx/certs/server.crt` and `docker/nginx/certs/server.key` stay outside the repository (both are ignored by git); the repository contains only the `generate.sh` script and `.gitkeep`.

## Tests

Backend unit tests use PHPUnit 12 (`phpunit/phpunit` in `require-dev`, configured in `phpunit.xml.dist`). Sources live in `tests/` under the `App\Tests\` namespace (`autoload-dev`).

```bash
docker compose exec -T php composer test
docker compose exec -T php vendor/bin/phpunit --order-by=random
```

The suite has 135 tests (223 assertions) in 7 test classes:

| Test class | Unit under test |
|---|---|
| `tests/Service/BotTokenCipherTest.php` | `BotTokenCipher` — AES-256-GCM round-trip, random IV, tampering, key validation and `BOT_TOKEN_ENCRYPTION_KEY` |
| `tests/Service/KickWebhookVerifierTest.php` | `KickWebhookVerifier` — RSA-SHA256 signature over `{messageId}.{timestamp}.{rawBody}`, cached/fetched public key, malformed input |
| `tests/Service/AuthValidationServiceTest.php` | `AuthValidationService` — registration field rules and password change validation / matching |
| `tests/Service/BotMessageRendererTest.php` | `BotMessageRenderer` — localized built-in replies, custom templates, unlinked notice, message limit |
| `tests/TranslatorTest.php` | `Translator` — key lookup, placeholders, English fallback, CLDR plural categories (`en`, `pl`), `lang` cookie |
| `tests/FormatterTest.php` | `Formatter` — localized dates, datetimes, numbers and percentages |
| `tests/RoutingTest.php` | `Routing` — static/numeric routes, methods, query strings, invalid paths and controller validation |

Tests are isolated: they need no database, network or real clock. `PDO`-backed repositories and HTTP calls are replaced with PHPUnit mocks/stubs of the `BotSettingsStore` and `KickPublicKeyFetcher` interfaces; RSA keys are generated in `setUpBeforeClass`, and `getenv()`, `$_COOKIE` and the current translator are restored in `tearDown`. PHPUnit runs with strict warnings/risky checks enabled and must pass with `--order-by=random`. There are no code comments or docblocks in tests — PHPUnit attributes (`#[DataProvider]`, `#[CoversClass]`, `#[Test]`) are used instead.

Intentionally not covered by unit tests (verified manually or by their own helper scripts): repositories and SQL-mixed logic (`EmailVerificationRepository`, pack card draw in `PackRepository`), `CardArtwork` with its fixed production paths, `BotCommandHandler`/`BotPointsService` (depend on final repositories), controllers and frontend.

## Verification

There is no configured linter or static analysis. Before committing:

1. Run `php -l <file>` on changed files (locally or inside the container).
2. Run `docker compose exec -T php composer test` (also with `--order-by=random`); it must not require a running database.
3. Run `node --check <file>` on changed JavaScript modules.
4. Run `docker compose exec -T php composer dump-autoload` after autoload/namespace changes.
5. Run `docker compose exec -T php php bin/check-lang.php` after changing visible texts.
6. After a schema change run `docker compose down -v && docker compose up --build -d` and inspect the structure with `docker compose exec db psql`.
7. Manually test the touched routes at https://localhost:8080 (plain HTTP on http://localhost:8081 redirects).

## Development guidelines

- One branch per feature; small, logical commits (Conventional Commits).
- New backend logic (services, router, translations, formatters, validation, message rendering) needs positive and negative unit tests in the same commit.
- Never commit secrets — configuration lives only in `.env`.
- `.env` and `.git` are excluded from the Docker build context by `.dockerignore`; the one-shot `composer` service receives no application secrets.
- Layout is mobile-first with `rem` breakpoints at `40rem`, `45rem`, `48rem` and `64rem`; pages must not scroll horizontally from `320px`, wide tables scroll inside their wrapper, touch targets are at least `44px`, and edge-sticky elements respect `env(safe-area-inset-*)`.
- AI agent rules and code conventions: [`AGENTS.md`](AGENTS.md).

## WCAG report

- **Test date:** 2026-12-23, 19:55 (GMT+1)
- **Tool:** Lighthouse 13.6.0 in Chrome DevTools (Chromium 159.0.0.0), desktop emulation
- **Page:** https://tidal-vanquish-onboard.ngrok-free.dev/profile
- **Accessibility score:** 100/100

### Results

| View | Device | Score | Passed audits | Manual checks | Not applicable |
|---|---|---|---|---|---|
| `/profile` | Desktop | 100 | 32 | 10/10 | 31 |

Full Lighthouse report: [docs/wcag/tidal-vanquish-onboard.ngrok-free.dev-20261223T195508.html](docs/wcag/tidal-vanquish-onboard.ngrok-free.dev-20261223T195508.html).

Lighthouse lists 10 items that cannot be fully verified automatically. All of them were checked manually and passed:

1. **Focus and navigation order** – keyboard navigation (Tab/Shift+Tab) works in a logical order, focus is visible, and the `skip-link` lets users skip the navigation.
2. **Images and icons** – card artwork has an `alt` attribute, decorative icons are hidden with `aria-hidden="true"`, and a fallback icon appears when artwork is missing.
3. **Color contrast** – text and interactive elements meet WCAG AA contrast (minimum 4.5:1) using the tokens in `public/css/style.css`.
4. **Touch targets** – buttons and controls are at least `44px` high (`--size-control-md`).
5. **Reduced motion** – `prefers-reduced-motion: reduce` disables animations and transitions, and lite mode further simplifies the interface.
6. **ARIA live regions** – messages and search results are announced through `role="status"` and `aria-live="polite"`.
7. **Escape in menus and dialogs** – dropdown menus and the card preview dialog close with the Escape key.
8. **Document language** – `<html lang>` matches the language from the `lang` cookie, including on `/overlay`.
9. **No horizontal scrolling from 320px** – wide tables and lists scroll inside their own `overflow-x: auto` containers, and grids use `minmax(0, 1fr)` with `overflow-wrap: anywhere`.
10. **Forms and error messages** – fields have labels, validation messages are clear in the active language, and they are announced to assistive technologies.

### How to generate a Lighthouse report

- **From DevTools:** click ⋮ (top right of the report) → **Save report…** → choose **HTML** (standalone file) or **JSON**.
- **From the command line**:
  ```bash
  npx lighthouse "https://tidal-vanquish-onboard.ngrok-free.dev/profile" --output=html,json --output-path=docs/wcag/
  ```
- **From axe DevTools**: Scan → Export → JSON; **from WAVE**: download report HTML.

### Deployment links

- Tested deployment: https://tidal-vanquish-onboard.ngrok-free.dev/profile
- Local: https://localhost:8080 (HTTPS, `APP_PORT`); HTTP on http://localhost:8081 returns 301 to HTTPS.

## Authors

- Gabriela Pater — author. Scope: backend (PHP router, controllers, repositories, services, models, session and authentication), PostgreSQL schema and migrations, frontend (views, CSS, JavaScript modules), Docker Compose setup, Kick OAuth and bot integration, unit tests, and documentation.
