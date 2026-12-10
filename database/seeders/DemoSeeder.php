<?php

namespace Database\Seeders;

use App\Enums\Direction;
use App\Enums\Gender;
use App\Enums\ReportStatus;
use App\Enums\RequestStatus;
use App\Enums\RideStatus;
use App\Enums\Role;
use App\Enums\VehicleType;
use App\Enums\VerificationStatus;
use App\Models\Faculty;
use App\Models\Report;
use App\Models\Ride;
use App\Models\RideSchedule;
use App\Models\User;
use App\Models\Vehicle;
use App\Support\Geo;
use App\Support\Impact;
use Faker\Factory as Faker;
use Faker\Generator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class DemoSeeder extends Seeder
{
    private const FACULTIES = [
        'School of Computer Science', 'School of Information Systems', 'BINUS Business School',
        'School of Design', 'Faculty of Engineering', 'Faculty of Humanities',
    ];

    /** Neighborhood pins from OpenStreetMap (Nominatim, Dec 2026). */
    private const AREAS = [
        'Alam Sutera' => [-6.2418342, 106.6565647],
        'Serpong' => [-6.3201527, 106.6655836],
        'BSD City' => [-6.2746858, 106.6579719],
        'Gading Serpong' => [-6.2541864, 106.6324157],
        'Karawaci' => [-6.1828538, 106.6178524],
        'Graha Raya' => [-6.2378936, 106.6759956],
        'Ciledug' => [-6.2411161, 106.7042930],
        'Bintaro' => [-6.2741600, 106.7001388],
        'Kebon Jeruk' => [-6.1925720, 106.7697255],
        'Puri Indah' => [-6.1843117, 106.7458739],
    ];

    private Generator $faker;

    private string $password;

    /** @var array<int, string> user id => area name */
    private array $areas = [];

    public function run(): void
    {
        if (User::where('email', 'admin@binus.ac.id')->exists()) {
            return;
        }
        mt_srand(42);
        $this->faker = Faker::create('id_ID');
        $this->faker->seed(42);
        $this->password = Hash::make('password');
        $this->writePlaceholderDocuments();

        $faculties = collect(self::FACULTIES)->map(fn ($name) => Faculty::firstOrCreate(['name' => $name]));

        $this->student('Admin BarengKampus', 'admin@binus.ac.id', Gender::Male, $faculties[0], 'Alam Sutera', Role::Admin);
        $demoDriver = $this->student('Dinda Pratiwi', 'driver@binus.ac.id', Gender::Female, $faculties[0], 'Serpong');
        $this->makeDriver($demoDriver, VehicleType::Motor);
        $this->student('Sinta Maharani', 'passenger@binus.ac.id', Gender::Female, $faculties[1], 'Serpong');

        $students = collect(range(1, 30))->map(function () use ($faculties) {
            $gender = mt_rand(0, 1) ? Gender::Female : Gender::Male;
            $name = $this->faker->firstName($gender->value).' '.$this->faker->lastName();
            $email = strtolower(preg_replace('/[^a-z.]/i', '', str_replace(' ', '.', $name))).mt_rand(1, 99).'@binus.ac.id';

            return $this->student($name, $email, $gender, $faculties->random(), array_rand(self::AREAS));
        });

        $drivers = $students->take(8)->each(fn (User $u, int $i) => $this->makeDriver($u, $i % 3 === 2 ? VehicleType::Car : VehicleType::Motor));
        $drivers->push($demoDriver);
        $passengers = $students->slice(8)->values();

        $this->upcomingRides($drivers, $demoDriver);
        $this->pastTrips($drivers, $passengers);
        $this->adminQueue($students);
    }

    private function student(string $name, string $email, Gender $gender, Faculty $faculty, string $area, Role $role = Role::Student): User
    {
        [$lat, $lng] = $this->jitter(self::AREAS[$area], 0.006);
        $user = User::forceCreate([
            'name' => $name,
            'email' => $email,
            'nim' => '26'.str_pad((string) mt_rand(0, 99999999), 8, '0', STR_PAD_LEFT),
            'faculty_id' => $faculty->id,
            'gender' => $gender,
            'phone' => '08'.mt_rand(1100000000, 1399999999),
            'role' => $role,
            'home_lat' => $lat,
            'home_lng' => $lng,
            'email_verified_at' => now(),
            'password' => $this->password,
        ]);
        $this->areas[$user->id] = $area;

        return $user;
    }

    private function makeDriver(User $user, VehicleType $type): void
    {
        $user->driverProfile()->create([
            'sim_path' => 'documents/demo-sim.svg', 'ktm_path' => 'documents/demo-ktm.svg',
            'status' => VerificationStatus::Approved, 'reviewed_at' => now()->subWeeks(10),
        ]);
        $user->vehicles()->create([
            'type' => $type,
            'plate' => 'B '.mt_rand(1000, 9999).' '.collect(['BKS', 'TGR', 'CJK', 'SRP'])->random(),
            'model' => $type === VehicleType::Motor ? collect(['Honda Vario 125', 'Yamaha NMAX', 'Honda Beat', 'Honda PCX'])->random() : collect(['Toyota Avanza', 'Honda Brio', 'Daihatsu Xenia'])->random(),
            'color' => collect(['Black', 'White', 'Grey', 'Red', 'Blue'])->random(),
            'seats' => $type === VehicleType::Motor ? 2 : 5,
            'stnk_path' => 'documents/demo-stnk.svg',
            'status' => VerificationStatus::Approved,
        ]);
    }

    private function upcomingRides($drivers, User $demoDriver): void
    {
        foreach (range(0, 2) as $dayOffset) {
            $day = now()->addDays($dayOffset + 1)->startOfDay();
            foreach ($drivers as $driver) {
                $isDemo = $driver->is($demoDriver);
                $this->ride($driver, Direction::ToCampus, $day->copy()->setTime($isDemo ? 6 : 7 + mt_rand(0, 1), $isDemo ? 45 : collect([0, 15, 30, 45])->random()), RideStatus::Open);
                if (mt_rand(0, 1)) {
                    $this->ride($driver, Direction::FromCampus, $day->copy()->setTime(15 + mt_rand(0, 2), collect([0, 30])->random()), RideStatus::Open);
                }
            }
        }

        $vehicle = $demoDriver->vehicles()->first();
        [$lat, $lng] = $this->jitter(self::AREAS['Serpong'], 0.003);
        RideSchedule::create([
            'driver_id' => $demoDriver->id, 'vehicle_id' => $vehicle->id, 'direction' => Direction::ToCampus,
            'lat' => $lat, 'lng' => $lng, 'area_label' => 'Serpong', 'days' => [1, 3, 5], 'time' => '06:45',
            'seats_offered' => 1, 'women_only' => true, 'fuel_per_seat' => Impact::fuelCapPerSeat(VehicleType::Motor, Geo::kmToCampus($lat, $lng)),
            'starts_on' => today()->addWeek(), 'ends_on' => today()->addMonths(4), 'active' => true,
        ]);
    }

    private function pastTrips($drivers, $passengers): void
    {
        for ($i = 0; $i < 40; $i++) {
            $driver = $drivers->random();
            $departure = now()->subDays(mt_rand(1, 56))->setTime(mt_rand(6, 17), collect([0, 15, 30, 45])->random());
            $ride = $this->ride($driver, collect(Direction::cases())->random(), $departure, RideStatus::Completed);
            $riders = $passengers->reject(fn (User $p) => $ride->women_only && ! $p->isFemale())->shuffle()->take($ride->seats_offered);

            foreach ($riders as $p) {
                [$lat, $lng] = $this->jitter([$ride->lat, $ride->lng], 0.008);
                $km = Geo::kmToCampus($lat, $lng);
                $ride->requests()->create(['passenger_id' => $p->id, 'lat' => $lat, 'lng' => $lng, 'distance_km' => $km, 'status' => RequestStatus::Accepted]);
                $trip = $ride->trips()->create([
                    'passenger_id' => $p->id, 'distance_km' => $km,
                    'co2_saved_kg' => Impact::co2SavedKg($ride->vehicle->type, $km),
                    'money_saved_rp' => Impact::moneySaved($km, $ride->fuel_per_seat),
                    'completed_at' => $departure->copy()->addMinutes(40),
                ]);
                if (mt_rand(1, 10) <= 8) {
                    $trip->reviews()->create(['reviewer_id' => $p->id, 'reviewee_id' => $driver->id, 'rating' => mt_rand(4, 5), 'comment' => collect(['Smooth ride, on time!', 'Friendly driver.', 'Helmet provided, safe ride.', null])->random()]);
                }
                if (mt_rand(1, 10) <= 6) {
                    $trip->reviews()->create(['reviewer_id' => $driver->id, 'reviewee_id' => $p->id, 'rating' => mt_rand(4, 5)]);
                }
            }
        }
    }

    private function ride(User $driver, Direction $direction, $departure, RideStatus $status): Ride
    {
        $vehicle = $driver->vehicles()->first();
        $area = $this->areas[$driver->id];
        [$lat, $lng] = $this->jitter([$driver->home_lat, $driver->home_lng], 0.002);
        $km = Geo::kmToCampus($lat, $lng);
        $cap = Impact::fuelCapPerSeat($vehicle->type, $km);

        return $driver->ridesAsDriver()->create([
            'vehicle_id' => $vehicle->id, 'direction' => $direction, 'lat' => $lat, 'lng' => $lng,
            'area_label' => $area, 'distance_km' => $km, 'departure_at' => $departure,
            'seats_offered' => $vehicle->maxPassengerSeats() === 1 ? 1 : mt_rand(2, $vehicle->maxPassengerSeats()),
            'women_only' => $driver->isFemale() && mt_rand(1, 4) === 1,
            'fuel_per_seat' => (int) (floor($cap * mt_rand(5, 10) / 10 / 500) * 500),
            'status' => $status,
        ]);
    }

    private function adminQueue($students): void
    {
        $applicant = $students->get(20);
        $applicant->driverProfile()->create(['sim_path' => 'documents/demo-sim.svg', 'ktm_path' => 'documents/demo-ktm.svg', 'status' => VerificationStatus::Pending]);
        $applicant->vehicles()->create(['type' => VehicleType::Motor, 'plate' => 'B 4521 TGR', 'model' => 'Honda Scoopy', 'color' => 'Cream', 'seats' => 2, 'stnk_path' => 'documents/demo-stnk.svg', 'status' => VerificationStatus::Pending]);
        Vehicle::create(['user_id' => $students->get(2)->id, 'type' => VehicleType::Car, 'plate' => 'B 1990 SRP', 'model' => 'Honda Brio', 'color' => 'White', 'seats' => 5, 'stnk_path' => 'documents/demo-stnk.svg', 'status' => VerificationStatus::Pending]);
        Report::create(['reporter_id' => $students->get(12)->id, 'reported_id' => $students->get(4)->id, 'reason' => 'no_show', 'body' => 'Driver did not show up at the pickup point and did not answer WhatsApp.', 'status' => ReportStatus::Open]);
    }

    /** @return array{0: float, 1: float} */
    private function jitter(array $pin, float $deg): array
    {
        return [round($pin[0] + (mt_rand(-1000, 1000) / 1000) * $deg, 7), round($pin[1] + (mt_rand(-1000, 1000) / 1000) * $deg, 7)];
    }

    private function writePlaceholderDocuments(): void
    {
        foreach (['sim' => 'SIM C', 'ktm' => 'KTM BINUS', 'stnk' => 'STNK'] as $file => $label) {
            Storage::disk('local')->put("documents/demo-$file.svg", '<svg xmlns="http://www.w3.org/2000/svg" width="480" height="300"><rect width="480" height="300" rx="16" fill="#f1f5f9"/><text x="240" y="160" font-family="sans-serif" font-size="32" text-anchor="middle" fill="#475569">'.$label.' (demo)</text></svg>');
        }
    }
}
