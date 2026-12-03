@extends('layouts.crm')

@section('title', 'Consulta · ' . $nombreCartera)
@section('page-title', 'Consulta de subcrédito · ' . $nombreCartera)

@section('content')
<div class="crm-grid">

    {{-- ===== PANEL DE BÚSQUEDA ===== --}}
    <div>
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5">
            <div class="text-center mb-3">
                <h2 class="font-semibold text-gray-800 text-sm">CONSULTA DE SUBCRÉDITO</h2>
                <p class="text-xs text-gray-500">Busca la información del deudor</p>
            </div>
            <hr class="my-3 border-gray-100">

            <label class="block text-xs text-gray-500 mb-1">Selecciona una opción de consulta</label>
            <select id="tipoConsulta" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                <option value="" selected disabled>Selecciona una opción</option>
                <option value="CS">Consulta por subcrédito</option>
                <option value="CN">Consulta por nombre</option>
            </select>

            <form id="formSubcredito" class="hidden mt-4">
                <label class="block text-xs text-gray-500 mb-1">Consulta por subcrédito</label>
                <div class="flex gap-2">
                    <input type="text" id="valorSubcredito" placeholder="Número de subcrédito"
                           class="flex-1 border border-gray-300 rounded-lg px-3 py-2 text-sm">
                    <button class="px-4 py-2 rounded-lg bg-blue-600 text-white text-sm font-medium">🔍</button>
                </div>
            </form>

            <form id="formNombre" class="hidden mt-4">
                <label class="block text-xs text-gray-500 mb-1">Consulta por nombre</label>
                <div class="flex gap-2">
                    <input type="text" id="valorNombre" placeholder="Nombre del deudor"
                           class="flex-1 border border-gray-300 rounded-lg px-3 py-2 text-sm">
                    <button class="px-4 py-2 rounded-lg bg-blue-600 text-white text-sm font-medium">🔍</button>
                </div>
            </form>

            <div id="errorBusqueda" class="hidden mt-3 text-xs text-red-600"></div>
        </div>
    </div>

    {{-- ===== COLUMNA DERECHA ===== --}}
    <div class="space-y-5" style="min-width:0">

        {{-- Resultados de búsqueda por nombre --}}
        <div id="cardResultados" class="hidden bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
            <div class="px-5 py-3 border-b border-gray-100 bg-gray-50 font-semibold text-gray-800 text-sm">
                Deudores encontrados
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="text-left px-5 py-2 font-semibold text-gray-600">Subcrédito</th>
                            <th class="text-left px-5 py-2 font-semibold text-gray-600">Producto</th>
                            <th class="text-left px-5 py-2 font-semibold text-gray-600">Deudor</th>
                            <th class="text-left px-5 py-2 font-semibold text-gray-600">Asignación</th>
                            <th class="text-left px-5 py-2 font-semibold text-gray-600">Agente</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody id="tbodyResultados"></tbody>
                </table>
            </div>
        </div>

        {{-- Tarjetas por categoría --}}
        <div id="cardsCategorias" class="hidden crm-cards">
            @foreach ($categorias as $clave => $cat)
                @continue($clave === 'producto')
                @php $camposVisibles = array_intersect($cat['columnas'], $columnas); @endphp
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
                                    <div class="text-sm font-medium text-gray-800" data-campo="{{ $col }}">—</div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            @endforeach
        </div>

        {{-- Producto --}}
        @php $camposProducto = array_intersect($categorias['producto']['columnas'] ?? [], $columnas); @endphp
        @if(count($camposProducto) && $cartera === 'rac')
            <div id="cardProducto" class="hidden bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
                <div class="flex items-center gap-2 px-5 py-3 border-b border-gray-100 bg-gray-50">
                    <span>💳</span>
                    <h3 class="font-semibold text-gray-800 text-sm">Productos</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                @foreach ($camposProducto as $col)
                                    <th class="text-left px-5 py-2 font-semibold text-gray-600">{{ $etiquetas[$col] ?? $col }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody id="tbodyProductos" data-columnas='@json(array_values($camposProducto))'></tbody>
                    </table>
                </div>
            </div>
        @elseif(count($camposProducto))
            <div id="cardProducto" class="hidden bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
                <div class="flex items-center gap-2 px-5 py-3 border-b border-gray-100 bg-gray-50">
                    <span>💳</span>
                    <h3 class="font-semibold text-gray-800 text-sm">Producto</h3>
                </div>
                <div class="p-5 crm-cards-inner" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:20px">
                    @foreach ($camposProducto as $col)
                        <div>
                            <div class="text-xs text-gray-500">{{ $etiquetas[$col] ?? $col }}</div>
                            <div class="text-sm font-medium text-gray-800" data-campo="{{ $col }}">—</div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Historial de comentarios --}}
        <div id="cardHistorial" class="hidden bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
            <div class="flex items-center justify-between px-5 py-3 border-b border-gray-100 bg-gray-50">
                <h3 class="font-semibold text-gray-800 text-sm">Historial de comentarios</h3>
                <input type="text" id="filtroComentarios" placeholder="Filtrar comentarios..."
                       class="border border-gray-300 rounded-lg px-3 py-1.5 text-sm w-56">
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="text-left px-5 py-2 font-semibold text-gray-600">Autor</th>
                            <th class="text-left px-5 py-2 font-semibold text-gray-600">Resultado</th>
                            <th class="text-left px-5 py-2 font-semibold text-gray-600">Teléfono</th>
                            <th class="text-left px-5 py-2 font-semibold text-gray-600">Promesa</th>
                            <th class="text-left px-5 py-2 font-semibold text-gray-600">Comentario</th>
                            <th class="text-left px-5 py-2 font-semibold text-gray-600">Fecha</th>
                        </tr>
                    </thead>
                    <tbody id="tbodyComentarios">
                        <tr><td colspan="6" class="px-5 py-8 text-center text-gray-400">Sin registros de comentarios por cargar</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Formulario de comentario --}}
        <div id="cardComentario" class="hidden bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
            <div class="px-5 py-3 border-b border-gray-100 bg-gray-50 font-semibold text-gray-800 text-sm">
                Comentarios
            </div>
            <form id="formComentario" class="p-5">
                <div class="mb-4" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:20px">
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">Resultado</label>
                        <select id="resultado" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                            <option value="" disabled selected>Selecciona una opción</option>
                            <optgroup label="DESPACHO">
                                <option value="ACL">Aclaración</option>
                                <option value="B">Buzón de voz</option>
                                <option value="CP">Convenio de Pago</option>
                                <option value="C">Cuelga llamada</option>
                                <option value="DEF">Defunción</option>
                                <option value="FS">Fuera de servicio</option>
                                <option value="LIQ">Liquidación</option>
                                <option value="NPAGO">Negativa de pago</option>
                                <option value="NC">No contesta llamada</option>
                                <option value="ND">No define pago</option>
                                <option value="NOLOC">No lo conoce</option>
                                <option value="EQ">Número equivocado</option>
                                <option value="PAGPAR">Pago parcial</option>
                                <option value="EP">Esquema pagos</option>
                                <option value="PP">Promesa de pago</option>
                                <option value="PPR">Promesa por reestructura</option>
                                <option value="PR">Promesa rota</option>
                                <option value="MSJCRE">Recado con tercero</option>
                                <option value="SP">Recordatorio de pago</option>
                                <option value="REST">Reestructura</option>
                                <option value="RP">Reporte de pago</option>
                                <option value="RGM">Retirar gestión</option>
                                <option value="SEG">Seguimiento</option>
                                <option value="WH">Seguimiento en WhatsApp</option>
                                <option value="NE">Teléfono no existe</option>
                                <option value="INTVTS">Interesado Venta RAC</option>
                                <option value="MSJENC">Recado con familiar</option>
                                <option value="QUITA">Liquidación quita</option>
                                <option value="RPTC">Se reporta por carta</option>
                                <option value="DEV">Devolución artículo</option>
                                <option value="IA_RP">IA_Reporte de pago</option>
                            </optgroup>
                            <optgroup label="CAMPO">
                                <option value="STB">Sin trabajo</option>
                                <option value="VDD">Cambio de domicilio</option>
                                <option value="VNE">Dirección no existe</option>
                                <option value="VMBP">Mensaje en puerta</option>
                                <option value="VNP">Negativa de pago en visita</option>
                                <option value="VPP">Promesa de pago en visita</option>
                                <option value="VRV">Recado de visita</option>
                            </optgroup>
                            <optgroup label="LEGAL">
                                <option value="DEMILO">Demandado ilocalizable</option>
                                <option value="EJESEN">Ejecución de sentencia</option>
                                <option value="ELDE">Elaboración de demanda</option>
                                <option value="EMBI">Embargo de bienes</option>
                                <option value="EMPDEM">Emplazamiento demandado</option>
                                <option value="JUICON">Juicio concluido</option>
                                <option value="PERPRU">Periodo de pruebas</option>
                                <option value="PREDEM">Presentación de demanda</option>
                                <option value="PRNOT">Primera notificación</option>
                                <option value="RAD">Radicación</option>
                                <option value="REPA">Recepción de pagaré</option>
                                <option value="SEN">Sentencia</option>
                            </optgroup>
                        </select>
                    </div>

                    <div id="divFechaPromesa" class="hidden">
                        <label class="block text-xs text-gray-500 mb-1">Fecha promesa / pago</label>
                        <input type="date" id="fechaPromesa" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                    </div>

                    <div id="divMontoPromesa" class="hidden">
                        <label class="block text-xs text-gray-500 mb-1">Monto promesa / pago</label>
                        <input type="number" step="0.01" id="montoPromesa" placeholder="$0.00"
                               class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                    </div>

                    <div>
                        <label class="block text-xs text-gray-500 mb-1">Teléfono</label>
                        <input type="text" id="telefono" placeholder="Teléfono"
                               class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                    </div>
                </div>

                <label class="block text-xs text-gray-500 mb-1">Comentario</label>
                <textarea id="comentario" rows="4" minlength="25" placeholder="Escribe un comentario con al menos 25 caracteres"
                          class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm"></textarea>
                <div id="errorComentario" class="hidden text-red-600 text-xs mt-1"></div>

                <div class="mt-4">
                    <button type="submit" id="btnGuardarComentario"
                            class="px-6 py-2.5 rounded-lg bg-slate-600 text-white text-sm font-medium hover:bg-slate-700 transition">
                        Guardar
                    </button>
                </div>
            </form>
        </div>

    </div>
</div>

<script>
(function () {
    const cartera = @json($cartera);
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    let registroActual = null;

    // Códigos de "Resultado" que muestran los campos de promesa. Ajusta esta lista
    // a la regla de negocio real de tu equipo.
    const CODIGOS_PROMESA = ['CP', 'PP', 'PPR', 'EP', 'REST', 'RP', 'PAGPAR', 'LIQ', 'QUITA'];

    const tipoConsulta = document.getElementById('tipoConsulta');
    const formSubcredito = document.getElementById('formSubcredito');
    const formNombre = document.getElementById('formNombre');
    const errorBusqueda = document.getElementById('errorBusqueda');

    tipoConsulta.addEventListener('change', function () {
        formSubcredito.classList.toggle('hidden', tipoConsulta.value !== 'CS');
        formNombre.classList.toggle('hidden', tipoConsulta.value !== 'CN');
        errorBusqueda.classList.add('hidden');
    });

    function mostrarError(msg) {
        errorBusqueda.textContent = msg;
        errorBusqueda.classList.remove('hidden');
    }

    formSubcredito.addEventListener('submit', async function (e) {
        e.preventDefault();
        const valor = document.getElementById('valorSubcredito').value.trim();
        if (!valor) return;

        errorBusqueda.classList.add('hidden');
        document.getElementById('cardResultados').classList.add('hidden');

        const res = await fetch(`/crm/${cartera}/buscar?tipo=CS&valor=${encodeURIComponent(valor)}`, {
            headers: { 'Accept': 'application/json' },
        });
        const data = await res.json();

        if (!data.ok) { mostrarError(data.error || 'No se encontró.'); return; }
        cargarRegistro(data.num_sub);
    });

    formNombre.addEventListener('submit', async function (e) {
        e.preventDefault();
        const valor = document.getElementById('valorNombre').value.trim();
        if (!valor) return;

        errorBusqueda.classList.add('hidden');

        const res = await fetch(`/crm/${cartera}/buscar?tipo=CN&valor=${encodeURIComponent(valor)}`, {
            headers: { 'Accept': 'application/json' },
        });
        const data = await res.json();

        if (!data.ok) { mostrarError(data.error || 'Error en la búsqueda.'); return; }

        const tbody = document.getElementById('tbodyResultados');
        tbody.innerHTML = '';

        data.registros.forEach(function (r) {
            const tr = document.createElement('tr');
            tr.className = 'border-t border-gray-100';
            tr.innerHTML = `
                <td class="px-5 py-3">${r.num_sub ?? '—'}</td>
                <td class="px-5 py-3">${r.prod_deu ?? '—'}</td>
                <td class="px-5 py-3">${r.nom_deu ?? '—'}</td>
                <td class="px-5 py-3">${r.fech_asig ?? '—'}</td>
                <td class="px-5 py-3">${r.agen_asig ?? '—'}</td>
                <td class="px-5 py-3 text-right">
                    <button type="button" class="text-blue-600 font-medium text-sm btn-ver">Ver</button>
                </td>
            `;
            tr.querySelector('.btn-ver').addEventListener('click', function () {
                cargarRegistro(r.num_sub);
            });
            tbody.appendChild(tr);
        });

        document.getElementById('cardResultados').classList.remove('hidden');
    });

    async function cargarRegistro(numSub) {
        const res = await fetch(`/crm/${cartera}/${encodeURIComponent(numSub)}/detalle`, {
            headers: { 'Accept': 'application/json' },
        });
        const data = await res.json();
        if (!data.ok) { mostrarError('No se pudo cargar el registro.'); return; }

        registroActual = numSub;

        document.querySelectorAll('[data-campo]').forEach(function (el) {
            const col = el.dataset.campo;
            el.textContent = (data.registro[col] ?? '—') || '—';
        });

        const tbodyProductos = document.getElementById('tbodyProductos');
        if (tbodyProductos) {
            const cols = JSON.parse(tbodyProductos.dataset.columnas);
            tbodyProductos.innerHTML = '';
            (data.productos || []).forEach(function (p) {
                const tr = document.createElement('tr');
                tr.className = 'border-t border-gray-100';
                cols.forEach(function (c) {
                    const td = document.createElement('td');
                    td.className = 'px-5 py-3';
                    td.textContent = (p[c] ?? '—') === '' ? '—' : (p[c] ?? '—');
                    tr.appendChild(td);
                });
                tbodyProductos.appendChild(tr);
            });
        }

        renderComentarios(data.comentarios);

        document.getElementById('cardsCategorias')?.classList.remove('hidden');
        document.getElementById('cardProducto')?.classList.remove('hidden');
        document.getElementById('cardHistorial').classList.remove('hidden');
        document.getElementById('cardComentario').classList.remove('hidden');
    }

    function renderComentarios(lista) {
        const tbody = document.getElementById('tbodyComentarios');
        tbody.innerHTML = '';

        if (!lista.length) {
            tbody.innerHTML = '<tr><td colspan="6" class="px-5 py-8 text-center text-gray-400">Sin registros de comentarios por cargar</td></tr>';
            return;
        }

        lista.forEach(function (c) { tbody.appendChild(filaComentario(c)); });
    }

    function filaComentario(c) {
        const tr = document.createElement('tr');
        tr.className = 'border-t border-gray-100 fila-comentario';
        const promesa = [c.fecha_promesa, c.monto_promesa ? `$${c.monto_promesa}` : null]
            .filter(Boolean).join(' · ') || '—';

        tr.innerHTML = `
            <td class="px-5 py-3">${c.autor}</td>
            <td class="px-5 py-3">${c.resultado ?? '—'}</td>
            <td class="px-5 py-3">${c.telefono ?? '—'}</td>
            <td class="px-5 py-3">${promesa}</td>
            <td class="px-5 py-3">${c.comentario}</td>
            <td class="px-5 py-3 whitespace-nowrap text-gray-500">${c.fecha}</td>
        `;
        return tr;
    }

    document.getElementById('resultado').addEventListener('change', function () {
        const mostrar = CODIGOS_PROMESA.includes(this.value);
        document.getElementById('divFechaPromesa').classList.toggle('hidden', !mostrar);
        document.getElementById('divMontoPromesa').classList.toggle('hidden', !mostrar);
    });

    document.getElementById('formComentario').addEventListener('submit', async function (e) {
        e.preventDefault();
        if (!registroActual) return;

        const comentario = document.getElementById('comentario').value;
        const errorEl = document.getElementById('errorComentario');
        errorEl.classList.add('hidden');

        if (comentario.trim().length < 25) {
            errorEl.textContent = 'El comentario debe tener al menos 25 caracteres.';
            errorEl.classList.remove('hidden');
            return;
        }

        const btn = document.getElementById('btnGuardarComentario');
        btn.disabled = true;

        try {
            const res = await fetch(`/crm/${cartera}/${encodeURIComponent(registroActual)}/comentario`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                    'Accept': 'application/json',
                },
                body: JSON.stringify({
                    comentario: comentario,
                    resultado: document.getElementById('resultado').value || null,
                    telefono: document.getElementById('telefono').value || null,
                    fecha_promesa: document.getElementById('fechaPromesa').value || null,
                    monto_promesa: document.getElementById('montoPromesa').value || null,
                }),
            });
            const data = await res.json();

            if (!res.ok || !data.ok) {
                errorEl.textContent = (data.errors && Object.values(data.errors)[0][0]) || 'No se pudo guardar.';
                errorEl.classList.remove('hidden');
                return;
            }

            const tbody = document.getElementById('tbodyComentarios');
            const filaVacia = tbody.querySelector('td[colspan]');
            if (filaVacia) tbody.innerHTML = '';
            tbody.prepend(filaComentario(data.comentario));

            this.reset();
            document.getElementById('divFechaPromesa').classList.add('hidden');
            document.getElementById('divMontoPromesa').classList.add('hidden');

        } finally {
            btn.disabled = false;
        }
    });

    document.getElementById('filtroComentarios').addEventListener('input', function (e) {
        const texto = e.target.value.toLowerCase();
        document.querySelectorAll('#tbodyComentarios .fila-comentario').forEach(function (fila) {
            fila.style.display = fila.textContent.toLowerCase().includes(texto) ? '' : 'none';
        });
    });
})();
</script>
@endsection