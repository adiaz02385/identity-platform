<?php

declare(strict_types=1);

namespace App\Modules\Administration\Users;

use App\Models\Organization;
use App\Models\User;
use Bambamboole\LaravelOidc\Server\Shared\Realms\Settings\PasswordPolicy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class UserAdministration
{
    public function create(array $input, User $actor, Request $request): User
    {
        $this->authorize($actor);

        $data = Validator::make($input, [
            'given_name' => ['required', 'string', 'max:100'],
            'family_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'max:128', PasswordPolicy::fromConfig()->rule(), 'confirmed'],
            'role' => ['required', Rule::in(['superadmin', 'member'])],
            'organization_ids' => ['sometimes', 'array'],
            'organization_ids.*' => ['uuid', 'distinct', 'exists:organizations,id'],
        ])->validate();

        return DB::transaction(function () use ($data, $actor, $request): User {
            $user = User::query()->create([
                'given_name' => $data['given_name'],
                'family_name' => $data['family_name'],
                'email' => strtolower($data['email']),
                'password' => $data['password'],
                'role' => $data['role'],
                'is_active' => true,
            ]);

            $this->syncMemberships($user, $data['organization_ids'] ?? []);
            $this->audit($actor, $request, 'admin.user.created', ['target_user_id' => $user->id]);

            return $user;
        });
    }

    public function update(User $user, array $input, User $actor, Request $request): User
    {
        $this->authorize($actor);

        $data = Validator::make($input, [
            'given_name' => ['required', 'string', 'max:100'],
            'family_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::in(['superadmin', 'member'])],
            'is_active' => ['required', 'boolean'],
            'password' => ['nullable', 'string', 'max:128', PasswordPolicy::fromConfig()->rule(), 'confirmed'],
            'organization_ids' => ['sometimes', 'array'],
            'organization_ids.*' => ['uuid', 'distinct', 'exists:organizations,id'],
        ])->validate();

        $active = (bool) $data['is_active'];
        if ($actor->is($user) && ($data['role'] !== 'superadmin' || ! $active)) {
            throw ValidationException::withMessages(['form' => 'No puedes quitarte tu propio acceso de administrador ni desactivar tu cuenta.']);
        }

        return DB::transaction(function () use ($user, $data, $actor, $request, $active): User {
            $currentRole = $user->role;
            if ($currentRole === 'superadmin' && $user->is_active && ($data['role'] !== 'superadmin' || ! $active)) {
                $admins = User::query()->where('role', 'superadmin')->where('is_active', true)
                    ->orderBy('id')->lockForUpdate()->get(['id']);
                if ($admins->count() < 2) {
                    throw ValidationException::withMessages(['form' => 'Debe permanecer al menos un superadministrador activo.']);
                }
            }

            $currentMemberships = $user->organizations()->get()->keyBy(fn (Organization $organization) => (string) $organization->id);
            $requestedIds = array_map('strval', $data['organization_ids'] ?? []);
            $removedAdminMemberships = $user->is_active && ! $active
                ? $currentMemberships->filter(fn (Organization $organization) => $organization->pivot->role === 'admin')
                : $currentMemberships->filter(fn (Organization $organization) => $organization->pivot->role === 'admin'
                    && ! in_array((string) $organization->id, $requestedIds, true));

            $lockedOrganizations = Organization::query()->whereIn('id', $removedAdminMemberships->keys())
                ->orderBy('id')->lockForUpdate()->get();

            foreach ($lockedOrganizations as $organization) {
                $hasAnotherActiveAdmin = $organization->users()->wherePivot('role', 'admin')
                    ->where('users.is_active', true)->where('users.id', '!=', $user->id)->exists();
                if (! $hasAnotherActiveAdmin) {
                    throw ValidationException::withMessages(['organization_ids' => "Debe permanecer al menos un administrador activo en {$organization->name}."]);
                }
            }

            if (strtolower($data['email']) !== strtolower($user->email)) {
                $user->email_verified_at = null;
            }

            $user->fill([
                'given_name' => $data['given_name'],
                'family_name' => $data['family_name'],
                'email' => strtolower($data['email']),
                'role' => $data['role'],
                'is_active' => $active,
            ]);
            if (! empty($data['password'])) {
                $user->password = $data['password'];
            }
            $user->save();

            $memberships = collect($requestedIds)->mapWithKeys(fn (string $id) => [
                $id => ['role' => $currentMemberships->get($id)?->pivot->role ?? 'member'],
            ])->all();
            $this->syncMemberships($user, $memberships);
            $this->audit($actor, $request, 'admin.user.updated', ['target_user_id' => $user->id]);

            return $user;
        });
    }

    /** @param array<int, string|array{role: string}> $memberships */
    private function syncMemberships(User $user, array $memberships): void
    {
        $sync = [];
        foreach ($memberships as $key => $value) {
            if (is_array($value)) {
                $sync[(string) $key] = $value;
            } else {
                $sync[(string) $value] = ['role' => 'member'];
            }
        }

        $user->organizations()->sync($sync);
    }

    private function authorize(User $actor): void
    {
        abort_unless($actor->isSuperAdministrator() && $actor->is_active, 403);
    }

    private function audit(User $actor, Request $request, string $event, array $context): void
    {
        DB::table('security_events')->insert([
            'id' => (string) Str::uuid(),
            'user_id' => $actor->getAuthIdentifier(),
            'event' => $event,
            'outcome' => 'success',
            'ip_address' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
            'context' => json_encode($context, JSON_THROW_ON_ERROR),
            'created_at' => now(),
        ]);
    }
}
