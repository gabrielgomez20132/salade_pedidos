<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#1f6b43">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>Salade Gourmet · Carta y pedidos</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
:root{--g:#1f6b43;--gd:#174f33;--bg:#f5f7f0;--paper:#fff;--line:#e0e7da;--tx:#1d2b22;--mut:#5d6b61;--leaf:#e4f0de;--warn:#fff1c9;--warnt:#7a5400;--err:#fde2e2;--errt:#9b1c1c;--r:16px}
*{box-sizing:border-box}
[hidden]{display:none!important}
html{scroll-behavior:smooth;scroll-padding-top:70px}
body{margin:0;font:16px/1.45 'Inter',system-ui,Segoe UI,Roboto,sans-serif;background:var(--bg);color:var(--tx);padding-bottom:calc(96px + env(safe-area-inset-bottom));-webkit-text-size-adjust:100%}
body:has(dialog[open]){overflow:hidden}
button,input,select,textarea{font:inherit;color:inherit}
:focus-visible{outline:3px solid #f0b429;outline-offset:2px}

/* Encabezado */
.hero{background:var(--g);color:#fff;padding:30px 18px 26px;text-align:center}
.hero .kicker{margin:0 0 4px;font-size:14px;opacity:.9;font-style:italic}
.hero h1{margin:0;font:700 clamp(40px,11vw,64px)/1 'Barlow Condensed',sans-serif;letter-spacing:.03em;text-transform:uppercase}
.facts{list-style:none;margin:16px auto 0;padding:0;display:flex;flex-wrap:wrap;justify-content:center;gap:8px;max-width:760px}
.facts li{background:rgba(255,255,255,.14);border-radius:99px;padding:6px 14px;font-size:13px}

/* Categorías */
nav.cats{position:sticky;top:0;z-index:20;background:var(--bg);border-bottom:1px solid var(--line)}
nav.cats .in{display:flex;gap:8px;overflow-x:auto;padding:10px 14px;max-width:1000px;margin:0 auto;scrollbar-width:none}
nav.cats .in::-webkit-scrollbar{display:none}
nav.cats a{flex:none;background:var(--paper);border:1px solid var(--line);border-radius:99px;padding:9px 16px;color:var(--gd);text-decoration:none;font-weight:600;font-size:14px}
nav.cats a.on{background:var(--g);border-color:var(--g);color:#fff}

/* Carta */
main{max-width:1000px;margin:0 auto;padding:6px 14px 10px}
h2.cat{margin:30px 0 4px;font:700 28px/1.1 'Barlow Condensed',sans-serif;letter-spacing:.04em;text-transform:uppercase;color:var(--gd)}
.catnote{margin:2px 0 10px;background:var(--leaf);color:var(--gd);border-radius:10px;padding:8px 12px;font-size:13px}
.grid{display:grid;grid-template-columns:1fr;gap:10px;margin-top:10px}
@media(min-width:820px){.grid{grid-template-columns:1fr 1fr;gap:12px}}
.card{display:flex;align-items:stretch;gap:12px;width:100%;text-align:left;background:var(--paper);border:1px solid var(--line);border-radius:var(--r);padding:14px;cursor:pointer;transition:border-color .15s,box-shadow .15s}
.card:hover{border-color:var(--g);box-shadow:0 2px 10px rgba(31,107,67,.12)}
.card .body{flex:1;min-width:0}
.thumb{flex:none;width:88px;height:88px;border-radius:12px;overflow:hidden;background:var(--leaf);align-self:center}
.thumb img{display:block;width:100%;height:100%;object-fit:cover}
.hero-img{display:block;width:100%;aspect-ratio:16/10;object-fit:cover;border-radius:14px;margin:0 0 14px;background:var(--leaf)}
.hero-img.full{width:min(100%,42vh);aspect-ratio:1;margin:0 auto 14px}
.card .name{display:block;font-weight:700;font-size:18px;line-height:1.2}
.card .ing{display:block;margin:5px 0 0;font-size:13px;color:var(--mut)}
.card .side{display:flex;flex-direction:column;justify-content:space-between;align-items:flex-end;gap:8px;flex:none}
.price{font-weight:700;font-size:18px;color:var(--gd);white-space:nowrap}
.pill{display:inline-flex;align-items:center;justify-content:center;width:42px;height:42px;border-radius:50%;background:var(--g);color:#fff;font-size:26px;line-height:1}

/* Botones */
.btn{border:0;background:var(--g);color:#fff;border-radius:12px;min-height:48px;padding:0 20px;font-weight:700;font-size:16px;cursor:pointer}
.btn:hover{background:var(--gd)}
.btn:disabled{background:#a9bfb1;cursor:not-allowed}
.btn.ghost{background:var(--paper);color:var(--gd);border:1.5px solid var(--g)}
.btn.sm{min-height:36px;padding:0 12px;font-size:14px;border-radius:9px}
.step{width:44px;height:44px;border-radius:12px;border:1.5px solid var(--g);background:var(--paper);color:var(--gd);font-size:24px;line-height:1;cursor:pointer;flex:none}
.step.s{width:36px;height:36px;font-size:20px;border-radius:9px}

/* Barra del pedido */
.cartfab{position:fixed;top:var(--fab-top,150px);right:12px;z-index:40;width:48px;height:48px;border-radius:50%;border:0;background:#fff;color:var(--gd);box-shadow:0 4px 14px rgba(0,0,0,.28);display:grid;place-items:center;cursor:pointer;padding:0}
.cartfab svg{width:26px;height:26px}
.cartfab .dot{position:absolute;top:-5px;right:-5px;min-width:22px;height:22px;padding:0 6px;box-sizing:border-box;border-radius:99px;background:#e53935;color:#fff;font:700 12px/22px system-ui,sans-serif;text-align:center;box-shadow:0 0 0 2px #fff}
.cartfab .dot[hidden]{display:none}
.card.off{opacity:.55;filter:grayscale(.7);cursor:not-allowed}
.card.off .pill{background:#b9c2bb}
.offtag{display:inline-block;margin-top:3px;font-size:12px;font-weight:700;color:#a12626}
.catnote.warnnote{background:#fdecec;color:#8c1d1d}
.cartfab.bump{animation:fabbump .5s}
@keyframes fabbump{0%{transform:scale(1)}30%{transform:scale(1.3)}60%{transform:scale(.92)}100%{transform:scale(1)}}
.cartbar{position:fixed;left:0;right:0;bottom:0;z-index:30;padding:10px 14px calc(10px + env(safe-area-inset-bottom));background:linear-gradient(transparent,var(--bg) 40%)}
.cartbar .btn{display:flex;justify-content:space-between;align-items:center;width:100%;max-width:560px;margin:0 auto;min-height:54px;box-shadow:0 6px 18px rgba(23,79,51,.35)}
.badge{background:#fff;color:var(--gd);border-radius:99px;min-width:26px;padding:1px 8px;font-size:14px;text-align:center;margin-right:10px}

/* Ventanas (hoja inferior en celular, centrada en escritorio) */
dialog{border:0;padding:0;background:var(--paper);color:var(--tx);width:100%;max-width:560px;max-height:92dvh;margin:auto auto 0;border-radius:22px 22px 0 0;overflow:hidden}
dialog::backdrop{background:rgba(15,30,20,.55)}
dialog[open]{display:flex}
@media(min-width:640px){dialog{margin:auto;border-radius:22px;max-height:88dvh}}
/* El pedido se despliega como panel lateral desde la derecha */
#dlgCart{margin:0 0 0 auto;width:min(460px,100vw);max-width:none;height:100dvh;max-height:100dvh;border-radius:20px 0 0 20px;box-shadow:-8px 0 30px rgba(0,0,0,.25)}
#dlgCart[open]{animation:drawerIn .28s ease-out}
#dlgCart[open]::backdrop{animation:fadeIn .28s ease-out}
@keyframes drawerIn{from{transform:translateX(100%)}to{transform:none}}
@keyframes fadeIn{from{opacity:0}to{opacity:1}}
@media(max-width:480px){#dlgCart{border-radius:0}}
.sheet{display:flex;flex-direction:column;width:100%;min-height:0;max-height:inherit}
.sh-head{display:flex;gap:10px;align-items:flex-start;justify-content:space-between;padding:16px 16px 10px;border-bottom:1px solid var(--line)}
.sh-head h3{margin:0;font-size:20px;line-height:1.2}
.sh-head p{margin:3px 0 0;font-size:13px;color:var(--mut)}
.x{flex:none;width:40px;height:40px;border-radius:50%;border:0;background:#eef2ea;font-size:24px;line-height:1;cursor:pointer;color:var(--mut)}
.sh-body{flex:1;min-height:0;overflow-y:auto;overflow-x:hidden;padding:12px 16px;overscroll-behavior:contain}
.sh-foot{display:flex;gap:12px;align-items:center;padding:12px 16px calc(12px + env(safe-area-inset-bottom));border-top:1px solid var(--line);background:var(--paper)}
.sh-foot .btn{flex:1}
.stepper{display:flex;align-items:center;gap:10px}
.stepper strong{min-width:20px;text-align:center;font-size:18px}
.blk{margin:0 0 16px;min-width:0}
.blk h4{margin:0 0 8px;font-size:13px;letter-spacing:.06em;text-transform:uppercase;color:var(--gd)}
.hint{font-size:13px;color:var(--mut);margin:0 0 8px}

/* Opciones táctiles */
.chips{display:flex;flex-wrap:wrap;gap:8px}
.chip{position:relative}
.chip input{position:absolute;opacity:0;inset:0;width:100%;height:100%;margin:0;cursor:pointer}
.chip span{display:inline-block;padding:10px 14px;border-radius:99px;border:1.5px solid var(--line);background:var(--paper);font-size:15px;min-height:44px;line-height:22px}
.chip input:checked+span{background:var(--g);border-color:var(--g);color:#fff;font-weight:600}
.chip input:focus-visible+span{outline:3px solid #f0b429;outline-offset:2px}
.chip.ing input:not(:checked)+span{background:#f1f1ee;color:#8a948d;text-decoration:line-through;border-color:#e4e4df}
.seg{display:grid;grid-template-columns:1fr 1fr;gap:8px}
.seg label{position:relative;display:block}
.seg input{position:absolute;opacity:0;inset:0;width:100%;height:100%;margin:0;cursor:pointer}
.seg span{display:block;border:1.5px solid var(--line);border-radius:14px;padding:12px;text-align:center;font-weight:600;background:var(--paper);min-height:64px}
.seg small{display:block;font-weight:400;color:var(--mut);font-size:12px;margin-top:2px}
.seg input:checked+span{border-color:var(--g);background:var(--leaf);color:var(--gd);box-shadow:inset 0 0 0 1px var(--g)}
.seg input:focus-visible+span{outline:3px solid #f0b429;outline-offset:2px}

/* Formularios */
.field{margin:0 0 12px;min-width:0}
.field label{display:block;font-weight:600;font-size:14px;margin-bottom:5px}
.field input,.field select,.field textarea{display:block;width:100%;min-width:0;min-height:48px;padding:11px 12px;border:1.5px solid #cdd8c7;border-radius:12px;background:#fff;font-size:16px}
.field textarea{resize:vertical}
.field input:focus,.field select:focus,.field textarea:focus{border-color:var(--g);outline:none;box-shadow:0 0 0 3px rgba(31,107,67,.18)}
.two{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:10px}
.two>*{min-width:0}
/* iPhone: el campo de fecha trae un ancho propio y se montaba sobre el horario */
.field input[type=date],.field select{-webkit-appearance:none;appearance:none;max-width:100%;min-width:0;text-align:left}
.field input[type=date]::-webkit-date-and-time-value{text-align:left;min-height:1.3em}
.field select{background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='%23174f33' stroke-width='3' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M6 9l6 6 6-6'/%3E%3C/svg%3E");background-repeat:no-repeat;background-position:right 12px center;padding-right:34px}
@media(max-width:380px){.two{grid-template-columns:1fr}}

/* Mi pedido */
.line{display:grid;grid-template-columns:56px minmax(0,1fr) auto;gap:6px 12px;align-items:start;padding:12px 0;border-bottom:1px solid var(--line)}
.line:last-child{border-bottom:0}
.line .ph{width:56px;height:56px;border-radius:10px;object-fit:cover;background:var(--leaf);display:grid;place-items:center;font-size:24px}
.line .t{min-width:0}
.line .t small{display:block;color:var(--warnt);font-size:13px;margin-top:2px}
.line .price{font-weight:700;white-space:nowrap}
.line .ctl{grid-column:2 / 4;display:flex;justify-content:space-between;align-items:center}
.step.del{display:grid;place-items:center;border-color:#e53935;color:#e53935;padding:0}
.step.del svg{width:20px;height:20px}
.step.del:hover{background:#fdecea}
.total{display:flex;justify-content:space-between;font-size:20px;font-weight:700;margin:10px 0 14px;padding-top:10px;border-top:2px solid var(--line)}
.alert{border-radius:12px;padding:10px 14px;margin:0 0 14px;font-size:14px;background:var(--warn);color:var(--warnt)}
.alert.err{background:var(--err);color:var(--errt)}
.alert ul{margin:6px 0 0;padding-left:18px}
.toast{position:fixed;left:50%;bottom:calc(92px + env(safe-area-inset-bottom));transform:translateX(-50%);background:#1d2b22;color:#fff;padding:10px 18px;border-radius:99px;font-size:14px;z-index:60;opacity:0;pointer-events:none;transition:opacity .2s}
.toast.on{opacity:1}
footer{text-align:center;color:var(--mut);font-size:13px;padding:26px 16px 10px;max-width:600px;margin:0 auto}
</style>
</head>
<body>

<header class="hero">
    <p class="kicker">Elaboradas y diseñadas por nutricionista</p>
    <h1>Salade Gourmet</h1>
    <ul class="facts">
        <li>Lunes a viernes · 11 a 14:30 y 19 a 22 hs</li>
        <li>Retiro: {{ $shop['address'] }}</li>
        <li>Te lo llevamos a domicilio</li>
    </ul>
</header>

<nav class="cats" aria-label="Categorías de la carta"><div class="in" id="catnav">
    @foreach ($categories as $c) <a href="#cat-{{ $c['key'] }}" data-cat="{{ $c['key'] }}">{{ explode(' (', $c['label'])[0] }}</a> @endforeach
</div></nav>

@if ($errors->any())
    <main><div class="alert err" role="alert" style="margin-top:14px">
        <strong>No pudimos tomar el pedido:</strong>
        <ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div></main>
@endif

<main id="menu"></main>

<footer>
    Los pedidos se confirman por WhatsApp.<br>
    Transferencias: alias <strong>{{ $shop['alias'] }}</strong> · Titular {{ $shop['titular'] }}
</footer>

<button class="cartfab" id="cartFab" type="button" aria-label="Ver mi pedido">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="20" r="1.6"/><circle cx="18" cy="20" r="1.6"/><path d="M2 3h3l2.6 12.4a2 2 0 0 0 2 1.6h7.7a2 2 0 0 0 2-1.5L21 8H6"/></svg>
    <span class="dot" id="fabCount" hidden>0</span>
</button>

<div class="cartbar" id="cartbar" hidden>
    <button class="btn" id="openCart" type="button"><span><span class="badge" id="cbCount">0</span>Ver mi pedido</span><span id="cbTotal"></span></button>
</div>
<div class="toast" id="toast" role="status" aria-live="polite"></div>

{{-- Elegir y personalizar un plato --}}
<dialog id="dlgProduct" aria-labelledby="pName">
    <div class="sheet">
        <div class="sh-head">
            <div><h3 id="pName"></h3><p id="pDesc"></p></div>
            <button class="x" type="button" data-close aria-label="Cerrar">×</button>
        </div>
        <div class="sh-body">
            <img class="hero-img" id="pImg" alt="" hidden>
            <div id="pChoices"></div>
            <div class="blk" id="pIngBox">
                <h4>Ingredientes</h4>
                <p class="hint">Tocá los que no querés y se quitan.</p>
                <div class="chips" id="pIng"></div>
            </div>
            <div class="field" id="pNoteBox"><label for="pNote">Aclaración (opcional)</label><input type="text" id="pNote" maxlength="80" placeholder="Ej: poco aderezo"></div>
        </div>
        <div class="sh-foot">
            <div class="stepper"><button class="step" type="button" id="qMinus" aria-label="Menos">−</button><strong id="qVal" aria-live="polite">1</strong><button class="step" type="button" id="qPlus" aria-label="Más">+</button></div>
            <button class="btn" type="button" id="pAdd">Agregar</button>
        </div>
    </div>
</dialog>

{{-- Mi pedido + datos --}}
<dialog id="dlgCart" aria-labelledby="cTitle">
    <form class="sheet" method="post" action="{{ route('menu.store') }}" id="orderForm">
        @csrf
        <div class="sh-head">
            <div><h3 id="cTitle">Mi pedido</h3><p>Revisá y completá tus datos</p></div>
            <button class="x" type="button" data-close aria-label="Cerrar">×</button>
        </div>
        <div class="sh-body">
            <div class="blk"><div id="cLines"></div>
                <div id="feeRow" hidden style="display:flex;justify-content:space-between;font-size:15px;padding:8px 0;border-top:1px dashed var(--line)"></div>
                <div class="total"><span>Total</span><span id="cTotal"></span></div></div>

            <div class="blk">
                <h4>¿Cómo lo recibís?</h4>
                <div class="seg">
                    <label><input type="radio" name="delivery_type" value="retiro" @checked(old('delivery_type', 'retiro') === 'retiro')><span>Retiro<small>por el local</small></span></label>
                    <label><input type="radio" name="delivery_type" value="envio" @checked(old('delivery_type') === 'envio')><span>Envío<small>a domicilio</small></span></label>
                </div>
                <p class="hint" style="margin-top:8px" id="retiroHint">Retirás en {{ $shop['address'] }}.</p>
                <p class="hint" style="margin-top:8px" id="envioHint" hidden>@if ($map) Escribí tu dirección y barrio, y tocá «Ubicar en el mapa»: marcamos el lugar y ves el costo del envío. Podés mover el pin si hace falta. @else El costo del envío depende de la distancia: elegí tu zona más abajo y se suma al total. @endif</p>
                
                <div class="field" id="addrBox" hidden style="margin-top:8px"><label for="address">Dirección de entrega</label><input type="text" id="address" name="address" value="{{ old('address') }}" placeholder="Calle, número, piso/depto" autocomplete="street-address"></div>
                <div class="field" id="barrioBox" hidden style="margin-top:8px"><label for="neighborhood">Barrio (opcional)</label><input type="text" id="neighborhood" name="neighborhood" value="{{ old('neighborhood') }}" maxlength="120" placeholder="Ej: Centro, Barrio Norte…" autocomplete="off"></div>
                <div class="field" id="refBox" hidden style="margin-top:8px"><label for="address_ref">Referencia para encontrar la casa (opcional)</label><input type="text" id="address_ref" name="address_ref" value="{{ old('address_ref') }}" maxlength="160" placeholder="Ej: portón negro, primer piso, frente a la plaza" autocomplete="off"></div>
                @if ($map)
                <div class="field" id="mapBox" hidden style="margin-top:8px">
                    <button type="button" class="btn" id="locateBtn" style="width:100%;margin-bottom:8px">📍 Ubicar en el mapa</button>
                    <div id="mapEl" style="height:280px;border-radius:12px;border:1.5px solid var(--line);overflow:hidden;background:#e8efe6"></div>
                    <p id="mapMsg" class="hint" style="margin:6px 0 0">Escribí tu dirección y tocá «Ubicar en el mapa». Si no la encontramos, tocá el mapa donde recibís el pedido.</p>
                    <input type="hidden" name="lat" id="mapLat" value="{{ old('lat') }}"><input type="hidden" name="lng" id="mapLng" value="{{ old('lng') }}">
                </div>
                @endif
                @unless ($map)
                <div class="field" id="zoneBox" hidden style="margin-top:8px"><label for="delivery_zone_id">Zona de envío</label>
                    <select id="delivery_zone_id" name="delivery_zone_id">
                        <option value="">Elegí tu zona…</option>
                        @foreach ($zones as $z) <option value="{{ $z->id }}" @selected((string) old('delivery_zone_id') === (string) $z->id)>{{ $z->name }} · $ {{ number_format($z->price, 0, ',', '.') }}</option> @endforeach
                    </select>
                    <p class="hint" style="margin:6px 0 0">Elegí según la distancia aproximada desde la avenida. Si hay alguna diferencia, el local te avisa.</p></div>
                @endunless
            </div>

            <div class="blk">
                <h4>¿Cuándo?</h4>
                <div class="two">
                    <div class="field"><label for="delivery_date">Día</label><input type="date" id="delivery_date" name="delivery_date" value="{{ old('delivery_date') }}" required></div>
                    <div class="field"><label for="scheduled_time">Horario</label>
                        <select id="scheduled_time" name="scheduled_time" required>
                            @foreach ($times as $t) <option value="{{ $t }}" @selected(old('scheduled_time') === $t)>{{ $t }} hs</option> @endforeach
                        </select></div>
                </div>
                <div class="alert" id="timeNote" role="status" hidden></div>
                <div class="alert" id="cWarn" hidden></div>
            </div>

            <div class="blk">
                <h4>Tus datos</h4>
                <div class="field"><label for="customer_name">Nombre y/o apellido de quien está a cargo del pedido</label><input type="text" id="customer_name" name="customer_name" value="{{ old('customer_name') }}" required maxlength="120" autocomplete="name"></div>
                <div class="field"><label for="phone">Tu WhatsApp</label><input type="tel" inputmode="tel" id="phone" name="phone" value="{{ old('phone') }}" required maxlength="40" placeholder="Ej: 383 4 123456" autocomplete="tel"></div>
                <div class="field"><label for="notes">Aclaraciones para todo el pedido (opcional)</label><textarea id="notes" name="notes" rows="2" maxlength="500">{{ old('notes') }}</textarea></div>
                <p class="hint">Podés pagar por transferencia al alias <strong>{{ $shop['alias'] }}</strong> o pagar en el local. Lo elegís en el paso siguiente.</p>
            </div>
            <input type="hidden" name="cart" id="cartField">
        </div>
        <div class="sh-foot"><button class="btn" id="submitBtn" type="submit">Confirmar pedido</button></div>
    </form>
</dialog>

<script>
const DATA = {{ \Illuminate\Support\Js::from($categories) }};
const LEAD = {{ \App\Models\Setting::leadMinutes() }};
const SERVER_ERRORS = {{ $errors->any() ? 'true' : 'false' }};
const TARTA_DAYS = [2, 4]; // martes y jueves
// Fecha y hora del SERVIDOR (no la del celular del cliente)
const SERVER = { date: '{{ $serverDate }}', minutes: {{ (int) $serverMinutes }}, at: Date.now() };
const serverMinutes = () => Math.min(1439, SERVER.minutes + Math.floor((Date.now() - SERVER.at) / 60000));
const money = n => '$ ' + Number(n).toLocaleString('es-AR');
const esc = s => String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const $ = id => document.getElementById(id);

const products = {};
DATA.forEach(c => c.products.forEach(p => { p.cat = c.key; products[p.id] = p; }));

let cart = [];
try { cart = JSON.parse(localStorage.getItem('salade_cart') || '[]').filter(l => products[l.pid]); } catch (e) {}
const save = () => { try { localStorage.setItem('salade_cart', JSON.stringify(cart)); } catch (e) {} };

let toastT;
function toast(msg) {
  const t = $('toast'); t.textContent = msg; t.classList.add('on');
  clearTimeout(toastT); toastT = setTimeout(() => t.classList.remove('on'), 1600);
}

// ---------- Carta ----------
const NOTES = {
  ensalada: 'Podés cambiar la base y quitar ingredientes al elegir.',
  caliente: 'Podés cambiar la base y quitar ingredientes al elegir.',
  wrap: 'Todos vienen acompañados de mayonesa.',
  sandwich: 'Cada pack trae 2 sandwiches. Lo que quites se saca de los dos; si es de uno solo, escribilo en la aclaración.',
  tarta: 'Se hacen solo martes y jueves. Van con ensalada de base de repollo morado, tomate, zanahoria y lechuga.',
};
$('menu').innerHTML = DATA.map(c => `
  <section aria-labelledby="h-${c.key}">
    <h2 class="cat" id="cat-${c.key}"><span id="h-${c.key}">${esc(c.label)}</span></h2>
    ${NOTES[c.key] ? `<p class="catnote" id="note-${c.key}">${esc(NOTES[c.key])}</p>` : ''}
    <div class="grid">
    ${c.products.map(p => {
      const ing = p.tarta ? '' : (p.ingredients.length
        ? (c.key === 'sandwich' && p.desc ? p.desc + ': ' : '') + p.ingredients.join(', ') + (p.choices.length ? ' · ' + p.choices.map(g => g.options.join(' o ')).join(' · ') : '')
        : (p.desc || p.choices.map(g => g.options.join(', ')).join(' · ')));
      return `
      <button type="button" class="card" data-add="${p.id}" ${p.tarta ? 'data-tarta="1"' : ''} aria-label="Elegir ${esc(p.name)}, ${money(p.price)}">
        ${p.image ? `<span class="thumb"><img src="${esc(p.image)}" alt="" loading="lazy"></span>` : ''}<span class="body"><span class="name">${esc(p.name.replace(/^(Ensalada|Caliente) /, ''))}</span>${p.tarta ? '<span class="offtag" hidden>No disponible este día</span>' : ''}${ing ? `<span class="ing">${esc(ing)}</span>` : ''}</span>
        <span class="side"><span class="price">${money(p.price)}</span><span class="pill" aria-hidden="true">+</span></span>
      </button>`;
    }).join('')}
    </div>
  </section>`).join('');

// Resaltar la categoría visible
const links = [...document.querySelectorAll('#catnav a')];
const io = new IntersectionObserver(es => es.forEach(e => {
  if (!e.isIntersecting) return;
  const key = e.target.id.replace('cat-', '');
  links.forEach(a => a.classList.toggle('on', a.dataset.cat === key));
  const on = links.find(a => a.dataset.cat === key);
  if (on) $('catnav').scrollTo({ left: on.offsetLeft - 20, behavior: 'smooth' });
}), { rootMargin: '-80px 0px -70% 0px' });
document.querySelectorAll('h2.cat').forEach(h => io.observe(h));

// ---------- Ventanas ----------
document.querySelectorAll('[data-close]').forEach(b => b.addEventListener('click', () => b.closest('dialog').close()));
['dlgProduct', 'dlgCart'].forEach(id => $(id).addEventListener('click', e => { if (e.target === $(id)) $(id).close(); }));

let current = null, qty = 1;
const updAdd = () => { $('qVal').textContent = qty; $('pAdd').textContent = 'Agregar · ' + money(current.price * qty); };

document.addEventListener('click', e => {
  const b = e.target.closest('[data-add]'); if (!b) return;
  if (b.classList.contains('off')) { toast('Las tartas se hacen solo martes y jueves'); return; }
  const p = products[b.dataset.add]; current = p; qty = 1;
  $('pName').textContent = p.name;
  $('pDesc').textContent = (p.tarta ? 'Viene con ensalada de base. Solo martes y jueves. ' : (p.desc ? p.desc.replace(/\.?\s*$/, '. ') : '')) + money(p.price);
  $('pNote').value = '';
  $('pNoteBox').hidden = p.cat === 'bebida' && p.choices.length > 0;   // jugos: solo se elige el sabor
  const im = $('pImg'); im.hidden = !p.image; im.src = p.image || ''; im.alt = p.image ? 'Foto de ' + p.name : '';
  im.classList.toggle('full', p.cat === 'sandwich');   // los sandwiches van apilados: foto cuadrada, sin recortar
  $('pChoices').innerHTML = p.choices.map((g, gi) => `
    <div class="blk"><h4>${esc(g.label)}</h4>
      <div class="chips">${g.options.map((o, oi) => `<label class="chip"><input type="radio" name="ch${gi}" value="${esc(o)}" ${oi === 0 ? 'checked' : ''}><span>${esc(o)}</span></label>`).join('')}</div>
    </div>`).join('');
  const ing = p.tarta ? [] : p.ingredients;
  $('pIngBox').hidden = ing.length === 0;
  $('pIng').innerHTML = ing.map((i, ii) => `<label class="chip ing"><input type="checkbox" data-ing="${ii}" checked><span>${esc(i)}</span></label>`).join('');
  updAdd();
  $('dlgProduct').showModal();
  $('dlgProduct').querySelector('.sh-body').scrollTop = 0;
});
$('qMinus').onclick = () => { qty = Math.max(1, qty - 1); updAdd(); };
$('qPlus').onclick = () => { qty = Math.min(50, qty + 1); updAdd(); };
$('pAdd').onclick = () => {
  const p = current, choices = {};
  p.choices.forEach((g, gi) => { choices[g.label] = document.querySelector(`input[name=ch${gi}]:checked`).value; });
  const removed = [...document.querySelectorAll('#pIng input[data-ing]')].filter(i => !i.checked).map(i => p.ingredients[i.dataset.ing]);
  cart.push({ pid: p.id, qty, choices, removed, note: $('pNote').value.trim() });
  save(); render(); $('dlgProduct').close();
  bumpFab();
  toast(qty + '× ' + p.name + ' agregado');
};

// ---------- Pedido ----------
const lineText = l => {
  const bits = [...Object.values(l.choices || {}), ...(l.removed || []).map(r => 'sin ' + r.toLowerCase())];
  if (l.note) bits.push(l.note);
  return bits.join(' · ');
};
const total = () => cart.reduce((s, l) => s + products[l.pid].price * l.qty, 0);
const MAP = @json($map);
const ZONES = @json($zones->mapWithKeys(fn ($z) => [$z->id => ['name' => $z->name, 'price' => (int) $z->price]]));
let mapZone = null, mapPoint = null, leafletMap = null, pinMarker = null, geoAbort = null;
const zoneNow = () => { const f = document.getElementById('orderForm'); if (!f || f.delivery_type.value !== 'envio') return null; if (MAP) return mapZone; return ZONES[f.delivery_zone_id.value] || null; };
const grand = () => total() + (zoneNow() ? zoneNow().price : 0);
function updateFee() {
  const z = zoneNow();
  const pending = !z && MAP && form.delivery_type.value === 'envio';
  const show = !!z || pending;
  $('feeRow').hidden = !show; $('feeRow').style.display = show ? 'flex' : 'none';
  if (z) $('feeRow').innerHTML = '<span>Envío · ' + esc(z.name) + '</span><span class="price">' + money(z.price) + '</span>';
  else if (pending) $('feeRow').innerHTML = '<span>Envío</span><span style="font-size:13px;color:var(--mut);text-align:right">' + (mapPoint ? 'a coordinar por WhatsApp' : 'se calcula al ubicar tu dirección') + '</span>';
  else $('feeRow').innerHTML = '';
  $('cTotal').textContent = money(grand());
}
const count = () => cart.reduce((s, l) => s + l.qty, 0);

function render() {
  $('cartbar').hidden = cart.length === 0;
  $('cbCount').textContent = count();
  $('fabCount').textContent = count();
  $('fabCount').hidden = count() === 0;
  $('cbTotal').textContent = money(total());
  $('cLines').innerHTML = cart.length ? cart.map((l, i) => `
    <div class="line">
      ${products[l.pid].image ? `<img class="ph" src="${esc(products[l.pid].image)}" alt="" loading="lazy">` : '<div class="ph" aria-hidden="true">🥗</div>'}
      <div class="t"><strong>${esc(products[l.pid].name)}</strong>${lineText(l) ? `<small>${esc(lineText(l))}</small>` : ''}</div>
      <span class="price">${money(products[l.pid].price * l.qty)}</span>
      <div class="ctl">
        <span class="stepper"><button type="button" class="step s" data-dec="${i}" aria-label="Menos">−</button><strong>${l.qty}</strong><button type="button" class="step s" data-inc="${i}" aria-label="Más">+</button></span>
        <button type="button" class="step s del" data-del="${i}" aria-label="Quitar del pedido" title="Quitar del pedido"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14M10 11v6M14 11v6"/></svg></button>
      </div>
    </div>`).join('')
    : '<p>Todavía no elegiste nada.</p>';
  updateFee();
  validate();
}
document.addEventListener('click', e => {
  const inc = e.target.closest('[data-inc]'), dec = e.target.closest('[data-dec]'), del = e.target.closest('[data-del]');
  if (del) { const i = +del.dataset.del; const nm = products[cart[i].pid].name; cart.splice(i, 1); toast(nm + ' quitado del pedido'); }
  else if (inc) { const l = cart[+inc.dataset.inc]; l.qty = Math.min(50, l.qty + 1); }
  else if (dec) { const i = +dec.dataset.dec; cart[i].qty--; if (cart[i].qty < 1) cart.splice(i, 1); }
  else return;
  save(); render();
  if (!cart.length) $('dlgCart').close();
});
function bumpFab() { const f = $('cartFab'); f.classList.remove('bump'); void f.offsetWidth; f.classList.add('bump'); }
$('cartFab').onclick = () => { if (!cart.length) { toast('Todavía no agregaste nada'); return; } render(); $('dlgCart').showModal(); };
$('openCart').onclick = () => { render(); $('dlgCart').showModal(); };

// ---------- Datos del pedido ----------
const form = $('orderForm'), dateEl = $('delivery_date');
const localDate = s => new Date(s + 'T12:00:00');
const iso = d => new Date(d.getTime() - d.getTimezoneOffset() * 60000).toISOString().slice(0, 10);

const today = localDate(SERVER.date);
dateEl.min = SERVER.date;
if (!dateEl.value) { const d = new Date(today); while ([0, 6].includes(d.getDay())) d.setDate(d.getDate() + 1); dateEl.value = iso(d); }

// Tartas: solo se pueden pedir los martes y jueves del día elegido (por defecto, hoy según el servidor)
function applyTartas() {
  const d = dateEl.value ? localDate(dateEl.value) : today, ok = TARTA_DAYS.includes(d.getDay());
  document.querySelectorAll('.card[data-tarta]').forEach(c => {
    c.classList.toggle('off', !ok); c.setAttribute('aria-disabled', String(!ok));
    const t = c.querySelector('.offtag'); if (t) t.hidden = ok;
  });
}
// ---- Mapa de envio (solo si el local lo activo en Configuraciones) ----
const distM = (a, b, c, d) => { const R = 6371000, t = Math.PI / 180, x = (c - a) * t, y = (d - b) * t, h = Math.sin(x / 2) ** 2 + Math.cos(a * t) * Math.cos(c * t) * Math.sin(y / 2) ** 2; return 2 * R * Math.asin(Math.min(1, Math.sqrt(h))); };
const zoneFor = (lat, lng) => { const d = distM(MAP.lat, MAP.lng, lat, lng); return MAP.zones.find(z => z.r >= d) || null; };
let leafletLoading = false;
function loadLeaflet(cb) {
  if (window.L) return cb();
  if (leafletLoading) return; leafletLoading = true;
  const css = document.createElement('link'); css.rel = 'stylesheet'; css.href = 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css'; document.head.appendChild(css);
  const js = document.createElement('script'); js.src = 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js'; js.onload = cb;
  js.onerror = () => { leafletLoading = false; $('mapMsg').textContent = 'No se pudo cargar el mapa. Revisá tu conexión e intentá de nuevo.'; };
  document.head.appendChild(js);
}
function mapStatus() {
  const m = $('mapMsg'); if (!m) return;
  if (!mapPoint) { m.style.color = ''; m.textContent = 'Tocá el mapa donde recibís el pedido.'; }
  else if (mapZone) { m.style.color = 'var(--g)'; m.textContent = '📍 ' + mapZone.name + ' · envío ' + money(mapZone.price); }
  else { m.style.color = '#8a5a00'; m.textContent = '📍 Queda fuera de nuestra zona de envío. Podés pedir igual: el costo del envío lo coordinamos por WhatsApp.'; }
}
let addrAuto = true;   // la direccion la completo el mapa (no la escribio el cliente)
let locating = false, locTimer = null;
async function locateTyped() {
  if (locating) return;
  const addr = $('address').value.trim(), barrio = $('neighborhood').value.trim();
  if (addr.length < 4) { $('mapMsg').style.color = '#b3261e'; $('mapMsg').textContent = 'Escribí tu dirección (calle y número) y volvé a tocar «Ubicar en el mapa».'; $('address').focus(); return; }
  if (!leafletMap) { initMap(); setTimeout(locateTyped, 600); return; }
  locating = true;
  const btn = $('locateBtn'); btn.disabled = true; btn.textContent = 'Buscando…';
  const city = 'San Fernando del Valle de Catamarca, Catamarca, Argentina';
  const tries = [addr + ', ' + city, addr + ', ' + (barrio ? barrio + ', ' : '') + city];
  let hit = null;
  for (const q of tries) {
    try {
      const r = await fetch('https://nominatim.openstreetmap.org/search?format=jsonv2&limit=1&countrycodes=ar&accept-language=es&q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json' } });
      const j = await r.json();
      if (j && j[0]) {
        const la = parseFloat(j[0].lat), lo = parseFloat(j[0].lon);
        if (distM(MAP.lat, MAP.lng, la, lo) < 15000) { hit = { la, lo }; break; }   // solo si cae en la ciudad
      }
    } catch (e) { /* sin internet: cae al aviso de abajo */ }
  }
  btn.disabled = false; btn.textContent = '📍 Ubicar en el mapa'; locating = false;
  if (hit) {
    leafletMap.setView([hit.la, hit.lo], 17);
    setPin(hit.la, hit.lo, false);
    const m = $('mapMsg'); if (mapZone) m.textContent += ' · Si el pin no está en tu casa, movelo.';
  } else {
    $('mapMsg').style.color = '#b3261e';
    $('mapMsg').textContent = 'No encontramos esa dirección. Tocá en el mapa el lugar donde recibís el pedido.';
  }
}
async function reverseGeocode(lat, lng) {
  if (geoAbort) geoAbort.abort(); geoAbort = new AbortController();
  try {
    const r = await fetch('https://nominatim.openstreetmap.org/reverse?format=jsonv2&addressdetails=1&zoom=18&accept-language=es&lat=' + lat + '&lon=' + lng, { signal: geoAbort.signal, headers: { 'Accept': 'application/json' } });
    const a = (await r.json()).address || {};
    const street = [a.road || a.pedestrian || a.footway || '', a.house_number || ''].join(' ').trim();
    const barrio = a.suburb || a.neighbourhood || a.quarter || a.city_district || '';
    const aEl = $('address'), bEl = $('neighborhood');
    if (street && (!aEl.value.trim() || addrAuto)) { aEl.value = street; addrAuto = true; }
    if (barrio && !bEl.value.trim()) bEl.value = barrio;
    if (street && !a.house_number && addrAuto) { aEl.focus(); aEl.setSelectionRange(street.length, street.length); }
  } catch (e) { /* sin internet o cancelado: la direccion se escribe a mano */ }
}
function setPin(lat, lng, geocode) {
  mapPoint = { lat, lng }; mapZone = zoneFor(lat, lng);
  $('mapLat').value = lat.toFixed(7); $('mapLng').value = lng.toFixed(7);
  const icon = L.divIcon({ className: '', iconSize: [0, 0], html: '<div style="width:40px;text-align:center;font-size:32px;line-height:32px;transform:translate(-50%,-100%)">📍</div>' });
  if (pinMarker) pinMarker.setLatLng([lat, lng]);
  else { pinMarker = L.marker([lat, lng], { icon, draggable: true }).addTo(leafletMap); pinMarker.on('dragend', () => { const p = pinMarker.getLatLng(); setPin(p.lat, p.lng, true); }); }
  mapStatus(); validate();
  if (geocode) reverseGeocode(lat, lng);
}
function initMap() {
  if (!MAP) return;
  if (leafletMap) { setTimeout(() => leafletMap.invalidateSize(), 60); return; }
  loadLeaflet(() => {
    if (leafletMap) return;
    leafletMap = L.map('mapEl').setView([MAP.lat, MAP.lng], 14);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(leafletMap);
    const far = Math.max(...MAP.zones.map(z => z.r));
    const ring = L.circle([MAP.lat, MAP.lng], { radius: far, color: '#1f6b43', weight: 2, dashArray: '6 6', fillOpacity: 0.05, interactive: false }).addTo(leafletMap);
    leafletMap.fitBounds(ring.getBounds(), { padding: [6, 6] });   // getBounds() solo anda con el circulo ya agregado al mapa
    leafletMap.on('click', e => setPin(e.latlng.lat, e.latlng.lng, true));
    const ol = parseFloat($('mapLat').value), og = parseFloat($('mapLng').value);
    if (!isNaN(ol) && !isNaN(og)) setPin(ol, og, false);
    setTimeout(() => leafletMap.invalidateSize(), 60);
  });
}
function toggleAddr() {
  const envio = form.delivery_type.value === 'envio';
  $('addrBox').hidden = !envio; $('barrioBox').hidden = !envio; $('refBox').hidden = !envio; $('address').required = envio;
  if (MAP) { $('mapBox').hidden = !envio; if (envio) initMap(); }
  else { $('zoneBox').hidden = !envio; $('delivery_zone_id').required = envio; }
  $('envioHint').hidden = !envio; $('retiroHint').hidden = envio;
}
const ALL_TIMES = [...$('scheduled_time').options].map(o => o.value);
/** Arma la lista de horarios segun la hora actual. Devuelve false si por hoy ya no queda ninguno. */
function refreshTimes(isToday) {
  const sel = $('scheduled_time'), limit = serverMinutes() + LEAD, before = sel.value;
  const ok = ALL_TIMES.filter(t => { const [h, m] = t.split(':').map(Number); return !isToday || h * 60 + m >= limit; });
  // los que no llegan se ven en gris y no se pueden elegir; queda marcado el primero disponible
  const key = ok.join();
  if (sel.dataset.ok !== key) {
    sel.dataset.ok = key;
    sel.innerHTML = (ok.length ? '' : '<option value="">Sin horarios por hoy</option>')
      + ALL_TIMES.map(t => ok.includes(t) ? `<option value="${t}">${t} hs</option>` : `<option value="${t}" disabled>${t} hs · no disponible</option>`).join('');
    sel.value = ok.includes(before) ? before : (ok[0] || '');
  }
  return ok.length > 0;
}
function validate() {
  const msgs = [], d = dateEl.value ? localDate(dateEl.value) : null;
  if (d && [0, 6].includes(d.getDay())) msgs.push('Atendemos de lunes a viernes: elegí otro día.');
  if (d && cart.some(l => products[l.pid].tarta) && !TARTA_DAYS.includes(d.getDay())) msgs.push('Las tartas se hacen solo martes y jueves: cambiá el día o quitalas del pedido.');
  // Horarios del mismo día: se bloquean los que no llegan con la anticipación mínima
  const isToday = d && iso(d) === SERVER.date;
  if (!refreshTimes(isToday)) msgs.push('Por hoy ya no tomamos pedidos: elegí otro día.');
  applyTartas();
  const w = $('cWarn'); w.hidden = !msgs.length; w.innerHTML = msgs.map(esc).join('<br>');
  $('submitBtn').disabled = !cart.length || msgs.length > 0;
  updateFee();
  $('submitBtn').textContent = cart.length ? 'Confirmar pedido · ' + money(grand()) : 'Confirmar pedido';
}
form.addEventListener('change', () => { toggleAddr(); validate(); });
// La hora corre aunque el cliente no toque nada: se revisa la lista cada 20 segundos y al volver a la pagina.
// Si el horario que habia elegido dejo de estar disponible, se le avisa que cambio.
function tickTimes() {
  const sel = $('scheduled_time'), before = sel.value;
  validate();
  if (before && sel.value !== before) {
    $('timeNote').textContent = sel.value ? `Las ${before} ya no están disponibles: pasamos tu pedido a las ${sel.value} hs. Podés cambiarlo.` : '';
    $('timeNote').hidden = !sel.value;
  }
}
setInterval(tickTimes, 20000);
document.addEventListener('visibilitychange', () => { if (!document.hidden) tickTimes(); });
$('scheduled_time').addEventListener('change', () => { $('timeNote').hidden = true; });
dateEl.addEventListener('change', () => { $('timeNote').hidden = true; });
form.addEventListener('submit', () => { $('cartField').value = JSON.stringify(cart); });
// El carrito queda siempre DEBAJO de la barra de categorias: la sigue al bajar y se detiene cuando la barra queda fija arriba
const tabsBar = document.querySelector('nav.cats');
let fabRaf = 0;
const placeFab = () => {
  fabRaf = 0;
  const bottom = tabsBar ? Math.max(0, tabsBar.getBoundingClientRect().bottom) : 64;
  document.documentElement.style.setProperty('--fab-top', (bottom + 10) + 'px');
};
const queueFab = () => { if (!fabRaf) fabRaf = requestAnimationFrame(placeFab); };
placeFab(); addEventListener('scroll', queueFab, { passive: true }); addEventListener('resize', queueFab);
if (window.ResizeObserver && tabsBar) new ResizeObserver(queueFab).observe(tabsBar);
if (MAP) {
  $('locateBtn').addEventListener('click', locateTyped);
  $('address').addEventListener('input', () => {
    addrAuto = false; clearTimeout(locTimer);
    if ($('address').value.trim().length >= 6) locTimer = setTimeout(locateTyped, 1300);   // busca solo cuando deja de escribir
  });
  $('address').addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); locateTyped(); } });
}
toggleAddr(); render();
if (SERVER_ERRORS && cart.length) $('dlgCart').showModal();
</script>
</body>
</html>
