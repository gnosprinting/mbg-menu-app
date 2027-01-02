<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Demo Interaktif · BANUR (Banua Nutrition)</title>
<link rel="icon" href="/brand/banur/favicon.ico" sizes="16x16 32x32 48x48 64x64">
<link rel="icon" type="image/svg+xml" href="/brand/banur/favicon.svg" sizes="any">
<link rel="apple-touch-icon" sizes="180x180" href="/brand/banur/apple-touch-icon.png">
<link rel="manifest" href="/brand/banur/site.webmanifest">
<meta name="theme-color" content="#5B3BE8">
<link rel="stylesheet" href="/vendor/fontawesome/css/all.min.css">
<style>
  :root{
    --bg:#F8FAFC; --card:#FFFFFF; --ink:#0F172A; --ink-2:#334155; --muted:#64748B; --line:#E2E8F0;
    --primary:#5B3BE8; --primary-2:#7B4DFF; --navy:#0F172A; --emerald:#059669;
  }
  *{box-sizing:border-box}
  body{margin:0;font-family:'Plus Jakarta Sans','Inter',system-ui,-apple-system,'Segoe UI',sans-serif;background:var(--bg);color:var(--ink);line-height:1.6;-webkit-font-smoothing:antialiased}
  a{color:inherit;text-decoration:none}
  .wrap{max-width:1120px;margin:0 auto;padding:0 20px}
  /* Nav */
  .nav-bar{position:sticky;top:0;z-index:40;background:rgba(248,250,252,.9);backdrop-filter:blur(12px);border-bottom:1px solid var(--line)}
  .nav-inner{display:flex;align-items:center;justify-content:space-between;gap:14px;height:66px}
  .brand{display:flex;align-items:center;gap:10px;font-weight:800;font-size:17px;letter-spacing:-.02em}
  .brand-mark{width:36px;height:36px;border-radius:11px;background:linear-gradient(135deg,#7B4DFF,#4F46E5);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:16px;box-shadow:0 8px 18px rgba(91,59,232,.28)}
  .brand small{display:block;font-size:10.5px;font-weight:600;color:var(--muted);letter-spacing:0}
  .nav-actions{display:flex;align-items:center;gap:10px;flex-wrap:wrap}
  .btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:10px 18px;border-radius:11px;font:inherit;font-size:13.5px;font-weight:700;border:1px solid transparent;cursor:pointer;transition:.16s}
  .btn-primary{background:linear-gradient(135deg,#7B4DFF,#5B3BE8);color:#fff;box-shadow:0 10px 22px rgba(91,59,232,.25)}
  .btn-primary:hover{transform:translateY(-1px);box-shadow:0 14px 26px rgba(91,59,232,.32)}
  .btn-ghost{background:#fff;border-color:var(--line);color:var(--ink-2)}
  .btn-ghost:hover{border-color:#CBD5E1;background:#F1F5F9}
  /* Hero Banner */
  .hero{padding:36px 0 26px}
  .hero-box{background:linear-gradient(135deg,#0F172A 0%,#1E1B4B 55%,#312E81 100%);color:#F8FAFC;border-radius:24px;padding:34px 32px;position:relative;overflow:hidden;box-shadow:0 24px 50px rgba(15,23,42,.18)}
  .hero-box::after{content:"";position:absolute;right:-60px;top:-60px;width:280px;height:280px;border-radius:50%;background:radial-gradient(circle,rgba(123,77,255,.38),transparent 70%);pointer-events:none}
  .hero-top{display:flex;align-items:flex-start;justify-content:space-between;gap:20px;flex-wrap:wrap;position:relative;z-index:1}
  .pill{display:inline-flex;align-items:center;gap:7px;padding:5px 12px;border-radius:99px;font-size:11.5px;font-weight:700;background:rgba(167,139,250,.2);border:1px solid rgba(196,181,253,.35);color:#EDE9FE;margin-bottom:14px}
  .pill i{color:#FCD34D}
  .hero-box h1{margin:0 0 10px;font-size:clamp(24px,3.2vw,34px);line-height:1.18;letter-spacing:-.03em}
  .hero-box p{margin:0;max-width:650px;color:#CBD5E1;font-size:14.5px;line-height:1.65}
  .timer-card{background:rgba(15,23,42,.55);border:1px solid rgba(196,181,253,.28);border-radius:16px;padding:16px 18px;min-width:255px;backdrop-filter:blur(8px)}
  .timer-card small{display:block;font-size:11px;text-transform:uppercase;letter-spacing:.06em;color:#C4B5FD;font-weight:700;margin-bottom:4px}
  .timer-card b{display:block;font-size:20px;color:#fff;letter-spacing:-.02em}
  .timer-card span{display:block;font-size:12px;color:#94A3B8;margin-top:4px}
  /* Roles Grid */
  .section-head{display:flex;align-items:flex-end;justify-content:space-between;gap:14px;flex-wrap:wrap;margin:28px 0 16px}
  .section-head h2{margin:0;font-size:21px;letter-spacing:-.02em}
  .section-head p{margin:4px 0 0;color:var(--muted);font-size:13.5px}
  .roles{display:grid;grid-template-columns:repeat(3,1fr);gap:16px}
  .role-card{background:var(--card);border:1px solid var(--line);border-top:4px solid var(--accent,#5B3BE8);border-radius:18px;padding:20px;display:flex;flex-direction:column;gap:10px;box-shadow:0 8px 24px rgba(15,23,42,.04);transition:.16s}
  .role-card:hover{transform:translateY(-2px);box-shadow:0 16px 32px rgba(15,23,42,.08)}
  .role-head{display:flex;align-items:center;justify-content:space-between;gap:10px}
  .role-ico{width:40px;height:40px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:16px;background:var(--soft,#EDE9FE);color:var(--accent,#5B3BE8)}
  .role-tag{font-size:11px;font-weight:700;padding:3px 9px;border-radius:99px;background:var(--soft,#EDE9FE);color:var(--accent,#5B3BE8)}
  .role-card h3{margin:2px 0 0;font-size:16.5px;letter-spacing:-.01em}
  .role-card p{margin:0;font-size:13px;color:var(--muted);line-height:1.6;flex:1}
  .role-cred{font-size:11.5px;color:var(--ink-2);background:#F8FAFC;border:1px solid var(--line);border-radius:10px;padding:7px 10px;display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap}
  .role-cred code{font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;font-size:11px;color:#4C1D95;background:#EDE9FE;padding:1px 6px;border-radius:6px}
  .role-btn{width:100%;margin-top:4px}
  /* Rules Box */
  .rules{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin:28px 0 36px}
  .rule{background:#fff;border:1px solid var(--line);border-radius:16px;padding:16px}
  .rule i{width:32px;height:32px;border-radius:9px;background:#F1F5F9;color:#334155;display:inline-flex;align-items:center;justify-content:center;margin-bottom:10px;font-size:13.5px}
  .rule b{display:block;font-size:13.5px;margin-bottom:4px}
  .rule p{margin:0;font-size:12.3px;color:var(--muted);line-height:1.55}
  .notice-off{background:#FEF3C7;border:1px solid #FDE68A;color:#92400E;border-radius:16px;padding:16px 18px;font-size:13.5px;margin-top:18px;display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap}
  .foot{border-top:1px solid var(--line);padding:22px 0 34px;color:var(--muted);font-size:12.5px;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
  .foot a{color:var(--primary);font-weight:600}
  .foot-by{display:inline-flex;align-items:center;gap:8px;flex-wrap:wrap}
  .foot-by a{display:inline-flex;align-items:center;transition:opacity .16s}
  .foot-by a:hover{opacity:.8}
  .foot-by img{height:20px;width:auto;display:block;transform:translateY(-3px)}
  @media (max-width:960px){.roles{grid-template-columns:repeat(2,1fr)}.rules{grid-template-columns:repeat(2,1fr)}}
  @media (max-width:640px){
    .roles,.rules{grid-template-columns:1fr}
    .hero-box{padding:24px 20px}
    .timer-card{width:100%}
    .nav-inner{height:auto;padding:12px 0}
  }
</style>
</head>
<body>
<header class="nav-bar">
  <div class="wrap nav-inner">
    <a class="brand" href="/home" aria-label="BANUR — Banua Nutrition">
      <img src="/brand/banur/BANUR-Horizontal-Ungu.svg" alt="BANUR — Banua Nutrition" style="height:34px;width:auto;display:block">
    </a>
    <div class="nav-actions">
      <a class="btn btn-ghost" href="/home"><i class="fa-solid fa-arrow-left"></i> Beranda &amp; Penawaran</a>
      <a class="btn btn-primary" href="/login"><i class="fa-solid fa-right-to-bracket"></i> Masuk Akun</a>
    </div>
  </div>
</header>

<main class="wrap">
  <section class="hero">
    <div class="hero-box">
      <div class="hero-top">
        <div>
          <div class="pill"><i class="fa-solid fa-bolt"></i> {{ $demoAktif ? 'MODE DEMO AKTIF · RESET SETIAP '.strtoupper($resetLabel) : 'PINTU MASUK DEMO BANUR' }}</div>
          <h1>Coba Langsung BANUR dengan 5 Peran SPPG</h1>
          <p><b>Banua Nutrition — Dari Banua untuk Gizi Indonesia.</b> Uji penyusunan siklus menu, perhitungan 30% AKG &amp; GGL (Perban BGN 5/2026), kebutuhan belanja BDD, stok/PO, deteksi alergi, HACCP, hingga ekspor 14+ laporan resmi BGN tanpa perlu mendaftar.</p>
        </div>
        @if($demoAktif)
        <div class="timer-card">
          <small><i class="fa-solid fa-rotate"></i> Reset Otomatis Berikutnya</small>
          <b>{{ $remaining }}</b>
          <span>Jadwal: {{ $nextReset }}<br>Kembali ke data awal setiap {{ $resetLabel }}.</span>
        </div>
        @endif
      </div>
    </div>

    @if(! $demoAktif)
      <div class="notice-off">
        <div><b>Mode Demo 1-Klik tidak diaktifkan di server ini.</b> Server berjalan dalam mode produksi SPPG. Silakan masuk menggunakan akun resmi Anda atau hubungi tim kami untuk akses sandbox demo.</div>
        <a class="btn btn-primary" href="/login">Ke Halaman Login →</a>
      </div>
    @endif
  </section>

  @php
    $meta = [
      'admin'    => ['ico' => 'fa-user-shield', 'accent' => '#5B3BE8', 'soft' => '#EDE9FE', 'badge' => 'Akses Penuh'],
      'gizi'     => ['ico' => 'fa-apple-whole', 'accent' => '#059669', 'soft' => '#D1FAE5', 'badge' => 'Gizi & Siklus'],
      'dapur'    => ['ico' => 'fa-kitchen-set', 'accent' => '#D97706', 'soft' => '#FEF3C7', 'badge' => 'Operasional'],
      'pengawas' => ['ico' => 'fa-shield-halved','accent' => '#E11D48', 'soft' => '#FFE4E6', 'badge' => 'HACCP & Sisa'],
      'akuntan'  => ['ico' => 'fa-calculator',  'accent' => '#0284C7', 'soft' => '#E0F2FE', 'badge' => 'Keuangan & PO'],
    ];
  @endphp

  <div class="section-head">
    <div>
      <h2>{{ $demoAktif ? 'Pilih Peran untuk Masuk Demo 1-Klik' : 'Lima Peran Operasional SPPG' }}</h2>
      <p>{{ $demoAktif ? 'Anda juga bisa berpindah peran kapan saja melalui bilah Mode Demo di bagian atas aplikasi.' : 'Setiap pengguna hanya melihat dan mengubah modul sesuai kewenangan perannya.' }}</p>
    </div>
    @if($demoAktif)
      <span style="font-size:12.5px;color:var(--muted)">Kata sandi manual semua akun demo: <code style="background:#EDE9FE;color:#4C1D95;padding:2px 7px;border-radius:6px;font-weight:700">password</code></span>
    @endif
  </div>

  <section class="roles">
    @foreach($accounts as $kode => $akun)
      @php $m = $meta[$kode] ?? $meta['admin']; @endphp
      <article class="role-card" style="--accent:{{ $m['accent'] }};--soft:{{ $m['soft'] }}">
        <div class="role-head">
          <span class="role-ico"><i class="fa-solid {{ $m['ico'] }}"></i></span>
          <span class="role-tag">{{ $m['badge'] }}</span>
        </div>
        <h3>{{ $akun['nama'] }}</h3>
        <p>{{ $akun['desc'] }}</p>
        @if($demoAktif)
          <div class="role-cred">
            <span>Email: <code>{{ $akun['email'] }}</code></span>
            <span>Sandi: <code>password</code></span>
          </div>
          <form method="post" action="/demo/masuk" style="margin:0">
            @csrf
            <input type="hidden" name="peran" value="{{ $kode }}">
            <button class="btn btn-primary role-btn" type="submit">
              <i class="fa-solid fa-play"></i> Masuk sebagai {{ $akun['nama'] }}
            </button>
          </form>
        @else
          <a class="btn btn-ghost role-btn" href="/login">Masuk dengan Akun SPPG →</a>
        @endif
      </article>
    @endforeach
  </section>

  <div class="section-head" style="margin-top:34px">
    <div>
      <h2>Aturan &amp; Batasan Lingkungan Demo</h2>
      <p>Dirancang agar tetap cepat, bersih, dan adil saat dicoba banyak pengunjung secara bergantian.</p>
    </div>
  </div>

  <section class="rules">
    <div class="rule">
      <i class="fa-solid fa-clock-rotate-left"></i>
      <b>Refresh Otomatis {{ $resetLabel }}</b>
      <p>Seluruh inputan menu, bahan, stok, PO, HACCP, dan sisa makanan otomatis kembali ke setelan awal setiap {{ $resetLabel }}.</p>
    </div>
    <div class="rule">
      <i class="fa-solid fa-gauge-high"></i>
      <b>Batasan Inputan Wajar</b>
      <p>Maksimal {{ $maxWrites }} aksi tulis/jam per pengunjung serta batas jumlah baris tabel untuk mencegah spam pada database demo bersama.</p>
    </div>
    <div class="rule">
      <i class="fa-solid fa-lock"></i>
      <b>Akun Demo Terlindungi</b>
      <p>Kelima akun bawaan demo tidak dapat dinonaktifkan atau diubah kata sandinya agar pengunjung berikutnya tetap bisa langsung masuk.</p>
    </div>
    <div class="rule">
      <i class="fa-solid fa-image"></i>
      <b>Unggah Logo Dikunci</b>
      <p>Unggah berkas logo dinonaktifkan di mode demo. Pada instalasi SPPG produksi, Anda bebas mengunggah logo &amp; kop surat resmi sendiri.</p>
    </div>
  </section>
</main>

<footer class="wrap foot">
  <div class="foot-by">
    <span>© {{ date('Y') }} BANUR (Banua Nutrition) · Dikembangkan oleh</span>
    <a href="{{ config('demo.company_url', 'https://teknobara.co.id/') }}" target="_blank" rel="noopener" title="Kunjungi {{ config('demo.company_name', 'Teknobara') }}">
      <img src="/img/teknobara-logo.svg" alt="{{ config('demo.company_name', 'Teknobara') }}">
    </a>
  </div>
  <div style="display:flex;gap:16px;flex-wrap:wrap">
    <a href="/home">Halaman Utama</a>
    <a href="/home#penawaran">Lihat Penawaran</a>
    <a href="/login">Masuk Akun</a>
  </div>
</footer>
</body>
</html>
