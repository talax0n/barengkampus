<?php

namespace Tests\Feature;

use App\Enums\Direction;
use App\Enums\RequestStatus;
use App\Enums\RideStatus;
use App\Models\Ride;
use App\Models\RideRequest;
use App\Models\User;
use App\Models\Vehicle;
use App\Queries\RideSearch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class RideSearchTest extends TestCase
{
    use RefreshDatabase;

    private User $passenger;

    private float $lat;

    private float $lng;

    private Carbon $at;

    protected function setUp(): void
    {
        parent::setUp();
        $this->passenger = User::factory()->create();
        [$this->lat, $this->lng] = $this->pinKmFromCampus(8);
        $this->at = now()->addDay()->setTime(7, 0)->startOfMinute();
    }

    private function rideAt(float $kmFromPassenger, array $attrs = []): Ride
    {
        [$lat, $lng] = $this->pinKmFromCampus($kmFromPassenger, $this->lat, $this->lng);

        return Ride::factory()->create(['lat' => $lat, 'lng' => $lng, 'departure_at' => $this->at, ...$attrs]);
    }

    private function search(?User $as = null, Direction $dir = Direction::ToCampus): \Illuminate\Support\Collection
    {
        return RideSearch::for($as ?? $this->passenger, $dir, $this->lat, $this->lng, $this->at);
    }

    public function test_finds_ride_within_radius_and_window(): void
    {
        $ride = $this->rideAt(1.5, ['departure_at' => $this->at->copy()->addMinutes(20)]);

        $found = $this->search();
        $this->assertSame([$ride->id], $found->pluck('id')->all());
        $this->assertEqualsWithDelta(1.5, $found->first()->pickup_km, 0.05);
    }

    public function test_excludes_ride_beyond_radius(): void
    {
        $this->rideAt(2.5);
        $this->assertCount(0, $this->search());
    }

    public function test_excludes_ride_outside_time_window(): void
    {
        $this->rideAt(1, ['departure_at' => $this->at->copy()->addMinutes(45)]);
        $this->assertCount(0, $this->search());
    }

    public function test_excludes_other_direction(): void
    {
        $this->rideAt(1, ['direction' => Direction::FromCampus]);
        $this->assertCount(0, $this->search());
        $this->assertCount(1, $this->search(dir: Direction::FromCampus));
    }

    public function test_excludes_full_cancelled_and_past_rides(): void
    {
        $this->rideAt(1, ['status' => RideStatus::Full]);
        $this->rideAt(1, ['status' => RideStatus::Cancelled]);
        $this->at = now()->subMinutes(10);
        $this->rideAt(1, ['departure_at' => now()->subMinutes(5)]);

        $this->assertCount(0, $this->search());
    }

    public function test_excludes_ride_with_no_seats_left(): void
    {
        $ride = $this->rideAt(1);
        RideRequest::factory()->create(['ride_id' => $ride->id, 'status' => RequestStatus::Accepted]);

        $this->assertCount(0, $this->search());
    }

    public function test_excludes_suspended_driver_and_unapproved_vehicle(): void
    {
        $this->rideAt(1, ['driver_id' => User::factory()->approvedDriver()->suspended()]);
        $driver = User::factory()->approvedDriver()->create();
        $this->rideAt(1, ['driver_id' => $driver->id, 'vehicle_id' => Vehicle::factory()->pending()->for($driver)]);

        $this->assertCount(0, $this->search());
    }

    public function test_excludes_own_rides(): void
    {
        $driver = User::factory()->approvedDriver()->create();
        $this->rideAt(1, ['driver_id' => $driver->id]);

        $this->assertCount(0, $this->search($driver));
    }

    public function test_excludes_blocked_both_ways(): void
    {
        $a = $this->rideAt(1);
        $b = $this->rideAt(1);
        $this->passenger->blocks()->attach($a->driver_id);
        $b->driver->blocks()->attach($this->passenger->id);

        $this->assertCount(0, $this->search());
    }

    public function test_women_only_hidden_from_male_visible_to_female(): void
    {
        $this->rideAt(1, ['women_only' => true]);

        $this->assertCount(0, $this->search());
        $this->assertCount(1, $this->search(User::factory()->female()->create()));
    }

    public function test_sorted_by_pickup_distance(): void
    {
        $this->rideAt(1.8);
        $this->rideAt(0.4);
        $this->rideAt(1.0);

        $this->assertEqualsWithDelta([0.4, 1.0, 1.8], $this->search()->pluck('pickup_km')->all(), 0.05);
    }

    public function test_search_page_renders_map_and_list(): void
    {
        $this->rideAt(1, ['area_label' => 'Alam Sutera']);

        $this->actingAs($this->passenger)->get('/rides/search?'.http_build_query([
            'direction' => 'to_campus', 'lat' => $this->lat, 'lng' => $this->lng, 'at' => $this->at->format('Y-m-d\TH:i'),
        ]))->assertOk()->assertSee('Alam Sutera')->assertSee('data-pin-map', false);
    }

    public function test_search_page_without_pin_asks_for_one(): void
    {
        $this->actingAs($this->passenger)->get('/rides/search')->assertOk()->assertSee('Drop a pin');
    }

    public function test_search_page_rejects_bad_pin(): void
    {
        $this->actingAs($this->passenger)->get('/rides/search?lat=999&lng=1&direction=to_campus')->assertSessionHasErrors('lat');
    }
}
