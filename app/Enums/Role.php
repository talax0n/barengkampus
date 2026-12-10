<?php

namespace App\Enums;

enum Role: string
{
    case Student = 'student';
    case Admin = 'admin';

    public function label(): string
    {
        return ucfirst(str_replace('_', ' ', $this->value));
    }
}
