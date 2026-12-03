@extends('layouts.app')

@section('title', 'Editar usuario')

@section('page-title', 'Usuarios')

@push('styles')
    @include('admin.usuarios._estilos')
@endpush

@section('content')

<div class="us-wrap-form">

    <a href="{{ route('admin.usuarios.index') }}" class="us-volver">← Volver a usuarios</a>

    <div class="us-card us-form-card">

        <h1>Editar usuario</h1>
        <p class="us-sub">Cambia los datos de <strong>{{ $user->name }}</strong>.</p>

        <form method="POST" action="{{ route('admin.usuarios.update', $user) }}">
            @csrf
            @method('PUT')

            @include('admin.usuarios._campos', ['usuario' => $user, 'editar' => true])

            <div class="us-botones">
                <button type="submit" class="us-btn us-btn-primario">Guardar cambios</button>
                <a href="{{ route('admin.usuarios.index') }}" class="us-btn us-btn-gris">Cancelar</a>
            </div>
        </form>

    </div>

</div>

@endsection
