<?php

namespace App\Http\Requests;

use App\Enums\Direction;
use App\Models\Vehicle;
use App\Support\Geo;
use App\Support\Impact;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreRideRequest extends FormRequest
{
    /** Rules shared by one-off rides and recurring schedules. */
    public function sharedRules(): array
    {
        return [
            'direction' => ['required', Rule::enum(Direction::class)],
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'area_label' => ['required', 'string', 'max:60'],
            'vehicle_id' => ['required', 'integer'],
            'seats_offered' => ['required', 'integer', 'min:1'],
            'fuel_per_seat' => ['required', 'integer', 'min:0'],
            'women_only' => ['boolean'],
            'note' => ['nullable', 'string', 'max:300'],
        ];
    }

    public function rules(): array
    {
        return [...$this->sharedRules(), 'departure_at' => ['required', 'date', 'after:now']];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            $vehicle = Vehicle::approved()->where('user_id', $this->user()->id)->find($this->input('vehicle_id'));
            if (! $vehicle) {
                $validator->errors()->add('vehicle_id', 'Pick one of your approved vehicles.');

                return;
            }
            if ($this->integer('seats_offered') > $vehicle->maxPassengerSeats()) {
                $validator->errors()->add('seats_offered', "This vehicle can take at most {$vehicle->maxPassengerSeats()} passenger(s).");
            }
            $cap = Impact::fuelCapPerSeat($vehicle->type, $this->distanceKm());
            if ($this->integer('fuel_per_seat') > $cap) {
                $validator->errors()->add('fuel_per_seat', 'Fuel contribution can be at most Rp '.number_format($cap, 0, ',', '.').' per seat for this distance.');
            }
            if ($this->boolean('women_only') && ! $this->user()->isFemale()) {
                $validator->errors()->add('women_only', 'Only female drivers can offer women-only rides.');
            }
        }];
    }

    public function distanceKm(): float
    {
        return Geo::kmToCampus((float) $this->input('lat'), (float) $this->input('lng'));
    }

    /** @return array<string, mixed> */
    public function rideAttributes(): array
    {
        return [
            ...collect($this->validated())->only(['direction', 'lat', 'lng', 'area_label', 'vehicle_id', 'seats_offered', 'fuel_per_seat', 'note'])->all(),
            'women_only' => $this->boolean('women_only'),
            'distance_km' => $this->distanceKm(),
        ];
    }
}
