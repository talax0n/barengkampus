<?php

namespace Tests\Feature;

use App\Models\Ride;
use App\Models\RideRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LiveUpdatesTest extends TestCase
{
    use RefreshDatabase;

    public function test_live_version_requires_login(): void
    {
        $this->getJson('/live')->assertUnauthorized();
    }

    public function test_passenger_request_changes_the_drivers_live_version(): void
    {
        $ride = Ride::factory()->create();
        $before = $this->actingAs($ride->driver)->getJson('/live')->assertOk()->json('v');
        [$lat, $lng] = $this->pinKmFromCampus(0.5, $ride->lat, $ride->lng);

        $this->actingAs(User::factory()->create())->post("/rides/{$ride->id}/requests", ['lat' => $lat, 'lng' => $lng]);

        $this->assertNotSame($before, $this->actingAs($ride->driver)->getJson('/live')->json('v'));
    }

    public function test_driver_accept_changes_the_passengers_live_version(): void
    {
        $request = RideRequest::factory()->create();
        $before = $this->actingAs($request->passenger)->getJson('/live')->json('v');

        $this->actingAs($request->ride->driver)->post("/requests/{$request->id}/accept");

        $this->assertNotSame($before, $this->actingAs($request->passenger)->getJson('/live')->json('v'));
    }

    public function test_reading_pages_does_not_change_the_version(): void
    {
        $ride = Ride::factory()->create();
        $this->actingAs($ride->driver)->getJson('/live'); // flushes the factory's own saves
        $before = $this->getJson('/live')->json('v');

        $this->get("/rides/{$ride->id}")->assertOk()->assertSee('name="live-version" content="'.$before.'"', false);

        $this->assertSame($before, $this->getJson('/live')->json('v'));
    }
}
