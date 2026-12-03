<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database. Safe to run in production: only
     * real catalog content and the gestionnaire account (from .env).
     * Fictional demo reviews live in DemoDataSeeder, run separately.
     */
    public function run(): void
    {
        $this->call([
            BookSeeder::class,
            AdminSeeder::class,
        ]);
    }
}
