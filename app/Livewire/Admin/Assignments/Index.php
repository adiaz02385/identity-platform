<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Assignments;

use App\Models\Application;
use App\Models\ApplicationAssignment;
use App\Models\Organization;
use App\Models\User;
use App\Modules\Administration\Assignments\AssignmentAdministration;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithPagination;

final class Index extends Component
{
    use WithPagination;

    public string $search = '';
    public string $scope = 'all';
    public int $perPage = 10;
    public string $userSearch = '';
    public string $applicationSearch = '';
    public string $organizationSearch = '';
    public string $userId = '';
    public string $applicationId = '';
    public string $organizationId = '';

    public function updatedSearch(): void { $this->resetPage(); }
    public function updatedScope(): void { $this->resetPage(); }
    public function updatedPerPage(): void { if (! in_array($this->perPage, [10, 25, 50], true)) $this->perPage = 10; $this->resetPage(); }

    public function openAssignModal(): void
    {
        $this->authorizeAdministrator();
        $this->resetValidation();
        $this->dispatch('modal-show', name: 'admin-assignment-form');
    }

    public function assign(AssignmentAdministration $service): void
    {
        $actor = $this->authorizeAdministrator();
        $this->validate([
            'userId' => ['required', 'uuid', 'exists:users,id'],
            'applicationId' => ['required', 'uuid', 'exists:applications,id'],
            'organizationId' => ['nullable', 'uuid', 'exists:organizations,id'],
        ], [
            'userId.required' => 'Selecciona un usuario.',
            'applicationId.required' => 'Selecciona una aplicación.',
            'organizationId.uuid' => 'Selecciona una organización o el acceso general.',
            'organizationId.exists' => 'La organización seleccionada ya no está disponible.',
        ]);

        try {
            $service->assign([
                'user_id' => $this->userId,
                'application_id' => $this->applicationId,
                'organization_id' => $this->organizationId ?: null,
            ], $actor, request());
        } catch (ValidationException $exception) {
            $this->addError('form', $exception->validator->errors()->first());
            return;
        }

        $this->resetValidation();
        $this->userId = $this->applicationId = $this->organizationId = '';
        $this->reset(['userSearch', 'applicationSearch', 'organizationSearch']);
        $this->dispatch('modal-close', name: 'admin-assignment-form');
        $this->dispatch('assignment-saved');
        \Flux::toast(text: 'Acceso asignado.', variant: 'success');
    }

    public function revoke(string $id, AssignmentAdministration $service): void
    {
        $actor = $this->authorizeAdministrator();
        $service->revoke(ApplicationAssignment::query()->findOrFail($id), $actor, request());
        $this->dispatch('assignment-saved');
        \Flux::toast(text: 'Acceso revocado.', variant: 'success');
    }

    public function render()
    {
        $this->authorizeAdministrator();
        if (! in_array($this->perPage, [10, 25, 50], true)) $this->perPage = 10;
        $assignments = ApplicationAssignment::query()->with([
            'user:id,given_name,family_name,email', 'application:id,name', 'organization:id,name',
        ])->when($this->search !== '', fn (Builder $query) => $query->where(fn (Builder $match) =>
            $match->whereHas('user', fn (Builder $user) => $user->where('email', 'ilike', '%'.$this->search.'%')->orWhere('given_name', 'ilike', '%'.$this->search.'%'))
                ->orWhereHas('application', fn (Builder $application) => $application->where('name', 'ilike', '%'.$this->search.'%'))
                ->orWhereHas('organization', fn (Builder $organization) => $organization->where('name', 'ilike', '%'.$this->search.'%'))))
            ->when($this->scope === 'global', fn (Builder $query) => $query->whereNull('organization_id'))
            ->when($this->scope === 'organization', fn (Builder $query) => $query->whereNotNull('organization_id'))
            ->orderByDesc('created_at')->paginate($this->perPage);

        $users = User::query()->where('is_active', true)->where(fn (Builder $query) => $query
            ->where('email', 'ilike', '%'.$this->userSearch.'%')->orWhere('given_name', 'ilike', '%'.$this->userSearch.'%')->orWhere('family_name', 'ilike', '%'.$this->userSearch.'%')
            ->orWhereRaw("concat_ws(' ', given_name, family_name) ilike ?", ['%'.$this->userSearch.'%']))
            ->orderBy('family_name')->limit(20)->get(['id', 'given_name', 'family_name', 'email']);
        $applications = Application::query()->where('is_active', true)->where('name', 'ilike', '%'.$this->applicationSearch.'%')->orderBy('name')->limit(20)->get(['id', 'name']);
        $organizations = Organization::query()->where('is_active', true)->where('name', 'ilike', '%'.$this->organizationSearch.'%')->orderBy('name')->limit(20)->get(['id', 'name']);

        return view('livewire.admin.assignments.index', compact('assignments', 'users', 'applications', 'organizations'));
    }

    private function authorizeAdministrator(): User
    {
        $actor = Auth::guard('identity')->user();
        abort_unless($actor instanceof User && $actor->is_active && $actor->isSuperAdministrator(), 403);
        return $actor;
    }
}
