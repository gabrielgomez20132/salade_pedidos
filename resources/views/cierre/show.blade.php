@extends('layout')
@section('content')
@php
    $m = fn ($n) => '$ '.number_format((int) $n, 0, ',', '.');
    $d = $closing ?: null;
    // si esta cerrado se muestra lo guardado; si no, el calculo en vivo
    $v = $d ? $d->only(['orders_count','units','total','paid_total','pending_total','retiro_count','retiro_total','envio_count','envio_total','delivery_fee_total','web_count','manual_count','cancelled_count','open_count','open_total']) : collect($live)->only(['orders_count','units','total','paid_total','pending_total','retiro_count','retiro_total','envio_count','envio_total','delivery_fee_total','web_count','manual_count','cancelled_count','open_count','open_total'])->all();
    $lines = $d ? $d->items->map(fn ($i) => ['name' => $i->name, 'category' => $i->category, 'quantity' => $i->quantity, 'total' => $i->total])->all() : $live['lines'];
    $orders = $d ? ($d->detail ?? []) : $live['detail'];
    $catLabels = ['ensalada' => 'Ensalada', 'caliente' => 'Caliente', 'wrap' => 'Wrap', 'sandwich' => 'Sandwich', 'tarta' => 'Tarta', 'postre' => 'Postre', 'bebida' => 'Bebida'];
@endphp
@include('cierre._css')

<header class="top">
    <h1><a class="brand" href="{{ route('panel') }}" title="Volver al panel"><img src="{{ asset('img/logo.png') }}" alt="Salade Gourmet"></a><span>🧾 Cierre de caja</span></h1>
    <div class="datenav">
        <a class="btn ghost sm" href="{{ route('sales') }}" style="text-decoration:none">← Ventas</a>
    </div>
</header>

@if (session('ok')) <div class="flash">✅ {{ session('ok') }}</div> @endif

<div class="cwrap2">
    <form method="get" action="{{ route('closing') }}" class="dbar">
        <label>Día a cerrar<input type="date" name="fecha" value="{{ $date->toDateString() }}" max="{{ today()->toDateString() }}"></label>
        <button class="btn">Ver día</button>
        <a class="btn ghost" style="text-decoration:none" href="{{ route('closings') }}">📚 Cierres anteriores</a>
    </form>

    <h2 class="ct" style="margin-top:4px">{{ $date->translatedFormat('l d \d\e F \d\e Y') }}</h2>

    @if ($d)
        <div class="status ok">✅ Caja cerrada el {{ $d->closed_at->translatedFormat('d/m/Y \a \l\a\s H:i') }} hs
            @if ($d->times_closed > 1)<small>Se volvió a cerrar {{ $d->times_closed - 1 }} {{ $d->times_closed - 1 === 1 ? 'vez' : 'veces' }}; vale el último cierre.</small>@endif
        </div>
        @if ($changed)
            <div class="status chg">⚠ Hubo cambios en los pedidos de este día después del cierre
                <small>Ahora los pedidos dan {{ $m($live['total']) }} en {{ $live['orders_count'] }} pedido(s), y el cierre guardado dice {{ $m($d->total) }} en {{ $d->orders_count }}. Si corresponde, volvé a cerrar para actualizarlo.</small></div>
        @endif
    @else
        <div class="status {{ $live['open_count'] ? 'open' : 'ok' }}" style="{{ $live['open_count'] ? '' : 'background:#eef3ec;color:#174f33' }}">
            Todavía no se cerró la caja de este día.
            @if ($live['open_count'])
                <small>Hay {{ $live['open_count'] }} pedido(s) sin entregar por {{ $m($live['open_total']) }} que no suman: marcalos como Retirado / Despachado (o cancelalos) antes de cerrar.</small>
            @endif
        </div>
    @endif

    @if (! $d && $live['open_count'])
        <div class="vcard noprint" style="margin-bottom:14px">
            <table class="vtable"><thead><tr><th>Sin entregar</th><th>Hora</th><th>Estado</th><th>Total</th></tr></thead><tbody>
            @foreach ($live['open_orders'] as $o)
                <tr><td>#{{ $o['id'] }} · {{ $o['name'] }}</td><td>{{ $o['time'] ?: '—' }}</td><td>{{ \App\Models\Order::STATUSES[$o['status']] ?? $o['status'] }}</td><td>{{ $m($o['total']) }}</td></tr>
            @endforeach
            </tbody></table>
        </div>
    @endif

    <div class="ckpis">
        <div class="big"><small>Total vendido</small><strong>{{ $m($v['total']) }}</strong></div>
        <div><small>Cobrado</small><strong>{{ $m($v['paid_total']) }}</strong></div>
        <div><small>Por cobrar</small><strong>{{ $m($v['pending_total']) }}</strong></div>
        <div><small>Pedidos entregados</small><strong>{{ $v['orders_count'] }}</strong></div>
        <div><small>Platos vendidos</small><strong>{{ $v['units'] }}</strong></div>
        <div><small>Cancelados</small><strong>{{ $v['cancelled_count'] }}</strong></div>
    </div>

    <h2 class="ct">Qué se vendió</h2>
    @if (count($lines))
        <div class="vcard">
            <table class="vtable">
                <thead><tr><th>Producto</th><th>Cantidad</th><th>Importe</th></tr></thead>
                <tbody>
                @foreach ($lines as $l)
                    <tr><td>{{ $l['name'] }} @if (! empty($l['category']))<small>· {{ $catLabels[$l['category']] ?? $l['category'] }}</small>@endif</td><td><strong>{{ $l['quantity'] }}</strong></td><td>{{ $m($l['total']) }}</td></tr>
                @endforeach
                </tbody>
                <tfoot><tr><td>Total</td><td>{{ $v['units'] }}</td><td>{{ $m($v['total']) }}</td></tr></tfoot>
            </table>
        </div>
    @else
        <div class="vcard"><p style="text-align:center;color:var(--mut);padding:26px 12px;margin:0">No hay pedidos entregados en este día.</p></div>
    @endif

    <h2 class="ct">Retiro, envío y canal</h2>
    <div class="vcard">
        <table class="vtable">
            <thead><tr><th>Tipo</th><th>Pedidos</th><th>Importe</th></tr></thead>
            <tbody>
                <tr><td>🛍️ Retiro por el local</td><td>{{ $v['retiro_count'] }}</td><td>{{ $m($v['retiro_total']) }}</td></tr>
                <tr><td>🛵 Envío a domicilio</td><td>{{ $v['envio_count'] }}</td><td>{{ $m($v['envio_total']) }}</td></tr>
                <tr><td>&nbsp;&nbsp;↳ de eso, costo de envíos cobrado</td><td>—</td><td>{{ $m($v['delivery_fee_total']) }}</td></tr>
                <tr><td>📱 Desde la carta web</td><td>{{ $v['web_count'] }}</td><td>—</td></tr>
                <tr><td>✍️ Cargados a mano / WhatsApp</td><td>{{ $v['manual_count'] }}</td><td>—</td></tr>
            </tbody>
        </table>
    </div>

    @if (count($orders))
        <h2 class="ct">Pedidos del día</h2>
        <div class="vcard">
            <table class="vtable">
                <thead><tr><th>Pedido</th><th class="hm">Hora</th><th>Total</th><th>Pago</th></tr></thead>
                <tbody>
                @foreach ($orders as $o)
                    <tr>
                        <td><strong>#{{ $o['id'] }} · {{ $o['name'] }}</strong> <small>({{ ($o['type'] ?? '') === 'envio' ? 'envío' : 'retiro' }})</small><br><small>{{ $o['items'] }}</small></td>
                        <td class="hm">{{ $o['time'] ?: '—' }}</td>
                        <td>{{ $m($o['total']) }}</td>
                        <td>@if ($o['paid'])<span class="pay y">Pagado</span>@else<span class="pay n">Sin cobrar</span>@endif</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <h2 class="ct">Observaciones</h2>
    @if ($date->isFuture())
        <p class="meta">Este día todavía no llegó.</p>
    @else
        <form method="post" action="{{ route('closing.store') }}">
            @csrf
            <input type="hidden" name="fecha" value="{{ $date->toDateString() }}">
            <textarea class="cnote" name="notes" maxlength="1500" placeholder="Opcional: efectivo contado, diferencias, comentarios del día…">{{ old('notes', $d?->notes) }}</textarea>
            @error('notes')<div class="err">{{ $message }}</div>@enderror
            @error('fecha')<div class="err">{{ $message }}</div>@enderror
            <div class="cact">
                <button class="btn" onclick="return confirm('{{ $d ? '¿Volver a cerrar la caja de este día? Se reemplaza el cierre guardado.' : '¿Cerrar y guardar la caja de este día?' }}')">{{ $d ? '🔄 Volver a cerrar la caja' : '🧾 Cerrar caja del día' }}</button>
                <button type="button" class="btn ghost" onclick="window.print()">🖨 Imprimir</button>
            </div>
        </form>
    @endif
</div>
@endsection
