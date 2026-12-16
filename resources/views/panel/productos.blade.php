@extends('layout')
@section('content')
<header class="top">
    <h1><a class="brand" href="{{ route('panel') }}" title="Volver al panel"><img src="{{ asset('img/logo.png') }}" alt="Salade Gourmet"></a><span>Carta y precios</span></h1>
    <a class="btn ghost sm" href="{{ route('panel') }}" style="text-decoration:none">← Volver al panel</a>
</header>

@if (session('ok')) <div class="flash">✅ {{ session('ok') }}</div> @endif

<form method="post" action="{{ route('products.save') }}" style="max-width:720px;margin:14px auto;padding:0 14px">
    @csrf
    @foreach ($products as $cat => $list)
        <div class="card">
            <h2 style="margin:0 0 6px;font-size:15px;color:var(--gd)">{{ \App\Models\Product::CATEGORIES[$cat] ?? $cat }}</h2>
            @foreach ($list as $p)
                <div class="row" style="align-items:center">
                    <span style="flex:3">{{ $p->name }}</span>
                    <span style="flex:2;display:flex;align-items:center;gap:4px">$ <input type="number" min="0" name="prices[{{ $p->id }}]" value="{{ $p->price }}"></span>
                    <label style="flex:1"><input type="checkbox" style="width:auto" name="active[{{ $p->id }}]" value="1" @checked($p->active)> activo</label>
                </div>
            @endforeach
        </div>
    @endforeach
    <p><button class="btn">Guardar precios</button></p>
    <p class="meta">Los pedidos ya cargados conservan el precio con el que se tomaron. "Jugo natural" figura sin precio en la carta: cargalo acá si querés que sume al total.</p>
</form>
@endsection
