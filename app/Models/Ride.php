<?php

namespace App\Models;

use App\Enums\Direction;
use App\Enums\RequestStatus;
use App\Enums\RideStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ride extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'direction' => Direction::class,
            'status' => RideStatus::class,
            'departure_at' => 'datetime',
            'women_only' => 'boolean',
            'lat' => 'float',
            'lng' => 'float',
            'distance_km' => 'float',
        ];
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'driver_id');
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(RideSchedule::class, 'schedule_id');
    }

    public function requests(): HasMany
    {
        return $this->hasMany(RideRequest::class);
    }

    public function trips(): HasMany
    {
        return $this->hasMany(Trip::class);
    }

    public function acceptedRequests(): HasMany
    {
        return $this->requests()->where('status', RequestStatus::Accepted);
    }

    public function seatsLeft(): int
    {
        return max(0, $this->seats_offered - $this->acceptedRequests()->count());
    }

    public function routeLabel(): string
    {
        return $this->direction === Direction::ToCampus ? "{$this->area_label} → Campus" : "Campus → {$this->area_label}";
    }
}
