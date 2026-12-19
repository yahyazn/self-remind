<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

class CronController extends Controller
{
    private const TASKS = [
        'setup' => 'ingataja:deploy-setup',
        'routine' => 'ingataja:send-routine-reminders',
        'reminders' => 'ingataja:send-reminders',
        'schedule' => 'ingataja:send-schedule-reminders',
    ];

    public function __invoke(Request $request, string $task): JsonResponse
    {
        $token = (string) config('app.cron_token');
        $provided = (string) $request->header('X-Cron-Token');

        abort_if($token === '' || ! hash_equals($token, $provided), 403, 'Token cron tidak valid.');
        abort_unless(isset(self::TASKS[$task]), 404, 'Task cron tidak dikenal.');

        $exitCode = Artisan::call(self::TASKS[$task]);
        $ok = $exitCode === 0;

        return response()->json([
            'ok' => $ok,
            'task' => $task,
            'output' => trim(Artisan::output()),
        ], $ok ? 200 : 500);
    }
}
