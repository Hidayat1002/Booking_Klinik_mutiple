<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>TemuBunda — Jadwal Teratur, Klinik Lebih Ringan</title>
<link rel="icon" type="image/png" href="{{ asset('images/favicon-64.png') }}">
<style>
  body{margin:0;background:#fff6f9;font-family:system-ui,sans-serif;color:#2e2329}
  .w{max-width:760px;margin:0 auto;padding:48px 20px;text-align:center}
  h1{font-size:34px;margin:14px 0 6px}.b span:first-child{color:#e0457b}.b span:last-child{color:#4f9d69}
  p{color:#85737b;line-height:1.6}
  .list{display:grid;gap:10px;margin-top:28px;text-align:left}
  a{color:inherit;text-decoration:none}
  .list a{display:flex;justify-content:space-between;align-items:center;background:#fff;border:1px solid #f2dde5;border-radius:14px;padding:14px 18px}
  .list a:hover{border-color:#e0457b}.list small{color:#85737b}
  .adm{display:inline-block;margin-top:34px;font-size:12px;color:#85737b;text-decoration:none}
</style></head><body><div class="w">
  <img src="{{ asset('images/temubunda-logo.png') }}" alt="" width="72">
  <h1 class="b"><span>Temu</span><span>Bunda</span></h1>
  <p>Booking pemeriksaan, USG, dan KB dari rumah. Pilih klinik Anda untuk mulai.</p>
  @if($clinics->isNotEmpty())
    <div class="list">@foreach($clinics as $c)
      <a href="{{ $c->url }}"><span><b>{{ $c->name }}</b><br><small>{{ $c->city ?: $c->address }}</small></span><span style="color:#e0457b;font-weight:700">Buka →</span></a>
    @endforeach</div>
  @endif
  <a class="adm" href="{{ route('platform.login') }}">Masuk Super Admin</a>
</div></body></html>
