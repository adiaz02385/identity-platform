<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\ApplicationAssignment;
use App\Models\Organization;
use App\Models\PlatformSetting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrganizationAdminController
{
    public function index(Organization $organization): View
    {
        abort_unless($organization->is_active, 404);

        return view('organizations.admin', [
            'organization' => $organization->load([
                'users' => fn ($query) => $query->with('applications')->orderBy('family_name')->orderBy('given_name'),
                'applications' => fn ($query) => $query->where('applications.is_active', true)->wherePivot('is_active', true)->orderBy('applications.name'),
            ]),
            'assignments' => ApplicationAssignment::query()->with(['user', 'application'])
                ->where('organization_id', $organization->id)->orderBy('created_at')->get(),
            'platformSetting' => PlatformSetting::current(),
            'availableUsers' => User::query()->where('is_active', true)->where('role', 'member')
                ->whereDoesntHave('organizations', fn ($query) => $query->whereKey($organization->id))
                ->orderBy('family_name')->orderBy('given_name')->get(),
            'securityEvents' => DB::table('security_events')
                ->leftJoin('users', 'users.id', '=', 'security_events.user_id')
                ->where(function ($query) use ($organization): void {
                    $query->where('security_events.organization_id', $organization->id)
                        ->orWhere(function ($globalEvents) use ($organization): void {
                            $globalEvents->whereNull('security_events.organization_id')
                                ->where('security_events.event', 'like', 'auth.%')
                                ->whereIn('security_events.user_id', $organization->users()->select('users.id'));
                        });
                })
                ->select(['security_events.event', 'security_events.outcome', 'security_events.created_at', 'users.email as actor_email'])
                ->orderByDesc('security_events.created_at')->limit(100)->get(),
        ]);
    }

    public function addMember(Request $request, Organization $organization): RedirectResponse
    {
        $data = $request->validate([
            'user_id' => ['required', 'uuid', 'exists:users,id'],
            'role' => ['required', Rule::in(['member', 'admin'])],
        ]);
        $user = User::query()->findOrFail($data['user_id']);
        abort_unless($user->is_active && $user->role === 'member', 422, 'Solo se pueden agregar cuentas de usuario activas.');
        abort_if($organization->users()->whereKey($user->id)->exists(), 409, 'La cuenta ya pertenece a esta organización.');

        $organization->users()->attach($user->id, ['role' => $data['role']]);
        $this->audit($request, $organization, 'admin.organization.member_added', ['target_user_id' => $user->id, 'membership_role' => $data['role']]);

        return back()->with('status', 'Usuario agregado a la organización.');
    }

    public function updateMemberRole(Request $request, Organization $organization, User $user): RedirectResponse
    {
        $data = $request->validate(['role' => ['required', Rule::in(['member', 'admin'])]]);
        return DB::transaction(function () use ($request, $organization, $user, $data): RedirectResponse {
            $organization = Organization::query()->whereKey($organization->id)->lockForUpdate()->firstOrFail();
            $member = $organization->users()->whereKey($user->id)->firstOrFail();

            if ($member->pivot->role === 'admin' && $member->is_active && $data['role'] !== 'admin') {
                abort_unless($this->hasOtherActiveAdministrator($organization, $user), 422, 'Debe permanecer al menos un administrador activo en la organización.');
            }

            $organization->users()->updateExistingPivot($user->id, ['role' => $data['role']]);
            $this->audit($request, $organization, 'admin.organization.member_role_changed', ['target_user_id' => $user->id, 'role' => $data['role']]);

            return back()->with('status', 'Rol del usuario actualizado.');
        });
    }

    public function removeMember(Request $request, Organization $organization, User $user): RedirectResponse
    {
        return DB::transaction(function () use ($request, $organization, $user): RedirectResponse {
            $organization = Organization::query()->whereKey($organization->id)->lockForUpdate()->firstOrFail();
            $member = $organization->users()->whereKey($user->id)->firstOrFail();

            if ($member->pivot->role === 'admin' && $member->is_active) {
                abort_unless($this->hasOtherActiveAdministrator($organization, $user), 422, 'No se puede quitar al último administrador activo de la organización.');
            }

            $organization->users()->detach($user->id);
            ApplicationAssignment::query()->where('user_id', $user->id)->where('organization_id', $organization->id)->delete();
            $this->audit($request, $organization, 'admin.organization.member_removed', ['target_user_id' => $user->id]);

            return back()->with('status', 'Usuario y sus accesos de esta organización fueron retirados.');
        });
    }

    public function assignApplication(Request $request, Organization $organization): RedirectResponse
    {
        $data = $request->validate([
            'user_id' => ['required', 'uuid', 'exists:users,id'],
            'application_id' => ['required', 'uuid', 'exists:applications,id'],
        ]);

        abort_unless($organization->users()->whereKey($data['user_id'])->exists(), 422, 'El usuario no pertenece a esta organización.');
        abort_unless($organization->applications()->whereKey($data['application_id'])->wherePivot('is_active', true)->exists(), 422, 'La aplicación no está habilitada para esta organización.');

        ApplicationAssignment::query()->updateOrCreate([
            'application_id' => $data['application_id'],
            'user_id' => $data['user_id'],
            'organization_id' => $organization->id,
        ]);
        $this->audit($request, $organization, 'admin.organization.application_assigned', ['target_user_id' => $data['user_id'], 'application_id' => $data['application_id']]);

        return back()->with('status', 'Acceso a la aplicación asignado en esta organización.');
    }

    public function revokeApplication(Request $request, Organization $organization, ApplicationAssignment $assignment): RedirectResponse
    {
        abort_unless((string) $assignment->organization_id === (string) $organization->id, 404);
        $assignment->delete();
        $this->audit($request, $organization, 'admin.organization.application_revoked', ['target_user_id' => $assignment->user_id, 'application_id' => $assignment->application_id]);

        return back()->with('status', 'Acceso a la aplicación revocado en esta organización.');
    }

    private function audit(Request $request, Organization $organization, string $event, array $context): void
    {
        DB::table('security_events')->insert([
            'id' => (string) Str::uuid(),
            'user_id' => $request->user('identity')?->getAuthIdentifier(),
            'organization_id' => $organization->id,
            'event' => $event,
            'outcome' => 'success',
            'ip_address' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
            'context' => json_encode($context, JSON_THROW_ON_ERROR),
            'created_at' => now(),
        ]);
    }

    private function hasOtherActiveAdministrator(Organization $organization, User $except): bool
    {
        return $organization->users()
            ->wherePivot('role', 'admin')
            ->where('users.is_active', true)
            ->where('users.id', '!=', $except->id)
            ->exists();
    }
}
