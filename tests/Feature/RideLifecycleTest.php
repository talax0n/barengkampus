<?php

namespace Tests\Feature;

use App\Enums\RequestStatus;
use App\Enums\RideStatus;
use App\Models\Ride;
use App\Models\RideRequest;
use App\Models\User;
use App\Models\Vehicle;
use App\Support\Geo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class RideLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private function carRide(int $seats = 2, array $attrs = []): Ride
    {
        $driver = User::factory()->approvedDriver()->create();
        $car = Vehicle::factory()->car(5)->for($driver)->create();

        return Ride::factory()->create(['driver_id' => $driver->id, 'vehicle_id' => $car->id, 'seats_offered' => $seats, ...$attrs]);
    }

    private function requestSeat(Ride $ride, ?User $passenger = null, float $kmFromRide = 1): \Illuminate\Testing\TestResponse
    {
        [$lat, $lng] = $this->pinKmFromCampus($kmFromRide, $ride->lat, $ride->lng);
        $this->actingAs($passenger ?? User::factory()->create());

        return $this->post("/rides/{$ride->id}/requests", ['lat' => $lat, 'lng' => $lng, 'note' => 'Near the gate']);
    }

    private function pendingRequest(Ride $ride): RideRequest
    {
        return RideRequest::factory()->create(['ride_id' => $ride->id]);
    }

    public function test_passenger_requests_seat_with_pin(): void
    {
        $ride = Ride::factory()->create();

        $this->requestSeat($ride)->assertRedirect();

        $req = RideRequest::first();
        $this->assertSame(RequestStatus::Pending, $req->status);
        $this->assertEqualsWithDelta(Geo::kmToCampus($req->lat, $req->lng), $req->distance_km, 0.01);
        $this->assertEqualsWithDelta($ride->distance_km + 1, $req->distance_km, 0.05);
    }

    public function test_cannot_request_from_pin_beyond_radius(): void
    {
        $ride = Ride::factory()->create();

        $this->requestSeat($ride, kmFromRide: 3)->assertSessionHasErrors('ride');
        $this->assertSame(0, RideRequest::count());
    }

    public function test_cannot_request_own_ride(): void
    {
        $ride = Ride::factory()->create();

        $this->requestSeat($ride, $ride->driver)->assertSessionHasErrors('ride');
        $this->assertSame(0, RideRequest::count());
    }

    public function test_cannot_request_after_departure(): void
    {
        $ride = Ride::factory()->create(['departure_at' => now()->subMinute()]);

        $this->requestSeat($ride)->assertSessionHasErrors('ride');
    }

    public function test_one_active_request_per_ride(): void
    {
        $ride = Ride::factory()->create();
        $p = User::factory()->create();
        $this->requestSeat($ride, $p);

        $this->requestSeat($ride, $p)->assertSessionHasErrors('ride');
        $this->assertSame(1, RideRequest::count());
    }

    public function test_male_cannot_request_women_only_ride(): void
    {
        $ride = Ride::factory()->create(['women_only' => true, 'driver_id' => User::factory()->female()->approvedDriver()]);

        $this->requestSeat($ride)->assertSessionHasErrors('ride');
    }

    public function test_accept_fills_motor_ride(): void
    {
        $ride = Ride::factory()->create();
        $req = $this->pendingRequest($ride);

        $this->actingAs($ride->driver)->post("/requests/{$req->id}/accept")->assertRedirect();

        $this->assertSame(RequestStatus::Accepted, $req->fresh()->status);
        $this->assertSame(RideStatus::Full, $ride->fresh()->status);
        $this->assertSame(0, $ride->fresh()->seatsLeft());
    }

    public function test_accept_when_full_fails_and_count_unchanged(): void
    {
        $ride = $this->carRide(2);
        [$a, $b, $c] = [$this->pendingRequest($ride), $this->pendingRequest($ride), $this->pendingRequest($ride)];
        $this->actingAs($ride->driver);

        $this->post("/requests/{$a->id}/accept");
        $this->post("/requests/{$b->id}/accept");
        $this->post("/requests/{$c->id}/accept")->assertSessionHasErrors('ride');

        $this->assertSame(2, $ride->acceptedRequests()->count());
        $this->assertSame(RequestStatus::Pending, $c->fresh()->status);
    }

    public function test_reject_request(): void
    {
        $ride = Ride::factory()->create();
        $req = $this->pendingRequest($ride);

        $this->actingAs($ride->driver)->post("/requests/{$req->id}/reject");

        $this->assertSame(RequestStatus::Rejected, $req->fresh()->status);
    }

    public function test_cancel_accepted_request_reopens_ride(): void
    {
        $ride = Ride::factory()->create();
        $req = $this->pendingRequest($ride);
        $this->actingAs($ride->driver)->post("/requests/{$req->id}/accept");

        $this->actingAs($req->passenger)->post("/requests/{$req->id}/cancel")->assertRedirect();

        $this->assertSame(RequestStatus::Cancelled, $req->fresh()->status);
        $this->assertSame(RideStatus::Open, $ride->fresh()->status);
    }

    public function test_driver_cancel_cascades(): void
    {
        $ride = $this->carRide(3);
        $pending = $this->pendingRequest($ride);
        $accepted = $this->pendingRequest($ride);
        $this->actingAs($ride->driver)->post("/requests/{$accepted->id}/accept");

        $this->post("/rides/{$ride->id}/cancel")->assertRedirect();

        $this->assertSame(RideStatus::Cancelled, $ride->fresh()->status);
        $this->assertSame(RequestStatus::Cancelled, $pending->fresh()->status);
        $this->assertSame(RequestStatus::Cancelled, $accepted->fresh()->status);
    }

    public function test_start_too_early_fails_then_succeeds_in_window(): void
    {
        $ride = Ride::factory()->create(['departure_at' => Carbon::parse('2027-01-04 07:00')]);
        $this->actingAs($ride->driver);

        Carbon::setTestNow('2027-01-04 06:00');
        $this->post("/rides/{$ride->id}/start")->assertSessionHasErrors('ride');
        $this->assertSame(RideStatus::Open, $ride->fresh()->status);

        Carbon::setTestNow('2027-01-04 06:45');
        $this->post("/rides/{$ride->id}/start")->assertSessionHasNoErrors();
        $this->assertSame(RideStatus::InProgress, $ride->fresh()->status);
        Carbon::setTestNow();
    }

    public function test_complete_writes_trips_with_impact(): void
    {
        $ride = Ride::factory()->create(['fuel_per_seat' => 5000, 'departure_at' => now()->addMinutes(10)]);
        $req = RideRequest::factory()->create(['ride_id' => $ride->id, 'distance_km' => 10, 'status' => RequestStatus::Accepted]);
        $this->actingAs($ride->driver);

        $this->post("/rides/{$ride->id}/complete")->assertSessionHasErrors('ride');
        $this->post("/rides/{$ride->id}/start");
        $this->post("/rides/{$ride->id}/complete")->assertRedirect();

        $this->assertSame(RideStatus::Completed, $ride->fresh()->status);
        $trip = $ride->trips()->sole();
        $this->assertSame($req->passenger_id, $trip->passenger_id);
        $this->assertSame(1.0, $trip->co2_saved_kg);
        $this->assertSame(30000, $trip->money_saved_rp);
    }

    public function test_only_driver_can_accept_start_complete(): void
    {
        $ride = Ride::factory()->create();
        $req = $this->pendingRequest($ride);
        $this->actingAs($req->passenger);

        $this->post("/requests/{$req->id}/accept")->assertForbidden();
        $this->post("/rides/{$ride->id}/start")->assertForbidden();
        $this->post("/rides/{$ride->id}/cancel")->assertForbidden();
    }

    public function test_only_passenger_can_cancel_own_request(): void
    {
        $req = $this->pendingRequest(Ride::factory()->create());

        $this->actingAs(User::factory()->create())->post("/requests/{$req->id}/cancel")->assertForbidden();
    }

    public function test_whatsapp_visible_only_after_accept(): void
    {
        $ride = Ride::factory()->create();
        $req = $this->pendingRequest($ride);
        $wa = $ride->driver->whatsappUrl();

        $this->actingAs($req->passenger)->get("/rides/{$ride->id}")->assertDontSee($wa);
        $this->actingAs($ride->driver)->post("/requests/{$req->id}/accept");
        $this->actingAs($req->passenger)->get("/rides/{$ride->id}")->assertSee($wa);
        $this->actingAs($ride->driver)->get("/rides/{$ride->id}")->assertSee($req->passenger->whatsappUrl());
    }

    public function test_my_requests_page_lists_requests(): void
    {
        $req = $this->pendingRequest(Ride::factory()->create(['area_label' => 'Bintaro']));

        $this->actingAs($req->passenger)->get('/my/requests')->assertOk()->assertSee('Bintaro');
    }

    public function test_request_creation_is_rate_limited(): void
    {
        $p = User::factory()->create();
        for ($i = 0; $i < 10; $i++) {
            $this->requestSeat(Ride::factory()->create(), $p);
        }
        $this->requestSeat(Ride::factory()->create(), $p)->assertStatus(429);
    }
}
