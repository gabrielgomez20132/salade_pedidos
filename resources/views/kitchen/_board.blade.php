<style>
.kdone{display:block;margin-top:14px;padding:13px 24px;font-size:17px;border-radius:10px}
.kdone:disabled{background:#cfd8d1;color:#7b887f;cursor:not-allowed;transform:none}
.kdone:disabled:hover{background:#cfd8d1}
.khint{margin:6px 2px 0;font-size:13px;color:#7b887f}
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
                            @if ($order->kitchen_printed_at) · 🖨 {{ $order->kitchen_printed_at->format('H:i') }} @endif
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
                <button type="button" class="btn ghost sm kreprint" data-id="{{ $order->id }}" style="margin-top:10px">🖨 Reimprimir ticket</button>
                <form method="post" action="{{ route('orders.status', $order) }}">@csrf
                    <input type="hidden" name="status" value="listo">
                    <button class="btn kdone" @disabled($done < $total) title="{{ $done < $total ? 'Tildá todos los platos para habilitarlo' : '' }}">Pedido Listo →</button>
                    @if ($done < $total)<div class="khint">Tildá todos los platos para habilitarlo</div>@endif
                </form>
            </article>
        @endforeach
    </div>
@endif
