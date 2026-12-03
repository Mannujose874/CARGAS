@extends('layouts.crm')

@section('title', 'Permisos de gestor')
@section('page-title', 'Permisos · ' . $gestor->name . ' · ' . $nombreCartera)

@push('styles')
<style>
    .pe-wrap { max-width: 960px; margin: 0 auto; padding-bottom: 110px; }

    .pe-volver {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        margin-bottom: 16px;
        min-height: 44px;
        font-size: calc(15px * var(--z));
        font-weight: 700;
        color: #2563eb;
        text-decoration: none;
    }
    html[data-theme="oscuro"] .pe-volver { color: #93c5fd; }
    .pe-volver:hover { text-decoration: underline; }

    .pe-card {
        background: var(--crm-card-bg);
        border: 1px solid var(--crm-border);
        border-radius: 12px;
        padding: 22px;
        margin-bottom: 20px;
    }
    .pe-card h2 { font-size: calc(18px * var(--z)); font-weight: 700; color: var(--crm-text); margin-bottom: 4px; }
    .pe-ayuda { font-size: calc(15px * var(--z)); color: var(--crm-muted); line-height: 1.5; margin-bottom: 14px; }

    .pe-gestor { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; }
    .pe-gestor-nombre { font-size: calc(20px * var(--z)); font-weight: 700; color: var(--crm-text); }
    .pe-gestor-correo { font-size: calc(15px * var(--z)); color: var(--crm-muted); overflow-wrap: anywhere; }
    .pe-cartera {
        padding: 8px 18px;
        border-radius: 999px;
        background: #2563eb;
        color: #fff;
        font-weight: 800;
        font-size: calc(15px * var(--z));
        letter-spacing: 0.04em;
    }

    .crm-content label.pe-opcion,
    .crm-content label.pe-switch { margin-bottom: 0; }

    /* Interruptor de acceso */
    .pe-switch { display: flex; align-items: center; gap: 16px; cursor: pointer; min-height: 56px; }
    .pe-switch input { position: absolute; opacity: 0; width: 1px; height: 1px; }
    .pe-track {
        flex: none;
        width: 62px;
        height: 34px;
        border-radius: 999px;
        background: #a1a1aa;
        position: relative;
        transition: background 0.15s ease;
    }
    .pe-track::after {
        content: '';
        position: absolute;
        top: 4px; left: 4px;
        width: 26px; height: 26px;
        border-radius: 50%;
        background: #fff;
        transition: transform 0.15s ease;
    }
    .pe-switch input:checked + .pe-track { background: #16a34a; }
    .pe-switch input:checked + .pe-track::after { transform: translateX(28px); }
    .pe-switch input:focus-visible + .pe-track { outline: 3px solid #2563eb; outline-offset: 3px; }
    .pe-switch-titulo { font-size: calc(17px * var(--z)); font-weight: 700; color: var(--crm-text); }
    .pe-switch-estado { font-size: calc(15px * var(--z)); color: var(--crm-muted); }

    /* Barra de herramientas de columnas */
    .pe-barra { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; margin-bottom: 18px; }
    .pe-contador {
        margin-left: auto;
        font-size: calc(16px * var(--z));
        font-weight: 700;
        color: var(--crm-text);
    }
    .pe-mini {
        min-height: 44px;
        padding: 8px 16px;
        border-radius: 8px;
        border: 2px solid var(--crm-border);
        background: transparent;
        color: var(--crm-text);
        font-size: calc(15px * var(--z));
        font-weight: 700;
        cursor: pointer;
    }
    .pe-mini:hover { background: rgba(127, 127, 127, 0.15); }

    .pe-aviso {
        background: rgba(37, 99, 235, 0.1);
        border: 1px solid rgba(37, 99, 235, 0.35);
        border-radius: 10px;
        padding: 12px 16px;
        font-size: calc(15px * var(--z));
        color: var(--crm-text);
        line-height: 1.5;
        margin-bottom: 20px;
    }

    .pe-grupo { margin-bottom: 26px; }
    .pe-grupo-cab {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 10px;
        padding-bottom: 8px;
        border-bottom: 2px solid var(--crm-border);
    }
    .pe-grupo-titulo { font-size: calc(17px * var(--z)); font-weight: 800; color: var(--crm-text); }
    .pe-grupo-acciones { margin-left: auto; display: flex; gap: 8px; }
    .pe-link {
        min-height: 40px;
        padding: 4px 12px;
        border: none;
        background: transparent;
        color: #2563eb;
        font-size: calc(14px * var(--z));
        font-weight: 700;
        cursor: pointer;
        text-decoration: underline;
    }
    html[data-theme="oscuro"] .pe-link { color: #93c5fd; }

    .pe-columnas { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 10px; }

    .pe-opcion {
        display: flex;
        align-items: center;
        gap: 12px;
        min-height: 60px;
        padding: 10px 14px;
        border: 2px solid var(--crm-border);
        border-radius: 10px;
        cursor: pointer;
        background: transparent;
        transition: border-color 0.12s ease, background 0.12s ease;
    }
    .pe-opcion:hover { border-color: #60a5fa; }
    .pe-opcion input {
        flex: none;
        width: 26px;
        height: 26px;
        min-height: 0 !important;
        padding: 0 !important;
        accent-color: #2563eb;
        cursor: pointer;
    }
    .pe-opcion.marcada { border-color: #2563eb; background: rgba(37, 99, 235, 0.1); }
    .pe-opcion-nombre { display: block; font-size: calc(16px * var(--z)); font-weight: 700; color: var(--crm-text); line-height: 1.3; }
    .pe-opcion-codigo { display: block; font-size: calc(12px * var(--z)); color: var(--crm-muted); font-family: ui-monospace, Consolas, monospace; }

    .pe-vacio { padding: 24px; text-align: center; color: var(--crm-muted); font-size: calc(16px * var(--z)); }

    /* Barra fija de guardado */
    .pe-pie {
        position: sticky;
        bottom: 0;
        z-index: 5;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 12px;
        padding: 14px 20px;
        margin-top: 10px;
        background: var(--crm-topbar-bg);
        border: 1px solid var(--crm-border);
        border-radius: 12px;
        box-shadow: 0 -4px 18px rgba(0, 0, 0, 0.12);
    }
    .pe-guardar {
        min-height: 52px;
        padding: 10px 28px;
        border: none;
        border-radius: 10px;
        background: #2563eb;
        color: #fff;
        font-size: calc(17px * var(--z));
        font-weight: 800;
        cursor: pointer;
    }
    .pe-guardar:hover { background: #1d4ed8; }
    .pe-cancelar {
        display: inline-flex;
        align-items: center;
        min-height: 52px;
        padding: 10px 22px;
        border: 2px solid var(--crm-border);
        border-radius: 10px;
        color: var(--crm-text);
        font-size: calc(16px * var(--z));
        font-weight: 700;
        text-decoration: none;
    }
    .pe-cancelar:hover { background: rgba(127, 127, 127, 0.15); }
    .pe-pie-nota { margin-left: auto; font-size: calc(14px * var(--z)); color: var(--crm-muted); }
</style>
@endpush

@section('content')
@php
    $etiquetas = \App\Support\Carteras::etiquetas($cartera);
    $categorias = \App\Support\Carteras::categorias($cartera);

    // Agrupa solo las columnas disponibles; lo que no esté en ninguna categoría va a "Otras".
    $grupos = [];
    $usadas = [];
    foreach ($categorias as $cat) {
        $cols = array_values(array_intersect($cat['columnas'], $columnasDisponibles));
        if ($cols) {
            $grupos[] = ['titulo' => $cat['titulo'], 'icono' => $cat['icono'], 'columnas' => $cols];
            $usadas = array_merge($usadas, $cols);
        }
    }
    $otras = array_values(array_diff($columnasDisponibles, $usadas));
    if ($otras) {
        $grupos[] = ['titulo' => 'Otras', 'icono' => '📋', 'columnas' => $otras];
    }
@endphp

<div class="pe-wrap">

    <a class="pe-volver" href="{{ route('crm.accesos.index') }}">← Volver a permisos</a>

    <form method="POST" action="{{ route('crm.accesos.update', [$gestor->id, $cartera]) }}" id="formPermisos">
        @csrf
        @method('PUT')

        {{-- 1. Quién y qué cartera --}}
        <div class="pe-card">
            <div class="pe-gestor">
                <div>
                    <div class="pe-gestor-nombre">{{ $gestor->name }}</div>
                    <div class="pe-gestor-correo">{{ $gestor->email }}</div>
                </div>
                <div class="pe-cartera">Cartera {{ $nombreCartera }}</div>
            </div>
        </div>

        {{-- 2. Acceso --}}
        <div class="pe-card">
            <h2>1. Acceso a la cartera</h2>
            <p class="pe-ayuda">Si lo apagas, el gestor ya no podrá abrir esta cartera. Los datos que marques abajo se conservan.</p>

            <label class="pe-switch">
                <input type="checkbox" name="activo" value="1" id="chkActivo" {{ $activo ? 'checked' : '' }}>
                <span class="pe-track"></span>
                <span>
                    <span class="pe-switch-titulo">Acceso activo</span><br>
                    <span class="pe-switch-estado" id="txtActivo">{{ $activo ? 'El gestor puede entrar a esta cartera.' : 'El gestor NO puede entrar a esta cartera.' }}</span>
                </span>
            </label>
        </div>

        {{-- 3. Columnas --}}
        <div class="pe-card">
            <h2>2. Datos que puede ver</h2>
            <p class="pe-ayuda">Marca los datos del deudor que este gestor podrá consultar. Los que no marques no le aparecerán.</p>

            @if(empty($columnasDisponibles))

                <div class="pe-vacio">
                    Esta cartera aún no tiene columnas definidas, por eso no hay datos que elegir.
                </div>

            @else

                <div class="pe-aviso">
                    💡 Para que el gestor pueda <strong>buscar por nombre</strong>, deja marcado <strong>Deudor</strong>.
                </div>

                <div class="pe-barra">
                    <button type="button" class="pe-mini" id="btnTodas">Marcar todos</button>
                    <button type="button" class="pe-mini" id="btnNinguna">Quitar todos</button>
                    <div class="pe-contador" id="contador" aria-live="polite"></div>
                </div>

                @foreach ($grupos as $grupo)
                    <div class="pe-grupo" data-grupo>
                        <div class="pe-grupo-cab">
                            <span aria-hidden="true">{{ $grupo['icono'] }}</span>
                            <span class="pe-grupo-titulo">{{ $grupo['titulo'] }}</span>
                            <span class="pe-grupo-acciones">
                                <button type="button" class="pe-link" data-grupo-todas>Marcar grupo</button>
                                <button type="button" class="pe-link" data-grupo-ninguna>Quitar grupo</button>
                            </span>
                        </div>

                        <div class="pe-columnas">
                            @foreach ($grupo['columnas'] as $col)
                                <label class="pe-opcion {{ in_array($col, $columnasSeleccionadas) ? 'marcada' : '' }}">
                                    <input
                                        type="checkbox"
                                        name="columnas[]"
                                        value="{{ $col }}"
                                        {{ in_array($col, $columnasSeleccionadas) ? 'checked' : '' }}
                                    >
                                    <span>
                                        <span class="pe-opcion-nombre">{{ $etiquetas[$col] ?? $col }}</span>
                                        <span class="pe-opcion-codigo">{{ $col }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endforeach

            @endif
        </div>

        {{-- Barra fija --}}
        <div class="pe-pie">
            <button type="submit" class="pe-guardar">Guardar permisos</button>
            <a class="pe-cancelar" href="{{ route('crm.accesos.index') }}">Cancelar</a>
            <span class="pe-pie-nota">Los cambios se aplican al siguiente movimiento del gestor.</span>
        </div>
    </form>
</div>

<script>
(function () {
    const form = document.getElementById('formPermisos');
    const cajas = Array.from(form.querySelectorAll('input[name="columnas[]"]'));
    const contador = document.getElementById('contador');
    const chkActivo = document.getElementById('chkActivo');
    const txtActivo = document.getElementById('txtActivo');

    function refrescar() {
        cajas.forEach(function (c) { c.closest('.pe-opcion').classList.toggle('marcada', c.checked); });
        if (contador) {
            const n = cajas.filter(function (c) { return c.checked; }).length;
            contador.textContent = n + ' de ' + cajas.length + ' marcados';
        }
    }

    function marcar(lista, valor) {
        lista.forEach(function (c) { c.checked = valor; });
        refrescar();
    }

    cajas.forEach(function (c) { c.addEventListener('change', refrescar); });

    const btnTodas = document.getElementById('btnTodas');
    const btnNinguna = document.getElementById('btnNinguna');
    if (btnTodas) btnTodas.addEventListener('click', function () { marcar(cajas, true); });
    if (btnNinguna) btnNinguna.addEventListener('click', function () { marcar(cajas, false); });

    form.querySelectorAll('[data-grupo]').forEach(function (grupo) {
        const del = Array.from(grupo.querySelectorAll('input[name="columnas[]"]'));
        grupo.querySelector('[data-grupo-todas]').addEventListener('click', function () { marcar(del, true); });
        grupo.querySelector('[data-grupo-ninguna]').addEventListener('click', function () { marcar(del, false); });
    });

    chkActivo.addEventListener('change', function () {
        txtActivo.textContent = chkActivo.checked
            ? 'El gestor puede entrar a esta cartera.'
            : 'El gestor NO puede entrar a esta cartera.';
    });

    refrescar();
})();
</script>
@endsection
