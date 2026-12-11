<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Masuk Super Admin — TemuBunda Platform</title>
<link rel="icon" type="image/png" href="{{ asset('images/favicon-64.png') }}">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
  *{box-sizing:border-box}
  body{margin:0;min-height:100vh;display:grid;grid-template-columns:1fr 1fr;font-family:'Plus Jakarta Sans',system-ui,sans-serif;color:#2a1a22}
  .l{background:linear-gradient(135deg,#2a1a22 0%,#b72b68 70%,#8e4aa8 100%);color:#fff;display:flex;flex-direction:column;justify-content:center;padding:56px}
  .logo{display:inline-flex;align-items:center;gap:12px;background:#fff;color:#2a1a22;border-radius:18px;padding:12px 18px;font-weight:800;font-size:24px;align-self:flex-start}
  .logo i{width:40px;height:40px;border-radius:12px;background:#b72b68;display:grid;place-items:center}
  .logo b:first-of-type{color:#b72b68}.logo b:last-of-type{color:#2f7d5b}
  .l h2{font-size:38px;line-height:1.15;letter-spacing:-.8px;margin:32px 0 12px}.l p{max-width:420px;opacity:.9;line-height:1.6}
  .l ol{list-style:none;padding:0;margin:28px 0 0;display:grid;gap:14px}.l li{display:flex;align-items:center;gap:14px;font-weight:700}
  .l li span{width:36px;height:36px;border-radius:50%;background:rgba(255,255,255,.2);display:grid;place-items:center}
  .r{background:#fff7fa;display:grid;place-items:center;padding:32px}
  form{width:min(440px,100%)}
  .chip{display:inline-block;padding:3px 12px;border-radius:999px;background:#fce7f0;color:#8e1f50;font-size:12.5px;font-weight:800;letter-spacing:.04em}
  h1{margin:10px 0 4px;font-size:30px;font-weight:800;letter-spacing:-.5px}.s{margin:0 0 22px;color:#6f5a64}
  label{display:block;font-size:13px;font-weight:700;margin:14px 0 6px}
  input{width:100%;padding:14px 16px;border:1px solid #f3d9e4;border-radius:14px;font:inherit;background:#fff}
  input:focus{outline:3px solid #f3d9e4;border-color:#b72b68}
  button{margin-top:22px;width:100%;background:#b72b68;color:#fff;border:0;border-radius:14px;padding:15px;font:inherit;font-weight:800;cursor:pointer;box-shadow:0 8px 20px rgba(183,43,104,.3)}
  button:hover{background:#a3254f}
  .e{background:#fdecea;color:#b3261e;border-radius:12px;padding:10px 14px;font-size:13px;margin-top:14px}
  @media(max-width:820px){body{grid-template-columns:1fr}.l{display:none}}
</style></head><body>
<div class="l">
  <div class="logo"><i><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s-7-4.5-9-9a5 5 0 0 1 9-3 5 5 0 0 1 9 3c-2 4.5-9 9-9 9z"/></svg></i><span><b>Temu</b><b>Bunda</b></span></div>
  <h2>Satu pintu untuk semua klinik.</h2>
  <p>Masuk sebagai Super Admin untuk memantau langganan, lalu buka klinik mana pun dan masuk sebagai Admin, Petugas, atau Pasien.</p>
  <ol>
    <li><span>1</span>Masuk sebagai Super Admin</li>
    <li><span>2</span>Pilih klinik dari daftar</li>
    <li><span>3</span>Masuk sebagai Admin, Petugas, atau Pasien</li>
  </ol>
</div>
<div class="r">
<form method="POST" action="{{ route('platform.login') }}">@csrf
  <span class="chip">ADMIN PLATFORM</span>
  <h1>Masuk Super Admin</h1>
  <p class="s">Khusus pengelola platform TemuBunda.</p>
  <label for="email">Email</label><input id="email" type="email" name="email" value="{{ old('email') }}" autofocus autocomplete="username">
  <label for="password">Kata sandi</label><input id="password" type="password" name="password" autocomplete="current-password">
  @error('email')<div class="e">{{ $message }}</div>@enderror
  <button>Masuk</button>
</form>
</div>
</body></html>
