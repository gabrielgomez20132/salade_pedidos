@extends('layout')
@section('content')
<style>
.cwrap{max-width:900px;margin:0 auto;padding:0 14px 30px}
.pgrid{display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:10px}
.pcard{background:#fff;border:1px solid var(--line);border-radius:10px;padding:10px;display:flex;gap:10px}
.pcard .ph{flex:none;width:84px;height:84px;border-radius:8px;object-fit:cover;background:#eef3ec;display:grid;place-items:center;color:var(--mut);font-size:11px;text-align:center}
.pcard .info{flex:1;min-width:0}
.pcard .nm{font-weight:600;margin-bottom:4px}
.pcard form{margin:0}
.pcard input[type=file]{font-size:12px;padding:3px}
.err{color:#c53030;font-size:12px;margin-top:3px}
</style>
<header class="top">
    <h1>⚙️ Configuraciones</h1>
    <a class="btn ghost sm" href="{{ route('panel') }}" style="text-decoration:none">← Volver al panel</a>
</header>

@if (session('ok')) <div class="flash">✅ {{ session('ok') }}</div> @endif

<div class="cwrap">
    <h2 style="font-size:16px;color:var(--gd);margin:16px 0 4px">📷 Fotos de la carta</h2>
    <p class="meta">Subí una foto por plato: se ve en la carta digital. Se recorta sola en cuadrado y se achica, así que podés subir la foto del celular tal cual (JPG, PNG o WEBP, hasta 10 MB). Al subir otra, reemplaza a la anterior.</p>

    @foreach ($products as $cat => $list)
        <h3 style="font-size:13px;text-transform:uppercase;letter-spacing:.04em;color:var(--gd);margin:18px 0 8px">{{ \App\Models\Product::CATEGORIES[$cat] ?? $cat }}</h3>
        <div class="pgrid">
            @foreach ($list as $p)
                <div class="pcard">
                    @if ($p->photoUrl())
                        <a href="{{ $p->photoUrl() }}" target="_blank"><img class="ph" src="{{ $p->photoUrl() }}" alt="{{ $p->name }}" loading="lazy"></a>
                    @else
                        <div class="ph">Sin foto</div>
                    @endif
                    <div class="info">
                        <div class="nm">{{ $p->name }}</div>
                        <form method="post" action="{{ route('settings.photo', $p) }}" enctype="multipart/form-data">
                            @csrf
                            <input type="file" name="foto" accept="image/*" required>
                            <button class="btn sm" style="margin-top:4px">{{ $p->photoUrl() ? 'Cambiar foto' : 'Subir foto' }}</button>
                        </form>
                        @if ($p->hasUploadedPhoto())
                            <form method="post" action="{{ route('settings.photo.delete', $p) }}" onsubmit="return confirm('¿Quitar la foto subida de {{ addslashes($p->name) }}?')">
                                @csrf @method('DELETE')
                                <button class="btn ghost sm" style="margin-top:4px">Quitar mi foto</button>
                            </form>
                        @endif
                        @error('foto_'.$p->id)<div class="err">{{ $message }}</div>@enderror
                    </div>
                </div>
            @endforeach
        </div>
    @endforeach
    @error('foto')<div class="err" style="margin-top:12px">{{ $message }}</div>@enderror
</div>
@endsection
