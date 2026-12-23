<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\LifestyleChecklist;
use App\Services\LifestyleProgress;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LifestyleController extends Controller
{
    public function index(Request $request, LifestyleProgress $progress): View
    {
        $user = $request->user();

        $periodOptions = [
            7 => '7 hari terakhir',
            14 => '14 hari terakhir',
            30 => '30 hari terakhir',
        ];
        $period = $request->integer('period');
        $period = array_key_exists($period, $periodOptions) ? $period : 14;

        $end = now()->startOfDay();
        $start = $end->copy()->subDays($period - 1);

        $series = $progress->series($user, $start, $end);
        $summary = $progress->summary($series);

        $checklists = LifestyleChecklist::forUser($user->id)
            ->betweenDates($start, $end)
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('student.lifestyle.index', [
            'series' => $series,
            'summary' => $summary,
            'checklists' => $checklists,
            'period' => $period,
            'periodOptions' => $periodOptions,
            'start' => $start,
            'end' => $end,
        ]);
    }
}
