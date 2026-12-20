# ATV Booking System

Portfolio project: an online booking system for an ATV adventure park in Rinching, Semenyih (Malaysia).
Live site: https://atv-booking-system.onrender.com

## Stack
- Laravel 13, PHP 8.3+ (Herd on Windows uses PHP 8.4, which is fine)
- PostgreSQL on Neon in production; SQLite for local development
- Blade templates + plain CSS + vanilla JS, served straight from `public/`. **No Vite/npm build step**, so keep it that way
- Docker image (`Dockerfile`, `docker/entrypoint.sh`) deployed to Render (free plan, Singapore)

## Run locally (Windows + Laravel Herd)
The project lives in `C:\Users\User\Herd\atv-booking-system`, so Herd serves it at http://atv-booking-system.test
```
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate --seed      # say yes to creating the SQLite database
```
Local admin login: `admin@atvbooking.test` / `password` (local only).
Tests: `php artisan test` (40 feature tests; they must stay green on SQLite and PostgreSQL).
`FrontEndTest` guards the front-end rules below (security headers, split stylesheets, skip link, no inline handlers,
errors linked to fields, admin login rate limit).

## Front-end structure
- CSS is split into plain files under `public/css/`: `base/` (`tokens.css` = design tokens, `base.css`), `layout/`,
  `components/` (buttons, forms, cards, feedback, tables, dialog, progress-steps), `pages/`, `admin/`, then
  `utilities.css` and `print.css`. No `@import`: `partials/stylesheets.blade.php` links them in cascade order with a
  `?v=<mtime>` cache-buster. A view adds page/layout-specific sheets by passing `$sheets`, which go before utilities.
- JS: `public/js/app.js` (site-wide, deferred, via `partials/scripts.blade.php`) and `public/js/booking-form.js`.
  JS is progressive enhancement only, so pages must work without it. No inline `on*=` handlers.
- Blade components in `resources/views/components/`: `alert`, `flash`, `icon`, `progress-steps`, `summary-line`,
  `form/field`, `form/error`, `booking/status-badges`.
- Validation lives in Form Requests: `StoreBookingRequest`, `Admin/PackageRequest`.
- `App\Http\Middleware\SecurityHeaders` (registered in `bootstrap/app.php`) sets nosniff, `X-Frame-Options: DENY`,
  `Referrer-Policy` and `Permissions-Policy` on every web response. Admin login is rate-limited per IP.

## How it works
- Guest booking only (no customer accounts, on purpose). Customers find bookings with reference + email at `/my-booking`.
  The session key `my_bookings` controls who may view, pay for or cancel a booking.
- Each time slot (`config/atv.php` → `time_slots`) has `units_per_slot` ATVs (10), one per rider.
- `App\Services\Availability` works out the free ATVs per slot. `withSlotLock()` wraps capacity checks + writes
  in a cache lock and a DB transaction to stop overbooking. Departed slots are "closed".
- Unpaid `pending` bookings hold ATVs for `hold_minutes` (30), then `Booking::expireStaleHolds()` marks them `expired`.
- Payment is a **mock** (`PaymentController`): it re-checks hold, start time and capacity, records a `payments` row
  and confirms the booking. After payment, `booking/show` shows a one-time "Booking confirmed" `<dialog>` (session flash `just_paid`).
- Admin panel at `/admin` (users with `is_admin`): dashboard, bookings search/filter/status, packages CRUD
  (packages that have bookings are hidden, not deleted). Re-activating a booking checks capacity with `capacityLeft()`.
- Public read-only demo admin (`users.is_demo`, config `atv.demo_admin`, default `demo@atvbooking.test` / `demo-viewer`,
  shown on the login page and README). `BlockDemoWrites` bounces every non-GET admin request except logout; admin views
  get `$isDemo` (view composer in `AppServiceProvider`) and show `maskedName/Email/Phone()` and hide notes; demo search is
  reference-only. Any new admin view showing customer data must mask it for `$isDemo`.
- Seeder: creates packages only if the table is empty, the admin from `ADMIN_EMAIL`/`ADMIN_PASSWORD`
  (refuses weak passwords in production), and the demo admin (removed when `DEMO_ADMIN_ENABLED=false`).
  It runs on every deploy, so it must stay idempotent.

## Design system (keep consistent)
"Night ride" look. All colours, fonts and radii live in `public/css/base/tokens.css` (the only place they're defined).
Palette: black `#000000`, charcoal `#5a5653`, warm grey `#948f8a`, oxblood `#5c0e0d` (primary fills), cream `#eae8df` (text),
surround `#302f2e`. Dark is the default (public site); admin pages put `.theme-light` on `<body>`, while `.sidebar`,
`.summary-card` and `.ticket-head` always stay dark. Use the semantic tokens (`--bg`, `--surface`, `--text`, `--red`, …),
not raw hex. Fonts: Chakra Petch (display/headings) + Barlow (body). Chamfered corners via `--cut`.
Rules: sentence case, no all-caps labels, WCAG AA contrast, focus outlines visible, touch targets ≥ 44px.
Hero photo: Unsplash (Manny Moreno), loaded from images.unsplash.com, and the credit must stay.

## Deploying
- Code: GitHub `faliqfaheem/atv-booking-system` (branch `main`).
- Render service `atv-booking-system`. **Auto-deploy does not fire** (Render's GitHub app isn't connected), so after pushing,
  click "Manual Deploy" in the Render dashboard, or connect GitHub in Render settings.
- Env vars are set on Render (APP_KEY, DB_URL, ADMIN_EMAIL, ADMIN_PASSWORD, etc.). Never commit `.env` or secrets.
- Neon: use the **direct** host in `DB_URL`, not the `-pooler` host. Migrations fail through the pooler.
- `composer.lock` is committed so builds are reproducible; commit it again whenever dependencies change.
