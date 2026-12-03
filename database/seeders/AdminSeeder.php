<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    /**
     * Creates (or updates the password of) the single gestionnaire account,
     * from ADMIN_EMAIL / ADMIN_PASSWORD in .env — never hardcoded, so the
     * real password never ends up in source control.
     */
    public function run(): void
    {
        $email = env('ADMIN_EMAIL');
        $password = env('ADMIN_PASSWORD');

        if (! $email || ! $password) {
            $this->command->warn('ADMIN_EMAIL / ADMIN_PASSWORD absents du .env — compte gestionnaire non créé.');

            return;
        }

        Admin::updateOrCreate(
            ['email' => $email],
            ['name' => 'Emeric Salmon', 'password' => Hash::make($password)]
        );

        $this->command->info("Compte gestionnaire prêt : {$email}");
    }
}
