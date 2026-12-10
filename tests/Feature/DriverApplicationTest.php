<?php

namespace Tests\Feature;

use App\Enums\VehicleType;
use App\Enums\VerificationStatus;
use App\Models\DriverProfile;
use App\Models\User;
use App\Models\Vehicle;
use App\Notifications\DriverApplicationDecided;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DriverApplicationTest extends TestCase
{
    use RefreshDatabase;

    private function application(array $overrides = []): array
    {
        return array_merge([
            'sim' => UploadedFile::fake()->image('sim.jpg'),
            'ktm' => UploadedFile::fake()->image('ktm.jpg'),
            'stnk' => UploadedFile::fake()->image('stnk.jpg'),
            'type' => 'motor',
            'plate' => 'B 1234 XYZ',
            'model' => 'Honda Vario',
            'color' => 'Black',
            'seats' => 2,
        ], $overrides);
    }

    public function test_student_applies_with_sim_ktm_and_first_vehicle(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        $this->actingAs($user)->post('/driver/apply', $this->application())->assertRedirect();

        $profile = $user->fresh()->driverProfile;
        $this->assertSame(VerificationStatus::Pending, $profile->status);
        $vehicle = $user->vehicles()->first();
        $this->assertSame(VerificationStatus::Pending, $vehicle->status);
        Storage::disk('local')->assertExists([$profile->sim_path, $profile->ktm_path, $vehicle->stnk_path]);
    }

    public function test_cannot_apply_twice(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        DriverProfile::factory()->pending()->for($user)->create();

        $this->actingAs($user)->post('/driver/apply', $this->application())->assertSessionHasErrors('sim');
    }

    public function test_admin_approves_driver_and_vehicle(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $profile = DriverProfile::factory()->pending()->for($user)->create();
        $vehicle = Vehicle::factory()->pending()->for($user)->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post("/admin/drivers/{$profile->id}/decide", ['decision' => 'approved'])->assertRedirect();
        $this->actingAs($admin)->post("/admin/vehicles/{$vehicle->id}/decide", ['decision' => 'approved'])->assertRedirect();

        $this->assertSame(VerificationStatus::Approved, $profile->fresh()->status);
        $this->assertNotNull($profile->fresh()->reviewed_at);
        $this->assertSame(VerificationStatus::Approved, $vehicle->fresh()->status);
        Notification::assertSentTo($user, DriverApplicationDecided::class);
    }

    public function test_reject_requires_note(): void
    {
        $profile = DriverProfile::factory()->pending()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->post("/admin/drivers/{$profile->id}/decide", ['decision' => 'rejected'])
            ->assertSessionHasErrors('admin_note');
    }

    public function test_student_cannot_decide(): void
    {
        $profile = DriverProfile::factory()->pending()->create();

        $this->actingAs(User::factory()->create())
            ->post("/admin/drivers/{$profile->id}/decide", ['decision' => 'approved'])->assertForbidden();
    }

    public function test_owner_and_admin_can_view_document_others_get_403(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        Storage::disk('local')->put('documents/sim-x.jpg', 'img');
        $profile = DriverProfile::factory()->for($owner)->create(['sim_path' => 'documents/sim-x.jpg']);

        $this->actingAs($owner)->get("/documents/sim/{$profile->id}")->assertOk();
        $this->actingAs(User::factory()->admin()->create())->get("/documents/sim/{$profile->id}")->assertOk();
        $this->actingAs(User::factory()->create())->get("/documents/sim/{$profile->id}")->assertForbidden();
    }

    public function test_pending_driver_cannot_open_offer_ride(): void
    {
        $user = User::factory()->create();
        DriverProfile::factory()->pending()->for($user)->create();

        $this->actingAs($user)->get('/rides/create')->assertForbidden();
    }

    public function test_motor_seats_forced_to_2_and_car_max_8(): void
    {
        Storage::fake('local');
        $user = User::factory()->approvedDriver()->create();

        $this->actingAs($user)->post('/vehicles', [
            'stnk' => UploadedFile::fake()->image('s.jpg'), 'type' => 'motor', 'plate' => 'B 1 A', 'model' => 'Beat', 'color' => 'Red', 'seats' => 5,
        ])->assertSessionHasNoErrors();
        $this->assertSame(2, $user->vehicles()->latest('id')->first()->seats);

        $this->actingAs($user)->post('/vehicles', [
            'stnk' => UploadedFile::fake()->image('s.jpg'), 'type' => 'car', 'plate' => 'B 2 A', 'model' => 'Avanza', 'color' => 'White', 'seats' => 9,
        ])->assertSessionHasErrors('seats');
    }

    public function test_vehicle_added_later_starts_pending(): void
    {
        Storage::fake('local');
        $user = User::factory()->approvedDriver()->create();

        $this->actingAs($user)->post('/vehicles', [
            'stnk' => UploadedFile::fake()->image('s.jpg'), 'type' => 'car', 'plate' => 'B 3 A', 'model' => 'Avanza', 'color' => 'White', 'seats' => 7,
        ]);

        $this->assertSame(VerificationStatus::Pending, $user->vehicles()->where('type', VehicleType::Car)->first()->status);
    }

    public function test_upload_must_be_image_or_pdf(): void
    {
        Storage::fake('local');

        $this->actingAs(User::factory()->create())
            ->post('/driver/apply', $this->application(['sim' => UploadedFile::fake()->create('x.exe', 10)]))
            ->assertSessionHasErrors('sim');
    }

    public function test_driver_and_admin_pages_render(): void
    {
        $user = User::factory()->create();
        DriverProfile::factory()->pending()->for($user)->create();
        Vehicle::factory()->pending()->for($user)->create(['plate' => 'B 77 ZZ']);

        $this->actingAs(User::factory()->create())->get('/driver/apply')->assertOk()->assertSee('Become a driver');
        $this->actingAs($user)->get('/driver/apply')->assertOk()->assertSee('Pending');
        $this->actingAs($user)->get('/vehicles')->assertOk()->assertSee('B 77 ZZ');
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get('/admin/drivers')->assertOk()->assertSee($user->name);
        $this->actingAs($admin)->get('/admin/vehicles')->assertOk()->assertSee('B 77 ZZ');
    }
}
