<?php

declare(strict_types=1);

namespace App\Modules\Administration\Assignments;

use App\Models\ApplicationAssignment;
use App\Models\Application;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class AssignmentAdministration
{
    public function assign(array $input, User $actor, Request $request): ApplicationAssignment
    {
        $this->authorize($actor);
        $data = Validator::make($input, [
            'user_id' => ['required', 'uuid', 'exists:users,id'],
            'application_id' => ['required', 'uuid', 'exists:applications,id'],
            'organization_id' => ['nullable', 'uuid', 'exists:organizations,id'],
        ])->validate();
        $user = User::query()->whereKey($data['user_id'])->where('is_active', true)->firstOrFail();
        $application = Application::query()->whereKey($data['application_id'])->where('is_active', true)->firstOrFail();
        $organizationId = $data['organization_id'] ?: null;

        if ($organizationId !== null) {
            $organization = Organization::query()->whereKey($organizationId)->where('is_active', true)->firstOrFail();
            if (! $organization->users()->whereKey($user->id)->exists()) {
                throw ValidationException::withMessages(['organization_id' => 'Asigna primero el usuario a esa organización.']);
            }
            if (! $organization->applications()->whereKey($application->id)->wherePivot('is_active', true)->exists()) {
                throw ValidationException::withMessages(['organization_id' => 'Habilita primero la aplicación para esa organización.']);
            }
        }

        return DB::transaction(function () use ($actor, $request, $user, $application, $organizationId): ApplicationAssignment {
            User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $assignment = ApplicationAssignment::query()->updateOrCreate([
                'application_id' => $application->id, 'user_id' => $user->id, 'organization_id' => $organizationId,
            ]);
            $this->audit($actor, $request, 'admin.application.assigned', [
                'target_user_id' => $user->id, 'application_id' => $application->id, 'organization_id' => $organizationId,
            ]);
            return $assignment;
        });
    }

    public function revoke(ApplicationAssignment $assignment, User $actor, Request $request): void
    {
        $this->authorize($actor);
        DB::transaction(function () use ($assignment, $actor, $request): void {
            $locked = ApplicationAssignment::query()->whereKey($assignment->id)->lockForUpdate()->firstOrFail();
            $locked->delete();
            $this->audit($actor, $request, 'admin.application.revoked', [
                'target_user_id' => $locked->user_id, 'application_id' => $locked->application_id, 'organization_id' => $locked->organization_id,
            ]);
        });
    }

    private function authorize(User $actor): void
    {
        abort_unless($actor->is_active && $actor->isSuperAdministrator(), 403);
    }

    private function audit(User $actor, Request $request, string $event, array $context): void
    {
        DB::table('security_events')->insert([
            'id' => (string) Str::uuid(), 'user_id' => $actor->id, 'organization_id' => $context['organization_id'] ?? null,
            'event' => $event, 'outcome' => 'success', 'ip_address' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
            'context' => json_encode($context, JSON_THROW_ON_ERROR), 'created_at' => now(),
        ]);
    }
}
