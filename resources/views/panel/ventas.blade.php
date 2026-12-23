@extends('layout')
@section('content')
@php
    $m = fn ($n) => '$ '.number_format($n, 0, ',', '.');
    $maxDay = max(1, (int) $days->max('total'));
    $maxQty = max(1, (int) collect($products)->max('qty'));
    $dl = function ($v) {
        if ($v === null) return '<span class="dl nd">sin datos antes</span>';
        if ($v == 0) return '<span class="dl eq">= igual</span>';
        return $v > 0 ? '<span class="dl up">▲ '.$v.'%</span>' : '<span class="dl dn">▼ '.abs($v).'%</span>';
    };
    $maxWd = max(1, (int) collect($weekdays)->max('total'));
    $maxHr = max(1, (int) collect($hours)->max('orders'));
    $maxCat = max(1, (int) collect($categories)->max('total'));
    $maxHood = max(1, (int) collect($hoods)->max('orders'));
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
h2.vt{font:700 22px/1.2 'Nunito',sans-serif;color:var(--gd);margin:26px 0 10px}
.vcard{background:var(--paper);border:1px solid var(--line);border-radius:16px;overflow:hidden}
.vtable{width:100%;border-collapse:collapse}
.vtable th,.vtable td{padding:10px 14px;border-bottom:1px solid var(--line);text-align:right;vertical-align:middle}
.vtable tr:last-child td{border-bottom:0}
.vtable th:first-child,.vtable td:first-child{text-align:left}
.vtable th{background:#eef3ec;color:var(--gd);font-size:11.5px;text-transform:uppercase;letter-spacing:.05em;font-weight:700}
.vtable tbody tr:hover td{background:#f8faf6}
.vtable .vgroup td,.vtable tbody .vgroup:hover td{background:#f8faf6;color:var(--mut);font-size:12.5px;font-weight:600;padding-top:8px;padding-bottom:8px}
.vtable .vtotal td,.vtable tbody .vtotal:hover td{background:#e3efe5;color:var(--gd);font-weight:700;border-top:2px solid #b9d3bf}
.bar{height:7px;background:#e6efe6;border-radius:99px;margin-top:6px;min-width:90px;overflow:hidden}
.bar i{display:block;height:100%;background:linear-gradient(90deg,#2f855a,#48b07b);border-radius:99px}
.bar.o i{background:linear-gradient(90deg,#d69e2e,#ecc05a)}
.rank{display:inline-grid;place-items:center;width:24px;height:24px;border-radius:50%;background:#e6efe6;color:var(--gd);font-weight:700;font-size:12px;margin-right:8px}
.rank.t1{background:#f6d365;color:#5a4300}.rank.t2{background:#dfe3e6;color:#3d444a}.rank.t3{background:#f0c9a4;color:#5b3718}
.vempty{text-align:center;padding:36px 16px;color:var(--mut)}
.vempty .big{font-size:38px;margin-bottom:6px}
.dl{display:inline-block;font-size:12px;font-weight:700;border-radius:99px;padding:2px 8px;margin-left:6px;vertical-align:middle}
.dl.up{background:#dff3e6;color:#1f6b3f}.dl.dn{background:#fbe1dc;color:#9b2c1d}.dl.eq,.dl.nd{background:#eef0ee;color:#5d6b61;font-weight:600}
.kpi.main .dl{background:rgba(255,255,255,.2);color:#fff}
.cmp{font-size:12.5px;color:var(--mut);margin:-4px 0 12px}
.g2{display:grid;grid-template-columns:1fr 1fr;gap:14px}
.mini{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:10px}
.mini div{background:var(--paper);border:1px solid var(--line);border-radius:14px;padding:11px 14px}
.mini small{display:block;color:var(--mut);font-size:12px}
.mini strong{display:block;font:700 22px/1.15 'Barlow Condensed',sans-serif;margin-top:2px}
.mini em{display:block;font-style:normal;color:var(--mut);font-size:11.5px;margin-top:1px}
.hoods{table-layout:fixed}.hoods th:nth-child(1),.hoods td:nth-child(1){width:64%;overflow-wrap:anywhere}.hoods th:nth-child(2),.hoods td:nth-child(2){width:14%}
.vmore{margin:0;border-top:1px solid var(--line)}
.vmore summary{list-style:none;text-align:center;padding:12px;color:var(--gd);font-weight:600;cursor:pointer}.vmore summary::-webkit-details-marker{display:none}.vmore summary:hover{background:#f1f7f2}
.vmore[open] summary{border-bottom:1px solid var(--line)}.vmore .ce,.vmore[open] .ab{display:none}.vmore[open] .ce{display:inline}
.hrs{display:flex;align-items:flex-end;gap:8px;padding:16px 14px 10px;min-height:150px;overflow-x:auto}
.hrs .hcol{flex:1;min-width:58px;text-align:center;font-size:12px;color:var(--mut)}
.hrs .hcol b{display:block;font-weight:600;color:var(--ink,#222);font-size:13px}
.hrs .hcol i{display:block;margin:4px auto;width:100%;max-width:38px;background:linear-gradient(180deg,#48b07b,#2f855a);border-radius:7px 7px 3px 3px;min-height:4px}
.hrs .hcol.best i{background:linear-gradient(180deg,#ecc05a,#d69e2e)}
.sp{display:flex;gap:8px;flex-wrap:wrap;padding:12px 14px}
@media(max-width:700px){.g2{grid-template-columns:1fr}}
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
    <div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:14px">
        <a class="btn" style="text-decoration:none" href="{{ route('closing') }}">🧾 Cierre de caja del día</a>
        <a class="btn ghost" style="text-decoration:none" href="{{ route('closings') }}">📚 Cierres anteriores</a>
    </div>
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

    @if ($totals['orders'] > 0 || $compare['orders'] > 0)
        <p class="cmp">Comparado con el período anterior ({{ $compare['desde']->translatedFormat('d/m') }} al {{ $compare['hasta']->translatedFormat('d/m') }}):
            ventas {!! $dl($compare['d_total']) !!} · pedidos {!! $dl($compare['d_orders']) !!} · ticket promedio {!! $dl($compare['d_avg']) !!}
            <span style="opacity:.8">(antes: {{ $m($compare['total']) }} en {{ $compare['orders'] }} pedido(s))</span></p>
    @endif

    <div>
        <span class="pill">🛍️ Retiro <strong>{{ $totals['retiro'] }}</strong></span>
        <span class="pill">🛵 Envío <strong>{{ $totals['envio'] }}</strong></span>
        @if ($totals['delivery_fee'] > 0)<span class="pill">🛵 Envíos cobrados <strong>{{ $m($totals['delivery_fee']) }}</strong> (incluidos en el total)</span>@endif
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

        <h2 class="vt">Resumen rápido</h2>
        <div class="mini">
            <div><small>Platos vendidos</small><strong>{{ $quick['units'] }}</strong><em>{{ $quick['units_per_order'] }} por pedido</em></div>
            <div><small>Promedio por día con ventas</small><strong>{{ $m($quick['per_day']) }}</strong><em>{{ $quick['active_days'] }} día(s) con ventas</em></div>
            @if ($quick['best'])
                <div><small>Mejor día</small><strong>{{ $quick['best']['date']->translatedFormat('D d/m') }}</strong><em>{{ $m($quick['best']['total']) }} · {{ $quick['best']['orders'] }} pedido(s)</em></div>
            @endif
            @if ($quick['worst'])
                <div><small>Día más flojo</small><strong>{{ $quick['worst']['date']->translatedFormat('D d/m') }}</strong><em>{{ $m($quick['worst']['total']) }} · {{ $quick['worst']['orders'] }} pedido(s)</em></div>
            @endif
            @if ($quick['biggest'])
                <div><small>Pedido más grande</small><strong>{{ $m($quick['biggest']['total']) }}</strong><em>#{{ $quick['biggest']['id'] }} · {{ $quick['biggest']['name'] }}</em></div>
            @endif
            <div><small>Cancelados</small><strong>{{ $quick['cancel_pct'] }}%</strong><em>{{ $totals['cancelled'] }} de {{ $totals['orders'] + $totals['cancelled'] }} pedidos</em></div>
        </div>

        <h2 class="vt">Por día de la semana</h2>
        <div class="vcard">
            <table class="vtable">
                <thead><tr><th>Día</th><th>Pedidos</th><th>Vendido</th><th class="hm">Promedio por día</th></tr></thead>
                <tbody>
                @foreach ($weekdays as $w)
                    <tr>
                        <td><strong>{{ $w['label'] }}</strong></td>
                        <td>{{ $w['orders'] }}</td>
                        <td>@if ($w['orders'])<strong>{{ $m($w['total']) }}</strong>@else<span style="color:var(--mut)">—</span>@endif
                            <div class="bar"><i style="width:{{ round($w['total'] * 100 / $maxWd) }}%"></i></div></td>
                        <td class="hm">{{ $w['orders'] ? $m($w['avg_day']) : '—' }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        @if (count($hours))
            <h2 class="vt">Horarios de entrega</h2>
            <p class="cmp" style="margin:-4px 0 10px">Cantidad de pedidos entregados según la hora que eligió el cliente para retirar o recibir. La barra amarilla es el horario con más pedidos.</p>
            <div class="vcard hrs">
                @foreach ($hours as $h => $x)
                    <div class="hcol {{ $x['orders'] == $maxHr ? 'best' : '' }}"><b>{{ $x['orders'] }} {{ $x['orders'] == 1 ? 'pedido' : 'pedidos' }}</b><i style="height:{{ max(6, round($x['orders'] * 90 / $maxHr)) }}px"></i>{{ str_pad($h, 2, '0', STR_PAD_LEFT) }} hs</div>
                @endforeach
            </div>
        @endif

        <h2 class="vt">Retiro, envío y canal</h2>
        <div class="vcard">
            <table class="vtable">
                <thead><tr><th>Tipo</th><th>Pedidos</th><th>Vendido</th><th>Ticket prom.</th></tr></thead>
                <tbody>
                {{-- son dos formas de contar los MISMOS pedidos: cada grupo tiene su total (sumar todo junto daria el doble) --}}
                @foreach ([
                    'Cómo se entregó' => ['retiro' => '🛍️ Retiro por el local', 'envio' => '🛵 Envío a domicilio', 'sin_tipo' => '❔ Sin definir'],
                    'Por dónde entró' => ['web' => '📱 Desde la carta web', 'manual' => '✍️ Cargado a mano / WhatsApp'],
                ] as $grupo => $filas)
                    <tr class="vgroup"><td colspan="4">{{ $grupo }}</td></tr>
                    @foreach ($filas as $k => $label)
                        @continue($k === 'sin_tipo' && ! $channels[$k]['orders'])
                        <tr><td>{{ $label }}</td><td>{{ $channels[$k]['orders'] }}</td><td><strong>{{ $m($channels[$k]['total']) }}</strong></td><td>{{ $m($channels[$k]['avg']) }}</td></tr>
                    @endforeach
                    <tr class="vtotal"><td>Total</td><td>{{ $channels['todos']['orders'] }}</td><td>{{ $m($channels['todos']['total']) }}</td><td>{{ $m($channels['todos']['avg']) }}</td></tr>
                @endforeach
                </tbody>
            </table>
        </div>

        @if (count($categories))
            <h2 class="vt">Qué categoría vende más</h2>
            <div class="vcard">
                <table class="vtable">
                    <thead><tr><th>Categoría</th><th>Unidades</th><th>Importe</th></tr></thead>
                    <tbody>
                    @foreach ($categories as $c)
                        <tr><td>{{ $c['name'] }}<div class="bar o"><i style="width:{{ round($c['total'] * 100 / $maxCat) }}%"></i></div></td><td><strong>{{ $c['qty'] }}</strong></td><td>{{ $m($c['total']) }}</td></tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <h2 class="vt">Clientes</h2>
        <div class="mini" style="margin-bottom:12px">
            <div><small>Clientes distintos</small><strong>{{ $clients['unique'] }}</strong></div>
            <div><small>Volvieron a pedir</small><strong>{{ $clients['returning'] }}</strong><em>{{ $clients['returning_pct'] }}% de los clientes</em></div>
        </div>
        <div class="vcard">
            <table class="vtable">
                <thead><tr><th>Los que más compran</th><th>Pedidos</th><th>Importe</th></tr></thead>
                <tbody>
                @foreach ($clients['top'] as $c)
                    <tr><td><span class="rank {{ $loop->iteration <= 3 ? 't'.$loop->iteration : '' }}">{{ $loop->iteration }}</span>{{ $c['name'] }}</td><td>{{ $c['orders'] }}</td><td><strong>{{ $m($c['total']) }}</strong></td></tr>
                @endforeach
                </tbody>
            </table>
        </div>

        @if (count($hoods))
            <h2 class="vt">Barrios con más envíos</h2>
            <div class="vcard">
                {{-- a la vista los 5 primeros; el resto se despliega --}}
                <table class="vtable hoods">
                    <thead><tr><th>Barrio</th><th>Envíos</th><th>Importe</th></tr></thead>
                    <tbody>
                    @foreach (array_slice($hoods, 0, 5) as $h)
                        <tr><td>{{ $h['name'] }}<div class="bar"><i style="width:{{ round($h['orders'] * 100 / $maxHood) }}%"></i></div></td><td><strong>{{ $h['orders'] }}</strong></td><td>{{ $m($h['total']) }}</td></tr>
                    @endforeach
                    </tbody>
                </table>
                @if (count($hoods) > 5)
                    <details class="vmore">
                        <summary><span class="ab">▼ Ver más barrios ({{ count($hoods) - 5 }})</span><span class="ce">▲ Ocultar</span></summary>
                        <table class="vtable hoods">
                            <tbody>
                            @foreach (array_slice($hoods, 5) as $h)
                                <tr><td>{{ $h['name'] }}<div class="bar"><i style="width:{{ round($h['orders'] * 100 / $maxHood) }}%"></i></div></td><td><strong>{{ $h['orders'] }}</strong></td><td>{{ $m($h['total']) }}</td></tr>
                            @endforeach
                            </tbody>
                        </table>
                    </details>
                @endif
            </div>
        @endif

        <h2 class="vt">Cobros</h2>
        <div class="mini">
            <div><small>Pagados con comprobante</small><strong>{{ $payments['with_receipt'] }}</strong></div>
            <div><small>Marcados pagados a mano</small><strong>{{ $payments['manual'] }}</strong></div>
            <div><small>Entregados sin cobrar</small><strong>{{ $payments['unpaid'] }}</strong></div>
        </div>
    @endif

    <p class="note">"Vendido" cuenta los pedidos marcados como <strong>Retirado / Despachado</strong>, agrupados por el día del pedido. Los cancelados no suman. Los precios son los que tenía cada pedido cuando se tomó.</p>
</div>
@endsection
