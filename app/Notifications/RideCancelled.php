<?php

namespace App\Notifications;

use App\Models\Ride;
use Illuminate\Notifications\Notification;

class RideCancelled extends Notification
{
    public function __construct(private Ride $ride) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'message' => "{$this->ride->driver->name} cancelled the ride {$this->ride->routeLabel()} ({$this->ride->departure_at->format('D j M H:i')}). Find another ride.",
            'url' => route('rides.search'),
        ];
    }
}
