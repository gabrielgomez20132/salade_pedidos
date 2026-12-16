@extends('layout')
@section('content')
<style>
.kwrap{padding:14px 20px 40px;max-width:1500px;margin:0 auto}
.kchips{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:8px}
.kchip{background:#fff;border:1px solid var(--line);border-radius:99px;padding:6px 14px;font-size:15px}
.kchip.ok{background:#d8f0e0;border-color:#b9dfc6}
.ksec{font:700 28px/1 'Barlow Condensed',sans-serif;text-transform:uppercase;letter-spacing:.03em;color:var(--gd);margin:18px 0 12px;display:flex;align-items:center;gap:10px}
.ksec span{background:var(--g);color:#fff;border-radius:99px;font:700 16px/1 Inter,sans-serif;padding:6px 11px}
.kempty{background:#fff;border:2px dashed #cfd8c9;border-radius:16px;padding:34px;text-align:center;color:#5d6b61;font-size:19px}
.kgrid{display:grid;grid-template-columns:repeat(auto-fill,minmax(330px,1fr));gap:16px;align-items:start}
.kcard{background:#fff;border:1px solid var(--line);border-top:7px solid #e0a82e;border-radius:16px;padding:16px;box-shadow:0 2px 8px rgba(23,79,51,.1)}
.kcard.cooking{border-top-color:#2563eb}
.khead{display:flex;justify-content:space-between;gap:10px;align-items:flex-start}
.khead strong{font-size:21px;line-height:1.2}
.kmeta{color:#5d6b61;font-size:15px;margin-top:3px}
.ktime{background:#1f2a22;color:#fff;border-radius:12px;padding:6px 14px;font:700 30px/1.1 'Barlow Condensed',sans-serif;flex:none}
.knote{margin-top:10px;background:#fff8e1;border-radius:10px;padding:8px 12px;font-size:16px}
.kitems{list-style:none;margin:12px 0 0;padding:0}
.kitems li{display:flex;gap:14px;align-items:center;padding:12px 0;border-top:1px solid #edf1ea}
.kitems li form{margin:0;flex:none}
.kchk{width:54px;height:54px;border-radius:14px;border:3px solid var(--g);background:#fff;color:#fff;font-size:30px;font-weight:700;cursor:pointer;display:grid;place-items:center;padding:0}
.kitems li.done .kchk{background:var(--g)}
.kname{font-size:21px;line-height:1.25}
.kname em{display:block;color:#8a6100;font-size:17px;font-style:normal;font-weight:600;margin-top:2px}
.kdone{width:100%;margin-top:12px;padding:15px;border-radius:14px;border:2px solid var(--g);background:#fff;color:var(--g);font:700 19px Inter,sans-serif;cursor:pointer}
.kdone.all{background:var(--g);color:#fff}
.kitems li.done .kname{text-decoration:line-through;color:#8a958d}
.sound{background:rgba(255,255,255,.18);color:#fff;border:1.5px solid rgba(255,255,255,.7);border-radius:99px;padding:6px 14px;font:600 14px Inter,sans-serif;cursor:pointer}
@media(max-width:700px){.kwrap{padding:10px 12px 40px}.kgrid{grid-template-columns:1fr}}
</style>

<header class="top">
    <h1><a class="brand" href="{{ route('kitchen') }}"><img src="{{ asset('img/logo.png') }}" alt="Salade Gourmet"></a><span>Cocina</span></h1>
    <div class="datenav">
        <button type="button" class="sound" id="refBtn" title="Actualizar ahora">↻ Actualizar</button>
        <button type="button" class="sound" id="soundBtn">🔔 Activar sonido</button>
        <span id="clock" style="margin:0 10px"></span>
        <form method="post" action="{{ route('logout') }}" style="display:inline">@csrf
            <button class="btn ghost sm">Salir</button>
        </form>
    </div>
</header>

<div id="alerts"></div>

<div class="kwrap">
    <main id="board" data-sig="{{ md5($todo->pluck('id')->implode(',').'|'.$todo->max('updated_at')) }}">
        @include('kitchen._board')
    </main>
</div>

<script>
(function () {
    const board = document.getElementById('board'), alerts = document.getElementById('alerts'), btn = document.getElementById('soundBtn');
    const baseTitle = document.title; let ctx = null, orders = null, sig = null, flash = null;

    function unlock() {
        try { ctx = ctx || new (window.AudioContext || window.webkitAudioContext)(); if (ctx.state === 'suspended') ctx.resume(); btn.textContent = '🔔 Sonido activo'; } catch (e) {}
    }
    btn.addEventListener('click', () => { unlock(); beep(); });
    document.addEventListener('pointerdown', unlock, {once: true});

    function beep() {
        if (!ctx) return;
        [880, 1100].forEach((f, i) => {
            const o = ctx.createOscillator(), g = ctx.createGain(), t = ctx.currentTime + i * .28;
            o.connect(g); g.connect(ctx.destination); o.frequency.value = f;
            g.gain.setValueAtTime(.25, t); g.gain.exponentialRampToValueAtTime(.001, t + .25);
            o.start(t); o.stop(t + .25);
        });
    }
    function esc(t) { const d = document.createElement('div'); d.textContent = t == null ? '' : t; return d.innerHTML; }
    function stopFlash() { if (!alerts.children.length && flash) { clearInterval(flash); flash = null; document.title = baseTitle; } }
    function alertBox(html) {
        const b = document.createElement('div'); b.className = 'alertbar';
        b.innerHTML = html + '<button type="button" class="x">Entendido</button>';
        b.querySelector('.x').onclick = () => { b.remove(); stopFlash(); };
        alerts.appendChild(b); window.scrollTo({top: 0, behavior: 'smooth'});
        if (!flash) { let on = false; flash = setInterval(() => { document.title = (on = !on) ? '🔔 ¡Pedido nuevo!' : baseTitle; }, 900); }
    }

    document.getElementById('refBtn').addEventListener('click', () => poll(true));
    async function poll(force) {
        try {
            const s = await (await fetch('{{ route('panel.estado') }}', {headers: {'Accept': 'application/json'}})).json();
            if (orders !== null && s.orders > orders) { beep(); alertBox('🛎 <strong>Pedido nuevo:</strong> ' + esc(s.order_who || '')); }
            orders = s.orders;
            if ((sig !== null && s.sig !== sig) || force) board.innerHTML = await (await fetch('{{ route('kitchen.board') }}')).text();
            sig = s.sig;
        } catch (e) {}
    }
    poll();
    setInterval(poll, 8000);
    setInterval(() => { document.getElementById('clock').textContent = new Date().toLocaleTimeString('es-AR', {hour: '2-digit', minute: '2-digit'}); }, 1000);
})();
</script>
@endsection
