<style>
.kdone{display:flex;align-items:center;justify-content:center;gap:10px;width:100%;margin-top:14px;padding:16px 18px;border-radius:16px;border:2px solid #1f6b43;background:#f1f8f3;color:#1f6b43;font:700 20px/1 'Inter',system-ui,sans-serif;cursor:pointer;-webkit-appearance:none;appearance:none;transition:transform .1s,box-shadow .15s}
.kdone:active{transform:scale(.98)}
.kdone .ck{display:grid;place-items:center;width:28px;height:28px;border-radius:50%;border:2px solid currentColor;font-size:17px}
.kdone.all{background:linear-gradient(135deg,#1f6b43,#26794d);border-color:#1f6b43;color:#fff;box-shadow:0 6px 16px rgba(31,107,67,.35)}
.kdone.all .ck{background:#fff;color:#1f6b43;border-color:#fff}
</style>
@if (count($summary))
    <div class="kchips">
        @foreach ($summary as $row)
            <span class="kchip {{ $row['done'] >= $row['total'] ? 'ok' : '' }}">{{ $row['name'] }} <strong>{{ $row['done'] }}/{{ $row['total'] }}</strong></span>
        @endforeach
    </div>
@endif

<h2 class="ksec">En cocina <span>{{ $todo->count() }}</span></h2>
@if ($todo->isEmpty())
    <p class="kempty">🍃 No hay pedidos en cocina. Cuando pasen uno a cocina desde el panel, suena y aparece acá.</p>
@else
    <div class="kgrid">
        @foreach ($todo as $order)
            @php
                $total = $order->items->count();
                $done = $order->items->where('done', true)->count();
                $late = $order->delivery_date->lt(today());
            @endphp
            <article class="kcard {{ $order->status === 'preparando' ? 'cooking' : '' }}" id="k{{ $order->id }}">
                <div class="khead">
                    <div>
                        <strong>#{{ $order->id }} · {{ $order->displayName() }}</strong>
                        <div class="kmeta">
                            @if ($order->delivery_type === 'envio') 🛵 Envío @elseif ($order->delivery_type === 'retiro') 🛍️ Retiro @endif
                            @if ($late) · <span style="color:#c53030;font-weight:700">de {{ $order->delivery_date->format('d/m') }}</span> @endif
                            · {{ $done }}/{{ $total }} salieron
                        </div>
                    </div>
                    <span class="ktime">{{ $order->scheduled_time ?? '--:--' }}</span>
                </div>
                @if ($order->notes)<div class="knote">📝 {{ $order->notes }}</div>@endif
                <ul class="kitems">
                    @foreach ($order->items as $item)
                        <li class="{{ $item->done ? 'done' : '' }}">
                            <form method="post" action="{{ route('items.toggle', $item) }}">@csrf
                                <button class="kchk" aria-label="Marcar como salió de cocina">{{ $item->done ? '✓' : '' }}</button>
                            </form>
                            <div class="kname"><strong>{{ $item->quantity }}×</strong> {{ $item->name }}
                                @if ($item->notes)<em>{{ $item->notes }}</em>@endif
                            </div>
                        </li>
                    @endforeach
                </ul>
                <form method="post" action="{{ route('orders.status', $order) }}" @if ($done < $total) onsubmit="return confirm('Faltan platos por tildar. ¿Marcar el pedido como listo igual?')" @endif>@csrf
                    <input type="hidden" name="status" value="listo">
                    <button class="kdone {{ $done === $total ? 'all' : '' }}"><span class="ck">✓</span> Pedido listo</button>
                </form>
            </article>
        @endforeach
    </div>
@endif
