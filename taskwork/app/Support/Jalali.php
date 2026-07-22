<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Hekmatinasser\Verta\Verta;

/**
 * Server-side Jalali formatting (spec §3: store Gregorian, display Jalali).
 */
class Jalali
{
    public static function date(?CarbonInterface $date): ?string
    {
        return $date === null ? null : Verta::instance($date)->format('Y/m/d');
    }

    public static function dateTime(?CarbonInterface $date): ?string
    {
        return $date === null ? null : Verta::instance($date)->format('Y/m/d - H:i');
    }

    public static function time(?CarbonInterface $date): ?string
    {
        return $date === null ? null : Verta::instance($date)->format('H:i');
    }

    /** «دوشنبه ۱۵ تیر» */
    public static function dayLabel(?CarbonInterface $date): ?string
    {
        return $date === null ? null : Verta::instance($date)->format('l j F');
    }

    /** «۱۴ ساعت قبل» */
    public static function relative(?CarbonInterface $date): ?string
    {
        return $date === null ? null : Verta::instance($date)->formatDifference();
    }
}
