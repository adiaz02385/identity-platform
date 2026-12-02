<?php

namespace Database\Seeders;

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
            DemoPortalSeeder::class,
            PlatformBrandingSeeder::class,
            InitialAdministratorSeeder::class,
        ]);

        // Real accounts are created through the administrator workflow.
    }
}
