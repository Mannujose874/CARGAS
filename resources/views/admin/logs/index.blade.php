@extends('layouts.app')

@section('title', 'Logs')
@section('page-title', 'Logs')

@push('styles')
    @include('admin.usuarios._estilos')
    <style>
        .lg-seccion { margin-bottom: 28px; }
        .lg-seccion-cab {
            display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
            gap: 12px; padding: 18px 20px; border-bottom: 1px solid #e2e8f0;
        }
        .lg-seccion-cab h2 { font-size: 21px; font-weight: 800; color: #0f172a; margin: 0; }
        .lg-seccion-cab p { font-size: 15px; color: #475569; margin: 2px 0 0; }
        .lg-herr { display: flex; flex-wrap: wrap; gap: 10px; }
        .lg-herr .us-btn { min-height: 44px; padding: 8px 16px; font-size: 16px; }

        .lg-modo-reemplazar { background: #fef3c7; color: #92400e; }
        .lg-modo-agregar { background: #dbeafe; color: #1e40af; }
        .lg-est-ok { background: #dcfce7; color: #166534; }
        .lg-est-err { background: #fee2e2; color: #991b1b; }
        .lg-est-otro { background: #e2e8f0; color: #334155; }
        .lg-chico { font-size: 15px; color: #475569; }

        .lg-log {
            background: #0f172a;
            color: #e2e8f0;
            font-family: ui-monospace, Consolas, 'Courier New', monospace;
            font-size: 15px;
            line-height: 1.6;
            padding: 16px 18px;
            max-height: 560px;
            overflow: auto;
        }
        .lg-linea { white-space: pre-wrap; overflow-wrap: anywhere; padding: 1px 0; }
        .lg-linea.error { color: #fca5a5; font-weight: 700; }
        .lg-linea.aviso { color: #fcd34d; }
        .lg-linea.traza { color: #94a3b8; }
        .lg-leyenda { padding: 12px 20px; border-top: 1px solid #e2e8f0; font-size: 15px; color: #475569; }
    </style>
@endpush

@section('content')
<div class="us-wrap" style="max-width:1250px">

    <div class="us-cab">
        <div>
            <h1>Logs</h1>
            <p>Historial de cargas y registro de errores del sistema.</p>
        </div>
    </div>

    {{-- ===================== HISTORIAL ===================== --}}
    <div class="us-card lg-seccion">
        <div class="lg-seccion-cab">
            <div>
                <h2>Historial de cargas</h2>
                <p>Todas las cargas hechas desde el sistema, la más reciente primero.</p>
            </div>
        </div>

        <div class="us-scroll">
            <table class="us-tabla" style="min-width:860px">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Cartera</th>
                        <th>Modo</th>
                        <th>Estado</th>
                        <th>Procesados</th>
                        <th>Cargados</th>
                        <th>Usuario</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($historial as $carga)
                        @php
                            $est = $carga->estado;
                            $clase = $est === 'completado' ? 'lg-est-ok' : ($est === 'error' ? 'lg-est-err' : 'lg-est-otro');
                            $texto = match ($est) {
                                'completado' => 'Completada',
                                'error' => 'Con error',
                                'en_cola' => 'En cola',
                                null, '' => '—',
                                default => ucfirst(str_replace('_', ' ', $est)),
                            };
                        @endphp
                        <tr>
                            <td class="lg-chico">{{ $carga->created_at?->format('d/m/Y H:i') }}</td>
                            <td><strong>{{ strtoupper($carga->cartera) }}</strong></td>
                            <td>
                                <span class="us-badge {{ $carga->modo === 'agregar' ? 'lg-modo-agregar' : 'lg-modo-reemplazar' }}">
                                    {{ match ($carga->modo) { 'reemplazar' => 'Reemplazar', 'subcartera' => 'Limpio', 'total' => 'Admin (toda)', 'sanitizar' => 'Sanitizar', default => 'Agregar' } }}
                                </span>
                            </td>
                            <td><span class="us-badge {{ $clase }}">{{ $texto }}</span></td>
                            <td>{{ number_format($carga->procesados) }}</td>
                            <td>{{ number_format($carga->insertados) }}</td>
                            <td>{{ $carga->usuario->name ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7"><div class="us-vacio">Todavía no hay historial de cargas.</div></td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($historial->hasPages())
            <div class="us-pie">{{ $historial->links() }}</div>
        @endif
    </div>

    {{-- ===================== LARAVEL.LOG ===================== --}}
    <div class="us-card lg-seccion">
        <div class="lg-seccion-cab">
            <div>
                <h2>Registro del sistema (laravel.log)</h2>
                <p>Últimas líneas. Lo más reciente está al final.</p>
            </div>

            <div class="lg-herr">
                <button type="button" class="us-btn us-btn-gris" id="btnSoloErrores">Solo errores</button>
                <button type="button" class="us-btn us-btn-gris" id="btnAbajo">Ir al final</button>
                <button type="button" class="us-btn us-btn-linea" id="btnCopiar">Copiar</button>
            </div>
        </div>

        <div class="lg-log" id="visorLog" tabindex="0" aria-label="Registro del sistema"></div>

        <div class="lg-leyenda">
            <span style="color:#b91c1c;font-weight:700">Rojo</span> = errores ·
            <span style="color:#b45309;font-weight:700">Amarillo</span> = avisos ·
            gris = detalle técnico
        </div>

    </div>

</div>

<script>
(function () {
    var texto = {{ \Illuminate\Support\Js::from($logTexto) }};
    var visor = document.getElementById('visorLog');
    var soloErrores = false;
    var lineas = texto.split('\n');

    function clase(l) {
        if (/\.(ERROR|CRITICAL|ALERT|EMERGENCY):/.test(l)) return 'error';
        if (/\.WARNING:/.test(l)) return 'aviso';
        if (/^\s*#\d+|^\[stacktrace\]|^"\}/.test(l)) return 'traza';
        return '';
    }

    function pintar() {
        visor.textContent = '';
        var frag = document.createDocumentFragment();
        lineas.forEach(function (l) {
            var c = clase(l);
            if (soloErrores && c !== 'error') return;
            var d = document.createElement('div');
            d.className = 'lg-linea' + (c ? ' ' + c : '');
            d.textContent = l === '' ? ' ' : l;
            frag.appendChild(d);
        });
        if (!frag.childNodes.length) {
            var vacio = document.createElement('div');
            vacio.className = 'lg-linea';
            vacio.textContent = 'No hay errores en las últimas líneas.';
            frag.appendChild(vacio);
        }
        visor.appendChild(frag);
        visor.scrollTop = visor.scrollHeight;
    }

    document.getElementById('btnSoloErrores').addEventListener('click', function () {
        soloErrores = !soloErrores;
        this.textContent = soloErrores ? 'Ver todo' : 'Solo errores';
        pintar();
    });

    document.getElementById('btnAbajo').addEventListener('click', function () {
        visor.scrollTop = visor.scrollHeight;
    });

    document.getElementById('btnCopiar').addEventListener('click', function () {
        var boton = this;
        var listo = function () {
            boton.textContent = '¡Copiado!';
            setTimeout(function () { boton.textContent = 'Copiar'; }, 2000);
        };
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(texto).then(listo);
        } else {
            var t = document.createElement('textarea');
            t.value = texto;
            document.body.appendChild(t);
            t.select();
            document.execCommand('copy');
            document.body.removeChild(t);
            listo();
        }
    });

    pintar();
})();
</script>

@endsection
