<?php

namespace App\Helpers;

use Carbon\Carbon;

class ProrationHelper
{
    /**
     * Calculate the prorated amount for a given period.
     *
     * @param float $monthlyAmount
     * @param Carbon $startDate
     * @param Carbon $endDate
     * @return float
     */
    public static function calculateProratedAmount(float $monthlyAmount, Carbon $startDate, Carbon $endDate): float
    {
        $daysInMonth = $startDate->daysInMonth;
        $dailyRate = $monthlyAmount / $daysInMonth;
        
        $daysToCharge = $startDate->diffInDays($endDate) + 1; // Inclusive of start day

        return round($dailyRate * $daysToCharge, 2);
    }
}
