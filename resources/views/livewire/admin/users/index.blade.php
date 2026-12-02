<section id="users" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
    <div class="flex flex-col justify-between gap-4 border-b border-slate-100 p-5 sm:flex-row sm:items-center dark:border-slate-800">
        <div><h2 class="font-semibold">Usuarios</h2><p class="mt-1 text-xs text-slate-500">{{ $users->total() }} cuentas registradas</p></div>
        <div class="flex flex-wrap items-center gap-3">
            <select wire:model.live="status" aria-label="Filtrar por estado" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950"><option value="all">Todos los estados</option><option value="active">Activos</option><option value="inactive">Suspendidos</option></select>
            <select wire:model.live="role" aria-label="Filtrar por rol" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950"><option value="all">Todos los roles</option><option value="member">Usuario</option><option value="superadmin">Superadministrador</option></select>
            <select wire:model.live="perPage" aria-label="Registros por página" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950"><option value="10">10 por página</option><option value="25">25 por página</option><option value="50">50 por página</option></select>
            <input wire:model.live.debounce.300ms="search" type="search" placeholder="Buscar usuario" aria-label="Buscar usuarios" class="w-48 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950">
            <flux:button variant="primary" wire:click="openCreate">Crear usuario</flux:button>
        </div>
    </div>
    <div class="relative overflow-x-auto" wire:loading.class="opacity-50" wire:target="search,status,role,perPage,sortBy,gotoPage,nextPage,previousPage">
        <table class="w-full text-left text-sm"><thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:bg-slate-950/70"><tr>
            <th class="px-5 py-3"><button wire:click="sortBy('family_name')" class="font-semibold">Usuario @if($sort === 'family_name'){{ $direction === 'asc' ? '↑' : '↓' }}@endif</button></th>
            <th class="px-5 py-3"><button wire:click="sortBy('email')" class="font-semibold">Correo @if($sort === 'email'){{ $direction === 'asc' ? '↑' : '↓' }}@endif</button></th>
            <th class="px-5 py-3">Rol</th><th class="px-5 py-3">Organizaciones</th><th class="px-5 py-3">Aplicaciones</th><th class="px-5 py-3">Estado</th><th class="px-5 py-3">Acciones</th>
        </tr></thead><tbody class="divide-y divide-slate-100 dark:divide-slate-800">
            @forelse($users as $user)
                <tr wire:key="user-{{ $user->id }}" class="text-slate-700 dark:text-slate-300">
                    <td class="whitespace-nowrap px-5 py-3.5 font-medium text-slate-900 dark:text-slate-100">{{ $user->name }}</td><td class="px-5 py-3.5">{{ $user->email }}</td>
                    <td class="px-5 py-3.5"><span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs dark:bg-slate-800">{{ $user->isSuperAdministrator() ? 'Superadministrador' : 'Usuario' }}</span></td>
                    <td class="px-5 py-3.5">{{ $user->organizations->pluck('name')->join(', ') ?: '—' }}</td>
                    <td class="px-5 py-3.5">{{ $user->applications->pluck('name')->join(', ') ?: '—' }}</td>
                    <td class="px-5 py-3.5"><span class="inline-flex items-center gap-2"><span class="size-1.5 rounded-full {{ $user->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>{{ $user->is_active ? 'Activo' : 'Suspendido' }}</span></td>
                    <td class="whitespace-nowrap px-5 py-3.5"><flux:button size="sm" variant="ghost" wire:click="openEdit('{{ $user->id }}')">Editar</flux:button><flux:button size="sm" variant="ghost" wire:click="confirmToggle('{{ $user->id }}')">{{ $user->is_active ? 'Suspender' : 'Reactivar' }}</flux:button></td>
                </tr>
            @empty<tr><td colspan="7" class="px-5 py-8 text-center text-sm text-slate-500">No hay usuarios para mostrar.</td></tr>@endforelse
        </tbody></table>
    </div>
    <div class="border-t border-slate-100 px-5 py-3 dark:border-slate-800">{{ $users->links() }}</div>

    <flux:modal name="admin-user-form" class="md:w-[34rem]">
        <form wire:submit="save" class="space-y-4" @if($editing && ! $is_active) wire:confirm="¿Suspender esta cuenta y revocar su acceso?" @endif>
            <div><flux:heading size="lg">{{ $editing ? 'Editar usuario' : 'Crear usuario' }}</flux:heading><flux:subheading>Administra la cuenta, su rol y las organizaciones asociadas.</flux:subheading></div>
            <div class="grid gap-4 sm:grid-cols-2">
                <flux:field><flux:label>Nombre</flux:label><flux:input wire:model="given_name" autocomplete="given-name"/><flux:error name="given_name"/></flux:field>
                <flux:field><flux:label>Apellido</flux:label><flux:input wire:model="family_name" autocomplete="family-name"/><flux:error name="family_name"/></flux:field>
            </div>
            <flux:field><flux:label>Correo</flux:label><flux:input type="email" wire:model="email" autocomplete="email"/><flux:error name="email"/></flux:field>
            <div class="grid gap-4 sm:grid-cols-2">
                <flux:field><flux:label>Rol global</flux:label><flux:select wire:model="userRole"><option value="member">Usuario</option><option value="superadmin">Superadministrador</option></flux:select><flux:error name="userRole"/></flux:field>
                @if($editing)<flux:field><flux:label>Estado</flux:label><flux:select wire:model="is_active"><option value="1">Activo</option><option value="0">Suspendido</option></flux:select><flux:error name="is_active"/></flux:field>@endif
            </div>
            <flux:field><flux:label>Organizaciones</flux:label><flux:input wire:model.live.debounce.300ms="organizationSearch" placeholder="Filtrar organizaciones"/><div class="mt-2 max-h-36 space-y-1 overflow-auto rounded-lg border border-slate-200 p-2 dark:border-slate-700">@forelse($organizations as $organization)<label class="flex cursor-pointer select-none items-center gap-3 rounded-md px-2 py-2 text-sm text-slate-700 hover:bg-slate-50 dark:text-slate-200 dark:hover:bg-slate-800"><input type="checkbox" wire:model="organization_ids" value="{{ $organization->id }}" class="size-4 shrink-0 rounded border-slate-300 accent-blue-600 focus:ring-2 focus:ring-blue-500 dark:border-slate-600 dark:bg-slate-900">{{ $organization->name }}</label>@empty<p class="text-sm text-slate-500">Sin organizaciones coincidentes.</p>@endforelse</div><flux:error name="organization_ids"/><flux:error name="organization_ids.*"/></flux:field>
            <flux:field><div class="flex items-center justify-between gap-3"><flux:label>{{ $editing ? 'Nueva contraseña (opcional)' : 'Contraseña inicial' }}</flux:label><button type="button" onclick="generateSecurePassword('livewire-user-password','livewire-user-password-confirmation','livewire-user-password-status')" class="text-xs font-semibold text-blue-700 dark:text-blue-300">Generar segura</button></div><flux:input id="livewire-user-password" type="password" wire:model="password" autocomplete="new-password"/><flux:error name="password"/><p class="text-xs text-slate-500">Debe cumplir la política vigente; el usuario tendrá que verificar su correo.</p><span id="livewire-user-password-status" class="sr-only" aria-live="polite"></span></flux:field>
            <flux:field><flux:label>Confirmar contraseña</flux:label><flux:input id="livewire-user-password-confirmation" type="password" wire:model="password_confirmation" autocomplete="new-password"/></flux:field>
            @error('form')<p class="text-sm text-rose-600">{{ $message }}</p>@enderror
            <div class="flex justify-end gap-2"><flux:modal.close><flux:button type="button" variant="ghost">Cancelar</flux:button></flux:modal.close><flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="save"><span wire:loading.remove wire:target="save">{{ $editing ? 'Guardar cambios' : 'Crear usuario' }}</span><span wire:loading wire:target="save">Guardando…</span></flux:button></div>
        </form>
    </flux:modal>

    <div x-data="{ id: null, active: false, name: '', processing: false }" x-on:user-toggle-confirm.window="id = $event.detail.userId; active = $event.detail.active; name = $event.detail.name; $refs.confirm.showModal()">
        <dialog x-ref="confirm" class="w-[min(92vw,28rem)] rounded-2xl border border-slate-200 bg-white p-6 text-slate-900 shadow-2xl backdrop:bg-slate-950/50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
            <h3 class="font-semibold" x-text="active ? '¿Suspender usuario?' : '¿Reactivar usuario?'"></h3><p class="mt-2 text-sm text-slate-500" x-text="name"></p>
            <div class="mt-5 flex justify-end gap-2"><button type="button" @click="$refs.confirm.close()" class="rounded-lg border px-4 py-2 text-sm">Cancelar</button><button type="button" @click="if (!processing) { processing = true; $wire.toggleActive(id).then(ok => { if (ok) $refs.confirm.close(); }).finally(() => processing = false) }" :disabled="processing" class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white disabled:opacity-50">Confirmar</button></div>
        </dialog>
    </div>
</section>
