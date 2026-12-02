<?php

use Carbon\Carbon;
use Carbon\CarbonInterface;

if (! function_exists('format_ist')) {
    /**
     * Format a datetime in India Standard Time (Asia/Kolkata).
     * App/DB timestamps are UTC; this converts for display.
     */
    function format_ist(null|string|\DateTimeInterface|CarbonInterface $date, string $format = 'M d, H:i'): string
    {
        if ($date === null || $date === '') {
            return '—';
        }

        if ($date instanceof CarbonInterface) {
            return $date->copy()->timezone('Asia/Kolkata')->format($format);
        }

        if ($date instanceof \DateTimeInterface) {
            return Carbon::instance(\DateTimeImmutable::createFromInterface($date))
                ->timezone('Asia/Kolkata')
                ->format($format);
        }

        return Carbon::parse((string) $date, 'UTC')
            ->timezone('Asia/Kolkata')
            ->format($format);
    }
}
