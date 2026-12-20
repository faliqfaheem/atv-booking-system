# ATV Booking System

**Live demo:** https://atv-booking-system.onrender.com (free hosting: the first load after a quiet period can take ~30–50 seconds)

**Try the admin panel:** https://atv-booking-system.onrender.com/admin/login with email `demo@atvbooking.test` and password `demo-viewer`. It's a read-only demo account: you can open every page, but changes aren't saved and customer details are masked.

An online booking system for an ATV adventure park in Rinching, Semenyih, built with **Laravel 13** and **PostgreSQL**.

Customers pick a ride package, date, time slot and number of riders, pay online (demo payment), and get a booking reference. Park staff manage bookings and packages in an admin panel.

## Features

**Customer side**
- Ride packages with price per rider, duration, difficulty and rider limit
- Live slot availability: each time slot has a fixed number of ATVs, and the form shows how many are left
- Overbooking protection: a lock plus a database transaction make sure two people can't book the last ATVs at the same time
- Unpaid bookings hold their ATVs for 30 minutes, then expire and release them automatically
- Slots that have already departed are shown as closed, and payment re-checks capacity and departure time
- Demo payment step (FPX, card, e-wallet) that records a transaction reference
- "My Booking" lookup by reference + email, printable confirmation, self-cancellation (paid bookings are marked for refund)

**Admin panel** (`/admin`)
- Dashboard: today's rides, riders per slot, upcoming bookings, monthly revenue
- Bookings: search by reference, name, email or phone; filter by status, package or date; update booking and payment status
- Packages: create, edit, hide or delete (packages that have bookings are hidden instead of deleted)
- Login rate limiting and an admin-only middleware
- Read-only demo account for visitors: write requests are blocked, customer names, emails and phone numbers are masked, and search is limited to booking references

**Quality**
- Feature tests for the booking flow, overbooking, slot expiry, access control and admin actions
- Server-side validation on every form, CSRF protection, and throttling on public forms

## Tech stack

Laravel 13 · PHP 8.3 · PostgreSQL (SQLite for local development) · Blade templates · plain CSS and vanilla JavaScript (no build step) · Docker for deployment

## Run it locally with Laravel Herd

1. Copy the `atv-booking-system` folder into your Herd folder (`C:\Users\<you>\Herd`). Herd serves it at `http://atv-booking-system.test`.
2. Open a terminal in that folder and run:

```bash
composer install
copy .env.example .env        # macOS/Linux: cp .env.example .env
php artisan key:generate
php artisan migrate --seed
```

When `migrate` asks whether to create the SQLite database, answer **yes**.

3. Open http://atv-booking-system.test

Admin login: http://atv-booking-system.test/admin/login, with email `admin@atvbooking.test` and password `password`. These defaults are for local use only. In production the seeder refuses to create an admin unless you set `ADMIN_EMAIL` and a strong `ADMIN_PASSWORD` (10+ characters).

`composer install` creates a `composer.lock` file. Commit it, so the deployed app uses exactly the same versions.

To use PostgreSQL locally instead, set `DB_CONNECTION=pgsql` and `DB_URL=...` in `.env`.

Run the tests with:

```bash
php artisan test
```

## Put it online (free): Render + Neon

1. **Database:** create a free project on [Neon](https://neon.tech) named `atv-booking-system` and copy the connection string. It looks like `postgresql://...neon.tech/neondb?sslmode=require`.
2. **Code:** push this folder to a GitHub repository.
3. **App:** on [Render](https://render.com), choose **New → Blueprint**, then select your repository. Render reads `render.yaml` and asks you for these values:
   - `APP_KEY`: run `php artisan key:generate --show` and paste the output
   - `APP_URL`: your Render URL, e.g. `https://atv-booking-system.onrender.com`
   - `DB_URL`: the Neon connection string
   - `ADMIN_EMAIL` / `ADMIN_PASSWORD`: your admin login (use a strong password)
   - Optional: `DEMO_ADMIN_ENABLED=false` removes the public read-only demo login (on by default; `DEMO_ADMIN_EMAIL` / `DEMO_ADMIN_PASSWORD` change it)
4. Deploy. On startup the container runs the migrations. If the tables are empty, it also creates the four sample packages and your admin account. Later restarts never overwrite changes you make in the admin panel.

On Render's free plan, the app goes to sleep after a period of no visits. The first visit after that takes about 30–50 seconds to load.

## Configuration

`config/atv.php` sets the number of ATVs per slot, the daily time slots, how far ahead customers can book, the payment hold time, the payment methods and the park's contact details.

## Note

The payment step is a simulation for portfolio purposes. No real payment gateway is connected.
