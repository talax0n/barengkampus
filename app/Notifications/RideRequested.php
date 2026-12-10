<?php

namespace App\Notifications;

use App\Models\RideRequest;
use Illuminate\Notifications\Notification;

class RideRequested extends Notification
{
    public function __construct(private RideRequest $request) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $ride = $this->request->ride;

        return [
            'message' => "{$this->request->passenger->name} requested a seat on {$ride->routeLabel()} ({$ride->departure_at->format('D j M H:i')}).",
            'url' => route('rides.show', $ride),
        ];
    }
}
