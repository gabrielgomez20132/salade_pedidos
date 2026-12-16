@extends('layout')
@section('content')
@php $m = fn ($n) => '$ '.number_format((int) $n, 0, ',', '.'); @endphp
@include('cierre._css')

<header class="top">
    <h1><a class="brand" href="{{ route('panel') }}" title="Volver al panel"><img src="{{ asset('img/logo.png') }}" alt="Salade Gourmet"></a><span>📚 Cierres de caja</span></h1>
    <div class="datenav">
        <a class="btn ghost sm" href="{{ route('sales') }}" style="text-decoration:none">← Ventas</a>
    </div>
</header>

<div class="cwrap2">
    <div class="cact" style="margin:0 0 14px">
        <a class="btn" style="text-decoration:none" href="{{ route('closing') }}">🧾 Cerrar la caja de hoy</a>
    </div>

    @if ($closings->isEmpty())
        <div class="vcard"><p style="text-align:center;color:var(--mut);padding:30px 12px;margin:0">Todavía no hay cierres guardados.<br>Cuando cierres la caja de un día, queda registrado acá.</p></div>
    @else
        <div class="ckpis" style="margin-bottom:14px">
            <div class="big"><small>Total de estos cierres</small><strong>{{ $m($closings->sum('total')) }}</strong></div>
            <div><small>Cierres</small><strong>{{ $closings->total() }}</strong></div>
            <div><small>Pedidos</small><strong>{{ $closings->sum('orders_count') }}</strong></div>
            <div><small>Platos</small><strong>{{ $closings->sum('units') }}</strong></div>
        </div>
        <p class="meta" style="margin:0 0 10px">Los totales de arriba suman los cierres de esta página.</p>
        <div class="vcard">
            <table class="vtable">
                <thead><tr><th>Día</th><th>Pedidos</th><th class="hm">Platos</th><th>Vendido</th><th class="hm">Por cobrar</th></tr></thead>
                <tbody>
                @foreach ($closings as $c)
                    <tr>
                        <td><a href="{{ route('closing', ['fecha' => $c->closing_date->toDateString()]) }}" style="color:var(--gd);font-weight:700;text-decoration:none">{{ $c->closing_date->translatedFormat('D d/m/Y') }}</a>
                            @if ($c->times_closed > 1)<small title="Se volvió a cerrar">↻</small>@endif</td>
                        <td>{{ $c->orders_count }}</td>
                        <td class="hm">{{ $c->units }}</td>
                        <td><strong>{{ $m($c->total) }}</strong></td>
                        <td class="hm">{{ $m($c->pending_total) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @if ($closings->hasPages())
            <div class="cact" style="justify-content:center">
                @if ($closings->previousPageUrl())<a class="btn ghost" style="text-decoration:none" href="{{ $closings->previousPageUrl() }}">← Más recientes</a>@endif
                @if ($closings->nextPageUrl())<a class="btn ghost" style="text-decoration:none" href="{{ $closings->nextPageUrl() }}">Más antiguos →</a>@endif
            </div>
        @endif
    @endif
</div>
@endsection
