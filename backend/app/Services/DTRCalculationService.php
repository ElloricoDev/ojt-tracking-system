<?php

namespace App\Services;

use Illuminate\Support\Carbon;

class DTRCalculationService
{
    public function calculateRenderedHours(Carbon $timeIn, Carbon $timeOut): float
    {
        $minutes = max(0, $timeIn->diffInMinutes($timeOut, false));

        return round($minutes / 60, 2);
    }

    public function isLate(Carbon $timeIn): bool
    {
        $cutoff = config('ojt.late_cutoff', '08:15:00');
        $cutoffTime = Carbon::createFromFormat('H:i:s', $cutoff, $timeIn->timezone)
            ->setDate($timeIn->year, $timeIn->month, $timeIn->day);

        return $timeIn->greaterThan($cutoffTime);
    }

    public function isMissingTimeout(?Carbon $timeOut): bool
    {
        return $timeOut === null;
    }
}
