<?php

namespace App\Http\Controllers;

use App\Models\PlatformSetting;
use Bambamboole\LaravelOidc\Server\Authentication\Actions\UpdatePassword;
use Bambamboole\LaravelOidc\Server\Credentials\FactorRegistry;
use Bambamboole\LaravelOidc\Server\Credentials\RecoveryCodeProvider;
use Bambamboole\LaravelOidc\Server\Shared\Credentials\PasswordCredential;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController
{
    public function updatePassword(Request $request, PasswordCredential $passwords, UpdatePassword $updatePassword): RedirectResponse
    {
        $user = $request->user('identity');

        $data = $request->validate([
            'current_password' => ['required', 'string', 'current_password:identity'],
            'password' => ['required', 'string', 'confirmed', 'max:128', $passwords->policy()->rule()],
        ]);

        ($updatePassword)($user, $data);

        return to_route('profile')->with('status', 'Tu contraseña se actualizó correctamente.');
    }

    public function index(Request $request, FactorRegistry $factors, RecoveryCodeProvider $recoveryCodes): View
    {
        $user = $request->user('identity');
        $enrollments = collect($factors->enrollments($user))
            ->filter(fn ($enrollment) => ! $factors->get($enrollment->providerKey)->isBackup())
            ->values();

        return view('profile.index', [
            'user' => $user,
            'platformSetting' => PlatformSetting::current(),
            'factorEnrollments' => $enrollments,
            'recoveryCodesRemaining' => $recoveryCodes->remaining($user),
            'minimumPasswordLength' => (int) config('oidc.password_policy.min_length', 12),
        ]);
    }
}
