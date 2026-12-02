<?php

namespace Database\Seeders;

use App\Models\Application;
use App\Models\Organization;
use Illuminate\Database\Seeder;

class DemoPortalSeeder extends Seeder
{
    public function run(): void
    {
        $organization = Organization::query()->firstOrCreate(
            ['slug' => 'organizacion-demo'],
            ['name' => 'Organización de ejemplo', 'is_active' => true],
        );

        $applications = [
            [
                'name' => 'Dealer Portal',
                'slug' => 'dealer-portal',
                'description' => 'Portal de concesionarios de ejemplo.',
                'url' => 'https://portal.example.com',
            ],
            [
                'name' => 'BI',
                'slug' => 'bi',
                'description' => 'Plataforma de inteligencia de negocios de ejemplo.',
                'url' => 'https://bi.example.com',
            ],
        ];

        foreach ($applications as $application) {
            $record = Application::query()->firstOrCreate(
                ['slug' => $application['slug']],
                $application + ['is_active' => true],
            );
            $organization->applications()->syncWithoutDetaching([
                $record->id => ['is_active' => true],
            ]);
        }
    }
}
