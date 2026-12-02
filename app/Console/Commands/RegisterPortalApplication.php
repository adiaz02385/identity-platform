<?php

namespace App\Console\Commands;

use App\Models\Application;
use Illuminate\Console\Command;

class RegisterPortalApplication extends Command
{
    protected $signature = 'identity:application {name} {slug} {url} {--description=}';

    protected $description = 'Registra un acceso de aplicación en el portal';

    public function handle(): int
    {
        $url = (string) $this->argument('url');

        if (! filter_var($url, FILTER_VALIDATE_URL) || ! in_array(parse_url($url, PHP_URL_SCHEME), ['https', 'http'], true)) {
            $this->components->error('La URL debe ser HTTP o HTTPS válida.');

            return self::FAILURE;
        }

        Application::query()->updateOrCreate(
            ['slug' => (string) $this->argument('slug')],
            [
                'name' => (string) $this->argument('name'),
                'url' => $url,
                'description' => $this->option('description'),
                'is_active' => true,
            ],
        );

        $this->components->info('Aplicación registrada.');

        return self::SUCCESS;
    }
}
