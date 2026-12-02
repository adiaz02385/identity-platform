<?php

namespace Database\Seeders;

use App\Models\PlatformSetting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

class PlatformBrandingSeeder extends Seeder
{
    public function run(): void
    {
        $source = public_path('images/identity-platform-mark.png');
        $directory = public_path('images/branding');
        $logoPath = $directory.'/identity-platform-mark.png';

        if (File::exists($source) && ! File::exists($logoPath)) {
            File::ensureDirectoryExists($directory);
            File::copy($source, $logoPath);
        }

        PlatformSetting::query()->firstOrCreate(
            ['id' => 1],
            [
                'name' => 'Identity Platform',
                'logo_path' => 'images/branding/identity-platform-mark.png',
            ],
        );
    }
}
