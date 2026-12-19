<?php

namespace Tests\Feature;

use App\Models\DailyRoutine;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DeploymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_mysql_connection_uses_wasmer_db_name_when_db_database_is_missing(): void
    {
        $originalDatabase = $_ENV['DB_DATABASE'] ?? null;
        $originalName = $_ENV['DB_NAME'] ?? null;

        try {
            unset($_ENV['DB_DATABASE'], $_SERVER['DB_DATABASE']);
            putenv('DB_DATABASE');
            $_ENV['DB_NAME'] = 'wasmer_database';
            $_SERVER['DB_NAME'] = 'wasmer_database';
            putenv('DB_NAME=wasmer_database');

            $config = require config_path('database.php');

            $this->assertSame('wasmer_database', $config['connections']['mysql']['database']);
        } finally {
            if ($originalDatabase !== null) {
                $_ENV['DB_DATABASE'] = $_SERVER['DB_DATABASE'] = $originalDatabase;
                putenv("DB_DATABASE={$originalDatabase}");
            }

            if ($originalName !== null) {
                $_ENV['DB_NAME'] = $_SERVER['DB_NAME'] = $originalName;
                putenv("DB_NAME={$originalName}");
            } else {
                unset($_ENV['DB_NAME'], $_SERVER['DB_NAME']);
                putenv('DB_NAME');
            }
        }
    }

    public function test_create_admin_accepts_password_option_without_prompting(): void
    {
        $this->artisan('ingataja:create-admin', [
            '--name' => 'Admin Opsi',
            '--username' => 'admin_opsi',
            '--email' => 'admin_opsi@example.test',
            '--password' => 'AdminOpsi2026!',
        ])->assertSuccessful();

        $admin = User::where('username', 'admin_opsi')->firstOrFail();

        $this->assertSame(User::ROLE_ADMIN, $admin->role);
        $this->assertTrue(Hash::check('AdminOpsi2026!', $admin->password));
    }

    public function test_deploy_setup_creates_admin_from_config_and_is_idempotent(): void
    {
        config([
            'app.admin_name' => 'Admin Wasmer',
            'app.admin_username' => 'admin_wasmer',
            'app.admin_email' => 'admin_wasmer@example.test',
            'app.admin_password' => 'AdminWasmer2026!',
            'app.seed_demo' => false,
        ]);

        $this->artisan('ingataja:deploy-setup')->assertSuccessful();

        $admin = User::where('username', 'admin_wasmer')->firstOrFail();

        $this->assertSame(User::ROLE_ADMIN, $admin->role);
        $this->assertTrue(Hash::check('AdminWasmer2026!', $admin->password));

        $this->artisan('ingataja:deploy-setup')->assertSuccessful();

        $this->assertSame(1, User::where('username', 'admin_wasmer')->count());
    }

    public function test_deploy_setup_seeds_demo_data_when_enabled(): void
    {
        config([
            'app.admin_name' => 'Admin Wasmer',
            'app.admin_username' => 'admin_wasmer',
            'app.admin_email' => 'admin_wasmer@example.test',
            'app.admin_password' => 'AdminWasmer2026!',
            'app.demo_username' => 'demo',
            'app.demo_password' => 'DemoWasmer2026!',
            'app.seed_demo' => true,
        ]);

        $this->artisan('ingataja:deploy-setup')->assertSuccessful();

        $demo = User::where('username', 'demo')->firstOrFail();

        $this->assertSame(User::ROLE_STUDENT, $demo->role);
        $this->assertTrue(Hash::check('DemoWasmer2026!', $demo->password));
        $this->assertSame(4, $demo->dailyRoutines()->count());
    }

    public function test_cron_endpoint_rejects_missing_or_invalid_token(): void
    {
        config(['app.cron_token' => 'rahasia-cron']);

        $this->getJson('/internal/cron/routine')->assertForbidden();
        $this->getJson('/internal/cron/routine', ['X-Cron-Token' => 'salah'])->assertForbidden();
    }

    public function test_cron_endpoint_rejects_unknown_task(): void
    {
        config(['app.cron_token' => 'rahasia-cron']);

        $this->getJson('/internal/cron/tidak-ada', ['X-Cron-Token' => 'rahasia-cron'])
            ->assertNotFound();
    }

    public function test_cron_endpoint_runs_routine_reminders(): void
    {
        config(['app.cron_token' => 'rahasia-cron']);

        $this->getJson('/internal/cron/routine', ['X-Cron-Token' => 'rahasia-cron'])
            ->assertOk()
            ->assertJson(['ok' => true]);
    }

    public function test_cron_endpoint_runs_schedule_reminders(): void
    {
        config(['app.cron_token' => 'rahasia-cron']);

        $this->getJson('/internal/cron/schedule', ['X-Cron-Token' => 'rahasia-cron'])
            ->assertOk()
            ->assertJson(['ok' => true]);
    }

    public function test_cron_endpoint_runs_deploy_setup(): void
    {
        config([
            'app.cron_token' => 'rahasia-cron',
            'app.admin_name' => 'Admin Cron',
            'app.admin_username' => 'admin_cron',
            'app.admin_email' => 'admin_cron@example.test',
            'app.admin_password' => 'AdminCron2026!',
            'app.seed_demo' => false,
        ]);

        $this->getJson('/internal/cron/setup', ['X-Cron-Token' => 'rahasia-cron'])
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertDatabaseHas('users', [
            'username' => 'admin_cron',
            'role' => User::ROLE_ADMIN,
        ]);
    }

    public function test_routine_reminder_is_sent_within_the_configured_window(): void
    {
        $this->travelTo(Carbon::parse('2026-12-07 04:52:00'));

        config(['app.reminder_window_minutes' => 5]);

        $client = User::factory()->create(['is_active' => true]);

        DailyRoutine::create([
            'user_id' => $client->id,
            'title' => 'Bangun tidur',
            'category' => 'kesehatan',
            'start_time' => '05:00',
            'end_time' => '05:15',
            'days_of_week' => null,
            'reminder_minutes_before' => 10,
            'is_active' => true,
        ]);

        $this->artisan('ingataja:send-routine-reminders')->assertSuccessful();

        $this->assertDatabaseCount('notifications', 1);

        $this->travelBack();
    }

    public function test_routine_reminder_is_not_sent_outside_the_configured_window(): void
    {
        $this->travelTo(Carbon::parse('2026-12-07 04:56:00'));

        config(['app.reminder_window_minutes' => 5]);

        $client = User::factory()->create(['is_active' => true]);

        DailyRoutine::create([
            'user_id' => $client->id,
            'title' => 'Bangun tidur',
            'category' => 'kesehatan',
            'start_time' => '05:00',
            'end_time' => '05:15',
            'days_of_week' => null,
            'reminder_minutes_before' => 10,
            'is_active' => true,
        ]);

        $this->artisan('ingataja:send-routine-reminders')->assertSuccessful();

        $this->assertDatabaseCount('notifications', 0);

        $this->travelBack();
    }
}
