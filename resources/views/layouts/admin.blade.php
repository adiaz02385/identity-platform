<!doctype html>
<html lang="es" class="h-full" x-data="{ dark: localStorage.getItem('identity-theme') === 'dark', navOpen: false }" x-init="$watch('dark', value => { document.documentElement.classList.toggle('dark', value); localStorage.setItem('identity-theme', value ? 'dark' : 'light') }); document.documentElement.classList.toggle('dark', dark)">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}"><title>@yield('title', 'Resumen') · {{ $platformSetting->name ?? 'Identity Platform' }}</title>
    @fluxAppearance
    @vite(['resources/css/app.css', 'resources/js/app.jsx'])
</head>
<body class="min-h-full bg-slate-50 font-sans text-slate-900 antialiased dark:bg-slate-950 dark:text-slate-100">
    <div class="min-h-screen">
        <div x-show="navOpen" x-transition.opacity class="fixed inset-0 z-30 bg-slate-950/50 lg:hidden" @click="navOpen = false" x-cloak></div>
        <aside class="fixed inset-y-0 left-0 z-40 flex w-72 -translate-x-full flex-col border-r border-slate-200 bg-white transition-transform duration-200 dark:border-slate-800 dark:bg-slate-900 lg:translate-x-0" :class="navOpen && 'translate-x-0'">
            <a href="{{ route('admin.index') }}" class="flex h-20 items-center gap-3 border-b border-slate-100 px-6 dark:border-slate-800">
                @if ($platformSetting->logoUrl())<img src="{{ $platformSetting->logoUrl() }}" alt="" class="size-10 rounded-xl object-contain">@else<span class="grid size-10 place-items-center rounded-xl bg-blue-700 text-white"><flux:icon name="shield-check" class="size-6" /></span>@endif
                <span><span class="block text-sm font-semibold tracking-tight">{{ $platformSetting->name }}</span><span class="text-xs text-slate-500">Consola de administración</span></span>
            </a>
            <div class="px-4 pt-6"><p class="px-3 text-[11px] font-semibold uppercase tracking-[.16em] text-slate-400">Espacio de trabajo</p>
                <nav class="mt-3 space-y-1" aria-label="Navegación principal">
                    <a href="{{ route('admin.index') }}" class="flex items-center gap-3 rounded-lg bg-blue-50 px-3 py-2.5 text-sm font-semibold text-blue-800 dark:bg-blue-950/60 dark:text-blue-200"><flux:icon name="squares-2x2" class="size-5" /> Resumen</a>
                    <a href="#branding" class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800"><flux:icon name="paint-brush" class="size-5" /> Identidad visual</a>
                    <a href="#organizations" class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800"><flux:icon name="building-office-2" class="size-5" /> Organizaciones <span class="ml-auto text-xs text-slate-400">{{ $organizations->count() }}</span></a>
                    <a href="#users" class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800"><flux:icon name="users" class="size-5" /> Usuarios <span class="ml-auto text-xs text-slate-400">{{ $users->count() }}</span></a>
                    <a href="#applications" class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800"><flux:icon name="squares-plus" class="size-5" /> Aplicaciones <span class="ml-auto text-xs text-slate-400">{{ $applications->count() }}</span></a>
                    <a href="#audit" class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800"><flux:icon name="clipboard-document-check" class="size-5" /> Auditoría</a>
                </nav>
            </div>
            <div class="mt-auto border-t border-slate-100 p-4 dark:border-slate-800">
                <div class="mb-3 rounded-xl bg-slate-50 p-3 dark:bg-slate-800"><div class="flex items-center gap-2 text-xs font-semibold text-slate-700 dark:text-slate-200"><span class="size-2 rounded-full bg-emerald-500"></span> Protección activa</div><p class="mt-1 text-xs leading-5 text-slate-500">MFA requerido para acceder a las aplicaciones.</p></div>
                <a href="{{ route('portal') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800"><flux:icon name="arrow-left" class="size-4" /> Volver al portal</a>
            </div>
        </aside>
        <div class="lg:pl-72">
            <header class="sticky top-0 z-20 flex h-16 items-center justify-between border-b border-slate-200 bg-white/90 px-4 backdrop-blur sm:px-8 dark:border-slate-800 dark:bg-slate-900/90">
                <div class="flex items-center gap-3"><button type="button" class="rounded-md p-2 text-slate-600 hover:bg-slate-100 lg:hidden dark:text-slate-300 dark:hover:bg-slate-800" @click="navOpen = !navOpen" aria-label="Abrir menú"><flux:icon name="bars-3" class="size-5" /></button><span class="text-sm text-slate-500">Consola <span class="mx-2 text-slate-300">/</span><span class="font-medium text-slate-800 dark:text-slate-100">@yield('breadcrumb', 'Resumen')</span></span></div>
                <div class="flex items-center gap-2"><span class="hidden text-sm text-slate-500 sm:block">{{ auth('identity')->user()->name }}</span><a href="{{ route('profile') }}" class="rounded-lg px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800">Mi perfil</a><button type="button" @click="dark = !dark" class="rounded-lg border border-slate-200 p-2 text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800" aria-label="Cambiar tema"><flux:icon x-show="!dark" name="moon" class="size-4" /><flux:icon x-show="dark" name="sun" class="size-4" /></button><a href="{{ route('oidc.logout') }}" class="rounded-lg p-2 text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800" aria-label="Cerrar sesión"><flux:icon name="arrow-right-start-on-rectangle" class="size-5" /></a></div>
            </header>
            <main class="mx-auto max-w-[1500px] px-4 py-8 sm:px-8 lg:px-10">@yield('content')</main>
        </div>
    </div>
    @stack('scripts')
    @livewireScripts
    @fluxScripts
</body>
</html>
