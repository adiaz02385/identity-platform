<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\Organization;
use App\Models\PlatformSetting;
use App\Models\User;
use App\Modules\Administration\Users\UserAdministration;
use App\Modules\Administration\Catalog\CatalogAdministration;
use App\Modules\Administration\Assignments\AssignmentAdministration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminController
{
    public function index(): View
    {
        return view('admin.index', [
            'userCount' => User::query()->count(),
            'organizationCount' => Organization::query()->count(),
            'applicationCount' => Application::query()->count(),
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

    public function storeUser(Request $request, UserAdministration $users): RedirectResponse
    {
        $input = $request->all();
        if (! empty($input['organization_id'])) {
            $input['organization_ids'] = [$input['organization_id']];
        }
        $users->create($input, $request->user('identity'), $request);

        return back()->with('status', 'Cuenta creada. El usuario deberá confirmar el correo y registrar MFA en el primer acceso.');
    }

    public function updateUser(Request $request, User $user, UserAdministration $users): RedirectResponse
    {
        $users->update($user, $request->all(), $request->user('identity'), $request);

        return back()->with('status', 'Usuario actualizado.');
    }

    public function storeOrganization(Request $request): RedirectResponse
    {
        app(CatalogAdministration::class)->createOrganization($request->all(), $request->user('identity'), $request);

        return back()->with('status', 'Organización creada.');
    }

    public function updateOrganization(Request $request, Organization $organization, CatalogAdministration $catalog): RedirectResponse
    {
        $catalog->updateOrganization($organization, $request->all(), $request->user('identity'), $request);

        return back()->with('status', 'Organización actualizada.');
    }

    public function storeApplication(Request $request, CatalogAdministration $catalog): RedirectResponse
    {
        $catalog->createApplication($request->all(), $request->user('identity'), $request);

        return back()->with('status', 'Aplicación registrada.');
    }

    public function updateApplication(Request $request, Application $application, CatalogAdministration $catalog): RedirectResponse
    {
        $catalog->updateApplication($application, $request->all(), $request->user('identity'), $request);

        return back()->with('status', 'Aplicación actualizada.');
    }

    public function assignApplication(Request $request, AssignmentAdministration $assignments): RedirectResponse
    {
        $assignments->assign($request->all(), $request->user('identity'), $request);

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
