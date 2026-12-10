<?php

namespace App\Http\Controllers\Admin;

use App\Enums\VerificationStatus;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

trait ReviewDecision
{
    /** @return array{status: VerificationStatus, admin_note: ?string} */
    private function decision(Request $request): array
    {
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
            'admin_note' => ['required_if:decision,rejected', 'nullable', 'string', 'max:500'],
        ]);

        return ['status' => VerificationStatus::from($data['decision']), 'admin_note' => $data['admin_note'] ?? null];
    }
}
