<!doctype html>
<html lang="es" class="h-full" x-data="{ dark: localStorage.getItem('identity-theme') === 'dark' }" x-init="$watch('dark', value => { document.documentElement.classList.toggle('dark', value); localStorage.setItem('identity-theme', value ? 'dark' : 'light') }); document.documentElement.classList.toggle('dark', dark)">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Mi perfil · {{ $platformSetting->name }}</title>
    @fluxAppearance
    @vite(['resources/css/app.css', 'resources/js/app.jsx'])
</head>
<body class="min-h-full bg-slate-50 font-sans text-slate-900 antialiased dark:bg-slate-950 dark:text-slate-100">
    <header class="border-b border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
        <div class="mx-auto flex min-h-16 max-w-5xl items-center justify-between gap-4 px-4 py-2 sm:px-8">
            <a href="{{ route('portal') }}" class="flex items-center gap-3">
                @if ($platformSetting->logoUrl())<img src="{{ $platformSetting->logoUrl() }}" alt="" class="size-9 rounded-lg object-contain">@else<span class="grid size-9 place-items-center rounded-xl bg-blue-700 text-white"><flux:icon name="shield-check" class="size-5" /></span>@endif
                <span class="text-sm font-semibold">{{ $platformSetting->name }}</span>
            </a>
            <nav class="flex items-center gap-2" aria-label="Cuenta">
                @if ($user->isSuperAdministrator())<a href="{{ route('admin.index') }}" class="rounded-lg px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800">Consola</a>@endif
                <a href="{{ route('portal') }}" class="rounded-lg px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800">Volver al portal</a>
                <button type="button" @click="dark = !dark" class="rounded-lg border border-slate-200 p-2 text-slate-600 dark:border-slate-700 dark:text-slate-300" aria-label="Cambiar tema"><flux:icon x-show="!dark" name="moon" class="size-4" /><flux:icon x-show="dark" name="sun" class="size-4" /></button>
            </nav>
        </div>
    </header>

    <main class="mx-auto max-w-5xl px-4 py-10 sm:px-8">
        <div class="mb-8">
            <p class="text-xs font-semibold uppercase tracking-[.16em] text-blue-700 dark:text-blue-300">CUENTA</p>
            <h1 class="mt-2 text-3xl font-semibold tracking-tight">Mi perfil</h1>
            <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">Administra tus credenciales y métodos de autenticación multifactor.</p>
        </div>

        @if (session('status'))
            <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-200" role="status">{{ session('status') }}</div>
        @endif

        <section class="mb-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900" aria-labelledby="profile-details-heading">
            <div class="flex items-start gap-4">
                <span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-blue-50 text-blue-700 dark:bg-blue-950 dark:text-blue-300"><flux:icon name="user-circle" class="size-6" /></span>
                <div class="min-w-0 flex-1">
                    <h2 id="profile-details-heading" class="font-semibold">Datos de la cuenta</h2>
                    <dl class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div><dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Nombre</dt><dd class="mt-1 text-sm">{{ $user->name }}</dd></div>
                        <div><dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Correo electrónico</dt><dd class="mt-1 break-all text-sm">{{ $user->email }}</dd></div>
                    </dl>
                </div>
            </div>
        </section>

        <section class="mb-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900" aria-labelledby="password-heading">
            <div class="flex items-start gap-4">
                <span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-violet-50 text-violet-700 dark:bg-violet-950 dark:text-violet-300"><flux:icon name="key" class="size-6" /></span>
                <div><h2 id="password-heading" class="font-semibold">Cambiar contraseña</h2><p class="mt-1 max-w-xl text-sm leading-6 text-slate-500 dark:text-slate-400">Actualízala aquí mismo. La nueva debe tener al menos {{ $minimumPasswordLength }} caracteres, mayúsculas, minúsculas, números y símbolos.</p></div>
            </div>
            <form method="post" action="{{ route('profile.password.update') }}" class="mt-6 grid max-w-xl gap-4">
                @csrf
                <div>
                    <label for="current_password" class="mb-1.5 block text-sm font-medium">Contraseña actual</label>
                    <input id="current_password" name="current_password" type="password" autocomplete="current-password" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100">
                    @error('current_password')<p class="mt-1.5 text-sm text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                </div>
                <div>
                    <div class="mb-1.5 flex flex-wrap items-center justify-between gap-2">
                        <label for="password" class="block text-sm font-medium">Nueva contraseña</label>
                        <button type="button" id="generate-profile-password" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"><flux:icon name="sparkles" class="size-3.5" /> Generar contraseña segura</button>
                    </div>
                    <input id="password" name="password" type="password" autocomplete="new-password" minlength="{{ $minimumPasswordLength }}" maxlength="128" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100">
                    @error('password')<p class="mt-1.5 text-sm text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="password_confirmation" class="mb-1.5 block text-sm font-medium">Confirma la nueva contraseña</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="{{ $minimumPasswordLength }}" maxlength="128" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100">
                </div>
                <div><button type="submit" class="inline-flex items-center justify-center gap-2 rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-800 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 dark:focus:ring-offset-slate-900"><flux:icon name="check" class="size-4" /> Guardar contraseña</button></div>
            </form>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900" aria-labelledby="mfa-heading">
            <div class="flex flex-col gap-5 sm:flex-row sm:items-start sm:justify-between">
                <div class="flex items-start gap-4">
                    <span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-emerald-50 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300"><flux:icon name="device-phone-mobile" class="size-6" /></span>
                    <div><h2 id="mfa-heading" class="font-semibold">Autenticación multifactor</h2><p class="mt-1 max-w-xl text-sm leading-6 text-slate-500 dark:text-slate-400">Agrega o retira métodos de verificación. Mantén al menos un método disponible para iniciar sesión.</p></div>
                </div>
                <a href="{{ route('identity.two-factor.setup') }}" class="inline-flex shrink-0 items-center justify-center gap-2 rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"><flux:icon name="plus" class="size-4" /> Configurar método</a>
            </div>

            <div id="factor-status" class="mt-5 hidden rounded-lg border px-4 py-3 text-sm" role="status" aria-live="polite"></div>

            <div class="mt-6 divide-y divide-slate-100 dark:divide-slate-800">
                @forelse ($factorEnrollments as $enrollment)
                    <article data-factor-row class="flex flex-col gap-4 py-4 first:pt-0 last:pb-0 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex items-start gap-3">
                            <span class="mt-0.5 grid size-9 shrink-0 place-items-center rounded-xl bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300"><flux:icon name="shield-check" class="size-5" /></span>
                            <div><h3 class="text-sm font-semibold">{{ $enrollment->label ?: ($enrollment->providerKey === 'totp' ? 'Aplicación autenticadora (TOTP)' : ucfirst(str_replace('_', ' ', $enrollment->providerKey))) }}</h3><p class="mt-1 text-xs text-slate-500">{{ $enrollment->confirmedAt ? 'Configurado' : 'Pendiente de confirmación' }}@if ($enrollment->lastUsedAt) · Último uso {{ $enrollment->lastUsedAt->format('d/m/Y H:i') }}@endif</p></div>
                        </div>
                        <form data-factor-revoke action="{{ route('identity.two-factor.revoke', ['provider' => $enrollment->providerKey, 'enrollment' => $enrollment->id]) }}" method="post" class="sm:pl-12">@csrf @method('delete')<button type="submit" class="rounded-lg border border-rose-200 px-3 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-50 dark:border-rose-900 dark:text-rose-300 dark:hover:bg-rose-950/40">Quitar método</button></form>
                    </article>
                @empty
                    <div class="rounded-xl border border-dashed border-slate-300 p-5 text-sm text-slate-500 dark:border-slate-700 dark:text-slate-400">Aún no hay métodos multifactor configurados. Configura una aplicación autenticadora para proteger tu cuenta.</div>
                @endforelse
            </div>

            @if ($factorEnrollments->isNotEmpty())
                <p class="mt-5 rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-600 dark:bg-slate-950 dark:text-slate-300">Códigos de respaldo disponibles: <strong>{{ $recoveryCodesRemaining }}</strong>. Se muestran una sola vez cuando se generan.</p>
            @endif
        </section>
    </main>

    <script>
        document.getElementById('generate-profile-password')?.addEventListener('click', () => {
            const length = Math.max(20, Number(@json($minimumPasswordLength)) + 8);
            const groups = ['abcdefghijkmnopqrstuvwxyz', 'ABCDEFGHJKLMNPQRSTUVWXYZ', '23456789', '!@#$%^&*()-_=+'];
            const all = groups.join('');
            const randomIndex = (max) => {
                const limit = Math.floor(0x100000000 / max) * max;
                const value = new Uint32Array(1);
                do { crypto.getRandomValues(value); } while (value[0] >= limit);
                return value[0] % max;
            };
            const chars = groups.map((group) => group[randomIndex(group.length)]);
            while (chars.length < length) chars.push(all[randomIndex(all.length)]);
            for (let i = chars.length - 1; i > 0; i--) {
                const j = randomIndex(i + 1);
                [chars[i], chars[j]] = [chars[j], chars[i]];
            }

            const password = chars.join('');
            document.getElementById('password').value = password;
            document.getElementById('password_confirmation').value = password;
            document.getElementById('password').type = 'text';
            document.getElementById('password_confirmation').type = 'text';
            document.getElementById('password').focus();
        });

        document.querySelectorAll('[data-factor-revoke]').forEach((form) => {
            form.addEventListener('submit', async (event) => {
                event.preventDefault();
                if (!window.confirm('¿Quieres quitar este método de autenticación?')) return;

                const button = form.querySelector('button');
                const status = document.getElementById('factor-status');
                button.disabled = true;
                button.textContent = 'Quitando…';

                try {
                    const response = await fetch(form.action, {
                        method: 'DELETE',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        },
                    });

                    if (response.redirected) {
                        window.location.assign(response.url);
                        return;
                    }

                    if (response.status !== 204) throw new Error('No se pudo quitar el método. Vuelve a intentarlo.');

                    form.closest('[data-factor-row]').remove();
                    status.className = 'mt-5 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-200';
                    status.textContent = 'Método de autenticación quitado.';
                } catch (error) {
                    status.className = 'mt-5 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-200';
                    status.textContent = error.message || 'Ocurrió un error al quitar el método.';
                    button.disabled = false;
                    button.textContent = 'Quitar método';
                }
            });
        });
    </script>
    @livewireScripts @fluxScripts
</body>
</html>
