# BarengKampus: Campus Ride-Sharing (Design)

Date: 2026-12-11
Status: draft, awaiting approval
Campus: BINUS University, Alam Sutera campus (Jl. Jalur Sutera Barat Kav. 21, Tangerang)
Builder: Claude builds the whole app end to end; the team reviews and presents it.

## 1. Intent

A web app where students who commute to the same campus share motorbike or car rides and split fuel cost. Built as a university group project (3–5 students). Assignment rules:

- Laravel framework + MySQL database (required).
- Topic approved by lecturer.
- Must be hosted online and presented at the last meeting.

Why this topic: congestion at campus gates, full parking lots, and daily ojol (ride-hailing motorbike) costs for students without a vehicle. Existing campus nebeng apps (Telkom NebengDong, Petra Nunut, UMSurabaya BEPO) are Android-only prototypes with no safety features and no impact data. BarengKampus is web-based, verifies students, has a women-only option, and measures its impact.

SDG targets:

- **11.2**: safe, affordable, sustainable transport.
- **13.2**: lower transport emissions (CO₂ dashboard).
- **5**: safe mobility for women (women-only rides).
- **3.6**: road safety (verified drivers, ratings, reports).

## 2. Goals

1. A verified student can offer a ride to or from campus, or find and request one near their home.
2. Matching uses real distance between map pins (Haversine), not just area names.
3. Safety: campus-email verification, admin-verified drivers, women-only rides, ratings, reports and blocks.
4. Impact is visible: km shared, CO₂ saved, rupiah saved, faculty leaderboard.
5. Every teammate can explain the code at the presentation.

## 3. Non-goals

- Live GPS tracking during a trip.
- In-app payment. Fuel contribution is paid outside the app (cash or transfer).
- Road-route matching (OSRM or similar).
- Native mobile app. The site is responsive and works in a phone browser.
- Multi-campus support. One campus per deployment.

## 4. Anti-goals (failure even if it works)

- It looks like a commercial ojek service. Drivers only split fuel and never charge a fare. Fuel contribution is capped (see §8).
- Unverified strangers can ride with students.
- The codebase is too clever for the team to explain. No SPA, no custom JS framework, no unnecessary packages.
- Sensitive data (student ID photo, SIM, STNK, phone number) is exposed publicly.

## 5. Constraints

- Laravel (latest stable), PHP 8.3+, MySQL 8.
- Frontend: Blade + Tailwind CSS (chosen by the team; Blade was taught in class). Alpine.js only for small interactions. Leaflet + OpenStreetMap tiles for maps (free, no API key).
- Charts: Chart.js.
- Must run on cheap hosting (shared hosting or a small VPS).
- Local machine: PHP 8.5 installed. Composer and MySQL need to be installed (Homebrew).
- Project location: `~/Documents/PROJECT/barengkampus`.

## 6. Approaches considered

| Approach | Tradeoff | Decision |
|---|---|---|
| A. Zones only (admin-defined areas, filter by zone + time) | Simplest SQL, but rough matching and fake km for CO₂ | Rejected |
| **B. Map pins + distance** (Haversine radius search; campus is always one end) | One SQL formula; real km for CO₂; strong demo | **Chosen by the team** |
| C. Full road-route matching (OSRM) | Most accurate; external service, complex geometry | Rejected (too big for a semester) |

Key simplification: **one end of every ride is always campus**. A ride has a `direction` (`to_campus` / `from_campus`) and one off-campus pin. Matching compares only the off-campus pins.

Frontend approaches (Blade, Livewire, Inertia+React): team picked **Blade + Tailwind**.

## 7. Users and roles

| Role | Can do |
|---|---|
| Guest | See landing page + public impact stats. Register. |
| Student (passenger) | Verified campus email. Search rides, request seats, cancel, rate, report. Apply to become a driver. |
| Driver | A student whose driver application is approved. Everything a passenger can do, plus add vehicles, offer one-off and recurring rides, accept/reject requests, start/complete trips. |
| Admin | Verify driver applications (SIM, student ID) and each vehicle (STNK). Handle reports, suspend users. Manage faculties. See analytics. |

One `users` table with a `role` column (`student`, `admin`). Driver status lives in `driver_profiles.status`, so a student becomes a driver without changing role.

## 8. Core flows

### 8.1 Register and verify
1. Register with name, campus email, password, faculty, gender, phone, student ID (NIM).
2. Email must end with the campus domain (`CAMPUS_EMAIL_DOMAIN` in `.env`). Laravel email verification must be done before using rides.
3. Gender is self-declared at registration and cannot be edited by the user afterwards (admin only). Used for women-only rides.

### 8.2 Become a driver
1. Student uploads SIM photo and student ID card photo, and adds a first vehicle (type `motor`/`car`, plate, brand/model, color, seats, STNK photo).
2. Admin reviews and approves/rejects the driver and the vehicle with a note. Every vehicle added later is also reviewed (its STNK) before it can be used in a ride. Uploaded files are stored on the private disk and served only to the owner and admins.

### 8.3 Offer a ride
Driver fills: direction, off-campus pin (Leaflet, click to drop), area label (free text, e.g. "Margonda"), departure time, vehicle, seats offered (motor = 1, car ≤ vehicle seats − 1), women-only flag (only female drivers can set it), fuel contribution per seat, note.

- `distance_km` to campus is computed on save (Haversine from pin to `CAMPUS_LAT/LNG`).
- Suggested fuel contribution = `distance_km × rate` (motor Rp 500/km, car Rp 1,000/km, per seat). The driver can lower it but not exceed it. This keeps the app a non-commercial carpool.

### 8.4 Recurring rides
Driver creates a schedule: days of week, time, same fields as a ride, active date range. A daily scheduled command generates `rides` rows 7 days ahead from active schedules. It is idempotent (unique key on `schedule_id + departure_at`).

### 8.5 Search and request
1. Passenger chooses direction, drops a pin (or uses saved home pin), date, time.
2. Results are rides with the same direction, status `open`, free seats > 0, departure within ±30 min of the chosen time, pin within 2 km. Women-only rides are hidden from non-female users. Rides by blocked users are hidden both ways. Sorted by distance.
3. Map shows the passenger pin, the 2 km circle and the ride pins. A list sits below.
4. Passenger requests a seat with an optional note. The request stores the passenger's pin as the pickup point (to_campus) or drop-off point (from_campus). The driver detours to it (it is within 2 km of the ride pin). One active request per passenger per ride.

### 8.6 Request and trip lifecycle
Ride status: `open → full → in_progress → completed`, or `cancelled`.
Request status: `pending → accepted | rejected`; `pending|accepted → cancelled` (by passenger, or cascaded when the driver cancels the ride).

- Accepting fills a seat. When no seats remain the ride becomes `full`. A cancellation reopens the seat.
- Driver can only accept up to `seats_offered`. Use a DB transaction with row lock to prevent overbooking.
- Driver presses **Start** near departure time, then **Complete**. On complete, a `trips` row is written per accepted passenger with `distance_km` (passenger pin to campus), `co2_saved_kg`, `money_saved_rp`.
- Contact: driver and accepted passengers see each other's WhatsApp number (link `wa.me/…`) only after acceptance.

### 8.7 Rate, report, block
- After completion, each side rates the other 1–5 with an optional comment (one review per trip per direction).
- Any user can report another (reason + text). Admin reviews: dismiss, warn, or suspend. Suspended users cannot log in.
- Any user can block another. Blocked pairs never see each other's rides.

### 8.8 Notifications
Laravel database notifications shown in a bell menu: new request, accepted/rejected, ride cancelled, driver application decision. No email beyond verification.

## 9. Impact math

Per completed passenger trip:

- `co2_saved_kg = distance_km × factor`, factor motor 0.10 kg/km, car 0.20 kg/km (approximate emission of the solo trip the passenger avoided; values in config and cited in the report).
- `money_saved_rp = estimated_ojol_fare − fuel_contribution`, where `estimated_ojol_fare = 10,000 + 2,500 × distance_km` (config).

Dashboard (public + personal):

- Totals: trips, km shared, CO₂ saved, rupiah saved.
- Line chart per week.
- Faculty leaderboard by CO₂ saved.
- Personal: my trips, my CO₂, my rating.

## 10. Data model (MySQL)

```
users            id, name, email, password, nim, faculty_id, gender(male|female),
                 phone, role(student|admin), home_lat, home_lng, suspended_at,
                 email_verified_at, timestamps
faculties        id, name
driver_profiles  id, user_id(unique), sim_path, ktm_path,
                 status(pending|approved|rejected), admin_note, reviewed_at
vehicles         id, user_id, type(motor|car), plate, model, color, seats,
                 stnk_path, status(pending|approved|rejected), admin_note
ride_schedules   id, driver_id, vehicle_id, direction, lat, lng, area_label,
                 days(json), time, seats_offered, women_only, fuel_per_seat,
                 starts_on, ends_on, active
rides            id, driver_id, vehicle_id, schedule_id(nullable), direction,
                 lat, lng, area_label, distance_km, departure_at, seats_offered,
                 women_only, fuel_per_seat, note,
                 status(open|full|in_progress|completed|cancelled)
                 unique(schedule_id, departure_at)
ride_requests    id, ride_id, passenger_id, lat, lng, distance_km, note,
                 status(pending|accepted|rejected|cancelled)
trips            id, ride_id, passenger_id, distance_km, co2_saved_kg,
                 money_saved_rp, completed_at
reviews          id, trip_id, reviewer_id, reviewee_id, rating, comment
                 unique(trip_id, reviewer_id)
reports          id, reporter_id, reported_id, ride_id(nullable), reason, body,
                 status(open|dismissed|actioned), admin_note
blocks           blocker_id, blocked_id (composite PK)
notifications    (Laravel default)
```

Campus is config, not a table: `CAMPUS_NAME`, `CAMPUS_LAT`, `CAMPUS_LNG`, `CAMPUS_EMAIL_DOMAIN` in `.env`.

Defaults: `CAMPUS_NAME="BINUS University Alam Sutera"`, `CAMPUS_LAT=-6.2236284`, `CAMPUS_LNG=106.6492196` (OpenStreetMap), `CAMPUS_EMAIL_DOMAIN=binus.ac.id` (format `firstname.lastname@binus.ac.id`).

Status values are PHP backed enums. Ride status changes go through one model method per transition so the rules live in one place.

## 11. Pages

Public: landing (pitch + live impact numbers), login, register, verify email.
Student: dashboard, find ride (map + list), ride detail, my requests, my trips, profile (home pin, phone), become-a-driver form, notifications, report form.
Driver: my rides, offer ride, recurring schedules, vehicles, ride detail with request queue.
Admin: overview stats, driver applications, reports, users, faculties.

## 12. Security and privacy

- Laravel policies on every ride/request/review action.
- Document uploads on the private disk; streamed through an authorized route.
- Phone numbers shown only between accepted parties.
- Rate limit login, register, and request creation.
- Validation at form requests; mass-assignment protected.

## 13. Demo seed data

Seeder with the campus config, BINUS schools as faculties (School of Computer Science, School of Information Systems, BINUS Business School, School of Design, Faculty of Engineering, Faculty of Humanities), ~30 students (mixed gender), ~8 approved drivers, rides from real neighborhoods around Alam Sutera (Alam Sutera, Serpong, BSD City, Gading Serpong, Karawaci, Graha Raya, Ciledug, Bintaro, Kebon Jeruk, Puri Indah), a few completed trips with reviews so the dashboard has numbers on day one. Demo accounts `admin@binus.ac.id`, `driver@binus.ac.id`, `passenger@binus.ac.id`, all pre-verified, password `password`.

Email delivery: if binus.ac.id filters mail from the host, the demo still works through the pre-verified seeded accounts. Locally, mail goes to the log driver.

## 14. Hosting

Builder's call at deploy time. Requirement: PHP 8.3+, MySQL, HTTPS, cron for the scheduler (recurring rides), writable private storage.

## 15. Build order

No deadline was given, so the full scope is built. Order puts cuttable features last: (1) auth + campus email + roles, (2) driver and vehicle verification, (3) offer ride + map, (4) search + request + lifecycle + overbooking guard, (5) trips + impact dashboard, (6) ratings, (7) reports + blocks + suspend, (8) recurring rides, (9) notifications, (10) deploy.

## 15b. Left to the builder

- Exact page layouts and Tailwind styling.
- Package choices within Laravel's ecosystem (Breeze for auth scaffolding is expected).
- Tests: feature tests for matching query, overbooking guard, status transitions, impact math.
- Hosting provider.

## 16. Calls made by the designer (not yet confirmed by the team)

- Match radius 2 km, time window ±30 min.
- Fuel cap formula and rates (Rp 500/km motor, Rp 1,000/km car).
- CO₂ factors 0.10 / 0.20 kg/km and ojol fare estimate.
- Gender self-declared, editable only by admin.
- Contact via WhatsApp link after acceptance instead of in-app chat.
- Pickup at the passenger's own pin (driver detours ≤ 2 km). No admin-defined pickup points.
- STNK verified per vehicle, not once per driver.
- English UI (confirmed by the team).
