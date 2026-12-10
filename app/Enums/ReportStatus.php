<?php

namespace App\Enums;

enum ReportStatus: string
{
    case Open = 'open';
    case Dismissed = 'dismissed';
    case Actioned = 'actioned';

    public function label(): string
    {
        return ucfirst(str_replace('_', ' ', $this->value));
    }
}
