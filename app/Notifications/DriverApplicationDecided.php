<?php

namespace App\Notifications;

use App\Models\DriverProfile;
use Illuminate\Notifications\Notification;

class DriverApplicationDecided extends Notification
{
    public function __construct(private DriverProfile $profile) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'message' => $this->profile->status->value === 'approved'
                ? 'Your driver application was approved. You can now offer rides.'
                : 'Your driver application was rejected: '.$this->profile->admin_note,
            'url' => route('driver.apply'),
        ];
    }
}
