@extends('layouts.shell')
@section('title','Beranda')
@section('content')
@php
  $rp = fn ($v) => number_format((float) $v, 0, ',', '.');
  $jam = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'][now()->dayOfWeek];
  $sppgNama = \App\Services\Regulasi::setting('sppg_nama', 'SPPG');
  $targetPersen = (int) \App\Services\Regulasi::setting('target_persen', 30);
  $chartData = $chart ?? [];
  $nHari = max(count($chartData), 1);
  $x0 = 46; $x1 = 696; $yTop = 20; $yBot = 188;
  $minY = 60; $maxY = 140;
  $mapY = function ($val) use ($yTop, $yBot, $minY, $maxY) {
      $clamped = max($minY, min($maxY, (float) $val));
      return round($yBot - ($clamped - $minY) / ($maxY - $minY) * ($yBot - $yTop), 1);
  };
  $ptsE = []; $ptsKh = []; $selX = $x0; $selY = $mapY(100);
  foreach ($chartData as $idx => $pt) {
      $x = $nHari > 1 ? round($x0 + $idx * ($x1 - $x0) / ($nHari - 1), 1) : round(($x0 + $x1) / 2, 1);
      $ye = $mapY($pt['energi']);
      $ykh = $mapY($pt['kh']);
      $ptsE[] = ['x' => $x, 'y' => $ye, 'hari' => $pt['hari'], 'val' => $pt['energi']];
      $ptsKh[] = ['x' => $x, 'y' => $ykh];
      if ((int) $pt['hari'] === (int) $hari) {
          $selX = $x; $selY = $ye;
      }
  }
  $polyE = collect($ptsE)->map(fn ($p) => $p['x'].','.$p['y'])->implode(' ');
  $polyKh = collect($ptsKh)->map(fn ($p) => $p['x'].','.$p['y'])->implode(' ');
  $areaE = $polyE ? $polyE.' '.$x1.','.$yBot.' '.$x0.','.$yBot : '';
  $y100 = $mapY(100);
  $y90 = $mapY(90);
  $tipX = min($x1 - 122, max($x0 + 6, $selX - 58));
  $terpicuCount = is_countable($pmTerpicu) ? count($pmTerpicu) : 0;
  $penggantiOk = (int) ($penggantiTerisi ?? 0);
@endphp

<div class="page-top">
  <div>
    <h1>Beranda</h1>
    <p>Ringkasan operasional {{ $sppgNama }} ·
       {{ $jam }}, {{ now()->translatedFormat('j F Y') }} · siklus {{ $siklus->jumlah_hari }} hari (hari {{ $hari }})</p>
  </div>
  <div class="actions">
    @if(!empty($modeBaru))
      <span class="chip green" title="Peraturan Baru BGN 2026 aktif">BGN 2026</span>
    @else
      <span class="chip orange" title="Mode standar lama aktif">Mode Lama</span>
    @endif
    <form method="get" action="/" style="margin:0">
      <select name="hari" onchange="this.form.submit()" aria-label="Pilih hari siklus" style="border:1px solid var(--line);border-radius:10px;padding:7px 10px;font:inherit;font-size:11.8px">
        @for($h = 1; $h <= $siklus->jumlah_hari; $h++)
          <option value="{{ $h }}" @selected($h == $hari)>Hari {{ $h }}</option>
        @endfor
      </select>
    </form>
    <a class="btn ghost" href="/laporan?hari={{ $hari }}"><i class="fa-solid fa-file-export"></i> Ekspor</a>
  </div>
</div>

<div class="kpis">
  <div class="kpi" style="--tint:var(--lilac);--accent:var(--violet)">
    <div class="top"><span class="lbl">Penerima manfaat</span><span class="ico"><i class="fa-solid fa-users"></i></span></div>
    <div class="val">{{ $rp($penerima['total']) }} <small>porsi</small></div>
    <div class="meta">{{ $penerima['per_kategori']->count() }} kategori aktif terdaftar</div>
  </div>

  <div class="kpi" style="--tint:var(--skybg);--accent:var(--sky)">
    <div class="top"><span class="lbl">Pagu hari ini</span><span class="ico"><i class="fa-solid fa-wallet"></i></span></div>
    <div class="val">Rp {{ number_format($pagu / 1000000, 1, ',', '.') }} <small>juta</small></div>
    <div class="meta"><span class="badge info">{{ $pagu > 0 ? round($belanja['total'] / $pagu * 100) : 0 }}%</span> terpakai untuk bahan</div>
  </div>

  <div class="kpi" style="--tint:var(--mint);--accent:var(--emerald)">
    <div class="top"><span class="lbl">Belanja bahan</span><span class="ico"><i class="fa-solid fa-cart-shopping"></i></span></div>
    <div class="val">Rp {{ number_format($belanja['total'] / 1000000, 1, ',', '.') }} <small>juta</small></div>
    <div class="meta"><span class="badge up">estimasi</span> {{ count($belanja['rows']) }} kategori · {{ $rp(collect($belanja['rows'])->sum('porsi')) }} porsi</div>
  </div>

  <div class="kpi" style="--tint:var(--lemon);--accent:var(--amber)">
    <div class="top"><span class="lbl">Capaian gizi</span><span class="ico"><i class="fa-solid fa-bullseye"></i></span></div>
    <div class="val">{{ round($avg) }} <small>% target</small></div>
    <div class="meta">rata-rata terhadap {{ $targetPersen }}% AKG · {{ $terpicuCount ? $terpicuCount.' PM alergi terpicu' : 'alergi aman' }}</div>
  </div>
</div>

@if(!empty($modeBaru) && !empty($anggaranBgn))
<div class="card" style="margin-bottom:14px;border-left:4px solid #12B981">
  <div class="card-head">
    <div>
      <h3>Ringkasan Kepatuhan &amp; Pagu BGN 2026</h3>
      <div class="sub">Perban BGN 5/2026 &amp; 13/2026 · Pagu bahan 2 tingkat (Rp {{ $rp($anggaranBgn['cfg']['pagu_kecil']) }} / Rp {{ $rp($anggaranBgn['cfg']['pagu_besar']) }}) · jadwal 3B {{ $anggaranBgn['cfg']['jadwal_3b'] }}</div>
    </div>
    <div class="right">
      @php
        $slhsBelum = !empty($slhs) && ($slhs['kode'] ?? '') === 'belum';
        $bisaPengaturan = \App\Services\Akses::boleh('pengaturan.lihat');
      @endphp
      @if(!empty($slhs))
        @if(($slhs['kode'] ?? '') !== 'aktif' && $bisaPengaturan)
          <a class="chip {{ $slhs['cls'] }}" href="/pengaturan" style="text-decoration:none" title="Klik untuk mengisi atau memperbarui SLHS">{{ $slhs['label'] }}</a>
        @else
          <span class="chip {{ $slhs['cls'] }}">{{ $slhs['label'] }}</span>
        @endif
      @endif
      @if($slhsBelum && $bisaPengaturan)
        <a class="link" href="/pengaturan" title="Lengkapi Nomor & Masa Berlaku SLHS terlebih dahulu">Format BGN →</a>
      @else
        <a class="link" href="/laporan?hari={{ $hari }}">Format BGN →</a>
      @endif
    </div>
  </div>
  <div class="grid g-3">
    <div class="item" style="border:0;padding:4px 0">
      <div><b>Pagu bahan baku (2 tingkat)</b><small>{{ $rp($anggaranBgn['porsi_kecil']) }} porsi kecil · {{ $rp($anggaranBgn['porsi_besar']) }} porsi besar</small></div>
      <div class="right"><span class="badge info">Rp {{ number_format($anggaranBgn['pagu_bahan'] / 1000000, 2, ',', '.') }} jt</span></div>
    </div>
    <div class="item" style="border:0;padding:4px 0">
      <div><b>Operasional &amp; Insentif SPPG</b><small>Op maks Rp {{ $rp($anggaranBgn['cfg']['pagu_operasional']) }} · Ins Rp {{ $rp($anggaranBgn['cfg']['pagu_insentif']) }}/porsi</small></div>
      <div class="right"><span class="badge up">Rp {{ number_format(($anggaranBgn['operasional'] + $anggaranBgn['insentif']) / 1000000, 2, ',', '.') }} jt</span></div>
    </div>
    <div class="item" style="border:0;padding:4px 0">
      <div><b>Total plafon Banper / hari</b><small>Sasaran 3B: {{ $rp($anggaranBgn['porsi_3b']) }} porsi (distribusi 2×/mgg)</small></div>
      <div class="right"><span class="chip violet">Rp {{ number_format($anggaranBgn['total_banper'] / 1000000, 2, ',', '.') }} jt</span></div>
    </div>
  </div>
</div>
@endif

<div class="grid g-2-1">
  <div class="card">
    <div class="card-head">
      <div><h3>Capaian gizi harian</h3><div class="sub">Energi &amp; karbohidrat (% target {{ $targetPersen }}% AKG · {{ $sd->nama }}) · {{ $siklus->jumlah_hari }} hari siklus</div></div>
      <div class="right"><span class="chip violet">Siklus {{ $siklus->jumlah_hari }} hari</span></div>
    </div>
    <svg viewBox="0 0 720 225" style="width:100%;height:220px" class="chart-svg">
      @foreach([140, 120, 100, 80, 60] as $tick)
        @php $ty = $mapY($tick); @endphp
        <line class="gridline" x1="{{ $x0 }}" y1="{{ $ty }}" x2="{{ $x1 }}" y2="{{ $ty }}"/>
        <text class="axis" x="4" y="{{ $ty + 3 }}">{{ $tick }}%</text>
      @endforeach
      <line x1="{{ $x0 }}" y1="{{ $y100 }}" x2="{{ $x1 }}" y2="{{ $y100 }}" stroke="#7B4DFF" stroke-opacity=".45" stroke-width="1.3" stroke-dasharray="5 5"/>
      <line x1="{{ $x0 }}" y1="{{ $y90 }}" x2="{{ $x1 }}" y2="{{ $y90 }}" stroke="#FFB020" stroke-opacity=".65" stroke-width="1.2" stroke-dasharray="3 4"/>
      <defs><linearGradient id="g1" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="#A78BFA" stop-opacity=".42"/><stop offset="100%" stop-color="#A78BFA" stop-opacity="0"/></linearGradient></defs>
      @if($areaE)<polygon points="{{ $areaE }}" fill="url(#g1)"/>@endif
      @if($polyKh)<polyline points="{{ $polyKh }}" fill="none" stroke="#22A6FF" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>@endif
      @if($polyE)<polyline points="{{ $polyE }}" fill="none" stroke="#7B4DFF" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>@endif
      <line x1="{{ $selX }}" y1="{{ $yTop }}" x2="{{ $selX }}" y2="{{ $yBot }}" stroke="#C9BDF5" stroke-width="1.2" stroke-dasharray="3 4"/>
      @foreach($ptsE as $p)
        <circle cx="{{ $p['x'] }}" cy="{{ $p['y'] }}" r="{{ (int) $p['hari'] === (int) $hari ? 4.8 : 3 }}" fill="{{ (int) $p['hari'] === (int) $hari ? '#fff' : '#7B4DFF' }}" stroke="#7B4DFF" stroke-width="2.2"/>
        <text class="axis" x="{{ $p['x'] }}" y="210" text-anchor="middle">H{{ $p['hari'] }}</text>
      @endforeach
      <rect class="chart-tip-bg" x="{{ $tipX }}" y="22" width="122" height="24" rx="8"/>
      <text class="chart-tip-txt" x="{{ $tipX + 10 }}" y="38">Hari {{ $hari }} · {{ round($c3['pct']['energi']) }}%</text>
    </svg>
    <div class="legend-row">
      <span><i style="background:#7B4DFF"></i>Energi</span>
      <span><i style="background:#22A6FF"></i>Karbohidrat</span>
      <span><i style="background:#A78BFA"></i>Target 100%</span>
      <span><i style="background:#FFB020"></i>Batas bawah 90%</span>
    </div>
  </div>

  <div class="card">
    <div class="card-head"><div><h3>Distribusi energi</h3><div class="sub">Menu hari {{ $hari }} · {{ $sd->nama }}</div></div></div>
    <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap">
      @php
        $circ = 2 * M_PI * 54;
        $khD = $dist['kh'] / 100 * $circ;
        $lD  = $dist['lemak'] / 100 * $circ;
        $pD  = $dist['protein'] / 100 * $circ;
      @endphp
      <svg viewBox="0 0 180 180" style="width:162px;height:162px;flex:none;margin:0 auto">
        <circle class="donut-track" cx="90" cy="90" r="54" fill="none" stroke="#F1EEFB" stroke-width="16"/>
        <g transform="rotate(-90 90 90)">
          <circle cx="90" cy="90" r="54" fill="none" stroke="#7B4DFF" stroke-width="16" stroke-dasharray="{{ $khD }} {{ $circ }}"/>
          <circle cx="90" cy="90" r="54" fill="none" stroke="#22A6FF" stroke-width="16" stroke-dasharray="{{ $lD }} {{ $circ }}" stroke-dashoffset="-{{ $khD }}"/>
          <circle cx="90" cy="90" r="54" fill="none" stroke="#FFB020" stroke-width="16" stroke-dasharray="{{ $pD }} {{ $circ }}" stroke-dashoffset="-{{ $khD + $lD }}"/>
        </g>
        <text class="donut-val" x="90" y="86" text-anchor="middle">{{ round($c3['pct']['energi']) }}%</text>
        <text class="donut-sub" x="90" y="104" text-anchor="middle">capaian energi</text>
      </svg>
      <div style="flex:1;min-width:160px">
        <div class="item"><span class="dotc" style="background:#7B4DFF"></span><div><b>Karbohidrat</b><small>{{ round($dist['kh']) }}% energi</small></div><div class="right"><span class="badge {{ $dist['kh'] >= 55 && $dist['kh'] <= 65 ? 'up' : 'warn' }}">{{ $dist['kh'] >= 55 && $dist['kh'] <= 65 ? '✓ ideal' : 'cek' }}</span></div></div>
        <div class="item"><span class="dotc" style="background:#22A6FF"></span><div><b>Lemak</b><small>{{ round($dist['lemak']) }}% energi</small></div><div class="right"><span class="badge {{ $dist['lemak'] >= 20 && $dist['lemak'] <= 30 ? 'up' : 'warn' }}">{{ $dist['lemak'] >= 20 && $dist['lemak'] <= 30 ? '✓ ideal' : 'cek' }}</span></div></div>
        <div class="item"><span class="dotc" style="background:#FFB020"></span><div><b>Protein</b><small>{{ round($dist['protein']) }}% energi</small></div><div class="right"><span class="badge {{ $dist['protein'] >= 15 && $dist['protein'] <= 20 ? 'up' : 'warn' }}">{{ $dist['protein'] >= 15 && $dist['protein'] <= 20 ? '✓ ideal' : 'cek' }}</span></div></div>
      </div>
    </div>
    <div class="footnote">Protein {{ number_format($c3['total']['protein'], 1, ',', '.') }} g ({{ round($c3['pct']['protein']) }}% target {{ $targetPersen }}% AKG) — menu dirancang kaya protein untuk pencegahan stunting.</div>
  </div>
</div>

<div class="grid g-1-1-1" style="margin-top:14px">
  <div class="card">
    <div class="card-head"><div><h3>Siklus menu {{ $siklus->jumlah_hari }} hari</h3><div class="sub">13 kategori memakai menu induk yang sama</div></div><div class="right"><a class="link" href="/siklus">Lihat semua →</a></div></div>
    <div class="table-wrap"><table class="tbl-compact">
      <thead><tr><th>Hari</th><th>Menu</th><th class="num">Energi</th><th>Status</th></tr></thead>
      <tbody>
        @foreach($menu as $m)
          @php $w = ['#FF5C6C','#FFB020','#12B981','#7B4DFF'][$loop->index % 4]; @endphp
          <tr>
            <td class="strong">{{ $m->hari }}</td>
            <td><a href="/?hari={{ $m->hari }}" class="tbl-name"><i class="dotc" style="background:{{ $w }}"></i>{{ $m->nama }}</a></td>
            <td class="num" style="white-space:nowrap">{{ round($m->energi) }} kkal</td>
            <td><span class="chip {{ $m->hari == $hari ? 'violet' : 'green' }}">{{ $m->hari == $hari ? 'Dipilih' : 'Siap' }}</span></td>
          </tr>
        @endforeach
      </tbody>
    </table></div>
  </div>

  <div class="card">
    <div class="card-head"><div><h3>Belanja per kategori</h3><div class="sub">Hari {{ $hari }} · sesuai penerima aktif (fallback 100 porsi)</div></div></div>
    @php $maxB = collect($belanja['rows'])->max('belanja') ?: 1; @endphp
    @foreach(collect($belanja['rows'])->sortByDesc('belanja')->take(6) as $r)
      <div style="margin-top:9px">{{ $r['kategori'] }} <span class="muted">· {{ $rp($r['porsi']) }} porsi</span> — Rp {{ number_format($r['belanja']/1000, 0, ',', '.') }} rb
        <div class="bar"><i style="width:{{ max(4, round($r['belanja'] / $maxB * 100)) }}%;background:#7B4DFF"></i></div>
      </div>
    @endforeach
  </div>

  <div class="card">
    <div class="card-head"><div><h3>Stok perlu perhatian</h3><div class="sub">{{ $stokKritis->count() }} item di bawah minimum</div></div><div class="right"><a class="link" href="/stok">PO →</a></div></div>
    <div class="list">
      @forelse($stokKritis as $s)
        <div class="item">
          <div class="thumb">{{ strtoupper(substr($s->nama, 0, 1)) }}</div>
          <div><b>{{ $s->nama }}</b><small>{{ rtrim(rtrim(number_format($s->stok, 2, ',', '.'), '0'), ',') }} {{ $s->satuan }} · min {{ rtrim(rtrim(number_format($s->minimum, 2, ',', '.'), '0'), ',') }}</small></div>
          <div class="right"><span class="badge {{ $s->stok <= 0 ? 'down' : 'warn' }}">{{ $s->stok <= 0 ? 'habis' : 'menipis' }}</span></div>
        </div>
      @empty
        <div class="empty">Semua stok di atas minimum.</div>
      @endforelse
    </div>
  </div>
</div>

<div class="banner">
  <div class="banner-ico">
    <i class="fa-solid fa-shield-halved" style="font-size:15px;color:#7B4DFF"></i>
  </div>
  <div>
    <div class="big">{{ $terpicuCount ? $terpicuCount.' PM alergi terpicu pada hari '.$hari : 'Tidak ada alergi terpicu pada hari '.$hari }}</div>
    <p>
      @if($terpicuCount === 0)
        Menu hari {{ $hari }} aman untuk seluruh PM terdaftar.
      @elseif($penggantiOk >= $terpicuCount)
        Seluruh menu pengganti ({{ $penggantiOk }}/{{ $terpicuCount }}) sudah terisi dan laporan siap diunduh.
      @else
        Menu pengganti baru terisi {{ $penggantiOk }}/{{ $terpicuCount }} — lengkapi sebelum laporan diunduh.
      @endif
    </p>
  </div>
  <div class="right"><a class="btn" href="/alergi?hari={{ $hari }}">Buka deteksi</a></div>
</div>

@endsection
