<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\ApplicationAssignment;
use App\Models\Organization;
use App\Models\PlatformSetting;
use App\Models\User;
use Bambamboole\LaravelOidc\Server\Shared\Realms\Settings\PasswordPolicy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminController
{
    public function index(): View
    {
        return view('admin.index', [
            'users' => User::query()->with(['applications', 'organizations'])->orderBy('family_name')->orderBy('given_name')->get(),
            'organizations' => Organization::query()->with('applications')->orderBy('name')->get(),
            'applications' => Application::query()->orderBy('name')->get(),
            'securityEvents' => DB::table('security_events')
                ->leftJoin('users', 'users.id', '=', 'security_events.user_id')
                ->select([
                    'security_events.event',
                    'security_events.outcome',
                    'security_events.ip_address',
                    'security_events.created_at',
                    'users.email as actor_email',
                ])
                ->orderByDesc('security_events.created_at')
                ->limit(100)
                ->get(),
            'platformSetting' => PlatformSetting::current(),
        ]);
    }

    public function updatePlatformSettings(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
        ]);

        $setting = PlatformSetting::query()->firstOrNew(['id' => 1]);
        $setting->name = $data['name'];

        if ($request->hasFile('logo')) {
            $directory = public_path('images/branding');

            if (! is_dir($directory)) {
                mkdir($directory, 0755, true);
            }

            $filename = 'logo-'.Str::uuid().'.'.$request->file('logo')->extension();
            $request->file('logo')->move($directory, $filename);
            $setting->logo_path = 'images/branding/'.$filename;
        }

        $setting->save();
        $this->audit($request, 'admin.platform_branding.updated', ['platform_setting_id' => $setting->id]);

        return back()->with('status', 'La identidad visual de la plataforma se actualizó.');
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'given_name' => ['required', 'string', 'max:100'],
            'family_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'max:128', PasswordPolicy::fromConfig()->rule(), 'confirmed'],
            'role' => ['required', Rule::in(['admin', 'superadmin', 'member'])],
            'organization_id' => ['nullable', 'uuid', 'exists:organizations,id'],
        ]);

        $user = User::query()->create([
            'given_name' => $data['given_name'],
            'family_name' => $data['family_name'],
            'email' => strtolower($data['email']),
            'password' => $data['password'],
            'role' => $data['role'] === 'admin' ? 'superadmin' : $data['role'],
            'is_active' => true,
        ]);

        if (! empty($data['organization_id'])) {
            $user->organizations()->attach($data['organization_id']);
        }

        $this->audit($request, 'admin.user.created', ['target_user_id' => $user->id]);

        return back()->with('status', 'Cuenta creada. El usuario deberá confirmar el correo y registrar MFA en el primer acceso.');
    }

    public function updateUser(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'given_name' => ['required', 'string', 'max:100'],
            'family_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::in(['admin', 'superadmin', 'member'])],
            'is_active' => ['required', 'boolean'],
            'password' => ['nullable', 'string', 'max:128', PasswordPolicy::fromConfig()->rule(), 'confirmed'],
            'organization_ids' => ['sometimes', 'array'],
            'organization_ids.*' => ['uuid', 'distinct', 'exists:organizations,id'],
        ]);

        $isSelf = $request->user('identity')?->is($user);
        $globalRole = $data['role'] === 'admin' ? 'superadmin' : $data['role'];
        if ($isSelf && ($globalRole !== 'superadmin' || ! $request->boolean('is_active'))) {
            return back()->withErrors(['user' => 'No puedes quitarte tu propio acceso de administrador ni desactivar tu cuenta.'])->withInput();
        }

        if ($user->role === 'superadmin' && $user->is_active && ($globalRole !== 'superadmin' || ! $request->boolean('is_active'))) {
            $otherActiveAdmins = User::query()->where('role', 'superadmin')->where('is_active', true)->where('id', '!=', $user->id)->exists();
            if (! $otherActiveAdmins) {
                return back()->withErrors(['user' => 'Debe permanecer al menos un administrador activo.'])->withInput();
            }
        }

        DB::transaction(function () use ($request, $user, $data, $globalRole): void {
            $currentMemberships = $user->organizations()->get()->keyBy(fn (Organization $organization) => (string) $organization->id);
            $requestedOrganizationIds = $data['organization_ids'] ?? [];
            $removedAdminMemberships = $user->is_active && ! $request->boolean('is_active')
                ? $currentMemberships->filter(fn (Organization $organization) => $organization->pivot->role === 'admin')
                : $currentMemberships->filter(fn (Organization $organization) => $organization->pivot->role === 'admin'
                    && ! in_array((string) $organization->id, $requestedOrganizationIds, true));

            $lockedOrganizations = Organization::query()->whereIn('id', $removedAdminMemberships->keys())
                ->orderBy('id')->lockForUpdate()->get();

            foreach ($lockedOrganizations as $organization) {
                $otherActiveAdmins = $organization->users()
                    ->wherePivot('role', 'admin')
                    ->where('users.is_active', true)
                    ->where('users.id', '!=', $user->id)
                    ->exists();

                if (! $otherActiveAdmins) {
                    throw ValidationException::withMessages(['organization_ids' => "Debe permanecer al menos un administrador activo en {$organization->name}."]);
                }
            }

            $emailChanged = strtolower($data['email']) !== strtolower($user->email);
            $user->fill([
                'given_name' => $data['given_name'],
                'family_name' => $data['family_name'],
                'email' => strtolower($data['email']),
                'role' => $globalRole,
                'is_active' => $request->boolean('is_active'),
            ]);
            if ($emailChanged) {
                $user->email_verified_at = null;
            }
            if (! empty($data['password'])) {
                $user->password = $data['password'];
            }
            $user->save();

            $memberships = collect($requestedOrganizationIds)->mapWithKeys(function (string $organizationId) use ($currentMemberships): array {
                $existingRole = $currentMemberships->get($organizationId)?->pivot->role;

                return [$organizationId => ['role' => $existingRole ?? 'member']];
            })->all();
            $user->organizations()->sync($memberships);
            $this->audit($request, 'admin.user.updated', ['target_user_id' => $user->id]);
        });

        return back()->with('status', 'Usuario actualizado.');
    }

    public function storeOrganization(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['required', 'alpha_dash', 'max:100', 'unique:organizations,slug'],
        ]);

        $organization = Organization::query()->create($data + ['is_active' => true]);
        $this->audit($request, 'admin.organization.created', ['organization_id' => $organization->id]);

        return back()->with('status', 'Organización creada.');
    }

    public function updateOrganization(Request $request, Organization $organization): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['required', 'alpha_dash', 'max:100', Rule::unique('organizations', 'slug')->ignore($organization->id)],
            'is_active' => ['required', 'boolean'],
            'application_ids' => ['sometimes', 'array'],
            'application_ids.*' => ['uuid', 'distinct', 'exists:applications,id'],
        ]);
        $organization->update(collect($data)->only(['name', 'slug', 'is_active'])->all());
        $organization->applications()->sync(collect($data['application_ids'] ?? [])->mapWithKeys(fn (string $id) => [$id => ['is_active' => true]])->all());
        $this->audit($request, 'admin.organization.updated', ['organization_id' => $organization->id]);

        return back()->with('status', 'Organización actualizada.');
    }

    public function storeApplication(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['required', 'alpha_dash', 'max:100', 'unique:applications,slug'],
            'description' => ['nullable', 'string', 'max:500'],
            'url' => ['required', 'url', 'max:2048'],
        ]);

        abort_unless(app()->environment('local') || str_starts_with($data['url'], 'https://'), 422, 'Las aplicaciones publicadas deben usar HTTPS.');

        $application = Application::query()->create($data + ['is_active' => true]);
        $this->audit($request, 'admin.application.created', ['application_id' => $application->id]);

        return back()->with('status', 'Aplicación registrada.');
    }

    public function updateApplication(Request $request, Application $application): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['required', 'alpha_dash', 'max:100', Rule::unique('applications', 'slug')->ignore($application->id)],
            'description' => ['nullable', 'string', 'max:500'],
            'url' => ['required', 'url', 'max:2048'],
            'is_active' => ['required', 'boolean'],
        ]);
        abort_unless(app()->environment('local') || str_starts_with($data['url'], 'https://'), 422, 'Las aplicaciones publicadas deben usar HTTPS.');
        $application->update($data);
        $this->audit($request, 'admin.application.updated', ['application_id' => $application->id]);

        return back()->with('status', 'Aplicación actualizada.');
    }

    public function assignApplication(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'user_id' => ['required', 'uuid', 'exists:users,id'],
            'application_id' => ['required', 'uuid', 'exists:applications,id'],
            'organization_id' => ['nullable', 'uuid', 'exists:organizations,id'],
        ]);

        $user = User::query()->findOrFail($data['user_id']);
        $organizationId = $data['organization_id'] ?? null;

        if ($organizationId !== null) {
            abort_unless(Organization::query()->whereKey($organizationId)->where('is_active', true)->exists(), 422, 'La organización está inactiva.');
            abort_unless($user->organizations()->whereKey($organizationId)->exists(), 422, 'Asigna primero el usuario a esa organización.');
            abort_unless(Organization::query()->findOrFail($organizationId)->applications()->whereKey($data['application_id'])->wherePivot('is_active', true)->exists(), 422, 'Habilita primero la aplicación para esa organización.');
        }

        ApplicationAssignment::query()->updateOrCreate([
            'application_id' => $data['application_id'],
            'user_id' => $user->id,
            'organization_id' => $organizationId,
        ]);

        $this->audit($request, 'admin.application.assigned', [
            'target_user_id' => $user->id,
            'application_id' => $data['application_id'],
            'organization_id' => $organizationId,
        ]);

        return back()->with('status', 'Acceso asignado.');
    }

    private function audit(Request $request, string $event, array $context): void
    {
        DB::table('security_events')->insert([
            'id' => (string) Str::uuid(),
            'user_id' => $request->user('identity')?->getAuthIdentifier(),
            'organization_id' => $context['organization_id'] ?? null,
            'event' => $event,
            'outcome' => 'success',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'context' => json_encode($context, JSON_THROW_ON_ERROR),
            'created_at' => now(),
        ]);
    }
}
