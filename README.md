# BarengKampus

**Campus ride-sharing for BINUS University Alam Sutera.** Live at **https://webprog.theola.dev**. Students who commute the same way share a motorbike or car seat and split the fuel. Every account is a verified campus email, drivers are checked by admins, women can ride women-only, and every shared trip records the CO₂ and money it saved.

![Landing page](docs/screenshots/landing.png)

## Table of contents

- [Why](#why)
- [Features](#features)
- [Screenshots](#screenshots)
- [Tech stack](#tech-stack)
- [Getting started](#getting-started)
- [Demo accounts](#demo-accounts)
- [Running tests](#running-tests)
- [Configuration](#configuration)
- [How it works](#how-it-works)
- [Project structure](#project-structure)
- [Deployment](#deployment)
- [Known limitations](#known-limitations)
- [License](#license)

## Why

Most students reach campus alone on a motorbike, in a car, or by ojol. That means traffic at the gate, a full parking lot, emissions, and a daily ojol bill. Many of those students live on the same streets. BarengKampus puts them in the same vehicle.

| SDG | How BarengKampus contributes |
|---|---|
| **11.2** Sustainable transport | Fewer single-rider trips, less congestion at the gate and in parking |
| **13.2** Climate action | Each completed shared trip records the CO₂ of the solo trip it replaced |
| **5** Gender equality | Women-only rides, offered by female drivers and visible only to female students |
| **3.6** Road safety | Campus-email accounts, admin-verified SIM/KTM/STNK, ratings, reports and blocks |

## Features

**Students**
- Register with an `@binus.ac.id` email, NIM, faculty, gender and WhatsApp number. Email verification is required.
- Find a ride by dropping a pin: results start within 2 km of you and leave within ±30 minutes of your time.
- Request a seat with a note. The driver's WhatsApp unlocks only after they accept.
- Rate each other after the trip, report or block a user.
- Personal dashboard with trips, CO₂ saved, money saved versus ojol, and rating.

**Drivers**
- Apply with SIM and KTM uploads. Each vehicle needs an admin-approved STNK.
- Offer a one-off ride, or a weekly recurring ride that is posted 7 days ahead automatically.
- Fuel share is capped (Rp 500/km per seat on a motorbike, Rp 1,000/km on a car), so it stays carpooling, not a taxi.
- Accept or decline requests, then start, complete or cancel the ride. Seats can never be overbooked.

**Admins**
- Review driver applications and vehicles, with private document viewing.
- Handle reports, suspend or unsuspend users (a suspended driver's rides are cancelled and passengers notified), correct gender, manage faculties.

**Everyone**
- Live updates: requests, decisions, notifications and lists refresh on their own, without reloading the page.
- Public impact page with totals, a weekly CO₂ chart and a faculty leaderboard.
- Light, mobile-friendly UI.

## Screenshots

| Find a ride | Driver's ride page (updated live) |
|---|---|
| ![Search](docs/screenshots/search.png) | ![Ride](docs/screenshots/ride-driver.png) |

| Impact |
|---|
| ![Impact](docs/screenshots/impact.png) |

## Tech stack

| Layer | Technology |
|---|---|
| Framework | Laravel 13 (PHP 8.3+) |
| Database | MySQL 8 (uses `ST_Distance_Sphere` for distance search) |
| Views | Blade, Tailwind CSS 3, Alpine.js (+ Morph plugin) |
| Auth | Laravel Breeze (session auth, email verification, password reset) |
| Maps | Leaflet with OpenStreetMap tiles |
| Charts | Chart.js |
| Build | Vite |
| Tests | PHPUnit (155 tests) |

## Getting started

### Requirements

- PHP 8.3 or newer with `pdo_mysql`, `mbstring`, `fileinfo`
- Composer 2
- Node.js 20 or newer
- MySQL 8

### Install

```bash
git clone https://github.com/talax0n/barengkampus.git
cd barengkampus

composer install
npm install
npm run build

cp .env.example .env
php artisan key:generate
```

Create two MySQL databases, `barengkampus` (app) and `barengkampus_test` (tests), and set `DB_USERNAME` / `DB_PASSWORD` in `.env`. Then:

```bash
php artisan migrate --seed
php artisan serve
```

Open http://localhost:8000.

For front-end work, run `npm run dev` in a second terminal for hot reload.

## Demo accounts

The seeder creates 30 students, 9 drivers, upcoming rides for the next 3 days and 40 completed trips. All accounts use the password **`password`**.

| Email | Role |
|---|---|
| `admin@binus.ac.id` | Admin |
| `driver@binus.ac.id` | Dinda Pratiwi, approved female driver (Serpong, motorbike) |
| `passenger@binus.ac.id` | Sinta Maharani, female passenger living in Serpong |

**Quick tour:** log in as the passenger in one browser and the driver in another (or a private window). Passenger: **Find a ride**, set the time to tomorrow 07:00, request Dinda's 06:45 ride. Driver: the request appears on the ride page within a few seconds; accept it, and the passenger's page updates with the WhatsApp button.

## Running tests

```bash
php artisan test
```

Tests run against the MySQL database `barengkampus_test` (set in `phpunit.xml`), because ride search depends on MySQL's `ST_Distance_Sphere`.

## Configuration

| Setting | Where | Default |
|---|---|---|
| Campus name, location, email domain | `.env` `CAMPUS_NAME`, `CAMPUS_LAT`, `CAMPUS_LNG`, `CAMPUS_EMAIL_DOMAIN` | BINUS University Alam Sutera, -6.2236284, 106.6492196, `binus.ac.id` |
| Match radius, time window | `config/rideshare.php` | 2 km, ±30 min |
| Fuel cap per seat | `config/rideshare.php` | Rp 500/km motorbike, Rp 1,000/km car |
| CO₂ factors | `config/rideshare.php` | 0.10 kg/km motorbike, 0.20 kg/km car |
| Ojol fare (for "money saved") | `config/rideshare.php` | Rp 10,000 + Rp 2,500/km |

## How it works

- **Matching.** Campus is always one end of a ride, so only the off-campus pin is matched. Search filters by direction, status, time window, free seats, blocks, women-only and driver standing, then sorts by distance using `ST_Distance_Sphere` (`app/Queries/RideSearch.php`).
- **Ride state machine.** `Ride` owns every transition: request, accept, reject, cancel request, start, complete, cancel. Each runs in a transaction with a row lock so two accepts can't take the last seat (`app/Models/Ride.php`).
- **Impact.** On completion, each passenger gets a `Trip` row with distance, CO₂ saved and money saved versus an ojol fare (`app/Support/Impact.php`).
- **Live updates.** Any saved or deleted model changes a version token. Open pages poll `GET /live` every 4 seconds; on change they re-fetch the page and morph the new HTML in place, keeping typed input and maps (`app/Support/LiveVersion.php`, `resources/js/live.js`).
- **Recurring rides.** `php artisan rides:generate` runs nightly at 00:10 and posts the next 7 days of each active schedule. It is idempotent.
- **Uploads.** SIM, KTM and STNK files are stored in MySQL (`documents` table) so the app also runs on hosts without a persistent disk. Only the owner and admins can open them.

## Project structure

```
app/
  Actions/            GenerateScheduledRides
  Enums/              Gender, Role, RideStatus, RequestStatus, ...
  Http/Controllers/   Ride, RideRequest, RideLifecycle, Vehicle, Impact, Admin/*, Auth/*
  Http/Middleware/    EnsureAdmin, EnsureApprovedDriver, EnsureNotSuspended
  Http/Requests/      Form validation (StoreRideRequest, StoreVehicleRequest, ...)
  Models/             User, Ride, RideRequest, Trip, Vehicle, DriverProfile, Document, ...
  Notifications/      RideRequested, RequestDecided, RideCancelled, DriverApplicationDecided
  Queries/            RideSearch
  Support/            Geo, Impact, ImpactStats, LiveVersion
database/
  migrations/  seeders/DemoSeeder.php  factories/
resources/
  views/       Blade pages and components
  js/          map.js (Leaflet), charts.js, live.js
routes/        web.php, auth.php, console.php
api/           Vercel entry points (index.php, cron.php)
tests/         Feature and Unit tests
docs/          Design spec, build plan, deployment guide, screenshots
```

## Deployment

See [docs/DEPLOY.md](docs/DEPLOY.md). Three options are prepared:

- **Any PHP host or VPS** with PHP 8.3+, MySQL 8, HTTPS and a cron entry for `php artisan schedule:run`.
- **Docker Compose** (`compose.prod.yml`): MySQL 8.4 + app + scheduler. This is how https://webprog.theola.dev runs, behind a Cloudflare Tunnel.
- **Vercel** using the community PHP runtime (`vercel.json`, `api/`), with an external MySQL 8 database and Vercel Cron for the nightly ride generation.

## Known limitations

- New sign-ups need a working mail provider to receive the verification email. The demo accounts are pre-verified.
- Live updates use polling (every 4 s), not websockets, so they work on serverless hosts. Every change triggers a refresh on all open pages, which is fine for a campus pilot but not for large scale.
- Map tiles come from the public OpenStreetMap server, which has fair-use limits.

## License

[MIT](https://opensource.org/licenses/MIT)
