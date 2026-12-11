<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>@yield('title', 'Dashboard') — TemuBunda Platform</title>
  <link rel="icon" type="image/png" href="{{ asset('images/favicon-64.png') }}">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    :root{--pink:#b72b68;--pink-d:#a3254f;--soft:#fce7f0;--bg:#f6f4f7;--line:#e9e2e6;--ink:#2a1a22;--mute:#6f5a64;--green:#2f7d5b;--amber:#7a4e00;--red:#b3261e}
    *{box-sizing:border-box}
    body{margin:0;background:var(--bg);color:var(--ink);font-family:'Plus Jakarta Sans',system-ui,sans-serif;font-size:15px;line-height:1.5}
    a{color:inherit;text-decoration:none}
    header.top{background:#2a1a22;color:#fff;padding:14px 36px;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px}
    .brand{display:flex;align-items:center;gap:12px;font-weight:800;font-size:20px;letter-spacing:-.3px}
    .brand .logo{width:38px;height:38px;border-radius:12px;background:var(--pink);display:grid;place-items:center}
    .brand .logo svg{width:22px;height:22px}
    .tag{padding:3px 12px;border-radius:999px;background:rgba(255,255,255,.16);font-size:12.5px;font-weight:700}
    .who{display:flex;align-items:center;gap:16px;font-size:14px;font-weight:600}
    .who form{margin:0}.who button{background:none;color:#fff;border:1px solid rgba(255,255,255,.35);border-radius:10px;padding:8px 16px;font:inherit;font-weight:700;cursor:pointer}
    .who button:hover{background:rgba(255,255,255,.1)}
    nav.tabs{background:#fff;border-bottom:1px solid var(--line);padding:0 36px;display:flex;gap:4px;overflow-x:auto}
    nav.tabs a{padding:13px 16px;font-weight:700;font-size:14px;color:var(--mute);border-bottom:3px solid transparent;white-space:nowrap}
    nav.tabs a:hover{color:var(--pink)}
    nav.tabs a.on{color:var(--pink);border-bottom-color:var(--pink)}
    main{padding:30px 36px 56px;min-width:0;max-width:1280px;margin:0 auto;display:flex;flex-direction:column;gap:24px}
    .headrow h1{margin:0;font-size:28px;line-height:1.2;font-weight:800;letter-spacing:-.5px}.sub{color:var(--mute);margin:4px 0 0;font-size:15px}
    .grid4{display:flex;flex-wrap:wrap;gap:16px}.grid4>*{flex:1 1 210px}
    .card{background:#fff;border:1px solid var(--line);border-radius:20px;padding:18px 20px}
    .kpi small{color:var(--mute);font-size:13.5px;font-weight:600;display:block}.kpi .v{font-size:28px;font-weight:800;line-height:1.2;margin-top:2px}.kpi .n{font-size:13px;color:var(--mute)}
    .row2{display:grid;grid-template-columns:1.6fr 1fr;gap:16px}
    h2{font-size:17px;margin:0 0 2px;font-weight:800}.card .hint{font-size:13px;color:var(--mute);margin:0 0 14px}
    .bars{display:flex;align-items:flex-end;gap:12px;height:170px;padding-top:8px}
    .bars .b{flex:1;display:flex;flex-direction:column;align-items:center;justify-content:flex-end;height:100%;gap:6px}
    .bars .b i{display:block;width:100%;max-width:42px;border-radius:8px 8px 3px 3px;background:#e8a7c3;min-height:4px}
    .bars .b:last-child i{background:var(--pink)}
    .bars .b span{font-size:12px;color:var(--mute)}
    .donutwrap{display:flex;align-items:center;gap:16px;flex-wrap:wrap;justify-content:center}
    .donut{width:130px;height:130px;border-radius:50%;display:grid;place-items:center}
    .donut div{width:84px;height:84px;border-radius:50%;background:#fff;display:grid;place-items:center;text-align:center;line-height:1.1}
    .donut b{font-size:24px;display:block}.donut small{font-size:11px;color:var(--mute)}
    .legend{font-size:13px;color:#4a3540}.legend div{display:flex;align-items:center;gap:8px;margin:5px 0}.legend i{width:10px;height:10px;border-radius:3px;display:inline-block}
    table{width:100%;border-collapse:collapse}
    th{font-size:12px;text-align:left;color:var(--mute);font-weight:700;padding:10px 12px;background:#faf8fa;border-bottom:1px solid var(--line)}
    td{padding:13px 12px;border-bottom:1px solid #f1ecef;font-size:14px;vertical-align:middle}
    tr:last-child td{border-bottom:0}td small{display:block;color:var(--mute);font-size:12.5px}
    .tw{overflow-x:auto}
    .pill{display:inline-block;padding:3px 12px;border-radius:999px;font-size:12.5px;font-weight:700}
    .p-active{background:#e3f1ea;color:#13684a}.p-trial{background:#e3effb;color:#1c4f8f}
    .p-expired{background:#fff1cc;color:#7a4e00}.p-suspended{background:#efecef;color:#4f4a54}
    .btn{display:inline-block;background:var(--pink);color:#fff;border:0;border-radius:12px;padding:10px 18px;font:inherit;font-weight:700;cursor:pointer}
    .btn:hover{background:var(--pink-d)}
    .btn.dark{background:#2a1a22}.btn.dark:hover{background:#3d2733}
    .btn.ghost{background:#fff;color:var(--ink);border:1px solid var(--line)}.btn.ghost:hover{border-color:var(--pink);color:var(--pink)}
    .btn.sm{padding:7px 14px;font-size:13px;border-radius:10px}
    .btn.danger{background:#fff;color:var(--red);border:1px solid #f1c9c5}
    .tools{display:flex;gap:8px;flex-wrap:wrap;align-items:center}
    input,select,textarea{font:inherit;padding:10px 12px;border:1px solid var(--line);border-radius:12px;background:#fff;width:100%;color:var(--ink)}
    input:focus,select:focus,textarea:focus{outline:3px solid #f3d9e4;border-color:var(--pink)}
    label{display:block;font-size:13px;font-weight:700;margin:0 0 4px;color:#4a3540}
    .f2{display:grid;grid-template-columns:1fr 1fr;gap:12px}.f3{display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px}.stack>*{margin-bottom:12px}
    .err{color:var(--red);font-size:12.5px;margin-top:3px}
    .flash{background:#e3f1ea;border:1px solid #bfe0cf;color:#13684a;padding:12px 16px;border-radius:14px;font-size:14px}
    .alert{background:#fff8e6;border:1px solid #f3dda0;color:#4a2f00;padding:14px 18px;border-radius:20px;font-size:14px}
    .muted{color:var(--mute)}.right{text-align:right}.foot{font-size:12.5px;color:var(--mute);text-align:center}
    code{background:var(--soft);padding:1px 7px;border-radius:6px;font-size:12.5px}
    @media(max-width:900px){header.top,nav.tabs{padding-left:16px;padding-right:16px}main{padding:20px 16px 40px}.row2,.f2,.f3{grid-template-columns:1fr}}
  </style>
</head>
<body>
@php
  $nav = [
    ['platform.dashboard', 'Klinik', 'platform'],
    ['platform.clinics', 'Manajemen Klinik', 'platform/klinik*'],
    ['platform.plans', 'Paket', 'platform/paket*'],
    ['platform.payments', 'Tagihan & Pembayaran', 'platform/pembayaran*'],
    ['platform.logs', 'Log Sistem', 'platform/log*'],
  ];
@endphp
<header class="top">
  <div class="brand">
    <div class="logo"><svg viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s-7-4.5-9-9a5 5 0 0 1 9-3 5 5 0 0 1 9 3c-2 4.5-9 9-9 9z"/></svg></div>
    <span>TemuBunda</span><span class="tag">Admin Platform</span>
  </div>
  <div class="who">
    <span style="opacity:.85">{{ auth()->user()->name }}</span>
    <form method="POST" action="{{ route('platform.logout') }}">@csrf<button>Keluar</button></form>
  </div>
</header>
<nav class="tabs" aria-label="Menu platform">
  @foreach($nav as [$r, $label, $pat])
    <a href="{{ route($r) }}" class="{{ request()->is($pat) ? 'on' : '' }}">{{ $label }}</a>
  @endforeach
</nav>
<main>
  <div class="headrow"><h1>@yield('heading')</h1><p class="sub">@yield('subheading')</p></div>
  @if(session('ok'))<div class="flash">✅ {{ session('ok') }}</div>@endif
  @yield('content')
  <div class="foot">TemuBunda Platform · data tiap klinik terpisah (clinic_id)</div>
</main>
</body>
</html>
