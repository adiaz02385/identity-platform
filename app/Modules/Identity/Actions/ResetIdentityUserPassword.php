<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions;

use Bambamboole\LaravelOidc\Server\Shared\Users\ResetUserPassword;
use Illuminate\Contracts\Auth\CanResetPassword;
use Illuminate\Support\Facades\Hash;

final class ResetIdentityUserPassword implements ResetUserPassword
{
    /** @param array<string, mixed> $input */
    public function __invoke(CanResetPassword $user, array $input): void
    {
        $user->forceFill(['password' => Hash::make((string) $input['password'])])->save();
    }
}
