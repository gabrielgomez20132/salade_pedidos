<div class="chips">
    <span class="chip" style="background:#1f2a22;color:#fff">Total del día: <strong>$ {{ number_format($money['total'], 0, ',', '.') }}</strong></span>
    <span class="chip ok">Cobrado: <strong>$ {{ number_format($money['paid'], 0, ',', '.') }}</strong></span>
    <span class="chip" style="background:#fff3cd">Por cobrar: <strong>$ {{ number_format($money['pending'], 0, ',', '.') }}</strong></span>
</div>

<div class="cols">
@foreach ($columns as $key => $label)
    <section class="col">
        <h2>{{ $label }} <span>{{ $orders[$key]->count() }}</span></h2>
        @forelse ($orders[$key] as $order)
            @include('panel._card', ['order' => $order])
        @empty
            <p class="empty">Sin pedidos</p>
        @endforelse
    </section>
@endforeach
</div>
