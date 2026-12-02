<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Organizations;

use App\Models\Organization;
use App\Models\Application;
use App\Models\User;
use App\Modules\Administration\Catalog\CatalogAdministration;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\Attributes\Locked;
use Livewire\WithPagination;

final class Index extends Component
{
    use WithPagination;

    public string $search = '';
    public string $status = 'all';
    #[Locked]
    public string $sort = 'name';
    #[Locked]
    public string $direction = 'asc';
    public int $perPage = 10;
    public bool $editing = false;
    public ?string $organizationId = null;
    public string $name = '';
    public string $slug = '';
    public bool $is_active = true;
    /** @var array<int, string> */
    public array $application_ids = [];
    public string $applicationSearch = '';
    protected $queryString = ['search' => ['except' => ''], 'status' => ['except' => 'all']];

    public function updatedSearch(): void { $this->resetPage(); }
    public function updatedStatus(): void { $this->resetPage(); }
    public function updatedPerPage(): void { if (! in_array($this->perPage, [10, 25, 50], true)) $this->perPage = 10; $this->resetPage(); }

    public function sortBy(string $field): void
    {
        abort_unless(in_array($field, ['name', 'slug', 'is_active'], true), 400);
        $this->direction = $this->sort === $field && $this->direction === 'asc' ? 'desc' : 'asc';
        $this->sort = $field;
    }

    public function openCreate(): void
    {
        $this->authorizeAdministrator();
        $this->resetForm();
        $this->dispatch('modal-show', name: 'admin-organization-form');
    }

    public function openEdit(string $id): void
    {
        $this->authorizeAdministrator();
        $organization = Organization::query()->findOrFail($id);
        $this->editing = true;
        $this->organizationId = (string) $organization->id;
        $this->name = $organization->name;
        $this->slug = $organization->slug;
        $this->is_active = $organization->is_active;
        $this->application_ids = $organization->applications()->pluck('applications.id')->map(fn ($id) => (string) $id)->all();
        $this->resetValidation();
        $this->dispatch('modal-show', name: 'admin-organization-form');
    }

    public function save(CatalogAdministration $catalog): void
    {
        $actor = $this->authorizeAdministrator();
        $this->validate(['name' => ['required', 'string', 'max:150'], 'slug' => ['required', 'alpha_dash', 'max:100']]);
        $payload = ['name' => $this->name, 'slug' => $this->slug, 'is_active' => $this->is_active, 'application_ids' => $this->application_ids];

        if ($this->editing) {
            $catalog->updateOrganization(Organization::query()->findOrFail($this->organizationId), $payload, $actor, request());
        } else {
            $catalog->createOrganization($payload, $actor, request());
        }

        $this->dispatch('modal-close', name: 'admin-organization-form');
        $this->dispatch('organization-saved');
        \Flux::toast(text: $this->editing ? 'Organización actualizada.' : 'Organización creada.', variant: 'success');
        $this->resetForm();
    }

    public function render()
    {
        $this->authorizeAdministrator();
        if (! in_array($this->perPage, [10, 25, 50], true)) $this->perPage = 10;
        $organizations = Organization::query()->withCount(['users', 'applications'])
            ->when($this->search !== '', fn (Builder $query) => $query->where(fn (Builder $match) => $match->where('name', 'ilike', '%'.$this->search.'%')->orWhere('slug', 'ilike', '%'.$this->search.'%')))
            ->when($this->status !== 'all', fn (Builder $query) => $query->where('is_active', $this->status === 'active'))
            ->orderBy($this->sort, $this->direction)->orderBy('id')->paginate($this->perPage);
        $applications = Application::query()->where('name', 'ilike', '%'.$this->applicationSearch.'%')->orderBy('name')->limit(20)->get(['id', 'name']);
        return view('livewire.admin.organizations.index', compact('organizations', 'applications'));
    }

    private function authorizeAdministrator(): User
    {
        $actor = Auth::guard('identity')->user();
        abort_unless($actor instanceof User && $actor->is_active && $actor->isSuperAdministrator(), 403);
        return $actor;
    }

    private function resetForm(): void
    {
        $this->reset(['editing', 'organizationId', 'name', 'slug', 'application_ids']);
        $this->is_active = true;
        $this->resetValidation();
    }
}
