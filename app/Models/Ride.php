<?php

namespace App\Models;

use App\Enums\Direction;
use App\Exceptions\RideRuleViolation;
use App\Notifications\RequestDecided;
use App\Notifications\RideCancelled;
use App\Notifications\RideRequested;
use App\Support\Geo;
use App\Support\Impact;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use App\Enums\RequestStatus;
use App\Enums\RideStatus;
use App\Enums\VerificationStatus;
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

    /** Who may see this ride outside search: women-only and block rules. Search applies the same rules in SQL. */
    public function isVisibleTo(User $viewer): bool
    {
        if ($viewer->isAdmin() || $viewer->id === $this->driver_id) {
            return true;
        }

        return (! $this->women_only || $viewer->isFemale())
            && ! in_array($this->driver_id, $viewer->blockedIdsBothWays(), true);
    }

    public function isActive(): bool
    {
        return in_array($this->status, [RideStatus::Open, RideStatus::Full, RideStatus::InProgress], true);
    }

    public function requestSeat(User $passenger, float $lat, float $lng, ?string $note): RideRequest
    {
        $request = $this->locked(function (Ride $ride) use ($passenger, $lat, $lng, $note) {
            $ride->ensure($passenger->id !== $ride->driver_id, 'You cannot request a seat on your own ride.');
            $ride->ensure($ride->status === RideStatus::Open, 'This ride is not taking requests.');
            $ride->ensure($ride->departure_at->isFuture(), 'This ride has already left.');
            $ride->ensure(! $ride->women_only || $passenger->isFemale(), 'This ride is for female students only.');
            $ride->ensure($ride->isVisibleTo($passenger), 'You cannot request this ride.');
            $ride->ensure(! $ride->driver->isSuspended() && $ride->vehicle->status === VerificationStatus::Approved, 'This ride is no longer available.');
            $ride->ensure(! $ride->requests()->where('passenger_id', $passenger->id)
                ->whereIn('status', [RequestStatus::Pending, RequestStatus::Accepted])->exists(), 'You already have a request on this ride.');
            $ride->ensure(Geo::km($ride->lat, $ride->lng, $lat, $lng) <= config('rideshare.match_radius_km'),
                'Your pin is too far from this ride\'s start point.');

            return $ride->requests()->create([
                'passenger_id' => $passenger->id,
                'lat' => $lat,
                'lng' => $lng,
                'distance_km' => Geo::kmToCampus($lat, $lng),
                'note' => $note,
            ]);
        });
        $this->driver->notify(new RideRequested($request));

        return $request;
    }

    public function accept(RideRequest $request): void
    {
        $decided = $this->locked(function (Ride $ride) use ($request) {
            $request = $ride->requests()->lockForUpdate()->findOrFail($request->id);
            $ride->ensure($request->status === RequestStatus::Pending, 'This request is no longer pending.');
            $ride->ensure($ride->status === RideStatus::Open && $ride->seatsLeft() > 0, 'No seats left on this ride.');
            $request->update(['status' => RequestStatus::Accepted]);
            if ($ride->seatsLeft() === 0) {
                $ride->update(['status' => RideStatus::Full]);
            }

            return $request;
        });
        $decided->passenger->notify(new RequestDecided($decided));
    }

    public function reject(RideRequest $request): void
    {
        $decided = $this->locked(function (Ride $ride) use ($request) {
            $request = $ride->requests()->lockForUpdate()->findOrFail($request->id);
            $ride->ensure($request->status === RequestStatus::Pending, 'This request is no longer pending.');
            $request->update(['status' => RequestStatus::Rejected]);

            return $request;
        });
        $decided->passenger->notify(new RequestDecided($decided));
    }

    public function cancelRequest(RideRequest $request): void
    {
        $this->locked(function (Ride $ride) use ($request) {
            $request = $ride->requests()->lockForUpdate()->findOrFail($request->id);
            $ride->ensure(in_array($request->status, [RequestStatus::Pending, RequestStatus::Accepted], true), 'This request is already closed.');
            $ride->ensure(in_array($ride->status, [RideStatus::Open, RideStatus::Full], true), 'The ride has already started.');
            $request->update(['status' => RequestStatus::Cancelled]);
            if ($ride->status === RideStatus::Full && $ride->seatsLeft() > 0) {
                $ride->update(['status' => RideStatus::Open]);
            }
        });
    }

    /** @return Collection<int, RideRequest> requests that were cancelled by this */
    public function cancel(): Collection
    {
        $affected = $this->locked(function (Ride $ride) {
            $ride->ensure(in_array($ride->status, [RideStatus::Open, RideStatus::Full], true), 'Only rides that have not started can be cancelled.');
            $affected = $ride->requests()->whereIn('status', [RequestStatus::Pending, RequestStatus::Accepted])->get();
            $ride->requests()->whereIn('id', $affected->pluck('id'))->update(['status' => RequestStatus::Cancelled]);
            $ride->update(['status' => RideStatus::Cancelled]);

            return $affected;
        });
        $affected->each(fn (RideRequest $r) => $r->passenger->notify(new RideCancelled($this)));

        return $affected;
    }

    public function start(): void
    {
        $this->locked(function (Ride $ride) {
            $ride->ensure(in_array($ride->status, [RideStatus::Open, RideStatus::Full], true), 'This ride cannot be started.');
            $opensAt = $ride->departure_at->copy()->subMinutes(config('rideshare.start_window_minutes'));
            $ride->ensure(now()->gte($opensAt), 'You can start the ride from '.$opensAt->format('H:i').'.');
            $ride->requests()->where('status', RequestStatus::Pending)->update(['status' => RequestStatus::Rejected]);
            $ride->update(['status' => RideStatus::InProgress]);
        });
    }

    /** @return Collection<int, Trip> */
    public function complete(): Collection
    {
        return $this->locked(function (Ride $ride) {
            $ride->ensure($ride->status === RideStatus::InProgress, 'Start the ride before completing it.');
            $type = $ride->vehicle->type;
            $trips = $ride->acceptedRequests()->get()->map(fn (RideRequest $r) => $ride->trips()->firstOrCreate(
                ['passenger_id' => $r->passenger_id],
                [
                    'distance_km' => $r->distance_km,
                    'co2_saved_kg' => Impact::co2SavedKg($type, $r->distance_km),
                    'money_saved_rp' => Impact::moneySaved($r->distance_km, $ride->fuel_per_seat),
                    'completed_at' => now(),
                ],
            ));
            $ride->update(['status' => RideStatus::Completed]);

            return $trips;
        });
    }

    private function ensure(bool $condition, string $message): void
    {
        if (! $condition) {
            throw new RideRuleViolation($message);
        }
    }

    /** Runs $fn inside a transaction with this ride's row locked and freshly loaded. */
    private function locked(callable $fn): mixed
    {
        $result = DB::transaction(fn () => $fn(static::lockForUpdate()->findOrFail($this->id)));
        $this->refresh();

        return $result;
    }
}
