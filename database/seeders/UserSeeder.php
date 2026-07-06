<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserSeeder extends Seeder
{
    /**
     * Seed the two Auntiedote users (owner + Andy). Emails and password come
     * from environment variables — NEVER hardcoded, so no credentials live in
     * source. If SEED_PASSWORD is unset, a random one is generated and printed
     * once. There is no public registration.
     */
    public function run(): void
    {
        $password = (string) env('SEED_PASSWORD', '');

        if ($password === '') {
            $password = Str::random(16);
            $this->command?->warn("SEED_PASSWORD not set — generated one-time password: {$password}");
        }

        User::updateOrCreate(
            ['email' => env('SEED_OWNER_EMAIL', 'owner@example.test')],
            [
                'name' => env('SEED_OWNER_NAME', 'Owner'),
                'password' => Hash::make($password),
                'is_owner' => true,
            ],
        );

        User::updateOrCreate(
            ['email' => env('SEED_ANDY_EMAIL', 'andy@example.test')],
            [
                'name' => env('SEED_ANDY_NAME', 'Andy'),
                'password' => Hash::make($password),
                'is_owner' => false,
            ],
        );
    }
}
