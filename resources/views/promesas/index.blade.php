@extends('layouts.app')

@section('title', 'Promesas')
@section('page-title', 'Promesas de pago RAC')

@section('content')
{{-- Estilos propios de esta vista: no dependen de Tailwind, no hace falta npm run build --}}
<style>
  .prom { --p-azul:#1f4e79; --p-borde:#dde3ea; --p-gris:#6b7787; color:#1d2733; }
  .prom-form { background:#fff; border:1px solid var(--p-borde); border-radius:10px; padding:16px;
               display:flex; flex-wrap:wrap; gap:14px; align-items:flex-end; }
  .prom-form label { display:flex; flex-direction:column; font-size:12px; font-weight:600; gap:5px; color:#4a5768; }
  .prom-form input, .prom-form select { padding:8px 10px; border:1px solid var(--p-borde); border-radius:6px; font-size:14px; background:#fff; }
  .prom-form fieldset { border:1px dashed var(--p-borde); border-radius:8px; padding:8px 12px 10px; display:flex; gap:10px; margin:0; }
  .prom-form legend { font-size:11px; color:var(--p-gris); padding:0 4px; }
  .prom-btn { padding:9px 16px; border:1px solid var(--p-azul); border-radius:6px; font-size:14px; cursor:pointer;
              background:var(--p-azul); color:#fff; text-decoration:none; display:inline-block; }
  .prom-btn.sec { background:#fff; color:var(--p-azul); }
  .prom-rapidos { display:flex; gap:6px; flex-wrap:wrap; }
  .prom-rapidos a { font-size:12px; color:var(--p-azul); text-decoration:none; padding:6px 10px;
                    border:1px solid var(--p-borde); border-radius:20px; background:#fff; }
  .prom-kpis { display:grid; grid-template-columns:repeat(auto-fit,minmax(170px,1fr)); gap:14px; margin:18px 0; }
  .prom-kpi { background:#fff; border:1px solid var(--p-borde); border-radius:10px; padding:14px 16px; }
  .prom-kpi span { font-size:12px; color:var(--p-gris); }
  .prom-kpi b { display:block; font-size:24px; margin-top:4px; font-variant-numeric:tabular-nums; }
  .prom-grid { display:grid; grid-template-columns: 300px 1fr; gap:14px; align-items:start; }
  @media (max-width: 1000px) { .prom-grid { grid-template-columns: 1fr; } }
  .prom-caja { background:#fff; border:1px solid var(--p-borde); border-radius:10px; overflow:auto; max-height:65vh; }
  .prom-caja h3 { margin:0; padding:12px 14px; font-size:13px; border-bottom:1px solid var(--p-borde); background:#f8fafc; position:sticky; top:0; }
  .prom-caja table { width:100%; border-collapse:collapse; font-size:13px; }
  .prom-caja th { text-align:left; background:#eef2f7; padding:9px 10px; font-size:11px; text-transform:uppercase;
                  letter-spacing:.03em; color:#4a5768; position:sticky; top:0; cursor:pointer; user-select:none; white-space:nowrap; }
  .prom-caja td { padding:8px 10px; border-top:1px solid var(--p-borde); font-variant-numeric:tabular-nums; vertical-align:top; }
  .prom-caja tr:hover td { background:#f8fafc; }
  .prom-num { text-align:right; white-space:nowrap; }
  .prom-com { max-width:320px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; color:#4a5768; }
  .prom-tag { display:inline-block; padding:2px 8px; border-radius:10px; font-size:11px; font-weight:600; }
  .prom-tag.PP { background:#e6f0fa; color:#1f4e79; }
  .prom-tag.CP { background:#e9f6ec; color:#1e6b35; }
  .prom-aviso { background:#fff7e0; border:1px solid #f0d48a; padding:8px 14px; border-radius:8px; margin-bottom:10px; font-size:13px; }
  .prom-error { background:#fdecea; color:#8a1c1c; border:1px solid #f5c2c0; padding:10px 14px; border-radius:8px; margin-top:14px; font-size:14px; }
  .prom-vacio { padding:30px; text-align:center; color:var(--p-gris); }

  /* Tabla cruzada gestor x fecha */
  .prom-matriz { margin-bottom:16px; max-height:none; }
  .prom-matriz table { font-size:14px; }
  .prom-matriz th { background:#fff; color:#1d2733; text-transform:none; letter-spacing:0; font-size:14px; font-weight:600;
                    padding:14px 14px; border-bottom:2px solid var(--p-azul); position:static; }
  .prom-matriz th.prom-ger, .prom-matriz td.prom-ger { text-align:left; border-right:2px solid var(--p-azul); white-space:nowrap;
                    position:sticky; left:0; z-index:1; }
  .prom-matriz td { padding:10px 14px; border-top:0; }
  .prom-matriz tbody tr:nth-child(odd) td { background:#f2f2f2; }
  .prom-matriz tbody tr:nth-child(even) td { background:#fff; }
  .prom-matriz tbody tr:hover td { background:#e8eef5; }
  .prom-matriz td.prom-tot, .prom-matriz th.prom-tot { font-weight:700; border-left:1px solid var(--p-borde); }
  .prom-matriz tfoot td { font-weight:700; border-top:1px solid var(--p-borde); background:#fff; padding:12px 14px; }
  .prom-matriz th i { font-style:normal; color:var(--p-azul); margin-left:4px; font-size:12px; }
  .prom-det { margin-top:4px; }
  .prom-det summary { cursor:pointer; font-weight:600; color:var(--p-azul); padding:8px 2px; }
</style>

<div class="prom">
  <form method="GET" action="{{ route('promesas.index') }}" class="prom-form" id="prom-form">
    <fieldset>
      <legend>Fecha de promesa</legend>
      <label>Desde <input type="date" name="desde" value="{{ $f['desde'] }}"></label>
      <label>Hasta <input type="date" name="hasta" value="{{ $f['hasta'] }}"></label>
    </fieldset>

    <label>Cartera
      <select name="cartera">
        <option value="{{ $TODAS }}" @selected($f['cartera'] === $TODAS)>Todas (sin TIENDAS / PCO / MOTOS PCO)</option>
        @foreach ($carteras as $c)
          <option value="{{ $c }}" @selected($f['cartera'] === $c)>{{ $c }}</option>
        @endforeach
      </select>
    </label>

    <label>Código
      <select name="codigo">
        <option value="ambos" @selected($f['codigo'] === 'ambos')>PP y CP</option>
        <option value="PP" @selected($f['codigo'] === 'PP')>Solo PP</option>
        <option value="CP" @selected($f['codigo'] === 'CP')>Solo CP</option>
      </select>
    </label>

    <label>Gestor <input type="text" name="gestor" value="{{ $f['gestor'] }}" placeholder="Nombre del gestor..."></label>
    <label>Cliente / contrato <input type="text" name="cliente" value="{{ $f['cliente'] }}" placeholder="Nombre, subcrédito o contrato..."></label>

    <fieldset>
      <legend>Fecha en que se registró (opcional)</legend>
      <label>Desde <input type="date" name="reg_desde" value="{{ $f['reg_desde'] }}"></label>
      <label>Hasta <input type="date" name="reg_hasta" value="{{ $f['reg_hasta'] }}"></label>
    </fieldset>

    <button type="submit" class="prom-btn">Consultar</button>
    <a class="prom-btn sec" href="{{ route('promesas.exportar', array_filter($f)) }}">Descargar Excel</a>
    <div class="prom-rapidos">
      <a href="#" data-r="hoy">Hoy</a>
      <a href="#" data-r="manana">Mañana</a>
      <a href="#" data-r="semana">Esta semana</a>
      <a href="#" data-r="mes">Este mes</a>
    </div>
  </form>

  @if ($error)
    <div class="prom-error">{{ $error }}</div>
  @endif

  <div class="prom-kpis">
    <div class="prom-kpi"><span>Promesas</span><b>{{ number_format($total) }}</b></div>
    <div class="prom-kpi"><span>Monto prometido</span><b>${{ number_format($montoTotal, 2) }}</b></div>
    <div class="prom-kpi"><span>Promedio por promesa</span><b>${{ number_format($promedio, 2) }}</b></div>
    <div class="prom-kpi"><span>Gestores</span><b>{{ count($porGestor) }}</b></div>
  </div>

  {{-- ============ Tabla cruzada: gestor x fecha de promesa ============ --}}
  <div class="prom-caja prom-matriz">
    @if (count($matriz['gestores']))
      <table id="prom-m">
        <thead>
          <tr>
            <th class="prom-ger">Gestor <i></i></th>
            @foreach ($matriz['fechas'] as $fe)
              <th class="prom-num">{{ $fe['txt'] }} <i></i></th>
            @endforeach
            <th class="prom-num prom-tot">Total <i></i></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($matriz['gestores'] as $g => $dias)
            <tr>
              <td class="prom-ger">{{ $g }}</td>
              @foreach ($matriz['fechas'] as $fe)
                @php $v = $dias[$fe['iso']] ?? null; @endphp
                <td class="prom-num" data-v="{{ $v ?? 0 }}">{{ $v !== null ? '$' . number_format($v, 0) : '' }}</td>
              @endforeach
              <td class="prom-num prom-tot" data-v="{{ $matriz['totGestor'][$g] }}">${{ number_format($matriz['totGestor'][$g], 0) }}</td>
            </tr>
          @endforeach
        </tbody>
        <tfoot>
          <tr>
            <td class="prom-ger">Total</td>
            @foreach ($matriz['fechas'] as $fe)
              @php $t = $matriz['totFecha'][$fe['iso']] ?? null; @endphp
              <td class="prom-num">{{ $t !== null ? '$' . number_format($t, 0) : '' }}</td>
            @endforeach
            <td class="prom-num prom-tot">${{ number_format($matriz['total'], 0) }}</td>
          </tr>
        </tfoot>
      </table>
    @else
      <div class="prom-vacio">No hay promesas con esos filtros.</div>
    @endif
  </div>

  {{-- ============ Detalle (colapsado para no alargar la página) ============ --}}
  @if (count($filas))
    <details class="prom-det">
      <summary>Ver detalle de las {{ number_format($total) }} promesas</summary>
      @if ($recortado)
        <div class="prom-aviso">Se muestran las primeras {{ number_format($max) }} de {{ number_format($total) }} promesas. El Excel trae todas.</div>
      @endif
    <div class="prom-caja">
    @if (count($filas))
      <table id="prom-t">
        <thead>
          <tr>
            <th>Subcrédito</th><th>Tienda</th><th>Contrato</th><th>Contrato paq.</th><th>Cliente</th>
            <th>Teléfono</th><th>Código</th><th>Gestor</th><th>Fecha gestión</th><th>Fecha promesa</th>
            <th class="prom-num">Monto</th><th>Comentario</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($filas as $r)
            <tr>
              <td>{{ $r->num_sub }}</td>
              <td>{{ $r->tienda }}</td>
              <td>{{ $r->num_cont }}</td>
              <td>{{ $r->num_cont_paq }}</td>
              <td>{{ $r->nom_deu }}</td>
              <td>{{ $r->tel_cont }}</td>
              <td><span class="prom-tag {{ $r->cod_res }}">{{ $r->cod_res }}</span></td>
              <td>{{ $r->nom_agen }}</td>
              <td style="white-space:nowrap">{{ $r->fech_reg }}</td>
              <td style="white-space:nowrap">{{ \Illuminate\Support\Str::limit((string) $r->fech_prom, 10, '') }}</td>
              <td class="prom-num" data-v="{{ $r->monto_prom }}">${{ number_format((float) $r->monto_prom, 2) }}</td>
              <td class="prom-com" title="{{ $r->com_gest }}">{{ $r->com_gest }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    @else
      <div class="prom-vacio">No hay promesas con esos filtros.</div>
    @endif
  </div>
    </details>
  @endif
</div>

<script>
  (function () {
    const iso = d => d.toISOString().slice(0, 10);
    const form = document.getElementById('prom-form');
    form.querySelectorAll('.prom-rapidos a').forEach(a => a.addEventListener('click', ev => {
      ev.preventDefault();
      const hoy = new Date(); hoy.setMinutes(hoy.getMinutes() - hoy.getTimezoneOffset());
      let d = new Date(hoy), h = new Date(hoy);
      if (a.dataset.r === 'manana') { d.setDate(d.getDate() + 1); h = new Date(d); }
      if (a.dataset.r === 'semana') { d.setDate(d.getDate() - ((d.getDay() + 6) % 7)); h = new Date(d); h.setDate(h.getDate() + 6); }
      if (a.dataset.r === 'mes')    { d.setDate(1); h = new Date(d.getFullYear(), d.getMonth() + 1, 0, 12); }
      form.desde.value = iso(d);
      form.hasta.value = iso(h);
      form.submit();
    }));
    // Tabla cruzada: ordenar por cualquier columna (el renglón Total queda fijo)
    const tm = document.getElementById('prom-m');
    if (tm) {
      const ths = [...tm.tHead.rows[0].cells];
      const marcar = (activo, asc) => ths.forEach(t => {
        t.querySelector('i').textContent = (t === activo) ? (asc ? '↑' : '↓') : '↕';
      });
      ths.forEach((th, i) => {
        let asc = true;
        th.style.cursor = 'pointer';
        th.addEventListener('click', () => {
          const tb = tm.tBodies[0];
          const val = c => c.dataset.v ?? c.innerText.trim();
          [...tb.rows].sort((a, b) => {
            const x = val(a.cells[i]), y = val(b.cells[i]);
            return (isNaN(x) || isNaN(y) ? String(x).localeCompare(String(y), 'es') : x - y) * (asc ? 1 : -1);
          }).forEach(r => tb.appendChild(r));
          marcar(th, asc);
          asc = !asc;
        });
      });
      marcar(ths[0], true);
    }

    // Ordenar al hacer clic en el encabezado
    document.querySelectorAll('#prom-t th').forEach((th, i) => {
      let asc = true;
      th.addEventListener('click', () => {
        const tb = document.querySelector('#prom-t tbody');
        const val = c => c.dataset.v ?? c.innerText;
        [...tb.rows].sort((a, b) => {
          const x = val(a.cells[i]), y = val(b.cells[i]);
          return (isNaN(x) || isNaN(y) ? String(x).localeCompare(y) : x - y) * (asc ? 1 : -1);
        }).forEach(r => tb.appendChild(r));
        asc = !asc;
      });
    });
  })();
</script>
@endsection
