<?php

namespace App\Enums;

enum Direction: string
{
    case ToCampus = 'to_campus';
    case FromCampus = 'from_campus';

    public function label(): string
    {
        return ucfirst(str_replace('_', ' ', $this->value));
    }
}
