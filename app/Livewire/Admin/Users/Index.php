<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Users;

use App\Models\Organization;
use App\Models\User;
use App\Modules\Administration\Users\UserAdministration;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

final class Index extends Component
{
    use WithPagination;

    public string $search = '';
    public string $status = 'all';
    public string $role = 'all';
    #[Locked]
    public string $sort = 'family_name';
    #[Locked]
    public string $direction = 'asc';
    public int $perPage = 10;
    public bool $editing = false;
    public ?string $userId = null;
    public string $given_name = '';
    public string $family_name = '';
    public string $email = '';
    public string $password = '';
    public string $password_confirmation = '';
    public string $userRole = 'member';
    public bool $is_active = true;
    /** @var array<int, string> */
    public array $organization_ids = [];
    public string $organizationSearch = '';

    protected string $paginationTheme = 'tailwind';

    public function updatedSearch(): void { $this->resetPage(); }
    public function updatedStatus(): void { $this->resetPage(); }
    public function updatedRole(): void { $this->resetPage(); }
    public function updatedPerPage(): void { if (! in_array($this->perPage, [10, 25, 50], true)) $this->perPage = 10; $this->resetPage(); }

    public function sortBy(string $column): void
    {
        abort_unless(in_array($column, ['family_name', 'email', 'role', 'is_active'], true), 400);
        $this->direction = $this->sort === $column && $this->direction === 'asc' ? 'desc' : 'asc';
        $this->sort = $column;
    }

    public function openCreate(): void
    {
        $this->authorizeAdministrator();
        $this->resetForm();
        $this->dispatch('modal-show', name: 'admin-user-form');
    }

    public function openEdit(string $id): void
    {
        $this->authorizeAdministrator();
        $user = User::query()->with('organizations:id')->findOrFail($id);
        $this->userId = (string) $user->id;
        $this->editing = true;
        $this->given_name = $user->given_name;
        $this->family_name = $user->family_name;
        $this->email = $user->email;
        $this->userRole = $user->role;
        $this->is_active = $user->is_active;
        $this->organization_ids = $user->organizations->modelKeys();
        $this->resetValidation();
        $this->dispatch('modal-show', name: 'admin-user-form');
    }

    public function save(UserAdministration $users): void
    {
        $this->authorizeAdministrator();
        $this->validate([
            'given_name' => ['required', 'string', 'max:100'],
            'family_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->userId)],
            'userRole' => ['required', Rule::in(['member', 'superadmin'])],
            'is_active' => ['boolean'],
            'organization_ids' => ['array'],
            'organization_ids.*' => ['uuid', 'distinct', 'exists:organizations,id'],
            'password' => [$this->editing ? 'nullable' : 'required', 'string', 'max:128', \Bambamboole\LaravelOidc\Server\Shared\Realms\Settings\PasswordPolicy::fromConfig()->rule(), 'confirmed'],
        ], [], [
            'userRole' => 'rol global', 'organization_ids' => 'organizaciones',
            'password' => 'contraseña', 'given_name' => 'nombre', 'family_name' => 'apellido',
        ]);

        $payload = [
            'given_name' => $this->given_name, 'family_name' => $this->family_name,
            'email' => $this->email, 'role' => $this->userRole,
            'is_active' => $this->is_active, 'organization_ids' => $this->organization_ids,
            'password' => $this->password ?: null, 'password_confirmation' => $this->password_confirmation,
        ];

        if ($this->editing) {
            $users->update(User::query()->findOrFail($this->userId), $payload, Auth::guard('identity')->user(), request());
        } else {
            $users->create($payload, Auth::guard('identity')->user(), request());
        }

        $this->dispatch('modal-close', name: 'admin-user-form');
        $this->dispatch('user-saved');
        \Flux::toast(text: $this->editing ? 'Usuario actualizado.' : 'Usuario creado.', variant: 'success');
        $this->resetForm();
        $this->resetPage();
    }

    public function confirmToggle(string $id): void
    {
        $this->authorizeAdministrator();
        $user = User::query()->findOrFail($id);
        $this->dispatch('user-toggle-confirm', userId: (string) $user->id, active: (bool) $user->is_active, name: $user->name);
    }

    public function toggleActive(string $id, UserAdministration $users): bool
    {
        $this->authorizeAdministrator();
        $user = User::query()->findOrFail($id);
        try {
            $users->update($user, [
                'given_name' => $user->given_name, 'family_name' => $user->family_name,
                'email' => $user->email, 'role' => $user->role,
                'is_active' => ! $user->is_active,
                'organization_ids' => $user->organizations()->pluck('organizations.id')->all(),
                'password' => null,
            ], Auth::guard('identity')->user(), request());
        } catch (ValidationException $exception) {
            \Flux::toast(text: $exception->validator->errors()->first(), variant: 'warning');
            return false;
        }
        $this->dispatch('user-saved');
        \Flux::toast(text: $user->is_active ? 'Usuario suspendido.' : 'Usuario reactivado.', variant: 'success');
        return true;
    }

    public function render()
    {
        $this->authorizeAdministrator();
        if (! in_array($this->perPage, [10, 25, 50], true)) $this->perPage = 10;

        $query = User::query()->with(['applications:id,name', 'organizations:id,name'])
            ->when($this->search !== '', fn (Builder $q) => $q->where(fn (Builder $sub) => $sub
                ->where('given_name', 'ilike', '%'.$this->search.'%')
                ->orWhere('family_name', 'ilike', '%'.$this->search.'%')
                ->orWhere('email', 'ilike', '%'.$this->search.'%')))
            ->when($this->status !== 'all', fn (Builder $q) => $q->where('is_active', $this->status === 'active'))
            ->when($this->role !== 'all', fn (Builder $q) => $q->where('role', $this->role));

        $users = $query->orderBy($this->sort, $this->direction)->orderBy('id')->paginate($this->perPage);
        $organizations = Organization::query()->where('name', 'ilike', '%'.$this->organizationSearch.'%')
            ->orderBy('name')->limit(20)->get(['id', 'name']);

        return view('livewire.admin.users.index', compact('users', 'organizations'));
    }

    private function authorizeAdministrator(): void
    {
        $actor = Auth::guard('identity')->user();
        abort_unless($actor instanceof User && $actor->is_active && $actor->isSuperAdministrator(), 403);
    }

    private function resetForm(): void
    {
        $this->reset(['editing', 'userId', 'given_name', 'family_name', 'email', 'password', 'password_confirmation', 'organization_ids']);
        $this->userRole = 'member';
        $this->is_active = true;
        $this->resetValidation();
    }
}
