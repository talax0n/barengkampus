<?php

namespace App\Enums;

enum VehicleType: string
{
    case Motor = 'motor';
    case Car = 'car';

    public function label(): string
    {
        return ucfirst(str_replace('_', ' ', $this->value));
    }
}
