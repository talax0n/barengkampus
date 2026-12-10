<?php

namespace App\Models;

use App\Enums\Gender;
use App\Enums\RideStatus;
use App\Enums\Role;
use App\Enums\VerificationStatus;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'nim', 'faculty_id', 'gender', 'phone', 'home_lat', 'home_lng'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'suspended_at' => 'datetime',
            'password' => 'hashed',
            'gender' => Gender::class,
            'role' => Role::class,
            'home_lat' => 'float',
            'home_lng' => 'float',
        ];
    }

    public function faculty(): BelongsTo
    {
        return $this->belongsTo(Faculty::class);
    }

    public function driverProfile(): HasOne
    {
        return $this->hasOne(DriverProfile::class);
    }

    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class);
    }

    public function ridesAsDriver(): HasMany
    {
        return $this->hasMany(Ride::class, 'driver_id');
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(RideSchedule::class, 'driver_id');
    }

    public function rideRequests(): HasMany
    {
        return $this->hasMany(RideRequest::class, 'passenger_id');
    }

    public function blocks(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'blocks', 'blocker_id', 'blocked_id')->withTimestamps();
    }

    public function reviewsReceived(): HasMany
    {
        return $this->hasMany(Review::class, 'reviewee_id');
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    public function isFemale(): bool
    {
        return $this->gender === Gender::Female;
    }

    /** Suspends the account and cancels rides it was driving that have not started, so passengers are told. */
    public function suspend(): void
    {
        $this->forceFill(['suspended_at' => now()])->save();
        $this->ridesAsDriver()->whereIn('status', [RideStatus::Open, RideStatus::Full])->get()->each->cancel();
    }

    public function isSuspended(): bool
    {
        return $this->suspended_at !== null;
    }

    public function isApprovedDriver(): bool
    {
        return $this->driverProfile?->status === VerificationStatus::Approved;
    }

    /** @return array<int> */
    public function blockedIdsBothWays(): array
    {
        return Block::where('blocker_id', $this->id)->pluck('blocked_id')
            ->merge(Block::where('blocked_id', $this->id)->pluck('blocker_id'))
            ->unique()->values()->all();
    }

    public function averageRating(): ?float
    {
        $avg = $this->reviewsReceived()->avg('rating');

        return $avg === null ? null : round((float) $avg, 1);
    }

    public function whatsappUrl(): string
    {
        $digits = preg_replace('/\D/', '', $this->phone);

        return 'https://wa.me/'.(str_starts_with($digits, '0') ? '62'.substr($digits, 1) : $digits);
    }
}
