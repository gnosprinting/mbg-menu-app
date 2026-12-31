@extends('layouts.shell')
@section('title','Laporan')
@section('content')
@php
  $fmtSize = fn ($bytes) => $bytes >= 1048576
      ? number_format($bytes / 1048576, 1, ',', '.').' MB'
      : max(1, (int) round($bytes / 1024)).' KB';
  $qMenu = 'kategori='.$kat->id.'&hari='.$hari;
  $qBelanja = $qMenu.'&porsi='.$porsi;
  $qRentang = 'rentang='.$rentang;
  $peranAktif = auth()->user()?->peran;
  $bolehBersih = $peranAktif === 'admin';
  $bolehSpj = in_array($peranAktif, ['admin', 'akuntan'], true);
  $bolehLampiran = in_array($peranAktif, ['admin', 'gizi', 'akuntan'], true);
  $bolehKlinis = in_array($peranAktif, ['admin', 'gizi', 'dapur', 'pengawas'], true);
  $bolehLaporanBgnResmi = \App\Services\Plan::allows('laporan_bgn_resmi');
@endphp

<div class="page-top">
  <div><h1>Laporan</h1><p>Ekspor langsung dari database · PDF dan Excel dengan kop surat SPPG</p></div>
  <div class="actions">
    <div class="seg">
      <a class="{{ $rentang === 'hari' ? 'on' : '' }}" href="/laporan?{{ $qBelanja }}&rentang=hari">Hari ini</a>
      <a class="{{ $rentang === '14' ? 'on' : '' }}" href="/laporan?{{ $qBelanja }}&rentang=14">14 hari</a>
      <a class="{{ $rentang === '30' ? 'on' : '' }}" href="/laporan?{{ $qBelanja }}&rentang=30">30 hari</a>
      <a class="{{ $rentang === 'semua' ? 'on' : '' }}" href="/laporan?{{ $qBelanja }}&rentang=semua">Semua</a>
    </div>
  </div>
</div>

<form method="get" action="/laporan" class="toolbar">
  <input type="hidden" name="rentang" value="{{ $rentang }}">
  <select name="kategori" onchange="this.form.submit()" aria-label="Pilih kategori">
    @foreach($kategori as $k)<option value="{{ $k->id }}" @selected($k->id == $kat->id)>{{ $k->nama }}</option>@endforeach
  </select>
  <select name="hari" onchange="this.form.submit()" aria-label="Pilih hari">
    @for($h = 1; $h <= $jumlah; $h++)<option value="{{ $h }}" @selected($h == $hari)>Hari {{ $h }}</option>@endfor
  </select>
  <select name="porsi" onchange="this.form.submit()" aria-label="Pilih jumlah porsi">
    @foreach([100, 300, 500, 1000] as $p)<option value="{{ $p }}" @selected($p == $porsi)>{{ $p }} porsi</option>@endforeach
  </select>
  <div class="grow"></div>
  <span class="chip violet">{{ $kat->kode }} · Hari {{ $hari }} · {{ $porsi }} porsi</span>
  <span class="chip {{ !empty($modeBaru) ? 'green' : 'orange' }}">{{ !empty($modeBaru) ? 'Format BGN 2026' : 'Format Lama' }}</span>
</form>

@if(!empty($modeBaru))
<div class="card" style="margin-bottom:14px;border-left:4px solid #12B981">
  <div class="card-head">
    <div>
      <h3>Format Laporan Resmi BGN Terbaru (SK 401.1/2025 · Perban 5 &amp; 13/2026)</h3>
      <div class="sub">Dilengkapi ID SPPG, rincian 3 komponen Banper (Bahan Baku 2 tingkat, Operasional, Insentif), kepatuhan GGL/SLHS, dan blok tanda tangan resmi</div>
    </div>
    <div class="right"><span class="chip green">Mode BGN 2026</span></div>
  </div>
  <div class="grid g-2">
    <div class="card" style="box-shadow:none">
      <div class="card-head"><div><h3>Laporan Harian Operasional SPPG</h3><div class="sub">Menu, gizi + GGL, tahapan HACCP, &amp; estimasi keuangan harian</div></div></div>
      <p class="card-desc">Format harian Ahli Gizi / Dapur untuk arsip SIPGN: 5 komponen menu, nilai gizi ({{ $kat->kode }}), status HACCP hari ini, dan 3 komponen plafon harian.</p>
      <div style="display:flex;gap:8px;margin-top:12px">
        @if($bolehLaporanBgnResmi)
          <a class="btn sm" href="/export/harian-sppg.pdf?{{ $qMenu }}"><i class="fa-solid fa-file-pdf"></i> Unduh PDF</a>
        @else
          <span class="chip orange">Tersedia di Paket SPPG Pro / Custom</span>
        @endif
      </div>
    </div>

    <div class="card" style="box-shadow:none">
      <div class="card-head"><div><h3>Berita Acara Serah Terima (BAST) MBG</h3><div class="sub">Bukti serah terima paket makanan SPPG → Sekolah / Posyandu</div></div></div>
      <p class="card-desc">Rekap penerima manfaat &amp; porsi tersalurkan hari {{ $hari }}, keterangan kondisi segel, serta blok tanda tangan Pihak I, Pihak II, dan Kepala Sekolah.</p>
      @if($bolehLaporanBgnResmi)
        <form method="get" action="/export/bast.pdf" style="display:flex;gap:8px;margin-top:10px;flex-wrap:wrap;align-items:center">
          <input type="hidden" name="hari" value="{{ $hari }}">
          <select name="lokasi" aria-label="Pilih lokasi BAST" style="border:1px solid var(--line);border-radius:10px;padding:6px 10px;font:inherit;font-size:11.5px;flex:1;min-width:150px">
            <option value="">Semua lokasi aktif</option>
            @foreach(($lokasi ?? collect()) as $l)<option value="{{ $l->id }}">{{ $l->nama }}</option>@endforeach
          </select>
          <button class="btn sm" type="submit"><i class="fa-solid fa-file-pdf"></i> BAST PDF</button>
        </form>
      @else
        <div style="margin-top:12px"><span class="chip orange">Tersedia di Paket SPPG Pro / Custom</span></div>
      @endif
    </div>

    <div class="card" style="box-shadow:none">
      <div class="card-head"><div><h3>SPJ Keuangan Banper SPPG (3 Komponen)</h3><div class="sub">Pagu bahan 2 tingkat (Rp 8 rb / 10 rb) + Operasional + Insentif</div></div></div>
      <p class="card-desc">Ringkasan plafon &amp; realisasi bahan baku per kategori, plafon operasional dapur, insentif layanan Perban 13/2026, daftar PO, dan TTD Kepala SPPG &amp; Akuntan.</p>
      <div style="display:flex;gap:8px;margin-top:12px">
        @if(! $bolehLaporanBgnResmi)
          <span class="chip orange">Tersedia di Paket SPPG Pro / Custom</span>
        @elseif($bolehSpj)
          <a class="btn sm" href="/export/spj-keuangan.pdf?hari={{ $hari }}"><i class="fa-solid fa-file-pdf"></i> SPJ PDF</a>
          <a class="btn ghost sm" href="/export/spj-keuangan.xlsx?hari={{ $hari }}"><i class="fa-solid fa-file-excel"></i> SPJ Excel</a>
        @else
          <span class="chip orange">Khusus Admin &amp; Akuntan</span>
        @endif
      </div>
    </div>

    <div class="card" style="box-shadow:none">
      <div class="card-head"><div><h3>Laporan Pelaksanaan SPPG (Lampiran XVI)</h3><div class="sub">Format berkala 2 mingguan / bulanan SK Kepala BGN 401.1/2025</div></div></div>
      <p class="card-desc">Memuat BAB I–IV: identitas &amp; SLHS SPPG, rekap penerima (Peserta Didik, Pendidik, 3B), daftar menu siklus aktif + kepatuhan GGL, dan susunan tim SPPG.</p>
      <div style="display:flex;gap:8px;margin-top:12px">
        @if(! $bolehLaporanBgnResmi)
          <span class="chip orange">Tersedia di Paket SPPG Pro / Custom</span>
        @elseif($bolehLampiran)
          <a class="btn sm" href="/export/pelaksanaan-sppg.pdf"><i class="fa-solid fa-file-pdf"></i> Lampiran XVI PDF</a>
        @else
          <span class="chip orange">Khusus Admin, Gizi &amp; Akuntan</span>
        @endif
      </div>
    </div>
  </div>
</div>
@else
<div class="alert info">
  Mode <b>Standar Lama</b> sedang aktif (format laporan ringkas awal). Admin dapat mengaktifkan <b>Format Laporan &amp; Fitur Baru BGN 2026</b> di halaman <a class="link" href="/pengaturan" style="margin-left:4px">Pengaturan →</a>
</div>
@endif

<div class="grid g-3">
  <div class="card">
    <div class="card-head"><div><h3>Komposisi &amp; gizi</h3><div class="sub">Tabel 9 TKPI · {{ $kat->kode }} · hari {{ $hari }}</div></div></div>
    <p class="card-desc">Rincian bahan per peran (termasuk tambahan 3B), gram, makro, serat, vitamin A/B1, dan natrium.</p>
    <div style="display:flex;gap:8px;margin-top:12px">
      <a class="btn sm" href="/export/komposisi.pdf?{{ $qMenu }}"><i class="fa-solid fa-file-pdf"></i> PDF</a>
      <a class="btn ghost sm" href="/export/komposisi.xlsx?{{ $qMenu }}"><i class="fa-solid fa-file-excel"></i> Excel</a>
    </div>
  </div>

  <div class="card">
    <div class="card-head"><div><h3>Capaian gizi</h3><div class="sub">Per kategori &amp; rekap seluruh kategori</div></div></div>
    <p class="card-desc">Perbandingan hasil terhadap target AKG dan status kecukupan energi seluruh kategori hari {{ $hari }}.</p>
    <div style="display:flex;gap:8px;margin-top:12px">
      <a class="btn sm" href="/export/capaian.pdf?{{ $qMenu }}"><i class="fa-solid fa-file-pdf"></i> PDF</a>
      <a class="btn ghost sm" href="/export/capaian.xlsx?{{ $qMenu }}"><i class="fa-solid fa-file-excel"></i> Excel</a>
    </div>
  </div>

  <div class="card">
    <div class="card-head"><div><h3>Belanja &amp; pagu</h3><div class="sub">{{ $kat->kode }} · {{ $porsi }} porsi · hari {{ $hari }}</div></div></div>
    <p class="card-desc">Kebutuhan bahan (nasi→beras ÷2,6, koreksi BDD, buffer), harga per porsi, dan perbandingan pagu.</p>
    <div style="display:flex;gap:8px;margin-top:12px">
      <a class="btn sm" href="/export/kebutuhan.pdf?{{ $qBelanja }}"><i class="fa-solid fa-file-pdf"></i> PDF</a>
      <a class="btn ghost sm" href="/export/kebutuhan.xlsx?{{ $qBelanja }}"><i class="fa-solid fa-file-excel"></i> Excel</a>
    </div>
  </div>

  <div class="card">
    <div class="card-head"><div><h3>Deteksi alergi</h3><div class="sub">Menu hari {{ $hari }} · termasuk 3B &amp; pengganti</div></div></div>
    <p class="card-desc">Daftar PM alergi, bahan pemicu pada siklus aktif, status terpicu/aman, dan menu pengganti.</p>
    <div style="display:flex;gap:8px;margin-top:12px">
      @if($bolehKlinis)
        <a class="btn sm" href="/export/alergi.pdf?hari={{ $hari }}"><i class="fa-solid fa-file-pdf"></i> PDF</a>
        <a class="btn ghost sm" href="/export/alergi.xlsx?hari={{ $hari }}"><i class="fa-solid fa-file-excel"></i> Excel</a>
      @else
        <span class="chip orange">Khusus Tim Gizi, Dapur &amp; HACCP</span>
      @endif
    </div>
  </div>

  <div class="card">
    <div class="card-head"><div><h3>Stok &amp; PO</h3><div class="sub">Posisi stok bahan &amp; riwayat PO</div></div></div>
    <p class="card-desc">Stok aktual terhadap batas minimum, status habis/menipis/aman, dan ringkasan purchase order terakhir.</p>
    <div style="display:flex;gap:8px;margin-top:12px">
      <a class="btn sm" href="/export/stok.pdf"><i class="fa-solid fa-file-pdf"></i> PDF</a>
      <a class="btn ghost sm" href="/export/stok.xlsx"><i class="fa-solid fa-file-excel"></i> Excel</a>
    </div>
  </div>

  <div class="card">
    <div class="card-head"><div><h3>HACCP, Penerimaan M1 &amp; Suhu</h3><div class="sub">Modul 1 Bahan Baku, Pilot Project Suhu BGN, Ruang/RH &amp; Rencana HACCP</div></div></div>
    <p class="card-desc">Unduh 4 dokumen PDF resmi keamanan pangan siap TTD (KOP SPPG) plus checklist &amp; sisa makanan.</p>
    <div style="display:flex;gap:6px;flex-wrap:wrap;margin-top:12px">
      @if($bolehKlinis)
        <a class="btn sm" href="/export/penerimaan-bahan.pdf?foto=1"><i class="fa-solid fa-truck-ramp-box"></i> Penerimaan M1</a>
        <a class="btn sm" href="/export/suhu-harian.pdf?foto=1"><i class="fa-solid fa-file-pdf"></i> Suhu Harian</a>
        <a class="btn sm" href="/export/suhu-ruang.pdf?foto=1"><i class="fa-solid fa-snowflake"></i> Suhu Ruang</a>
        @if($bolehLaporanBgnResmi)
          <a class="btn sm" href="/export/rencana-haccp.pdf"><i class="fa-solid fa-file-contract"></i> Rencana HACCP</a>
        @endif
        <a class="btn ghost sm" href="/export/haccp.pdf?{{ $qRentang }}">Checklist PDF</a>
        <a class="btn ghost sm" href="/export/haccp.xlsx?{{ $qRentang }}">Checklist Excel</a>
      @endif
      <a class="btn ghost sm" href="/export/sisa.pdf?{{ $qRentang }}">Sisa PDF</a>
      <a class="btn ghost sm" href="/export/sisa.xlsx?{{ $qRentang }}">Sisa Excel</a>
    </div>
  </div>
</div>

<div class="card" style="margin-top:14px">
  <div class="card-head">
    <div><h3>Riwayat unduhan</h3><div class="sub">30 unduhan terakhir dari database</div></div>
    @if($bolehBersih && $riwayat->count())
      <div class="right">
        <form method="post" action="/laporan/riwayat/bersihkan" style="margin:0" onsubmit="return confirm('Bersihkan seluruh riwayat unduhan?')">
          @csrf
          <button type="submit" class="link" style="border:0;background:transparent;cursor:pointer;font:inherit">Bersihkan →</button>
        </form>
      </div>
    @endif
  </div>
  <div class="table-wrap"><table class="tbl-compact">
    <thead><tr><th>Berkas</th><th>Jenis</th><th>Periode / Cakupan</th><th>Diunduh</th><th>Oleh</th><th class="num">Ukuran</th></tr></thead>
    <tbody>
      @forelse($riwayat as $r)
        <tr>
          <td class="strong">{{ $r->berkas }}</td>
          <td><span class="chip {{ $r->jenis === 'PDF' ? 'violet' : 'green' }}">{{ $r->jenis }}</span></td>
          <td>{{ $r->periode ?: '—' }}</td>
          <td>{{ \Illuminate\Support\Carbon::parse($r->created_at)->translatedFormat('j M Y H:i') }}</td>
          <td>{{ $r->user_nama ?: '—' }}</td>
          <td class="num">{{ $fmtSize((int) $r->ukuran) }}</td>
        </tr>
      @empty
        <tr><td colspan="6" class="empty">Belum ada laporan diunduh. Klik tombol PDF atau Excel di atas untuk membuat berkas.</td></tr>
      @endforelse
    </tbody>
  </table></div>
</div>

@endsection
