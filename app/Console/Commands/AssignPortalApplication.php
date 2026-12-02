<?php

namespace App\Console\Commands;

use App\Models\Application;
use App\Models\User;
use Illuminate\Console\Command;

class AssignPortalApplication extends Command
{
    protected $signature = 'identity:assign {email} {application : Slug de la aplicación}';

    protected $description = 'Asigna una aplicación del portal a un usuario';

    public function handle(): int
    {
        $user = User::query()->where('email', strtolower((string) $this->argument('email')))->first();
        $application = Application::query()->where('slug', $this->argument('application'))->first();

        if (! $user || ! $application) {
            $this->components->error('No se encontró el usuario o la aplicación.');

            return self::FAILURE;
        }

        $user->applications()->syncWithoutDetaching([$application->id]);
        $this->components->info('Aplicación asignada.');

        return self::SUCCESS;
    }
}
