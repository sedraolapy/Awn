<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('ADMIN_EMAIL');
        $password = env('ADMIN_PASSWORD');

        if (!$email || !$password) {
            throw new \RuntimeException(
                'Admin credentials are missing.'
            );
        }

        $admin = User::firstOrNew([
            'email' => strtolower(trim($email)),
        ]);

        if ($admin->exists) {
            if ($admin->role !== UserRole::ADMIN) {
                throw new \RuntimeException('This email belongs to a regular user.');
            }

            return;
        }

        $admin->name = 'Awn Admin';
        $admin->password = $password;
        $admin->role = UserRole::ADMIN;
        $admin->email_verified_at = now();

        $admin->save();
    }
}
