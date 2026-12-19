<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/** Times are stored in UTC and shown in Libyan time. */
class LocalTime
{
    public static function of(CarbonInterface $time): Carbon
    {
        return Carbon::instance($time)->setTimezone(config('rabesh.timezone'));
    }

    /** Midnight in Libya, as a UTC time for database queries. */
    public static function startOfToday(): Carbon
    {
        return Carbon::now(config('rabesh.timezone'))->startOfDay()->setTimezone('UTC');
    }
}
