<!DOCTYPE html>
<html lang="es" data-theme="{{ auth()->user()->tema ?? 'claro' }}">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <title>@yield('title', 'BUJIC Cobranza')</title>

    <script>
        /* Tamaño de letra guardado en este navegador (se aplica antes de pintar) */
        (function () {
            var niveles = [1, 1.2, 1.4, 1.65];
            var i = 1;
            try {
                var g = parseInt(localStorage.getItem('crm_zoom'), 10);
                if (g >= 0 && g < niveles.length) i = g;
            } catch (e) {}
            document.documentElement.style.setProperty('--z', niveles[i]);
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        :root {
            --crm-bg: #f4f4f5;
            --crm-sidebar-bg: #111111;
            --crm-sidebar-text: #d4d4d8;
            --crm-sidebar-active: #ffffff;
            --crm-sidebar-active-text: #111111;
            --crm-topbar-bg: #ffffff;
            --crm-border: #e4e4e7;
            --crm-text: #18181b;
            --crm-card-bg: #ffffff;
            --crm-muted: #71717a;
        }

        html[data-theme="oscuro"] {
            --crm-bg: #0a0a0a;
            --crm-sidebar-bg: #000000;
            --crm-sidebar-text: #a1a1aa;
            --crm-sidebar-active: #ffffff;
            --crm-sidebar-active-text: #000000;
            --crm-topbar-bg: #121212;
            --crm-border: #27272a;
            --crm-text: #f4f4f5;
            --crm-card-bg: #171717;
            --crm-muted: #a1a1aa;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }
        html, body { height: 100%; }

        body {
            font-family: 'Instrument Sans', Arial, sans-serif;
            background: var(--crm-bg);
            color: var(--crm-text);
            transition: background 0.2s ease, color 0.2s ease;
        }

        .crm-app { min-height: 100vh; display: flex; }

        /* SIDEBAR */
        .crm-sidebar {
            width: 240px;
            background: var(--crm-sidebar-bg);
            color: var(--crm-sidebar-text);
            position: fixed;
            top: 0; left: 0; bottom: 0;
            display: flex;
            flex-direction: column;
            border-right: 1px solid var(--crm-border);
        }

        .crm-logo {
            height: 64px;
            display: flex;
            align-items: center;
            padding: 0 20px;
            font-weight: 700;
            font-size: 17px;
            letter-spacing: -0.3px;
            color: #fff;
            text-decoration: none;
            border-bottom: 1px solid var(--crm-border);
        }

        .crm-logo span { opacity: 0.5; font-weight: 400; }

        .crm-menu { flex: 1; padding: 14px 10px; overflow-y: auto; }

        .crm-menu-title {
            font-size: 10.5px;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #6b6b6f;
            padding: 14px 10px 6px;
            font-weight: 700;
        }

        .crm-menu-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 9px 12px;
            margin-bottom: 3px;
            border-radius: 6px;
            color: var(--crm-sidebar-text);
            text-decoration: none;
            font-size: 14px;
            transition: all 0.15s ease;
        }

        .crm-menu-item:hover { background: rgba(255,255,255,0.08); color: #fff; }

        .crm-menu-item.active {
            background: var(--crm-sidebar-active);
            color: var(--crm-sidebar-active-text);
            font-weight: 600;
        }

        .crm-sidebar-footer {
            padding: 12px 10px;
            border-top: 1px solid var(--crm-border);
        }

        .crm-logout {
            width: 100%;
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 9px 12px;
            border: none;
            border-radius: 6px;
            background: transparent;
            color: var(--crm-sidebar-text);
            cursor: pointer;
            font-size: 14px;
            text-align: left;
        }

        .crm-logout:hover { background: rgba(220,38,38,0.15); color: #fca5a5; }

        /* MAIN */
        .crm-main { margin-left: 240px; width: calc(100% - 240px); min-height: 100vh; }

        .crm-topbar {
            height: 64px;
            background: var(--crm-topbar-bg);
            border-bottom: 1px solid var(--crm-border);
            padding: 0 26px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .crm-page-title { font-size: 18px; font-weight: 700; color: var(--crm-text); }

        .crm-topbar-right { display: flex; align-items: center; gap: 14px; }

        .crm-user-email { font-size: 13px; color: var(--crm-muted); }

        /* TOGGLE DE TEMA */
        .crm-theme-toggle {
            display: inline-flex;
            border: 1px solid var(--crm-border);
            border-radius: 999px;
            overflow: hidden;
            cursor: pointer;
        }

        .crm-theme-toggle button {
            border: none;
            background: transparent;
            color: var(--crm-muted);
            font-size: 12px;
            font-weight: 600;
            padding: 6px 12px;
            cursor: pointer;
        }

        .crm-theme-toggle button.activo {
            background: var(--crm-text);
            color: var(--crm-bg);
        }

        .crm-content { padding: 26px; }

        /* AVISO FLASH (session('error') / session('status')) */
        .crm-flash {
            display: flex;
            gap: 10px;
            align-items: flex-start;
            padding: 13px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
            border: 1px solid transparent;
        }

        .crm-flash-error {
            background: rgba(220, 38, 38, 0.1);
            border-color: rgba(220, 38, 38, 0.3);
            color: #ef4444;
        }

        .crm-flash-status {
            background: rgba(37, 99, 235, 0.1);
            border-color: rgba(37, 99, 235, 0.3);
            color: #3b82f6;
        }

        /* ===== Overrides para las clases Tailwind usadas dentro de las vistas del CRM ===== */
        html[data-theme="oscuro"] .bg-white { background-color: var(--crm-card-bg) !important; }
        html[data-theme="oscuro"] .bg-gray-50 { background-color: #1f1f1f !important; }
        html[data-theme="oscuro"] .bg-gray-100 { background-color: #262626 !important; }
        html[data-theme="oscuro"] .border-gray-200,
        html[data-theme="oscuro"] .border-gray-100,
        html[data-theme="oscuro"] .border-gray-300 { border-color: var(--crm-border) !important; }
        html[data-theme="oscuro"] .text-gray-800,
        html[data-theme="oscuro"] .text-gray-700 { color: #f4f4f5 !important; }
        html[data-theme="oscuro"] .text-gray-600,
        html[data-theme="oscuro"] .text-gray-500 { color: #a1a1aa !important; }
        html[data-theme="oscuro"] .text-gray-400 { color: #71717a !important; }
        html[data-theme="oscuro"] input,
        html[data-theme="oscuro"] select,
        html[data-theme="oscuro"] textarea {
            background-color: #1f1f1f !important;
            color: #f4f4f5 !important;
            border-color: var(--crm-border) !important;
        }
        html[data-theme="oscuro"] thead.bg-gray-50 { background-color: #1f1f1f !important; }
        html[data-theme="oscuro"] tr.border-t { border-color: var(--crm-border) !important; }

        /* ===================================================================
           LEGIBILIDAD (letra grande, alto contraste, controles amplios)
           --z = factor de tamaño; lo cambian los botones A− / A+
           =================================================================== */
        :root { --z: 1.2; }

        .crm-sidebar { width: 260px; }
        .crm-main { margin-left: 260px; width: calc(100% - 260px); }
        .crm-logo { height: 72px; font-size: calc(18px * var(--z)); }
        .crm-menu-title { font-size: calc(12px * var(--z)); color: #a1a1aa; }
        .crm-menu-item { font-size: calc(15px * var(--z)); padding: 12px 14px; margin-bottom: 4px; }
        .crm-logout { font-size: calc(15px * var(--z)); padding: 12px 14px; }
        .crm-topbar { height: 72px; }
        .crm-page-title { font-size: calc(19px * var(--z)); }
        .crm-user-email { font-size: calc(13px * var(--z)); }
        .crm-theme-toggle button,
        .crm-size-toggle button { font-size: calc(13px * var(--z)); padding: 8px 14px; }

        .crm-size-toggle {
            display: inline-flex;
            border: 1px solid var(--crm-border);
            border-radius: 999px;
            overflow: hidden;
        }
        .crm-size-toggle button {
            border: none;
            background: transparent;
            color: var(--crm-text);
            font-weight: 700;
            cursor: pointer;
        }
        .crm-size-toggle button:hover { background: rgba(127,127,127,0.18); }

        /* Escala de texto de las vistas */
        .crm-content .text-xs { font-size: calc(13px * var(--z)); line-height: 1.5; }
        .crm-content .text-sm { font-size: calc(15px * var(--z)); line-height: 1.55; }
        .crm-content .text-base { font-size: calc(16px * var(--z)); }
        .crm-content h2, .crm-content h3 { font-size: calc(16px * var(--z)); }

        /* Datos del deudor: lo más importante, lo más legible */
        .crm-content [data-campo] {
            font-size: calc(17px * var(--z));
            font-weight: 600;
            line-height: 1.4;
            overflow-wrap: anywhere;
        }

        /* Etiquetas */
        .crm-content label,
        .crm-content label.text-xs { font-size: calc(14px * var(--z)); font-weight: 600; margin-bottom: 6px; }

        /* Campos de formulario y botones grandes */
        .crm-content input,
        .crm-content select,
        .crm-content textarea {
            font-size: calc(15px * var(--z));
            padding: 10px 12px;
            border-width: 2px;
        }
        .crm-content input,
        .crm-content select { min-height: 46px; }
        .crm-content button { min-height: 46px; font-size: calc(15px * var(--z)); cursor: pointer; }

        /* Tablas */
        .crm-content th { font-size: calc(13px * var(--z)); padding-top: 12px; padding-bottom: 12px; }
        .crm-content td { font-size: calc(15px * var(--z)); padding-top: 14px; padding-bottom: 14px; line-height: 1.55; }

        /* Contraste en modo claro */
        html:not([data-theme="oscuro"]) .crm-content .text-gray-400 { color: #52525b; }
        html:not([data-theme="oscuro"]) .crm-content .text-gray-500 { color: #3f3f46; }
        html:not([data-theme="oscuro"]) .crm-content .text-gray-600 { color: #27272a; }
        html:not([data-theme="oscuro"]) .crm-content .text-gray-700,
        html:not([data-theme="oscuro"]) .crm-content .text-gray-800 { color: #09090b; }
        html:not([data-theme="oscuro"]) .crm-content .text-red-600 { color: #b91c1c; }
        html:not([data-theme="oscuro"]) .crm-content input,
        html:not([data-theme="oscuro"]) .crm-content select,
        html:not([data-theme="oscuro"]) .crm-content textarea { border-color: #71717a; }
        #errorBusqueda, #errorComentario { font-weight: 600; }

        /* Foco visible al navegar con teclado */
        .crm-content :focus-visible,
        .crm-menu-item:focus-visible,
        .crm-topbar button:focus-visible { outline: 3px solid #2563eb; outline-offset: 2px; }

        /* Distribución: panel de búsqueda + resultados */
        .crm-grid {
            display: grid;
            grid-template-columns: minmax(320px, 380px) minmax(0, 1fr);
            gap: 24px;
            align-items: start;
        }
        .crm-cards:not(.hidden) {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
        }
        @media (max-width: 1100px) { .crm-grid { grid-template-columns: 1fr; } }

        @media (max-width: 900px) {
            .crm-sidebar { display: none; }
            .crm-main { margin-left: 0; width: 100%; }
        }
    </style>

    @stack('styles')

</head>

<body>

<div class="crm-app">

    <aside class="crm-sidebar">

        <a href="{{ route('crm.index', 'general') }}" class="crm-logo" style="gap:10px">
            <img src="{{ asset('logo.png') }}" alt="BUJIC" style="width:36px;height:36px;border-radius:50%">
            BUJIC <span>Cobranza</span>
        </a>

        <nav class="crm-menu">

            <div class="crm-menu-title">Carteras</div>

            <a href="{{ route('crm.index', 'general') }}"
               class="crm-menu-item {{ request()->routeIs('crm.index') && request('cartera') !== 'rac' && request()->route('cartera') === 'general' ? 'active' : '' }}">
                📁 GENERAL
            </a>
            <a href="{{ route('crm.index', 'rac') }}"
               class="crm-menu-item {{ request()->route('cartera') === 'rac' ? 'active' : '' }}">
                📄 RAC
            </a>
            <a href="{{ route('crm.index', 'bbva') }}"
               class="crm-menu-item {{ request()->route('cartera') === 'bbva' ? 'active' : '' }}">
                📄 BBVA
            </a>

            @if(in_array(auth()->user()->role, ['admin', 'sistemas']))
                <div class="crm-menu-title">Administración</div>
                <a href="{{ route('crm.accesos.index') }}"
                   class="crm-menu-item {{ request()->routeIs('crm.accesos.*') ? 'active' : '' }}">
                    🔐 Permisos gestor
                </a>
                <a href="{{ route('admin.usuarios.index') }}" class="crm-menu-item">
                    👥 Usuarios
                </a>
            @endif

            <div class="crm-menu-title">Sistema</div>
            <a href="{{ auth()->user()->role === 'admin' ? route('admin.dashboard') : (auth()->user()->role === 'sistemas' ? route('sistemas.dashboard') : route('crm.index', 'general')) }}"
               class="crm-menu-item">
                ⇤ Volver al panel
            </a>

        </nav>

        <div class="crm-sidebar-footer">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="crm-logout">🚪 Cerrar sesión</button>
            </form>
        </div>

    </aside>

    <main class="crm-main">

        <header class="crm-topbar">
            <h1 class="crm-page-title">@yield('page-title', 'BUJIC Cobranza')</h1>

            <div class="crm-topbar-right">
                <div class="crm-size-toggle" id="tamanoToggle" role="group" aria-label="Tamaño de letra">
                    <button type="button" data-accion="menos" aria-label="Reducir tamaño de letra" title="Letra más pequeña">A−</button>
                    <button type="button" data-accion="mas" aria-label="Aumentar tamaño de letra" title="Letra más grande">A+</button>
                </div>
                <div class="crm-theme-toggle" id="temaToggle">
                    <button type="button" data-tema="claro">Claro</button>
                    <button type="button" data-tema="oscuro">Oscuro</button>
                </div>
                <span class="crm-user-email">{{ auth()->user()->email }}</span>
            </div>
        </header>

        <section class="crm-content">

            @if(session('error'))
                <div class="crm-flash crm-flash-error">
                    <span>⚠</span>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            @if(session('status'))
                <div class="crm-flash crm-flash-status">
                    <span>ℹ</span>
                    <span>{{ session('status') }}</span>
                </div>
            @endif

            @include('partials.aviso-password')
            @yield('content')
        </section>

    </main>

</div>

<script>
// Si la sesión expira (401/419), manda al login con aviso en lugar de mostrar "no se encontró".
(function () {
    const original = window.fetch;
    window.fetch = async function () {
        const res = await original.apply(this, arguments);
        if (res.status === 401 || res.status === 419) {
            window.location.href = '/login?expirada=1';
        }
        return res;
    };
})();
</script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const html = document.documentElement;

    /* Tamaño de letra: A− / A+ (se recuerda en este navegador) */
    const niveles = [1, 1.2, 1.4, 1.65];
    let nivel = 1;
    try {
        const g = parseInt(localStorage.getItem('crm_zoom'), 10);
        if (g >= 0 && g < niveles.length) nivel = g;
    } catch (e) {}

    document.querySelectorAll('#tamanoToggle button').forEach(function (btn) {
        btn.addEventListener('click', function () {
            nivel = Math.max(0, Math.min(niveles.length - 1, nivel + (btn.dataset.accion === 'mas' ? 1 : -1)));
            html.style.setProperty('--z', niveles[nivel]);
            try { localStorage.setItem('crm_zoom', nivel); } catch (e) {}
        });
    });

    const botones = document.querySelectorAll('#temaToggle button');

    function marcarActivo(tema) {
        botones.forEach(function (btn) {
            btn.classList.toggle('activo', btn.dataset.tema === tema);
        });
    }

    marcarActivo(html.getAttribute('data-theme') || 'claro');

    botones.forEach(function (btn) {
        btn.addEventListener('click', function () {
            const tema = btn.dataset.tema;

            html.setAttribute('data-theme', tema);
            marcarActivo(tema);

            fetch('{{ route("crm.tema") }}', {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ tema: tema }),
            }).catch(function (err) {
                console.error('No se pudo guardar el tema:', err);
            });
        });
    });
});
</script>

@stack('scripts')

</body>
</html>