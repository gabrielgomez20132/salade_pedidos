@extends('layout')
@section('content')
<style>
.cpwrap{max-width:980px;margin:0 auto;padding:4px 14px 40px}
.cpwrap h2{font-size:22px;color:var(--gd);margin:22px 0 8px;display:flex;align-items:center;gap:8px}
.cpwrap h2 span{background:var(--g);color:#fff;border-radius:99px;padding:1px 10px;font:700 13px/1.6 'Inter',sans-serif}
.cprow{background:#fff;border:1px solid var(--line);border-left:5px solid #d9534f;border-radius:12px;padding:12px 14px;margin-bottom:10px;display:flex;gap:14px;align-items:center;flex-wrap:wrap}
.cprow .who{flex:1 1 300px;min-width:0}
.cprow .who strong{font-size:16px}
.cprow .amt{font-weight:700;font-size:18px;white-space:nowrap;font-variant-numeric:tabular-nums}
.cprow .amt small{display:block;font-weight:500;font-size:12px;color:var(--mut)}
.cprow .ship{font-size:14px;margin:0 0 6px;overflow-wrap:anywhere}
.cprow .acts{display:flex;gap:8px;flex-wrap:wrap;align-items:center}
.cprow form{margin:0}
.cprow .btn{text-decoration:none;display:inline-block}
.btn.wa{background:#128c4b}.btn.wa:hover{background:#0d6e3a}
</style>
<header class="top">
    <h1><a class="brand" href="{{ route('panel') }}" title="Volver al panel"><img src="{{ asset('img/logo.png') }}" alt="Salade Gourmet"></a><span>🧾 Comprobantes pendientes</span></h1>
    <span><a class="btn ghost sm" href="{{ route('receipts.pending') }}" style="text-decoration:none">↻ Actualizar</a>
    <a class="btn ghost sm" href="{{ route('panel') }}" style="text-decoration:none">← Volver al panel</a></span>
</header>

<div class="cpwrap">
    @if ($count === 0)
        <p class="empty" style="margin-top:24px">✅ No hay comprobantes pendientes: todos pagaron, subieron el comprobante o pagan en el local.</p>
    @else
        <p class="meta" style="font-size:14px;margin:16px 0 0">{{ $count === 1 ? 'Hay 1 pedido' : 'Hay '.$count.' pedidos' }} de la carta sin comprobante, por <strong>$ {{ number_format($sum, 0, ',', '.') }}</strong>. No aparecen los que eligieron pagar en el local o al recibir. Cuando el cliente sube el comprobante, sale solo de esta lista.</p>
        @foreach ($groups as $title => $list)
            @continue($list->isEmpty())
            <h2>{{ $title }} <span>{{ $list->count() }}</span></h2>
            @foreach ($list as $o)
                <div class="cprow" id="c{{ $o->id }}">
                    <div class="who">
                        <strong>#{{ $o->id }} · {{ $o->displayName() }}</strong>
                        <div class="meta" style="margin:3px 0 5px">📱 {{ $o->phone ?: 'sin teléfono' }} · {{ $o->delivery_date->format('d/m') }} {{ $o->scheduled_time ?? '--:--' }} hs</div>
                        @if ($o->delivery_type === 'envio')
                            <div class="ship">🛵 <strong>Envío a:</strong> {{ $o->fullAddress() ?: 'sin dirección cargada' }}@if ($o->mapUrl()) · <a href="{{ $o->mapUrl() }}" target="_blank" rel="noopener">Ver en el mapa</a>@endif</div>
                        @else
                            <div class="ship">🛍️ <strong>Retira en el local</strong> (sin envío)</div>
                        @endif
                        <span class="st st-{{ $o->status }}">{{ ['nuevo' => 'Pendiente', 'preparando' => 'En cocina', 'listo' => 'Listo', 'entregado' => 'Ya entregado'][$o->status] ?? $o->status }}</span>
                        @if ($o->fee_pending) <span class="badge warn">🛵 Envío a coordinar</span> @endif
                    </div>
                    <div class="amt">$ {{ number_format($o->total(), 0, ',', '.') }}
                        @if ($o->delivery_fee > 0)<small>incluye envío $ {{ number_format($o->delivery_fee, 0, ',', '.') }}</small>
                        @elseif ($o->fee_pending)<small>sin el envío</small>@endif
                    </div>
                    <div class="acts">
                        @if ($o->chat_url)
                            <a class="btn wa sm" href="{{ $o->chat_url }}" target="_blank" rel="noopener">💬 Pedir comprobante</a>
                        @else
                            <span class="badge warn">Teléfono incompleto: corregilo en «Ver pedido»</span>
                        @endif
                        <form method="post" action="{{ route('orders.paid', $o) }}" onsubmit="return confirm('¿Confirmás que el pedido #{{ $o->id }} ya está pagado?')">@csrf
                            <button class="btn ghost sm">💲 Marcar pagado</button>
                        </form>
                        <a class="btn ghost sm" href="{{ route('panel', ['fecha' => $o->delivery_date->toDateString()]) }}#o{{ $o->id }}">Ver pedido</a>
                    </div>
                </div>
            @endforeach
        @endforeach
    @endif
</div>
<script>
// la lista se pone al dia sola cada minuto y al volver de WhatsApp
setInterval(() => { if (!document.hidden) location.reload(); }, 60000);
document.addEventListener('visibilitychange', () => { if (!document.hidden) location.reload(); });
</script>
@endsection
