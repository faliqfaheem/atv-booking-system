# ATV Booking System

Portfolio project: an online booking system for an ATV adventure park in Rinching, Semenyih (Malaysia).
Live site: https://atv-booking-system.onrender.com

## Stack
- Laravel 13, PHP 8.3+ (Herd on Windows uses PHP 8.4, which is fine)
- PostgreSQL on Neon in production; SQLite for local development
- Blade templates + plain CSS (`public/css/app.css`) + vanilla JS. **No Vite/npm build step**, so keep it that way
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
Tests: `php artisan test` (27 feature tests; they must stay green on SQLite and PostgreSQL).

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
- Seeder: creates packages only if the table is empty, and the admin from `ADMIN_EMAIL`/`ADMIN_PASSWORD`
  (refuses weak passwords in production). It runs on every deploy, so it must stay idempotent.

## Design system (keep consistent)
Colors in `:root` of `app.css`: ink `#0f2a1f`, canopy `#2f5d3a`, laterite `#a83a17` (primary buttons),
hi-vis yellow `#f2c230` (CTAs on dark, selected states), paper `#f2f3ee`. Fonts: Barlow Condensed (headings) + Barlow (body).
Rules: sentence case, no all-caps labels, WCAG AA contrast, focus outlines visible, touch targets ≥ 44px.
Hero photo: Unsplash (Manny Moreno), loaded from images.unsplash.com, and the credit must stay.

## Deploying
- Code: GitHub `faliqfaheem/atv-booking-system` (branch `main`).
- Render service `atv-booking-system`. **Auto-deploy does not fire** (Render's GitHub app isn't connected), so after pushing,
  click "Manual Deploy" in the Render dashboard, or connect GitHub in Render settings.
- Env vars are set on Render (APP_KEY, DB_URL, ADMIN_EMAIL, ADMIN_PASSWORD, etc.). Never commit `.env` or secrets.
- Neon: use the **direct** host in `DB_URL`, not the `-pooler` host. Migrations fail through the pooler.
- There's no `composer.lock` yet: commit the one `composer install` creates so builds are reproducible.
