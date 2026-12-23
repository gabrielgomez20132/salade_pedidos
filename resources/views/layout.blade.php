<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>Salade Gourmet · Pedidos</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@600;700&family=Nunito:wght@600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
:root{--g:#1f6b43;--gd:#174f33;--bg:#f2f5ee;--paper:#fff;--line:#dce4d6;--tx:#1d2b22;--mut:#5d6b61;--warn:#fff1c9;--warnt:#7a5400;--blue:#e2edf7;--bluet:#1f4d7a;--ok:#c6f6d5}
*{box-sizing:border-box}
body{margin:0;font:14px/1.45 'Inter',system-ui,Segoe UI,Roboto,sans-serif;background:var(--bg);color:var(--tx);-webkit-font-smoothing:antialiased}
h1,h2,h3{font-family:'Barlow Condensed','Inter',sans-serif}

/* ---- barra superior ---- */
.top{display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;background:linear-gradient(135deg,var(--g),#26794d);color:#fff;padding:12px 24px;position:sticky;top:0;z-index:5;box-shadow:0 2px 10px rgba(23,79,51,.25)}
.top h1{display:flex;align-items:center;gap:12px;font-family:'Nunito','Inter',sans-serif;font-size:26px;margin:0;font-weight:700;letter-spacing:0;text-transform:none;line-height:1.1}
.datenav{display:flex;gap:8px;align-items:center;flex-wrap:wrap}
.datenav input{width:auto;background:#fff;border:0;border-radius:8px;padding:6px 10px;font-weight:600}
#clock{font-weight:700;font-variant-numeric:tabular-nums}

/* ---- avisos, chips ---- */
.flash{background:var(--ok);padding:9px 24px;color:var(--gd);font-weight:500}
.chips{display:flex;flex-wrap:wrap;gap:8px;padding:12px 24px 0}
.chip{background:var(--paper);border:1px solid var(--line);border-radius:99px;padding:5px 13px;font-size:13px}
.chip.ok{background:var(--ok);border-color:#9ae6b4}

/* ---- tablero ---- */
.cols{display:grid;grid-template-columns:repeat(4,minmax(290px,1fr));gap:16px;padding:18px 24px 40px;overflow-x:auto;align-items:start}
.col h2{font-size:26px;font-weight:700;text-transform:uppercase;letter-spacing:.03em;color:var(--gd);margin:0 0 12px;display:flex;align-items:center;gap:8px}
.col h2 span{background:var(--g);color:#fff;border-radius:99px;padding:1px 10px;font:700 14px/1.6 'Inter',sans-serif;letter-spacing:0}
.empty{color:var(--mut);font-style:italic;background:rgba(255,255,255,.55);border:1px dashed var(--line);border-radius:14px;padding:16px;text-align:center}

/* ---- tarjeta de pedido ---- */
.card{background:var(--paper);border:1px solid var(--line);border-top:5px solid var(--g);border-radius:14px;padding:16px;margin-bottom:14px;box-shadow:0 1px 3px rgba(23,79,51,.08);transition:box-shadow .15s}
.card:hover{box-shadow:0 6px 18px rgba(23,79,51,.12)}
.s-nuevo{border-top-color:#d69e2e}.s-listo{border-top-color:#3182ce}.s-entregado{border-top-color:#c4cdc6}
.card.s-entregado{filter:grayscale(1);opacity:.62;box-shadow:none;transition:opacity .15s,filter .15s}
.more>summary{font-weight:600;color:var(--gd);margin-top:6px}
.more[open]>summary{margin-bottom:6px}
.card.s-entregado:hover,.card.s-entregado:focus-within{opacity:1;filter:none}
.head{display:flex;justify-content:space-between;gap:10px;align-items:flex-start}
.head strong{font-size:16px;line-height:1.25}
.time{background:var(--tx);color:#fff;border-radius:9px;padding:3px 11px;font-weight:700;font-size:17px;white-space:nowrap;font-variant-numeric:tabular-nums}
.meta{color:var(--mut);font-size:12.5px;margin:3px 0 8px}
.badge{display:inline-block;border-radius:99px;padding:2px 10px;font-size:12px;font-weight:600;margin:0 4px 5px 0;background:#e6efe6;color:var(--gd)}
.badge.warn{background:var(--warn);color:var(--warnt)}.badge.ok{background:var(--ok)}.badge.blue{background:var(--blue);color:var(--bluet)}
.chat{background:#f7f9f6;border-radius:8px;padding:6px;max-height:150px;overflow:auto;margin:6px 0}
.msg{margin:3px 0;padding:4px 8px;border-radius:8px;max-width:92%;white-space:pre-wrap;word-break:break-word;font-size:13px}
.msg.in{background:#fff;border:1px solid var(--line)}
.msg.out{background:#d9f7c9;margin-left:auto}
.raw{white-space:pre-wrap;background:#f7f9f6;border-radius:8px;padding:8px;font-size:13px;margin-top:4px}
.items{list-style:none;padding:0;margin:10px 0 6px}
.items li{display:flex;align-items:center;gap:10px;padding:8px 0;border-bottom:1px dashed var(--line)}
.items li:last-child{border-bottom:0}
.items li.done span{text-decoration:line-through;color:var(--mut)}
.items li span{flex:1;font-size:14px}
.items li form{margin:0}
.chk{background:#fff;border:2px solid var(--g);color:#fff;width:28px;height:28px;border-radius:8px;cursor:pointer;font-weight:700;font-size:15px;padding:0;line-height:1;transition:transform .1s}
.chk:hover{transform:scale(1.08)}
.done .chk{background:var(--g)}

/* ---- botones y formularios ---- */
.btn{border:0;background:var(--g);color:#fff;border-radius:9px;padding:8px 14px;cursor:pointer;font:600 14px 'Inter',sans-serif;transition:background .15s,transform .05s}
.btn:hover{background:var(--gd)}.btn:active{transform:translateY(1px)}
.btn.ghost{background:transparent;border:1px solid currentColor;color:var(--gd)}
.btn.ghost:hover{background:rgba(31,107,67,.08)}
.boardwrap{position:relative}
.tools{position:absolute;top:12px;right:24px;width:min(640px,58vw);z-index:4;display:flex;gap:12px;align-items:center}
.search{position:relative;flex:1;min-width:0}
.refwrap{display:flex;align-items:center;gap:8px;flex:none}
.refwrap small{color:#5d6b61;font-size:12.5px;white-space:nowrap}
.refbtn{width:40px;height:40px;border-radius:50%;border:1.5px solid #cfd8c9;background:#fff;color:var(--g);font-size:22px;line-height:1;cursor:pointer;display:grid;place-items:center;padding:0;box-shadow:0 1px 3px rgba(23,79,51,.08)}
.refbtn:hover{background:#eaf3ec}
.refbtn .ri{display:block}
.refbtn.spin .ri{animation:spin .7s linear infinite}
@keyframes spin{to{transform:rotate(360deg)}}
.search .mag{position:absolute;left:12px;top:50%;transform:translateY(-50%);font-size:15px;pointer-events:none}
.search input{width:100%;box-sizing:border-box;padding:10px 14px 10px 38px;border:1.5px solid #cfd8c9;border-radius:99px;background:#fff;font:15px/1.2 inherit;font-family:inherit;box-shadow:0 1px 3px rgba(23,79,51,.08)}
.search input:focus{outline:0;border-color:var(--g);box-shadow:0 0 0 3px rgba(31,107,67,.18)}
.sres{position:absolute;top:calc(100% + 6px);left:0;right:0;max-height:70vh;overflow:auto;background:#fff;border:1px solid var(--line);border-radius:14px;box-shadow:0 14px 40px rgba(0,0,0,.22)}
.sres[hidden]{display:none}
.srow{display:block;padding:10px 14px;border-bottom:1px solid #eef2ec;color:inherit;text-decoration:none}
.srow:hover,.srow:focus{background:#f1f7f2}
.srow .s1{display:flex;justify-content:space-between;gap:8px;align-items:center}
.srow .s2{font-size:12.5px;color:#5d6b61;margin-top:2px}
.srow .s3{font-size:12.5px;color:#8a6100;margin-top:2px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.st{font-size:11.5px;font-weight:600;padding:2px 8px;border-radius:99px;background:#eef2ec;color:#34503f;flex:none}
.st-nuevo{background:#fff3cd;color:#8a6100}.st-preparando{background:#dbeafe;color:#1e40af}.st-listo{background:#d8f0e0;color:#14663a}.st-cancelado{background:#fde2e2;color:#a12626}
.snone{padding:14px;color:#5d6b61;font-size:14px}
.card{scroll-margin-top:90px}
.card.hl{animation:hl 3s ease-out}
@keyframes hl{0%,60%{box-shadow:0 0 0 4px #f5c542,0 6px 20px rgba(245,197,66,.5)}100%{box-shadow:0 1px 3px rgba(23,79,51,.08)}}
@media(max-width:900px){.tools{position:static;width:auto;padding:12px 14px 0}.sres{left:0;right:0}.refwrap small{display:none}}
#dlgRcp{border:0;border-radius:16px;padding:0;width:min(900px,96vw);max-height:94vh;box-shadow:0 20px 60px rgba(0,0,0,.35)}
#dlgRcp::backdrop{background:rgba(15,25,20,.6)}
#dlgRcp[open]{display:flex;flex-direction:column}
#dlgRcp .rhead{display:flex;justify-content:space-between;align-items:center;gap:10px;padding:12px 16px;border-bottom:1px solid var(--line)}
#dlgRcp .rx{border:0;background:#eef2ec;border-radius:50%;width:32px;height:32px;font-size:16px;cursor:pointer}
#dlgRcp .rbody{overflow:auto;background:#f4f6ef;padding:10px;text-align:center;flex:1;min-height:200px;max-height:78vh}
#dlgRcp .rbody img{max-width:100%;max-height:74vh;border-radius:8px;display:block;margin:0 auto;cursor:zoom-in}
#dlgRcp .rbody.zoomed img{max-width:none;max-height:none;width:220%;cursor:zoom-out;margin:0}
#dlgRcp .rbody iframe{width:100%;height:74vh;border:0;border-radius:8px;background:#fff}
#dlgRcp .rfoot{display:flex;gap:8px;padding:12px 16px;border-top:1px solid var(--line)}
#dlgRcp .rfoot .btn{flex:1;text-align:center;text-decoration:none}
.alertbar{position:relative;display:flex;gap:12px;align-items:center;flex-wrap:wrap;background:#1e40af;color:#fff;padding:12px 24px;font-size:16px;box-shadow:0 4px 14px rgba(0,0,0,.2);animation:pop .35s}
.alertbar .go{color:#fff;font-weight:700;text-decoration:underline}
.alertbar .x{margin-left:auto;background:#fff;color:#1e40af;border:0;border-radius:8px;padding:8px 14px;font:600 14px inherit;font-family:inherit;cursor:pointer}
@keyframes pop{from{transform:translateY(-12px);opacity:0}to{transform:none;opacity:1}}
.brand{flex:none;display:block;width:46px;height:46px;border-radius:50%;background:#fff;box-shadow:0 0 0 2px rgba(255,255,255,.55);overflow:hidden;transition:transform .15s}.brand:hover{transform:scale(1.07)}.brand img{display:block;width:100%;height:100%;object-fit:cover}
.cnt{display:inline-block;background:#d9534f;color:#fff;border-radius:99px;padding:0 7px;margin-left:3px;font-size:12px;line-height:18px}
.top .btn.ghost{color:#fff}.top .btn.ghost:hover{background:rgba(255,255,255,.15)}
.btn.sm{padding:4px 10px;font-size:13px;border-radius:8px}
.btn.danger{background:#c53030}.btn.danger:hover{background:#9b2424}.btn.blue{background:#3182ce}
input,textarea,select{width:100%;padding:8px 10px;border:1px solid #cdd8c7;border-radius:9px;font:inherit;background:#fff;color:var(--tx)}
input:focus,textarea:focus,select:focus{outline:none;border-color:var(--g);box-shadow:0 0 0 3px rgba(31,107,67,.15)}
textarea{resize:vertical}
label{font-weight:500}
details{margin-top:8px}summary{cursor:pointer;color:var(--gd);font-weight:600}
.row{display:flex;gap:8px;margin:6px 0}.row>*{flex:1}
.actions{display:flex;flex-wrap:wrap;gap:8px;margin-top:12px;align-items:center}
.actions form{margin:0}

/* ---- nuevo pedido ---- */
.newbox{background:var(--paper);border-bottom:1px solid var(--line);padding:12px 24px}
.newbox summary{font-size:16px}
.newgrid{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:10px}
.newgrid .full{grid-column:1/-1}
@media(max-width:700px){.newgrid{grid-template-columns:1fr}.top{padding:10px 14px}.top h1{font-size:20px;gap:8px}.brand{width:40px;height:40px}.cols,.chips,.newbox{padding-left:14px;padding-right:14px}}

/* ---- ingreso ---- */
.loginwrap{min-height:100vh;display:grid;place-items:center;padding:20px;background:radial-gradient(circle at 20% 10%,#dff0e4 0,transparent 45%),radial-gradient(circle at 85% 90%,#e8f3df 0,transparent 40%),var(--bg)}
.login{width:100%;max-width:380px;background:var(--paper);padding:34px 30px 30px;border-radius:20px;border:1px solid var(--line);box-shadow:0 14px 40px rgba(23,79,51,.14);text-align:center}
.login .logo{width:68px;height:68px;margin:0 auto 10px;border-radius:20px;background:linear-gradient(135deg,var(--g),#2b8556);display:grid;place-items:center;font-size:34px;box-shadow:0 6px 16px rgba(31,107,67,.3)}
.login h2{font-size:36px;line-height:1;text-transform:uppercase;letter-spacing:.03em;color:var(--gd);margin:0;text-wrap:balance}
.login .sub{margin:6px 0 22px;color:var(--mut)}
.login label{display:block;text-align:left;font-weight:600;margin-bottom:6px}
.login input{padding:12px 14px;font-size:16px;border-radius:12px}
.login .btn{width:100%;margin-top:14px;padding:13px;font-size:16px;border-radius:12px}
.login .err{text-align:left;margin:8px 0 0}
.err{color:#c53030;font-size:13px}
</style>
</head>
<body>
@yield('content')
</body>
</html>
