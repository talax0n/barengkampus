<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\RedirectResponse;

class RideRuleViolation extends Exception
{
    public function render(): RedirectResponse
    {
        return back()->withErrors(['ride' => $this->getMessage()]);
    }
}
