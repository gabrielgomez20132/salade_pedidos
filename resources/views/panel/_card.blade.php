@php
    $missing = $order->missingFields();
    $total = $order->items->count();
    $doneCount = $order->items->where('done', true)->count();
    $late = $order->status !== 'entregado' && $order->delivery_date->lt(today());
@endphp
<article class="card s-{{ $order->status }}" id="o{{ $order->id }}">
    <div class="head">
        <strong>#{{ $order->id }} · {{ $order->displayName() }}</strong>
        <span class="time">{{ $order->scheduled_time ?? '--:--' }}</span>
    </div>
    <div class="meta">
        @if ($order->phone) 📱 {{ $order->phone }} · @endif
        @if ($late) <strong style="color:#c53030">de {{ $order->delivery_date->format('d/m') }}</strong> @endif
        @if ($order->status === 'entregado' && $order->delivered_at)
            ✔ {{ $order->delivery_type === 'envio' ? 'Despachado' : 'Retirado' }} a las {{ $order->delivered_at->format('H:i') }}
        @endif
    </div>

    <div>
        @if ($order->delivery_type === 'envio') <span class="badge blue">🛵 Envío</span>
            @if ($order->fee_pending) <span class="badge warn">🛵 Envío a coordinar</span> @endif
        @elseif ($order->delivery_type === 'retiro') <span class="badge blue">🛍️ Retiro</span> @endif
        @if ($order->paid) <span class="badge ok">💲 Pagado</span>
        @elseif (! $order->receipt_path && $order->pay_at_shop) <span class="badge" style="background:#e2edf7;color:#1f4d7a">{{ $order->delivery_type === 'envio' ? '💵 Paga al recibir' : '💵 Paga en el local' }}</span>
        @elseif (! $order->receipt_path)
            @if ($order->source === 'web') <span class="badge" style="background:#fde2e0;color:#9b1c13">Falta comprobante</span>
            @else <span class="badge warn">Sin pago</span> @endif
        @endif
        @if ($order->receipt_path) <a class="badge ok js-rcp" href="{{ route('orders.receipt', $order) }}" data-title="Comprobante · #{{ $order->id }} {{ $order->displayName() }}" data-dl="{{ route('orders.receipt', ['order' => $order, 'descargar' => 1]) }}" data-pdf="{{ str_ends_with(strtolower($order->receipt_path), '.pdf') ? 1 : 0 }}" style="text-decoration:none">🔍 Comprobante</a> @endif
        @if ($total) <span class="badge {{ $doneCount === $total ? 'ok' : '' }}">{{ $doneCount }}/{{ $total }} salieron</span> @endif
        @if ($order->total() > 0) <span class="badge" style="background:#1f2a22;color:#fff">$ {{ number_format($order->total(), 0, ',', '.') }}</span> @endif
        @if ($order->tartaDayWarning()) <span class="badge warn">⚠ tartas solo martes y jueves</span> @endif
        @foreach ($missing as $m) <span class="badge warn">falta {{ $m }}</span> @endforeach
    </div>

    @if ($order->address)
        <div class="meta">📍 {{ $order->address }}@if ($order->neighborhood) · <strong>Barrio {{ $order->neighborhood }}</strong>@endif @if ($order->mapUrl()) · <a href="{{ $order->mapUrl() }}" target="_blank" rel="noopener">🗺 Ver en el mapa</a>@endif</div>
        @if ($order->address_ref)<div class="meta">🏠 <strong>Referencia:</strong> {{ $order->address_ref }}</div>@endif
    @endif
    @if ($order->fee_pending)
        @php
            $num = $order->whatsappNumber();
            $wa = $num ? 'https://wa.me/'.$num.'?text='.rawurlencode('Hola '.$order->displayName().', te escribimos de Salade Gourmet por tu pedido #'.$order->id.'. El envío a '.$order->fullAddress().' sale $ ') : null;
        @endphp
        <div class="meta" style="color:#8a5a00">🛵 <strong>Falta acordar el costo del envío</strong> (fuera de zona): cargalo en «Editar» y se suma al total.@if ($wa) · <a href="{{ $wa }}" target="_blank" rel="noopener">💬 Escribirle por WhatsApp</a>@endif</div>
    @endif
    @if ($order->delivery_fee > 0)
        <div class="meta">🛵 Envío{{ $order->delivery_zone_name ? ' · '.$order->delivery_zone_name : '' }}: <strong>$ {{ number_format($order->delivery_fee, 0, ',', '.') }}</strong> (ya sumado al total)</div>
    @endif
    {{-- Entregados: solo se ve hasta la direccion/barrio; el resto se despliega con la flechita --}}
    @if ($order->status === 'entregado') <details class="more"><summary>Ver detalle del pedido</summary> @endif
    @if ($order->notes)
        <div class="meta">📝 {{ $order->notes }}</div>
    @endif

    {{-- Ítems: tildar cuando salen de cocina --}}
    <ul class="items">
        @foreach ($order->items as $item)
            <li class="{{ $item->done ? 'done' : '' }}">
                <form method="post" action="{{ route('items.toggle', $item) }}">@csrf
                    <button class="chk" title="Marcar como salió de cocina">{{ $item->done ? '✓' : '' }}</button>
                </form>
                <span>{{ $item->quantity }}× {{ $item->name }}
                    @if ($item->notes) <em style="color:#8a6100">· {{ $item->notes }}</em> @endif
                    @if (! $item->product_id) <small class="badge warn">sin precio</small> @endif
                </span>
                @if ($item->done && $item->done_at) <small style="color:#6b7a6f">{{ $item->done_at->format('H:i') }}</small> @endif
                <form method="post" action="{{ route('items.delete', $item) }}">@csrf @method('DELETE')
                    <button class="btn ghost sm" title="Quitar">✕</button>
                </form>
            </li>
        @endforeach
    </ul>

    <details @if (! $total) open @endif>
        <summary>+ Agregar de la carta</summary>
        <form method="post" action="{{ route('orders.product', $order) }}">@csrf
            <select name="product_id" required>
                <option value="">Elegir plato…</option>
                @foreach ($products as $cat => $list)
                    <optgroup label="{{ \App\Models\Product::CATEGORIES[$cat] ?? $cat }}">
                        @foreach ($list as $prod)
                            @php $noTarta = $prod->category === 'tarta' && ! \App\Models\Order::tartaDay($order->delivery_date); @endphp
                            <option value="{{ $prod->id }}" @disabled($noTarta)>{{ $prod->name }} — ${{ number_format($prod->price, 0, ',', '.') }}{{ $noTarta ? ' (solo mar y jue)' : '' }}</option>
                        @endforeach
                    </optgroup>
                @endforeach
            </select>
            <div class="row">
                <input type="number" name="qty" value="1" min="1" max="50" style="max-width:70px">
                <input name="notes" placeholder="Aclaración: sin tomate, cambiar arroz por fideo…">
            </div>
            <button class="btn sm">Agregar</button>
        </form>
        <details style="margin-top:6px">
            <summary>…o escribirlo</summary>
            <form method="post" action="{{ route('orders.items', $order) }}">@csrf
                <textarea name="items" rows="3" placeholder="Uno por línea. Ej:&#10;2 ibérica sin tomate&#10;1 wrap pollo"></textarea>
                <button class="btn sm" style="margin-top:4px">Agregar</button>
            </form>
        </details>
    </details>

    @if ($order->raw_text)
        <details>
            <summary>Mensaje original</summary>
            <div class="raw">{{ $order->raw_text }}</div>
        </details>
    @endif

    <details>
        <summary>Editar datos</summary>
        <form method="post" action="{{ route('orders.update', $order) }}">@csrf @method('PUT')
            <input name="customer_name" value="{{ $order->customer_name }}" placeholder="Nombre">
            <input name="phone" value="{{ $order->phone }}" placeholder="Teléfono">
            <div class="row">
                <select name="delivery_type">
                    <option value="">Retiro/Envío…</option>
                    <option value="retiro" @selected($order->delivery_type === 'retiro')>Retiro</option>
                    <option value="envio" @selected($order->delivery_type === 'envio')>Envío</option>
                </select>
                <input type="time" name="scheduled_time" value="{{ $order->scheduled_time }}">
            </div>
            <input name="address" value="{{ $order->address }}" placeholder="Dirección">
            <input name="neighborhood" value="{{ $order->neighborhood }}" placeholder="Barrio">
            <input name="address_ref" value="{{ $order->address_ref }}" maxlength="160" placeholder="Referencia para encontrar la casa">
            <div class="row">
                <select name="delivery_zone_id" onchange="var o=this.selectedOptions[0];if(o&&o.dataset.price){this.form.delivery_fee.value=o.dataset.price}">
                    <option value="">Zona de envío…</option>
                    @foreach ($zones as $z)<option value="{{ $z->id }}" data-price="{{ $z->price }}" @selected($order->delivery_zone_id == $z->id)>{{ $z->name }} · $ {{ number_format($z->price, 0, ',', '.') }}</option>@endforeach
                </select>
                <input type="number" name="delivery_fee" min="0" step="1" value="{{ $order->delivery_fee ?: '' }}" placeholder="Costo envío $" title="Costo de envío (se suma al total)">
            </div>
            <textarea name="notes" rows="2" placeholder="Notas internas">{{ $order->notes }}</textarea>
            <label><input type="checkbox" name="paid" value="1" style="width:auto" @checked($order->paid)> Pagado</label>
            <button class="btn sm">Guardar</button>
        </form>
    </details>

    <div class="actions">
        @unless ($order->paid)
            <form method="post" action="{{ route('orders.paid', $order) }}">@csrf
                <button class="btn {{ $order->receipt_path ? '' : 'ghost' }} sm" style="{{ $order->receipt_path ? 'background:#1e40af' : '' }}">💲 Marcar pagado</button>
            </form>
        @endunless
        @if (in_array($order->status, ['preparando', 'listo'], true))
            <a class="btn ghost sm" style="text-decoration:none" href="{{ route('kitchen.tickets.show', ['order' => $order, 'imprimir' => 1]) }}" target="_blank" rel="noopener" title="Imprimir el ticket de cocina">🖨 Ticket</a>
        @endif
        @if ($order->nextStatus())
            <form method="post" action="{{ route('orders.status', $order) }}">@csrf
                <input type="hidden" name="status" value="{{ $order->nextStatus() }}">
                <button class="btn">{{ $order->nextLabel() }} →</button>
            </form>
        @endif
        @if ($order->status === 'entregado')
            <form method="post" action="{{ route('orders.status', $order) }}">@csrf
                <input type="hidden" name="status" value="listo">
                <button class="btn ghost sm">↩ Reabrir</button>
            </form>
        @else
            <form method="post" action="{{ route('orders.status', $order) }}" onsubmit="return confirm('¿Cancelar el pedido?')">@csrf
                <input type="hidden" name="status" value="cancelado">
                <button class="btn danger sm">Cancelar</button>
            </form>
        @endif
    </div>
    @if ($order->status === 'entregado') </details> @endif
</article>
