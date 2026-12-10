<?php

namespace Database\Factories;

use App\Enums\ReportStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ReportFactory extends Factory
{
    public function definition(): array
    {
        return [
            'reporter_id' => User::factory(),
            'reported_id' => User::factory(),
            'reason' => 'unsafe_driving',
            'body' => 'Drove too fast.',
            'status' => ReportStatus::Open,
        ];
    }
}
