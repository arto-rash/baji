<?php

namespace App\Support;

use App\Models\PeriodLog;
use Illuminate\Support\Collection;

class Cycle
{
    public const DEFAULT_CYCLE = 28;

    public const DEFAULT_LENGTH = 5;

    /** Gaps outside this range are a missed log, not a cycle, so they stay out of the average. */
    private const MIN_GAP = 15;

    private const MAX_GAP = 60;

    /** @param Collection<int, PeriodLog> $logs newest first */
    public static function stats(Collection $logs): array
    {
        $gaps = $logs->sliding(2)
            ->map(fn ($pair) => (int) $pair->last()->started_on->diffInDays($pair->first()->started_on))
            ->filter(fn (int $gap) => $gap >= self::MIN_GAP && $gap <= self::MAX_GAP)
            ->take(6);
        $lengths = $logs->filter->ended_on
            ->map(fn (PeriodLog $l) => (int) $l->started_on->diffInDays($l->ended_on) + 1)
            ->take(6);

        $cycle = $gaps->isEmpty() ? self::DEFAULT_CYCLE : (int) round($gaps->avg());
        $length = $lengths->isEmpty() ? self::DEFAULT_LENGTH : (int) round($lengths->avg());
        $latest = $logs->first();

        return [
            'average_cycle' => $cycle,
            'average_length' => $length,
            'estimated' => $gaps->isEmpty(),
            'predicted' => $latest ? collect([1, 2, 3])->map(fn (int $n) => [
                'start' => $latest->started_on->copy()->addDays($cycle * $n)->toDateString(),
                'end' => $latest->started_on->copy()->addDays($cycle * $n + $length - 1)->toDateString(),
            ])->all() : [],
        ];
    }
}
