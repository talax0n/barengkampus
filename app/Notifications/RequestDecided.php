<?php

namespace App\Notifications;

use App\Enums\RequestStatus;
use App\Models\RideRequest;
use Illuminate\Notifications\Notification;

class RequestDecided extends Notification
{
    public function __construct(private RideRequest $request) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $ride = $this->request->ride;
        $verb = $this->request->status === RequestStatus::Accepted ? 'accepted' : 'declined';

        return [
            'message' => "{$ride->driver->name} {$verb} your seat on {$ride->routeLabel()} ({$ride->departure_at->format('D j M H:i')}).",
            'url' => route('rides.show', $ride),
        ];
    }
}
