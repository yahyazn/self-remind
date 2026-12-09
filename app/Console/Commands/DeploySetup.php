<?php

namespace App\Console\Commands;

use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Console\Command;

class DeploySetup extends Command
{
    protected $signature = 'ingataja:deploy-setup';

    protected $description = 'Menyiapkan database production: migrasi, admin, dan data demo opsional';

    public function handle(): int
    {
        $this->info('Menjalankan migrasi database...');

        if (($exitCode = $this->call('migrate', ['--force' => true])) !== self::SUCCESS) {
            return $exitCode;
        }

        $name = config('app.admin_name');
        $username = config('app.admin_username');
        $email = config('app.admin_email');
        $password = config('app.admin_password');

        if (blank($name) || blank($username) || blank($email) || blank($password)) {
            $this->error('ADMIN_NAME, ADMIN_USERNAME, ADMIN_EMAIL, dan ADMIN_PASSWORD wajib diisi.');

            return self::FAILURE;
        }

        $admin = User::query()
            ->where('username', $username)
            ->orWhere('email', $email)
            ->first();

        if ($admin) {
            $this->info("Akun admin {$username} sudah ada; pembuatan admin dilewati.");
        } elseif (($exitCode = $this->call('ingataja:create-admin', [
            '--name' => $name,
            '--username' => $username,
            '--email' => $email,
            '--password' => $password,
        ])) !== self::SUCCESS) {
            return $exitCode;
        }

        if (config('app.seed_demo')) {
            $this->info('Menjalankan DemoSeeder...');

            if (($exitCode = $this->call('db:seed', [
                '--class' => DemoSeeder::class,
                '--force' => true,
            ])) !== self::SUCCESS) {
                return $exitCode;
            }
        }

        $this->info('Setup production selesai.');

        return self::SUCCESS;
    }
}
