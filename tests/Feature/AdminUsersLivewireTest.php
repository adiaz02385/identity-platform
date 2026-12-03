<?php

namespace Tests\Feature;

use App\Livewire\Admin\Users\Index;
use App\Livewire\Admin\Organizations\Index as OrganizationsIndex;
use App\Livewire\Admin\Applications\Index as ApplicationsIndex;
use App\Livewire\Admin\Assignments\Index as AssignmentsIndex;
use App\Livewire\OrganizationAdmin\Index as OrganizationIndex;
use App\Models\Application;
use App\Models\ApplicationAssignment;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminUsersLivewireTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('auth.guards.identity', ['driver' => 'session', 'provider' => 'users']);
    }

    public function test_superadministrator_can_create_user_reactively_with_membership(): void
    {
        $actor = User::factory()->create(['role' => 'superadmin', 'is_active' => true]);
        $organization = Organization::query()->create(['name' => 'Empresa Uno', 'slug' => 'empresa-uno']);

        Livewire::actingAs($actor, 'identity')->test(Index::class)
            ->call('openCreate')
            ->set('given_name', 'Ana')->set('family_name', 'Pérez')
            ->set('email', 'ana.perez@example.test')
            ->set('password', 'Fuerte!Clave123')->set('password_confirmation', 'Fuerte!Clave123')
            ->set('organization_ids', [$organization->id])
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('user-saved');

        $created = User::query()->where('email', 'ana.perez@example.test')->firstOrFail();
        $this->assertDatabaseHas('organization_user', ['user_id' => $created->id, 'organization_id' => $organization->id]);
        $this->assertNull($created->email_verified_at);
    }

    public function test_component_rejects_non_superadministrator_and_identifier_tampering(): void
    {
        $organizationAdmin = User::factory()->create(['role' => 'member', 'is_active' => true]);
        $target = User::factory()->create();

        Livewire::actingAs($organizationAdmin, 'identity')->test(Index::class)->assertForbidden();

        $superadmin = User::factory()->create(['role' => 'superadmin', 'is_active' => true]);
        Livewire::actingAs($superadmin, 'identity')->test(Index::class)
            ->call('openEdit', '00000000-0000-4000-8000-000000000001')
            ->assertNotFound();
        $this->assertDatabaseHas('users', ['id' => $target->id]);
    }

    public function test_user_form_validates_password_and_duplicate_email_inline(): void
    {
        $actor = User::factory()->create(['role' => 'superadmin', 'is_active' => true]);
        User::factory()->create(['email' => 'taken@example.test']);

        Livewire::actingAs($actor, 'identity')->test(Index::class)
            ->set('given_name', 'Test')->set('family_name', 'User')
            ->set('email', 'taken@example.test')
            ->set('password', 'weak')->set('password_confirmation', 'weak')
            ->call('save')
            ->assertHasErrors(['email', 'password']);
    }

    public function test_last_active_superadministrator_cannot_be_deactivated(): void
    {
        $actor = User::factory()->create(['role' => 'superadmin', 'is_active' => true]);

        Livewire::actingAs($actor, 'identity')->test(Index::class)
            ->call('openEdit', $actor->id)
            ->set('is_active', false)
            ->call('save')
            ->assertHasErrors('form');

        $this->assertDatabaseHas('users', ['id' => $actor->id, 'is_active' => true]);
    }

    public function test_search_and_pagination_are_applied_in_database(): void
    {
        $actor = User::factory()->create(['role' => 'superadmin', 'is_active' => true]);
        User::factory()->create(['given_name' => 'Zoe', 'family_name' => 'Uno']);
        User::factory()->create(['given_name' => 'Zoe', 'family_name' => 'Dos']);
        User::factory()->create(['given_name' => 'Otro', 'family_name' => 'Nombre']);

        Livewire::actingAs($actor, 'identity')->test(Index::class)
            ->set('search', 'Zoe')
            ->assertSee('Zoe Uno')->assertSee('Zoe Dos')->assertDontSee('Otro Nombre');
    }

    public function test_organizational_component_only_lists_and_modifies_its_own_organization(): void
    {
        $admin = User::factory()->create(['role' => 'member', 'is_active' => true]);
        $ownOrganization = Organization::query()->create(['name' => 'Propia', 'slug' => 'propia']);
        $otherOrganization = Organization::query()->create(['name' => 'Ajena', 'slug' => 'ajena']);
        $ownOrganization->users()->attach($admin->id, ['role' => 'admin']);
        $ownMember = User::factory()->create(['given_name' => 'Miembro', 'family_name' => 'Propio']);
        $foreignMember = User::factory()->create(['given_name' => 'Miembro', 'family_name' => 'Ajeno']);
        $ownOrganization->users()->attach($ownMember->id, ['role' => 'member']);
        $otherOrganization->users()->attach($foreignMember->id, ['role' => 'member']);

        $this->actingAs($admin, 'identity');
        Livewire::test(OrganizationIndex::class, ['organization' => $ownOrganization])
            ->assertSee('Miembro Propio')->assertDontSee('Miembro Ajeno')
            ->call('removeMember', $foreignMember->id)
            ->assertNotFound();

        $this->assertDatabaseHas('organization_user', ['organization_id' => $otherOrganization->id, 'user_id' => $foreignMember->id]);
    }

    public function test_organizational_assignment_search_is_scoped_even_when_application_matches_elsewhere(): void
    {
        $admin = User::factory()->create(['role' => 'member', 'is_active' => true]);
        $ownOrganization = Organization::query()->create(['name' => 'Propia', 'slug' => 'propia']);
        $otherOrganization = Organization::query()->create(['name' => 'Ajena', 'slug' => 'ajena']);
        $ownOrganization->users()->attach($admin->id, ['role' => 'admin']);
        $member = User::factory()->create(['email' => 'persona@example.test']);
        $ownOrganization->users()->attach($member->id, ['role' => 'member']);
        $app = Application::query()->create(['name' => 'Aplicación secreta', 'slug' => 'secreta', 'url' => 'https://secret.example.test']);
        ApplicationAssignment::query()->create(['application_id' => $app->id, 'user_id' => $member->id, 'organization_id' => $otherOrganization->id]);

        $this->actingAs($admin, 'identity');
        Livewire::test(OrganizationIndex::class, ['organization' => $ownOrganization])
            ->set('assignmentSearch', 'secreta')
            ->assertDontSee('Aplicación secreta');
    }

    public function test_organization_and_application_crud_uses_reactive_catalog_components(): void
    {
        $admin = User::factory()->create(['role' => 'superadmin', 'is_active' => true]);
        $this->actingAs($admin, 'identity');

        Livewire::test(OrganizationsIndex::class)
            ->set('name', 'Concesionaria Uno')->set('slug', 'concesionaria-uno')
            ->call('save')->assertHasNoErrors()->assertDispatched('organization-saved');
        $organization = Organization::query()->where('slug', 'concesionaria-uno')->firstOrFail();

        Livewire::test(ApplicationsIndex::class)
            ->set('name', 'Portal de concesionarios')->set('slug', 'portal-concesionarios')
            ->set('url', 'https://portal.example.test')->set('description', 'Portal organizacional')
            ->call('save')->assertHasNoErrors()->assertDispatched('application-saved');
        $application = Application::query()->where('slug', 'portal-concesionarios')->firstOrFail();

        Livewire::test(ApplicationsIndex::class)
            ->call('openEdit', $application->id)
            ->set('name', 'Portal actualizado')->call('save')->assertHasNoErrors();
        $this->assertDatabaseHas('applications', ['id' => $application->id, 'name' => 'Portal actualizado']);

        Livewire::test(OrganizationsIndex::class)
            ->call('openEdit', $organization->id)
            ->set('application_ids', [$application->id])
            ->call('save')->assertHasNoErrors();

        $this->assertDatabaseHas('organization_application', [
            'organization_id' => $organization->id, 'application_id' => $application->id, 'is_active' => true,
        ]);
    }

    public function test_global_assignment_component_enforces_superadministrator_permissions_and_scope_rules(): void
    {
        $member = User::factory()->create(['role' => 'member', 'is_active' => true]);
        $organization = Organization::query()->create(['name' => 'Org', 'slug' => 'org']);
        $application = Application::query()->create(['name' => 'App', 'slug' => 'app', 'url' => 'https://app.example.test']);
        $admin = User::factory()->create(['role' => 'superadmin', 'is_active' => true]);

        Livewire::actingAs($member, 'identity')->test(AssignmentsIndex::class)->assertForbidden();

        Livewire::actingAs($admin, 'identity')->test(AssignmentsIndex::class)
            ->set('userId', $member->id)->set('applicationId', $application->id)->set('organizationId', $organization->id)
            ->call('assign')->assertHasErrors();
        $this->assertDatabaseMissing('application_assignments', ['user_id' => $member->id, 'application_id' => $application->id]);

        Livewire::actingAs($admin, 'identity')->test(AssignmentsIndex::class)
            ->set('userId', $member->id)->set('applicationId', $application->id)->set('organizationId', '')
            ->call('assign')->assertHasNoErrors();
        $assignment = ApplicationAssignment::query()->where('user_id', $member->id)->where('application_id', $application->id)->whereNull('organization_id')->firstOrFail();
        Livewire::actingAs($admin, 'identity')->test(AssignmentsIndex::class)->call('revoke', $assignment->id)->assertHasNoErrors();
        $this->assertDatabaseMissing('application_assignments', ['id' => $assignment->id]);
    }

    public function test_assignment_selectors_search_active_records_on_the_server(): void
    {
        $admin = User::factory()->create(['role' => 'superadmin', 'is_active' => true]);
        $user = User::factory()->create(['given_name' => 'Alicia', 'family_name' => 'Ejemplo', 'is_active' => true]);
        User::factory()->create(['given_name' => 'Alicia', 'family_name' => 'Inactiva', 'is_active' => false]);
        $application = Application::query()->create(['name' => 'Portal buscado', 'slug' => 'portal-buscado', 'url' => 'https://portal.example.test']);
        Application::query()->create(['name' => 'Portal inactivo', 'slug' => 'portal-inactivo', 'url' => 'https://inactive.example.test', 'is_active' => false]);
        $organization = Organization::query()->create(['name' => 'Empresa buscada', 'slug' => 'empresa-buscada']);
        Organization::query()->create(['name' => 'Empresa inactiva', 'slug' => 'empresa-inactiva', 'is_active' => false]);

        Livewire::actingAs($admin, 'identity')->test(AssignmentsIndex::class)
            ->set('userSearch', 'Alicia Ejemplo')
            ->set('applicationSearch', 'Portal')
            ->set('organizationSearch', 'Empresa')
            ->assertViewHas('users', fn ($users) => $users->pluck('id')->all() === [$user->id])
            ->assertViewHas('applications', fn ($applications) => $applications->pluck('id')->all() === [$application->id])
            ->assertViewHas('organizations', fn ($organizations) => $organizations->pluck('id')->all() === [$organization->id]);
    }

    public function test_assignment_rejects_an_unselected_organization_search(): void
    {
        $admin = User::factory()->create(['role' => 'superadmin', 'is_active' => true]);
        $user = User::factory()->create(['is_active' => true]);
        $application = Application::query()->create(['name' => 'Portal', 'slug' => 'portal', 'url' => 'https://portal.example.test']);

        Livewire::actingAs($admin, 'identity')->test(AssignmentsIndex::class)
            ->set('userId', $user->id)
            ->set('applicationId', $application->id)
            ->set('organizationId', 'unselected')
            ->call('assign')
            ->assertHasErrors(['organizationId' => 'uuid']);

        $this->assertDatabaseMissing('application_assignments', ['user_id' => $user->id, 'application_id' => $application->id]);
    }

    public function test_administrative_pages_render_their_livewire_modules(): void
    {
        $this->withoutVite();
        $superadmin = User::factory()->create(['role' => 'superadmin', 'is_active' => true]);
        $this->actingAs($superadmin, 'identity')
            ->get(route('admin.index'))
            ->assertOk()
            ->assertSee('Asignaciones de aplicaciones')
            ->assertSee('Organizaciones')
            ->assertSee('Usuarios');

        $organization = Organization::query()->create(['name' => 'Organización Admin', 'slug' => 'organizacion-admin']);
        $organization->users()->attach($superadmin->id, ['role' => 'admin']);
        $this->get(route('organization-admin.index', $organization))
            ->assertOk()
            ->assertSee('Usuarios de la organización')
            ->assertSee('Accesos a aplicaciones');
    }

    public function test_organizational_component_adds_members_and_scoped_assignments(): void
    {
        $admin = User::factory()->create(['role' => 'member', 'is_active' => true]);
        $newMember = User::factory()->create(['role' => 'member', 'is_active' => true]);
        $organization = Organization::query()->create(['name' => 'Organización Reactiva', 'slug' => 'organizacion-reactiva']);
        $organization->users()->attach($admin->id, ['role' => 'admin']);
        $application = Application::query()->create(['name' => 'Dealer Portal', 'slug' => 'dealer-portal', 'url' => 'https://dealer.example.test']);
        $organization->applications()->attach($application->id, ['is_active' => true]);

        Livewire::actingAs($admin, 'identity')->test(OrganizationIndex::class, ['organization' => $organization])
            ->set('newUserId', $newMember->id)->set('newRole', 'member')->call('addMember')->assertHasNoErrors()
            ->set('grantUserId', $newMember->id)->set('grantApplicationId', $application->id)->call('assignApplication')->assertHasNoErrors()
            ->assertSee('Dealer Portal');

        $assignment = ApplicationAssignment::query()->where('organization_id', $organization->id)->firstOrFail();
        $this->assertSame($newMember->id, $assignment->user_id);
        Livewire::actingAs($admin, 'identity')->test(OrganizationIndex::class, ['organization' => $organization])
            ->call('revokeApplication', $assignment->id)->assertHasNoErrors();
        $this->assertDatabaseMissing('application_assignments', ['id' => $assignment->id]);
    }

    public function test_reactive_organization_controls_protect_the_last_active_administrator(): void
    {
        $admin = User::factory()->create(['role' => 'member', 'is_active' => true]);
        $organization = Organization::query()->create(['name' => 'Organización Segura', 'slug' => 'organizacion-segura']);
        $organization->users()->attach($admin->id, ['role' => 'admin']);

        Livewire::actingAs($admin, 'identity')->test(OrganizationIndex::class, ['organization' => $organization])
            ->call('openRoleEdit', $admin->id, 'admin')->set('memberRole', 'member')->call('saveMemberRole')->assertHasErrors('memberRole');
        Livewire::actingAs($admin, 'identity')->test(OrganizationIndex::class, ['organization' => $organization])
            ->call('removeMember', $admin->id)->assertHasErrors('memberRole');

        $this->assertDatabaseHas('organization_user', ['organization_id' => $organization->id, 'user_id' => $admin->id, 'role' => 'admin']);
    }
}
