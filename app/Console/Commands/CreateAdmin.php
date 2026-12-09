<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CreateAdmin extends Command
{
    protected $signature = 'ingataja:create-admin
        {--name= : Nama admin}
        {--username= : Username admin}
        {--email= : Email admin}
        {--password= : Password admin}';

    protected $description = 'Membuat akun admin production';

    public function handle(): int
    {
        $password = $this->option('password') ?: config('app.admin_password');
        $interactivePassword = blank($password);

        $data = [
            'name' => $this->option('name') ?: config('app.admin_name') ?: $this->ask('Nama admin'),
            'username' => $this->option('username') ?: config('app.admin_username') ?: $this->ask('Username admin'),
            'email' => $this->option('email') ?: config('app.admin_email') ?: $this->ask('Email admin'),
            'password' => $password ?: $this->secret('Password admin (minimal 12 karakter)'),
        ];

        $data['password_confirmation'] = $interactivePassword
            ? $this->secret('Ulangi password admin')
            : $data['password'];

        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:30', 'alpha_dash', 'unique:users,username'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ], [
            'name.required' => 'Nama admin wajib diisi.',
            'username.required' => 'Username admin wajib diisi.',
            'username.alpha_dash' => 'Username hanya boleh berisi huruf, angka, tanda hubung, dan garis bawah.',
            'username.unique' => 'Username sudah dipakai.',
            'email.required' => 'Email admin wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah dipakai.',
            'password.required' => 'Password admin wajib diisi.',
            'password.min' => 'Password admin minimal 12 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $admin = User::create([
            'name' => $data['name'],
            'username' => $data['username'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
            'school_class_id' => null,
        ]);

        $this->info("Admin {$admin->username} berhasil dibuat.");

        return self::SUCCESS;
    }
}
