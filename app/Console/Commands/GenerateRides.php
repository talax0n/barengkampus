<?php

namespace App\Console\Commands;

use App\Actions\GenerateScheduledRides;
use Illuminate\Console\Command;

class GenerateRides extends Command
{
    protected $signature = 'rides:generate';

    protected $description = 'Create upcoming rides from active recurring schedules';

    public function handle(): int
    {
        $this->info(GenerateScheduledRides::run(now()).' ride(s) created.');

        return self::SUCCESS;
    }
}
