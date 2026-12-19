<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Announcement;
use App\Models\Schedule;
use App\Models\Task;
use App\Models\TaskCompletion;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CalendarController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $classId = $user->school_class_id;

        $month = $this->parseMonth($request->string('month')->toString());
        $start = $month->copy()->startOfMonth();
        $end = $month->copy()->endOfMonth();

        $events = [];

        $schedules = Schedule::with('subject')
            ->visibleTo($user)
            ->ordered()
            ->get()
            ->groupBy('day_of_week');

        $activities = Activity::visibleTo($user)
            ->whereBetween('starts_at', [$start, $end])
            ->orderBy('starts_at')
            ->get();

        $tasks = Task::with('subject')
            ->visibleTo($user)
            ->whereBetween('due_at', [$start, $end])
            ->orderBy('due_at')
            ->get();

        $doneTaskIds = TaskCompletion::where('user_id', $user->id)
            ->whereIn('task_id', $tasks->pluck('id'))
            ->pluck('task_id')
            ->all();

        $announcements = Announcement::published()
            ->forClass($classId)
            ->whereBetween('published_at', [$start, $end])
            ->orderBy('published_at')
            ->get();

        for ($date = $start->copy(); $date->lte($end); $date->addDay()) {
            $key = $date->toDateString();

            foreach ($schedules->get($date->isoWeekday(), collect()) as $schedule) {
                $events[$key][] = [
                    'type' => 'jadwal',
                    'title' => $schedule->subject_label,
                    'subtitle' => trim(($schedule->user_id ? 'Pribadi - ' : '').($schedule->room ?? 'Ruang kelas').' - '.($schedule->teacher ?? '')),
                    'time' => $schedule->time_range,
                    'color' => $schedule->subject?->color ?? 'sky',
                    'sort' => $schedule->start_time,
                    'done' => false,
                ];
            }

            foreach ($activities->filter(fn ($activity) => $activity->starts_at->isSameDay($date)) as $activity) {
                $events[$key][] = [
                    'type' => 'kegiatan',
                    'title' => $activity->title,
                    'subtitle' => $activity->user_id ? 'Kegiatan pribadi' : ($activity->schoolClass?->label ?? 'Semua kelas'),
                    'time' => $activity->is_all_day ? 'Sepanjang hari' : $activity->starts_at->format('H:i'),
                    'color' => 'emerald',
                    'sort' => $activity->starts_at->format('H:i:s'),
                    'done' => false,
                ];
            }

            foreach ($tasks->filter(fn ($task) => $task->due_at->isSameDay($date)) as $task) {
                $events[$key][] = [
                    'type' => 'tugas',
                    'title' => $task->title,
                    'subtitle' => $task->subject?->name ?? ($task->user_id ? 'Tugas pribadi' : 'Tugas kelas'),
                    'time' => 'Tenggat '.$task->due_at->format('H:i'),
                    'color' => 'amber',
                    'sort' => $task->due_at->format('H:i:s'),
                    'done' => in_array($task->id, $doneTaskIds, true),
                ];
            }

            foreach ($announcements->filter(fn ($item) => $item->published_at->isSameDay($date)) as $announcement) {
                $events[$key][] = [
                    'type' => 'pengumuman',
                    'title' => $announcement->title,
                    'subtitle' => $announcement->schoolClass?->label ?? 'Semua kelas',
                    'time' => $announcement->published_at->format('H:i'),
                    'color' => 'violet',
                    'sort' => $announcement->published_at->format('H:i:s'),
                    'done' => false,
                ];
            }

            if (isset($events[$key])) {
                usort($events[$key], fn ($a, $b) => strcmp($a['sort'], $b['sort']));
            }
        }

        $gridStart = $start->copy()->startOfWeek(Carbon::MONDAY);
        $gridEnd = $end->copy()->endOfWeek(Carbon::SUNDAY);

        $days = [];

        for ($date = $gridStart->copy(); $date->lte($gridEnd); $date->addDay()) {
            $key = $date->toDateString();
            $days[] = [
                'date' => $key,
                'day' => $date->day,
                'in_month' => $date->month === $month->month,
                'is_today' => $date->isToday(),
                'events' => $events[$key] ?? [],
            ];
        }

        $defaultDay = $month->isSameMonth(now()) && now()->betweenIncluded($start, $end)
            ? now()->toDateString()
            : $start->toDateString();

        return view('student.calendar', [
            'month' => $month,
            'previousMonth' => $month->copy()->subMonthNoOverflow(),
            'nextMonth' => $month->copy()->addMonthNoOverflow(),
            'days' => $days,
            'events' => $events,
            'defaultDay' => $defaultDay,
        ]);
    }

    private function parseMonth(string $value): Carbon
    {
        if (preg_match('/^\d{4}-\d{2}$/', $value) === 1) {
            return Carbon::createFromFormat('Y-m-d', $value.'-01')->startOfMonth();
        }

        return now()->startOfMonth();
    }
}
