@extends('layouts.app')

@section('title', 'Crear usuario')

@section('page-title', 'Usuarios')

@push('styles')
    @include('admin.usuarios._estilos')
@endpush

@section('content')

<div class="us-wrap-form">

    <a href="{{ route('admin.usuarios.index') }}" class="us-volver">← Volver a usuarios</a>

    <div class="us-card us-form-card">

        <h1>Crear usuario</h1>
        <p class="us-sub">Registra una nueva cuenta con acceso a Bujic Cargas.</p>

        <form method="POST" action="{{ route('admin.usuarios.store') }}">
            @csrf

            @include('admin.usuarios._campos', ['usuario' => null, 'editar' => false])

            <div class="us-botones">
                <button type="submit" class="us-btn us-btn-primario">Crear usuario</button>
                <a href="{{ route('admin.usuarios.index') }}" class="us-btn us-btn-gris">Cancelar</a>
            </div>
        </form>

    </div>

</div>

@endsection
