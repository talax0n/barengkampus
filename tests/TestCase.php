<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** A pin due north of campus at the given distance. @return array{0: float, 1: float} */
    protected function pinKmFromCampus(float $km, ?float $fromLat = null, ?float $fromLng = null): array
    {
        return [($fromLat ?? config('campus.lat')) + $km / 111.19, $fromLng ?? config('campus.lng')];
    }

    //
}
