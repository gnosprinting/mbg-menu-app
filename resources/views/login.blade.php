<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Masuk · {{ \App\Services\Plan::brandName() }}</title>
<link rel="icon" href="/brand/banur/favicon.ico" sizes="16x16 32x32 48x48 64x64">
<link rel="icon" type="image/svg+xml" href="/brand/banur/favicon.svg" sizes="any">
<link rel="apple-touch-icon" sizes="180x180" href="/brand/banur/apple-touch-icon.png">
<link rel="manifest" href="/brand/banur/site.webmanifest">
<meta name="theme-color" content="#5B3BE8">
<link rel="stylesheet" href="/vendor/fontawesome/css/all.min.css">
<link rel="stylesheet" href="/css/ui.css?v=14">
<style>
  body{display:flex;min-height:100vh;align-items:center;justify-content:center;background:
    radial-gradient(900px 400px at 15% 5%, #EDE7FF 0, transparent 60%),
    radial-gradient(700px 380px at 90% 90%, #E7FBF4 0, transparent 55%), var(--bg)}
  .auth{width:920px;max-width:94vw;display:grid;grid-template-columns:1.05fr .95fr;background:#fff;border:1px solid var(--line);border-radius:26px;overflow:hidden;box-shadow:0 24px 60px rgba(79,70,229,.14)}
  .auth .left{padding:38px 36px;background:linear-gradient(150deg,#7B4DFF 0%,#5B3BE8 55%,#22A6FF 130%);color:#fff;display:flex;flex-direction:column}
  .auth .left h1{font-size:26px;margin:18px 0 8px;letter-spacing:-.6px}
  .auth .left p{color:rgba(255,255,255,.86);font-size:12.5px;line-height:1.65;margin:0}
  .auth .logo{width:44px;height:44px;border-radius:14px;background:rgba(255,255,255,.18);display:flex;align-items:center;justify-content:center;font-weight:800;font-size:18px}
  .auth .badges{display:flex;gap:6px;flex-wrap:wrap;margin-top:auto;padding-top:24px}
  .auth .badges span{background:rgba(255,255,255,.16);border-radius:99px;padding:4px 10px;font-size:10.5px}
  .auth .right{padding:34px 32px}
  .auth .right h2{margin:0 0 4px;font-size:18px}
  .auth .right .sub{margin:0 0 18px;color:var(--muted);font-size:12px}
  .auth .field input{width:100%}
  .auth button{width:100%;justify-content:center;margin-top:14px}
  .demo{margin-top:18px;border-top:1px solid var(--line);padding-top:12px;font-size:11px;color:var(--muted);line-height:1.9}
  .demo code{background:#F1EBFF;color:#5B2BE0;border-radius:6px;padding:1px 6px;font-size:10.5px}
  .auth .right{min-width:0}
  .demo{overflow-wrap:anywhere}
  @media(max-width:760px){
    .auth{grid-template-columns:1fr}
    .auth .left{display:none}
    .auth .right{padding:26px 20px}
  }
</style>
</head>
<body>
  @php
    $logo = null;
    $sppgNama = 'SPPG';
    $brandName = \App\Services\Plan::brandName();
    $showLandingLink = \App\Services\Demo::enabled() || (bool) config('demo.show_landing', false);
    try {
      $logo = DB::table('pengaturan')->where('kunci', 'logo')->value('nilai');
      $sppgNama = DB::table('pengaturan')->where('kunci', 'sppg_nama')->value('nilai') ?: 'SPPG';
    } catch (\Throwable) {}
  @endphp
  <div class="auth">
    <div class="left">
      @if($logo)
        <img src="{{ Storage::url($logo) }}" alt="Logo" style="width:48px;height:48px;border-radius:14px;object-fit:cover;background:rgba(255,255,255,.18)">
      @elseif(! \App\Services\Plan::isWhiteLabel())
        <div class="logo" style="padding:7px"><img src="/brand/banur/BANUR-Ikon-Putih.svg" alt="BANUR" style="width:100%;height:100%;object-fit:contain"></div>
      @else
        <div class="logo">{{ mb_strtoupper(mb_substr($brandName, 0, 1)) }}</div>
      @endif
      <h1>{{ $brandName }}</h1>
      @if(\App\Services\Plan::brandSubtitle() !== '')
        <div style="font-size:12.5px;font-weight:700;color:#C4B5FD;margin:-4px 0 10px;letter-spacing:.02em">{{ \App\Services\Plan::brandSubtitle() }} · {{ \App\Services\Plan::brandTagline() }}</div>
      @endif
      <p>Perencanaan menu, capaian gizi, kebutuhan bahan, deteksi alergi, keamanan pangan HACCP, dan stok dalam satu alur kerja {{ $sppgNama }}.</p>
      <div class="badges"><span>TKPI 2018</span><span>AKG 2019</span><span>DBMP ed. 5</span><span>Siklus 5/10 · 6/12</span></div>
    </div>
    <div class="right">
      <h2>Masuk</h2>
      <p class="sub">
        @if($showLandingLink && ! \App\Services\Plan::isWhiteLabel())
          Gunakan akun SPPG Anda atau <a href="/home" style="color:#5B3BE8;font-weight:600;text-decoration:none">lihat halaman beranda &amp; penawaran</a>.
        @else
          Masuk menggunakan akun resmi {{ $sppgNama }}.
        @endif
      </p>

      @if($errors->any())
        <div class="alert bad">⚠ {{ $errors->first() }}</div>
      @endif

      <form method="post" action="/login">
        @csrf
        <label class="field">Email
          <input type="email" name="email" value="{{ old('email') }}" required autofocus>
        </label>
        <label class="field" style="margin-top:10px">Kata sandi
          <input type="password" name="password" required>
        </label>
        <label style="display:flex;align-items:center;gap:7px;margin-top:10px;font-size:11.5px;color:#39405A">
          <input type="checkbox" name="ingat" value="1"> Ingat saya
        </label>
        <button class="btn">Masuk</button>
      </form>
      <p style="margin:10px 0 0;font-size:11px;color:var(--muted);text-align:center">Lupa kata sandi? Hubungi Admin {{ $sppgNama }} untuk mereset sandi akun Anda.</p>

      @if(\App\Services\Demo::enabled())
      <div class="demo" style="background:#F7F4FF;border:1px solid #DDD2FF;border-radius:14px;padding:12px 14px;margin-top:16px">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;margin-bottom:6px">
          <b style="color:#4A25C9"><i class="fa-solid fa-bolt"></i> Mode Demo Aktif · Reset {{ \App\Services\Demo::resetIntervalLabel() }}</b>
          <a href="/demo" style="background:#5B3BE8;color:#fff;padding:5px 11px;border-radius:99px;font-size:11px;font-weight:700;text-decoration:none">Masuk Demo 1-Klik →</a>
        </div>
        <div>Sandi semua akun demo: <code>password</code> · Reset otomatis dalam <b>{{ \App\Services\Demo::remainingHuman() }}</b>.</div>
        <div style="margin-top:4px">
          <code>admin@wareg.id</code> (Admin) · <code>rina@wareg.id</code> (Gizi) · <code>sari@wareg.id</code> (Dapur) · <code>haccp@wareg.id</code> (Pengawas) · <code>akuntan@wareg.id</code> (Akuntan)
        </div>
      </div>
      @elseif(! app()->isProduction())
      <div class="demo">
        <b>Akun demo</b> — kata sandi semua: <code>password</code><br>
        <code>admin@wareg.id</code> — Admin SPPG<br>
        <code>rina@wareg.id</code> — Ahli Gizi<br>
        <code>sari@wareg.id</code> — Petugas Dapur<br>
        <code>haccp@wareg.id</code> — Pengawas<br>
        <code>akuntan@wareg.id</code> — Akuntan
      </div>
      @endif

    </div>
  </div>
</body>
</html>
