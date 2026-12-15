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
.vh{position:absolute;width:1px;height:1px;opacity:0;overflow:hidden;pointer-events:none}
.upbtn{position:relative;display:inline-flex;align-items:center;gap:7px;background:var(--g);color:#fff;border:1.5px solid var(--g);border-radius:10px;padding:8px 14px;font:600 14px 'Inter',sans-serif;cursor:pointer;transition:background .15s}
.upbtn:hover{background:var(--gd)}
.upbtn svg{width:18px;height:18px}
.upbtn.alt{background:#fff;color:var(--gd)}
.upbtn.alt:hover{background:#eef6f0}
.upbtn.busy{opacity:.6;pointer-events:none}
.err{color:#c53030;font-size:12px;margin-top:3px}
.phoneform{display:flex;flex-wrap:wrap;gap:8px;align-items:center;max-width:560px}
.phoneform input{flex:1;min-width:200px;font-size:16px;padding:10px 12px}
</style>
<header class="top">
    <h1>⚙️ Configuraciones</h1>
    <a class="btn ghost sm" href="{{ route('panel') }}" style="text-decoration:none">← Volver al panel</a>
</header>

@if (session('ok')) <div class="flash">✅ {{ session('ok') }}</div> @endif

<div class="cwrap">
    <h2 style="font-size:16px;color:var(--gd);margin:16px 0 4px">📞 Teléfono del local</h2>
    <p class="meta">Es el WhatsApp al que le llega el pedido cuando el cliente toca <strong>"Enviar mi pedido por WhatsApp"</strong>. Escribilo como lo marcás vos (ej. <em>383 4 123456</em>): el código de país se completa solo.</p>
    <form method="post" action="{{ route('settings.save') }}" class="phoneform">
        @csrf
        <input type="tel" inputmode="tel" name="whatsapp" value="{{ old('whatsapp', $whatsapp ? '+'.$whatsapp : '') }}" placeholder="Ej: 383 4 123456" maxlength="40" autocomplete="off">
        <button class="btn">Guardar</button>
        @if ($whatsapp)
            <a class="btn ghost" style="text-decoration:none" href="https://wa.me/{{ $whatsapp }}" target="_blank" rel="noopener">Probar en WhatsApp</a>
        @endif
    </form>
    @error('whatsapp')<div class="err" style="margin-top:6px">{{ $message }}</div>@enderror
    @unless ($whatsapp)<div class="err" style="margin-top:6px">Todavía no hay un número cargado: el botón de WhatsApp no aparece en la pantalla de "Gracias".</div>@endunless

    <h2 style="font-size:16px;color:var(--gd);margin:28px 0 4px">📷 Fotos de la carta</h2>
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
                            <label class="upbtn {{ $p->photoUrl() ? 'alt' : '' }}">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
                                <span>{{ $p->photoUrl() ? 'Cambiar foto' : 'Subir foto' }}</span>
                                <input type="file" name="foto" accept="image/*" class="vh" onchange="this.parentElement.querySelector('span').textContent='Subiendo…'; this.parentElement.classList.add('busy'); this.form.submit()">
                            </label>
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
