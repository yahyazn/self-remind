<?php

namespace App\Console\Commands;

use App\Models\Activity;
use App\Models\ReminderDelivery;
use App\Models\Task;
use App\Models\User;
use App\Notifications\ActivityReminder;
use App\Notifications\TaskReminder;
use Illuminate\Console\Command;
use Throwable;

class SendReminders extends Command
{
    protected $signature = 'ingataja:send-reminders {--hours=24 : Rentang waktu pengingat dalam jam}';

    protected $description = 'Kirim pengingat tugas dan kegiatan yang akan datang kepada klien';

    public function handle(): int
    {
        $hours = max(1, (int) $this->option('hours'));
        $now = now();
        $until = $now->copy()->addHours($hours);

        $taskCount = $this->sendTaskReminders($now, $until);
        $activityCount = $this->sendActivityReminders($now, $until);

        $this->info("Pengingat terkirim: {$taskCount} tugas, {$activityCount} kegiatan.");

        return self::SUCCESS;
    }

    private function sendTaskReminders($now, $until): int
    {
        $sent = 0;

        Task::with('subject')
            ->whereBetween('due_at', [$now, $until])
            ->orderBy('due_at')
            ->each(function (Task $task) use ($now, &$sent) {
                $students = User::where('role', User::ROLE_STUDENT)
                    ->where('is_active', true)
                    ->when($task->user_id, fn ($query) => $query->whereKey($task->user_id))
                    ->when(! $task->user_id, fn ($query) => $query->where('school_class_id', $task->school_class_id))
                    ->whereDoesntHave('taskCompletions', fn ($query) => $query->where('task_id', $task->id))
                    ->get();

                foreach ($students as $student) {
                    $delivery = ReminderDelivery::firstOrCreate(
                        ['dedupe_key' => "task:{$task->id}:user:{$student->id}:{$now->toDateString()}"],
                        [
                            'user_id' => $student->id,
                            'type' => 'task',
                            'related_type' => Task::class,
                            'related_id' => $task->id,
                            'delivered_at' => now(),
                        ]
                    );

                    if (! $delivery->wasRecentlyCreated) {
                        continue;
                    }

                    try {
                        $student->notify(new TaskReminder($task));
                        $sent++;
                    } catch (Throwable $exception) {
                        $delivery->delete();
                        report($exception);
                    }
                }
            });

        return $sent;
    }

    private function sendActivityReminders($now, $until): int
    {
        $sent = 0;

        Activity::whereBetween('starts_at', [$now, $until])
            ->orderBy('starts_at')
            ->each(function (Activity $activity) use ($now, &$sent) {
                $students = User::where('role', User::ROLE_STUDENT)
                    ->where('is_active', true)
                    ->when($activity->user_id, fn ($query) => $query->whereKey($activity->user_id))
                    ->when(! $activity->user_id && $activity->school_class_id, fn ($query) => $query
                        ->where('school_class_id', $activity->school_class_id))
                    ->get();

                foreach ($students as $student) {
                    $delivery = ReminderDelivery::firstOrCreate(
                        ['dedupe_key' => "activity:{$activity->id}:user:{$student->id}:{$now->toDateString()}"],
                        [
                            'user_id' => $student->id,
                            'type' => 'activity',
                            'related_type' => Activity::class,
                            'related_id' => $activity->id,
                            'delivered_at' => now(),
                        ]
                    );

                    if (! $delivery->wasRecentlyCreated) {
                        continue;
                    }

                    try {
                        $student->notify(new ActivityReminder($activity));
                        $sent++;
                    } catch (Throwable $exception) {
                        $delivery->delete();
                        report($exception);
                    }
                }
            });

        return $sent;
    }
}
