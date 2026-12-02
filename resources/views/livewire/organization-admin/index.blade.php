<div class="space-y-6">
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <div class="flex flex-col justify-between gap-4 border-b border-slate-100 p-5 sm:flex-row sm:items-center dark:border-slate-800">
            <div><h2 class="font-semibold">Usuarios de la organización</h2><p class="mt-1 text-xs text-slate-500">{{ $members->total() }} cuentas · datos limitados a {{ $organization->name }}</p></div>
            <div class="flex flex-wrap items-center gap-3">
                <select wire:model.live="memberRoleFilter" aria-label="Filtrar rol organizacional" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950"><option value="all">Todos los roles</option><option value="member">Usuario</option><option value="admin">Administrador</option></select>
                <select wire:model.live="perPage" aria-label="Registros por página" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950"><option value="10">10 por página</option><option value="25">25 por página</option><option value="50">50 por página</option></select>
                <input wire:model.live.debounce.300ms="memberSearch" type="search" placeholder="Buscar miembro" aria-label="Buscar miembros" class="w-44 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950">
                <flux:modal.trigger name="organization-add-member"><flux:button variant="primary">Agregar miembro</flux:button></flux:modal.trigger>
            </div>
        </div>
        @error('memberRole')<p class="mx-5 mt-4 rounded-lg bg-rose-50 p-3 text-sm text-rose-700 dark:bg-rose-950/40 dark:text-rose-300">{{ $message }}</p>@enderror
        <div class="overflow-x-auto" wire:loading.class="opacity-50" wire:target="memberSearch,memberRoleFilter,perPage,sortBy,gotoPage,nextPage,previousPage">
            <table class="w-full text-left text-sm"><thead class="bg-slate-50 text-xs uppercase text-slate-500 dark:bg-slate-950"><tr>
                <th class="px-5 py-3"><button wire:click="sortBy('family_name')">Usuario</button></th><th class="px-5 py-3"><button wire:click="sortBy('email')">Correo</button></th><th class="px-5 py-3"><button wire:click="sortBy('role')">Rol organizacional</button></th><th class="px-5 py-3">Estado</th><th class="px-5 py-3">Acciones</th>
            </tr></thead><tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @forelse($members as $member)
                    <tr wire:key="org-member-{{ $member->id }}"><td class="px-5 py-3.5 font-medium">{{ $member->name }}</td><td class="px-5 py-3.5">{{ $member->email }}</td><td class="px-5 py-3.5">{{ $member->membership_role === 'admin' ? 'Administrador' : 'Usuario' }}</td><td class="px-5 py-3.5">{{ $member->is_active ? 'Activa' : 'Suspendida' }}</td>
                        <td class="whitespace-nowrap px-5 py-3.5"><flux:button size="sm" variant="ghost" wire:click="openRoleEdit('{{ $member->id }}','{{ $member->membership_role }}')">Cambiar rol</flux:button><flux:button size="sm" variant="ghost" wire:click="removeMember('{{ $member->id }}')" wire:confirm="¿Quitar esta persona y revocar sus accesos de esta organización?" wire:loading.attr="disabled" wire:target="removeMember">Quitar</flux:button></td></tr>
                @empty<tr><td colspan="5" class="px-5 py-8 text-center text-slate-500">No hay miembros que coincidan.</td></tr>@endforelse
            </tbody></table>
        </div><div class="border-t border-slate-100 px-5 py-3 dark:border-slate-800">{{ $members->links() }}</div>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <div class="flex flex-col justify-between gap-4 border-b border-slate-100 p-5 sm:flex-row sm:items-center dark:border-slate-800"><div><h2 class="font-semibold">Accesos a aplicaciones</h2><p class="mt-1 text-xs text-slate-500">{{ $assignments->total() }} accesos en esta organización</p></div><div class="flex gap-3"><input wire:model.live.debounce.300ms="assignmentSearch" type="search" placeholder="Buscar acceso" aria-label="Buscar accesos" class="w-44 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950"><flux:modal.trigger name="organization-grant-application"><flux:button variant="primary">Asignar aplicación</flux:button></flux:modal.trigger></div></div>
        <div class="overflow-x-auto" wire:loading.class="opacity-50" wire:target="assignmentSearch,gotoPage,nextPage,previousPage">
            <table class="w-full text-left text-sm"><thead class="bg-slate-50 text-xs uppercase text-slate-500 dark:bg-slate-950"><tr><th class="px-5 py-3">Usuario</th><th class="px-5 py-3">Aplicación</th><th class="px-5 py-3">Acción</th></tr></thead><tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @forelse($assignments as $assignment)<tr wire:key="org-assignment-{{ $assignment->id }}"><td class="px-5 py-3.5">{{ $assignment->user?->name }} · {{ $assignment->user?->email }}</td><td class="px-5 py-3.5 font-medium">{{ $assignment->application?->name }}</td><td class="px-5 py-3.5"><flux:button size="sm" variant="ghost" wire:click="revokeApplication('{{ $assignment->id }}')" wire:confirm="¿Revocar este acceso de la organización?" wire:loading.attr="disabled" wire:target="revokeApplication">Revocar</flux:button></td></tr>
                @empty<tr><td colspan="3" class="px-5 py-8 text-center text-slate-500">No hay accesos organizacionales asignados.</td></tr>@endforelse
            </tbody></table>
        </div><div class="border-t border-slate-100 px-5 py-3 dark:border-slate-800">{{ $assignments->links() }}</div>
    </section>

    <flux:modal name="organization-add-member" class="md:w-[32rem]"><form wire:submit="addMember" class="space-y-4">
        <div><flux:heading size="lg">Agregar usuario existente</flux:heading><flux:subheading>La cuenta quedará vinculada únicamente a {{ $organization->name }}.</flux:subheading></div>
        <flux:field><flux:label>Buscar cuenta</flux:label><flux:input wire:model.live.debounce.300ms="availableUserSearch" placeholder="Nombre o correo"/></flux:field>
        <flux:field><flux:label>Cuenta</flux:label><flux:select wire:model="newUserId"><option value="">Selecciona una cuenta</option>@foreach($availableUsers as $user)<option value="{{ $user->id }}">{{ $user->name }} · {{ $user->email }}</option>@endforeach</flux:select><flux:error name="newUserId"/></flux:field>
        <flux:field><flux:label>Rol organizacional</flux:label><flux:select wire:model="newRole"><option value="member">Usuario</option><option value="admin">Administrador de organización</option></flux:select><flux:error name="newRole"/></flux:field>
        <div class="flex justify-end gap-2"><flux:modal.close><flux:button type="button" variant="ghost">Cancelar</flux:button></flux:modal.close><flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="addMember">Agregar</flux:button></div>
    </form></flux:modal>

    <flux:modal name="organization-grant-application" class="md:w-[32rem]"><form wire:submit="assignApplication" class="space-y-4">
        <div><flux:heading size="lg">Asignar aplicación</flux:heading><flux:subheading>Elige miembros y aplicaciones habilitadas para esta organización.</flux:subheading></div>
        <flux:field><flux:label>Buscar miembro</flux:label><flux:input wire:model.live.debounce.300ms="grantUserSearch" placeholder="Nombre o correo"/></flux:field>
        <flux:field><flux:label>Miembro</flux:label><flux:select wire:model="grantUserId"><option value="">Selecciona un miembro</option>@foreach($grantMembers as $member)<option value="{{ $member->id }}">{{ $member->name }} · {{ $member->email }}</option>@endforeach</flux:select><flux:error name="grantUserId"/></flux:field>
        <flux:field><flux:label>Aplicación habilitada</flux:label><flux:select wire:model="grantApplicationId"><option value="">Selecciona una aplicación</option>@foreach($applications as $application)<option value="{{ $application->id }}">{{ $application->name }}</option>@endforeach</flux:select><flux:error name="grantApplicationId"/></flux:field>
        <div class="flex justify-end gap-2"><flux:modal.close><flux:button type="button" variant="ghost">Cancelar</flux:button></flux:modal.close><flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="assignApplication">Asignar acceso</flux:button></div>
    </form></flux:modal>

    <flux:modal name="organization-member-role" class="md:w-[28rem]"><form wire:submit="saveMemberRole" class="space-y-4">
        <div><flux:heading size="lg">Cambiar rol organizacional</flux:heading><flux:subheading>Debe permanecer al menos un administrador activo.</flux:subheading></div>
        <flux:field><flux:label>Rol</flux:label><flux:select wire:model="memberRole"><option value="member">Usuario</option><option value="admin">Administrador</option></flux:select><flux:error name="memberRole"/></flux:field>
        <div class="flex justify-end gap-2"><flux:modal.close><flux:button type="button" variant="ghost">Cancelar</flux:button></flux:modal.close><flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="saveMemberRole">Guardar cambios</flux:button></div>
    </form></flux:modal>
</div>
