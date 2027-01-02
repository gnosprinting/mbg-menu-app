<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title', \App\Services\Plan::brandName()) · {{ \App\Services\Plan::brandName() }}</title>
<link rel="icon" href="/brand/banur/favicon.ico" sizes="16x16 32x32 48x48 64x64">
<link rel="icon" type="image/svg+xml" href="/brand/banur/favicon.svg" sizes="any">
<link rel="apple-touch-icon" sizes="180x180" href="/brand/banur/apple-touch-icon.png">
<link rel="manifest" href="/brand/banur/site.webmanifest">
<meta name="theme-color" content="#5B3BE8">
<link rel="stylesheet" href="/vendor/fontawesome/css/all.min.css">
<link rel="stylesheet" href="/css/ui.css?v=14">
<script>document.documentElement.dataset.theme = localStorage.getItem("mbg-theme") || "light";</script>
<meta name="csrf-token" content="{{ csrf_token() }}">
<script src="/js/search-select.js?v=3" defer></script>
<script src="/js/offline-queue.js?v=2" defer></script>
</head>
<body>
@php
$I = [
 'home'     => 'fa-house',
 'calendar' => 'fa-calendar-days',
 'leaf'     => 'fa-leaf',
 'target'   => 'fa-bullseye',
 'cart'     => 'fa-cart-shopping',
 'alert'    => 'fa-triangle-exclamation',
 'shield'   => 'fa-shield-halved',
 'box'      => 'fa-box',
 'trash'    => 'fa-trash-can',
 'users'    => 'fa-users',
 'flask'    => 'fa-flask',
 'file'     => 'fa-file-lines',
 'gear'     => 'fa-gear',
 'search'   => 'fa-magnifying-glass',
 'bell'     => 'fa-bell',
 'plus'     => 'fa-plus',
 'download' => 'fa-download',
 'logout'   => 'fa-arrow-right-from-bracket',
];
$nav = fn (string $path) => ($path === '/' ? (request()->is('/') || request()->is('beranda')) : (request()->is($path) || request()->is($path.'/*'))) ? 'on' : '';
$boleh = fn (string $fitur) => \App\Services\Akses::boleh($fitur);
$logo = \App\Services\Regulasi::setting('logo');
$sppgNama = \App\Services\Regulasi::setting('sppg_nama', 'SPPG');
$brandName = \App\Services\Plan::brandName();
$modeBgnBaru = \App\Services\Regulasi::isBaru();
$cacheVer = \App\Services\Memo::remember('cache.version', fn () => (int) \Illuminate\Support\Facades\Cache::get('mbg.cache_version', 1));
$shellCounts = \Illuminate\Support\Facades\Cache::remember("shell:counts:v{$cacheVer}", 300, fn () => [
    'pm_alergi' => DB::table('pm_alergi')->count(),
    'deviasi' => DB::table('haccp_log')->where('status', 'deviasi')->count(),
    'stok_menipis' => DB::table('stok_item')->whereColumn('stok', '<', 'minimum')->count(),
    'po_menunggu' => DB::table('po')->where('status', 'menunggu')->count(),
]);
$pmAlergiCount = (int) ($shellCounts['pm_alergi'] ?? 0);
$deviasiCount = (int) ($shellCounts['deviasi'] ?? 0);
$stokMenipisCount = (int) ($shellCounts['stok_menipis'] ?? 0);
$poMenungguCount = (int) ($shellCounts['po_menunggu'] ?? 0);
$notifs = [];
if ($deviasiCount > 0) {
    $notifs[] = ['label' => $deviasiCount.' deviasi HACCP terbuka', 'sub' => 'Perlu tindakan korektif segera', 'href' => '/haccp', 'cls' => 'red'];
}
if ($modeBgnBaru && $boleh('pengaturan.lihat')) {
    $slhsNav = \App\Services\Regulasi::statusSlhs();
    if (in_array($slhsNav['kode'], ['kedaluwarsa', 'segera', 'belum'], true)) {
        $notifs[] = ['label' => $slhsNav['label'], 'sub' => 'Lengkapi/perbarui SLHS SPPG di Pengaturan', 'href' => '/pengaturan', 'cls' => $slhsNav['cls']];
    }
}
if ($stokMenipisCount > 0) {
    $notifs[] = ['label' => $stokMenipisCount.' item stok di bawah minimum', 'sub' => 'Periksa stok dan buat PO bila perlu', 'href' => '/stok', 'cls' => 'orange'];
}
if ($poMenungguCount > 0) {
    $notifs[] = ['label' => $poMenungguCount.' PO menunggu persetujuan', 'sub' => 'Tinjau daftar purchase order', 'href' => '/stok', 'cls' => 'sky'];
}
@endphp

<div class="app">
  <aside class="side">
    <div class="brand">
      @if($logo)
        <img src="{{ Storage::url($logo) }}" alt="Logo" style="width:36px;height:36px;border-radius:12px;object-fit:cover">
      @elseif(! \App\Services\Plan::isWhiteLabel())
        <img src="/brand/banur/BANUR-Ikon-Ungu.svg" alt="BANUR" style="width:36px;height:36px;object-fit:contain;flex:none">
      @else
        <div class="logo">{{ mb_strtoupper(mb_substr($brandName, 0, 1)) }}</div>
      @endif
      <div><b>{{ $brandName }}</b><small>{{ $sppgNama }} · {{ $modeBgnBaru ? 'BGN 2026' : 'Mode Lama' }}</small></div>
    </div>

    <div class="nav-label">Utama</div>
    <a class="nav {{ $nav('/') }}" href="/"><i class="fa-solid {{ $I['home'] }}"></i> Beranda</a>
    <a class="nav {{ $nav('siklus') }}" href="/siklus"><i class="fa-solid {{ $I['calendar'] }}"></i> Siklus Menu</a>
    @if($boleh('gizi.lihat'))
      <a class="nav {{ $nav('komposisi') }}" href="/komposisi"><i class="fa-solid {{ $I['leaf'] }}"></i> Komposisi &amp; Gizi</a>
      <a class="nav {{ $nav('capaian') }}" href="/capaian"><i class="fa-solid {{ $I['target'] }}"></i> Capaian</a>
    @endif
    <a class="nav {{ $nav('kebutuhan') }}" href="/kebutuhan"><i class="fa-solid {{ $I['cart'] }}"></i> Kebutuhan Bahan</a>

    <div class="nav-label">Operasional</div>
    <a class="nav {{ $nav('alergi') }}{{ request()->is('varian') ? ' on' : '' }}" href="/alergi">
      <i class="fa-solid {{ $I['alert'] }}"></i> Alergi &amp; Varian
      @if($pmAlergiCount > 0)<span class="count">{{ $pmAlergiCount }}</span>@endif
    </a>
    <a class="nav {{ $nav('stok') }}" href="/stok"><i class="fa-solid {{ $I['box'] }}"></i> Stok</a>
    <a class="nav {{ $nav('haccp') }}" href="/haccp">
      <i class="fa-solid {{ $I['shield'] }}"></i> HACCP
      @if($deviasiCount > 0)<span class="count">{{ $deviasiCount }}</span>@endif
    </a>
    <a class="nav {{ $nav('sisa') }}" href="/sisa"><i class="fa-solid {{ $I['trash'] }}"></i> Sisa Makanan</a>

    <div class="nav-label">Data &amp; sistem</div>
    @if($boleh('master.lihat'))
      <a class="nav {{ $nav('master-penerima') }}" href="/master-penerima"><i class="fa-solid {{ $I['users'] }}"></i> Master Penerima</a>
    @endif
    @if($boleh('gizi.tulis'))
      <a class="nav {{ $nav('master-bahan') }}" href="/master-bahan"><i class="fa-solid {{ $I['leaf'] }}"></i> Master Bahan</a>
      <a class="nav {{ $nav('master-kategori') }}" href="/master-kategori"><i class="fa-solid {{ $I['target'] }}"></i> Master Kategori</a>
      <a class="nav {{ $nav('master-alergen') }}" href="/master-alergen"><i class="fa-solid {{ $I['alert'] }}"></i> Master Alergen</a>
    @endif
    @if($boleh('sumber.lihat'))
      <a class="nav {{ $nav('sumber') }}" href="/sumber"><i class="fa-solid {{ $I['file'] }}"></i> Data Sumber</a>
    @endif
    <a class="nav {{ $nav('laporan') }}" href="/laporan"><i class="fa-solid {{ $I['file'] }}"></i> Laporan</a>
    @if($boleh('audit.lihat'))
      <a class="nav {{ $nav('audit') }}" href="/audit"><i class="fa-solid fa-clipboard-list"></i> Audit Log</a>
    @endif
    @if($boleh('pengguna.kelola'))
      <a class="nav {{ $nav('pengguna') }}" href="/pengguna"><i class="fa-solid {{ $I['users'] }}"></i> Pengguna</a>
    @endif
    @if($boleh('pengaturan.lihat'))
      <a class="nav {{ $nav('pengaturan') }}" href="/pengaturan"><i class="fa-solid {{ $I['gear'] }}"></i> Pengaturan</a>
    @endif

    <div class="spacer"></div>
    <a class="profile" href="/profil" title="Profil & Ubah Kata Sandi" style="text-decoration:none;color:inherit">
      @php
        $u = auth()->user();
        $ini = collect(explode(' ', $u->name ?? 'MB'))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode('');
        $role = \App\Services\Akses::label($u->peran ?? null);
      @endphp
      <div class="av">{{ strtoupper($ini) }}</div>
      <div><b>{{ $u->name ?? 'Pengguna' }}</b><small>{{ $role }} · Ubah sandi</small></div>
    </a>
  </aside>
  <div class="nav-backdrop" id="nav-backdrop"></div>

  <div class="main">
    <header class="head">
      <button class="icon-btn menu-btn" id="menu-btn" aria-label="Buka menu" aria-expanded="false">
        <i class="fa-solid fa-bars"></i>
      </button>
      <div class="m-brand">
        @if($logo)
          <img src="{{ Storage::url($logo) }}" alt="Logo" style="width:32px;height:32px;border-radius:10px;object-fit:cover">
        @elseif(! \App\Services\Plan::isWhiteLabel())
          <img src="/brand/banur/BANUR-Ikon-Ungu.svg" alt="BANUR" style="width:32px;height:32px;object-fit:contain">
        @else
          <div class="logo">{{ mb_strtoupper(mb_substr($brandName, 0, 1)) }}</div>
        @endif
      </div>
      <div class="search" id="global-search-wrap">
        <i class="fa-solid {{ $I['search'] }}"></i>
        <input id="global-search" autocomplete="off" placeholder="Cari menu, bahan, atau halaman...">
        <kbd title="Tekan Ctrl+K atau Cmd+K untuk pencarian cepat">Ctrl+K</kbd>
        <div class="search-drop" id="global-search-results"></div>
      </div>
      <div class="right">
        <div class="notif-wrap">
          <button class="icon-btn" id="notif-btn" type="button" title="Notifikasi operasional" aria-label="Notifikasi" aria-expanded="false">
            <i class="fa-solid {{ $I['bell'] }}"></i>
            @if(count($notifs) > 0)<span class="dot"></span>@endif
          </button>
          <div class="notif-pop" id="notif-pop">
            <div class="notif-head"><b>Notifikasi</b><span class="chip {{ count($notifs) ? 'red' : 'green' }}">{{ count($notifs) }}</span></div>
            @forelse($notifs as $n)
              <a class="notif-item" href="{{ $n['href'] }}">
                <span class="chip {{ $n['cls'] }}">!</span>
                <div><b>{{ $n['label'] }}</b><small>{{ $n['sub'] }}</small></div>
              </a>
            @empty
              <div class="empty" style="padding:16px">Semua operasional dalam kondisi aman.</div>
            @endforelse
          </div>
        </div>
        <button class="icon-btn" id="theme-btn" type="button" title="Tema gelap/terang" aria-label="Tema gelap atau terang"><i class="fa-solid fa-moon"></i></button>
        @if($boleh('pengaturan.lihat'))
          <a class="icon-btn hide-sm" href="/pengaturan" title="Pengaturan" aria-label="Pengaturan"><i class="fa-solid {{ $I['gear'] }}"></i></a>
        @endif
        @if($boleh('menu.tulis'))
          <a class="btn" href="/siklus"><i class="fa-solid {{ $I['plus'] }}"></i> <span class="btn-label">Buat Menu</span></a>
        @endif
        <form method="post" action="/logout" style="margin:0">
          @csrf
          <button class="icon-btn" title="Keluar" aria-label="Keluar"><i class="fa-solid {{ $I['logout'] }}"></i></button>
        </form>
        <a class="avatar" href="/profil" title="Profil & Ubah Kata Sandi ({{ $u->name ?? 'Pengguna' }})" style="text-decoration:none">{{ strtoupper($ini ?? 'M') }}</a>
      </div>
    </header>

    <main class="content">
      @if(\App\Services\Demo::enabled())
        @php $curPeran = auth()->user()?->peran; @endphp
        <div class="demo-bar" role="region" aria-label="Status Mode Demo">
          <div class="demo-meta">
            <span class="demo-pill"><i class="fa-solid fa-bolt"></i> MODE DEMO</span>
            <span>Inputan dibatasi &amp; otomatis kembali ke setelan awal setiap <b>{{ \App\Services\Demo::resetIntervalLabel() }}</b> · reset berikutnya dalam <b>{{ \App\Services\Demo::remainingHuman() }}</b>.</span>
          </div>
          <div class="demo-switch">
            @foreach(['admin' => 'Admin', 'gizi' => 'Gizi', 'dapur' => 'Dapur', 'pengawas' => 'Pengawas', 'akuntan' => 'Akuntan'] as $k => $lbl)
              <form method="post" action="/demo/masuk" style="margin:0">
                @csrf
                <input type="hidden" name="peran" value="{{ $k }}">
                <button class="demo-role-btn {{ $curPeran === $k ? 'on' : '' }}" type="submit" title="Ganti peran demo ke {{ $lbl }}">{{ $lbl }}</button>
              </form>
            @endforeach
            <a class="demo-home" href="/home">Info &amp; Penawaran ↗</a>
          </div>
        </div>
      @endif
      @if(session('ok'))<div class="alert ok">✓ <span style="white-space:pre-line">{{ session('ok') }}</span></div>@endif
      @if(session('galat'))<div class="alert bad">⚠ <span style="white-space:pre-line">{{ session('galat') }}</span></div>@endif
      @if($errors->any())
        <div class="alert bad">⚠ <span>{{ $errors->first() }}</span></div>
      @endif
      @yield('content')
    </main>
  </div>
</div>
<script>
  (function () {
    var btn = document.getElementById('theme-btn');
    if (!btn) return;
    var icon = btn.querySelector('i');
    function paint() {
      var dark = document.documentElement.dataset.theme === 'dark';
      icon.className = 'fa-solid ' + (dark ? 'fa-sun' : 'fa-moon');
    }
    btn.addEventListener('click', function () {
      var dark = document.documentElement.dataset.theme === 'dark';
      document.documentElement.dataset.theme = dark ? 'light' : 'dark';
      localStorage.setItem('mbg-theme', dark ? 'light' : 'dark');
      paint();
    });
    paint();
  })();
</script>
<script>
  (function () {
    var btn = document.getElementById('menu-btn');
    var side = document.querySelector('.side');
    var bd = document.getElementById('nav-backdrop');
    if (!btn || !side || !bd) return;
    function setNav(open) {
      side.classList.toggle('open', open);
      bd.classList.toggle('show', open);
      document.body.classList.toggle('nav-open', open);
      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    }
    btn.addEventListener('click', function () { setNav(!side.classList.contains('open')); });
    bd.addEventListener('click', function () { setNav(false); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') setNav(false); });
    side.querySelectorAll('a').forEach(function (a) {
      a.addEventListener('click', function () { setNav(false); });
    });
  })();
</script>
<script>
  // Notifikasi & Pencarian global (⌘K / Ctrl+K)
  (function () {
    var nBtn = document.getElementById('notif-btn');
    var nPop = document.getElementById('notif-pop');
    if (nBtn && nPop) {
      nBtn.addEventListener('click', function (e) {
        e.stopPropagation();
        var open = nPop.classList.toggle('open');
        nBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
      });
      document.addEventListener('click', function (e) {
        if (!nPop.contains(e.target) && e.target !== nBtn) {
          nPop.classList.remove('open');
          nBtn.setAttribute('aria-expanded', 'false');
        }
      });
    }

    var inp = document.getElementById('global-search');
    var drop = document.getElementById('global-search-results');
    var wrap = document.getElementById('global-search-wrap');
    if (!inp || !drop || !wrap) return;
    var timer = null;
    function esc(s) {
      return String(s || '').replace(/[&<>"']/g, function (c) {
        return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
      });
    }
    function load(q) {
      fetch('/cari?q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json' } })
        .then(function (r) { return r.json(); })
        .then(function (items) {
          if (!items.length) {
            drop.innerHTML = '<div class="ss-empty">Tidak ada hasil yang cocok.</div>';
          } else {
            drop.innerHTML = items.map(function (it) {
              return '<a class="search-item" href="' + esc(it.url) + '"><div><b>' + esc(it.judul) +
                '</b><small>' + esc(it.sub) + '</small></div><span class="chip violet">' + esc(it.jenis) + '</span></a>';
            }).join('');
          }
          drop.classList.add('open');
        }).catch(function () {});
    }
    inp.addEventListener('focus', function () { load(inp.value.trim()); });
    inp.addEventListener('input', function () {
      clearTimeout(timer);
      timer = setTimeout(function () { load(inp.value.trim()); }, 160);
    });
    document.addEventListener('keydown', function (e) {
      if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
        e.preventDefault();
        inp.focus();
        inp.select();
      } else if (e.key === 'Escape') {
        drop.classList.remove('open');
        if (nPop) nPop.classList.remove('open');
      }
    });
    document.addEventListener('click', function (e) {
      if (!wrap.contains(e.target)) drop.classList.remove('open');
    });
  })();
</script>
<script>
  // Tandai tabel yang lebih lebar dari layar dan tampilkan petunjuk geser.
  (function () {
    function markTables() {
      document.querySelectorAll('.table-wrap').forEach(function (wrap) {
        var scrollable = wrap.scrollWidth > wrap.clientWidth + 4;
        wrap.classList.toggle('is-scrollable', scrollable);
        var prev = wrap.previousElementSibling;
        if (scrollable && (!prev || !prev.classList.contains('table-hint'))) {
          var hint = document.createElement('div');
          hint.className = 'table-hint';
          hint.innerHTML = '<i class="fa-solid fa-arrows-left-right"></i> Geser tabel untuk melihat kolom lain';
          wrap.parentNode.insertBefore(hint, wrap);
        } else if (!scrollable && prev && prev.classList.contains('table-hint')) {
          prev.remove();
        }
      });
    }
    document.addEventListener('DOMContentLoaded', function () {
      markTables();
      setTimeout(markTables, 250);
    });
    window.addEventListener('resize', markTables);
  })();
</script>
</body>
</html>
