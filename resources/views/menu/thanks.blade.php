<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Pedido recibido · Salade Gourmet</title>
<style>
body{margin:0;font:16px/1.45 system-ui,Segoe UI,Roboto,sans-serif;background:#f4f6ef;color:#1d2b22}
header{background:#1f6b43;color:#fff;text-align:center;padding:20px 16px}
header h1{margin:0;font-size:26px;text-transform:uppercase;letter-spacing:.03em}
main{max-width:560px;margin:0 auto;padding:16px}
.card{background:#fff;border:1px solid #dce4d6;border-radius:14px;padding:16px;margin:14px 0}
.line{display:flex;justify-content:space-between;gap:10px;padding:7px 0;border-bottom:1px dashed #dce4d6}
.line small{display:block;color:#7a5400}
.total{display:flex;justify-content:space-between;font-size:19px;font-weight:700;margin-top:10px}
.btn{display:block;text-align:center;background:#1f6b43;color:#fff;border-radius:10px;padding:14px;font-weight:700;font-size:17px;text-decoration:none}
.btn.wa{background:#128c4a}
.alert{background:#fff1c9;color:#7a5400;border-radius:8px;padding:10px 12px;font-size:14px}
h2{margin:0 0 6px;font-size:20px}
.vh{position:absolute;width:1px;height:1px;opacity:0;overflow:hidden;pointer-events:none}
.drop{position:relative;display:flex;flex-direction:column;align-items:center;gap:4px;text-align:center;border:2px dashed #9bb9a5;background:#f4faf6;border-radius:14px;padding:20px 14px;cursor:pointer;color:#174f33;transition:background .15s,border-color .15s}
.drop:hover{background:#eaf5ee}
.drop svg{width:34px;height:34px}
.drop small{color:#5d6b61}
.drop.has{border-style:solid;border-color:#1f6b43;background:#e3f3e9}
.drop .fn{max-width:100%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.btn:disabled{opacity:.45;cursor:not-allowed}
.loc{display:flex;gap:12px;align-items:flex-start}
.loc .pin{flex:none;width:40px;height:40px;border-radius:12px;background:#e3f3e9;display:grid;place-items:center;font-size:20px}
.loc .body{flex:1;min-width:0}
.loc .url{display:block;margin:4px 0 10px;padding:8px 10px;background:#f4f6ef;border:1px dashed #cdd8c7;border-radius:8px;font-size:13px;color:#174f33;word-break:break-all;user-select:all}
.loc .acts{display:flex;gap:8px;flex-wrap:wrap}
.loc .acts .btn{flex:1;min-width:130px;padding:10px 12px;font-size:15px;border:0;cursor:pointer;font-family:inherit}
.paysel{display:flex;gap:8px;margin-top:6px}.paysel form{flex:1}.paysel button{width:100%;height:100%;padding:12px 8px;border:2px solid #dce4d6;border-radius:12px;background:#fff;color:#1d2b22;font:600 15px system-ui,sans-serif;cursor:pointer}.paysel button.on{border-color:#1f6b43;background:#e3f3e9;color:#174f33}
.btn.ghost{background:#fff;color:#174f33;border:1.5px solid #1f6b43!important}
</style>
</head>
<body>
<header><h1>Salade Gourmet</h1></header>
<main>
    <div class="card">
        <h2>¡Gracias, {{ $order->customer_name }}! Recibimos tu pedido #{{ $order->id }}</h2>
        <p style="margin:4px 0 0">
            {{ $order->delivery_type === 'envio' ? 'Envío a '.$order->fullAddress().($order->address_ref ? ' (referencia: '.$order->address_ref.')' : '') : 'Retiro por el local ('.$shop['address'].')' }}
            · {{ $order->delivery_date->translatedFormat('l d/m') }} a las {{ $order->scheduled_time }} hs
        </p>
    </div>

    @if ($order->delivery_type === 'retiro' && $mapsUrl)
        <div class="card loc">
            <div class="pin">📍</div>
            <div class="body">
                <h2 style="font-size:18px">Cómo llegar</h2>
                <p style="margin:0;color:#5d6b61;font-size:14px">{{ $shop['address'] }}</p>
                <span class="url" id="mapUrl">{{ $mapsUrl }}</span>
                <div class="acts">
                    <a class="btn" href="{{ $mapsUrl }}" target="_blank" rel="noopener">Abrir en Google Maps</a>
                    <button class="btn ghost" type="button" id="copyMap" data-url="{{ $mapsUrl }}">Copiar enlace</button>
                </div>
            </div>
        </div>
    @endif

    <div class="card">
        @foreach ($order->items as $i)
            <div class="line"><div>{{ $i->quantity }}× {{ $i->name }}@if ($i->notes)<small>{{ $i->notes }}</small>@endif</div><div>$ {{ number_format($i->quantity * $i->unit_price, 0, ',', '.') }}</div></div>
        @endforeach
        @if ($order->delivery_fee > 0)
            <div class="line"><div>🛵 Envío<small>{{ $order->delivery_zone_name }}</small></div><div>$ {{ number_format($order->delivery_fee, 0, ',', '.') }}</div></div>
        @endif
        @if ($order->fee_pending)
            <div class="line"><div>🛵 Envío</div><div style="font-size:13px;color:#8a5a00">a coordinar</div></div>
        @endif
        <div class="total"><span>{{ $order->fee_pending ? 'Total (sin envío)' : 'Total' }}</span><span>$ {{ number_format($order->total(), 0, ',', '.') }}</span></div>
        @if ($order->delivery_type === 'envio' && $order->delivery_fee > 0)<p style="font-size:13px;color:#5d6b61;margin:8px 0 0">El total ya incluye el costo de envío.</p>@endif
    </div>

    @if ($order->fee_pending)
        <div class="card" id="envioCoordinar" style="border:2px solid #e9c46a">
            <h2>🛵 Coordinamos el costo del envío</h2>
            <p style="margin:0 0 12px">Tu dirección queda fuera de nuestra zona de envío habitual. Tu pedido ya está registrado: consultanos por WhatsApp cuánto sale el envío y lo acordamos.</p>
            @if ($feeUrl)
                <a class="btn wa" href="{{ $feeUrl }}" target="_blank" rel="noopener">Consultar costo del envío por WhatsApp</a>
            @else
                <div class="alert">Tu pedido ya quedó registrado. Nos comunicaremos con vos para acordar el envío.</div>
            @endif
        </div>
    @endif

    @php $canChoose = ! $order->paid && ! $order->receipt_path; $envio = $order->delivery_type === 'envio'; @endphp
    <div class="card">
        @if ($canChoose)
            <h2>¿Cómo vas a pagar?</h2>
            <div class="paysel">
                <form method="POST" action="{{ \Illuminate\Support\Facades\URL::signedRoute('gracias.pago', ['order' => $order->id]) }}">@csrf
                    <input type="hidden" name="metodo" value="transferencia">
                    <button type="submit" class="{{ $order->pay_at_shop ? '' : 'on' }}">💳 Pago por transferencia</button>
                </form>
                <form method="POST" action="{{ \Illuminate\Support\Facades\URL::signedRoute('gracias.pago', ['order' => $order->id]) }}">@csrf
                    <input type="hidden" name="metodo" value="local">
                    <button type="submit" class="{{ $order->pay_at_shop ? 'on' : '' }}">{{ $envio ? '💵 Pago al recibir el pedido' : '💵 Voy a pagar en el local' }}</button>
                </form>
            </div>
        @else
            <h2>Pago por transferencia</h2>
        @endif

        @if ($canChoose && $order->pay_at_shop)
            <div class="alert" style="background:#dff3e6;color:#174f33;margin-top:12px">@if ($envio)💵 Anotado: <strong>pagás al recibir</strong> tu pedido (el total ya incluye el envío). No hace falta subir comprobante.@else💵 Anotado: <strong>pagás en el local</strong> cuando retires tu pedido. No hace falta subir comprobante.@endif</div>
        @else
            <div style="{{ $canChoose ? 'margin-top:12px' : '' }}">
        <p style="margin:0">Alias: <strong id="aliasTxt">{{ $shop['alias'] }}</strong>
                <button type="button" id="copyAlias" data-alias="{{ $shop['alias'] }}" style="margin-left:8px;border:1.5px solid #1f8a4c;background:#fff;color:#14532d;border-radius:99px;padding:4px 12px;font:600 13px system-ui,sans-serif;cursor:pointer">📋 Copiar alias</button><br>Titular: {{ $shop['titular'] }}</p>
            <p style="margin:10px 0 12px;color:#5d6b61;font-size:14px">Después de transferir, subí acá la captura del comprobante.</p>
    
            @if (session('receipt_ok') || $order->receipt_path)
                <div class="alert" style="background:#dff3e6;color:#174f33">✔ Recibimos tu comprobante. Lo vamos a verificar. Si te equivocaste de archivo, podés subir otro.</div>
            @endif
            @if ($errors->any())
                <div class="alert" style="background:#fde2e0;color:#8a1f17;margin-bottom:10px">{{ $errors->first() }}</div>
            @endif
    
            <form method="POST" enctype="multipart/form-data" action="{{ \Illuminate\Support\Facades\URL::signedRoute('gracias.comprobante', ['order' => $order->id]) }}" style="margin-top:10px">
                @csrf
                <label class="drop" id="drop">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21.4 11.1l-9.2 9.2a6 6 0 0 1-8.5-8.5l9.2-9.2a4 4 0 0 1 5.7 5.7l-9.2 9.2a2 2 0 0 1-2.8-2.8l8.5-8.5"/></svg>
                    <strong class="fn" id="dropTxt">Tocá para elegir la captura</strong>
                    <small id="dropSub">Foto o captura del comprobante · JPG, PNG o PDF · hasta 8 MB</small>
                    <input type="file" name="comprobante" id="rcpFile" accept="image/*,application/pdf" required class="vh">
                </label>
                <button class="btn" id="rcpBtn" type="submit" style="width:100%;border:0;cursor:pointer;margin-top:10px" disabled>{{ $order->receipt_path ? 'Subir otro comprobante' : 'Subir comprobante' }}</button>
            </form>
    
            </div>
        @endif
    </div>

    {{-- "Último paso" (enviar el resumen por WhatsApp para confirmar): desactivado por ahora.
    <div class="card">
        <h2>Último paso</h2>
        <p style="margin:0 0 12px">Enviános el resumen por WhatsApp para dejar el pedido confirmado.</p>
        @if ($waUrl)
            <a class="btn wa" href="{{ $waUrl }}" target="_blank" rel="noopener">Enviar mi pedido por WhatsApp</a>
        @else
            <div class="alert">Tu pedido ya quedó registrado. (El comercio todavía no configuró su número de WhatsApp.)</div>
        @endif
    </div>
    --}}

    {{-- Las consultas aparecen cuando ya hay forma de pago: comprobante subido, pagado, o pago en el local --}}
    @if ($order->receipt_path || $order->paid || $order->pay_at_shop)
        <div class="card" id="dudas">
            <h2>¿Tenés alguna duda?</h2>
            <p style="margin:0 0 12px">Si tenés alguna duda sobre tu pedido, consultanos.</p>
            @if ($helpUrl)
                <a class="btn wa" href="{{ $helpUrl }}" target="_blank" rel="noopener">Consultanos por WhatsApp</a>
            @else
                <div class="alert">Tu pedido ya quedó registrado. (El comercio todavía no configuró su número de WhatsApp.)</div>
            @endif
        </div>
    @else
        <p style="margin:14px 4px;color:#5d6b61;font-size:14px;text-align:center">Cuando subas el comprobante o elijas pagar en el local, vas a poder consultarnos por WhatsApp.</p>
    @endif

    <p style="margin:10px 0 0;color:#5d6b61;font-size:14px;text-align:center">¡Muchas gracias por elegir Salade Gourmet!</p>

    <a href="{{ route('menu') }}" style="display:block;text-align:center;color:#174f33;margin:14px 0">Volver a la carta</a>
</main>
<script>
try { localStorage.removeItem('salade_cart'); } catch (e) {}
(function () {
  const cp = document.getElementById('copyMap');
  if (cp) cp.addEventListener('click', async () => {
    const url = cp.dataset.url; let ok = false;
    try { await navigator.clipboard.writeText(url); ok = true; } catch (e) {
      const t = document.createElement('textarea'); t.value = url; t.style.position = 'fixed'; t.style.opacity = '0';
      document.body.appendChild(t); t.select(); try { ok = document.execCommand('copy'); } catch (e2) {} t.remove();
    }
    cp.textContent = ok ? '¡Copiado!' : 'Mantené apretado el enlace para copiarlo';
    setTimeout(() => { cp.textContent = 'Copiar enlace'; }, 2200);
  });
})();
(function () {
  const ca = document.getElementById('copyAlias');
  if (ca) ca.addEventListener('click', async () => {
    const txt = ca.dataset.alias; let ok = false;
    try { await navigator.clipboard.writeText(txt); ok = true; } catch (e) {
      const t = document.createElement('textarea'); t.value = txt; t.style.position = 'fixed'; t.style.opacity = '0';
      document.body.appendChild(t); t.select(); try { ok = document.execCommand('copy'); } catch (e2) {} t.remove();
    }
    ca.textContent = ok ? '✔ Alias copiado' : 'Mantené apretado el alias para copiarlo';
    setTimeout(() => { ca.textContent = '📋 Copiar alias'; }, 2200);
  });
})();
(function () {
  const f = document.getElementById('rcpFile'); if (!f) return;
  const drop = document.getElementById('drop'), btn = document.getElementById('rcpBtn');
  f.addEventListener('change', () => {
    const file = f.files[0];
    drop.classList.toggle('has', !!file);
    document.getElementById('dropTxt').textContent = file ? '✔ ' + file.name : 'Tocá para elegir la captura';
    document.getElementById('dropSub').textContent = file ? 'Tocá para elegir otra' : 'Foto o captura del comprobante · JPG, PNG o PDF · hasta 8 MB';
    btn.disabled = !file;
  });
  f.form.addEventListener('submit', () => { btn.disabled = true; btn.textContent = 'Subiendo…'; });
})();
</script>
</body>
</html>
