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
                <input type="date" name="delivery_date" value="{{ old('delivery_date', $fecha->toDateString()) }}" title="Fecha del pedido">
            </div>
            <p><button class="btn">Guardar pedido</button></p>
        </form>
    </details>
</section>

<dialog id="dlgRcp">
    <div class="rhead"><strong id="rcpTitle">Comprobante</strong><button type="button" class="rx" id="rcpClose" aria-label="Cerrar">✕</button></div>
    <div class="rbody" id="rcpBody"></div>
    <div class="rfoot"><a class="btn" id="rcpDl" href="#">⬇ Descargar</a><button type="button" class="btn ghost" id="rcpClose2">Cerrar</button></div>
</dialog>

<div id="alerts" aria-live="polite"></div>

<main id="board" data-sig="{{ $signature }}">
    @include('panel._board')
</main>

<script>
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
        dlg.showModal();
    });
    const close = () => { dlg.close(); body.innerHTML = ''; };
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

    async function poll() {
        try {
            const s = await (await fetch('{{ route('panel.estado') }}', {headers: {'Accept': 'application/json'}})).json();
            if (orders !== null && s.orders > orders) { beep(); alertBox('🛎 <strong>Llegó un pedido nuevo:</strong> ' + esc(s.order_who || '')); }
            orders = s.orders;
            if (receipt !== null && s.receipt && s.receipt !== receipt) {
                beep();
                alertBox('🧾 <strong>Llegó un comprobante:</strong> ' + esc(s.receipt_who || '') + ' <a href="#" class="go">Ir al pedido</a>', s.receipt_id);
            }
            receipt = s.receipt || 0;
            if (s.sig !== sig && !typing()) {
                board.innerHTML = await (await fetch('{{ route('panel.board', ['fecha' => $fecha->toDateString()]) }}')).text();
                sig = s.sig;
            }
        } catch (e) {}
    }

    setInterval(poll, 10000);
    setInterval(() => {
        document.getElementById('clock').textContent =
            new Date().toLocaleTimeString('es-AR', {hour: '2-digit', minute: '2-digit'});
    }, 1000);
})();
</script>
@endsection
