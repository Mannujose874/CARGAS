@extends('layouts.app')

@section('title', 'Sesiones')
@section('page-title', 'Sesiones')

@push('styles')
    @include('admin.usuarios._estilos')
    <style>
        .se-ok { background: #dcfce7; color: #166534; }
        .se-mal { background: #fee2e2; color: #991b1b; }
        .se-otro { background: #e2e8f0; color: #334155; }
        .se-filtros { display: flex; flex-wrap: wrap; gap: 10px; padding: 18px 20px; border-bottom: 1px solid #e2e8f0; }
        .se-filtros .us-input { min-height: 44px; max-width: 280px; }
    </style>
@endpush

@section('content')
<div class="us-wrap" style="max-width:1250px">

    <div class="us-cab">
        <div>
            <h1 style="font-size:26px;font-weight:800;margin:0">Registro de accesos</h1>
            <p style="color:#475569;margin:4px 0 0;font-size:16px">Quién entró, cuándo y desde qué IP, incluyendo los intentos fallidos.</p>
        </div>
    </div>

    <div class="us-card">

        @if(!$existe)
            <div class="us-vacio">Falta crear la tabla del registro. Corre <strong>php artisan migrate</strong>.</div>
        @else
            <form method="GET" class="se-filtros">
                <input type="text" name="q" value="{{ request('q') }}" class="us-input" placeholder="Correo o IP">
                <select name="evento" class="us-input">
                    <option value="">Todos los eventos</option>
                    @foreach($etiquetas as $clave => $texto)
                        <option value="{{ $clave }}" @selected(request('evento') === $clave)>{{ $texto }}</option>
                    @endforeach
                </select>
                <button type="submit" class="us-btn us-btn-primario">Filtrar</button>
                <a href="{{ route('admin.sesiones.index') }}" class="us-btn us-btn-gris">Limpiar</a>
            </form>

            <div class="us-scroll">
                <table class="us-tabla" style="min-width:820px">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Correo</th>
                            <th>Evento</th>
                            <th>IP</th>
                            <th>Navegador</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($registros as $r)
                            @php
                                $clase = match($r->evento) {
                                    'login_ok' => 'se-ok',
                                    'login_fallido', 'bloqueado', 'desactivado' => 'se-mal',
                                    default => 'se-otro',
                                };
                            @endphp
                            <tr>
                                <td>{{ $r->created_at?->format('d/m/Y H:i:s') }}</td>
                                <td>{{ $r->email ?? '—' }}</td>
                                <td><span class="us-badge {{ $clase }}">{{ $etiquetas[$r->evento] ?? $r->evento }}</span></td>
                                <td>{{ $r->ip ?? '—' }}</td>
                                <td style="max-width:340px;overflow-wrap:anywhere;font-size:14px;color:#475569">{{ $r->navegador ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5"><div class="us-vacio">Todavía no hay accesos registrados.</div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($registros && $registros->hasPages())
                <div class="us-pie">{{ $registros->links() }}</div>
            @endif
        @endif

    </div>
</div>
@endsection
