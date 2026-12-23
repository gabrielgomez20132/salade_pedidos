@extends('layout')
@section('content')
<header class="top">
    <h1><a class="brand" href="{{ route('panel') }}" title="Volver al panel"><img src="{{ asset('img/logo.png') }}" alt="Salade Gourmet"></a><span>Salade Gourmet — Pedidos</span></h1>
    <div class="datenav">
        <form method="get" action="{{ route('panel') }}" class="datenav">
            <input type="date" name="fecha" value="{{ $fecha->toDateString() }}" onchange="this.form.submit()">
            @unless ($fecha->isToday()) <a class="btn ghost sm" href="{{ route('panel') }}" style="text-decoration:none">Hoy</a> @endunless
        </form>
        <a class="btn ghost sm" href="{{ route('sales') }}" style="text-decoration:none;margin-left:8px">Ventas</a>
        <a class="btn ghost sm" href="{{ route('products') }}" style="text-decoration:none;margin-left:4px">Carta y precios</a>
        <a class="btn ghost sm" href="{{ route('settings') }}" style="text-decoration:none;margin-left:4px">Configuraciones</a>
        <a class="btn ghost sm" href="{{ route('receipts.pending') }}" style="text-decoration:none;margin-left:4px" title="Pedidos sin comprobante">Comprobantes @if ($missingReceipts)<b class="cnt">{{ $missingReceipts }}</b>@endif</a>
        <span id="clock" style="margin:0 8px"></span>
        <form method="post" action="{{ route('logout') }}" style="display:inline">@csrf
            <button class="btn ghost sm">Salir</button>
        </form>
    </div>
</header>

@if (session('ok')) <div class="flash">✅ {{ session('ok') }}</div> @endif
@if (session('warn')) <div class="flash" style="background:#fff3cd;color:#8a6100">⚠ {{ session('warn') }}</div> @endif

<section class="newbox">
    <details @if ($errors->any()) open @endif>
        <summary>➕ Nuevo pedido</summary>
        <form method="post" action="{{ route('orders.store') }}" id="nf" class="nf">@csrf
            @if ($errors->any())
                <p class="err">{{ $errors->first() }}</p>
            @endif

            <h4>1 · ¿Qué pidió?</h4>
            <div class="npickrow">
                <button type="button" class="btn" id="nPick">🛒 Elegir productos</button>
                <span id="nSummary" class="nsum">Todavía no elegiste nada</span>
            </div>
            <input name="notes" value="{{ old('notes') }}" maxlength="500" placeholder="Aclaraciones (ej: ibérica sin tomate, sin cebolla…)" style="margin-top:8px;width:100%">

            <h4>2 · ¿Quién es?</h4>
            <div class="newgrid">
                <input name="customer_name" value="{{ old('customer_name') }}" placeholder="Nombre">
                <input name="phone" value="{{ old('phone') }}" placeholder="Teléfono (opcional)" inputmode="tel">
            </div>

            <h4>3 · Retiro o envío</h4>
            <div class="ntype">
                <label><input type="radio" name="delivery_type" value="retiro" @checked(old('delivery_type', 'retiro') === 'retiro')><span>🏪 Retiro</span></label>
                <label><input type="radio" name="delivery_type" value="envio" @checked(old('delivery_type') === 'envio')><span>🛵 Envío</span></label>
            </div>
            <div id="nEnvio" class="newgrid" hidden>
                <input name="address" value="{{ old('address') }}" placeholder="Dirección">
                <input name="neighborhood" value="{{ old('neighborhood') }}" placeholder="Barrio (opcional)">
                <input name="address_ref" value="{{ old('address_ref') }}" maxlength="160" placeholder="Referencia (opcional): portón negro, primer piso…">
                <select name="delivery_zone_id" id="nZone">
                    <option value="">Zona de envío…</option>
                    @foreach ($zones as $z)<option value="{{ $z->id }}" data-price="{{ $z->price }}" @selected((string) old('delivery_zone_id') === (string) $z->id)>{{ $z->name }} · $ {{ number_format($z->price, 0, ',', '.') }}</option>@endforeach
                </select>
                <input type="number" name="delivery_fee" id="nFee" min="0" step="1" value="{{ old('delivery_fee') }}" placeholder="Costo envío $ (se completa solo)" title="Se completa con la zona; podés cambiarlo">
            </div>

            <h4>4 · ¿Cuándo?</h4>
            <div class="newgrid">
                <input type="date" name="delivery_date" value="{{ old('delivery_date', $fecha->toDateString()) }}" title="Fecha del pedido">
                <input type="time" name="scheduled_time" value="{{ old('scheduled_time') }}" title="Horario (opcional)">
            </div>

            <details class="nwa" @if (old('raw_text')) open @endif>
                <summary>📋 ¿Te escribieron por WhatsApp? Pegá el mensaje (opcional)</summary>
                <textarea name="raw_text" rows="3" placeholder="Pegá acá el mensaje. Si falta el nombre, el retiro/envío o el horario, el sistema lo completa desde el mensaje.">{{ old('raw_text') }}</textarea>
            </details>

            <div class="nfoot">
                <div class="ntotal">Total: <strong id="nTotal">$ 0</strong><small id="nSub"></small></div>
                <button class="btn">Guardar pedido</button>
            </div>
            <dialog id="dlgPick">
                <div class="phead"><strong>🛒 Elegí los productos</strong><button type="button" class="px" id="nPickX" aria-label="Cerrar">✕</button></div>
                <div class="pbody">
                    @foreach ($menu as $cat)
                <div class="ncat">{{ $cat['label'] }}</div>
                <div class="ngrid">
                @foreach ($cat['products'] as $p)
                    <div class="nprod" data-price="{{ $p->price }}">
                        <span class="nn">{{ $p->name }}</span>
                        <span class="np">$ {{ number_format($p->price, 0, ',', '.') }}</span>
                        <span class="nstep">
                            <button type="button" class="nminus" aria-label="Quitar uno">−</button>
                            <input type="number" name="qty[{{ $p->id }}]" value="{{ old('qty.'.$p->id, 0) }}" min="0" max="50" inputmode="numeric" aria-label="Cantidad de {{ $p->name }}">
                            <button type="button" class="nplus" aria-label="Agregar uno">+</button>
                        </span>
                    </div>
                @endforeach
                </div>
            @endforeach
                </div>
                <div class="pfoot"><span class="ptot">Subtotal: <strong id="nPickTot">$ 0</strong></span><button type="button" class="btn" id="nPickOk">Listo ✔</button></div>
            </dialog>
            
        </form>
        <style>
                        .nf h4{margin:14px 0 6px;font:700 14px 'Nunito','Inter',sans-serif;color:var(--gd)}
            .ncat{display:inline-block;margin:10px 0 5px;padding:3px 12px;border-radius:999px;font:800 12px 'Inter',sans-serif;letter-spacing:.04em;text-transform:uppercase;background:#dff1e4;color:#2f8a57}
            .ngrid{display:grid;grid-template-columns:repeat(4,1fr);gap:8px;--cb:#dff1e4;--cl:#7bc496}
            .npickrow{display:flex;align-items:center;gap:12px;flex-wrap:wrap}
            .nsum{flex:1;min-width:200px;font-size:14px;color:var(--mut)}.nsum.has{color:var(--tx);font-weight:600}
            #dlgPick{width:min(1150px,95vw);max-height:92vh;border:0;border-radius:16px;padding:0;overflow:hidden;box-shadow:0 20px 60px rgba(0,0,0,.35)}
            #dlgPick[open]{display:flex;flex-direction:column}
            #dlgPick::backdrop{background:rgba(20,35,25,.55)}
            #dlgPick .phead{display:flex;align-items:center;justify-content:space-between;padding:14px 20px;border-bottom:1px solid var(--line);font-size:17px}
            #dlgPick .px{border:0;background:none;font-size:20px;cursor:pointer;color:var(--mut)}
            #dlgPick .pbody{padding:6px 20px 14px;overflow:auto;flex:1}
            #dlgPick .pfoot{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 20px;border-top:1px solid var(--line);background:#f7faf5}
            #dlgPick .ptot{font-size:18px}
            #dlgPick .pfoot .btn{padding:11px 28px;font-size:16px}
            .nprod{display:flex;flex-direction:column;gap:3px;padding:5px 8px;border:1px solid var(--line);border-left:4px solid var(--cl,var(--line));border-radius:9px}
            .nprod.on{background:var(--cb,#eef7f0);border-color:var(--cl,var(--g))}
            .nprod .nn{font-size:13px;font-weight:600;line-height:1.2;min-height:2.4em;display:flex;align-items:center}
            .nprod .np{color:var(--mut);font-size:12px;white-space:nowrap}
            .nprod{position:relative}
            .nprod .np{position:absolute;top:6px;right:8px}
            .nprod .nn{padding-right:52px}
            .nstep{display:inline-flex;align-items:center;gap:4px;align-self:flex-start}
            .nstep button{width:24px;height:24px;border-radius:50%;border:1px solid var(--g);background:#fff;color:var(--g);font:700 15px/1 'Inter',sans-serif;cursor:pointer;padding:0}
            .nstep button.nplus{background:var(--g);color:#fff}
            .nstep input{width:34px;min-width:0;text-align:center;padding:0;font:700 13px 'Inter',sans-serif;height:24px;box-sizing:border-box;border-radius:6px}
            .nstep input::-webkit-outer-spin-button,.nstep input::-webkit-inner-spin-button{-webkit-appearance:none;margin:0}
            .nstep input[type=number]{-moz-appearance:textfield}
            @media(max-width:900px){.ngrid{grid-template-columns:repeat(3,1fr)}}
            @media(max-width:600px){.ngrid{grid-template-columns:repeat(2,1fr)}}
            .ntype{display:flex;gap:10px;margin-bottom:8px}
            .ntype label{flex:1}
            .ntype input{position:absolute;opacity:0;pointer-events:none}
            .ntype span{display:block;text-align:center;padding:11px;border:2px solid var(--line);border-radius:12px;font-weight:700;cursor:pointer}
            .ntype input:checked+span{border-color:var(--g);background:#eef7f0;color:var(--gd)}
            .nwa{margin-top:12px}.nwa summary{font-size:14px;color:var(--mut)}.nwa textarea{width:100%;margin-top:6px}
            .nfoot{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-top:14px;padding-top:12px;border-top:1px dashed var(--line);flex-wrap:wrap}
            .ntotal{font-size:18px}.ntotal small{display:block;font-size:12px;color:var(--mut)}
            .nfoot .btn{padding:12px 22px;font-size:16px}
            [hidden]{display:none!important}
        </style>
        <script>
        (function(){
            var f=document.getElementById('nf'); if(!f) return;
            var money=function(n){return '$ '+Math.round(n).toLocaleString('es-AR')};
            var rows=f.querySelectorAll('.nprod'), env=document.getElementById('nEnvio'),
                zone=document.getElementById('nZone'), fee=document.getElementById('nFee');
            function isEnvio(){var r=f.querySelector('input[name=delivery_type]:checked');return r&&r.value==='envio'}
            function calc(){
                var items=0,units=0;
                rows.forEach(function(r){var q=parseInt(r.querySelector('input').value,10)||0;
                    r.classList.toggle('on',q>0);items+=q*parseInt(r.dataset.price,10);units+=q});
                var ship=isEnvio()?(parseInt(fee.value,10)||0):0;
                var names=[];rows.forEach(function(r){var q=parseInt(r.querySelector('input').value,10)||0;if(q>0)names.push(q+'× '+r.querySelector('.nn').textContent.trim())});
                var sm=document.getElementById('nSummary');sm.textContent=names.length?names.join('  ·  '):'Todavía no elegiste nada';sm.classList.toggle('has',names.length>0);
                document.getElementById('nPickTot').textContent=money(items);
                document.getElementById('nTotal').textContent=money(items+ship);
                document.getElementById('nSub').textContent=units?(units+' producto'+(units>1?'s':'')+' · '+money(items)+(ship?' + envío '+money(ship):'')):'Elegí los productos con + y −';
            }
            function toggle(){env.hidden=!isEnvio();calc()}
            f.addEventListener('click',function(e){
                var b=e.target.closest('.nminus,.nplus'); if(!b) return;
                var i=b.parentNode.querySelector('input'),v=parseInt(i.value,10)||0;
                i.value=Math.max(0,Math.min(50,v+(b.classList.contains('nplus')?1:-1)));calc();
            });
            f.addEventListener('input',calc);
            f.querySelectorAll('input[name=delivery_type]').forEach(function(r){r.addEventListener('change',toggle)});
            zone.addEventListener('change',function(){var o=zone.selectedOptions[0];fee.value=(o&&o.dataset.price)?o.dataset.price:'';calc()});
            var dlg=document.getElementById('dlgPick');
            document.getElementById('nPick').addEventListener('click',function(){dlg.showModal()});
            ['nPickX','nPickOk'].forEach(function(id){document.getElementById(id).addEventListener('click',function(){dlg.close()})});
            dlg.addEventListener('click',function(e){if(e.target===dlg)dlg.close()});
            dlg.addEventListener('keydown',function(e){if(e.key==='Enter'){e.preventDefault();dlg.close()}});
            toggle();
        })();
        </script>
    </details>
</section>

<dialog id="dlgRcp">
    <div class="rhead"><strong id="rcpTitle">Comprobante</strong><button type="button" class="rx" id="rcpClose" aria-label="Cerrar">✕</button></div>
    <div class="rbody" id="rcpBody"></div>
    <div class="rfoot"><button type="button" class="btn ghost" id="rcpZoom">🔍 Ampliar</button><a class="btn" id="rcpDl" href="#">⬇ Descargar</a><button type="button" class="btn ghost" id="rcpClose2">Cerrar</button></div>
</dialog>

<div id="alerts" aria-live="polite"></div>

<div class="boardwrap">
    <div class="tools">
        <div class="refwrap"><button type="button" class="refbtn" id="refBtn" title="Actualizar ahora" aria-label="Actualizar"><span class="ri">↻</span></button><small id="stamp"></small></div>
        <div class="search" id="search">
        <span class="mag" aria-hidden="true">🔍</span>
        <input type="search" id="q" placeholder="Buscar: nombre, teléfono, #pedido, plato…" autocomplete="off" aria-label="Buscar pedidos">
        <div class="sres" id="sres" hidden></div>
    </div>
    </div>
    <main id="board" data-sig="{{ $signature }}">
        @include('panel._board')
    </main>
</div>

<script>
(function () {
    const q = document.getElementById('q'), res = document.getElementById('sres'), box = document.getElementById('search');
    let timer = null, seq = 0;
    const esc = t => { const d = document.createElement('div'); d.textContent = t == null ? '' : t; return d.innerHTML; };
    const hide = () => { res.hidden = true; };

    async function run() {
        const term = q.value.trim();
        if (!term) { hide(); return; }
        const my = ++seq;
        try {
            const r = await (await fetch('{{ route('panel.search') }}?q=' + encodeURIComponent(term), {headers: {'Accept': 'application/json'}})).json();
            if (my !== seq) return;
            if (!r.results.length) { res.innerHTML = '<div class="snone">Sin resultados para “' + esc(term) + '”</div>'; res.hidden = false; return; }
            res.innerHTML = r.results.map(o =>
                '<a class="srow" data-id="' + o.id + '" href="' + esc(o.url) + '">' +
                '<div class="s1"><strong>#' + o.id + ' · ' + esc(o.name) + '</strong><span class="st st-' + o.state + '">' + esc(o.status) + '</span></div>' +
                '<div class="s2">' + esc(o.date) + (o.time ? ' · ' + esc(o.time) : '') + (o.type ? ' · ' + esc(o.type) : '') +
                (o.phone ? ' · 📱 ' + esc(o.phone) : '') + (o.total ? ' · ' + esc(o.total) : '') + (o.paid ? ' · 💲 Pagado' : '') + '</div>' +
                (o.items ? '<div class="s3">' + esc(o.items) + '</div>' : '') + '</a>'
            ).join('') + (r.more ? '<div class="snone">Hay más resultados: escribí algo más para acotar.</div>' : '');
            res.hidden = false;
        } catch (e) {}
    }
    q.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(run, 250); });
    q.addEventListener('focus', () => { if (q.value.trim() && res.innerHTML) res.hidden = false; });
    q.addEventListener('keydown', e => {
        if (e.key === 'Escape') { q.value = ''; hide(); q.blur(); }
        if (e.key === 'Enter') { e.preventDefault(); const a = res.querySelector('.srow'); if (a) a.click(); else run(); }
    });
    function goTo(id) {
        const c = document.getElementById('o' + id);
        if (!c) { if (window.alertBox) window.alertBox('ℹ️ El pedido <strong>#' + id + '</strong> no aparece en el tablero (probablemente está cancelado).'); return; }
        c.scrollIntoView({behavior: 'smooth', block: 'center', inline: 'center'});
        c.classList.remove('hl'); void c.offsetWidth; c.classList.add('hl');
        setTimeout(() => c.classList.remove('hl'), 3000);
    }
    res.addEventListener('click', e => {
        const a = e.target.closest('.srow'); if (!a) return;
        const u = new URL(a.href, location.href);
        if (u.pathname + u.search === location.pathname + location.search) {   // misma fecha: no recarga, baja directo
            e.preventDefault(); hide(); goTo(a.dataset.id);
        } else { setTimeout(hide, 50); }                                      // otra fecha: navega y baja al cargar
    });
    const m = location.hash.match(/^#o(\d+)$/);
    if (m) setTimeout(() => goTo(m[1]), 350);
    document.addEventListener('click', e => { if (!box.contains(e.target)) hide(); });
})();
(function () {
    const dlg = document.getElementById('dlgRcp'), body = document.getElementById('rcpBody');
    document.addEventListener('click', e => {
        const a = e.target.closest('.js-rcp'); if (!a) return;
        e.preventDefault();
        document.getElementById('rcpTitle').textContent = a.dataset.title;
        document.getElementById('rcpDl').href = a.dataset.dl;
        body.innerHTML = a.dataset.pdf === '1'
            ? '<iframe src="' + a.href + '"></iframe>'
            : '<img src="' + a.href + '" alt="Comprobante">';
        setZoom(false); zoomBtn.hidden = a.dataset.pdf === '1';
        dlg.showModal();
    });
    const zoomBtn = document.getElementById('rcpZoom');
    const setZoom = on => { body.classList.toggle('zoomed', on); zoomBtn.textContent = on ? '🔍 Reducir' : '🔍 Ampliar'; if (!on) body.scrollTo(0, 0); };
    zoomBtn.onclick = () => setZoom(!body.classList.contains('zoomed'));
    body.addEventListener('click', e => { if (e.target.tagName === 'IMG') setZoom(!body.classList.contains('zoomed')); });
    const close = () => { dlg.close(); body.innerHTML = ''; setZoom(false); };
    document.getElementById('rcpClose').onclick = close;
    document.getElementById('rcpClose2').onclick = close;
    dlg.addEventListener('click', e => { if (e.target === dlg) close(); });
    dlg.addEventListener('close', () => { body.innerHTML = ''; });
})();
(function () {
    const board = document.getElementById('board');
    let sig = board.dataset.sig, orders = null, receipt = null;
    const baseTitle = document.title; let flash = null;
    const alerts = document.getElementById('alerts');

    function esc(t) { const d = document.createElement('div'); d.textContent = t; return d.innerHTML; }
    function alertBox(html, id) {
        const b = document.createElement('div'); b.className = 'alertbar'; b.innerHTML = html + '<button type="button" class="x">Entendido</button>';
        // se cierra solo a los 20 segundos (o antes, con "Entendido"); si el mouse esta encima, espera
        let timer = null, closed = false;
        const close = () => { if (closed) return; closed = true; clearTimeout(timer); b.style.transition = 'opacity .4s'; b.style.opacity = '0'; setTimeout(() => { b.remove(); stopFlash(); }, 400); };
        const arm = () => { clearTimeout(timer); timer = setTimeout(close, 20000); };
        b.querySelector('.x').onclick = close;
        b.addEventListener('mouseenter', () => clearTimeout(timer)); b.addEventListener('mouseleave', arm); arm();
        alerts.appendChild(b); window.scrollTo({top: 0, behavior: 'smooth'});
        if (!flash) { let on = false; flash = setInterval(() => { document.title = (on = !on) ? '🔔 ¡Novedad! — Pedidos' : baseTitle; }, 900); }
        if (id) b.querySelector('.go')?.addEventListener('click', e => { e.preventDefault(); document.getElementById('o' + id)?.scrollIntoView({behavior: 'smooth', block: 'center'}); b.querySelector('.x').click(); });
    }
    window.alertBox = alertBox;
    function stopFlash() { if (!alerts.children.length && flash) { clearInterval(flash); flash = null; document.title = baseTitle; } }

    function beep() {
        try {
            const c = new (window.AudioContext || window.webkitAudioContext)();
            const o = c.createOscillator(), g = c.createGain();
            o.connect(g); g.connect(c.destination); o.frequency.value = 880;
            g.gain.setValueAtTime(.2, c.currentTime);
            g.gain.exponentialRampToValueAtTime(.001, c.currentTime + .6);
            o.start(); o.stop(c.currentTime + .6);
        } catch (e) {}
    }

    function typing() {
        const a = document.activeElement;
        return a && board.contains(a) && /INPUT|TEXTAREA|SELECT/.test(a.tagName) && a.value !== a.defaultValue;
    }

    const stamp = document.getElementById('stamp'), refBtn = document.getElementById('refBtn');
    const mark = ok => { stamp.textContent = ok ? 'Actualizado ' + new Date().toLocaleTimeString('es-AR', {hour: '2-digit', minute: '2-digit'}) : '⚠ Sin conexión'; };
    refBtn.addEventListener('click', async () => {
        if (typing() && !confirm('Estás escribiendo en un pedido: si actualizás se pierde lo que escribiste. ¿Actualizar igual?')) return;
        refBtn.classList.add('spin'); await poll(true); setTimeout(() => refBtn.classList.remove('spin'), 400);
    });

    async function poll(force) {
        try {
            const s = await (await fetch('{{ route('panel.estado') }}', {headers: {'Accept': 'application/json'}})).json();
            if (orders !== null && s.orders > orders) { beep(); alertBox('🛎 <strong>Llegó un pedido nuevo:</strong> ' + esc(s.order_who || '')); }
            orders = s.orders;
            if (receipt !== null && s.receipt && s.receipt !== receipt) {
                beep();
                alertBox('🧾 <strong>Llegó un comprobante:</strong> ' + esc(s.receipt_who || '') + ' <a href="#" class="go">Ir al pedido</a>', s.receipt_id);
            }
            receipt = s.receipt || 0;
            if (s.sig !== sig && !typing() || force) {
                const abiertos = [...board.querySelectorAll('details.more[open]')].map(d => d.closest('.card').id);
                board.innerHTML = await (await fetch('{{ route('panel.board', ['fecha' => $fecha->toDateString()]) }}')).text();
                abiertos.forEach(id => { const d = document.querySelector('#' + id + ' details.more'); if (d) d.open = true; });
                sig = s.sig;
            }
            mark(true);
        } catch (e) { mark(false); }
    }

    mark(true);
    setInterval(poll, 10000);
    setInterval(() => {
        document.getElementById('clock').textContent =
            new Date().toLocaleTimeString('es-AR', {hour: '2-digit', minute: '2-digit'});
    }, 1000);
})();
</script>
@endsection
