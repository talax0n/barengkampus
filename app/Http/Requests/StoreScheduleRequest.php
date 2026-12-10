<?php

namespace App\Http\Requests;

class StoreScheduleRequest extends StoreRideRequest
{
    public function rules(): array
    {
        return [
            ...$this->sharedRules(),
            'days' => ['required', 'array', 'min:1'],
            'days.*' => ['integer', 'between:1,7', 'distinct'],
            'time' => ['required', 'date_format:H:i'],
            'starts_on' => ['required', 'date', 'after_or_equal:today'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
        ];
    }

    /** @return array<string, mixed> */
    public function scheduleAttributes(): array
    {
        $attrs = $this->rideAttributes();
        unset($attrs['note'], $attrs['distance_km']);

        return [
            ...$attrs,
            'days' => array_map('intval', $this->input('days')),
            'time' => $this->input('time'),
            'starts_on' => $this->input('starts_on'),
            'ends_on' => $this->input('ends_on'),
        ];
    }
}
