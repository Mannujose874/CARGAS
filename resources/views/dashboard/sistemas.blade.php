@extends('layouts.app')

@section('title', 'Panel de Sistemas')

@section('page-title', 'Dashboard')

@section('content')

    <div style="margin-bottom:30px;">

        <h2 style="margin-bottom:8px;">
            Bienvenido, {{ auth()->user()->name }}
        </h2>

        <p style="color:#64748b;">
            Panel principal del área de Sistemas.
        </p>

    </div>


    <div
        style="
            display:grid;
            grid-template-columns:
                repeat(auto-fit, minmax(220px, 1fr));
            gap:20px;
        "
    >


        <!-- GENERAL -->

        <div
            style="
                background:white;
                padding:25px;
                border-radius:12px;
                box-shadow:0 5px 15px rgba(0,0,0,.06);
            "
        >

            <h3 style="margin-bottom:10px;">
                📁 GENERAL
            </h3>

            <p style="color:#64748b;margin-bottom:20px;">
                Cargar y procesar el archivo TXT GENERAL.
            </p>

            <a
                href="{{ route('sistemas.general.index') }}"
                style="
                    display:inline-block;
                    padding:10px 15px;
                    background:#2563eb;
                    color:white;
                    text-decoration:none;
                    border-radius:7px;
                "
            >
                Abrir carga
            </a>

        </div>


        <!-- RAC -->

        <div
            style="
                background:white;
                padding:25px;
                border-radius:12px;
                box-shadow:0 5px 15px rgba(0,0,0,.06);
            "
        >

            <h3 style="margin-bottom:10px;">
                📄 RAC
            </h3>

            <p style="color:#64748b; margin-bottom:20px;">
                Cargar y procesar el archivo TXT RAC.
            </p>

            <a
                href="{{ route('sistemas.rac.index') }}"
                style="
                    display:inline-block;
                    background:#2563eb;
                    color:white;
                    padding:12px 18px;
                    border-radius:8px;
                    text-decoration:none;
                    font-weight:600;
                "
            >
                Abrir carga
            </a>

        </div>


        <!-- BBVA -->

        <div
            style="
                background:white;
                padding:25px;
                border-radius:12px;
                box-shadow:0 5px 15px rgba(0,0,0,.06);
            "
        >

            <h3 style="margin-bottom:10px;">
                📄 BBVA
            </h3>

            <p style="color:#64748b;">
                Próximamente.
            </p>

        </div>


        <!-- LOGS -->

        <div
            style="
                background:white;
                padding:25px;
                border-radius:12px;
                box-shadow:0 5px 15px rgba(0,0,0,.06);
            "
        >

            <h3 style="margin-bottom:10px;">
                📋 Logs
            </h3>

            <p style="color:#64748b; margin-bottom:20px;">
                Historial de cargas y estado de los procesos.
            </p>

            <a
                href="{{ route('admin.logs.index') }}"
                style="
                    display:inline-block;
                    background:#2563eb;
                    color:white;
                    padding:12px 18px;
                    border-radius:8px;
                    text-decoration:none;
                    font-weight:600;
                "
            >
                Abrir logs
            </a>

        </div>


    </div>

@endsection
