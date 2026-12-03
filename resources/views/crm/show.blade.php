@extends('layouts.crm')

@section('title', 'Detalle ' . $nombreCartera)
@section('page-title', 'Consulta de subcrédito')

@section('content')
<div class="max-w-6xl mx-auto px-4 py-6">

    @if(session('ok'))
        <div class="mb-4 bg-green-50 border border-green-200 text-green-700 rounded-lg px-4 py-3 text-sm">
            {{ session('ok') }}
        </div>
    @endif

    {{-- ===== TARJETAS POR CATEGORÍA ===== --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
        @foreach ($categorias as $clave => $cat)
            @continue($clave === 'producto')
            @php
                $camposVisibles = array_intersect($cat['columnas'], $columnas);
            @endphp
            @if(count($camposVisibles))
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
                    <div class="flex items-center gap-2 px-5 py-3 border-b border-gray-100 bg-gray-50">
                        <span>{{ $cat['icono'] }}</span>
                        <h3 class="font-semibold text-gray-800 text-sm">{{ $cat['titulo'] }}</h3>
                    </div>
                    <div class="p-5 space-y-3">
                        @foreach ($camposVisibles as $col)
                            <div>
                                <div class="text-xs text-gray-500">{{ $etiquetas[$col] ?? $col }}</div>
                                <div class="text-sm font-medium text-gray-800">{{ $registro->$col ?? '—' }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        @endforeach
    </div>

    {{-- ===== PRODUCTO (info financiera) ===== --}}
    @php
        $camposProducto = array_intersect($categorias['producto']['columnas'] ?? [], $columnas);
    @endphp
    @if(count($camposProducto))
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden mb-6">
            <div class="flex items-center gap-2 px-5 py-3 border-b border-gray-100 bg-gray-50">
                <span>💳</span>
                <h3 class="font-semibold text-gray-800 text-sm">Producto</h3>
            </div>
            <div class="p-5 grid grid-cols-1 md:grid-cols-3 gap-4">
                @foreach ($camposProducto as $col)
                    <div>
                        <div class="text-xs text-gray-500">{{ $etiquetas[$col] ?? $col }}</div>
                        <div class="text-sm font-medium text-gray-800">{{ $registro->$col ?? '—' }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- ===== HISTORIAL DE COMENTARIOS ===== --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden mb-6">
        <div class="flex items-center justify-between px-5 py-3 border-b border-gray-100 bg-gray-50">
            <div class="flex items-center gap-2">
                <span>🗒️</span>
                <h3 class="font-semibold text-gray-800 text-sm">Historial de comentarios</h3>
            </div>
            <input
                type="text"
                id="filtroComentarios"
                placeholder="Filtrar comentarios..."
                class="border border-gray-300 rounded-lg px-3 py-1.5 text-sm w-56"
            >
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full text-sm" id="tablaComentarios">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="text-left px-5 py-2 font-semibold text-gray-600">Autor</th>
                        <th class="text-left px-5 py-2 font-semibold text-gray-600">Resultado</th>
                        <th class="text-left px-5 py-2 font-semibold text-gray-600">Teléfono</th>
                        <th class="text-left px-5 py-2 font-semibold text-gray-600">Comentario</th>
                        <th class="text-left px-5 py-2 font-semibold text-gray-600">Fecha</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($comentarios as $c)
                        <tr class="border-t border-gray-100 fila-comentario">
                            <td class="px-5 py-3 text-gray-800">{{ $c->autor->name }}</td>
                            <td class="px-5 py-3 text-gray-600">{{ $c->resultado ?? '—' }}</td>
                            <td class="px-5 py-3 text-gray-600">{{ $c->telefono ?? '—' }}</td>
                            <td class="px-5 py-3 text-gray-800">{{ $c->comentario }}</td>
                            <td class="px-5 py-3 text-gray-500 whitespace-nowrap">
                                {{ $c->created_at->diffForHumans() }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center text-gray-400">
                                Sin registros de comentarios por cargar
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- ===== NUEVO COMENTARIO ===== --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="flex items-center gap-2 px-5 py-3 border-b border-gray-100 bg-gray-50">
            <span>✍️</span>
            <h3 class="font-semibold text-gray-800 text-sm">Comentarios</h3>
        </div>

        <form method="POST" action="{{ route('crm.comentar', [$cartera, $registro->num_sub]) }}" class="p-5">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                <div>
                    <label class="block text-xs text-gray-500 mb-1">Resultado</label>
                    <select name="resultado" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                        <option value="">Selecciona una opción</option>
                        <option value="contacto_efectivo">Contacto efectivo</option>
                        <option value="no_contesto">No contestó</option>
                        <option value="numero_equivocado">Número equivocado</option>
                        <option value="promesa_pago">Promesa de pago</option>
                        <option value="buzon">Buzón de voz</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs text-gray-500 mb-1">Teléfono</label>
                    <input
                        type="text"
                        name="telefono"
                        placeholder="Teléfono"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm"
                    >
                </div>
            </div>

            <label class="block text-xs text-gray-500 mb-1">Comentario</label>
            <textarea
                name="comentario"
                rows="4"
                required
                minlength="25"
                placeholder="Escribe un comentario con al menos 25 caracteres"
                class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm"
            ></textarea>
            @error('comentario')
                <div class="text-red-600 text-xs mt-1">{{ $message }}</div>
            @enderror

            <div class="mt-4">
                <button class="px-6 py-2.5 rounded-lg bg-slate-600 text-white text-sm font-medium hover:bg-slate-700 transition">
                    Guardar
                </button>
            </div>
        </form>
    </div>

</div>

<script>
    // Filtro simple del lado del cliente para la tabla de comentarios
    document.getElementById('filtroComentarios').addEventListener('input', function (e) {
        const texto = e.target.value.toLowerCase();
        document.querySelectorAll('#tablaComentarios .fila-comentario').forEach(function (fila) {
            fila.style.display = fila.textContent.toLowerCase().includes(texto) ? '' : 'none';
        });
    });
</script>
@endsection