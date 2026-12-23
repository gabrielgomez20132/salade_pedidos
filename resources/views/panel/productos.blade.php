@extends('layout')
@section('content')
<header class="top">
    <h1><a class="brand" href="{{ route('panel') }}" title="Volver al panel"><img src="{{ asset('img/logo.png') }}" alt="Salade Gourmet"></a><span>Carta y precios</span></h1>
    <span><a class="btn sm" href="{{ route('products.create') }}" style="text-decoration:none">➕ Nuevo producto</a>
    <a class="btn ghost sm" href="{{ route('panel') }}" style="text-decoration:none">← Volver al panel</a></span>
</header>

@if (session('ok')) <div class="flash">✅ {{ session('ok') }}</div> @endif

<form method="post" action="{{ route('products.save') }}" style="max-width:720px;margin:14px auto;padding:0 14px">
    @csrf
    @foreach ($products as $cat => $list)
        <div class="card">
            <h2 style="margin:0 0 6px;font-size:15px;color:var(--gd)">{{ \App\Models\Product::CATEGORIES[$cat] ?? $cat }}</h2>
            @foreach ($list as $p)
                <div class="row" style="align-items:center">
                    <span style="flex:3"><a href="{{ route('products.edit', $p) }}" title="Editar" style="text-decoration:none;color:inherit">✏️ {{ $p->name }}</a></span>
                    <span style="flex:2;display:flex;align-items:center;gap:4px">$ <input type="number" min="0" name="prices[{{ $p->id }}]" value="{{ $p->price }}"></span>
                    <label style="flex:1"><input type="checkbox" style="width:auto" name="active[{{ $p->id }}]" value="1" @checked($p->active)> activo</label>
                    <span style="flex:0 0 auto;white-space:nowrap">
                        <button type="submit" form="mv-up-{{ $p->id }}" class="btn ghost sm" title="Subir" @disabled($loop->first) style="padding:2px 8px">▲</button>
                        <button type="submit" form="mv-down-{{ $p->id }}" class="btn ghost sm" title="Bajar" @disabled($loop->last) style="padding:2px 8px">▼</button>
                    </span>
                </div>
            @endforeach
        </div>
    @endforeach
    <p><button class="btn">Guardar precios</button></p>
    <p class="meta">▲▼ cambian el orden dentro de la categoría (guardá antes los precios que cambiaste). Tocá ✏️ el nombre para editar ingredientes, opciones o eliminar un producto.</p>
    <p class="meta">Los pedidos ya cargados conservan el precio con el que se tomaron. "Jugo natural" figura sin precio en la carta: cargalo acá si querés que sume al total.</p>
</form>
@foreach ($products as $list)
    @foreach ($list as $p)
        <form id="mv-up-{{ $p->id }}" method="post" action="{{ route('products.move', $p) }}" hidden>@csrf<input type="hidden" name="dir" value="up"></form>
        <form id="mv-down-{{ $p->id }}" method="post" action="{{ route('products.move', $p) }}" hidden>@csrf<input type="hidden" name="dir" value="down"></form>
    @endforeach
@endforeach
@endsection
