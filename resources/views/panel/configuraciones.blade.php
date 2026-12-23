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
.shopform{background:#fff;border:1px solid var(--line);border-radius:14px;padding:16px;max-width:640px}
.shopform label{display:block;font-weight:600;margin-bottom:2px}
.frow{display:flex;gap:8px;align-items:center}
.frow input{flex:1;min-width:0;font-size:16px;padding:10px 12px}
</style>
<header class="top">
    <h1><a class="brand" href="{{ route('panel') }}" title="Volver al panel"><img src="{{ asset('img/logo.png') }}" alt="Salade Gourmet"></a><span>⚙️ Configuraciones</span></h1>
    <a class="btn ghost sm" href="{{ route('panel') }}" style="text-decoration:none">← Volver al panel</a>
</header>

@if (session('ok')) <div class="flash">✅ {{ session('ok') }}</div> @endif

<div class="cwrap">
    <h2 style="font-size:16px;color:var(--gd);margin:16px 0 4px">🏪 Datos del local</h2>
    <form method="post" action="{{ route('settings.save') }}" class="shopform">
        @csrf
        <label for="whatsapp">📞 Teléfono / WhatsApp</label>
        <p class="meta">Es el WhatsApp al que le llega el pedido cuando el cliente toca <strong>"Enviar mi pedido por WhatsApp"</strong>. Escribilo como lo marcás vos (ej. <em>383 4 123456</em>): el código de país se completa solo.</p>
        <div class="frow">
            <input type="tel" inputmode="tel" id="whatsapp" name="whatsapp" value="{{ old('whatsapp', $whatsapp ? '+'.$whatsapp : '') }}" placeholder="Ej: 383 4 123456" maxlength="40" autocomplete="off">
            @if ($whatsapp)
                <a class="btn ghost" style="text-decoration:none" href="https://wa.me/{{ $whatsapp }}" target="_blank" rel="noopener">Probar</a>
            @endif
        </div>
        @error('whatsapp')<div class="err">{{ $message }}</div>@enderror
        @unless ($whatsapp)<div class="err">Todavía no hay un número cargado: el botón de WhatsApp no aparece en la pantalla de "Gracias".</div>@endunless

        <label for="maps_url" style="margin-top:14px">📍 Ubicación (enlace de Google Maps)</label>
        <p class="meta">Se muestra en la pantalla de "Gracias" a los clientes que retiran, con un botón para abrirlo y otro para copiarlo. En Google Maps: <em>Compartir → Copiar vínculo</em>.</p>
        <div class="frow">
            <input type="url" id="maps_url" name="maps_url" value="{{ old('maps_url', $mapsUrl) }}" placeholder="https://maps.app.goo.gl/..." maxlength="300" autocomplete="off">
            @if ($mapsUrl)
                <a class="btn ghost" style="text-decoration:none" href="{{ $mapsUrl }}" target="_blank" rel="noopener">Probar</a>
            @endif
        </div>
        @error('maps_url')<div class="err">{{ $message }}</div>@enderror

        <div style="border-top:1.5px dashed var(--line);margin:26px 0 16px"></div>
        <h3 style="font-size:15px;color:var(--gd);margin:0 0 4px">💳 Datos para transferencias</h3>
        <p class="meta" style="margin-top:0">Lo ven los clientes en la carta y en "Gracias" para pagar.</p>

        <label for="alias" style="margin-top:10px">Alias</label>
        <p class="meta">Se muestra con un botón para copiarlo. Sin espacios.</p>
        <div class="frow">
            <input type="text" id="alias" name="alias" value="{{ old('alias', $alias) }}" placeholder="Ej: salade.gourmet" maxlength="60" autocomplete="off" autocapitalize="none" spellcheck="false">
        </div>
        @error('alias')<div class="err">{{ $message }}</div>@enderror

        <label for="titular" style="margin-top:14px">Titular de la cuenta</label>
        <div class="frow">
            <input type="text" id="titular" name="titular" value="{{ old('titular', $titular) }}" placeholder="Nombre y apellido" maxlength="100" autocomplete="off">
        </div>
        @error('titular')<div class="err">{{ $message }}</div>@enderror

        <div style="border-top:1.5px dashed var(--line);margin:26px 0 16px"></div>
        <h3 style="font-size:15px;color:var(--gd);margin:0 0 4px">⏱ Horarios de los pedidos</h3>
        <label for="lead_minutes" style="margin-top:10px">Anticipación mínima (minutos)</label>
        <p class="meta">Lo que necesita la cocina para preparar un pedido. En la carta se bloquean los horarios de hoy que estén más cerca que esto. Ej.: con 20, para las 13:00 se puede pedir hasta las 12:40.</p>
        <div class="frow">
            <input type="number" inputmode="numeric" id="lead_minutes" name="lead_minutes" value="{{ old('lead_minutes', $leadMinutes) }}" min="0" max="180" step="1" style="flex:0 0 120px">
            <span>minutos</span>
        </div>
        @error('lead_minutes')<div class="err">{{ $message }}</div>@enderror

        <div style="border-top:1.5px dashed var(--line);margin:26px 0 4px"></div>
        <button class="btn" style="margin-top:14px">Guardar datos del local</button>
    </form>

    <h2 style="font-size:16px;color:var(--gd);margin:28px 0 4px">🛵 Zonas de envío</h2>
    <form method="post" action="{{ route('settings.zones') }}" class="shopform">
        @csrf
        <p class="meta" style="margin-top:0">El cliente elige su zona en la carta y el costo se suma solo al total. Si cambiás un precio, vale para los pedidos nuevos: los que ya se tomaron no se modifican. Para sacar una zona, destildala (no se borra, así queda el historial).</p>
        <style>.zrow{display:grid;grid-template-columns:auto 1fr 110px 110px;gap:8px;align-items:center;margin-bottom:8px}.zrow input[type=text],.zrow input[type=number]{width:100%;min-width:0;font-size:16px;padding:9px 10px;box-sizing:border-box}.zrow input[type=checkbox]{width:20px;height:20px}@media(max-width:520px){.zrow{grid-template-columns:auto 1fr 84px 84px}}.zhead{display:grid;grid-template-columns:auto 1fr 110px 110px;gap:8px;font-size:12px;color:var(--mut);margin:0 0 4px}.zhead span:first-child{width:20px}@media(max-width:520px){.zhead{grid-template-columns:auto 1fr 84px 84px}}</style>
        <div class="zhead"><span></span><span>Nombre</span><span>Precio $</span><span>Radio (m)</span></div>
        @foreach ($allZones as $z)
            <div class="zrow">
                <input type="checkbox" name="zones[{{ $z->id }}][active]" value="1" @checked($z->active) title="Activa (se muestra en la carta)">
                <input type="text" name="zones[{{ $z->id }}][name]" value="{{ old('zones.'.$z->id.'.name', $z->name) }}" maxlength="120" required>
                <input type="number" name="zones[{{ $z->id }}][price]" value="{{ old('zones.'.$z->id.'.price', $z->price) }}" min="0" step="1" inputmode="numeric" required title="Precio en pesos">
                <input type="number" name="zones[{{ $z->id }}][radius_m]" value="{{ old('zones.'.$z->id.'.radius_m', $z->radius_m) }}" min="50" max="50000" step="10" inputmode="numeric" placeholder="metros" title="Hasta qué distancia del centro llega esta zona (para el mapa)">
            </div>
        @endforeach
        <p class="meta" style="margin:12px 0 6px"><strong>Agregar zona nueva</strong> (opcional)</p>
        @foreach ([0, 1] as $n)
            <div class="zrow">
                <span></span>
                <input type="text" name="new[{{ $n }}][name]" placeholder="Nombre de la zona" maxlength="120">
                <input type="number" name="new[{{ $n }}][price]" placeholder="Precio $" min="0" step="1" inputmode="numeric">
                <input type="number" name="new[{{ $n }}][radius_m]" placeholder="Radio m" min="50" max="50000" step="10" inputmode="numeric">
            </div>
        @endforeach
        <div style="border-top:1.5px dashed var(--line);margin:18px 0 12px"></div>
        <h3 style="font-size:15px;color:var(--gd);margin:0 0 4px">🗺 Mapa de envíos</h3>
        <p class="meta" style="margin-top:0">Si lo activás, en la carta el cliente <strong>toca el mapa</strong> donde recibe el pedido: se le completan dirección y barrio, y la zona (con su precio) se calcula sola por la distancia al <strong>centro</strong>. Cada zona llega hasta su <em>Radio</em> en metros (una cuadra son unos 100 m). Las zonas sin radio no se usan en el mapa. Apagado, la carta sigue con el selector de zonas de siempre.</p>
        <label style="display:flex;gap:8px;align-items:center;margin:8px 0;font-weight:600"><input type="checkbox" name="map_enabled" value="1" @checked($mapCfg['wanted']) style="width:20px;height:20px"> Usar el mapa para calcular el envío</label>
        <p class="meta" style="margin:8px 0 4px"><strong>Centro del mapa</strong>: tocá el punto desde donde se miden las distancias (el local o la avenida de referencia). Los círculos muestran hasta dónde llega cada zona.</p>
        <div id="cfgMap" style="height:300px;border-radius:12px;border:1.5px solid var(--line);overflow:hidden;background:#e8efe6"></div>
        <input type="hidden" name="map_lat" id="cfgLat" value="{{ $mapCfg['lat'] }}"><input type="hidden" name="map_lng" id="cfgLng" value="{{ $mapCfg['lng'] }}">
        <p class="meta" id="cfgMapMsg" style="margin:6px 0 0"></p>
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css">
        <script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>
        <script>
        (function(){
            if(!window.L){document.getElementById('cfgMapMsg').textContent='No se pudo cargar el mapa (revisá la conexión).';return}
            var lat=parseFloat(document.getElementById('cfgLat').value),lng=parseFloat(document.getElementById('cfgLng').value);
            var zones=@json($allZones->where('active', true)->filter(fn ($z) => $z->radius_m)->map(fn ($z) => ['n' => $z->name, 'r' => (int) $z->radius_m])->values());
            var m=L.map('cfgMap').setView([lat,lng],14);
            L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png',{maxZoom:19,attribution:'&copy; OpenStreetMap'}).addTo(m);
            var icon=L.divIcon({className:'',iconSize:[0,0],html:'<div style="width:40px;text-align:center;font-size:32px;line-height:32px;transform:translate(-50%,-100%)">📍</div>'});
            var pin=L.marker([lat,lng],{icon:icon,draggable:true}).addTo(m), rings=[];
            function draw(){rings.forEach(function(c){m.removeLayer(c)});rings=zones.map(function(z){return L.circle(pin.getLatLng(),{radius:z.r,color:'#1f6b43',weight:1.5,fillOpacity:.03}).bindTooltip(z.n).addTo(m)});
                document.getElementById('cfgLat').value=pin.getLatLng().lat.toFixed(6);document.getElementById('cfgLng').value=pin.getLatLng().lng.toFixed(6);
                document.getElementById('cfgMapMsg').textContent=zones.length?'Centro marcado. Recordá tocar «Guardar zonas de envío».':'Cargá el radio de al menos una zona para ver los círculos.'}
            m.on('click',function(e){pin.setLatLng(e.latlng);draw()});pin.on('dragend',draw);draw();
            if(rings.length){var big=rings.reduce(function(a,c){return c.getRadius()>a.getRadius()?c:a});m.fitBounds(big.getBounds(),{padding:[10,10]})}
        })();
        </script>
        @if ($errors->has('zones.*') || $errors->has('new.*'))<div class="err">{{ $errors->first() }}</div>@endif
        <button class="btn" style="margin-top:10px">Guardar zonas de envío</button>
    </form>

    <h2 style="font-size:16px;color:var(--gd);margin:28px 0 4px">👩‍🍳 Pantalla de cocina</h2>
    <div class="shopform">
        <p class="meta" style="margin-top:0">Dirección privada para la cocina: solo muestra los pedidos que están <strong>En cocina</strong> (los que pasás a cocina desde el panel), sin precios ni pagos. Entra con la misma clave del panel. Pasásela solo a quien cocina.</p>
        <div class="frow">
            <input type="text" id="kurl" value="{{ route('kitchen') }}" readonly onclick="this.select()">
            <button type="button" class="btn ghost" id="kcopy">Copiar</button>
            <a class="btn ghost" style="text-decoration:none" href="{{ route('kitchen') }}" target="_blank" rel="noopener">Abrir</a>
        </div>
        <p class="meta" style="margin-bottom:0">Para cambiar la dirección: <em>SALADE_KITCHEN_PATH</em> en el .env del servidor.</p>
        <div style="border-top:1.5px dashed var(--line);margin:16px 0 10px"></div>
        <h3 style="font-size:15px;color:var(--gd);margin:0 0 4px">🖨 Ticket de cocina automático</h3>
        <p class="meta" style="margin-top:0">Cuando un pedido pasa a <strong>En cocina</strong>, se imprime solo su ticket en la impresora de la cocina. Sin precios; si es envío, abajo salen la dirección, el barrio y el teléfono del cliente.</p>
        <ol class="meta" style="margin:0 0 0 18px;padding:0;line-height:1.6">
            <li>En la computadora que tiene la impresora (conectada por USB), instalá el <strong>driver</strong> de la impresora en Windows, dejala como <strong>predeterminada</strong> y en sus Preferencias elegí el papel de <strong>80 mm</strong> (rollo) y el corte automático al final.</li>
            <li>Abrí Chrome con el acceso directo que lleva <code>--kiosk-printing</code> al final (así imprime sin preguntar). Pasos en la guía de abajo.</li>
            <li>Entrá a la pantalla de cocina y tocá <strong>🖨 Ticket automático</strong> (queda activo en esa computadora). Con <strong>Probar impresora</strong> sale un ticket de prueba.</li>
        </ol>
        <p class="meta" style="margin-bottom:0"><strong>Acceso directo de Chrome:</strong> clic derecho en el acceso directo de Chrome → Propiedades → en "Destino" agregá al final, después de las comillas y con un espacio: <code>--kiosk-printing</code>. Ancho del papel: 80 mm (para 58 mm, poné <em>SALADE_TICKET_MM=58</em> en el .env).</p>
    </div>
    <script>document.getElementById('kcopy').onclick=function(){var i=document.getElementById('kurl');i.select();try{navigator.clipboard.writeText(i.value)}catch(e){document.execCommand('copy')}this.textContent='¡Copiado!';var b=this;setTimeout(function(){b.textContent='Copiar'},2000)}</script>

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
