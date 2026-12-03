@extends('layouts.crm')

@section('title', 'Permisos de gestores')
@section('page-title', 'Permisos · Gestores')

@push('styles')
<style>
    .pg-wrap { max-width: 1100px; margin: 0 auto; }

    .pg-intro {
        background: var(--crm-card-bg);
        border: 1px solid var(--crm-border);
        border-radius: 12px;
        padding: 18px 22px;
        margin-bottom: 20px;
    }
    .pg-intro h2 { font-size: calc(18px * var(--z)); font-weight: 700; margin-bottom: 4px; color: var(--crm-text); }
    .pg-intro p  { font-size: calc(15px * var(--z)); color: var(--crm-muted); line-height: 1.5; }

    .pg-flash {
        background: rgba(22, 163, 74, 0.12);
        border: 1px solid rgba(22, 163, 74, 0.4);
        color: #15803d;
        border-radius: 10px;
        padding: 12px 16px;
        margin-bottom: 18px;
        font-size: calc(15px * var(--z));
        font-weight: 600;
    }
    html[data-theme="oscuro"] .pg-flash { color: #4ade80; }

    .pg-empty {
        background: var(--crm-card-bg);
        border: 1px dashed var(--crm-border);
        border-radius: 12px;
        padding: 40px 20px;
        text-align: center;
        color: var(--crm-muted);
        font-size: calc(16px * var(--z));
    }
    .pg-empty a { color: #2563eb; font-weight: 700; }

    .pg-card {
        background: var(--crm-card-bg);
        border: 1px solid var(--crm-border);
        border-radius: 12px;
        overflow: hidden;
    }
    .pg-scroll { overflow-x: auto; }

    table.pg-table { width: 100%; border-collapse: collapse; min-width: 760px; }
    .pg-table th {
        text-align: left;
        padding: 14px 20px;
        font-size: calc(13px * var(--z));
        letter-spacing: 0.04em;
        text-transform: uppercase;
        color: var(--crm-muted);
        background: rgba(127, 127, 127, 0.08);
        border-bottom: 1px solid var(--crm-border);
    }
    .pg-table td {
        padding: 18px 20px;
        vertical-align: top;
        border-top: 1px solid var(--crm-border);
    }
    .pg-table tbody tr:first-child td { border-top: none; }

    .pg-gestor-nombre { font-size: calc(17px * var(--z)); font-weight: 700; color: var(--crm-text); }
    .pg-gestor-correo { font-size: calc(14px * var(--z)); color: var(--crm-muted); margin-top: 2px; overflow-wrap: anywhere; }

    .pg-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 12px;
        border-radius: 999px;
        font-size: calc(14px * var(--z));
        font-weight: 700;
        margin-bottom: 6px;
    }
    .pg-pill-on  { background: rgba(22, 163, 74, 0.15);  color: #15803d; }
    .pg-pill-off { background: rgba(127, 127, 127, 0.18); color: #52525b; }
    .pg-pill-pausa { background: rgba(217, 119, 6, 0.16); color: #b45309; }
    html[data-theme="oscuro"] .pg-pill-on  { color: #4ade80; }
    html[data-theme="oscuro"] .pg-pill-off { color: #a1a1aa; }
    html[data-theme="oscuro"] .pg-pill-pausa { color: #fbbf24; }

    .pg-detalle { font-size: calc(14px * var(--z)); color: var(--crm-muted); margin-bottom: 10px; }

    .pg-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 44px;
        padding: 8px 18px;
        border-radius: 8px;
        border: 2px solid #2563eb;
        color: #2563eb;
        font-size: calc(15px * var(--z));
        font-weight: 700;
        text-decoration: none;
        background: transparent;
    }
    .pg-btn:hover { background: #2563eb; color: #fff; }
    html[data-theme="oscuro"] .pg-btn { color: #93c5fd; border-color: #60a5fa; }
    html[data-theme="oscuro"] .pg-btn:hover { background: #2563eb; color: #fff; }

    .pg-nota { font-size: calc(14px * var(--z)); color: var(--crm-muted); font-style: italic; }

    .pg-leyenda { margin-top: 16px; font-size: calc(14px * var(--z)); color: var(--crm-muted); line-height: 1.6; }
</style>
@endpush

@section('content')
<div class="pg-wrap">

    <div class="pg-intro">
        <h2>¿Qué puede ver cada gestor?</h2>
        <p>
            Cada gestor tiene un acceso por cartera. Elige <strong>Editar permisos</strong> para
            activarlo o quitarlo y decidir qué datos del deudor puede ver.
        </p>
    </div>

    @if(session('ok'))
        <div class="pg-flash">✓ {{ session('ok') }}</div>
    @endif

    @if($gestores->isEmpty())

        <div class="pg-empty">
            No hay usuarios con rol "gestor" todavía.
            <a href="{{ route('admin.usuarios.create') }}">Crear uno</a>
        </div>

    @else

        <div class="pg-card">
            <div class="pg-scroll">
                <table class="pg-table">
                    <thead>
                        <tr>
                            <th>Gestor</th>
                            <th>GENERAL</th>
                            <th>RAC</th>
                            <th>BBVA</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($gestores as $gestor)
                            <tr>
                                <td>
                                    <div class="pg-gestor-nombre">{{ $gestor->name }}</div>
                                    <div class="pg-gestor-correo">{{ $gestor->email }}</div>
                                    @unless($gestor->activo)
                                        <div class="pg-pill pg-pill-pausa" style="margin-top:8px">Usuario inactivo</div>
                                    @endunless
                                </td>

                                @foreach (['general', 'rac', 'bbva'] as $cartera)
                                    @php
                                        $acceso = ($accesos[$gestor->id] ?? collect())->firstWhere('cartera', $cartera);
                                        $totalColumnas = count(\App\Support\Carteras::columnasDisponibles($cartera));
                                        $seleccionadas = $acceso ? count($acceso->columnas_visibles ?? []) : 0;
                                    @endphp
                                    <td>
                                        @if($totalColumnas === 0)
                                            <div class="pg-nota">Esta cartera aún no tiene columnas definidas.</div>
                                        @else
                                            @if($acceso && $acceso->activo)
                                                <div class="pg-pill pg-pill-on">✓ Con acceso</div>
                                                <div class="pg-detalle">Ve {{ $seleccionadas }} de {{ $totalColumnas }} datos</div>
                                            @elseif($acceso)
                                                <div class="pg-pill pg-pill-pausa">⏸ Acceso pausado</div>
                                                <div class="pg-detalle">Tiene {{ $seleccionadas }} datos guardados</div>
                                            @else
                                                <div class="pg-pill pg-pill-off">Sin acceso</div>
                                                <div class="pg-detalle">No ha sido configurado</div>
                                            @endif

                                            <div>
                                                <a class="pg-btn" href="{{ route('crm.accesos.edit', [$gestor->id, $cartera]) }}">
                                                    Editar permisos
                                                </a>
                                            </div>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <p class="pg-leyenda">
            <strong>Con acceso:</strong> el gestor puede abrir la cartera y ve solo los datos marcados.<br>
            <strong>Acceso pausado:</strong> se conservan sus datos marcados, pero no puede entrar a la cartera.<br>
            <strong>Sin acceso:</strong> nunca se le ha dado permiso a esa cartera.
        </p>

    @endif

</div>
@endsection
