<!doctype html>
<html lang="es" class="h-full" x-data="{ dark: localStorage.getItem('identity-theme') === 'dark' }" x-init="$watch('dark', value => { document.documentElement.classList.toggle('dark', value); localStorage.setItem('identity-theme', value ? 'dark' : 'light') }); document.documentElement.classList.toggle('dark', dark)">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $organization->name }} · {{ $platformSetting->name }}</title>@fluxAppearance @vite(['resources/css/app.css', 'resources/js/app.jsx'])
</head>
<body class="min-h-full bg-slate-50 font-sans text-slate-900 antialiased dark:bg-slate-950 dark:text-slate-100">
<header class="border-b border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900"><div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-8"><a href="{{ route('portal') }}" class="flex items-center gap-3">@if ($platformSetting->logoUrl())<img src="{{ $platformSetting->logoUrl() }}" alt="" width="36" height="36" class="size-9 rounded-lg object-contain">@else<span class="grid size-9 place-items-center rounded-xl bg-blue-700 text-white"><flux:icon name="shield-check" class="size-5" /></span>@endif<span class="text-sm font-semibold">{{ $platformSetting->name }}</span></a><div class="flex items-center gap-3"><button type="button" @click="dark = !dark" class="rounded-lg border border-slate-200 p-2 text-slate-600 dark:border-slate-700 dark:text-slate-300" aria-label="Cambiar tema"><flux:icon x-show="!dark" name="moon" class="size-4" /><flux:icon x-show="dark" name="sun" class="size-4" /></button><a href="{{ route('portal') }}" class="text-sm text-blue-700 dark:text-blue-300">Volver al portal</a></div></div></header>
<main class="mx-auto max-w-7xl space-y-6 px-4 py-10 sm:px-8">
    <div><p class="text-xs font-semibold uppercase tracking-[.16em] text-blue-700 dark:text-blue-300">ADMINISTRACIÓN ORGANIZACIONAL</p><h1 class="mt-2 text-3xl font-semibold tracking-tight">{{ $organization->name }}</h1><p class="mt-2 text-sm text-slate-500">Gestiona solo las personas, aplicaciones y actividad de esta organización.</p></div>
    <livewire:organization-admin.index :organization="$organization" />

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900"><div class="border-b border-slate-100 p-5 dark:border-slate-800"><h2 class="font-semibold">Actividad de la organización</h2><p class="mt-1 text-xs text-slate-500">Solo se muestran eventos etiquetados para esta organización.</p></div><div class="overflow-x-auto"><table class="w-full text-left text-sm"><thead class="bg-slate-50 text-xs uppercase text-slate-500 dark:bg-slate-950"><tr><th class="px-5 py-3">Fecha</th><th class="px-5 py-3">Actor</th><th class="px-5 py-3">Evento</th><th class="px-5 py-3">Resultado</th></tr></thead><tbody class="divide-y divide-slate-100 dark:divide-slate-800">
    @forelse ($securityEvents as $event)<tr><td class="px-5 py-3.5">{{ $event->created_at }}</td><td class="px-5 py-3.5">{{ $event->actor_email ?? 'Sistema / anónimo' }}</td><td class="px-5 py-3.5">{{ $event->event }}</td><td class="px-5 py-3.5">{{ $event->outcome === 'success' ? 'Correcto' : 'Fallido' }}</td></tr>@empty<tr><td colspan="4" class="px-5 py-8 text-center text-slate-500">No hay actividad organizacional registrada.</td></tr>@endforelse
    </tbody></table></div></section>
</main>
@livewireScripts @fluxScripts
</body>
</html>
