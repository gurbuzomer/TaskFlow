<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => env('APP_USER_EMAIL', 'user@local.test')],
            [
                'name' => env('APP_USER_NAME', 'User'),
                'password' => env('APP_USER_PASSWORD', 'change-me'),
                'email_verified_at' => now(),
            ],
        );

        $this->call(DemoSeeder::class);
    }
}
