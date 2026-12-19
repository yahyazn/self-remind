<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Schedule;
use App\Models\SchoolClass;
use App\Models\Task;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $stats = [
            'students' => User::where('role', User::ROLE_STUDENT)->where('is_active', true)->count(),
            'classes' => SchoolClass::count(),
            'active_tasks' => Task::where('due_at', '>=', now())->count(),
            'activities' => Activity::whereBetween('starts_at', [now(), now()->addDays(7)])->count(),
        ];

        $upcomingTasks = Task::with(['schoolClass', 'subject', 'user'])
            ->where('due_at', '>=', now())
            ->orderBy('due_at')
            ->limit(6)
            ->get();

        $todaySchedules = Schedule::with(['schoolClass', 'subject', 'user'])
            ->where('day_of_week', now()->isoWeekday())
            ->ordered()
            ->limit(8)
            ->get();

        $recentActivities = Activity::with(['schoolClass', 'user'])
            ->upcoming()
            ->limit(5)
            ->get();

        return view('admin.dashboard', compact('stats', 'upcomingTasks', 'todaySchedules', 'recentActivities'));
    }
}
