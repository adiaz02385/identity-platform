<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\Organization;
use App\Models\PlatformSetting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminController
{
    public function index(): View
    {
        return view('admin.index', [
            'users' => User::query()->orderBy('family_name')->orderBy('given_name')->get(),
            'organizations' => Organization::query()->orderBy('name')->get(),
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
            'password' => ['required', 'string', 'min:12', 'confirmed'],
            'role' => ['required', Rule::in(['admin', 'member'])],
            'organization_id' => ['nullable', 'uuid', 'exists:organizations,id'],
        ]);

        $user = User::query()->create([
            'given_name' => $data['given_name'],
            'family_name' => $data['family_name'],
            'email' => strtolower($data['email']),
            'email_verified_at' => now(),
            'password' => $data['password'],
            'role' => $data['role'],
            'is_active' => true,
        ]);

        if (! empty($data['organization_id'])) {
            $user->organizations()->attach($data['organization_id']);
        }

        $this->audit($request, 'admin.user.created', ['target_user_id' => $user->id]);

        return back()->with('status', 'Cuenta creada. El usuario deberá registrar MFA en el primer acceso.');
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
            abort_unless($user->organizations()->whereKey($organizationId)->exists(), 422, 'Asigna primero el usuario a esa organización.');
        }

        $user->applications()->syncWithoutDetaching([
            $data['application_id'] => ['organization_id' => $organizationId],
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
            'event' => $event,
            'outcome' => 'success',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'context' => json_encode($context, JSON_THROW_ON_ERROR),
            'created_at' => now(),
        ]);
    }
}
