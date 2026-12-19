<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database safely without overwriting existing user data.
     */
    public function run(): void
    {
        $this->call([
            AppSettingsSeeder::class,
            GradeScaleSeeder::class,
        ]);
    }
}
