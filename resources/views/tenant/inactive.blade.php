<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title>{{ $clinic->name }} — TemuBunda</title>
  <style>
    body{margin:0;min-height:100vh;display:grid;place-items:center;background:#fdf3f6;font-family:system-ui,sans-serif;color:#3b2a31}
    .box{max-width:420px;margin:16px;padding:32px;background:#fff;border-radius:20px;box-shadow:0 10px 30px rgba(210,81,122,.12);text-align:center}
    h1{font-size:20px;margin:12px 0 6px} p{font-size:14px;color:#7a6670;line-height:1.6;margin:0}
    .b{font-weight:800}.b span:first-child{color:#d2517a}.b span:last-child{color:#4f9d69}
  </style>
</head>
<body>
  <div class="box">
    <div class="b"><span>Temu</span><span>Bunda</span></div>
    <h1>{{ $clinic->name }}</h1>
    @if($clinic->effective_status === 'suspended')
      <p>Layanan booking klinik ini sedang dinonaktifkan sementara.<br>Silakan hubungi klinik secara langsung.</p>
    @else
      <p>Masa langganan layanan booking klinik ini sudah berakhir.<br>Silakan hubungi klinik secara langsung untuk membuat janji.</p>
    @endif
  </div>
</body>
</html>
