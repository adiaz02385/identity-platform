<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\ApplicationAssignment;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrganizationAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('auth.guards.identity', [
            'driver' => 'session',
            'provider' => 'users',
        ]);
    }

    public function test_organization_administrator_cannot_access_another_organizations_admin_area(): void
    {
        $administrator = User::factory()->create(['role' => 'member', 'is_active' => true]);
        $firstOrganization = Organization::query()->create(['name' => 'Organización Uno', 'slug' => 'organizacion-uno']);
        $secondOrganization = Organization::query()->create(['name' => 'Organización Dos', 'slug' => 'organizacion-dos']);
        $firstOrganization->users()->attach($administrator->id, ['role' => 'admin']);

        $this->actingAs($administrator, 'identity')
            ->get(route('organization-admin.index', $secondOrganization))
            ->assertForbidden();
    }

    public function test_inactive_organization_administrator_does_not_count_as_the_last_active_administrator(): void
    {
        $this->withoutVite();
        $activeAdministrator = User::factory()->create(['role' => 'member', 'is_active' => true]);
        $inactiveAdministrator = User::factory()->create(['role' => 'member', 'is_active' => false]);
        $organization = Organization::query()->create(['name' => 'Organización', 'slug' => 'organizacion']);
        $organization->users()->attach($activeAdministrator->id, ['role' => 'admin']);
        $organization->users()->attach($inactiveAdministrator->id, ['role' => 'admin']);

        $this->actingAs($activeAdministrator, 'identity')
            ->put(route('organization-admin.members.role', [$organization, $activeAdministrator]), ['role' => 'member'])
            ->assertUnprocessable();

        $this->assertDatabaseHas('organization_user', [
            'organization_id' => $organization->id,
            'user_id' => $activeAdministrator->id,
            'role' => 'admin',
        ]);
    }

    public function test_global_administrator_cannot_remove_an_organizations_last_active_administrator(): void
    {
        $this->withoutVite();
        $superAdministrator = User::factory()->create(['role' => 'superadmin', 'is_active' => true]);
        $organizationAdministrator = User::factory()->create(['role' => 'member', 'is_active' => true]);
        $organization = Organization::query()->create(['name' => 'Organización', 'slug' => 'organizacion']);
        $organization->users()->attach($organizationAdministrator->id, ['role' => 'admin']);

        $this->actingAs($superAdministrator, 'identity')
            ->put(route('admin.users.update', $organizationAdministrator), [
                'given_name' => $organizationAdministrator->given_name,
                'family_name' => $organizationAdministrator->family_name,
                'email' => $organizationAdministrator->email,
                'role' => 'member',
                'is_active' => true,
                'organization_ids' => [],
            ])
            ->assertSessionHasErrors('organization_ids');

        $this->assertDatabaseHas('organization_user', [
            'organization_id' => $organization->id,
            'user_id' => $organizationAdministrator->id,
            'role' => 'admin',
        ]);
    }

    public function test_administratively_created_accounts_start_with_unverified_email(): void
    {
        $this->withoutVite();
        $superAdministrator = User::factory()->create(['role' => 'superadmin', 'is_active' => true]);

        $this->actingAs($superAdministrator, 'identity')
            ->post(route('admin.users.store'), [
                'given_name' => 'Nueva',
                'family_name' => 'Cuenta',
                'email' => 'nueva.cuenta@example.test',
                'password' => 'S3gura!Password123',
                'password_confirmation' => 'S3gura!Password123',
                'role' => 'member',
                'organization_id' => '',
            ])
            ->assertSessionHasNoErrors();

        $user = User::query()->where('email', 'nueva.cuenta@example.test')->firstOrFail();
        $this->assertNull($user->email_verified_at);
        $this->assertFalse($user->hasVerifiedEmail());
    }

    public function test_application_grants_can_be_scoped_to_multiple_organizations_and_globally(): void
    {
        $user = User::factory()->create();
        $application = Application::query()->create([
            'name' => 'Portal',
            'slug' => 'portal',
            'url' => 'https://portal.example.test',
        ]);
        $firstOrganization = Organization::query()->create(['name' => 'Organización Uno', 'slug' => 'organizacion-uno']);
        $secondOrganization = Organization::query()->create(['name' => 'Organización Dos', 'slug' => 'organizacion-dos']);

        ApplicationAssignment::query()->create([
            'application_id' => $application->id,
            'user_id' => $user->id,
        ]);
        ApplicationAssignment::query()->create([
            'application_id' => $application->id,
            'user_id' => $user->id,
            'organization_id' => $firstOrganization->id,
        ]);
        ApplicationAssignment::query()->create([
            'application_id' => $application->id,
            'user_id' => $user->id,
            'organization_id' => $secondOrganization->id,
        ]);

        $this->assertSame(3, ApplicationAssignment::query()->where('user_id', $user->id)->count());
        $this->assertTrue(ApplicationAssignment::query()->where('user_id', $user->id)->whereNull('organization_id')->firstOrFail()->isGlobal());
    }

    public function test_portal_loads_an_application_enabled_for_the_users_organization(): void
    {
        $this->withoutVite();
        $user = User::factory()->create(['role' => 'member', 'is_active' => true]);
        $organization = Organization::query()->create(['name' => 'Organización Uno', 'slug' => 'organizacion-uno']);
        $application = Application::query()->create([
            'name' => 'Portal de prueba',
            'slug' => 'portal-prueba',
            'url' => 'https://portal.example.test',
        ]);

        $organization->users()->attach($user->id, ['role' => 'member']);
        $organization->applications()->attach($application->id, ['is_active' => true]);
        ApplicationAssignment::query()->create([
            'application_id' => $application->id,
            'user_id' => $user->id,
            'organization_id' => $organization->id,
        ]);

        $this->actingAs($user, 'identity')
            ->get('/portal')
            ->assertOk()
            ->assertSee('Portal de prueba');
    }
}
