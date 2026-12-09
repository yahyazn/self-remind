<?php

namespace App\Console\Commands;

use App\Models\DailyRoutine;
use App\Models\ReminderDelivery;
use App\Notifications\RoutineReminder;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Throwable;

class SendRoutineReminders extends Command
{
    protected $signature = 'ingataja:send-routine-reminders';

    protected $description = 'Kirim pengingat jadwal harian klien sebelum kegiatan dimulai';

    public function handle(): int
    {
        $now = now();
        $windowStart = $now->copy()->subMinutes(max(1, (int) config('app.reminder_window_minutes', 5)));
        $sent = 0;

        DailyRoutine::with('user')
            ->where('is_active', true)
            ->each(function (DailyRoutine $routine) use ($now, $windowStart, &$sent) {
                $user = $routine->user;

                if (! $user || ! $user->is_active || ! $routine->appliesOn($now->isoWeekday())) {
                    return;
                }

                $reminderAt = Carbon::parse($routine->start_time)
                    ->subMinutes($routine->reminder_minutes_before);

                if ($reminderAt->lt($windowStart) || $reminderAt->gt($now)) {
                    return;
                }

                $delivery = ReminderDelivery::firstOrCreate(
                    ['dedupe_key' => "routine:{$routine->id}:user:{$user->id}:{$now->toDateString()}:{$reminderAt->format('H:i')}"],
                    [
                        'user_id' => $user->id,
                        'type' => 'routine',
                        'related_type' => DailyRoutine::class,
                        'related_id' => $routine->id,
                        'delivered_at' => now(),
                    ]
                );

                if (! $delivery->wasRecentlyCreated) {
                    return;
                }

                try {
                    $user->notify(new RoutineReminder($routine));
                    $sent++;
                } catch (Throwable $exception) {
                    $delivery->delete();
                    report($exception);
                }
            });

        $this->info("Pengingat jadwal harian terkirim: {$sent}.");

        return self::SUCCESS;
    }
}
