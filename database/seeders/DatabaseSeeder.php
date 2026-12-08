<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database for local/testing environments only.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            return;
        }

        $this->call([
            UserSeeder::class,
            DemoDataSeeder::class,
        ]);
    }
}
