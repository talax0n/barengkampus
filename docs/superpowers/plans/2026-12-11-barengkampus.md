# BarengKampus Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** A hosted Laravel + MySQL web app where verified BINUS Alam Sutera students share rides to and from campus, matched by map-pin distance, with safety features and a CO₂/money impact dashboard.

**Architecture:** Server-rendered Laravel 13 app with Blade + Tailwind views (Breeze scaffolding). Rules for rides live on the `Ride` model as one method per state transition, wrapped in DB transactions with row locks. Matching is one MySQL query using `ST_Distance_Sphere`. Pure math (distance, fuel cap, CO₂, money) lives in two small static support classes so it is unit-testable.

**Tech Stack:** PHP 8.5 (local), Laravel 13, laravel/breeze 2.4 (Blade stack), MySQL 8.4 (Homebrew `mysql@8.4`), Tailwind (via Breeze/Vite), Alpine.js (via Breeze), Leaflet 1.9 + OpenStreetMap tiles, Chart.js 4, PHPUnit.

**Spec:** `docs/superpowers/specs/2026-12-11-barengkampus-design.md`

## Global Constraints

- Project root: `~/Documents/PROJECT/barengkampus` (already holds `docs/`).
- Laravel 13 needs PHP `^8.3`. The host must provide PHP 8.3+, MySQL 8, HTTPS, cron, writable private storage.
- Frontend is Blade + Tailwind only. Alpine.js only for small interactions. No SPA, no Livewire, no Inertia.
- UI copy in English.
- App timezone `Asia/Jakarta`.
- Campus config (`config/campus.php`, from `.env`): `CAMPUS_NAME="BINUS University Alam Sutera"`, `CAMPUS_LAT=-6.2236284`, `CAMPUS_LNG=106.6492196`, `CAMPUS_EMAIL_DOMAIN=binus.ac.id`.
- Rideshare config (`config/rideshare.php`): `match_radius_km` 2, `time_window_minutes` 30, `fuel_rate_per_km` motor 500 / car 1000 (per seat), `co2_kg_per_km` motor 0.10 / car 0.20, `ojol_base_fare` 10000, `ojol_per_km` 2500, `schedule_days_ahead` 7, `start_window_minutes` 30.
- Seats: motor rides offer exactly 1 seat; car rides offer 1..(vehicle seats − 1).
- Only female drivers can set women-only. Women-only rides are invisible to non-female users.
- Documents (SIM, KTM, STNK) on the `local` (private) disk, streamed only to owner and admins.
- Phone/WhatsApp shown only between a driver and their accepted passengers.
- Tests run against a real MySQL test database `barengkampus_test` (search uses MySQL spatial functions SQLite lacks).
- Every commit message uses Conventional Commits.

## Review Focus

1. Campus email look-alikes: `A.B@BINUS.AC.ID` must pass; `a@binus.ac.id.evil.com`, `a@notbinus.ac.id`, `a@mail.binus.ac.id` must fail. Pinned in Task 3.
2. Accepting a request when the ride is already full must fail and leave seat count unchanged, even when two accepts run back to back. Pinned in Task 7.
3. A driver requesting a seat on their own ride, or anyone requesting after departure time, must be refused. Pinned in Task 7.
4. Rides from suspended drivers, rides using a vehicle that is not approved, and past rides must never appear in search. Pinned in Task 6.
5. Pins outside valid lat/lng ranges or missing pins must fail validation instead of crashing the distance math. Pinned in Task 5.

---

## File Map

```
config/campus.php, config/rideshare.php        campus + tunable numbers
app/Enums/*.php                                 Gender, Role, VerificationStatus, VehicleType,
                                                Direction, RideStatus, RequestStatus, ReportStatus
app/Support/Geo.php                             distance math
app/Support/Impact.php                          fuel cap, CO₂, ojol fare, money saved
app/Rules/CampusEmail.php                       registration email rule
app/Exceptions/RideRuleViolation.php            thrown by Ride transitions, rendered as 422 / back()->withErrors
app/Models/{User,Faculty,DriverProfile,Vehicle,RideSchedule,Ride,RideRequest,Trip,Review,Report,Block}.php
app/Queries/RideSearch.php                      the matching query
app/Actions/GenerateScheduledRides.php          recurring ride generator
app/Http/Controllers/...                        one controller per resource (listed per task)
app/Http/Middleware/{EnsureNotSuspended,EnsureAdmin,EnsureApprovedDriver}.php
app/Policies/{RidePolicy,RideRequestPolicy}.php
app/Notifications/{RideRequested,RequestDecided,RideCancelled,DriverApplicationDecided}.php
resources/views/...                             Blade views (listed per task)
resources/js/map.js, resources/js/charts.js     Leaflet + Chart.js glue
database/migrations, factories, seeders
tests/Unit, tests/Feature
```

---

### Task 1: Toolchain, scaffold, config

**Files:**
- Create: Laravel app in `~/Documents/PROJECT/barengkampus` (keep existing `docs/`)
- Create: `config/campus.php`, `config/rideshare.php`
- Modify: `.env`, `.env.example`, `phpunit.xml`, `config/app.php` (timezone)
- Test: `tests/Feature/ConfigTest.php`

**Interfaces:**
- Produces: `config('campus.lat')`, `config('campus.lng')`, `config('campus.email_domain')`, `config('campus.name')`, every `config('rideshare.*')` key listed in Global Constraints.

- [ ] **Step 1: Install tools.** `brew install composer mysql@8.4 && brew services start mysql@8.4`. Expected: `composer --version` prints 2.x; `$(brew --prefix mysql@8.4)/bin/mysql -uroot -e 'select version()'` prints 8.4.x.
- [ ] **Step 2: Create databases.** `barengkampus` and `barengkampus_test`, utf8mb4.
- [ ] **Step 3: Scaffold.** `composer create-project laravel/laravel` into a temp dir, then move its contents into `barengkampus` beside `docs/`. `composer require laravel/breeze --dev && php artisan breeze:install blade --phpunit`. `npm install leaflet@1.9.4 chart.js@4`. Set `.env` to MySQL, `APP_TIMEZONE`/`config/app.php` timezone `Asia/Jakarta`, `MAIL_MAILER=log`, plus the four `CAMPUS_*` vars. `phpunit.xml`: `DB_CONNECTION=mysql`, `DB_DATABASE=barengkampus_test`.
- [ ] **Step 4: Write `ConfigTest`.**

```php
public function test_campus_and_rideshare_config_match_spec(): void
{
    $this->assertSame('binus.ac.id', config('campus.email_domain'));
    $this->assertSame(-6.2236284, config('campus.lat'));
    $this->assertSame(106.6492196, config('campus.lng'));
    $this->assertSame(2, config('rideshare.match_radius_km'));
    $this->assertSame(30, config('rideshare.time_window_minutes'));
    $this->assertSame(['motor' => 500, 'car' => 1000], config('rideshare.fuel_rate_per_km'));
    $this->assertSame(['motor' => 0.10, 'car' => 0.20], config('rideshare.co2_kg_per_km'));
    $this->assertSame('Asia/Jakarta', config('app.timezone'));
}
```

- [ ] **Step 5: Create both config files** (cast lat/lng with `(float)`), then run `php artisan test`. Expected: all Breeze tests + ConfigTest PASS.
- [ ] **Step 6: Commit.** `git init`, `.gitignore` from Laravel. `git commit -m "chore: scaffold Laravel 13 + Breeze Blade with campus config"`.

---

### Task 2: Domain schema, enums, models, math

**Files:**
- Create: migrations for every table in spec §10 (modify the default `users` migration), `app/Enums/*`, all models, factories for every model
- Create: `app/Support/Geo.php`, `app/Support/Impact.php`
- Test: `tests/Unit/GeoTest.php`, `tests/Unit/ImpactTest.php`, `tests/Feature/SchemaTest.php`

**Interfaces:**
- Produces enums (string-backed): `Gender{male,female}`, `Role{student,admin}`, `VerificationStatus{pending,approved,rejected}`, `VehicleType{motor,car}`, `Direction{to_campus,from_campus}`, `RideStatus{open,full,in_progress,completed,cancelled}`, `RequestStatus{pending,accepted,rejected,cancelled}`, `ReportStatus{open,dismissed,actioned}`.
- Produces `Geo::km(float $lat1, float $lng1, float $lat2, float $lng2): float` (Haversine, R = 6371.0, rounded to 2 dp) and `Geo::kmToCampus(float $lat, float $lng): float`.
- Produces `Impact::fuelCapPerSeat(VehicleType $type, float $km): int`, `Impact::co2SavedKg(VehicleType $type, float $km): float` (2 dp), `Impact::ojolFare(float $km): int`, `Impact::moneySaved(float $km, int $fuelPaid): int` (never below 0). All ints rounded with `(int) round()`.
- Produces relations: `User` hasOne `driverProfile`, hasMany `vehicles`, `ridesAsDriver` (Ride.driver_id), `rideRequests` (passenger_id), belongsTo `faculty`; `Ride` belongsTo `driver`, `vehicle`, `schedule`, hasMany `requests`, `trips`; `RideRequest` belongsTo `ride`, `passenger`; `Trip` belongsTo `ride`, `passenger`, hasMany `reviews`.
- Produces `User` helpers: `isAdmin(): bool`, `isFemale(): bool`, `isApprovedDriver(): bool`, `isSuspended(): bool`, `blockedIdsBothWays(): array<int>`.
- Columns with enums are cast to the enums. `rides.departure_at` cast to datetime. `ride_schedules.days` cast to array of ints 1..7 (ISO weekday).
- Lat/lng columns: `decimal(10,7)`. `distance_km`: `decimal(6,2)`. Indexes: `rides(status, direction, departure_at)`.

- [ ] **Step 1: Write unit tests.**

```php
// GeoTest
$this->assertEqualsWithDelta(111.19, Geo::km(0, 0, 0, 1), 0.01);
$this->assertSame(0.0, Geo::kmToCampus(-6.2236284, 106.6492196));

// ImpactTest  (10 km)
$this->assertSame(5000, Impact::fuelCapPerSeat(VehicleType::Motor, 10));
$this->assertSame(10000, Impact::fuelCapPerSeat(VehicleType::Car, 10));
$this->assertSame(1.0, Impact::co2SavedKg(VehicleType::Motor, 10));
$this->assertSame(2.0, Impact::co2SavedKg(VehicleType::Car, 10));
$this->assertSame(35000, Impact::ojolFare(10));
$this->assertSame(30000, Impact::moneySaved(10, 5000));
$this->assertSame(0, Impact::moneySaved(0.5, 999999));
```

- [ ] **Step 2: Run** `php artisan test tests/Unit`. Expected: FAIL, classes missing.
- [ ] **Step 3: Implement** enums, `Geo`, `Impact`, migrations, models with casts/relations/helpers, factories (factories default to valid, approved data near campus, `departure_at` = now + 1 day).
- [ ] **Step 4: Write `SchemaTest`.** `php artisan migrate:fresh` runs; `Ride::factory()->create()` persists with an approved driver and vehicle; inserting two rides with the same `schedule_id` + `departure_at` throws `UniqueConstraintViolationException`; inserting two reviews with the same `trip_id` + `reviewer_id` throws.
- [ ] **Step 5: Run** `php artisan test`. Expected: PASS.
- [ ] **Step 6: Commit** `feat: domain schema, enums, models, distance and impact math`.

---

### Task 3: Registration, campus email, suspension, roles

**Files:**
- Create: `app/Rules/CampusEmail.php`, `app/Http/Middleware/EnsureNotSuspended.php`, `app/Http/Middleware/EnsureAdmin.php`
- Modify: Breeze `RegisteredUserController`, `resources/views/auth/register.blade.php`, `LoginRequest`, `User` (implements `MustVerifyEmail`), `bootstrap/app.php` (middleware aliases `admin`, `not-suspended`), `routes/web.php`
- Modify: `ProfileController` + profile view (phone and home pin editable; gender and NIM read-only)
- Test: `tests/Feature/RegistrationTest.php` (extend Breeze's), `tests/Feature/SuspensionTest.php`

**Interfaces:**
- Produces middleware aliases `admin`, `not-suspended`. All app routes use `['auth', 'verified', 'not-suspended']`; admin routes add `admin` and live under `/admin` with names `admin.*`.
- Produces `new CampusEmail()` validation rule: email ends with `'@' . config('campus.email_domain')`, case-insensitive, nothing after the domain.

- [ ] **Step 1: Write failing tests.**

```php
public function test_registers_with_binus_email(): void  // name, email a.b@BINUS.AC.ID, nim, faculty_id, gender female, phone, password
{ /* post('/register', ...) */ $this->assertAuthenticated(); $this->assertSame('a.b@binus.ac.id', User::first()->email); }

#[DataProvider('badEmails')]
public function test_rejects_non_campus_email(string $email): void
{ $this->post('/register', [...valid, 'email' => $email])->assertSessionHasErrors('email'); }
public static function badEmails(): array
{ return [['a@gmail.com'], ['a@binus.ac.id.evil.com'], ['a@notbinus.ac.id'], ['a@mail.binus.ac.id']]; }

public function test_unverified_user_cannot_open_find_ride(): void
{ $this->actingAs(User::factory()->unverified()->create())->get('/rides/search')->assertRedirect('/verify-email'); }

// SuspensionTest
public function test_suspended_user_cannot_log_in(): void  // login attempt → assertSessionHasErrors('email'), assertGuest()
public function test_suspended_user_is_logged_out_on_next_request(): void  // actingAs suspended → get('/dashboard') redirects to /login
public function test_student_cannot_open_admin(): void  // get('/admin') → 403
public function test_user_cannot_change_own_gender(): void  // patch('/profile', ['gender' => 'female', ...]) leaves gender male
public function test_register_is_rate_limited(): void  // 6th POST /register within a minute from same IP → 429
```

- [ ] **Step 2: Run** `php artisan test --filter='Registration|Suspension'`. Expected: FAIL.
- [ ] **Step 3: Implement.** Lowercase email before validation. `throttle:5,1` on `POST /register` (Breeze already throttles login). Registration form adds NIM, faculty select, gender radio, phone. `/rides/search` route can be a placeholder view until Task 6.
- [ ] **Step 4: Run tests.** Expected: PASS.
- [ ] **Step 5: Commit** `feat: campus-email registration, suspension and admin gate`.

---

### Task 4: Driver application and vehicle verification

**Files:**
- Create: `app/Http/Controllers/DriverApplicationController.php`, `VehicleController.php`, `DocumentController.php`, `Admin/DriverReviewController.php`, `Admin/VehicleReviewController.php`, `app/Http/Middleware/EnsureApprovedDriver.php`, `app/Notifications/DriverApplicationDecided.php`
- Create views: `driver/apply.blade.php`, `vehicles/index.blade.php`, `vehicles/create.blade.php`, `admin/drivers/index.blade.php`, `admin/vehicles/index.blade.php`
- Test: `tests/Feature/DriverApplicationTest.php`

**Interfaces:**
- Produces middleware alias `driver` (approved driver profile required).
- Produces `Vehicle::scopeApproved($q)`.
- Produces routes: `GET/POST /driver/apply`, `GET/POST /vehicles`, `GET /documents/{type}/{id}` (`type` ∈ sim, ktm, stnk), `GET /admin/drivers`, `POST /admin/drivers/{profile}/decide`, `GET /admin/vehicles`, `POST /admin/vehicles/{vehicle}/decide` (body: `decision` approved|rejected, `admin_note`).
- Uploads: images or PDF, max 4 MB, stored with `Storage::disk('local')->putFile('documents', ...)`.

- [ ] **Step 1: Write failing tests.**

```php
test_student_applies_with_sim_ktm_and_first_vehicle()   // Storage::fake('local'); profile pending, vehicle pending, 3 files stored
test_admin_approves_driver_and_vehicle()                // statuses approved, reviewed_at set, DriverApplicationDecided sent
test_owner_and_admin_can_view_document_others_get_403() // owner 200, admin 200, other student 403
test_pending_driver_cannot_open_offer_ride()            // get('/rides/create') → 403
test_motor_vehicle_seats_forced_to_2_and_car_max_8()    // motor stored seats = 2; car seats 9 → error
test_vehicle_added_later_starts_pending()               // approved driver adds 2nd vehicle → pending
```

- [ ] **Step 2: Run** `php artisan test --filter=DriverApplication`. Expected: FAIL.
- [ ] **Step 3: Implement** controllers, views, `driver` middleware, notification (database channel only).
- [ ] **Step 4: Run tests.** Expected: PASS.
- [ ] **Step 5: Commit** `feat: driver application, per-vehicle STNK review, private documents`.

---

### Task 5: Offer a ride (map pin)

**Files:**
- Create: `app/Http/Controllers/RideController.php` (create, store, show, index = "my rides"), `app/Http/Requests/StoreRideRequest.php`, `app/Policies/RidePolicy.php`
- Create views: `rides/create.blade.php`, `rides/show.blade.php`, `rides/mine.blade.php`, component `components/pin-map.blade.php`
- Create: `resources/js/map.js` (Leaflet init, click to drop pin into hidden `lat`/`lng` inputs, campus marker, optional radius circle and ride markers from a `data-` JSON attribute)
- Test: `tests/Feature/OfferRideTest.php`

**Interfaces:**
- Consumes: `Geo::kmToCampus`, `Impact::fuelCapPerSeat`, `Vehicle::scopeApproved`, middleware `driver`.
- Produces: `Ride` rows with `distance_km` set on create. Routes `GET /rides/create`, `POST /rides`, `GET /rides/{ride}`, `GET /my/rides`.
- Produces Blade component `<x-pin-map name="pin" :lat :lng :readonly :circle-km :markers />`, reused by Tasks 6 and 10.

- [ ] **Step 1: Write failing tests.** Fixed pin 10 km away for exact numbers: use factory helper `pinKmFromCampus(10)` that returns a lat/lng due north.

```php
test_driver_offers_ride_and_distance_is_computed()   // distance_km ≈ 10.00 (delta 0.05), status open
test_fuel_above_cap_is_rejected()                     // motor, 10 km, fuel 5001 → error fuel_per_seat; 5000 OK
test_motor_ride_must_offer_exactly_one_seat()          // seats 2 → error
test_car_seats_capped_by_vehicle_minus_driver()        // 5-seat car, seats 5 → error, 4 OK
test_only_female_driver_can_set_women_only()           // male + women_only → error
test_unapproved_vehicle_rejected()                     // pending vehicle_id → error
test_departure_in_past_rejected()
#[DataProvider] test_invalid_pin_rejected($lat,$lng)   // [null,null], [91,106], [-6,181], ['abc','x']
test_other_driver_vehicle_rejected()                   // vehicle_id owned by someone else → error
```

- [ ] **Step 2: Run** `php artisan test --filter=OfferRide`. Expected: FAIL.
- [ ] **Step 3: Implement.** Validation: `lat` numeric between -90 and 90, `lng` between -180 and 180, `area_label` max 60, `departure_at` after now. Fuel cap computed from the pin, not trusted from the form. Show page lists requests (empty until Task 7).
- [ ] **Step 4: Run tests.** Expected: PASS. Then `npm run build` succeeds and, in a browser, clicking the map on `/rides/create` fills the hidden inputs.
- [ ] **Step 5: Commit** `feat: offer ride with map pin, distance and fuel cap`.

---

### Task 6: Search rides

**Files:**
- Create: `app/Queries/RideSearch.php`, `app/Http/Controllers/RideSearchController.php`, view `rides/search.blade.php`
- Test: `tests/Feature/RideSearchTest.php`

**Interfaces:**
- Consumes: `User::blockedIdsBothWays()`, `User::isFemale()`.
- Produces `RideSearch::for(User $passenger, Direction $direction, float $lat, float $lng, CarbonInterface $at): Collection<Ride>`. Each returned ride has attribute `pickup_km` (float, 2 dp). Ordered by `pickup_km` asc.
- Produces `Ride::seatsLeft(): int` (seats_offered − accepted requests).
- Route `GET /rides/search?direction=&lat=&lng=&at=` (defaults: passenger's home pin, now).

Filter rules (all must hold): same direction; status `open`; `departure_at` within ±`time_window_minutes` of `$at` and after now; `ST_Distance_Sphere(POINT(lng,lat), POINT(?,?)) <= match_radius_km * 1000`; driver not suspended; vehicle approved; driver is not the passenger; driver not in passenger's `blockedIdsBothWays()`; `women_only = false` unless passenger is female; `seatsLeft() > 0`.

- [ ] **Step 1: Write failing tests.** One passenger pin P; build rides relative to it.

```php
test_finds_ride_within_radius_and_window()            // ride 1.5 km away, +20 min → found, pickup_km ≈ 1.5
test_excludes_ride_beyond_radius()                    // 2.5 km → not found
test_excludes_ride_outside_time_window()              // +45 min → not found
test_excludes_other_direction()
test_excludes_full_cancelled_and_past_rides()
test_excludes_suspended_driver_and_unapproved_vehicle()
test_excludes_own_rides()
test_excludes_blocked_both_ways()
test_women_only_hidden_from_male_visible_to_female()
test_sorted_by_pickup_distance()                      // 1.8 km, 0.4 km, 1.0 km → [0.4, 1.0, 1.8]
test_search_page_renders_map_and_list()               // get('/rides/search?...') 200, sees area_label
```

- [ ] **Step 2: Run** `php artisan test --filter=RideSearch`. Expected: FAIL.
- [ ] **Step 3: Implement** the query (`selectRaw` for `pickup_km`, `whereRaw` for distance, `withCount` accepted requests for seats). Page: direction toggle, pin map with 2 km circle and ride markers, list below with driver name, rating, time, seats left, fuel, women-only badge.
- [ ] **Step 4: Run tests.** Expected: PASS.
- [ ] **Step 5: Commit** `feat: ride search by pin distance and time window`.

---

### Task 7: Requests and ride lifecycle

**Files:**
- Create: `app/Exceptions/RideRuleViolation.php`, `app/Http/Controllers/RideRequestController.php`, `app/Http/Controllers/RideLifecycleController.php`, `app/Policies/RideRequestPolicy.php`, view `requests/mine.blade.php`
- Modify: `app/Models/Ride.php`, `rides/show.blade.php` (request queue, start/complete/cancel buttons, WhatsApp links)
- Test: `tests/Feature/RideLifecycleTest.php`

**Interfaces:**
- Produces on `Ride` (each in `DB::transaction` with `lockForUpdate()` on the ride row; each throws `RideRuleViolation` with a user-facing message on any broken rule):
  - `requestSeat(User $passenger, float $lat, float $lng, ?string $note): RideRequest`
  - `accept(RideRequest $request): void` (sets ride `full` when `seatsLeft()` hits 0)
  - `reject(RideRequest $request): void`
  - `cancelRequest(RideRequest $request): void` (passenger; reopens `full` → `open`)
  - `cancel(): void` (driver; cascades pending/accepted requests to `cancelled`)
  - `start(): void` (from `open`|`full`, allowed from `departure_at − start_window_minutes`)
  - `complete(): Collection<Trip>` (from `in_progress`; one `Trip` per accepted passenger with `distance_km` = request `distance_km`, `co2_saved_kg` = `Impact::co2SavedKg(vehicle type, km)`, `money_saved_rp` = `Impact::moneySaved(km, fuel_per_seat)`)
- `RideRuleViolation` renders as `back()->withErrors(['ride' => message])` for web requests.
- Produces `Ride::canSeeContactOf(User $viewer, User $other): bool`.
- Routes: `POST /rides/{ride}/requests`, `POST /requests/{request}/accept|reject|cancel`, `POST /rides/{ride}/start|complete|cancel`, `GET /my/requests`.

- [ ] **Step 1: Write failing tests.**

```php
test_passenger_requests_seat_with_pin()               // pending, distance_km set from passenger pin
test_cannot_request_own_ride()
test_cannot_request_after_departure()
test_one_active_request_per_ride()                    // second request while first pending → error
test_accept_fills_motor_ride()                        // status full, seatsLeft 0
test_accept_when_full_fails_and_count_unchanged()     // car 2 seats: accept A, B, then C → error, accepted count 2
test_cancel_accepted_request_reopens_ride()           // full → open
test_driver_cancel_cascades()                         // pending + accepted → cancelled
test_start_too_early_fails_then_succeeds_in_window()  // Carbon::setTestNow
test_complete_writes_trips_with_impact()              // motor, request 10 km, fuel 5000 → co2 1.00, money 30000
test_only_driver_can_accept_start_complete()          // passenger → 403
test_whatsapp_visible_only_after_accept()             // ride page: pending passenger doesn't see driver phone; accepted does
test_request_creation_is_rate_limited()               // 11th POST /rides/*/requests within a minute → 429 (throttle:10,1)
```

- [ ] **Step 2: Run** `php artisan test --filter=RideLifecycle`. Expected: FAIL.
- [ ] **Step 3: Implement.** WhatsApp link format `https://wa.me/62…` (strip leading 0, keep digits).
- [ ] **Step 4: Run tests.** Expected: PASS.
- [ ] **Step 5: Commit** `feat: seat requests and ride lifecycle with overbooking guard`.

---

### Task 8: Impact dashboard and landing page

**Files:**
- Create: `app/Http/Controllers/ImpactController.php`, `app/Support/ImpactStats.php`, `resources/js/charts.js`
- Modify: `resources/views/welcome.blade.php` (landing: pitch + live totals), `resources/views/dashboard.blade.php` (personal stats + upcoming rides), new `impact/index.blade.php`, `admin/index.blade.php` (overview)
- Test: `tests/Feature/ImpactTest.php`

**Interfaces:**
- Produces `ImpactStats::totals(?User $user = null): array{trips:int, km:float, co2_kg:float, money_rp:int}`, `ImpactStats::weekly(int $weeks = 12): array<array{week:string, co2_kg:float}>`, `ImpactStats::facultyLeaderboard(int $limit = 10): Collection` (faculty name + co2_kg, desc; credited to the passenger's faculty).
- Produces `User::averageRating(): ?float` (from reviews as reviewee, 1 dp). Used by Task 6 list and Task 9.
- Routes: `GET /` (public), `GET /impact` (public), `GET /dashboard`, `GET /admin`.

- [ ] **Step 1: Write failing tests.** Seed three trips with known numbers.

```php
test_totals_sum_trips()                    // 3 trips → trips 3, km/co2/money exact sums
test_personal_totals_only_mine()
test_leaderboard_orders_faculties_by_co2()
test_weekly_groups_by_iso_week()
test_landing_and_impact_pages_public()     // guest get('/') and get('/impact') 200, see totals
test_admin_overview_shows_pending_counts() // pending drivers + vehicles + open reports
```

- [ ] **Step 2: Run** `php artisan test --filter=ImpactTest`. Expected: FAIL.
- [ ] **Step 3: Implement.** Charts read JSON from a `data-` attribute; no API endpoint.
- [ ] **Step 4: Run tests.** Expected: PASS.
- [ ] **Step 5: Commit** `feat: impact dashboard, leaderboard and landing page`.

---

### Task 9: Ratings, reports, blocks, admin moderation

**Files:**
- Create: `ReviewController.php`, `ReportController.php`, `BlockController.php`, `Admin/ReportController.php`, `Admin/UserController.php`, `Admin/FacultyController.php`
- Create views: `trips/index.blade.php` (my trips + rate buttons), `reviews/create.blade.php`, `reports/create.blade.php`, `admin/reports/index.blade.php`, `admin/users/index.blade.php`, `admin/faculties/index.blade.php`
- Test: `tests/Feature/ModerationTest.php`

**Interfaces:**
- Routes: `GET /my/trips`, `POST /trips/{trip}/reviews` (rating 1–5, comment ≤ 500), `POST /users/{user}/reports`, `POST /users/{user}/block`, `DELETE /users/{user}/block`, `GET /admin/reports`, `POST /admin/reports/{report}/decide` (`dismissed` | `actioned`, optional `suspend` bool), `GET /admin/users`, `POST /admin/users/{user}/suspend|unsuspend|gender`, faculties index/store/update.
- A trip has two possible reviews: passenger → driver and driver → passenger.

- [ ] **Step 1: Write failing tests.**

```php
test_passenger_and_driver_review_each_other_once()   // second review by same reviewer → error
test_outsider_cannot_review_trip()                   // 403
test_rating_out_of_range_rejected()                  // 0 and 6
test_report_creates_open_report()
test_admin_actioned_with_suspend_suspends_user()
test_block_hides_rides_both_ways()                   // reuses RideSearch
test_cannot_block_self()
test_admin_can_change_gender_student_cannot()
```

- [ ] **Step 2: Run** `php artisan test --filter=Moderation`. Expected: FAIL.
- [ ] **Step 3: Implement.**
- [ ] **Step 4: Run tests.** Expected: PASS.
- [ ] **Step 5: Commit** `feat: ratings, reports, blocks and admin moderation`.

---

### Task 10: Recurring rides

**Files:**
- Create: `app/Actions/GenerateScheduledRides.php`, `app/Console/Commands/GenerateRides.php` (`rides:generate`), `RideScheduleController.php`, views `schedules/index.blade.php`, `schedules/create.blade.php`
- Modify: `routes/console.php` (schedule `rides:generate` daily at 00:10)
- Test: `tests/Feature/RecurringRidesTest.php`

**Interfaces:**
- Consumes: `StoreRideRequest` rules (reuse the same validation for the shared fields), `Geo::kmToCampus`.
- Produces `GenerateScheduledRides::run(CarbonInterface $today): int` (rides created). Creates rides for each active schedule for days `today .. today + schedule_days_ahead`, only on ISO weekdays in `days`, within `starts_on..ends_on`, only when departure is in the future. Uses `firstOrCreate` on (`schedule_id`, `departure_at`) so reruns create nothing.
- Creating or reactivating a schedule calls `run(today())` immediately.

- [ ] **Step 1: Write failing tests.**

```php
test_generates_next_7_days_on_selected_weekdays()   // days [1,3] (Mon, Wed), window Jan 4..Jan 11 inclusive → 3 rides: Mon 4, Wed 6, Mon 11
test_second_run_creates_nothing()                   // run twice → second returns 0
test_respects_ends_on_and_inactive()
test_skips_unapproved_vehicle_or_suspended_driver()
test_command_runs()                                 // artisan rides:generate exit 0
```

Fix `Carbon::setTestNow('2027-01-04 06:00')` with schedule time `07:00`, so Monday the 4th counts.

- [ ] **Step 2: Run** `php artisan test --filter=RecurringRides`. Expected: FAIL.
- [ ] **Step 3: Implement.**
- [ ] **Step 4: Run tests.** Expected: PASS.
- [ ] **Step 5: Commit** `feat: recurring ride schedules with idempotent generator`.

---

### Task 11: Notifications

**Files:**
- Create: `app/Notifications/RideRequested.php`, `RequestDecided.php`, `RideCancelled.php`; `NotificationController.php`; navbar bell (Alpine dropdown) in `layouts/navigation.blade.php`
- Modify: `Ride` transition methods to notify after commit
- Test: `tests/Feature/NotificationTest.php`

**Interfaces:**
- All notifications use the `database` channel only. `toArray()` returns `['message' => string, 'url' => string]`.
- Routes: `GET /notifications`, `POST /notifications/read-all`.

- [ ] **Step 1: Write failing tests** with `Notification::fake()`: request → driver gets `RideRequested`; accept/reject → passenger gets `RequestDecided`; driver cancel → every pending/accepted passenger gets `RideCancelled`; `read-all` marks all read.
- [ ] **Step 2: Run** `php artisan test --filter=Notification`. Expected: FAIL.
- [ ] **Step 3: Implement** (send with `DB::afterCommit` or `->afterCommit()`).
- [ ] **Step 4: Run tests.** Expected: PASS.
- [ ] **Step 5: Commit** `feat: in-app notifications`.

---

### Task 12: Demo seed data and browser walkthrough

**Files:**
- Create: `database/seeders/DemoSeeder.php`, call it from `DatabaseSeeder`
- Test: `tests/Feature/DemoSeederTest.php`

**Interfaces:**
- Seeds faculties: School of Computer Science, School of Information Systems, BINUS Business School, School of Design, Faculty of Engineering, Faculty of Humanities.
- Seeds neighborhoods as fixed pins (Alam Sutera, Serpong, BSD City, Gading Serpong, Karawaci, Graha Raya, Ciledug, Bintaro, Kebon Jeruk, Puri Indah), look up each on OpenStreetMap once and hard-code lat/lng.
- Accounts `admin@binus.ac.id` (admin), `driver@binus.ac.id` (approved female driver with approved motor), `passenger@binus.ac.id` (female, home pin in Serpong), all verified, password `password`. Plus ~30 students, ~8 approved drivers, upcoming rides over the next 3 days, ~40 completed trips with reviews spread over 8 weeks.

- [ ] **Step 1: Write failing test.** `$this->seed(DemoSeeder::class)`; demo accounts exist and are verified; `ImpactStats::totals()['trips'] >= 30`; `RideSearch::for(passenger, to_campus, her home pin, a seeded departure time)` returns at least one ride.
- [ ] **Step 2: Run** `php artisan test --filter=DemoSeeder`. Expected: FAIL.
- [ ] **Step 3: Implement** with fixed random seed (`mt_srand(42)` / `fake()->seed(42)`) so the demo is the same every time.
- [ ] **Step 4: Run full suite** `php artisan test`. Expected: all PASS.
- [ ] **Step 5: Browser walkthrough** on `php artisan serve` after `migrate:fresh --seed`: passenger searches → requests → driver accepts → starts → completes → both rate → dashboard numbers rise. Check at 390px width too. Fix anything broken, add a test for each fix.
- [ ] **Step 6: Commit** `feat: BINUS Alam Sutera demo data`.

---

### Task 13: Deploy

**Files:**
- Create: `docs/DEPLOY.md` (exact steps used), `README.md` (what it is, SDGs, local setup, demo accounts)

- [ ] **Step 1: Choose host with the team before signing up or paying.** Requirements: PHP 8.3+, MySQL 8, HTTPS, cron every minute for `schedule:run`, persistent private storage. This step pauses for the user.
- [ ] **Step 2: Deploy.** `composer install --no-dev -o`, `npm ci && npm run build`, `.env` with `APP_ENV=production`, `APP_DEBUG=false`, real `APP_URL`, mail driver; `php artisan migrate --force`, `db:seed --class=DemoSeeder --force`, `storage:link` not needed (documents are private), `config:cache route:cache view:cache`.
- [ ] **Step 3: Verify live.** Open the URL over HTTPS, log in with each demo account, run the Task 12 walkthrough on a phone. `php artisan schedule:list` shows `rides:generate`.
- [ ] **Step 4: Commit** `docs: deployment and readme`.
