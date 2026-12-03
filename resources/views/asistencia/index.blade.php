@extends('layouts.app')

@section('title', 'Asistencia')
@section('page-title', 'Reporte de Asistencia')

@section('content')
{{-- Estilos propios de esta vista: no dependen de Tailwind, no hace falta npm run build --}}
<style>
  .asis { --a-azul:#1f4e79; --a-borde:#dde3ea; --a-gris:#6b7787; }
  .asis-form { background:#fff; border:1px solid var(--a-borde); border-radius:10px; padding:16px;
               display:flex; flex-wrap:wrap; gap:14px; align-items:flex-end; }
  .asis-form label { display:flex; flex-direction:column; font-size:12px; font-weight:600; gap:5px; color:#4a5768; }
  .asis-form input { padding:8px 10px; border:1px solid var(--a-borde); border-radius:6px; font-size:14px; }
  .asis-btn { padding:9px 16px; border:1px solid var(--a-azul); border-radius:6px; font-size:14px; cursor:pointer;
              background:var(--a-azul); color:#fff; text-decoration:none; display:inline-block; }
  .asis-btn.sec { background:#fff; color:var(--a-azul); }
  .asis-rapidos { display:flex; gap:6px; flex-wrap:wrap; }
  .asis-rapidos a { font-size:12px; color:var(--a-azul); text-decoration:none; padding:6px 10px;
                    border:1px solid var(--a-borde); border-radius:20px; background:#fff; }
  .asis-kpis { display:grid; grid-template-columns:repeat(auto-fit,minmax(170px,1fr)); gap:14px; margin:18px 0; }
  .asis-kpi { background:#fff; border:1px solid var(--a-borde); border-radius:10px; padding:14px 16px; }
  .asis-kpi span { font-size:12px; color:var(--a-gris); }
  .asis-kpi b { display:block; font-size:24px; margin-top:4px; font-variant-numeric:tabular-nums; color:#1d2733; }
  .asis-tabla { background:#fff; border:1px solid var(--a-borde); border-radius:10px; overflow:auto; max-height:65vh; }
  .asis-tabla table { width:100%; border-collapse:collapse; font-size:14px; color:#1d2733; }
  .asis-tabla th { text-align:left; background:#eef2f7; padding:10px 12px; font-size:12px; text-transform:uppercase;
                   letter-spacing:.03em; color:#4a5768; position:sticky; top:0; cursor:pointer; user-select:none; }
  .asis-tabla td { padding:9px 12px; border-top:1px solid var(--a-borde); font-variant-numeric:tabular-nums; }
  .asis-tabla tr:hover td { background:#f8fafc; }
  .asis-corta { color:#b42318; font-weight:600; }
  .asis-error { background:#fdecea; color:#8a1c1c; border:1px solid #f5c2c0; padding:10px 14px; border-radius:8px; margin-top:14px; font-size:14px; }
  .asis-vacio { padding:30px; text-align:center; color:var(--a-gris); }
  .asis-nota { font-size:12px; color:var(--a-gris); margin-top:8px; }
</style>

<div class="asis">
  <form method="GET" action="{{ route('asistencia.index') }}" class="asis-form" id="asis-form">
    <label>Desde <input type="date" name="desde" value="{{ $desde }}"></label>
    <label>Hasta <input type="date" name="hasta" value="{{ $hasta }}"></label>
    <label>Buscar usuario <input type="text" name="buscar" value="{{ $buscar }}" placeholder="Nombre o usuario..."></label>
    <button type="submit" class="asis-btn">Consultar</button>
    <a class="asis-btn sec" href="{{ route('asistencia.exportar', ['desde' => $desde, 'hasta' => $hasta, 'buscar' => $buscar]) }}">Descargar Excel</a>
    <div class="asis-rapidos">
      <a href="#" data-r="hoy">Hoy</a>
      <a href="#" data-r="ayer">Ayer</a>
      <a href="#" data-r="semana">Esta semana</a>
      <a href="#" data-r="mes">Este mes</a>
    </div>
  </form>

  @if ($error)
    <div class="asis-error">{{ $error }}</div>
  @endif

  <div class="asis-kpis">
    <div class="asis-kpi"><span>Usuarios</span><b>{{ $usuarios }}</b></div>
    <div class="asis-kpi"><span>Jornadas</span><b>{{ count($filas) }}</b></div>
    <div class="asis-kpi"><span>Horas totales</span><b>{{ $total }}</b></div>
    <div class="asis-kpi"><span>Promedio por jornada</span><b>{{ $promedio }}</b></div>
  </div>

  <div class="asis-tabla">
    @if (count($filas))
      <table id="asis-t">
        <thead>
          <tr>
            <th>Usuario</th><th>Fecha</th><th>Día</th><th>Primera hora</th>
            <th>Última hora</th><th>Horas trabajadas</th><th>Gestiones</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($filas as $f)
            <tr>
              <td>{{ $f['usuario'] }}</td>
              <td>{{ $f['fecha'] }}</td>
              <td>{{ $f['dia'] }}</td>
              <td>{{ $f['primera'] }}</td>
              <td>{{ $f['ultima'] }}</td>
              <td class="{{ $f['horas_dec'] < 7 ? 'asis-corta' : '' }}">{{ $f['horas'] }}</td>
              <td>{{ $f['gestiones'] }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    @else
      <div class="asis-vacio">No hay registros para el rango seleccionado.</div>
    @endif
  </div>
  <p class="asis-nota">Las jornadas de menos de 7 horas aparecen en rojo. Haz clic en un encabezado para ordenar.</p>
</div>

<script>
  (function () {
    const iso = d => d.toISOString().slice(0, 10);
    const form = document.getElementById('asis-form');
    form.querySelectorAll('.asis-rapidos a').forEach(a => a.addEventListener('click', ev => {
      ev.preventDefault();
      const hoy = new Date(); hoy.setMinutes(hoy.getMinutes() - hoy.getTimezoneOffset());
      let d = new Date(hoy), h = new Date(hoy);
      if (a.dataset.r === 'ayer')   { d.setDate(d.getDate() - 1); h = new Date(d); }
      if (a.dataset.r === 'semana') { d.setDate(d.getDate() - ((d.getDay() + 6) % 7)); }
      if (a.dataset.r === 'mes')    { d.setDate(1); }
      form.desde.value = iso(d);
      form.hasta.value = iso(h);
      form.submit();
    }));
    document.querySelectorAll('#asis-t th').forEach((th, i) => {
      let asc = true;
      th.addEventListener('click', () => {
        const tb = document.querySelector('#asis-t tbody');
        [...tb.rows].sort((a, b) => {
          const x = a.cells[i].innerText, y = b.cells[i].innerText;
          return (isNaN(x) ? x.localeCompare(y) : x - y) * (asc ? 1 : -1);
        }).forEach(r => tb.appendChild(r));
        asc = !asc;
      });
    });
  })();
</script>
@endsection
