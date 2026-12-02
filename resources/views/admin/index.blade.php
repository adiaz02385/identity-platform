@extends('layouts.admin')

@section('title', 'Resumen')
@section('content')
<div class="mb-8 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
    <div><p class="mb-2 text-sm font-semibold text-blue-700 dark:text-blue-300">CENTRO DE IDENTIDAD</p><h1 class="text-3xl font-semibold tracking-tight text-slate-950 dark:text-white">Resumen general</h1><p class="mt-2 max-w-2xl text-sm text-slate-500 dark:text-slate-400">Administra de forma segura las organizaciones, los usuarios y las aplicaciones conectadas.</p></div>
    <a href="#organizations" class="inline-flex items-center justify-center gap-2 rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-blue-800"><flux:icon name="plus" class="size-4" /> Ver organizaciones</a>
</div>

@if (session('status')) <div role="status" class="mb-6 flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900 dark:border-emerald-900 dark:bg-emerald-950/50 dark:text-emerald-200"><flux:icon name="check-circle" class="mt-0.5 size-5 shrink-0" />{{ session('status') }}</div> @endif
@if ($errors->any()) <div role="alert" class="mb-6 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800 dark:border-rose-900 dark:bg-rose-950/50 dark:text-rose-200"><p class="font-semibold">Revisa los datos ingresados</p><ul class="mt-2 list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div> @endif

<section id="branding" class="mb-8 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
    <div class="mb-5 flex items-start gap-3"><span class="grid size-10 place-items-center rounded-xl bg-blue-50 text-blue-700 dark:bg-blue-950 dark:text-blue-300"><flux:icon name="paint-brush" class="size-5" /></span><div><h2 class="font-semibold">Identidad visual de la plataforma</h2><p class="mt-1 text-sm text-slate-500">Configura el nombre y el logo que verán las personas al iniciar sesión.</p></div></div>
    <form method="post" action="{{ route('admin.platform-settings.update') }}" enctype="multipart/form-data" class="grid gap-5 md:grid-cols-[minmax(0,1fr)_auto] md:items-end">@csrf
        <div class="grid gap-4 sm:grid-cols-2">
            <label class="text-sm font-medium">Nombre de la plataforma <input name="name" value="{{ old('name', $platformSetting->name) }}" required maxlength="100" class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-600/15 dark:border-slate-700 dark:bg-slate-950"></label>
            <label class="text-sm font-medium">Logo <input name="logo" type="file" accept="image/png,image/jpeg,image/webp" class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm file:mr-3 file:rounded-md file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-sm file:font-medium dark:border-slate-700 dark:bg-slate-950 dark:file:bg-slate-800"><span class="mt-1 block text-xs font-normal text-slate-500">PNG, JPG o WebP; máximo 2 MB.</span></label>
        </div>
        <div class="flex items-center gap-4">
            <div class="grid size-14 shrink-0 place-items-center overflow-hidden rounded-xl border border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-950">@if ($platformSetting->logoUrl())<img src="{{ $platformSetting->logoUrl() }}" alt="Logo actual" width="56" height="56" style="width: 56px; height: 56px; max-width: 56px; max-height: 56px; object-fit: contain; padding: 4px;" class="size-full object-contain p-1">@else<flux:icon name="shield-check" class="size-7 text-blue-700" />@endif</div>
            <flux:button type="submit" variant="primary">Guardar identidad</flux:button>
        </div>
    </form>
</section>

<section class="mb-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Indicadores">
    @foreach ([['Organizaciones', $organizationCount, 'building-office-2', 'Espacios de trabajo'], ['Usuarios', $userCount, 'users', 'Cuentas registradas'], ['Aplicaciones', $applicationCount, 'squares-plus', 'Integraciones activas'], ['Eventos recientes', $securityEvents->count(), 'bolt', 'Registros de auditoría']] as [$label, $value, $icon, $detail])
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900"><div class="flex items-start justify-between"><span class="text-sm font-medium text-slate-500 dark:text-slate-400">{{ $label }}</span><span class="grid size-10 place-items-center rounded-xl bg-blue-50 text-blue-700 dark:bg-blue-950 dark:text-blue-300"><flux:icon :name="$icon" class="size-5" /></span></div><p class="mt-4 text-3xl font-semibold tracking-tight">{{ number_format($value) }}</p><p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ $detail }}</p></article>
    @endforeach
</section>

<div class="mb-8"><livewire:admin.users.index /></div>

<div class="mb-8 space-y-6" id="organizations">
    <livewire:admin.organizations.index />
    <livewire:admin.applications.index />
    <livewire:admin.assignments.index />
</div>

<div class="space-y-6">
    <section id="audit" x-data="dataTable()" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900"><div class="flex flex-col justify-between gap-4 border-b border-slate-100 p-5 sm:flex-row sm:items-center dark:border-slate-800"><div><h2 class="font-semibold">Actividad de autenticación</h2><p class="mt-1 text-xs text-slate-500">Últimos {{ $securityEvents->count() }} eventos. No se muestran credenciales ni tokens.</p></div><div class="flex gap-3"><select x-model="filter" @change="page=1" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950"><option value="all">Todos los resultados</option><option value="success">Correctos</option><option value="failure">Fallidos</option></select><div class="relative"><flux:icon name="magnifying-glass" class="pointer-events-none absolute left-3 top-2.5 size-4 text-slate-400" /><input x-model="search" @input="page=1" type="search" placeholder="Buscar evento" class="w-44 rounded-lg border border-slate-300 bg-white py-2 pl-9 pr-3 text-sm dark:border-slate-700 dark:bg-slate-950"></div></div></div>
        <div class="overflow-x-auto"><table class="w-full text-left text-sm"><thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:bg-slate-950/70"><tr><th class="px-5 py-3">Fecha</th><th class="px-5 py-3">Actor</th><th class="px-5 py-3">Evento</th><th class="px-5 py-3">Resultado</th><th class="px-5 py-3">Dirección IP</th></tr></thead><tbody class="divide-y divide-slate-100 dark:divide-slate-800">@forelse ($securityEvents as $event)<tr x-show="visible($el, true)" data-outcome="{{ $event->outcome }}" class="text-slate-700 dark:text-slate-300"><td class="whitespace-nowrap px-5 py-3.5">{{ $event->created_at }}</td><td class="px-5 py-3.5">{{ $event->actor_email ?? 'Sistema / anónimo' }}</td><td class="px-5 py-3.5 font-medium">{{ $event->event }}</td><td class="px-5 py-3.5"><span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $event->outcome === 'success' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300' : 'bg-rose-50 text-rose-700 dark:bg-rose-950 dark:text-rose-300' }}">{{ $event->outcome === 'success' ? 'Correcto' : 'Fallido' }}</span></td><td class="px-5 py-3.5 font-mono text-xs">{{ $event->ip_address ?? '—' }}</td></tr>@empty<tr><td colspan="5" class="px-5 py-8 text-center text-sm text-slate-500">No hay eventos registrados.</td></tr>@endforelse</tbody></table></div><div class="flex items-center justify-between border-t border-slate-100 px-5 py-3 text-xs text-slate-500 dark:border-slate-800"><span x-text="summary($el)"></span><div class="flex gap-2"><button @click="page=Math.max(1,page-1)" class="rounded border px-2.5 py-1.5 disabled:opacity-40" :disabled="page===1">Anterior</button><button @click="page++" class="rounded border px-2.5 py-1.5 disabled:opacity-40" :disabled="page>=pages($el)">Siguiente</button></div></div>
    </section>
</div>
@endsection

@push('scripts')
<script>
window.secureRandomIndex = function (maximum) {
    const limit = Math.floor(256 / maximum) * maximum;
    const sample = new Uint8Array(1);
    do { window.crypto.getRandomValues(sample); } while (sample[0] >= limit);
    return sample[0] % maximum;
};

window.generateSecurePassword = function (passwordId, confirmationId, statusId) {
    const groups = ['abcdefghijkmnopqrstuvwxyz', 'ABCDEFGHJKLMNPQRSTUVWXYZ', '23456789', '!@#$%^&*()-_=+[]{}:,.?'];
    const alphabet = groups.join('');
    const characters = groups.map((group) => group[window.secureRandomIndex(group.length)]);
    while (characters.length < 24) characters.push(alphabet[window.secureRandomIndex(alphabet.length)]);
    for (let index = characters.length - 1; index > 0; index--) {
        const swapIndex = window.secureRandomIndex(index + 1);
        [characters[index], characters[swapIndex]] = [characters[swapIndex], characters[index]];
    }

    const password = characters.join('');
    const input = document.getElementById(passwordId);
    const confirmation = document.getElementById(confirmationId);
    input.value = password;
    confirmation.value = password;
    input.dispatchEvent(new Event('input', { bubbles: true }));
    confirmation.dispatchEvent(new Event('input', { bubbles: true }));

    const visibilityButton = document.querySelector(`[data-toggle-password="${passwordId}"]`);
    input.type = 'text';
    if (visibilityButton) visibilityButton.textContent = 'Ocultar';
    document.getElementById(statusId).textContent = 'Contraseña segura generada; está visible para que puedas copiarla.';
};

window.togglePasswordVisibility = function (passwordId, button) {
    const input = document.getElementById(passwordId);
    input.type = input.type === 'password' ? 'text' : 'password';
    button.textContent = input.type === 'password' ? 'Mostrar' : 'Ocultar';
};

document.addEventListener('alpine:init', () => Alpine.data('dataTable', () => ({
    search: '', filter: 'all', page: 1, perPage: 5,
    filtered(container, audit = container?.id === 'audit') {
        const body = container.closest('section')?.querySelector('tbody') || container.parentElement.querySelector('tbody');
        return [...(body?.querySelectorAll('tr') || [])].filter(row => {
            const matchesSearch = row.innerText.toLowerCase().includes(this.search.toLowerCase());
            const matchesFilter = !audit || this.filter === 'all' || row.dataset.outcome === this.filter;
            return matchesSearch && matchesFilter;
        });
    },
    visible(row, audit = false) {
        const rows = this.filtered(row.closest('section'), audit);
        return rows.indexOf(row) >= (this.page - 1) * this.perPage && rows.indexOf(row) < this.page * this.perPage;
    },
    pages(container) { return Math.max(1, Math.ceil(this.filtered(container).length / this.perPage)); },
    summary(container) { const total = this.filtered(container).length; const start = total ? (this.page - 1) * this.perPage + 1 : 0; return `${start}–${Math.min(this.page * this.perPage, total)} de ${total} registros`; }
})));
</script>
@endpush
