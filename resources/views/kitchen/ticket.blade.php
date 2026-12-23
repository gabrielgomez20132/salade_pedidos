<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{ $test ? 'Ticket de prueba' : 'Ticket #'.$order->id }}</title>
<style>
@page{size:{{ $mm }}mm auto;margin:0}
*{box-sizing:border-box}
html,body{margin:0;padding:0;background:#fff;color:#000}
body{width:{{ $mm - 8 }}mm;margin:0 auto;padding:3mm 0 14mm;font-family:"Courier New",Courier,monospace;font-size:14px;line-height:1.25;font-weight:700}
.c{text-align:center}
.big{font-size:26px;line-height:1.1}
.mid{font-size:18px}
hr{border:0;border-top:2px dashed #000;margin:8px 0}
.it{margin:7px 0;font-size:18px}
.it small{display:block;font-size:15px;font-weight:700;padding-left:22px}
.done{text-decoration:line-through}
.addr{font-size:16px;overflow-wrap:anywhere}
.foot{font-size:12px;font-weight:400;margin-top:6px}
@media screen{body{margin:12px auto;border:1px dashed #999;padding:6px 6px 14mm}}
</style>
</head>
<body>
@if ($test)
    <div class="c big">COCINA</div>
    <div class="c mid">*** TICKET DE PRUEBA ***</div>
    <hr>
    <div class="it">2× Ensalada Queen<small>sin huevo</small></div>
    <div class="it">1× Tarta de verdura</div>
    <hr>
    <div class="addr">ENVÍO A: Rivadavia 335 · Barrio Centro</div>
    <div class="addr">Ref: portón negro</div>
    <div class="addr">Tel: 3834 000000</div>
    <hr>
    <div>Si lo ves bien, la impresora está lista.</div>
    <div class="foot">Impreso {{ now()->format('d/m/Y H:i') }}</div>
@else
    <div class="c big">COCINA</div>
    <hr>
    <div class="c big">#{{ $order->id }} &nbsp; {{ $order->scheduled_time ?? '--:--' }}</div>
    <div class="c mid">{{ $order->displayName() }}</div>
    <div class="c mid">
        @if ($order->delivery_type === 'envio') ENVÍO @elseif ($order->delivery_type === 'retiro') RETIRO @endif
        @if ($order->delivery_date && ! $order->delivery_date->isToday()) · {{ $order->delivery_date->format('d/m') }} @endif
    </div>
    <hr>
    @foreach ($order->items as $item)
        <div class="it {{ $item->done ? 'done' : '' }}">{{ $item->quantity }}× {{ $item->name }}
            @if ($item->notes)<small>{{ $item->notes }}</small>@endif
        </div>
    @endforeach
    @if ($order->notes)
        <hr>
        <div>NOTA: {{ $order->notes }}</div>
    @endif
    @if ($order->delivery_type === 'envio' && $order->address)
        <hr>
        <div class="addr">ENVÍO A: {{ $order->fullAddress() }}</div>
        @if ($order->address_ref)<div class="addr">Ref: {{ $order->address_ref }}</div>@endif
        @if ($order->phone)<div class="addr">Tel: {{ $order->phone }}</div>@endif
    @endif
    <hr>
    <div class="foot">Impreso {{ now()->format('d/m/Y H:i') }}</div>
@endif
@if ($autoprint)
<script>window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 150); });</script>
@endif
</body>
</html>
