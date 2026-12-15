<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>Salade Gourmet · Pedidos</title>
<style>
:root{--g:#2f855a;--gd:#22633f;--bg:#f3f6f2;--line:#dfe6dc;--tx:#1f2a22;--mut:#6b7a6f}
*{box-sizing:border-box}
body{margin:0;font:14px/1.4 system-ui,Segoe UI,Roboto,sans-serif;background:var(--bg);color:var(--tx)}
.top{display:flex;justify-content:space-between;align-items:center;background:var(--g);color:#fff;padding:10px 18px;position:sticky;top:0;z-index:5}
.top h1{font-size:18px;margin:0}
.cols{display:grid;grid-template-columns:repeat(4,minmax(270px,1fr));gap:12px;padding:14px;overflow-x:auto;align-items:start}
.newbox{background:#fff;border-bottom:1px solid var(--line);padding:10px 18px}
.newbox summary{font-size:15px}
.newgrid{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:8px}
.newgrid .full{grid-column:1/-1}
.chips{display:flex;flex-wrap:wrap;gap:6px;padding:10px 14px 0}
.chip{background:#fff;border:1px solid var(--line);border-radius:99px;padding:3px 10px;font-size:13px}
.chip.ok{background:#c6f6d5;border-color:#9ae6b4}
.flash{background:#c6f6d5;padding:6px 18px;color:#22633f}
.datenav{display:flex;gap:6px;align-items:center}.datenav input{width:auto}
.raw{white-space:pre-wrap;background:#f7f9f6;border-radius:8px;padding:6px;font-size:13px;margin-top:4px}
@media(max-width:700px){.newgrid{grid-template-columns:1fr}}
.col h2{font-size:14px;text-transform:uppercase;letter-spacing:.04em;color:var(--gd);margin:0 0 8px}
.col h2 span{background:var(--g);color:#fff;border-radius:99px;padding:1px 8px;font-size:12px;margin-left:4px}
.empty{color:var(--mut);font-style:italic}
.card{background:#fff;border:1px solid var(--line);border-left:5px solid var(--g);border-radius:10px;padding:10px;margin-bottom:10px;box-shadow:0 1px 2px rgba(0,0,0,.05)}
.s-nuevo{border-left-color:#d69e2e}.s-listo{border-left-color:#3182ce}.s-entregado{opacity:.65}
.head{display:flex;justify-content:space-between;gap:8px;align-items:flex-start}
.time{background:#1f2a22;color:#fff;border-radius:6px;padding:2px 8px;font-weight:700;font-size:15px;white-space:nowrap}
.meta{color:var(--mut);font-size:12px;margin:2px 0 6px}
.badge{display:inline-block;border-radius:99px;padding:1px 8px;font-size:11px;font-weight:600;margin:0 3px 3px 0;background:#e6efe6;color:var(--gd)}
.badge.warn{background:#fff3cd;color:#8a6100}.badge.ok{background:#c6f6d5}.badge.blue{background:#e1effa;color:#23527c}
.chat{background:#f7f9f6;border-radius:8px;padding:6px;max-height:150px;overflow:auto;margin:6px 0}
.msg{margin:3px 0;padding:4px 8px;border-radius:8px;max-width:92%;white-space:pre-wrap;word-break:break-word;font-size:13px}
.msg.in{background:#fff;border:1px solid var(--line)}
.msg.out{background:#d9f7c9;margin-left:auto}
.items{list-style:none;padding:0;margin:6px 0}
.items li{display:flex;align-items:center;gap:6px;padding:3px 0;border-bottom:1px dashed var(--line)}
.items li.done span{text-decoration:line-through;color:var(--mut)}
.items li span{flex:1}
.btn{border:0;background:var(--g);color:#fff;border-radius:6px;padding:5px 10px;cursor:pointer;font-size:13px}
.btn:hover{background:var(--gd)}.btn.ghost{background:transparent;border:1px solid currentColor;color:var(--gd)}
.top .btn.ghost{color:#fff}.btn.sm{padding:2px 7px}.btn.danger{background:#c53030}.btn.blue{background:#3182ce}
.chk{background:#fff;border:2px solid var(--g);color:var(--g);width:26px;height:26px;border-radius:6px;cursor:pointer;font-weight:700}
.done .chk{background:var(--g);color:#fff}
input,textarea,select{width:100%;padding:5px 7px;border:1px solid var(--line);border-radius:6px;font:inherit;background:#fff}
textarea{resize:vertical}
details{margin-top:6px}summary{cursor:pointer;color:var(--gd);font-weight:600}
.row{display:flex;gap:6px;margin:4px 0}.row>*{flex:1}
.actions{display:flex;flex-wrap:wrap;gap:6px;margin-top:8px}
.actions form{margin:0}
.login{max-width:320px;margin:15vh auto;background:#fff;padding:24px;border-radius:12px;border:1px solid var(--line)}
.err{color:#c53030;font-size:13px}
</style>
</head>
<body>
@yield('content')
</body>
</html>
