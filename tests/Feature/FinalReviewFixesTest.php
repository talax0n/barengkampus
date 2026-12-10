<?php

namespace Tests\Feature;

use App\Enums\RequestStatus;
use App\Enums\RideStatus;
use App\Enums\VerificationStatus;
use App\Models\DriverProfile;
use App\Models\Ride;
use App\Models\RideRequest;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FinalReviewFixesTest extends TestCase
{
    use RefreshDatabase;

    public function test_map_tooltips_are_built_as_text_not_html(): void
    {
        $js = file_get_contents(resource_path('js/map.js'));

        $this->assertStringNotContainsString('bindTooltip(m.label', $js);
        $this->assertStringNotContainsString('bindTooltip(campus.name', $js);
        $this->assertStringContainsString('textContent', $js);
    }

    public function test_cancelling_pending_request_on_full_ride_keeps_it_full(): void
    {
        $ride = Ride::factory()->create();
        $accepted = RideRequest::factory()->create(['ride_id' => $ride->id]);
        $pending = RideRequest::factory()->create(['ride_id' => $ride->id]);
        $this->actingAs($ride->driver)->post("/requests/{$accepted->id}/accept");

        $this->actingAs($pending->passenger)->post("/requests/{$pending->id}/cancel");

        $this->assertSame(RideStatus::Full, $ride->fresh()->status);
    }

    public function test_blocked_user_cannot_open_ride_page(): void
    {
        $ride = Ride::factory()->create();
        $me = User::factory()->create();
        $ride->driver->blocks()->attach($me->id);

        $this->actingAs($me)->get("/rides/{$ride->id}")->assertNotFound();
    }

    public function test_cannot_request_ride_of_suspended_driver_or_unapproved_vehicle(): void
    {
        $suspended = Ride::factory()->create(['driver_id' => User::factory()->approvedDriver()->suspended()]);
        $driver = User::factory()->approvedDriver()->create();
        $rejected = Ride::factory()->create(['driver_id' => $driver->id, 'vehicle_id' => Vehicle::factory()->for($driver)->state(['status' => VerificationStatus::Rejected])]);

        foreach ([$suspended, $rejected] as $ride) {
            [$lat, $lng] = $this->pinKmFromCampus(0.5, $ride->lat, $ride->lng);
            $this->actingAs(User::factory()->create())->post("/rides/{$ride->id}/requests", ['lat' => $lat, 'lng' => $lng])->assertSessionHasErrors('ride');
        }
        $this->assertSame(0, RideRequest::count());
    }

    public function test_rejected_applicant_can_apply_again(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        DriverProfile::factory()->for($user)->create(['status' => VerificationStatus::Rejected, 'admin_note' => 'Blurry SIM']);

        $this->actingAs($user)->get('/driver/apply')->assertSee('Send application');
        $this->post('/driver/apply', [
            'sim' => UploadedFile::fake()->image('sim.jpg'), 'ktm' => UploadedFile::fake()->image('ktm.jpg'),
            'stnk' => UploadedFile::fake()->image('stnk.jpg'), 'type' => 'motor', 'plate' => 'B 1 AA', 'model' => 'Beat', 'color' => 'Red',
        ])->assertSessionHasNoErrors();

        $profile = $user->fresh()->driverProfile;
        $this->assertSame(VerificationStatus::Pending, $profile->status);
        $this->assertNull($profile->admin_note);
        $this->assertSame(1, DriverProfile::where('user_id', $user->id)->count());
    }

    public function test_suspending_driver_cancels_their_upcoming_rides(): void
    {
        $ride = Ride::factory()->create();
        $req = RideRequest::factory()->create(['ride_id' => $ride->id]);
        $this->actingAs($ride->driver)->post("/requests/{$req->id}/accept");

        $this->actingAs(User::factory()->admin()->create())->post("/admin/users/{$ride->driver_id}/suspend");

        $this->assertSame(RideStatus::Cancelled, $ride->fresh()->status);
        $this->assertSame(RequestStatus::Cancelled, $req->fresh()->status);
    }
}
