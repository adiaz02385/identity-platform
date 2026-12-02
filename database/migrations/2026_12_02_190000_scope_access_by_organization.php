<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::connection()->getDriverName();
        if (! in_array($driver, ['pgsql', 'sqlite'], true)) {
            throw new RuntimeException('La migración de permisos organizacionales requiere PostgreSQL o SQLite.');
        }

        Schema::table('organization_user', function (Blueprint $table): void {
            $table->string('role', 32)->default('member');
        });

        Schema::create('organization_application', function (Blueprint $table): void {
            $table->foreignUuid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('application_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->primary(['organization_id', 'application_id']);
        });

        Schema::table('security_events', function (Blueprint $table): void {
            $table->foreignUuid('organization_id')->nullable()->after('user_id')->constrained()->nullOnDelete();
            $table->index(['organization_id', 'created_at']);
        });

        Schema::create('application_assignments_scoped', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('application_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            // NULL is the explicit platform-wide grant; a UUID limits the grant to that organization.
            $table->foreignUuid('organization_id')->nullable()->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->index(['user_id', 'organization_id']);
        });

        DB::table('application_assignments')->orderBy('application_id')->orderBy('user_id')->chunk(500, function ($assignments): void {
            foreach ($assignments as $assignment) {
                DB::table('application_assignments_scoped')->insert([
                    'id' => (string) Str::uuid(),
                    'application_id' => $assignment->application_id,
                    'user_id' => $assignment->user_id,
                    'organization_id' => $assignment->organization_id,
                    'created_at' => $assignment->created_at,
                    'updated_at' => $assignment->updated_at,
                ]);

                if ($assignment->organization_id !== null) {
                    DB::table('organization_application')->insertOrIgnore([
                        'organization_id' => $assignment->organization_id,
                        'application_id' => $assignment->application_id,
                        'is_active' => true,
                        'created_at' => $assignment->created_at,
                        'updated_at' => $assignment->updated_at,
                    ]);
                }
            }
        });

        Schema::drop('application_assignments');
        Schema::rename('application_assignments_scoped', 'application_assignments');

        DB::statement('CREATE UNIQUE INDEX application_assignments_global_unique ON application_assignments (application_id, user_id) WHERE organization_id IS NULL');
        DB::statement('CREATE UNIQUE INDEX application_assignments_organization_unique ON application_assignments (application_id, user_id, organization_id) WHERE organization_id IS NOT NULL');

        DB::table('users')->where('role', 'admin')->update(['role' => 'superadmin']);
    }

    public function down(): void
    {
        $duplicates = DB::table('application_assignments')
            ->select('application_id', 'user_id')
            ->groupBy('application_id', 'user_id')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($duplicates) {
            throw new RuntimeException('No se puede revertir: hay accesos a una misma aplicación en varias organizaciones. Consolídalos antes de revertir.');
        }

        Schema::create('application_assignments_legacy', function (Blueprint $table): void {
            $table->foreignUuid('application_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('organization_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->primary(['application_id', 'user_id']);
        });

        DB::table('application_assignments')->orderBy('application_id')->orderBy('user_id')->chunk(500, function ($assignments): void {
            foreach ($assignments as $assignment) {
                DB::table('application_assignments_legacy')->insert([
                    'application_id' => $assignment->application_id,
                    'user_id' => $assignment->user_id,
                    'organization_id' => $assignment->organization_id,
                    'created_at' => $assignment->created_at,
                    'updated_at' => $assignment->updated_at,
                ]);
            }
        });

        Schema::drop('application_assignments');
        Schema::rename('application_assignments_legacy', 'application_assignments');
        Schema::dropIfExists('organization_application');
        Schema::table('organization_user', fn (Blueprint $table) => $table->dropColumn('role'));
        Schema::table('security_events', fn (Blueprint $table) => $table->dropConstrainedForeignId('organization_id'));
        DB::table('users')->where('role', 'superadmin')->update(['role' => 'admin']);
    }
};
