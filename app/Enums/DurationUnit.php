<?php

namespace App\Enums;

use Carbon\CarbonInterface;

enum DurationUnit: string
{
    case Days = 'days';
    case Weeks = 'weeks';
    case Months = 'months';
    case Years = 'years';

    public function label(int $value): string
    {
        $singular = rtrim($this->value, 's');

        return $value.' '.($value === 1 ? $singular : $this->value);
    }

    /** Add a duration of $value units to a date. */
    public function addTo(CarbonInterface $date, int $value): CarbonInterface
    {
        return match ($this) {
            self::Days => $date->copy()->addDays($value),
            self::Weeks => $date->copy()->addWeeks($value),
            self::Months => $date->copy()->addMonthsNoOverflow($value),
            self::Years => $date->copy()->addYearsNoOverflow($value),
        };
    }
}
