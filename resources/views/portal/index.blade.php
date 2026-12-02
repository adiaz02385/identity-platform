<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>Portal de aplicaciones</title>
    <style>
        :root { font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; color: #152238; background: #f4f7fb; }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; }
        header { display: flex; justify-content: space-between; align-items: center; gap: 1rem; padding: 1.25rem max(1.5rem, calc((100vw - 1100px) / 2)); background: #102b4e; color: white; }
        .brand { font-weight: 700; letter-spacing: .02em; }
        .identity { color: #d8e6f6; font-size: .92rem; }
        main { width: min(1100px, calc(100% - 3rem)); margin: 4rem auto; }
        .eyebrow { color: #2764a5; font-weight: 700; font-size: .8rem; letter-spacing: .1em; text-transform: uppercase; }
        h1 { margin: .5rem 0; font-size: clamp(2rem, 5vw, 3.2rem); }
        .intro { color: #53657c; max-width: 620px; line-height: 1.6; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1rem; margin-top: 2rem; }
        .card { display: flex; flex-direction: column; min-height: 190px; padding: 1.4rem; border: 1px solid #dce5ef; border-radius: 16px; background: white; box-shadow: 0 8px 24px #18365a0a; }
        .card h2 { margin: 0 0 .5rem; font-size: 1.2rem; }
        .card p { margin: 0 0 1.5rem; color: #64748b; line-height: 1.5; }
        .card a { align-self: flex-start; margin-top: auto; color: #145ca8; font-weight: 700; text-decoration: none; }
        .empty { margin-top: 2rem; padding: 1.5rem; border: 1px dashed #b9c8d9; border-radius: 14px; color: #53657c; background: #fff; }
        @media (max-width: 600px) { header { align-items: flex-start; flex-direction: column; } main { margin-top: 2.5rem; } }
    </style>
</head>
<body>
    <header>
        <div class="brand">Identidad corporativa</div>
        <nav class="identity">{{ auth('identity')->user()->name }} · <a href="{{ route('oidc.logout') }}" style="color:inherit">Cerrar sesión</a>@if (auth('identity')->user()->role === 'admin') · <a href="{{ route('admin.index') }}" style="color:inherit">Administración</a>@endif</nav>
    </header>
    <main>
        <div class="eyebrow">Portal de aplicaciones</div>
        <h1>Hola, {{ auth('identity')->user()->given_name }}</h1>
        <p class="intro">Accede a las herramientas habilitadas para tu cuenta. Si necesitas una aplicación, solicita acceso al administrador de tu organización.</p>

        @if ($applications->isNotEmpty())
            <section class="grid" aria-label="Aplicaciones disponibles">
                @foreach ($applications as $application)
                    <article class="card">
                        <h2>{{ $application->name }}</h2>
                        <p>{{ $application->description }}</p>
                        <a href="{{ $application->url }}" target="_blank" rel="noopener noreferrer">Abrir aplicación <span aria-hidden="true">↗</span></a>
                    </article>
                @endforeach
            </section>
        @else
            <div class="empty">Todavía no tienes aplicaciones asignadas.</div>
        @endif
    </main>
</body>
</html>
