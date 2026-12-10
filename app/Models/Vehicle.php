<?php

namespace App\Models;

use App\Enums\VehicleType;
use App\Enums\VerificationStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Vehicle extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['type' => VehicleType::class, 'status' => VerificationStatus::class];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeApproved(Builder $query): void
    {
        $query->where('status', VerificationStatus::Approved);
    }

    public function maxPassengerSeats(): int
    {
        return $this->type === VehicleType::Motor ? 1 : $this->seats - 1;
    }

    public function label(): string
    {
        return "{$this->model} · {$this->plate}";
    }
}
