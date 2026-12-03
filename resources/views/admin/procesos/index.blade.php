@extends('layouts.app')

@section('title', 'Procesos')
@section('page-title', 'Procesos')

@push('styles')
    @include('admin.usuarios._estilos')
    <style>
        .pr-resumen {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }
        .pr-dato {
            background: #fff;
            border: 1px solid #cbd5e1;
            border-radius: 14px;
            padding: 18px 20px;
        }
        .pr-dato-num { font-size: 38px; font-weight: 800; line-height: 1.1; color: #0f172a; }
        .pr-dato-tit { font-size: 16px; font-weight: 700; color: #334155; margin-top: 4px; }
        .pr-dato-nota { font-size: 14px; color: #475569; margin-top: 4px; line-height: 1.4; }
        .pr-dato.alerta { border-color: #fca5a5; background: #fef2f2; }
        .pr-dato.alerta .pr-dato-num { color: #b91c1c; }
        .pr-dato.activo { border-color: #93c5fd; background: #eff6ff; }
        .pr-dato.activo .pr-dato-num { color: #1d4ed8; }

        .pr-seccion { margin-bottom: 28px; }
        .pr-seccion-cab {
            display: flex; flex-wrap: wrap; align-items: baseline; justify-content: space-between;
            gap: 8px; padding: 18px 20px; border-bottom: 1px solid #e2e8f0;
        }
        .pr-seccion-cab h2 { font-size: 21px; font-weight: 800; color: #0f172a; margin: 0; }
        .pr-seccion-cab span { font-size: 15px; color: #475569; }

        .pr-barra { width: 150px; height: 12px; background: #e2e8f0; border-radius: 999px; overflow: hidden; }
        .pr-barra > div { height: 100%; background: #2563eb; border-radius: 999px; }
        .pr-barra.ok > div { background: #16a34a; }
        .pr-barra.mal > div { background: #dc2626; }
        .pr-prog-txt { font-size: 14px; color: #334155; margin-top: 4px; }

        .pr-modo-reemplazar { background: #fef3c7; color: #92400e; }
        .pr-modo-agregar { background: #dbeafe; color: #1e40af; }
        .pr-est-ok { background: #dcfce7; color: #166534; }
        .pr-est-err { background: #fee2e2; color: #991b1b; }
        .pr-est-cola { background: #e2e8f0; color: #334155; }
        .pr-est-proc { background: #dbeafe; color: #1e40af; }
        .pr-est-stop { background: #fef3c7; color: #92400e; }

        .pr-error-fila td { background: #fef2f2 !important; color: #991b1b; font-size: 15px !important; overflow-wrap: anywhere; }
        .pr-lote { font-family: ui-monospace, Consolas, monospace; font-size: 15px; color: #475569; }
        .pr-chico { font-size: 15px; color: #475569; }
        .pr-exc { font-size: 15px; color: #334155; overflow-wrap: anywhere; max-width: 420px; }
        .pr-resp { padding: 20px; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 18px; }
        .pr-resp p { font-size: 17px; color: #334155; line-height: 1.55; max-width: 720px; margin: 0; }
        .pr-resp strong { color: #0f172a; }
        .pr-resp .us-btn:disabled { opacity: 0.5; cursor: not-allowed; }
        .pr-aviso-prueba {
            background: #fef3c7; border: 2px solid #f59e0b; color: #78350f;
            border-radius: 10px; padding: 14px 18px; margin-bottom: 22px;
            font-size: 17px; line-height: 1.5; font-weight: 700;
        }
        .pr-cancelar { margin-top: 8px; }
        .pr-cancelar .us-btn { min-height: 38px; padding: 4px 12px; font-size: 14px; }
        .pr-aviso-info {
            background: #eff6ff; border: 1px solid #93c5fd; color: #1e3a8a;
            border-radius: 10px; padding: 14px 18px; margin-bottom: 22px;
            font-size: 17px; line-height: 1.5; font-weight: 600;
        }
    </style>
@endpush

@section('content')
@php
    $etiquetasEstado = [
        'en_cola' => 'En cola',
        'preparando' => 'Preparando',
        'limpiando_bd' => 'Preparando tabla',
        'higienizando' => 'Leyendo archivo',
        'insertando' => 'Cargando datos',
        'validando' => 'Validando',
        'completado' => 'Completada',
        'error' => 'Con error',
        'cancelada' => 'Cancelada',
    ];

    $enCurso = $cargasRecientes->filter(fn ($c) => !$c->terminado && $c->updated_at && $c->updated_at->gte(now()->subMinutes(30)))->count();
    $conError = $cargasRecientes->where('estado', 'error')->count();
@endphp

<div class="us-wrap" style="max-width:1250px">

    @if(session('status'))
        <div class="us-aviso us-aviso-ok">✓ <span>{{ session('status') }}</span></div>
    @endif

    @if(session('error'))
        <div class="us-aviso us-aviso-err">⚠ <span>{{ session('error') }}</span></div>
    @endif

    @unless($esProduccion)
        <div class="pr-aviso-prueba">
            🧪 MODO PRUEBA: las cargas se están enviando a la tabla <strong>{{ $tablaDestino }}</strong>,
            no a la cartera real. Para volver a producción quita <code>CARGA_GENERAL_TABLA</code> del archivo .env.
        </div>
    @endunless

    <div class="us-cab">
        <div>
            <h1>Procesos</h1>
            <p>Seguimiento de las cargas de cartera y de los trabajos en cola.</p>
        </div>
    </div>

    {{-- ===================== RESUMEN ===================== --}}
    <div class="pr-resumen">
        <div class="pr-dato {{ $enCurso > 0 ? 'activo' : '' }}">
            <div class="pr-dato-num">{{ $enCurso }}</div>
            <div class="pr-dato-tit">Cargas en curso</div>
            <div class="pr-dato-nota">{{ $enCurso > 0 ? 'Esta página se actualiza sola.' : 'No hay cargas corriendo.' }}</div>
        </div>

        <div class="pr-dato">
            <div class="pr-dato-num">{{ $jobsPendientes }}</div>
            <div class="pr-dato-tit">Esperando en cola</div>
            <div class="pr-dato-nota">Trabajos que aún no toma el worker.</div>
        </div>

        <div class="pr-dato {{ $conError > 0 ? 'alerta' : '' }}">
            <div class="pr-dato-num">{{ $conError }}</div>
            <div class="pr-dato-tit">Cargas con error</div>
            <div class="pr-dato-nota">Entre las últimas 20.</div>
        </div>

        <div class="pr-dato {{ $jobsFallidos->count() > 0 ? 'alerta' : '' }}">
            <div class="pr-dato-num">{{ $jobsFallidos->count() }}</div>
            <div class="pr-dato-tit">Trabajos fallidos</div>
            <div class="pr-dato-nota">Se pueden reintentar o eliminar abajo.</div>
        </div>
    </div>

    @if($jobsPendientes > 0 && $enCurso === 0)
        <div class="pr-aviso-info">
            ℹ Hay trabajos esperando y ninguna carga avanza. Revisa que la ventana <strong>BUJIC Worker</strong> esté abierta
            (en el servidor, que <strong>queue.bat</strong> esté corriendo).
        </div>
    @endif

    {{-- ===================== RESPALDO ===================== --}}
    <div class="us-card pr-seccion">
        <div class="pr-seccion-cab">
            <h2>Versión anterior de la cartera</h2>
            <span>Tabla en uso: <strong>{{ $tablaDestino }}</strong></span>
        </div>

        <div class="pr-resp">
            @if($respaldo)
                <p>
                    Se guarda automáticamente la cartera que estaba activa antes de la última carga en modo <strong>Reemplazar</strong>:
                    <strong>{{ number_format($respaldo['registros']) }} registros</strong>
                    @if($respaldo['cargada'])
                        (cargados el {{ \Illuminate\Support\Carbon::parse($respaldo['cargada'])->format('d/m/Y H:i') }})
                    @endif.
                    Si la última carga fue un error, puedes volver a esa versión. Al restaurar, la versión actual queda guardada
                    como respaldo, así que se puede deshacer volviendo a restaurar.
                </p>

                <form action="{{ route('admin.procesos.restaurar') }}" method="POST"
                      onsubmit="return confirm('¿Restaurar la versión anterior de la cartera?\n\nLos gestores verán de inmediato los datos de esa versión. La versión actual quedará guardada como respaldo.');">
                    @csrf
                    <button type="submit" class="us-btn us-btn-peligro" {{ $hayCargaEnCurso ? 'disabled' : '' }}
                            title="{{ $hayCargaEnCurso ? 'Hay una carga en curso' : '' }}">
                        ↩ Restaurar versión anterior
                    </button>
                </form>
            @else
                <p>
                    Todavía no hay una versión anterior guardada. Se crea sola la próxima vez que hagas una carga en modo
                    <strong>Reemplazar</strong>.
                </p>
            @endif
        </div>
    </div>

    {{-- ===================== RESPALDO RAC ===================== --}}
    <div class="us-card pr-seccion">
        <div class="pr-seccion-cab">
            <h2>Versión anterior de RAC</h2>
            <span>Tabla: <strong>{{ $tablaRac }}</strong> · Base: <strong>{{ implode(' + ', $conexionesRac) }}</strong></span>
        </div>

        <div class="pr-resp">
            @if($respaldoRac)
                <p>
                    Cartera RAC anterior a la última carga en modo <strong>Reemplazar</strong>:
                    <strong>{{ number_format($respaldoRac['registros']) }} registros</strong>
                    @if($respaldoRac['cargada'])
                        (cargados el {{ \Illuminate\Support\Carbon::parse($respaldoRac['cargada'])->format('d/m/Y H:i') }})
                    @endif.
                    Al restaurar, la versión actual queda guardada como respaldo, así que se puede deshacer.
                </p>

                <form action="{{ route('admin.procesos.restaurar-rac') }}" method="POST"
                      onsubmit="return confirm('¿Restaurar la versión anterior de RAC?\n\nLa versión actual quedará guardada como respaldo.');">
                    @csrf
                    <button type="submit" class="us-btn us-btn-peligro" {{ $hayCargaEnCurso ? 'disabled' : '' }}
                            title="{{ $hayCargaEnCurso ? 'Hay una carga en curso' : '' }}">
                        ↩ Restaurar versión anterior de RAC
                    </button>
                </form>
            @else
                <p>
                    Todavía no hay una versión anterior de RAC. Se crea sola la próxima vez que hagas una carga RAC en modo
                    <strong>Reemplazar</strong>.
                </p>
            @endif
        </div>
    </div>

    {{-- ===================== SANITIZAR ===================== --}}
    <div class="us-card pr-seccion">
        <div class="pr-seccion-cab">
            <h2>Sanitizar tablas</h2>
            <span>Se aplica en las bases donde se cargó la cartera</span>
        </div>

        <div class="pr-resp">
            <p>
                Úsalo después de cargar los datos. Desactiva el modo seguro y ejecuta
                <strong>SanitizarTabla</strong> de la cartera elegida. Puede tardar unos minutos:
                no cierres la página hasta que aparezca el resultado.
            </p>

            <div style="display:flex;flex-wrap:wrap;gap:12px">
                @foreach(['general' => 'GENERAL', 'rac' => 'RAC', 'bbva' => 'BBVA'] as $clave => $texto)
                    <form action="{{ route('admin.procesos.sanitizar', $clave) }}" method="POST"
                          onsubmit="if(!confirm('¿Sanitizar la tabla de {{ $texto }}?\n\nSe ejecuta SanitizarTabla y modifica los datos de la cartera.')) return false; this.querySelector('button').disabled = true; this.querySelector('button').textContent = 'Sanitizando…';">
                        @csrf
                        <button type="submit" class="us-btn us-btn-linea" {{ $hayCargaEnCurso ? 'disabled' : '' }}
                                title="{{ $hayCargaEnCurso ? 'Hay una carga en curso' : '' }}">
                            🧹 Sanitizar {{ $texto }}
                        </button>
                    </form>
                @endforeach
            </div>
        </div>
    </div>

    {{-- ===================== CARGAS ===================== --}}
    <div class="us-card pr-seccion">
        <div class="pr-seccion-cab">
            <h2>Cargas recientes</h2>
            <span>Últimas 20</span>
        </div>

        <div class="us-scroll">
            <table class="us-tabla" style="min-width:980px">
                <thead>
                    <tr>
                        <th>Lote</th>
                        <th>Cartera</th>
                        <th>Modo</th>
                        <th>Estado</th>
                        <th>Avance</th>
                        <th>Usuario</th>
                        <th>Actualizado</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($cargasRecientes as $carga)
                        @php
                            $detenida = !$carga->terminado && $carga->updated_at && $carga->updated_at->lt(now()->subMinutes(30));
                            $est = $carga->estado;
                            if ($detenida) {
                                $clase = 'pr-est-stop';
                                $texto = 'Posiblemente detenida';
                            } else {
                                $clase = match (true) {
                                    $est === 'completado' => 'pr-est-ok',
                                    $est === 'error' => 'pr-est-err',
                                    $est === 'cancelada' => 'pr-est-stop',
                                    $est === 'en_cola' => 'pr-est-cola',
                                    default => 'pr-est-proc',
                                };
                                $texto = $etiquetasEstado[$est] ?? ($est ?: '—');
                            }
                            $total = (int) $carga->total;
                            $pct = $total > 0 ? min(100, round(($carga->procesados / $total) * 100)) : ($est === 'completado' ? 100 : 0);
                            $claseBarra = $est === 'completado' ? 'ok' : ($est === 'error' ? 'mal' : '');
                        @endphp
                        <tr>
                            <td class="pr-lote">{{ Str::limit($carga->lote_id, 8, '') }}</td>
                            <td><strong>{{ strtoupper($carga->cartera) }}</strong></td>
                            <td>
                                <span class="us-badge {{ $carga->modo === 'agregar' ? 'pr-modo-agregar' : 'pr-modo-reemplazar' }}">
                                    {{ match ($carga->modo) { 'reemplazar' => 'Reemplazar', 'subcartera' => 'Limpio', 'total' => 'Admin (toda)', 'sanitizar' => 'Sanitizar', default => 'Agregar' } }}
                                </span>
                            </td>
                            <td>
                                <span class="us-badge {{ $clase }}">{{ $texto }}</span>
                                @unless($carga->terminado)
                                    <form class="pr-cancelar" action="{{ route('admin.procesos.cancelar', $carga->lote_id) }}" method="POST"
                                          onsubmit="return confirm('¿Cancelar esta carga? La cartera actual no se modifica.');">
                                        @csrf
                                        <button type="submit" class="us-btn us-btn-peligro">Cancelar carga</button>
                                    </form>
                                @endunless
                            </td>
                            <td>
                                <div class="pr-barra {{ $claseBarra }}"><div style="width: {{ $pct }}%"></div></div>
                                <div class="pr-prog-txt">
                                    {{ number_format($carga->procesados) }} de {{ $total ? number_format($total) : '?' }}
                                    · {{ number_format($carga->insertados) }} cargados
                                </div>
                            </td>
                            <td>{{ $carga->usuario->name ?? '—' }}</td>
                            <td class="pr-chico">{{ $carga->updated_at?->diffForHumans() }}</td>
                        </tr>
                        @if($carga->estado === 'error' && $carga->error)
                            <tr class="pr-error-fila">
                                <td colspan="7"><strong>Error:</strong> {{ $carga->error }}</td>
                            </tr>
                        @endif
                    @empty
                        <tr>
                            <td colspan="7"><div class="us-vacio">Todavía no hay cargas registradas.</div></td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- ===================== FALLIDOS ===================== --}}
    <div class="us-card pr-seccion">
        <div class="pr-seccion-cab">
            <h2>Trabajos fallidos</h2>
            <span>Pendientes en cola: <strong>{{ $jobsPendientes }}</strong></span>
        </div>

        <div class="us-scroll">
            <table class="us-tabla" style="min-width:900px">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Cola</th>
                        <th>Falló</th>
                        <th>Motivo</th>
                        <th style="text-align:right">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($jobsFallidos as $job)
                        <tr>
                            <td class="pr-lote">{{ Str::limit($job->uuid, 8, '') }}</td>
                            <td>{{ $job->queue }}</td>
                            <td class="pr-chico">{{ $job->failed_at }}</td>
                            <td class="pr-exc" title="{{ $job->exception }}">{{ Str::limit($job->exception, 160) }}</td>
                            <td>
                                <div class="us-acciones">
                                    <form action="{{ route('admin.procesos.reintentar', $job->uuid) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="us-btn us-btn-linea">Reintentar</button>
                                    </form>
                                    <form action="{{ route('admin.procesos.olvidar', $job->uuid) }}" method="POST"
                                          onsubmit="return confirm('¿Eliminar este trabajo fallido?');">
                                        @csrf
                                        <button type="submit" class="us-btn us-btn-peligro">Eliminar</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5"><div class="us-vacio">✓ No hay trabajos fallidos.</div></td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>

@if($enCurso > 0)
<script>
    // Mientras haya una carga corriendo, la página se actualiza sola cada 10 s
    setTimeout(function () { window.location.reload(); }, 10000);
</script>
@endif

@endsection
