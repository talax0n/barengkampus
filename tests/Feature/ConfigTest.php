<?php

namespace Tests\Feature;

use Tests\TestCase;

class ConfigTest extends TestCase
{
    public function test_campus_and_rideshare_config_match_spec(): void
    {
        $this->assertSame('binus.ac.id', config('campus.email_domain'));
        $this->assertSame(-6.2236284, config('campus.lat'));
        $this->assertSame(106.6492196, config('campus.lng'));
        $this->assertSame(2, config('rideshare.match_radius_km'));
        $this->assertSame(30, config('rideshare.time_window_minutes'));
        $this->assertSame(['motor' => 500, 'car' => 1000], config('rideshare.fuel_rate_per_km'));
        $this->assertSame(['motor' => 0.10, 'car' => 0.20], config('rideshare.co2_kg_per_km'));
        $this->assertSame('Asia/Jakarta', config('app.timezone'));
    }
}
