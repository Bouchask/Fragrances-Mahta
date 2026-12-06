<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Env;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = filter_var(config('admin.email'), FILTER_VALIDATE_EMAIL);
        $password = Env::get('ADMIN_PASSWORD');

        if (! $email || ! is_string($password) || strlen($password) < 12) {
            throw new RuntimeException('Set a valid ADMIN_EMAIL and an ADMIN_PASSWORD of at least 12 characters before seeding.');
        }

        $attributes = [
            'name' => config('admin.name'),
            'password' => Hash::make($password),
            'email_verified_at' => now(),
        ];

        if (Schema::hasColumn('users', 'is_admin')) {
            $attributes['is_admin'] = true;
        }

        User::query()->updateOrCreate(
            ['email' => $email],
            $attributes,
        );
    }
}
