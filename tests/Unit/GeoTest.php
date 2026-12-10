<?php

namespace Tests\Unit;

use App\Support\Geo;
use Tests\TestCase;

class GeoTest extends TestCase
{
    public function test_one_degree_of_longitude_at_equator_is_about_111_km(): void
    {
        $this->assertEqualsWithDelta(111.19, Geo::km(0, 0, 0, 1), 0.01);
    }

    public function test_distance_from_campus_to_campus_is_zero(): void
    {
        $this->assertSame(0.0, Geo::kmToCampus(-6.2236284, 106.6492196));
    }
}
