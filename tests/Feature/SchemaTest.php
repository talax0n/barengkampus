<?php

namespace Tests\Feature;

use App\Enums\RideStatus;
use App\Enums\VerificationStatus;
use App\Models\Review;
use App\Models\Ride;
use App\Models\RideSchedule;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_ride_factory_creates_open_ride_with_approved_driver_and_vehicle(): void
    {
        $ride = Ride::factory()->create();

        $this->assertSame(RideStatus::Open, $ride->fresh()->status);
        $this->assertTrue($ride->driver->isApprovedDriver());
        $this->assertSame(VerificationStatus::Approved, $ride->vehicle->status);
    }

    public function test_schedule_and_departure_pair_is_unique(): void
    {
        $schedule = RideSchedule::factory()->create();
        $attrs = ['schedule_id' => $schedule->id, 'driver_id' => $schedule->driver_id,
            'vehicle_id' => $schedule->vehicle_id, 'departure_at' => '2027-01-04 07:00:00'];
        Ride::factory()->create($attrs);

        $this->expectException(UniqueConstraintViolationException::class);
        Ride::factory()->create($attrs);
    }

    public function test_one_review_per_trip_per_reviewer(): void
    {
        $trip = Trip::factory()->create();
        $attrs = ['trip_id' => $trip->id, 'reviewer_id' => $trip->passenger_id, 'reviewee_id' => $trip->ride->driver_id];
        Review::factory()->create($attrs);

        $this->expectException(UniqueConstraintViolationException::class);
        Review::factory()->create($attrs);
    }

    public function test_blocked_ids_cover_both_directions(): void
    {
        [$a, $b, $c] = User::factory()->count(3)->create();
        $a->blocks()->attach($b->id);
        $c->blocks()->attach($a->id);

        $this->assertEqualsCanonicalizing([$b->id, $c->id], $a->blockedIdsBothWays());
    }
}
