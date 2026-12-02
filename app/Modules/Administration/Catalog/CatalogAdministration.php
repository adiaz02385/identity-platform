<?php

declare(strict_types=1);

namespace App\Modules\Administration\Catalog;

use App\Models\Application;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class CatalogAdministration
{
    public function createOrganization(array $input, User $actor, Request $request): Organization
    {
        $this->authorize($actor);
        $data = Validator::make($input, ['name' => ['required', 'string', 'max:150'], 'slug' => ['required', 'alpha_dash', 'max:100', 'unique:organizations,slug']])->validate();
        return DB::transaction(function () use ($data, $actor, $request): Organization {
            $organization = Organization::query()->create($data + ['is_active' => true]);
            $this->audit($actor, $request, 'admin.organization.created', ['organization_id' => $organization->id]);
            return $organization;
        });
    }

    public function updateOrganization(Organization $organization, array $input, User $actor, Request $request): Organization
    {
        $this->authorize($actor);
        $data = Validator::make($input, [
            'name' => ['required', 'string', 'max:150'], 'slug' => ['required', 'alpha_dash', 'max:100', Rule::unique('organizations', 'slug')->ignore($organization->id)],
            'is_active' => ['required', 'boolean'], 'application_ids' => ['sometimes', 'array'], 'application_ids.*' => ['uuid', 'distinct', 'exists:applications,id'],
        ])->validate();
        return DB::transaction(function () use ($organization, $data, $actor, $request): Organization {
            $locked = Organization::query()->whereKey($organization->id)->lockForUpdate()->firstOrFail();
            $locked->update(collect($data)->only(['name', 'slug', 'is_active'])->all());
            $locked->applications()->sync(collect($data['application_ids'] ?? [])->mapWithKeys(fn (string $id) => [$id => ['is_active' => true]])->all());
            $this->audit($actor, $request, 'admin.organization.updated', ['organization_id' => $locked->id]);
            return $locked;
        });
    }

    public function createApplication(array $input, User $actor, Request $request): Application
    {
        $this->authorize($actor);
        $data = Validator::make($input, [
            'name' => ['required', 'string', 'max:150'], 'slug' => ['required', 'alpha_dash', 'max:100', 'unique:applications,slug'],
            'description' => ['nullable', 'string', 'max:500'], 'url' => ['required', 'url', 'max:2048'],
        ])->validate();
        $this->assertHttps($data['url']);
        return DB::transaction(function () use ($data, $actor, $request): Application {
            $application = Application::query()->create($data + ['is_active' => true]);
            $this->audit($actor, $request, 'admin.application.created', ['application_id' => $application->id]);
            return $application;
        });
    }

    public function updateApplication(Application $application, array $input, User $actor, Request $request): Application
    {
        $this->authorize($actor);
        $data = Validator::make($input, [
            'name' => ['required', 'string', 'max:150'], 'slug' => ['required', 'alpha_dash', 'max:100', Rule::unique('applications', 'slug')->ignore($application->id)],
            'description' => ['nullable', 'string', 'max:500'], 'url' => ['required', 'url', 'max:2048'], 'is_active' => ['required', 'boolean'],
        ])->validate();
        $this->assertHttps($data['url']);
        return DB::transaction(function () use ($application, $data, $actor, $request): Application {
            $locked = Application::query()->whereKey($application->id)->lockForUpdate()->firstOrFail();
            $locked->update($data);
            $this->audit($actor, $request, 'admin.application.updated', ['application_id' => $locked->id]);
            return $locked;
        });
    }

    private function assertHttps(string $url): void
    {
        if (! app()->environment('local') && ! str_starts_with($url, 'https://')) {
            throw ValidationException::withMessages(['url' => 'Las aplicaciones publicadas deben usar HTTPS.']);
        }
    }

    private function authorize(User $actor): void
    {
        abort_unless($actor->is_active && $actor->isSuperAdministrator(), 403);
    }

    private function audit(User $actor, Request $request, string $event, array $context): void
    {
        DB::table('security_events')->insert([
            'id' => (string) Str::uuid(), 'user_id' => $actor->id, 'event' => $event, 'outcome' => 'success',
            'ip_address' => $request->ip(), 'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
            'context' => json_encode($context, JSON_THROW_ON_ERROR), 'created_at' => now(),
        ]);
    }
}
