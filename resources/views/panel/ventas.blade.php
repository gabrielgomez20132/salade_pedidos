@extends('layout')
@section('content')
@php $m = fn ($n) => '$ '.number_format($n, 0, ',', '.'); @endphp
<style>
.vwrap{max-width:900px;margin:0 auto;padding:0 14px 30px}
.vtable{width:100%;border-collapse:collapse;background:#fff;border:1px solid var(--line);border-radius:10px;overflow:hidden}
.vtable th,.vtable td{padding:7px 10px;border-bottom:1px solid var(--line);text-align:right}
.vtable th:first-child,.vtable td:first-child{text-align:left}
.vtable th{background:#eef3ec;color:var(--gd);font-size:12px;text-transform:uppercase;letter-spacing:.03em}
.kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:10px;margin:14px 0}
.kpi{background:#fff;border:1px solid var(--line);border-radius:10px;padding:10px 12px}
.kpi small{display:block;color:var(--mut);font-size:12px}
.kpi strong{font-size:20px}
.kpi.big{background:#1f2a22;color:#fff}.kpi.big small{color:#c9d4cc}
h2.vt{font-size:14px;text-transform:uppercase;letter-spacing:.04em;color:var(--gd);margin:20px 0 8px}
.range{display:flex;flex-wrap:wrap;gap:6px;align-items:center;margin:14px 0}
.range input{width:auto}
</style>

<header class="top">
    <h1>📊 Ventas</h1>
    <a class="btn ghost sm" href="{{ route('panel') }}" style="text-decoration:none">← Volver al panel</a>
</header>

<div class="vwrap">
    <form method="get" action="{{ route('sales') }}" class="range">
        <span>Del</span><input type="date" name="desde" value="{{ $desde->toDateString() }}">
        <span>al</span><input type="date" name="hasta" value="{{ $hasta->toDateString() }}">
        <button class="btn">Ver</button>
        <a class="btn ghost sm" style="text-decoration:none" href="{{ route('sales', ['desde' => today()->toDateString(), 'hasta' => today()->toDateString()]) }}">Hoy</a>
        <a class="btn ghost sm" style="text-decoration:none" href="{{ route('sales', ['desde' => today()->startOfWeek()->toDateString(), 'hasta' => today()->toDateString()]) }}">Esta semana</a>
        <a class="btn ghost sm" style="text-decoration:none" href="{{ route('sales', ['desde' => today()->startOfMonth()->toDateString(), 'hasta' => today()->toDateString()]) }}">Este mes</a>
        <a class="btn ghost sm" style="text-decoration:none" href="{{ route('sales', ['desde' => today()->subMonthNoOverflow()->startOfMonth()->toDateString(), 'hasta' => today()->subMonthNoOverflow()->endOfMonth()->toDateString()]) }}">Mes anterior</a>
    </form>

    <div class="kpis">
        <div class="kpi big"><small>Total vendido (entregado)</small><strong>{{ $m($totals['total']) }}</strong></div>
        <div class="kpi"><small>Pedidos entregados</small><strong>{{ $totals['orders'] }}</strong></div>
        <div class="kpi"><small>Cobrado</small><strong>{{ $m($totals['paid']) }}</strong></div>
        <div class="kpi"><small>Por cobrar</small><strong>{{ $m($totals['pending']) }}</strong></div>
        <div class="kpi"><small>Ticket promedio</small><strong>{{ $m($totals['avg']) }}</strong></div>
    </div>

    <p class="meta">
        Retiro: <strong>{{ $totals['retiro'] }}</strong> · Envío: <strong>{{ $totals['envio'] }}</strong> ·
        Desde la carta web: <strong>{{ $totals['web'] }}</strong>
        @if ($totals['open_orders']) · <span style="color:#7a5400">Todavía sin entregar: <strong>{{ $totals['open_orders'] }}</strong> pedido(s) por {{ $m($totals['open_total']) }} (no suman arriba)</span>@endif
        @if ($totals['cancelled']) · Cancelados: {{ $totals['cancelled'] }}@endif
    </p>

    <h2 class="vt">Día por día</h2>
    @if ($days->isEmpty())
        <p class="empty">No hay pedidos entregados en estas fechas.</p>
    @else
        <table class="vtable">
            <tr><th>Día</th><th>Pedidos</th><th>Vendido</th><th>Cobrado</th><th>Acumulado</th></tr>
            @foreach ($days as $d)
                <tr>
                    <td>{{ $d['date']->translatedFormat('D d/m') }}</td>
                    <td>{{ $d['orders'] }}</td>
                    <td>{{ $m($d['total']) }}</td>
                    <td>{{ $m($d['paid']) }}</td>
                    <td><strong>{{ $m($d['running']) }}</strong></td>
                </tr>
            @endforeach
        </table>

        <h2 class="vt">Lo más vendido</h2>
        <table class="vtable">
            <tr><th>Producto</th><th>Unidades</th><th>Importe</th></tr>
            @foreach ($products as $p)
                <tr><td>{{ $p['name'] }}</td><td>{{ $p['qty'] }}</td><td>{{ $m($p['total']) }}</td></tr>
            @endforeach
        </table>
    @endif

    <p class="meta" style="margin-top:14px">"Vendido" cuenta los pedidos marcados como <strong>Retirado / Despachado</strong>, agrupados por el día del pedido. Los cancelados no suman. Los precios son los que tenía cada pedido cuando se tomó.</p>
</div>
@endsection
