<?php

namespace App\Console\Commands;

use App\Models\User;
use Bambamboole\LaravelOidc\Server\Shared\Realms\Settings\PasswordPolicy;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

class CreateIdentityUser extends Command
{
    protected $signature = 'identity:user {email : Correo único del usuario} {--admin : Conceder permisos de administración}';

    protected $description = 'Crea una cuenta local para el proveedor de identidad';

    public function handle(): int
    {
        $email = strtolower(trim((string) $this->argument('email')));

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->components->error('El correo no tiene un formato válido.');

            return self::FAILURE;
        }

        if (User::query()->where('email', $email)->exists()) {
            $this->components->error('Ya existe una cuenta con ese correo.');

            return self::FAILURE;
        }

        $givenName = text('Nombre');
        $familyName = text('Apellido');
        $initialPassword = password('Contraseña inicial (mínimo 12 caracteres)');

        $validator = Validator::make(
            ['password' => $initialPassword],
            ['password' => ['required', 'string', 'max:128', PasswordPolicy::fromConfig()->rule()]],
        );

        if ($validator->fails()) {
            $this->components->error($validator->errors()->first('password'));

            return self::FAILURE;
        }

        User::query()->create([
            'given_name' => $givenName,
            'family_name' => $familyName,
            'email' => $email,
            'password' => Hash::make($initialPassword),
            'role' => $this->option('admin') ? 'superadmin' : 'member',
            'is_active' => true,
        ]);

        $this->components->info('Cuenta creada. En el primer acceso deberá confirmar el correo y configurar MFA.');

        return self::SUCCESS;
    }
}
