<?php

namespace App\Console\Commands;

use App\Enums\EmployeeRole;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class CreateAdminCommand extends Command
{
    protected $signature = 'admin:create
                            {--name= : Nama lengkap admin}
                            {--username= : Nama pengguna untuk login}
                            {--password= : Kata sandi (minimal 8 karakter)}';

    protected $description = 'Membuat atau memperbarui akun Admin tanpa menulis kredensial ke source code';

    public function handle(): int
    {
        $name = $this->option('name') ?: $this->ask('Nama lengkap admin');
        $username = $this->option('username') ?: $this->ask('Nama pengguna (login)');
        $password = $this->option('password') ?: $this->secret('Kata sandi (minimal 8 karakter)');

        $validator = Validator::make(
            ['name' => $name, 'username' => $username, 'password' => $password],
            [
                'name' => ['required', 'string', 'max:120'],
                'username' => ['required', 'string', 'min:3', 'max:60', 'alpha_dash'],
                'password' => ['required', 'string', 'min:8'],
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = User::query()->where('username', $username)->first();

        if ($user) {
            if (! $user->employee?->isAdmin()) {
                $this->error('Nama pengguna sudah dipakai akun non-Admin.');

                return self::FAILURE;
            }

            $user->update([
                'name' => $name,
                'password' => Hash::make($password),
            ]);

            $user->employee?->update(['employee_name' => $name, 'is_active' => true]);

            $this->info('Akun Admin diperbarui: '.$username);

            return self::SUCCESS;
        }

        $employee = Employee::query()->create([
            'employee_name' => $name,
            'role' => EmployeeRole::ADMIN,
            'is_active' => true,
        ]);

        User::query()->create([
            'employee_id' => $employee->employee_id,
            'name' => $name,
            'username' => $username,
            'password' => Hash::make($password),
        ]);

        $this->info('Akun Admin dibuat: '.$username);
        $this->line('Simpan kata sandi Anda; kredensial tidak ditulis ke source code.');

        return self::SUCCESS;
    }
}
