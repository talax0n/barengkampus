<?php

namespace Tests\Feature;

use App\Models\DriverProfile;
use App\Models\Faculty;
use App\Models\Trip;
use App\Models\User;
use App\Support\ImpactStats;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ImpactTest extends TestCase
{
    use RefreshDatabase;

    private User $me;

    protected function setUp(): void
    {
        parent::setUp();
        $sci = Faculty::factory()->create(['name' => 'School of Computer Science']);
        $biz = Faculty::factory()->create(['name' => 'BINUS Business School']);
        $this->me = User::factory()->create(['faculty_id' => $sci->id]);
        $other = User::factory()->create(['faculty_id' => $biz->id]);

        Trip::factory()->create(['passenger_id' => $this->me->id, 'distance_km' => 10, 'co2_saved_kg' => 1.0, 'money_saved_rp' => 30000, 'completed_at' => Carbon::parse('2027-01-04 08:00')]);
        Trip::factory()->create(['passenger_id' => $other->id, 'distance_km' => 5, 'co2_saved_kg' => 1.0, 'money_saved_rp' => 20000, 'completed_at' => Carbon::parse('2027-01-05 08:00')]);
        Trip::factory()->create(['passenger_id' => $other->id, 'distance_km' => 7.5, 'co2_saved_kg' => 1.5, 'money_saved_rp' => 25000, 'completed_at' => Carbon::parse('2027-01-12 08:00')]);
    }

    public function test_totals_sum_trips(): void
    {
        $this->assertSame(['trips' => 3, 'km' => 22.5, 'co2_kg' => 3.5, 'money_rp' => 75000], ImpactStats::totals());
    }

    public function test_personal_totals_only_mine(): void
    {
        $this->assertSame(['trips' => 1, 'km' => 10.0, 'co2_kg' => 1.0, 'money_rp' => 30000], ImpactStats::totals($this->me));
    }

    public function test_leaderboard_orders_faculties_by_co2(): void
    {
        $board = ImpactStats::facultyLeaderboard();

        $this->assertSame(['BINUS Business School', 'School of Computer Science'], $board->pluck('name')->all());
        $this->assertEqualsWithDelta([2.5, 1.0], $board->pluck('co2_kg')->all(), 0.001);
    }

    public function test_weekly_groups_by_iso_week(): void
    {
        Carbon::setTestNow('2027-01-13 12:00');
        $weeks = collect(ImpactStats::weekly(2))->keyBy('week');

        $this->assertEqualsWithDelta(2.0, $weeks['2027-W01']['co2_kg'], 0.001);
        $this->assertEqualsWithDelta(1.5, $weeks['2027-W02']['co2_kg'], 0.001);
        Carbon::setTestNow();
    }

    public function test_landing_and_impact_pages_public(): void
    {
        $this->get('/')->assertOk()->assertSee('3.5');
        $this->get('/impact')->assertOk()->assertSee('BINUS Business School');
    }

    public function test_dashboard_shows_personal_numbers(): void
    {
        $this->actingAs($this->me)->get('/dashboard')->assertOk()->assertSee('Rp 30.000');
    }

    public function test_admin_overview_shows_pending_counts(): void
    {
        DriverProfile::factory()->pending()->count(2)->create();

        $this->actingAs(User::factory()->admin()->create())->get('/admin')->assertOk()->assertSee('Pending drivers')->assertSeeInOrder(['Pending drivers', '2']);
    }
}
