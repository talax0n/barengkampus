<?php

namespace Tests\Feature;

use App\Actions\GenerateScheduledRides;
use App\Models\Ride;
use App\Models\RideSchedule;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class RecurringRidesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2027-01-04 06:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function schedule(array $attrs = []): RideSchedule
    {
        return RideSchedule::factory()->create(['days' => [1, 3], 'time' => '07:00', 'starts_on' => '2027-01-01', 'ends_on' => '2027-06-30', ...$attrs]);
    }

    public function test_generates_next_7_days_on_selected_weekdays(): void
    {
        $this->schedule();

        $this->assertSame(3, GenerateScheduledRides::run(now()));
        $this->assertSame(
            ['2027-01-04 07:00', '2027-01-06 07:00', '2027-01-11 07:00'],
            Ride::orderBy('departure_at')->get()->map(fn ($r) => $r->departure_at->format('Y-m-d H:i'))->all(),
        );
    }

    public function test_second_run_creates_nothing(): void
    {
        $this->schedule();
        GenerateScheduledRides::run(now());

        $this->assertSame(0, GenerateScheduledRides::run(now()));
        $this->assertSame(3, Ride::count());
    }

    public function test_respects_ends_on_and_inactive(): void
    {
        $this->schedule(['ends_on' => '2027-01-05']);
        $this->schedule(['active' => false]);

        $this->assertSame(1, GenerateScheduledRides::run(now()));
    }

    public function test_skips_past_times_today(): void
    {
        $this->schedule(['time' => '05:30']);

        $this->assertSame(2, GenerateScheduledRides::run(now()));
    }

    public function test_skips_unapproved_vehicle_or_suspended_driver(): void
    {
        $driver = User::factory()->approvedDriver()->create();
        $this->schedule(['driver_id' => $driver->id, 'vehicle_id' => Vehicle::factory()->pending()->for($driver)]);
        $this->schedule(['driver_id' => User::factory()->approvedDriver()->suspended()]);

        $this->assertSame(0, GenerateScheduledRides::run(now()));
    }

    public function test_command_runs(): void
    {
        $this->schedule();

        $this->artisan('rides:generate')->assertExitCode(0);
        $this->assertSame(3, Ride::count());
    }

    public function test_driver_creates_schedule_and_rides_appear(): void
    {
        $driver = User::factory()->approvedDriver()->create();
        [$lat, $lng] = $this->pinKmFromCampus(6);

        $this->actingAs($driver)->get('/schedules')->assertOk();
        $this->post('/schedules', [
            'direction' => 'to_campus', 'lat' => $lat, 'lng' => $lng, 'area_label' => 'BSD City',
            'vehicle_id' => $driver->vehicles()->first()->id, 'seats_offered' => 1, 'fuel_per_seat' => 3000,
            'days' => [1, 3], 'time' => '07:00', 'starts_on' => '2027-01-04', 'ends_on' => '2027-03-31',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertSame(3, Ride::where('driver_id', $driver->id)->count());
        $this->assertEqualsWithDelta(6.0, Ride::first()->distance_km, 0.05);
    }

    public function test_schedule_validates_like_a_ride(): void
    {
        $driver = User::factory()->approvedDriver()->create();
        [$lat, $lng] = $this->pinKmFromCampus(6);

        $this->actingAs($driver)->post('/schedules', [
            'direction' => 'to_campus', 'lat' => $lat, 'lng' => $lng, 'area_label' => 'BSD',
            'vehicle_id' => $driver->vehicles()->first()->id, 'seats_offered' => 2, 'fuel_per_seat' => 999999,
            'days' => [8], 'time' => '25:00', 'starts_on' => '2027-01-04', 'ends_on' => '2027-01-01',
        ])->assertSessionHasErrors(['days.0', 'time', 'ends_on']);
    }

    public function test_pausing_schedule_stops_generation(): void
    {
        $schedule = $this->schedule();

        $this->actingAs($schedule->driver)->post("/schedules/{$schedule->id}/toggle")->assertRedirect();

        $this->assertFalse($schedule->fresh()->active);
        $this->assertSame(0, GenerateScheduledRides::run(now()));
    }

    public function test_other_driver_cannot_toggle_schedule(): void
    {
        $schedule = $this->schedule();

        $this->actingAs(User::factory()->approvedDriver()->create())->post("/schedules/{$schedule->id}/toggle")->assertForbidden();
    }
}
