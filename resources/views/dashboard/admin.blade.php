@extends('layouts.app')

@section('title', 'Panel de Administración')

@section('page-title', 'Dashboard')

@section('content')

{{-- =========================================
     ENCABEZADO
========================================== --}}

<div style="margin-bottom: 30px;">

    <h2 style="margin-bottom: 8px;">
        Bienvenido, {{ auth()->user()->name }}
    </h2>

    <p style="color: #64748b;">
        Panel principal de administración del sistema.
    </p>

</div>


{{-- =========================================
     TARJETAS
========================================== --}}

<div
    style="
        display: grid;
        grid-template-columns:
            repeat(auto-fit, minmax(220px, 1fr));
        gap: 20px;
    "
>


    {{-- =====================================
         USUARIOS
    ====================================== --}}

    <div
        style="
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0,0,0,.06);
        "
    >

        <h3 style="margin-bottom: 10px;">
            👥 Usuarios
        </h3>

        <p
            style="
                color: #64748b;
                margin-bottom: 20px;
            "
        >
            Administrar usuarios, roles y estados.
        </p>

        <a
            href="{{ route('admin.usuarios.index') }}"
            style="
                display: inline-block;
                padding: 10px 15px;
                background: #2563eb;
                color: white;
                text-decoration: none;
                border-radius: 7px;
            "
        >
            Administrar usuarios
        </a>

    </div>


    {{-- =====================================
         CARGAS
    ====================================== --}}

    <div
    
        style="
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0,0,0,.06);
        "
    >

        <h3 style="margin-bottom: 10px;">
            📁 Cargas
        </h3>

        <p
            style="
                color: #64748b;
                margin-bottom: 20px;
            "
        >
            Administración de archivos y cargas
            del sistema.
        </p>

        <span
            style="
                display: inline-block;
                padding: 8px 12px;
                background: #f1f5f9;
                color: #64748b;
                border-radius: 7px;
                font-size: 14px;
            "
        >
            Pedir a Sistemas 
        </span>

    </div>


    {{-- =====================================
         REPORTES
    ====================================== --}}

    <div
        style="
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0,0,0,.06);
        "
    >

        <h3 style="margin-bottom: 10px;">
            📊 Reportes
        </h3>

        <p
            style="
                color: #64748b;
                margin-bottom: 20px;
            "
        >
            Consulta de información y reportes
            del sistema.
        </p>

        <span
            style="
                display: inline-block;
                padding: 8px 12px;
                background: #f1f5f9;
                color: #64748b;
                border-radius: 7px;
                font-size: 14px;
            "
        >
            Próximamente
        </span>

    </div>


    {{-- =====================================
         CONFIGURACIÓN
    ====================================== --}}

    <div
        style="
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0,0,0,.06);
        "
    >

        <h3 style="margin-bottom: 10px;">
            ⚙️ Configuración
        </h3>

        <p
            style="
                color: #64748b;
                margin-bottom: 20px;
            "
        >
            Configuración general del sistema.
        </p>

        <span
            style="
                display: inline-block;
                padding: 8px 12px;
                background: #f1f5f9;
                color: #64748b;
                border-radius: 7px;
                font-size: 14px;
            "
        >
            Próximamente
        </span>

    </div>

</div>

@endsection
