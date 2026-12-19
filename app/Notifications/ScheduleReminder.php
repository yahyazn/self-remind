<?php

namespace App\Notifications;

use App\Models\Schedule;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

class ScheduleReminder extends Notification
{
    use Queueable;

    public function __construct(public Schedule $schedule) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', WebPushChannel::class];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $startTime = substr($this->schedule->start_time, 0, 5);
        $location = $this->schedule->room ? ' di '.$this->schedule->room : '';

        return [
            'title' => 'Jadwal Pelajaran: '.$this->schedule->subject_label,
            'message' => 'Pelajaran '.$this->schedule->subject_label.' dimulai pukul '.$startTime.$location.'.',
            'url' => '/klien/jadwal',
            'type' => 'schedule',
            'schedule_id' => $this->schedule->id,
        ];
    }

    public function toWebPush(object $notifiable, Notification $notification): WebPushMessage
    {
        $startTime = substr($this->schedule->start_time, 0, 5);
        $body = $this->schedule->subject_label.' - '.$startTime
            .($this->schedule->room ? ' di '.$this->schedule->room : '');

        return (new WebPushMessage)
            ->title('Jadwal Pelajaran')
            ->body($body)
            ->icon('/icons/icon-192.png')
            ->badge('/icons/badge-72.png')
            ->tag('jadwal-'.$this->schedule->id)
            ->data(['url' => '/klien/jadwal'])
            ->action('Lihat jadwal', 'open');
    }
}
