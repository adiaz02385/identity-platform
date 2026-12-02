<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Applications;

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
    public ?string $applicationId = null;
    public string $name = '';
    public string $slug = '';
    public string $url = '';
    public string $description = '';
    public bool $is_active = true;

    public function updatedSearch(): void { $this->resetPage(); }
    public function updatedStatus(): void { $this->resetPage(); }
    public function updatedPerPage(): void { if (! in_array($this->perPage, [10, 25, 50], true)) $this->perPage = 10; $this->resetPage(); }

    public function sortBy(string $field): void
    {
        abort_unless(in_array($field, ['name', 'slug', 'url', 'is_active'], true), 400);
        $this->direction = $this->sort === $field && $this->direction === 'asc' ? 'desc' : 'asc';
        $this->sort = $field;
    }

    public function openCreate(): void
    {
        $this->authorizeAdministrator();
        $this->resetForm();
        $this->dispatch('modal-show', name: 'admin-application-form');
    }

    public function openEdit(string $id): void
    {
        $this->authorizeAdministrator();
        $application = Application::query()->findOrFail($id);
        $this->editing = true;
        $this->applicationId = (string) $application->id;
        $this->name = $application->name;
        $this->slug = $application->slug;
        $this->url = $application->url;
        $this->description = $application->description ?? '';
        $this->is_active = $application->is_active;
        $this->resetValidation();
        $this->dispatch('modal-show', name: 'admin-application-form');
    }

    public function save(CatalogAdministration $catalog): void
    {
        $actor = $this->authorizeAdministrator();
        $this->validate([
            'name' => ['required', 'string', 'max:150'], 'slug' => ['required', 'alpha_dash', 'max:100'],
            'url' => ['required', 'url', 'max:2048'], 'description' => ['nullable', 'string', 'max:500'],
        ]);
        $payload = ['name' => $this->name, 'slug' => $this->slug, 'url' => $this->url, 'description' => $this->description ?: null, 'is_active' => $this->is_active];
        if ($this->editing) {
            $catalog->updateApplication(Application::query()->findOrFail($this->applicationId), $payload, $actor, request());
        } else {
            $catalog->createApplication($payload, $actor, request());
        }
        $this->dispatch('modal-close', name: 'admin-application-form');
        $this->dispatch('application-saved');
        \Flux::toast(text: $this->editing ? 'Aplicación actualizada.' : 'Aplicación registrada.', variant: 'success');
        $this->resetForm();
    }

    public function render()
    {
        $this->authorizeAdministrator();
        if (! in_array($this->perPage, [10, 25, 50], true)) $this->perPage = 10;
        $applications = Application::query()->withCount('users')
            ->when($this->search !== '', fn (Builder $query) => $query->where(fn (Builder $match) => $match->where('name', 'ilike', '%'.$this->search.'%')->orWhere('slug', 'ilike', '%'.$this->search.'%')))
            ->when($this->status !== 'all', fn (Builder $query) => $query->where('is_active', $this->status === 'active'))
            ->orderBy($this->sort, $this->direction)->orderBy('id')->paginate($this->perPage);
        return view('livewire.admin.applications.index', compact('applications'));
    }

    private function authorizeAdministrator(): User
    {
        $actor = Auth::guard('identity')->user();
        abort_unless($actor instanceof User && $actor->is_active && $actor->isSuperAdministrator(), 403);
        return $actor;
    }

    private function resetForm(): void
    {
        $this->reset(['editing', 'applicationId', 'name', 'slug', 'url', 'description']);
        $this->is_active = true;
        $this->resetValidation();
    }
}
