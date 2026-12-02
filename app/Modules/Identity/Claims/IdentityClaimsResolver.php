<?php

namespace App\Modules\Identity\Claims;

use Bambamboole\LaravelOidc\Server\Scopes\Claims\ClaimSet;
use Bambamboole\LaravelOidc\Server\Scopes\Claims\ClaimsRequest;
use Bambamboole\LaravelOidc\Server\Scopes\Claims\StandardClaimsResolver;
use Illuminate\Database\Eloquent\Model;

class IdentityClaimsResolver extends StandardClaimsResolver
{
    protected function claimSet(ClaimsRequest $request): ClaimSet
    {
        $user = $request->user;

        if (! $user instanceof Model) {
            return new ClaimSet;
        }

        return new ClaimSet([
            'profile' => [
                'name' => $user->getAttribute('name'),
                'given_name' => $user->getAttribute('given_name'),
                'family_name' => $user->getAttribute('family_name'),
                'locale' => $user->getAttribute('locale'),
                'zoneinfo' => $user->getAttribute('timezone'),
                'updated_at' => $user->getAttribute('updated_at')?->getTimestamp(),
            ],
            'email' => [
                'email' => $user->getAttribute('email'),
                'email_verified' => $user->getAttribute('email') !== null
                    ? $user->getAttribute('email_verified_at') !== null
                    : null,
            ],
        ]);
    }
}
