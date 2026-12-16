@extends('layout')
@section('content')
@php
    $m = fn ($n) => '$ '.number_format($n, 0, ',', '.');
    $maxDay = max(1, (int) $days->max('total'));
    $maxQty = max(1, (int) collect($products)->max('qty'));
    $cobradoPct = $totals['total'] > 0 ? round($totals['paid'] * 100 / $totals['total']) : 0;
@endphp
<style>
.vwrap{max-width:1000px;margin:0 auto;padding:18px 16px 40px}
.range{display:flex;flex-wrap:wrap;gap:12px 18px;align-items:flex-end;justify-content:space-between;background:var(--paper);border:1px solid var(--line);border-radius:14px;padding:12px 14px;margin-bottom:16px}
.rdates{display:flex;gap:10px;align-items:flex-end}
.rdates label{display:flex;flex-direction:column;gap:3px;font-size:12.5px;font-weight:600;color:#5d6b61}
.range input[type=date]{width:auto;min-width:0;height:42px;box-sizing:border-box;font-size:16px;-webkit-appearance:none;appearance:none}
.rdates .btn{height:42px}
.rquick{display:flex;gap:8px;flex-wrap:wrap}
.kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:12px;margin-bottom:14px}
.kpi{background:var(--paper);border:1px solid var(--line);border-radius:16px;padding:14px 16px;position:relative;overflow:hidden}
.kpi .ic{width:36px;height:36px;border-radius:11px;display:grid;place-items:center;font-size:18px;margin-bottom:8px}
.kpi small{display:block;color:var(--mut);font-size:12.5px;font-weight:500}
.kpi strong{display:block;font:700 28px/1.1 'Barlow Condensed',sans-serif;letter-spacing:.01em;margin-top:2px}
.kpi.main{background:linear-gradient(135deg,var(--g),#2b8556);border:0;color:#fff;grid-column:span 2}
.kpi.main small{color:#d6eadc}.kpi.main strong{font-size:44px}
.kpi.main .ic{background:rgba(255,255,255,.18)}
.kpi.main .sub{font-size:12.5px;color:#d6eadc;margin-top:4px}
.ic.g{background:#dff3e6}.ic.b{background:var(--blue)}.ic.y{background:var(--warn)}.ic.p{background:#efe3f7}
.pill{display:inline-block;background:var(--paper);border:1px solid var(--line);border-radius:99px;padding:4px 12px;font-size:12.5px;margin:0 6px 6px 0}
.pill strong{color:var(--gd)}
.pill.warn{background:var(--warn);border-color:#f0dc9b;color:var(--warnt)}
h2.vt{font-size:24px;font-weight:700;text-transform:uppercase;letter-spacing:.03em;color:var(--gd);margin:26px 0 10px}
.vcard{background:var(--paper);border:1px solid var(--line);border-radius:16px;overflow:hidden}
.vtable{width:100%;border-collapse:collapse}
.vtable th,.vtable td{padding:10px 14px;border-bottom:1px solid var(--line);text-align:right;vertical-align:middle}
.vtable tr:last-child td{border-bottom:0}
.vtable th:first-child,.vtable td:first-child{text-align:left}
.vtable th{background:#eef3ec;color:var(--gd);font-size:11.5px;text-transform:uppercase;letter-spacing:.05em;font-weight:700}
.vtable tbody tr:hover td{background:#f8faf6}
.bar{height:7px;background:#e6efe6;border-radius:99px;margin-top:6px;min-width:90px;overflow:hidden}
.bar i{display:block;height:100%;background:linear-gradient(90deg,#2f855a,#48b07b);border-radius:99px}
.bar.o i{background:linear-gradient(90deg,#d69e2e,#ecc05a)}
.rank{display:inline-grid;place-items:center;width:24px;height:24px;border-radius:50%;background:#e6efe6;color:var(--gd);font-weight:700;font-size:12px;margin-right:8px}
.rank.t1{background:#f6d365;color:#5a4300}.rank.t2{background:#dfe3e6;color:#3d444a}.rank.t3{background:#f0c9a4;color:#5b3718}
.vempty{text-align:center;padding:36px 16px;color:var(--mut)}
.vempty .big{font-size:38px;margin-bottom:6px}
.note{color:var(--mut);font-size:12.5px;margin-top:18px}
@media(max-width:560px){.kpis{grid-template-columns:1fr 1fr}.kpi.main{grid-column:1/-1}.kpi.main strong{font-size:40px}.kpi strong{font-size:24px}.vtable th,.vtable td{padding:9px 8px;font-size:13px}.hm{display:none}.range{display:block;padding:12px}.rdates{display:grid;grid-template-columns:1fr 1fr;gap:10px}.rdates label{min-width:0}.range input[type=date]{width:100%}.rdates .btn{grid-column:1/-1;width:100%;height:46px;font-size:16px}.rquick{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:12px}.rquick a{text-align:center;padding:11px 8px;font-size:14px}}
</style>

<header class="top">
    <h1><a class="brand" href="{{ route('panel') }}" title="Volver al panel"><img src="{{ asset('img/logo.png') }}" alt="Salade Gourmet"></a><span>📊 Ventas</span></h1>
    <div class="datenav">
        <a class="btn ghost sm" href="{{ route('panel') }}" style="text-decoration:none">← Volver al panel</a>
    </div>
</header>

<div class="vwrap">
    <form method="get" action="{{ route('sales') }}" class="range">
        <div class="rdates">
            <label>Desde<input type="date" name="desde" value="{{ $desde->toDateString() }}"></label>
            <label>Hasta<input type="date" name="hasta" value="{{ $hasta->toDateString() }}"></label>
            <button class="btn">Ver</button>
        </div>
        <div class="rquick">
            <a class="btn ghost sm" style="text-decoration:none" href="{{ route('sales', ['desde' => today()->toDateString(), 'hasta' => today()->toDateString()]) }}">Hoy</a>
            <a class="btn ghost sm" style="text-decoration:none" href="{{ route('sales', ['desde' => today()->startOfWeek()->toDateString(), 'hasta' => today()->toDateString()]) }}">Esta semana</a>
            <a class="btn ghost sm" style="text-decoration:none" href="{{ route('sales', ['desde' => today()->startOfMonth()->toDateString(), 'hasta' => today()->toDateString()]) }}">Este mes</a>
            <a class="btn ghost sm" style="text-decoration:none" href="{{ route('sales', ['desde' => today()->subMonthNoOverflow()->startOfMonth()->toDateString(), 'hasta' => today()->subMonthNoOverflow()->endOfMonth()->toDateString()]) }}">Mes anterior</a>
        </div>
    </form>

    <div class="kpis">
        <div class="kpi main">
            <div class="ic">💰</div>
            <small>Total vendido</small>
            <strong>{{ $m($totals['total']) }}</strong>
            <div class="sub">{{ $totals['orders'] }} pedido(s) entregado(s) · {{ $desde->translatedFormat('d/m') }} al {{ $hasta->translatedFormat('d/m') }}</div>
        </div>
        <div class="kpi"><div class="ic g">✅</div><small>Cobrado</small><strong>{{ $m($totals['paid']) }}</strong>
            <div class="bar"><i style="width:{{ $cobradoPct }}%"></i></div></div>
        <div class="kpi"><div class="ic y">⏳</div><small>Por cobrar</small><strong>{{ $m($totals['pending']) }}</strong></div>
        <div class="kpi"><div class="ic p">🎯</div><small>Ticket promedio</small><strong>{{ $m($totals['avg']) }}</strong></div>
    </div>

    <div>
        <span class="pill">🛍️ Retiro <strong>{{ $totals['retiro'] }}</strong></span>
        <span class="pill">🛵 Envío <strong>{{ $totals['envio'] }}</strong></span>
        <span class="pill">📱 Desde la carta web <strong>{{ $totals['web'] }}</strong></span>
        @if ($totals['open_orders'])
            <span class="pill warn">🍽️ Sin entregar todavía: <strong>{{ $totals['open_orders'] }}</strong> por {{ $m($totals['open_total']) }} (no suman arriba)</span>
        @endif
        @if ($totals['cancelled'])
            <span class="pill">✖ Cancelados <strong>{{ $totals['cancelled'] }}</strong></span>
        @endif
    </div>

    @if ($days->isEmpty())
        <div class="vcard" style="margin-top:20px"><div class="vempty"><div class="big">🥗</div>Todavía no hay pedidos entregados en estas fechas.<br>Cuando marques un pedido como Retirado o Despachado, aparece acá.</div></div>
    @else
        <h2 class="vt">Día por día</h2>
        <div class="vcard">
            <table class="vtable">
                <thead><tr><th>Día</th><th>Pedidos</th><th>Vendido</th><th class="hm">Cobrado</th><th>Acumulado</th></tr></thead>
                <tbody>
                @foreach ($days as $d)
                    <tr>
                        <td><strong>{{ $d['date']->translatedFormat('D d/m') }}</strong></td>
                        <td>{{ $d['orders'] }}</td>
                        <td><strong>{{ $m($d['total']) }}</strong><div class="bar"><i style="width:{{ round($d['total'] * 100 / $maxDay) }}%"></i></div></td>
                        <td class="hm">{{ $m($d['paid']) }}</td>
                        <td><strong style="color:var(--gd)">{{ $m($d['running']) }}</strong></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        <h2 class="vt">Lo más vendido</h2>
        <div class="vcard">
            <table class="vtable">
                <thead><tr><th>Producto</th><th>Unidades</th><th>Importe</th></tr></thead>
                <tbody>
                @foreach ($products as $p)
                    <tr>
                        <td><span class="rank {{ $loop->iteration <= 3 ? 't'.$loop->iteration : '' }}">{{ $loop->iteration }}</span>{{ $p['name'] }}
                            <div class="bar o"><i style="width:{{ round($p['qty'] * 100 / $maxQty) }}%"></i></div></td>
                        <td><strong>{{ $p['qty'] }}</strong></td>
                        <td>{{ $m($p['total']) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <p class="note">"Vendido" cuenta los pedidos marcados como <strong>Retirado / Despachado</strong>, agrupados por el día del pedido. Los cancelados no suman. Los precios son los que tenía cada pedido cuando se tomó.</p>
</div>
@endsection
