<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8">
<style>
  @page { margin: 13mm 11mm; }
  body { font-family: "DejaVu Sans", sans-serif; font-size: 7.8pt; color: #0F172A; line-height: 1.38; }
  .kop { width: 100%; border-collapse: collapse; border-bottom: 1.6pt solid #1E3A8A; margin-bottom: 4mm; }
  .kop td { border: 0; vertical-align: middle; padding: 1mm 2mm; }
  .kop-title { font-size: 11pt; font-weight: bold; }
  .kop-sub { font-size: 7.5pt; color: #475569; }
  h1 { text-align: center; font-size: 11.5pt; color: #1E3A8A; margin: 2mm 0 1mm; }
  .sub { text-align: center; font-size: 8pt; color: #475569; margin-bottom: 4mm; }
  .part { background: #0F172A; color: #fff; font-weight: bold; font-size: 8.6pt; padding: 1.6mm 3mm; margin: 4mm 0 2mm; }
  h2 { font-size: 8.8pt; color: #1E3A8A; margin: 3.5mm 0 1.5mm; border-left: 2.5pt solid #5B3BE8; padding-left: 2mm; }
  table.tbl { width: 100%; border-collapse: collapse; margin-bottom: 3mm; }
  table.tbl th { background: #EEF2FF; color: #1E1B4B; border: .4pt solid #94A3B8; padding: 1.4mm 1.6mm; font-size: 7.2pt; text-align: left; }
  table.tbl td { border: .4pt solid #CBD5E1; padding: 1.2mm 1.6mm; font-size: 7.2pt; vertical-align: top; }
  .b-ok { color: #166534; font-weight: bold; }
  .b-warn { color: #92400E; font-weight: bold; }
  .b-ccp { background: #EDE9FE; color: #4C1D95; font-weight: bold; padding: .4mm 1.4mm; border-radius: 2px; white-space: nowrap; display: inline-block; }
  .b-prpk { background: #FEF3C7; color: #92400E; font-weight: bold; padding: .4mm 1.4mm; border-radius: 2px; white-space: nowrap; display: inline-block; }
  .page-break { page-break-before: always; }
  .note { background: #F8FAFC; border: .4pt solid #CBD5E1; padding: 2mm 2.5mm; font-size: 7.2pt; margin-bottom: 3mm; }
  table.ttd { width: 100%; margin-top: 8mm; border-collapse: collapse; }
  table.ttd td { border: 0; width: 50%; text-align: center; vertical-align: top; font-size: 8.2pt; }
  .flow-wrap { text-align: center; margin: 2mm 0 3mm; }
</style></head>
<body>
@php
  $meta = $rencana['meta'];
  $bukti = $rencana['bukti'];
@endphp

{{-- KOP SPPG --}}
<table class="kop">
  <tr>
    @if(!empty($kop['logo_b64']))
      <td style="width:16mm"><img src="{{ $kop['logo_b64'] }}" style="width:14mm;height:14mm" alt="Logo"></td>
    @endif
    <td style="text-align:center">
      <div class="kop-title">{{ strtoupper($kop['nama']) }}</div>
      <div class="kop-sub">@if($kop['yayasan']){{ $kop['yayasan'] }} · @endif @if($kop['sppg_id'])ID SPPG: {{ $kop['sppg_id'] }}@endif</div>
      <div class="kop-sub">{{ collect([$kop['alamat'], $kop['telepon'], $kop['email']])->filter()->implode(' · ') }}</div>
    </td>
    @if(!empty($kop['logo_b64']))<td style="width:16mm"></td>@endif
  </tr>
</table>

<h1>RENCANA HACCP — DAPUR SPPG PROGRAM MAKAN BERGIZI GRATIS</h1>
<div class="sub">Periode {{ \Illuminate\Support\Carbon::parse($rencana['dari'])->translatedFormat('j F Y') }} – {{ \Illuminate\Support\Carbon::parse($rencana['sampai'])->translatedFormat('j F Y') }} · Siklus {{ $rencana['siklus']->nama }} ({{ $rencana['siklus']->jumlah_hari }} hari)</div>

<table class="tbl">
  <tr><td style="width:24%"><b>Ringkasan Cakupan</b></td><td>{{ $rencana['menuHari']->count() }} hari menu · {{ count($rencana['analisisBahan']) }} bahan unik · {{ number_format($rencana['totalPorsi'], 0, ',', '.') }} porsi/hari · 6 CCP (CCP 1–6) + 1 PRP Ketat (Buah)</td></tr>
  <tr><td><b>Acuan Penyusunan</b></td><td>12 Langkah Penerapan HACCP (5 Langkah Awal + 7 Prinsip) Codex Alimentarius CXC 1-1969 rev. 2022, Peraturan BGN No. 4/2026, Kepka BGN 401.1/2025, Permenkes 2/2023 &amp; SOP BGN Sept 2026.</td></tr>
  <tr><td><b>Ruang Lingkup</b></td><td>Mulai penerimaan bahan baku hingga makanan matang siap santap dalam ompreng &amp; buah segar dikonsumsi penerima manfaat dan ompreng dicuci kembali (mencakup bahaya Biologis, Kimia termasuk alergen/BTP terlarang, &amp; Fisik).</td></tr>
  <tr><td><b>Status SLHS SPPG</b></td><td>{{ $kop['slhs']['label'] }} @if($kop['slhs']['nomor'])({{ $kop['slhs']['nomor'] }})@endif</td></tr>
</table>

<h2>Checklist Kelengkapan 12 Langkah HACCP</h2>
<table class="tbl">
  <thead><tr><th style="width:18px">#</th><th style="width:32%">Langkah</th><th style="width:18%">Status</th><th>Keterangan</th></tr></thead>
  <tbody>
    @foreach($rencana['checklist12'] as $c)
      <tr>
        <td>{{ $c['no'] }}</td>
        <td><b>{{ $c['judul'] }}</b></td>
        <td class="{{ $c['status'] === 'Lengkap' ? 'b-ok' : 'b-warn' }}">{{ $c['status'] }}</td>
        <td>{{ $c['ket'] }}</td>
      </tr>
    @endforeach
  </tbody>
</table>

{{-- BAGIAN A: 5 LANGKAH AWAL --}}
<div class="part">A. LIMA LANGKAH AWAL</div>

<h2>Langkah 1 — Tim HACCP</h2>
<table class="tbl">
  <thead><tr><th>No</th><th>Nama</th><th>Jabatan / Peran</th><th>Tanggung Jawab</th><th>Pelatihan / Keahlian</th></tr></thead>
  <tbody>
    @foreach($rencana['tim'] as $idx => $t)
      <tr>
        <td>{{ $idx + 1 }}</td>
        <td><b>{{ $t['nama'] }}</b></td>
        <td>{{ $t['jabatan'] }}</td>
        <td>{{ $t['tugas'] }}</td>
        <td>{{ !empty($t['pelatihan']) ? $t['pelatihan'] : '— (perlu diisi)' }}</td>
      </tr>
    @endforeach
  </tbody>
</table>

<h2>Langkah 2 — Deskripsi Produk &amp; Daftar Menu Periode</h2>
<table class="tbl">
  <tr><td style="width:26%"><b>Nama &amp; Sifat Produk</b></td><td>Makan Bergizi Gratis: makanan matang basah siap santap dalam ompreng bertutup tara pangan + buah segar; tanpa bahan pengawet, berkadar air tinggi &amp; tidak asam.</td></tr>
  <tr><td><b>Pengolahan &amp; Umur Simpan</b></td><td>Makanan pokok, lauk, sayur dimasak hingga suhu inti ≥ 75 °C; buah tidak dimasak (PRP Ketat). Umur simpan paling lama <b>4 jam setelah matang</b> di suhu ruang (Golden Hour).</td></tr>
  <tr><td><b>Pelabelan Wadah (SOP #18)</b></td><td>Segel min. 7×5 cm bertuliskan jam batas aman konsumsi ("HARUS DIKONSUMSI SEBELUM PUKUL ...") &amp; penanda khusus alergi/pantangan (Perban BGN 4/2026 Pasal 8).</td></tr>
  <tr><td><b>Alergen di Menu Periode</b></td><td>@if(!empty($rencana['alergenDiMenu'])) @foreach($rencana['alergenDiMenu'] as $al => $bList)<b>{{ $al }}</b> ({{ implode(', ', array_slice($bList, 0, 4)) }}); @endforeach @else Tidak ada alergen mayor terdeteksi di menu. @endif</td></tr>
  <tr><td><b>Daftar Menu Periode</b></td><td>@foreach($rencana['menuHari'] as $mh)<b>H{{ $mh->hari }}:</b> {{ $mh->nama }}@if(!$loop->last) · @endif @endforeach</td></tr>
</table>

<h2>Langkah 3 — Penggunaan &amp; Penerima Manfaat</h2>
<table class="tbl">
  <thead><tr><th>Kategori Penerima</th><th style="width:85px">Jumlah Porsi</th><th>Catatan Kelompok Rentan &amp; Potensi Salah Pakai</th></tr></thead>
  <tbody>
    @foreach($rencana['penerimaRows'] as $pr)
      <tr>
        <td><b>{{ $pr['nama'] }}</b> ({{ $pr['kode'] }})</td>
        <td>{{ number_format($pr['porsi'], 0, ',', '.') }} porsi</td>
        <td>@if($loop->first)Balita/PAUD: tekstur lunak, tanpa duri/tulang, hindari bentuk tersedak. Penerima alergi ({{ $rencana['pmAlergiSummary']->sum('jml') }} catatan PM): porsi dipisah &amp; dilabeli khusus.@elseif($loop->iteration === 2)Potensi salah pakai: dimakan &gt; 4 jam, dibawa pulang, porsi alergi tertukar, ompreng dibuka lama, atau lupa cuci tangan sebelum makan.@else — @endif</td>
      </tr>
    @endforeach
    <tr style="background:#F8FAFC;font-weight:bold"><td>Total Penerima Aktif</td><td>{{ number_format($rencana['totalPorsi'], 0, ',', '.') }} porsi</td><td>Alergen PM tercatat: @forelse($rencana['pmAlergiSummary'] as $a){{ $a->nama }} ({{ $a->jml }})@if(!$loop->last), @endif @empty belum ada @endforelse</td></tr>
  </tbody>
</table>

<div class="page-break"></div>
<h2>Langkah 4 — Diagram Alir 14 Tahap Proses &amp; Langkah 5 — Konfirmasi Dapur</h2>
<div class="flow-wrap">
  {{-- Diagram Alir Ringkas SVG Inline (tajam di DomPDF) --}}
  <svg width="510" height="122" viewBox="0 0 510 122" xmlns="http://www.w3.org/2000/svg">
    <rect x="2" y="6" width="68" height="24" rx="4" fill="#EDE9FE" stroke="#5B3BE8"/><text x="36" y="21" font-size="6.5" text-anchor="middle" fill="#1E1B4B" font-weight="bold">1. Terima [CCP1]</text>
    <line x1="70" y1="18" x2="80" y2="18" stroke="#64748B"/>
    <rect x="80" y="6" width="62" height="24" rx="4" fill="#F1F5F9" stroke="#94A3B8"/><text x="111" y="21" font-size="6.5" text-anchor="middle" fill="#0F172A">2-3. Gudang</text>
    <line x1="142" y1="18" x2="152" y2="18" stroke="#64748B"/>
    <rect x="152" y="6" width="76" height="24" rx="4" fill="#EDE9FE" stroke="#5B3BE8"/><text x="190" y="21" font-size="6.5" text-anchor="middle" fill="#1E1B4B" font-weight="bold">4. Dingin [CCP2]</text>
    <line x1="228" y1="18" x2="238" y2="18" stroke="#64748B"/>
    <rect x="238" y="6" width="78" height="24" rx="4" fill="#F1F5F9" stroke="#94A3B8"/><text x="277" y="21" font-size="6.5" text-anchor="middle" fill="#0F172A">5-6. Thaw &amp; Prep</text>
    <line x1="316" y1="18" x2="326" y2="18" stroke="#64748B"/>
    <rect x="326" y="6" width="76" height="24" rx="4" fill="#EDE9FE" stroke="#5B3BE8"/><text x="364" y="21" font-size="6.5" text-anchor="middle" fill="#1E1B4B" font-weight="bold">7. Masak [CCP3]</text>
    <line x1="402" y1="18" x2="412" y2="18" stroke="#64748B"/>
    <rect x="412" y="6" width="94" height="24" rx="4" fill="#EDE9FE" stroke="#5B3BE8"/><text x="459" y="21" font-size="6.5" text-anchor="middle" fill="#1E1B4B" font-weight="bold">8. Pendinginan [CCP4]</text>
    <line x1="459" y1="30" x2="459" y2="52" stroke="#64748B"/>
    <rect x="394" y="52" width="112" height="24" rx="4" fill="#FEF3C7" stroke="#D97706"/><text x="450" y="67" font-size="6.5" text-anchor="middle" fill="#92400E" font-weight="bold">9. Buah [PRP Ketat]</text>
    <line x1="394" y1="64" x2="380" y2="64" stroke="#64748B"/>
    <rect x="272" y="52" width="108" height="24" rx="4" fill="#EDE9FE" stroke="#5B3BE8"/><text x="326" y="67" font-size="6.5" text-anchor="middle" fill="#1E1B4B" font-weight="bold">10. Pemorsian [CCP5]</text>
    <line x1="272" y1="64" x2="258" y2="64" stroke="#64748B"/>
    <rect x="164" y="52" width="94" height="24" rx="4" fill="#F1F5F9" stroke="#94A3B8"/><text x="211" y="67" font-size="6.5" text-anchor="middle" fill="#0F172A">11. Sampel &amp; Org.</text>
    <line x1="164" y1="64" x2="150" y2="64" stroke="#64748B"/>
    <rect x="34" y="52" width="116" height="24" rx="4" fill="#EDE9FE" stroke="#5B3BE8"/><text x="92" y="67" font-size="6.5" text-anchor="middle" fill="#1E1B4B" font-weight="bold">12. Distribusi [CCP6]</text>
    <line x1="92" y1="76" x2="92" y2="92" stroke="#64748B"/>
    <rect x="34" y="92" width="210" height="24" rx="4" fill="#DCFCE7" stroke="#059669"/><text x="139" y="107" font-size="6.5" text-anchor="middle" fill="#065F46">13. Terima &amp; Konsumsi di Sekolah (≤ 4 jam)</text>
    <line x1="244" y1="104" x2="262" y2="104" stroke="#64748B"/>
    <rect x="262" y="92" width="244" height="24" rx="4" fill="#F1F5F9" stroke="#94A3B8"/><text x="384" y="107" font-size="6.5" text-anchor="middle" fill="#0F172A">14. Ompreng Kembali &amp; Pencucian Alat (dipakai lagi)</text>
  </svg>
</div>

<table class="tbl">
  <thead><tr><th style="width:18px">#</th><th style="width:28%">Tahap Proses</th><th style="width:14%">Status</th><th>Kegiatan &amp; Pengendalian Ringkas</th></tr></thead>
  <tbody>
    @foreach($rencana['tahap14'] as $t)
      <tr>
        <td>{{ $t['no'] }}</td>
        <td><b>{{ $t['nama'] }}</b></td>
        <td><span class="{{ str_starts_with($t['status'], 'CCP') ? 'b-ccp' : ($t['status'] === 'PRP Ketat' ? 'b-prpk' : '') }}">{{ $t['status'] }}</span></td>
        <td>{{ $t['ringkas'] }}</td>
      </tr>
    @endforeach
  </tbody>
</table>

<div class="note">
  <b>Langkah 5 — Konfirmasi Diagram Alir di Dapur:</b>
  @if($meta && $meta->diagram_dikonfirmasi_tgl)
    Sudah dikonfirmasi tanggal <b>{{ \Illuminate\Support\Carbon::parse($meta->diagram_dikonfirmasi_tgl)->translatedFormat('j F Y') }}</b> oleh <b>{{ $meta->diagram_dikonfirmasi_oleh ?: 'Tim HACCP' }}</b>. Temuan/penyesuaian: {{ $meta->diagram_temuan ?: 'Sesuai kondisi dapur.' }}
  @else
    <i>Perlu diisi.</i> Diagram alir belum dicocokkan langsung di lapangan (isi di Tab Rencana HACCP).
  @endif
</div>

{{-- BAGIAN B: 7 PRINSIP HACCP --}}
<div class="page-break"></div>
<div class="part">B. TUJUH PRINSIP HACCP (LANGKAH 6 – 12)</div>

<h2>Langkah 6 — Analisis Bahaya per Bahan (Prinsip 1 · {{ count($rencana['analisisBahan']) }} Bahan Siklus Aktif)</h2>
<table class="tbl">
  <thead><tr><th style="width:16%">Bahan</th><th style="width:12%">Simpan</th><th style="width:19%">Biologis</th><th style="width:19%">Kimia &amp; Alergen</th><th style="width:12%">Fisik</th><th style="width:22%">Pengendalian / CCP</th></tr></thead>
  <tbody>
    @foreach($rencana['analisisBahan'] as $ab)
      <tr>
        <td><b>{{ $ab['nama'] }}</b>@if($ab['perlu_cek'])<br><i>(perkiraan)</i>@endif</td>
        <td>{{ $ab['simpan'] }}</td>
        <td>{{ $ab['biologis'] }}</td>
        <td>{{ $ab['kimia'] }}</td>
        <td>{{ $ab['fisik'] }}</td>
        <td>{{ $ab['pengendalian'] }}</td>
      </tr>
    @endforeach
  </tbody>
</table>

<div class="page-break"></div>
<h2>Langkah 7, 8, 9 &amp; 10 — Penetapan 6 CCP, Batas Kritis, Pemantauan &amp; Tindakan Perbaikan (Prinsip 2–5)</h2>
<table class="tbl">
  <thead><tr><th style="width:9%">CCP</th><th style="width:15%">Tahap</th><th style="width:17%">Bahaya Penting</th><th style="width:21%">Batas Kritis (BGN 4/2026)</th><th style="width:19%">Pemantauan</th><th style="width:19%">Tindakan Perbaikan</th></tr></thead>
  <tbody>
    @foreach($rencana['ccps'] as $c)
      <tr>
        <td><span class="b-ccp">{{ $c['kode'] }}</span></td>
        <td><b>{{ $c['tahap'] }}</b></td>
        <td>{{ $c['bahaya'] }}</td>
        <td>{{ $c['batas'] }}</td>
        <td>{{ $c['pantau'] }}</td>
        <td>{{ $c['koreksi'] }}</td>
      </tr>
    @endforeach
  </tbody>
</table>

<h2>Langkah 11 — Validasi, Verifikasi, Bukti Log Nyata &amp; Acuan Cemaran Lab (Prinsip 6)</h2>
<div class="note">
  <b>Status Validasi Rencana:</b>
  @if($meta && $meta->validasi_tgl)
    Divalidasi pada <b>{{ \Illuminate\Support\Carbon::parse($meta->validasi_tgl)->translatedFormat('j F Y') }}</b> oleh <b>{{ $meta->validasi_oleh ?: 'Tim HACCP' }}</b>. {{ $meta->validasi_catatan }}
  @else
    <i>Belum divalidasi oleh Tim HACCP.</i>
  @endif
  <br><b>Bukti Pelaksanaan Nyata dari Database (30 hari terakhir):</b>
  Checklist HACCP: <b>{{ $bukti['haccp_total'] }}</b> log (<b>{{ $bukti['haccp_deviasi'] }}</b> deviasi terbuka, <b>{{ $bukti['haccp_tertutup'] }}</b> ditutup) ·
  Suhu Makanan: <b>{{ $bukti['suhu_hari'] }}</b> hari ({{ $bukti['suhu_masak'] }} masak, {{ $bukti['suhu_pendinginan'] }} pendinginan, {{ $bukti['suhu_pemorsian'] }} pemorsian) ·
  Suhu Ruang/Freezer: <b>{{ $bukti['suhu_ruang'] }}</b> log · Kalibrasi Alat: <b>{{ $bukti['kalibrasi'] }}</b> log · Bank Sampel: <b>{{ $bukti['sampel'] }}</b> · Organoleptik: <b>{{ $bukti['organoleptik'] }}</b>.
</div>

<table class="tbl">
  <thead><tr><th style="width:24%">Kategori Uji Lab</th><th style="width:24%">Parameter</th><th style="width:28%">Batas Cemaran Maksimum</th><th>Dasar Acuan</th></tr></thead>
  <tbody>
    @foreach($rencana['acuanLab'] as $lab)
      <tr><td><b>{{ $lab['kategori'] }}</b></td><td>{{ $lab['param'] }}</td><td>{{ $lab['batas'] }}</td><td>{{ $lab['dasar'] }}</td></tr>
    @endforeach
  </tbody>
</table>

<h2>Langkah 12 — Dokumentasi, Arsip Wajib SPPG &amp; Riwayat Revisi (Prinsip 7)</h2>
<div class="note">
  <b>10 Arsip Wajib SPPG (tersimpan di aplikasi Menu MBG &amp; arsip cetak):</b> (1) Rencana HACCP 12 Langkah, (2) Checklist &amp; Deviasi HACCP Harian, (3) Laporan Pemantauan Suhu Harian 4 Tahap, (4) Laporan Suhu Freezer/Chiller Periodik, (5) Form Penerimaan Bahan Baku &amp; PO, (6) BAST Penyaluran &amp; Label Ompreng Golden Hour, (7) Log Kalibrasi Termometer &amp; Timbangan, (8) Log Uji Organoleptik, (9) Log Bank Sampel (≥ 100 g, 3 hari), (10) Sertifikat SLHS, Hasil Uji Lab, &amp; Daftar Pelatihan.
  <br><b>Riwayat Perubahan Dokumen:</b>
  @if(!empty($rencana['riwayatRevisi']))
    @foreach($rencana['riwayatRevisi'] as $rv)[{{ $rv['tanggal'] ?? '' }} · {{ $rv['oleh'] ?? '' }}] {{ $rv['catatan'] ?? '' }}@if(!$loop->last); @endif @endforeach
  @else
    Belum ada catatan revisi.
  @endif
</div>

{{-- BAGIAN C & D --}}
<div class="page-break"></div>
<div class="part">C. PROGRAM PRASYARAT (PRP) — 16 STANDAR HIGIENE SANITASI</div>
<table class="tbl">
  <thead><tr><th style="width:20px">#</th><th style="width:28%">Program Prasyarat</th><th>Standar Pelaksanaan di Dapur SPPG</th></tr></thead>
  <tbody>
    @foreach($rencana['prps'] as $p)
      <tr><td>{{ $p['no'] }}</td><td><b>{{ $p['program'] }}</b></td><td>{{ $p['ringkas'] }}</td></tr>
    @endforeach
  </tbody>
</table>

<div class="part">D. DAFTAR ACUAN RESMI &amp; PENGESAHAN</div>
<ol style="margin:2mm 0 4mm 5mm;padding:0;font-size:7.3pt;line-height:1.45">
  @foreach($rencana['daftarAcuan'] as $ac)
    <li>{{ $ac }}</li>
  @endforeach
</ol>

<table class="ttd">
  <tr>
    <td>Disusun oleh,<br><b>Ketua Tim HACCP / Ahli Gizi SPPG</b><br><br><br><br>( {{ $kop['ahli_gizi_nama'] ?: '........................................' }} )</td>
    <td>{{ now()->translatedFormat('j F Y') }}<br>Disetujui &amp; Disahkan oleh,<br><b>Kepala {{ $kop['nama'] }}</b><br><br><br><br>( {{ $kop['kepala_sppg_nama'] ?: '........................................' }} )</td>
  </tr>
</table>
</body></html>
