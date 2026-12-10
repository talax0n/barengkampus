<?php

namespace Tests\Feature;

use App\Enums\Direction;
use App\Enums\Gender;
use App\Enums\ReportStatus;
use App\Models\Faculty;
use App\Models\Report;
use App\Models\Review;
use App\Models\Ride;
use App\Models\Trip;
use App\Models\User;
use App\Queries\RideSearch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_passenger_and_driver_review_each_other_once(): void
    {
        $trip = Trip::factory()->create();
        $driver = $trip->ride->driver;

        $this->actingAs($trip->passenger)->post("/trips/{$trip->id}/reviews", ['rating' => 5, 'comment' => 'Great'])->assertSessionHasNoErrors();
        $this->actingAs($driver)->post("/trips/{$trip->id}/reviews", ['rating' => 4])->assertSessionHasNoErrors();
        $this->actingAs($trip->passenger)->post("/trips/{$trip->id}/reviews", ['rating' => 1])->assertSessionHasErrors('rating');

        $this->assertSame(5, Review::where('reviewer_id', $trip->passenger_id)->value('rating'));
        $this->assertSame($driver->id, Review::where('reviewer_id', $trip->passenger_id)->value('reviewee_id'));
        $this->assertSame($trip->passenger_id, Review::where('reviewer_id', $driver->id)->value('reviewee_id'));
        $this->assertSame(5.0, $driver->averageRating());
    }

    public function test_outsider_cannot_review_trip(): void
    {
        $trip = Trip::factory()->create();

        $this->actingAs(User::factory()->create())->post("/trips/{$trip->id}/reviews", ['rating' => 5])->assertForbidden();
    }

    public function test_rating_out_of_range_rejected(): void
    {
        $trip = Trip::factory()->create();
        $this->actingAs($trip->passenger);

        $this->post("/trips/{$trip->id}/reviews", ['rating' => 0])->assertSessionHasErrors('rating');
        $this->post("/trips/{$trip->id}/reviews", ['rating' => 6])->assertSessionHasErrors('rating');
    }

    public function test_my_trips_page_lists_trips_with_rate_button(): void
    {
        $trip = Trip::factory()->create();
        $trip->ride->update(['area_label' => 'Puri Indah']);

        $this->actingAs($trip->passenger)->get('/my/trips')->assertOk()->assertSee('Puri Indah')->assertSee('Rate');
    }

    public function test_report_creates_open_report(): void
    {
        $reported = User::factory()->create();

        $this->actingAs(User::factory()->create())->get("/users/{$reported->id}/report")->assertOk();
        $this->post("/users/{$reported->id}/reports", ['reason' => 'unsafe_driving', 'body' => 'Ran a red light'])->assertRedirect();

        $this->assertSame(ReportStatus::Open, Report::sole()->status);
        $this->assertSame($reported->id, Report::sole()->reported_id);
    }

    public function test_cannot_report_self(): void
    {
        $me = User::factory()->create();

        $this->actingAs($me)->post("/users/{$me->id}/reports", ['reason' => 'other', 'body' => 'x'])->assertSessionHasErrors('reason');
    }

    public function test_admin_actioned_with_suspend_suspends_user(): void
    {
        $report = Report::factory()->create();

        $this->actingAs(User::factory()->admin()->create())->get('/admin/reports')->assertOk()->assertSee('Drove too fast');
        $this->post("/admin/reports/{$report->id}/decide", ['status' => 'actioned', 'suspend' => '1', 'admin_note' => 'Confirmed'])->assertRedirect();

        $this->assertSame(ReportStatus::Actioned, $report->fresh()->status);
        $this->assertTrue($report->reported->fresh()->isSuspended());
    }

    public function test_admin_dismiss_does_not_suspend(): void
    {
        $report = Report::factory()->create();

        $this->actingAs(User::factory()->admin()->create())->post("/admin/reports/{$report->id}/decide", ['status' => 'dismissed']);

        $this->assertSame(ReportStatus::Dismissed, $report->fresh()->status);
        $this->assertFalse($report->reported->fresh()->isSuspended());
    }

    public function test_block_hides_rides_both_ways(): void
    {
        $ride = Ride::factory()->create();
        $me = User::factory()->create();

        $this->actingAs($me)->post("/users/{$ride->driver_id}/block")->assertRedirect();

        $this->assertCount(0, RideSearch::for($me, Direction::ToCampus, $ride->lat, $ride->lng, $ride->departure_at));
        $this->actingAs($me)->delete("/users/{$ride->driver_id}/block");
        $this->assertCount(1, RideSearch::for($me->fresh(), Direction::ToCampus, $ride->lat, $ride->lng, $ride->departure_at));
    }

    public function test_cannot_block_self(): void
    {
        $me = User::factory()->create();

        $this->actingAs($me)->post("/users/{$me->id}/block")->assertSessionHasErrors('block');
        $this->assertSame([], $me->blockedIdsBothWays());
    }

    public function test_admin_can_change_gender_and_suspend(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/admin/users')->assertOk()->assertSee($user->email);
        $this->post("/admin/users/{$user->id}/gender", ['gender' => 'female']);
        $this->post("/admin/users/{$user->id}/suspend");
        $this->assertSame(Gender::Female, $user->fresh()->gender);
        $this->assertTrue($user->fresh()->isSuspended());

        $this->post("/admin/users/{$user->id}/unsuspend");
        $this->assertFalse($user->fresh()->isSuspended());
    }

    public function test_student_cannot_change_gender_via_admin_route(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post("/admin/users/{$user->id}/gender", ['gender' => 'female'])->assertForbidden();
    }

    public function test_admin_cannot_suspend_self(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post("/admin/users/{$admin->id}/suspend")->assertSessionHasErrors('user');
        $this->assertFalse($admin->fresh()->isSuspended());
    }

    public function test_admin_manages_faculties(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->post('/admin/faculties', ['name' => 'School of Design'])->assertRedirect();
        $faculty = Faculty::where('name', 'School of Design')->sole();
        $this->patch("/admin/faculties/{$faculty->id}", ['name' => 'BINUS School of Design']);
        $this->get('/admin/faculties')->assertOk()->assertSee('BINUS School of Design');
    }
}
