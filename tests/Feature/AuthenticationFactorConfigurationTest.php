<?php

namespace Tests\Feature;

use Bambamboole\LaravelOidc\Server\Credentials\FactorRegistry;
use Tests\TestCase;

class AuthenticationFactorConfigurationTest extends TestCase
{
    public function test_only_authenticator_app_is_available_for_enrollment_and_challenge(): void
    {
        $factors = app(FactorRegistry::class);

        $this->assertSame(['totp'], array_map(fn ($option) => $option->id, $factors->enrollmentOptions()));
        $this->assertNull($factors->enrollable('webauthn'));
        $this->assertNotNull($factors->enrollable('recovery_code'));
        $this->assertSame(['totp'], config('oidc.credentials.challenge_providers'));
    }
}
