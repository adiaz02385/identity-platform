
<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class InitialAdministratorSeeder extends Seeder
{
    public function run(): void
    {
        $givenName = config('initial-admin.given_name');
        $familyName = config('initial-admin.family_name');
        $email = config('initial-admin.email');
        $password = config('initial-admin.password');

        if (! $givenName || ! $familyName || ! $email || ! $password) {
            throw new RuntimeException(
                'Initial administrator credentials are not configured.'
            );
        }

        if (strlen($password) < 16) {
            throw new RuntimeException(
                'Administrator password must have at least 16 characters.'
            );
        }

        $user = User::firstOrCreate(
            ['email' => $email],
            [
                'given_name' => $givenName,
                'family_name' => $familyName,
                'password' => $password,
                'role' => 'superadmin',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        if (! $user->isSuperAdministrator()) {
            throw new RuntimeException(
                'The configured administrator email already belongs to a non-superadmin account.'
            );
        }

        $this->command->info(
            "Superadministrator verified: {$user->email}"
        );
    }
}
