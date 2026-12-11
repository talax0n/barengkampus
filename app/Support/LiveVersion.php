<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * One token that changes whenever any model is saved or deleted.
 * Open pages poll it (GET /live) and refresh themselves when it changes.
 *
 * ponytail: one global version, so every open page re-fetches on any change anywhere.
 * Fine for a campus demo; at scale switch to per-user broadcast channels (Pusher/Reverb + Echo).
 */
class LiveVersion
{
    private static bool $dirty = false;

    public static function current(): string
    {
        return (string) Cache::get('live-version', '0');
    }

    public static function touch(): void
    {
        self::$dirty = true;
    }

    /** Called once when the request or command ends, so a seeder with 1000 saves writes once. */
    public static function flush(): void
    {
        if (self::$dirty) {
            Cache::forever('live-version', Str::random(12));
            self::$dirty = false;
        }
    }
}
