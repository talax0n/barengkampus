<?php

namespace Tests\Feature;

use App\Enums\Direction;
use App\Enums\RideStatus;
use App\Models\Ride;
use App\Models\User;
use App\Queries\RideSearch;
use App\Support\ImpactStats;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_data_supports_the_walkthrough(): void
    {
        $this->seed(DemoSeeder::class);

        foreach (['admin', 'driver', 'passenger'] as $name) {
            $user = User::where('email', "$name@binus.ac.id")->sole();
            $this->assertNotNull($user->email_verified_at, $name);
        }
        $this->assertTrue(User::where('email', 'admin@binus.ac.id')->sole()->isAdmin());
        $this->assertTrue(User::where('email', 'driver@binus.ac.id')->sole()->isApprovedDriver());
        $this->assertGreaterThanOrEqual(30, ImpactStats::totals()['trips']);
        $this->assertGreaterThanOrEqual(3, ImpactStats::facultyLeaderboard()->count());

        $passenger = User::where('email', 'passenger@binus.ac.id')->sole();
        $ride = Ride::where('status', RideStatus::Open)->where('direction', Direction::ToCampus)->orderBy('departure_at')->firstOrFail();
        $found = RideSearch::for($passenger, Direction::ToCampus, $passenger->home_lat, $passenger->home_lng, $ride->departure_at);
        $this->assertNotEmpty($found, 'passenger finds a ride from her home pin');
    }

    public function test_seeding_twice_is_safe(): void
    {
        $this->seed(DemoSeeder::class);
        $this->seed(DemoSeeder::class);

        $this->assertSame(1, User::where('email', 'admin@binus.ac.id')->count());
    }
}
