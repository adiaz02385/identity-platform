<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Administración de identidad</title>
    <style>
        :root { font-family: Inter, ui-sans-serif, system-ui, sans-serif; color: #152238; background: #f4f7fb; }
        * { box-sizing: border-box; }
        body { margin: 0; }
        header { padding: 1rem max(1.25rem, calc((100vw - 1200px) / 2)); background: #102b4e; color: #fff; display: flex; justify-content: space-between; align-items: center; }
        header a { color: #fff; }
        main { width: min(1200px, calc(100% - 2.5rem)); margin: 2.5rem auto; }
        h1 { margin: 0 0 .4rem; font-size: 2rem; }
        .lead { color: #617189; margin: 0 0 2rem; }
        .notice { margin: 1rem 0; padding: .8rem 1rem; border-radius: 8px; background: #e8f5ec; color: #17663a; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(290px, 1fr)); gap: 1rem; align-items: start; }
        section { border: 1px solid #dce5ef; border-radius: 14px; background: white; padding: 1.2rem; }
        h2 { font-size: 1.1rem; margin: 0 0 1rem; }
        label { display: block; margin: .75rem 0 .3rem; font-size: .85rem; font-weight: 650; }
        input, select, textarea { width: 100%; border: 1px solid #cbd6e2; border-radius: 7px; padding: .65rem .7rem; font: inherit; background: #fff; }
        button { border: 0; border-radius: 7px; background: #145ca8; color: white; padding: .7rem 1rem; margin-top: 1rem; font: inherit; font-weight: 700; cursor: pointer; }
        .list { grid-column: 1 / -1; overflow: auto; }
        table { width: 100%; border-collapse: collapse; font-size: .9rem; }
        th, td { text-align: left; padding: .7rem; border-bottom: 1px solid #e5ebf2; }
        th { color: #617189; font-weight: 650; }
        .muted { color: #718198; font-size: .85rem; }
        .errors { color: #a32929; font-size: .86rem; }
        @media(max-width: 600px) { .list { grid-column: auto; } }
    </style>
</head>
<body>
<header>
    <strong>Administración de identidad</strong>
    <nav><a href="{{ route('portal') }}">Volver al portal</a> · <a href="{{ route('oidc.logout') }}">Cerrar sesión</a></nav>
</header>
<main>
    <h1>Administración</h1>
    <p class="lead">Gestiona usuarios, organizaciones y accesos del portal. Toda cuenta nueva debe registrar MFA antes de iniciar una sesión OIDC.</p>
    @if (session('status')) <div class="notice">{{ session('status') }}</div> @endif
    @if ($errors->any()) <div class="errors"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div> @endif

    <div class="grid">
        <section>
            <h2>Crear usuario</h2>
            <form method="post" action="{{ route('admin.users.store') }}">
                @csrf
                <label for="given_name">Nombre</label><input id="given_name" name="given_name" value="{{ old('given_name') }}" required maxlength="100">
                <label for="family_name">Apellido</label><input id="family_name" name="family_name" value="{{ old('family_name') }}" required maxlength="100">
                <label for="email">Correo</label><input id="email" name="email" type="email" value="{{ old('email') }}" required maxlength="255">
                <label for="role">Rol</label><select id="role" name="role"><option value="member">Usuario</option><option value="admin">Administrador</option></select>
                <label for="user_org">Organización (opcional)</label><select id="user_org" name="organization_id"><option value="">Sin organización</option>@foreach ($organizations as $organization)<option value="{{ $organization->id }}">{{ $organization->name }}</option>@endforeach</select>
                <label for="password">Contraseña inicial (mínimo 12 caracteres)</label><input id="password" name="password" type="password" autocomplete="new-password" required minlength="12">
                <label for="password_confirmation">Confirmar contraseña</label><input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required minlength="12">
                <button type="submit">Crear usuario</button>
            </form>
        </section>

        <section>
            <h2>Crear organización</h2>
            <form method="post" action="{{ route('admin.organizations.store') }}">
                @csrf
                <label for="org_name">Nombre</label><input id="org_name" name="name" required maxlength="150">
                <label for="org_slug">Identificador</label><input id="org_slug" name="slug" required pattern="[A-Za-z0-9_-]+" maxlength="100" placeholder="mi-organizacion">
                <button type="submit">Crear organización</button>
            </form>
            <p class="muted">El identificador es único y no debe incluir datos personales.</p>
        </section>

        <section>
            <h2>Registrar aplicación</h2>
            <form method="post" action="{{ route('admin.applications.store') }}">
                @csrf
                <label for="app_name">Nombre</label><input id="app_name" name="name" required maxlength="150">
                <label for="app_slug">Identificador</label><input id="app_slug" name="slug" required pattern="[A-Za-z0-9_-]+" maxlength="100" placeholder="dealer-portal">
                <label for="app_url">URL de acceso</label><input id="app_url" name="url" type="url" required maxlength="2048" placeholder="https://portal.example.com">
                <label for="app_description">Descripción</label><textarea id="app_description" name="description" maxlength="500" rows="2"></textarea>
                <button type="submit">Registrar aplicación</button>
            </form>
        </section>

        <section>
            <h2>Asignar aplicación</h2>
            <form method="post" action="{{ route('admin.assignments.store') }}">
                @csrf
                <label for="assignment_user">Usuario</label><select id="assignment_user" name="user_id" required>@foreach ($users as $user)<option value="{{ $user->id }}">{{ $user->name }} · {{ $user->email }}</option>@endforeach</select>
                <label for="assignment_app">Aplicación</label><select id="assignment_app" name="application_id" required>@foreach ($applications as $application)<option value="{{ $application->id }}">{{ $application->name }}</option>@endforeach</select>
                <label for="assignment_org">Organización (opcional)</label><select id="assignment_org" name="organization_id"><option value="">Acceso general</option>@foreach ($organizations as $organization)<option value="{{ $organization->id }}">{{ $organization->name }}</option>@endforeach</select>
                <button type="submit">Asignar acceso</button>
            </form>
        </section>

        <section class="list">
            <h2>Usuarios</h2>
            <table><thead><tr><th>Usuario</th><th>Correo</th><th>Rol</th><th>Estado</th></tr></thead><tbody>
            @forelse ($users as $user)<tr><td>{{ $user->name }}</td><td>{{ $user->email }}</td><td>{{ $user->role }}</td><td>{{ $user->is_active ? 'Activo' : 'Suspendido' }}</td></tr>@empty<tr><td colspan="4">No hay cuentas creadas.</td></tr>@endforelse
            </tbody></table>
        </section>
        <section class="list">
            <h2>Aplicaciones</h2>
            <table><thead><tr><th>Aplicación</th><th>Acceso</th><th>URL</th></tr></thead><tbody>
            @forelse ($applications as $application)<tr><td>{{ $application->name }}</td><td>{{ $application->slug }}</td><td><a href="{{ $application->url }}" rel="noopener noreferrer">{{ $application->url }}</a></td></tr>@empty<tr><td colspan="3">No hay aplicaciones registradas.</td></tr>@endforelse
            </tbody></table>
        </section>
        <section class="list">
            <h2>Auditoría reciente</h2>
            <table><thead><tr><th>Fecha</th><th>Actor</th><th>Evento</th><th>Resultado</th><th>IP</th></tr></thead><tbody>
            @forelse ($securityEvents as $event)<tr><td>{{ $event->created_at }}</td><td>{{ $event->actor_email ?? 'Sistema / anónimo' }}</td><td>{{ $event->event }}</td><td>{{ $event->outcome }}</td><td>{{ $event->ip_address ?? '—' }}</td></tr>@empty<tr><td colspan="5">No hay eventos registrados.</td></tr>@endforelse
            </tbody></table>
            <p class="muted">Se muestran los últimos 100 eventos. Los tokens, contraseñas y códigos de MFA no se exponen en esta vista.</p>
        </section>
    </div>
</main>
</body>
</html>
