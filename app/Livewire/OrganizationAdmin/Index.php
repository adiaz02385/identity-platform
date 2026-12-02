<?php

declare(strict_types=1);

namespace App\Livewire\OrganizationAdmin;

use App\Models\Application;
use App\Models\ApplicationAssignment;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

final class Index extends Component
{
    use WithPagination;

    #[Locked]
    public string $organizationId;
    public string $memberSearch = '';
    public string $assignmentSearch = '';
    public string $availableUserSearch = '';
    public string $grantUserSearch = '';
    public string $memberRoleFilter = 'all';
    #[Locked]
    public string $sort = 'family_name';
    #[Locked]
    public string $direction = 'asc';
    public int $perPage = 10;
    public string $newUserId = '';
    public string $newRole = 'member';
    public string $grantUserId = '';
    public string $grantApplicationId = '';
    public string $memberRole = 'member';
    public string $roleMemberId = '';

    public function mount(Organization $organization): void
    {
        $this->organizationId = (string) $organization->id;
        $this->authorizedOrganization();
    }

    public function updatedMemberSearch(): void { $this->resetPage('membersPage'); }
    public function updatedAssignmentSearch(): void { $this->resetPage('assignmentsPage'); }
    public function updatedMemberRoleFilter(): void { $this->resetPage('membersPage'); }
    public function updatedPerPage(): void { if (! in_array($this->perPage, [10, 25, 50], true)) $this->perPage = 10; $this->resetPage('membersPage'); $this->resetPage('assignmentsPage'); }

    public function openRoleEdit(string $userId, string $role): void
    {
        $organization = $this->authorizedOrganization();
        abort_unless($organization->users()->whereKey($userId)->exists(), 404);
        $this->roleMemberId = $userId;
        $this->memberRole = $role;
        $this->resetValidation();
        $this->dispatch('modal-show', name: 'organization-member-role');
    }

    public function saveMemberRole(): void
    {
        $this->changeMemberRole($this->roleMemberId, $this->memberRole);
        $this->dispatch('modal-close', name: 'organization-member-role');
    }

    public function sortBy(string $column): void
    {
        abort_unless(in_array($column, ['family_name', 'email', 'role', 'is_active'], true), 400);
        $this->direction = $this->sort === $column && $this->direction === 'asc' ? 'desc' : 'asc';
        $this->sort = $column;
    }

    public function addMember(): void
    {
        $organization = $this->authorizedOrganization();
        $data = $this->validate([
            'newUserId' => ['required', 'uuid', 'exists:users,id'],
            'newRole' => ['required', Rule::in(['member', 'admin'])],
        ]);
        $user = User::query()->whereKey($data['newUserId'])->where('role', 'member')->where('is_active', true)->first();
        if (! $user) {
            throw ValidationException::withMessages(['newUserId' => 'Selecciona una cuenta de usuario activa.']);
        }
        if ($user->organizations()->exists()) {
            throw ValidationException::withMessages(['newUserId' => 'Solo se pueden agregar cuentas que aún no pertenecen a una organización.']);
        }
        abort_if($organization->users()->whereKey($user->id)->exists(), 409, 'La cuenta ya pertenece a esta organización.');

        DB::transaction(function () use ($organization, $user, $data): void {
            $locked = Organization::query()->whereKey($organization->id)->lockForUpdate()->firstOrFail();
            $lockedUser = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->is_active, 404);
            if (! $lockedUser->is_active || $lockedUser->role !== 'member' || $lockedUser->organizations()->exists()) {
                throw ValidationException::withMessages(['newUserId' => 'Esta cuenta ya no está disponible para vincularse.']);
            }
            $locked->users()->attach($lockedUser->id, ['role' => $data['newRole']]);
            $this->audit('admin.organization.member_added', ['target_user_id' => $lockedUser->id, 'membership_role' => $data['newRole']]);
        });

        $this->newUserId = '';
        $this->dispatch('organization-member-saved');
        \Flux::toast(text: 'Usuario agregado a la organización.', variant: 'success');
    }

    public function changeMemberRole(string $userId, string $role): void
    {
        $organization = $this->authorizedOrganization();
        validator(['memberRole' => $role], ['memberRole' => ['required', Rule::in(['member', 'admin'])]])->validate();

        DB::transaction(function () use ($organization, $userId, $role): void {
            $locked = Organization::query()->whereKey($organization->id)->lockForUpdate()->firstOrFail();
            $member = $locked->users()->whereKey($userId)->firstOrFail();
            if ($member->pivot->role === 'admin' && $member->is_active && $role !== 'admin') {
                if (! $this->hasOtherActiveAdministrator($locked, $member)) {
                    throw ValidationException::withMessages(['memberRole' => 'Debe permanecer al menos un administrador activo en la organización.']);
                }
            }
            $locked->users()->updateExistingPivot($member->id, ['role' => $role]);
            $this->audit('admin.organization.member_role_changed', ['target_user_id' => $member->id, 'role' => $role]);
        });

        $this->dispatch('organization-member-saved');
        \Flux::toast(text: 'Rol actualizado.', variant: 'success');
    }

    public function removeMember(string $userId): void
    {
        $organization = $this->authorizedOrganization();
        DB::transaction(function () use ($organization, $userId): void {
            $locked = Organization::query()->whereKey($organization->id)->lockForUpdate()->firstOrFail();
            $member = $locked->users()->whereKey($userId)->firstOrFail();
            if ($member->pivot->role === 'admin' && $member->is_active) {
                if (! $this->hasOtherActiveAdministrator($locked, $member)) {
                    throw ValidationException::withMessages(['memberRole' => 'No se puede quitar al último administrador activo de la organización.']);
                }
            }
            $locked->users()->detach($member->id);
            ApplicationAssignment::query()->where('user_id', $member->id)->where('organization_id', $locked->id)->delete();
            $this->audit('admin.organization.member_removed', ['target_user_id' => $member->id]);
        });

        $this->dispatch('organization-member-saved');
        \Flux::toast(text: 'Usuario y accesos de esta organización fueron retirados.', variant: 'success');
    }

    public function assignApplication(): void
    {
        $organization = $this->authorizedOrganization();
        $data = $this->validate([
            'grantUserId' => ['required', 'uuid', 'exists:users,id'],
            'grantApplicationId' => ['required', 'uuid', 'exists:applications,id'],
        ]);

        if (! $organization->users()->whereKey($data['grantUserId'])->exists()) {
            throw ValidationException::withMessages(['grantUserId' => 'El usuario no pertenece a esta organización.']);
        }
        if (! $organization->applications()->whereKey($data['grantApplicationId'])->wherePivot('is_active', true)->exists()) {
            throw ValidationException::withMessages(['grantApplicationId' => 'La aplicación no está habilitada para esta organización.']);
        }
        DB::transaction(function () use ($organization, $data): void {
            Organization::query()->whereKey($organization->id)->lockForUpdate()->firstOrFail();
            User::query()->whereKey($data['grantUserId'])->lockForUpdate()->firstOrFail();
            ApplicationAssignment::query()->updateOrCreate([
                'application_id' => $data['grantApplicationId'], 'user_id' => $data['grantUserId'], 'organization_id' => $organization->id,
            ]);
            $this->audit('admin.organization.application_assigned', ['target_user_id' => $data['grantUserId'], 'application_id' => $data['grantApplicationId']]);
        });
        $this->grantUserId = '';
        $this->grantApplicationId = '';
        $this->dispatch('organization-assignment-saved');
        \Flux::toast(text: 'Acceso a la aplicación asignado.', variant: 'success');
    }

    public function revokeApplication(string $assignmentId): void
    {
        $organization = $this->authorizedOrganization();
        DB::transaction(function () use ($organization, $assignmentId): void {
            $assignment = ApplicationAssignment::query()->whereKey($assignmentId)->where('organization_id', $organization->id)->lockForUpdate()->firstOrFail();
            $assignment->delete();
            $this->audit('admin.organization.application_revoked', ['target_user_id' => $assignment->user_id, 'application_id' => $assignment->application_id]);
        });
        $this->dispatch('organization-assignment-saved');
        \Flux::toast(text: 'Acceso revocado.', variant: 'success');
    }

    public function render()
    {
        $organization = $this->authorizedOrganization();
        if (! in_array($this->perPage, [10, 25, 50], true)) $this->perPage = 10;
        $members = $organization->users()
            ->when($this->memberSearch !== '', fn (Builder $q) => $q->where(fn (Builder $sub) => $sub
                ->where('given_name', 'ilike', '%'.$this->memberSearch.'%')
                ->orWhere('family_name', 'ilike', '%'.$this->memberSearch.'%')
                ->orWhere('email', 'ilike', '%'.$this->memberSearch.'%')))
            ->when($this->memberRoleFilter !== 'all', fn (Builder $q) => $q->wherePivot('role', $this->memberRoleFilter))
            ->orderBy($this->sort === 'role' ? 'organization_user.role' : ($this->sort === 'is_active' ? 'users.is_active' : 'users.'.$this->sort), $this->direction)->orderBy('users.id')
            ->paginate($this->perPage, ['users.*', 'organization_user.role as membership_role'], 'membersPage');

        $assignments = ApplicationAssignment::query()->with(['user:id,given_name,family_name,email', 'application:id,name'])
            ->where('organization_id', $organization->id)
            ->when($this->assignmentSearch !== '', fn (Builder $q) => $q->where(fn (Builder $search) => $search
                ->whereHas('user', fn (Builder $user) => $user->where('email', 'ilike', '%'.$this->assignmentSearch.'%')->orWhere('given_name', 'ilike', '%'.$this->assignmentSearch.'%'))
                ->orWhereHas('application', fn (Builder $app) => $app->where('name', 'ilike', '%'.$this->assignmentSearch.'%'))))
            ->orderByDesc('created_at')->paginate($this->perPage, ['*'], 'assignmentsPage');

        $availableUsers = User::query()->where('is_active', true)->where('role', 'member')
            ->whereDoesntHave('organizations')
            ->where(fn (Builder $q) => $q->where('email', 'ilike', '%'.$this->availableUserSearch.'%')
                ->orWhere('given_name', 'ilike', '%'.$this->availableUserSearch.'%')
                ->orWhere('family_name', 'ilike', '%'.$this->availableUserSearch.'%'))
            ->orderBy('family_name')->orderBy('given_name')->limit(20)->get(['id', 'given_name', 'family_name', 'email']);
        $grantMembers = $organization->users()->where('users.is_active', true)
            ->where(fn (Builder $q) => $q->where('email', 'ilike', '%'.$this->grantUserSearch.'%')->orWhere('given_name', 'ilike', '%'.$this->grantUserSearch.'%')->orWhere('family_name', 'ilike', '%'.$this->grantUserSearch.'%'))
            ->orderBy('family_name')->limit(20)->get(['users.id', 'users.given_name', 'users.family_name', 'users.email']);
        $applications = $organization->applications()->where('applications.is_active', true)->wherePivot('is_active', true)->orderBy('applications.name')->get(['applications.id', 'applications.name']);

        return view('livewire.organization-admin.index', compact('organization', 'members', 'assignments', 'availableUsers', 'grantMembers', 'applications'));
    }

    private function authorizedOrganization(): Organization
    {
        $organization = Organization::query()->whereKey($this->organizationId)->where('is_active', true)->firstOrFail();
        $actor = Auth::guard('identity')->user();
        abort_unless($actor instanceof User && $actor->is_active && $actor->isOrganizationAdministrator($organization), 403);
        return $organization;
    }

    private function hasOtherActiveAdministrator(Organization $organization, User $except): bool
    {
        return $organization->users()->wherePivot('role', 'admin')->where('users.is_active', true)->where('users.id', '!=', $except->id)->exists();
    }

    private function audit(string $event, array $context): void
    {
        DB::table('security_events')->insert([
            'id' => (string) Str::uuid(), 'user_id' => Auth::guard('identity')->id(), 'organization_id' => $this->organizationId,
            'event' => $event, 'outcome' => 'success', 'ip_address' => request()->ip(),
            'user_agent' => mb_substr((string) request()->userAgent(), 0, 255),
            'context' => json_encode($context, JSON_THROW_ON_ERROR), 'created_at' => now(),
        ]);
    }
}
