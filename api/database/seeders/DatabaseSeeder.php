<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Faker\Factory;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('Demo accounts are disabled in production.');

            return;
        }

        DemoSeeder::validateDemoConfiguration();

        User::updateOrCreate(
            ['email' => 'admin@ticketing.com'],
            [
                'name' => 'Admin',
                'password' => config('demo.password'),
                'role' => UserRole::Admin,
            ]
        );

        User::updateOrCreate(
            ['email' => 'agent@ticketing.com'],
            [
                'name' => 'Agente Soporte',
                'password' => config('demo.password'),
                'role' => UserRole::Agent,
            ]
        );

        User::updateOrCreate(
            ['email' => 'user@ticketing.com'],
            [
                'name' => 'Usuario Demo',
                'password' => config('demo.password'),
                'role' => UserRole::User,
            ]
        );

        if (class_exists(Factory::class)) {
            $this->call(DemoSeeder::class);
        }
    }
}
