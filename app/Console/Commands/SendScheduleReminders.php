<?php

namespace App\Console\Commands;

use App\Models\ReminderDelivery;
use App\Models\Schedule;
use App\Models\User;
use App\Notifications\ScheduleReminder;
use Illuminate\Console\Command;
use Throwable;

class SendScheduleReminders extends Command
{
    protected $signature = 'ingataja:send-schedule-reminders';

    protected $description = 'Kirim notifikasi jadwal pelajaran saat jam mulai tiba';

    public function handle(): int
    {
        $now = now();
        $windowStart = $now->copy()->subMinutes(max(1, (int) config('app.reminder_window_minutes', 5)));
        $sent = 0;

        Schedule::with(['subject'])
            ->where('day_of_week', $now->isoWeekday())
            ->each(function (Schedule $schedule) use ($now, $windowStart, &$sent) {
                $startAt = $now->copy()->setTimeFromTimeString($schedule->start_time);

                if ($startAt->lt($windowStart) || $startAt->gt($now)) {
                    return;
                }

                $recipients = User::where('role', User::ROLE_STUDENT)
                    ->where('is_active', true)
                    ->when($schedule->user_id, fn ($query) => $query->whereKey($schedule->user_id))
                    ->when(! $schedule->user_id && $schedule->school_class_id, fn ($query) => $query
                        ->where('school_class_id', $schedule->school_class_id))
                    ->get();

                foreach ($recipients as $student) {
                    $delivery = ReminderDelivery::firstOrCreate(
                        ['dedupe_key' => "schedule:{$schedule->id}:user:{$student->id}:{$now->toDateString()}:{$schedule->start_time}"],
                        [
                            'user_id' => $student->id,
                            'type' => 'schedule',
                            'related_type' => Schedule::class,
                            'related_id' => $schedule->id,
                            'delivered_at' => now(),
                        ]
                    );

                    if (! $delivery->wasRecentlyCreated) {
                        continue;
                    }

                    try {
                        $student->notify(new ScheduleReminder($schedule));
                        $sent++;
                    } catch (Throwable $exception) {
                        $delivery->delete();
                        report($exception);
                    }
                }
            });

        $this->info("Notifikasi jadwal pelajaran terkirim: {$sent}.");

        return self::SUCCESS;
    }
}
