# BarengKampus

Campus ride-sharing for BINUS University Alam Sutera. Students who commute the same way share a motorbike or car seat and split fuel. The app verifies students, supports women-only rides, and measures CO₂ and money saved.

Built with Laravel 13, MySQL 8, Blade, Tailwind CSS, Alpine.js, Leaflet (OpenStreetMap) and Chart.js.

## SDGs

| SDG | How |
|---|---|
| 11.2 Sustainable transport | Fewer single-rider trips to campus, less congestion at the gate and parking |
| 13.2 Climate action | Every completed shared trip records the CO₂ of the solo trip it replaced |
| 5 Gender equality | Women-only rides, offered by female drivers, visible only to female students |
| 3.6 Road safety | Campus-email accounts, admin-verified SIM/KTM/STNK, ratings, reports, blocks |

## Features

- Registration limited to `@binus.ac.id` emails, with NIM, faculty, gender and WhatsApp number.
- Driver application with SIM and KTM uploads. Each vehicle's STNK is checked by an admin.
- Offer a ride by dropping a pin. Campus is always the other end. The fuel share is capped at Rp 500/km (motorbike) or Rp 1,000/km (car) per seat.
- Recurring weekly rides, posted 7 days ahead by a nightly scheduled command.
- Search finds rides whose pin is within 2 km of yours and that leave within ±30 minutes.
- Seat requests, accept/decline, start/complete, with a row-locked guard against overbooking.
- WhatsApp contact unlocks only after a request is accepted.
- Ratings, reports, blocks, and admin moderation (suspend, gender correction, faculties).
- In-app notifications.
- Public impact page with weekly CO₂ chart and faculty leaderboard.

## Run locally

Requirements: PHP 8.3+, Composer, Node 20+, MySQL 8.

```bash
composer install
npm install && npm run build
cp .env.example .env
php artisan key:generate
# create databases barengkampus and barengkampus_test in MySQL, then:
php artisan migrate --seed
php artisan serve
```

Open http://localhost:8000.

### Demo accounts

All use the password `password`.

| Email | Role |
|---|---|
| `admin@binus.ac.id` | Admin |
| `driver@binus.ac.id` | Approved female driver (Serpong, motorbike) |
| `passenger@binus.ac.id` | Female passenger living in Serpong |

Try: log in as the passenger, open **Find a ride**, set the time to tomorrow 07:00, and request Dinda's 06:45 ride.

### Tests

```bash
php artisan test
```

Tests run against the MySQL database `barengkampus_test` because ride search uses `ST_Distance_Sphere`.

## Configuration

| Setting | Where | Default |
|---|---|---|
| Campus name, location, email domain | `.env` `CAMPUS_*` | BINUS Alam Sutera, -6.2236284, 106.6492196, `binus.ac.id` |
| Match radius, time window, fuel rates, CO₂ factors, ojol fare | `config/rideshare.php` | 2 km, 30 min, 500/1000 Rp/km, 0.10/0.20 kg/km, Rp 10,000 + 2,500/km |

## Project docs

- Design: `docs/superpowers/specs/2026-12-11-barengkampus-design.md`
- Build plan: `docs/superpowers/plans/2026-12-11-barengkampus.md`
- Deployment: `docs/DEPLOY.md`
