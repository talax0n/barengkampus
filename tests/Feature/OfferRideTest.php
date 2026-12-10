<?php

namespace Tests\Feature;

use App\Enums\RideStatus;
use App\Enums\VehicleType;
use App\Models\Ride;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class OfferRideTest extends TestCase
{
    use RefreshDatabase;

    private User $driver;

    protected function setUp(): void
    {
        parent::setUp();
        $this->driver = User::factory()->approvedDriver()->create();
    }

    private function payload(array $overrides = []): array
    {
        [$lat, $lng] = $this->pinKmFromCampus(10);

        return array_merge([
            'direction' => 'to_campus',
            'lat' => $lat,
            'lng' => $lng,
            'area_label' => 'Gading Serpong',
            'departure_at' => now()->addDay()->setTime(7, 0)->format('Y-m-d\TH:i'),
            'vehicle_id' => $this->driver->vehicles()->first()->id,
            'seats_offered' => 1,
            'fuel_per_seat' => 4000,
            'women_only' => false,
        ], $overrides);
    }

    public function test_offer_form_renders_with_map(): void
    {
        $this->actingAs($this->driver)->get('/rides/create')->assertOk()->assertSee('data-pin-map', false);
    }

    public function test_driver_offers_ride_and_distance_is_computed(): void
    {
        $this->actingAs($this->driver)->post('/rides', $this->payload())->assertRedirect();

        $ride = Ride::first();
        $this->assertEqualsWithDelta(10.0, $ride->distance_km, 0.05);
        $this->assertSame(RideStatus::Open, $ride->status);
        $this->assertSame($this->driver->id, $ride->driver_id);
    }

    public function test_fuel_above_cap_is_rejected(): void
    {
        $this->actingAs($this->driver)->post('/rides', $this->payload(['fuel_per_seat' => 5001]))->assertSessionHasErrors('fuel_per_seat');
        $this->actingAs($this->driver)->post('/rides', $this->payload(['fuel_per_seat' => 5000]))->assertSessionHasNoErrors();
    }

    public function test_motor_ride_must_offer_exactly_one_seat(): void
    {
        $this->actingAs($this->driver)->post('/rides', $this->payload(['seats_offered' => 2]))->assertSessionHasErrors('seats_offered');
    }

    public function test_car_seats_capped_by_vehicle_minus_driver(): void
    {
        $car = Vehicle::factory()->car(5)->for($this->driver)->create();

        $this->actingAs($this->driver)->post('/rides', $this->payload(['vehicle_id' => $car->id, 'seats_offered' => 5]))->assertSessionHasErrors('seats_offered');
        $this->actingAs($this->driver)->post('/rides', $this->payload(['vehicle_id' => $car->id, 'seats_offered' => 4]))->assertSessionHasNoErrors();
    }

    public function test_only_female_driver_can_set_women_only(): void
    {
        $this->actingAs($this->driver)->post('/rides', $this->payload(['women_only' => true]))->assertSessionHasErrors('women_only');

        $female = User::factory()->female()->approvedDriver()->create();
        $this->actingAs($female)->post('/rides', $this->payload(['women_only' => true, 'vehicle_id' => $female->vehicles()->first()->id]))->assertSessionHasNoErrors();
    }

    public function test_unapproved_vehicle_rejected(): void
    {
        $pending = Vehicle::factory()->pending()->for($this->driver)->create();

        $this->actingAs($this->driver)->post('/rides', $this->payload(['vehicle_id' => $pending->id]))->assertSessionHasErrors('vehicle_id');
    }

    public function test_other_driver_vehicle_rejected(): void
    {
        $other = Vehicle::factory()->create();

        $this->actingAs($this->driver)->post('/rides', $this->payload(['vehicle_id' => $other->id]))->assertSessionHasErrors('vehicle_id');
    }

    public function test_departure_in_past_rejected(): void
    {
        $this->actingAs($this->driver)->post('/rides', $this->payload(['departure_at' => now()->subHour()->format('Y-m-d\TH:i')]))->assertSessionHasErrors('departure_at');
    }

    #[DataProvider('badPins')]
    public function test_invalid_pin_rejected(mixed $lat, mixed $lng): void
    {
        $this->actingAs($this->driver)->post('/rides', $this->payload(['lat' => $lat, 'lng' => $lng]))->assertSessionHasErrors();
        $this->assertSame(0, Ride::count());
    }

    public static function badPins(): array
    {
        return [[null, null], [91, 106], [-6, 181], ['abc', 'x']];
    }

    public function test_my_rides_lists_driver_rides(): void
    {
        Ride::factory()->create(['driver_id' => $this->driver->id, 'area_label' => 'BSD City']);

        $this->actingAs($this->driver)->get('/my/rides')->assertOk()->assertSee('BSD City');
    }

    public function test_ride_detail_renders(): void
    {
        $ride = Ride::factory()->create(['area_label' => 'Karawaci']);

        $this->actingAs(User::factory()->create())->get("/rides/{$ride->id}")->assertOk()->assertSee('Karawaci');
    }
}
