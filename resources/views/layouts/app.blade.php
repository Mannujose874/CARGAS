<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="csrf-token" content="{{ csrf_token() }}">

    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <title>
        @yield('title', 'Sistema BUJIC')
    </title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        html,
        body {
            height: 100%;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            background: #f1f5f9;
            color: #1e293b;
        }


        /* =========================================
           ESTRUCTURA PRINCIPAL
        ========================================= */

        .app {
            min-height: 100vh;
            display: flex;
        }


        /* =========================================
           SIDEBAR
        ========================================= */

        .sidebar {
            width: 250px;
            background: #0f172a;
            color: white;
            position: fixed;
            top: 0;
            left: 0;
            bottom: 0;
            z-index: 1000;

            display: flex;
            flex-direction: column;

            transition: transform 0.3s ease;
        }


        /* LOGO */

        .sidebar-header {
            height: 70px;
            padding: 0 22px;

            display: flex;
            align-items: center;

            border-bottom: 1px solid #1e293b;
        }

        .logo {
            font-size: 22px;
            font-weight: bold;
            color: white;
            text-decoration: none;
        }

        .logo span {
            color: #60a5fa;
        }


        /* USUARIO */

        .sidebar-user {
            padding: 18px 20px;

            border-bottom: 1px solid #1e293b;
        }

        .sidebar-user-name {
            font-weight: bold;
            margin-bottom: 5px;
        }

        .sidebar-user-role {
            font-size: 13px;
            color: #94a3b8;
        }


        /* MENU */

        .sidebar-menu {
            flex: 1;
            padding: 15px 10px;
            overflow-y: auto;
        }


        .menu-title {
            font-size: 11px;
            text-transform: uppercase;
            color: #64748b;
            padding: 15px 12px 8px;
            font-weight: bold;
        }


        .menu-item {
            display: flex;
            align-items: center;
            gap: 12px;

            padding: 11px 13px;

            margin-bottom: 4px;

            color: #cbd5e1;

            text-decoration: none;

            border-radius: 7px;

            transition: all 0.2s;
        }

        .menu-item:hover {
            background: #1e293b;
            color: white;
        }

        .menu-item.active {
            background: #2563eb;
            color: white;
        }

        .menu-icon {
            width: 22px;
            text-align: center;
            font-size: 17px;
        }


        /* SUBMENU */

        .submenu {
            margin-left: 25px;
        }

        .submenu .menu-item {
            font-size: 14px;
            padding: 9px 12px;
        }


        /* SALIR */

        .sidebar-footer {
            padding: 12px 10px;
            border-top: 1px solid #1e293b;
        }

        .logout-button {
            width: 100%;

            display: flex;
            align-items: center;
            gap: 12px;

            padding: 11px 13px;

            border: none;
            border-radius: 7px;

            background: transparent;

            color: #cbd5e1;

            cursor: pointer;

            font-size: 15px;

            text-align: left;
        }

        .logout-button:hover {
            background: #7f1d1d;
            color: white;
        }


        /* =========================================
           CONTENIDO
        ========================================= */

        .main {
            margin-left: 250px;
            width: calc(100% - 250px);
            min-height: 100vh;
        }


        /* =========================================
           TOPBAR
        ========================================= */

        .topbar {
            height: 70px;

            background: white;

            border-bottom: 1px solid #e2e8f0;

            padding: 0 30px;

            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .page-title {
            font-size: 20px;
            font-weight: bold;
        }

        .topbar-user {
            color: #64748b;
            font-size: 14px;
        }


        /* =========================================
           CONTENIDO
        ========================================= */

        .content {
            padding: 30px;
        }


        /* =========================================
           OVERLAY MOBILE
        ========================================= */

        .overlay {
            display: none;
        }


        /* =========================================
           BOTON MENU MOBILE
        ========================================= */

        .mobile-menu-button {
            display: none;

            border: none;
            background: transparent;

            font-size: 25px;

            cursor: pointer;
        }


        /* =========================================
           RESPONSIVE
        ========================================= */

        @media (max-width: 900px) {

            .sidebar {
                transform: translateX(-100%);
            }

            .sidebar.open {
                transform: translateX(0);
            }

            .main {
                margin-left: 0;
                width: 100%;
            }

            .mobile-menu-button {
                display: block;
            }

            .overlay {
                position: fixed;
                inset: 0;

                background: rgba(0, 0, 0, 0.45);

                z-index: 999;
            }

            .overlay.active {
                display: block;
            }

            .topbar {
                padding: 0 20px;
            }

            .content {
                padding: 20px;
            }

        }


        @media (max-width: 600px) {

            .topbar {
                height: 60px;
            }

            .page-title {
                font-size: 17px;
            }

            .topbar-user {
                display: none;
            }

            .content {
                padding: 15px;
            }

        }

    </style>

    @stack('styles')

</head>


<body>


<div class="app">


    <!-- =========================================
         SIDEBAR
    ========================================== -->

    <aside
        class="sidebar"
        id="sidebar"
    >


        <!-- LOGO -->

        <div class="sidebar-header">

            <a
                    href=" @if(auth()->user()->role === 'admin')
                            {{ route('admin.dashboard') }}
                @elseif(auth()->user()->role === 'sistemas')
                        {{ route('sistemas.dashboard') }}
                    @else
                        {{ route('crm.index', 'general') }}
                            @endif"
                            class="logo" style="display:flex;align-items:center;gap:10px"><img src="{{ asset('logo.png') }}" alt="BUJIC" style="width:38px;height:38px;border-radius:50%">Cargas al BUJIC<span>.</span>
            </a>

        </div>


        <!-- USUARIO -->

        <div class="sidebar-user">

            <div class="sidebar-user-name">

                {{ auth()->user()->name }}

            </div>

            <div class="sidebar-user-role">

                @if(auth()->user()->role === 'admin')

                Administrador

                @elseif(auth()->user()->role === 'sistemas')

                Sistemas

                @else

                Gestor

                @endif

            </div>
        </div>


        <!-- MENU -->

        <nav class="sidebar-menu">


            <!-- =====================================
                 GENERAL
            ====================================== -->

            <div class="menu-title">
                Principal
            </div>


            @if(auth()->user()->role === 'admin')

                <a
                    href="{{ route('admin.dashboard') }}"
                    class="menu-item {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}"
                >

                    <span class="menu-icon">
                        🏠
                    </span>

                    Dashboard

                </a>

            @endif


            @if(auth()->user()->role === 'sistemas')

                <a
                    href="{{ route('sistemas.dashboard') }}"
                    class="menu-item {{ request()->routeIs('sistemas.dashboard') ? 'active' : '' }}"
                >

                    <span class="menu-icon">
                        🏠
                    </span>

                    Dashboard

                </a>

            @endif



            <!-- =====================================
                 ADMINISTRADOR
            ====================================== -->

            @if(auth()->user()->role === 'admin')

                <div class="menu-title">
                    Administración
                </div>


                <a
                    href="{{ route('admin.usuarios.index') }}"
                    class="menu-item {{ request()->routeIs('admin.usuarios.*') ? 'active' : '' }}"
                >

                    <span class="menu-icon">
                        👥
                    </span>

                    Usuarios

                </a>

            @endif



            <!-- =====================================
                 SISTEMAS
            ====================================== -->

            @if(auth()->user()->role === 'sistemas')

                <div class="menu-title">
                    Sistema
                </div>


                <!-- CARGAS -->

                <div class="menu-title">
                    Cargas
                </div>


                <a
                    href="{{ route('sistemas.general.index') }}"
                    class="menu-item {{ request()->routeIs('sistemas.general.*') ? 'active' : '' }}"
                >

                    <span class="menu-icon">
                        📁
                    </span>

                    GENERAL

                </a>


                <a
                    href="{{ route('sistemas.rac.index') }}"
                    class="menu-item {{ request()->routeIs('sistemas.rac.*') ? 'active' : '' }}"
                >

                    <span class="menu-icon">
                        📄
                    </span>

                    RAC

                </a>


                <a
                    href="#"
                    class="menu-item"
                >

                    <span class="menu-icon">
                        📄
                    </span>

                    BBVA

                </a>

            @endif


            <!-- =====================================
                 HERRAMIENTAS (admin + sistemas)
            ====================================== -->

            @if(in_array(auth()->user()->role, ['admin', 'sistemas']))

                <div class="menu-title">
                    Herramientas
                </div>

                <a
                    href="{{ route('admin.procesos.index') }}"
                    class="menu-item {{ request()->routeIs('admin.procesos.*') ? 'active' : '' }}"
                >

                    <span class="menu-icon">
                        ⚙️
                    </span>

                    Procesos

                </a>

                <a
                    href="{{ route('admin.logs.index') }}"
                    class="menu-item {{ request()->routeIs('admin.logs.*') ? 'active' : '' }}"
                >

                    <span class="menu-icon">
                        📋
                    </span>

                    Logs

                </a>

                <a
                    href="{{ route('admin.sesiones.index') }}"
                    class="menu-item {{ request()->routeIs('admin.sesiones.*') ? 'active' : '' }}"
                >

                    <span class="menu-icon">
                        🔐
                    </span>

                    Sesiones

                </a>

                <a
                    href="{{ route('asistencia.index') }}"
                    class="menu-item {{ request()->routeIs('asistencia.*') ? 'active' : '' }}"
                >

                    <span class="menu-icon">
                        🕒
                    </span>

                    Asistencia

                </a>

                <a
                    href="{{ route('promesas.index') }}"
                    class="menu-item {{ request()->routeIs('promesas.*') ? 'active' : '' }}"
                >

                    <span class="menu-icon">
                        🤝
                    </span>

                    Promesas

                </a>

            @endif


            @if(auth()->user()->role === 'gestor')
                <div class="menu-title">CRM</div>
                <a href="{{ route('crm.index', 'general') }}" class="menu-item">GENERAL</a>
                <a href="{{ route('crm.index', 'rac') }}" class="menu-item">RAC</a>
                <a href="{{ route('crm.index', 'bbva') }}" class="menu-item">BBVA</a>
            @endif

            @if(in_array(auth()->user()->role, ['admin', 'sistemas']))
                <a href="{{ route('crm.accesos.index') }}" class="menu-item">Permisos gestor</a>
            @endif

        </nav>


        <!-- =========================================
             LOGOUT
        ========================================== -->

        <div class="sidebar-footer">

            <form
                method="POST"
                action="{{ route('logout') }}"
            >

                @csrf

                <button
                    type="submit"
                    class="logout-button"
                >

                    <span class="menu-icon">
                        🚪
                    </span>

                    Cerrar sesión

                </button>

            </form>

        </div>

    </aside>



    <!-- =========================================
         OVERLAY MOBILE
    ========================================== -->

    <div
        class="overlay"
        id="overlay"
        onclick="closeSidebar()"
    ></div>



    <!-- =========================================
         MAIN
    ========================================== -->

    <main class="main">


        <!-- TOPBAR -->

        <header class="topbar">


            <div style="display:flex;align-items:center;gap:15px;">

                <button
                    class="mobile-menu-button"
                    onclick="openSidebar()"
                >
                    ☰
                </button>


                <h1 class="page-title">

                    @yield('page-title', 'Dashboard')

                </h1>

            </div>


            <div class="topbar-user">

                {{ auth()->user()->email }}

            </div>

        </header>


        <!-- CONTENIDO -->

        <section class="content">

            @include('partials.aviso-password')
            @yield('content')

        </section>


    </main>


</div>


<script>

    function openSidebar() {

        document
            .getElementById('sidebar')
            .classList
            .add('open');

        document
            .getElementById('overlay')
            .classList
            .add('active');

    }


    function closeSidebar() {

        document
            .getElementById('sidebar')
            .classList
            .remove('open');

        document
            .getElementById('overlay')
            .classList
            .remove('active');

    }

</script>


@stack('scripts')

</body>

</html>