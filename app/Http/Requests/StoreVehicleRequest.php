<?php

namespace App\Http\Requests;

use App\Enums\VehicleType;
use App\Models\Document;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreVehicleRequest extends FormRequest
{
    public const DOCUMENT_RULES = ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:1200'];

    public function rules(): array
    {
        return [
            'stnk' => self::DOCUMENT_RULES,
            'type' => ['required', Rule::enum(VehicleType::class)],
            'plate' => ['required', 'string', 'max:15'],
            'model' => ['required', 'string', 'max:60'],
            'color' => ['required', 'string', 'max:30'],
            'seats' => ['required_if:type,car', 'nullable', 'integer', 'between:2,8'],
        ];
    }

    /** @return array<string, mixed> */
    public function vehicleAttributes(): array
    {
        $type = VehicleType::from($this->input('type'));

        return [
            'type' => $type,
            'plate' => strtoupper($this->input('plate')),
            'model' => $this->input('model'),
            'color' => $this->input('color'),
            'seats' => $type === VehicleType::Motor ? 2 : (int) $this->input('seats'),
            'stnk_path' => Document::storeUpload($this->file('stnk')),
        ];
    }
}
