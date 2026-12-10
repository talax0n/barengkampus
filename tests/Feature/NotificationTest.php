<?php

namespace Tests\Feature;

use App\Models\Ride;
use App\Models\RideRequest;
use App\Models\User;
use App\Models\Vehicle;
use App\Notifications\RequestDecided;
use App\Notifications\RideCancelled;
use App\Notifications\RideRequested;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_request_notifies_driver(): void
    {
        Notification::fake();
        $ride = Ride::factory()->create();
        [$lat, $lng] = $this->pinKmFromCampus(0.5, $ride->lat, $ride->lng);

        $this->actingAs(User::factory()->create())->post("/rides/{$ride->id}/requests", ['lat' => $lat, 'lng' => $lng]);

        Notification::assertSentTo($ride->driver, RideRequested::class);
    }

    public function test_accept_and_reject_notify_passenger(): void
    {
        Notification::fake();
        $driver = User::factory()->approvedDriver()->create();
        $ride = Ride::factory()->create(['driver_id' => $driver->id, 'vehicle_id' => Vehicle::factory()->car(5)->for($driver), 'seats_offered' => 2]);
        $a = RideRequest::factory()->create(['ride_id' => $ride->id]);
        $b = RideRequest::factory()->create(['ride_id' => $ride->id]);

        $this->actingAs($driver)->post("/requests/{$a->id}/accept");
        $this->post("/requests/{$b->id}/reject");

        Notification::assertSentTo($a->passenger, RequestDecided::class, fn ($n) => str_contains($n->toArray($a->passenger)['message'], 'accepted'));
        Notification::assertSentTo($b->passenger, RequestDecided::class, fn ($n) => str_contains($n->toArray($b->passenger)['message'], 'declined'));
    }

    public function test_driver_cancel_notifies_each_affected_passenger(): void
    {
        Notification::fake();
        $driver = User::factory()->approvedDriver()->create();
        $ride = Ride::factory()->create(['driver_id' => $driver->id, 'vehicle_id' => Vehicle::factory()->car(5)->for($driver), 'seats_offered' => 3]);
        $pending = RideRequest::factory()->create(['ride_id' => $ride->id]);
        $accepted = RideRequest::factory()->create(['ride_id' => $ride->id]);
        $this->actingAs($driver)->post("/requests/{$accepted->id}/accept");

        $this->post("/rides/{$ride->id}/cancel");

        Notification::assertSentTo([$pending->passenger, $accepted->passenger], RideCancelled::class);
    }

    public function test_failed_accept_sends_nothing(): void
    {
        Notification::fake();
        $ride = Ride::factory()->create();
        $a = RideRequest::factory()->create(['ride_id' => $ride->id]);
        $b = RideRequest::factory()->create(['ride_id' => $ride->id]);
        $this->actingAs($ride->driver)->post("/requests/{$a->id}/accept");

        $this->post("/requests/{$b->id}/accept")->assertSessionHasErrors('ride');

        Notification::assertNotSentTo($b->passenger, RequestDecided::class);
    }

    public function test_notifications_page_and_read_all(): void
    {
        $ride = Ride::factory()->create(['area_label' => 'Kebon Jeruk']);
        $req = RideRequest::factory()->create(['ride_id' => $ride->id]);
        $ride->driver->notify(new RideRequested($req));

        $this->actingAs($ride->driver)->get('/notifications')->assertOk()->assertSee('Kebon Jeruk');
        $this->assertSame(1, $ride->driver->unreadNotifications()->count());

        $this->post('/notifications/read-all')->assertRedirect();
        $this->assertSame(0, $ride->driver->unreadNotifications()->count());
    }
}
