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
        <form method="post" action="{{ route('orders.store') }}">@csrf
            @if ($errors->any())
                <p class="err">{{ $errors->first() }}</p>
            @endif
            <div class="newgrid">
                <div class="full">
                    <label>Mensaje del cliente (pegalo desde WhatsApp Web; el sistema completa nombre, retiro/envío y horario)</label>
                    <textarea name="raw_text" rows="4" placeholder="Pegá acá el mensaje…">{{ old('raw_text') }}</textarea>
                </div>
                <div class="full">
                    <label>Qué pidió (opcional: si lo dejás vacío lo leo del mensaje). Uno por línea, con el nombre de la carta: <em>2 ibérica sin tomate</em>, <em>1 wrap pollo</em>, <em>tarta de choclo</em></label>
                    <textarea name="items" rows="3" placeholder="2 ibérica sin tomate&#10;1 wrap pollo&#10;1 tarta de choclo">{{ old('items') }}</textarea>
                </div>
                <input name="customer_name" value="{{ old('customer_name') }}" placeholder="Nombre (opcional si está en el mensaje)">
                <input name="phone" value="{{ old('phone') }}" placeholder="Teléfono (opcional)">
                <select name="delivery_type">
                    <option value="">Retiro/Envío (opcional)…</option>
                    <option value="retiro" @selected(old('delivery_type') === 'retiro')>Retiro</option>
                    <option value="envio" @selected(old('delivery_type') === 'envio')>Envío</option>
                </select>
                <input type="time" name="scheduled_time" value="{{ old('scheduled_time') }}" title="Horario">
                <input name="address" value="{{ old('address') }}" placeholder="Dirección (si es envío)">
                <input name="neighborhood" value="{{ old('neighborhood') }}" placeholder="Barrio (si es envío)">
                <select name="delivery_zone_id" onchange="var o=this.selectedOptions[0];if(o&&o.dataset.price){this.form.delivery_fee.value=o.dataset.price}">
                    <option value="">Zona de envío (si es envío)…</option>
                    @foreach ($zones as $z)<option value="{{ $z->id }}" data-price="{{ $z->price }}" @selected((string) old('delivery_zone_id') === (string) $z->id)>{{ $z->name }} · $ {{ number_format($z->price, 0, ',', '.') }}</option>@endforeach
                </select>
                <input type="number" name="delivery_fee" min="0" step="1" value="{{ old('delivery_fee') }}" placeholder="Costo envío $" title="Se suma al total del pedido">
                <input type="date" name="delivery_date" value="{{ old('delivery_date', $fecha->toDateString()) }}" title="Fecha del pedido">
            </div>
            <p><button class="btn">Guardar pedido</button></p>
        </form>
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
        b.querySelector('.x').onclick = () => { b.remove(); stopFlash(); };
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
