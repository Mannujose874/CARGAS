@extends('layouts.app')

@section('title', 'Usuarios')

@section('page-title', 'Usuarios')

@push('styles')
    @include('admin.usuarios._estilos')
@endpush

@section('content')

<div class="us-wrap">

    @if(session('success'))
        <div class="us-aviso us-aviso-ok">✓ <span>{{ session('success') }}</span></div>
    @endif

    @if(session('error'))
        <div class="us-aviso us-aviso-err">⚠ <span>{{ session('error') }}</span></div>
    @endif

    <div class="us-cab">
        <div>
            <h1>Usuarios</h1>
            <p>Cuentas de administradores, sistemas y gestores.</p>
        </div>

        <a href="{{ route('admin.usuarios.create') }}" class="us-btn us-btn-primario">
            + Crear usuario
        </a>
    </div>

    <div class="us-card">

        <div class="us-scroll">
            <table class="us-tabla">
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Correo</th>
                        <th>Rol</th>
                        <th>Estado</th>
                        <th style="text-align:right">Acciones</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($usuarios as $usuario)
                        <tr class="{{ $usuario->activo ? '' : 'us-inactivo' }}">

                            <td>
                                <div class="us-persona">
                                    <div class="us-avatar" aria-hidden="true">
                                        {{ mb_strtoupper(mb_substr($usuario->name, 0, 1)) }}
                                    </div>
                                    <div>
                                        <div class="us-nombre">{{ $usuario->name }}</div>
                                        @if($usuario->id === auth()->id())
                                            <div class="us-tu">Esta es tu cuenta</div>
                                        @endif
                                    </div>
                                </div>
                            </td>

                            <td class="us-correo">{{ $usuario->email }}</td>

                            <td>
                                @if($usuario->role === 'admin')
                                    <span class="us-badge us-rol-admin">Administrador</span>
                                @elseif($usuario->role === 'sistemas')
                                    <span class="us-badge us-rol-sistemas">Sistemas</span>
                                @else
                                    <span class="us-badge us-rol-gestor">Gestor</span>
                                @endif
                            </td>

                            <td>
                                @if($usuario->activo)
                                    <span class="us-badge us-est-on">● Activo</span>
                                @else
                                    <span class="us-badge us-est-off">○ Inactivo</span>
                                @endif
                            </td>

                            <td>
                                <div class="us-acciones">

                                    <a href="{{ route('admin.usuarios.edit', $usuario) }}"
                                       class="us-btn us-btn-linea">
                                        Editar
                                    </a>

                                    @if($usuario->id !== auth()->id())
                                        <form
                                            action="{{ route('admin.usuarios.toggle', $usuario) }}"
                                            method="POST"
                                            onsubmit="return confirm('{{ $usuario->activo ? '¿Desactivar' : '¿Activar' }} a {{ addslashes($usuario->name) }}?');"
                                        >
                                            @csrf
                                            @method('PATCH')

                                            <button type="submit"
                                                    class="us-btn {{ $usuario->activo ? 'us-btn-peligro' : 'us-btn-ok' }}">
                                                {{ $usuario->activo ? 'Desactivar' : 'Activar' }}
                                            </button>
                                        </form>
                                    @endif

                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <div class="us-vacio">No hay usuarios registrados todavía.</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($usuarios->hasPages())
            <div class="us-pie">
                {{ $usuarios->links() }}
            </div>
        @endif

    </div>

</div>

@endsection
