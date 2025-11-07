<?php

namespace Database\Seeders;

use App\Models\User;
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
        $this->call([
            ThemeSeeder::class,
        ]);

        User::factory()->create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'role' => 'admin',
            'slug' => 'admin',
            'password' => 'password',
        ]);

        User::factory()->create([
            'name' => 'Client One',
            'email' => 'client@example.com',
            'role' => 'client',
            'slug' => 'client-one',
            'password' => 'password',
        ]);
    }
}
