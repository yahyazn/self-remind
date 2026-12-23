<?php

namespace App\Services;

use App\Models\LifestyleChecklist;
use App\Models\User;
use Illuminate\Support\Carbon;

class LifestyleProgress
{
    /**
     * @return list<array{date: Carbon, label: string, full_label: string, total: int, done: int, percent: int, has_data: bool}>
     */
    public function series(User $user, Carbon $start, Carbon $end): array
    {
        $start = $start->copy()->startOfDay();
        $end = $end->copy()->startOfDay();

        $entries = LifestyleChecklist::forUser($user->id)
            ->betweenDates($start, $end)
            ->get(['date', 'is_done']);

        $grouped = $entries->groupBy(fn (LifestyleChecklist $entry) => $entry->date->toDateString());

        $series = [];
        for ($day = $start->copy(); $day->lessThanOrEqualTo($end); $day->addDay()) {
            $dayEntries = $grouped->get($day->toDateString(), collect());
            $total = $dayEntries->count();
            $done = $dayEntries->where('is_done', true)->count();

            $series[] = [
                'date' => $day->copy(),
                'label' => $day->translatedFormat('d M'),
                'full_label' => $day->translatedFormat('l, d F Y'),
                'total' => $total,
                'done' => $done,
                'percent' => $total > 0 ? (int) round($done / $total * 100) : 0,
                'has_data' => $total > 0,
            ];
        }

        return $series;
    }

    /**
     * @param  array<int, array<string, mixed>>  $series
     * @return array{days: int, days_with_data: int, entries: int, done: int, pending: int, average: int, best_percent: int}
     */
    public function summary(array $series): array
    {
        $withData = array_values(array_filter($series, fn (array $day) => $day['has_data']));
        $entries = (int) array_sum(array_column($series, 'total'));
        $done = (int) array_sum(array_column($series, 'done'));
        $average = $withData !== []
            ? (int) round(array_sum(array_map(fn (array $day) => $day['percent'], $withData)) / count($withData))
            : 0;

        return [
            'days' => count($series),
            'days_with_data' => count($withData),
            'entries' => $entries,
            'done' => $done,
            'pending' => $entries - $done,
            'average' => $average,
            'best_percent' => $withData !== [] ? max(array_map(fn (array $day) => $day['percent'], $withData)) : 0,
        ];
    }
}
