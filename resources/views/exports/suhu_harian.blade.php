<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8">
<style>
  @page { margin: 11mm 10mm; }
  body { font-family: "DejaVu Sans", sans-serif; font-size: 7.6pt; color: #111827; line-height: 1.35; }
  .kop { width: 100%; border-collapse: collapse; border-bottom: 1.4pt solid #1E3A8A; margin-bottom: 4mm; padding-bottom: 2mm; }
  .kop td { border: 0; vertical-align: middle; padding: 1mm 2mm; }
  .kop-title { font-size: 11pt; font-weight: bold; color: #0F172A; letter-spacing: .02em; }
  .kop-sub { font-size: 8pt; color: #334155; }
  .doc-title { text-align: center; font-size: 10.5pt; font-weight: bold; color: #0F172A; margin: 2mm 0 4mm; text-transform: uppercase; }
  .band { background: #1E3A8A; color: #fff; font-weight: bold; font-size: 8.5pt; padding: 1.5mm 3mm; margin: 3mm 0 2mm; }
  .sub-h { font-size: 8.6pt; font-weight: bold; color: #0F172A; margin: 2mm 0 1.5mm; }
  table.grid { width: 100%; border-collapse: collapse; margin-bottom: 3mm; }
  table.grid th, table.grid td { border: .4pt solid #334155; padding: 1.1mm 1.2mm; text-align: center; font-size: 6.9pt; }
  table.grid td.l { text-align: left; }
  .th-main { background: #1E40AF; color: #fff; font-weight: bold; }
  .th-u1 { background: #DBEAFE; color: #0F172A; font-weight: bold; }
  .th-u2 { background: #DCFCE7; color: #0F172A; font-weight: bold; }
  .th-u3 { background: #FEE2E2; color: #0F172A; font-weight: bold; }
  .th-w  { background: #FEF3C7; color: #0F172A; font-weight: bold; }
  table.meta { width: 78%; margin: 4mm auto; border-collapse: collapse; }
  table.meta td { border: .5pt solid #334155; padding: 2.2mm 3mm; font-size: 8.5pt; }
  table.meta td.k { width: 32%; font-weight: bold; background: #F8FAFC; }
  .page-break { page-break-before: always; }
  .box-kendala { border: .6pt solid #334155; min-height: 36mm; padding: 3mm; font-size: 8.4pt; white-space: pre-line; margin-top: 2mm; }
  table.ttd { width: 100%; margin-top: 8mm; border-collapse: collapse; }
  table.ttd td { border: 0; width: 50%; text-align: center; vertical-align: top; font-size: 8.4pt; }
  .foto-grid { width: 100%; border-collapse: collapse; margin-top: 3mm; }
  .foto-grid td { border: .4pt solid #CBD5E1; width: 25%; padding: 2mm; text-align: center; vertical-align: top; }
  .foto-grid img { max-width: 100%; max-height: 34mm; }
  .note { font-size: 7pt; color: #475569; margin-top: 1.5mm; }
</style></head>
<body>
@php
  $fmt = fn($v) => $v !== null ? number_format((float)$v, 1, ',', '.') : '';
  $tglLabel = \Illuminate\Support\Carbon::parse($laporan['tanggal'])->translatedFormat('l, j F Y');
  $gh = $laporan['goldenHour'];
@endphp

{{-- KOP SPPG --}}
<table class="kop">
  <tr>
    @if(!empty($kop['logo_b64']))
      <td style="width:16mm"><img src="{{ $kop['logo_b64'] }}" style="width:14mm;height:14mm" alt="Logo"></td>
    @endif
    <td style="text-align:center">
      <div class="kop-title">{{ strtoupper($kop['nama']) }}</div>
      <div class="kop-sub">
        @if($kop['yayasan']){{ $kop['yayasan'] }} · @endif
        @if($kop['sppg_id'])ID SPPG: {{ $kop['sppg_id'] }}@endif
      </div>
      <div class="kop-sub">{{ collect([$kop['alamat'], $kop['telepon'], $kop['email']])->filter()->implode(' · ') }}</div>
    </td>
    @if(!empty($kop['logo_b64']))
      <td style="width:16mm"></td>
    @endif
  </tr>
</table>

<div class="doc-title">LAPORAN PELAKSANAAN PEMANTAUAN SUHU MAKANAN OPERASIONAL MBG</div>

{{-- HALAMAN 1: IDENTITAS --}}
<table class="meta">
  <tr><td class="k">Hari / Tanggal Pelaksanaan</td><td>{{ $tglLabel }}</td></tr>
  <tr><td class="k">ID SPPG</td><td>{{ $kop['sppg_id'] ?: '—' }}</td></tr>
  <tr><td class="k">Nama SPPG</td><td>{{ $kop['nama'] }}</td></tr>
  <tr><td class="k">Yayasan / Mitra</td><td>{{ $kop['yayasan'] ?: '—' }}</td></tr>
  <tr><td class="k">Nama Menu</td><td>{{ $laporan['menuNama'] }}</td></tr>
  <tr><td class="k">Jumlah PM</td><td>{{ number_format($laporan['totalPm'], 0, ',', '.') }} penerima manfaat</td></tr>
  @if($gh && $gh['calc']['valid'])
    <tr>
      <td class="k">Jadwal Golden Hour ({{ $gh['batch']->nama_batch }})</td>
      <td>Matang Pertama: <b>{{ $gh['calc']['jam_matang_pertama'] }}</b> · KPM Terakhir: {{ $gh['calc']['jam_konsumsi_terakhir'] }} · Batas Konsumsi Akhir: <b>{{ $gh['calc']['batas_konsumsi_akhir'] }}</b> (Aturan 4 Jam)</td>
    </tr>
  @endif
</table>

{{-- HALAMAN 2: I.a SUHU MASAKAN SETELAH MATANG --}}
<div class="page-break"></div>
<div class="band">I. TABEL PEMANTAUAN SUHU HARIAN</div>
@foreach([
  ['kode' => 'a.', 'judul' => 'Suhu Masakan Setelah Matang', 'rows' => $laporan['masak'], 'break' => false],
  ['kode' => 'b.', 'judul' => 'Proses Pendinginan Makanan', 'rows' => $laporan['pendinginan'], 'break' => true],
  ['kode' => 'c.', 'judul' => 'Pemorsian', 'rows' => $laporan['pemorsian'], 'break' => true],
] as $sec)
  @if($sec['break'])<div class="page-break"></div>@endif
  <div class="sub-h">{{ $sec['kode'] }} {{ $sec['judul'] }}</div>
  <table class="grid">
    <thead>
      <tr>
        <th rowspan="3" class="th-main" style="width:24px">No.</th>
        <th rowspan="3" class="th-main" style="width:110px">Nama Menu</th>
        <th colspan="15" class="th-main">TABEL PEMANTAUAN SUHU · {{ strtoupper($sec['judul']) }}</th>
        <th colspan="2" class="th-w">Waktu</th>
      </tr>
      <tr>
        <th colspan="5" class="th-u1">Ulangan 1</th>
        <th colspan="5" class="th-u2">Ulangan 2</th>
        <th colspan="5" class="th-u3">Ulangan 3</th>
        <th rowspan="2" class="th-w" style="width:36px">Waktu Mulai</th>
        <th rowspan="2" class="th-w" style="width:36px">Waktu Selesai</th>
      </tr>
      <tr>
        <th class="th-u1">Waktu</th><th class="th-u1">Titik 1</th><th class="th-u1">Titik 2</th><th class="th-u1">Titik 3</th><th class="th-u1">Rata2</th>
        <th class="th-u2">Waktu</th><th class="th-u2">Titik 1</th><th class="th-u2">Titik 2</th><th class="th-u2">Titik 3</th><th class="th-u2">Rata2</th>
        <th class="th-u3">Waktu</th><th class="th-u3">Titik 1</th><th class="th-u3">Titik 2</th><th class="th-u3">Titik 3</th><th class="th-u3">Rata2</th>
      </tr>
    </thead>
    <tbody>
      @php $minRows = max(10, $sec['rows']->count()); @endphp
      @for($i = 0; $i < $minRows; $i++)
        @php $r = $sec['rows']->get($i); @endphp
        <tr>
          <td>{{ $i + 1 }}</td>
          <td class="l">{{ $r ? $r->nama_menu : '' }}</td>
          <td>{{ $r->u1_waktu ?? '' }}</td><td>{{ $fmt($r->u1_t1 ?? null) }}</td><td>{{ $fmt($r->u1_t2 ?? null) }}</td><td>{{ $fmt($r->u1_t3 ?? null) }}</td><td><b>{{ $fmt($r->u1_rata ?? null) }}</b></td>
          <td>{{ $r->u2_waktu ?? '' }}</td><td>{{ $fmt($r->u2_t1 ?? null) }}</td><td>{{ $fmt($r->u2_t2 ?? null) }}</td><td>{{ $fmt($r->u2_t3 ?? null) }}</td><td><b>{{ $fmt($r->u2_rata ?? null) }}</b></td>
          <td>{{ $r->u3_waktu ?? '' }}</td><td>{{ $fmt($r->u3_t1 ?? null) }}</td><td>{{ $fmt($r->u3_t2 ?? null) }}</td><td>{{ $fmt($r->u3_t3 ?? null) }}</td><td><b>{{ $fmt($r->u3_rata ?? null) }}</b></td>
          <td>{{ $r->waktu_mulai ?? '' }}</td>
          <td>{{ $r->waktu_selesai ?? '' }}</td>
        </tr>
      @endfor
    </tbody>
  </table>
  <div class="note">Acuan SOP BGN 2026: Masak ≥ 75 °C (CCP 3) · Pendinginan ruang AC &lt; 20 °C, maks 60 menit, porsi saat 63–65 °C (CCP 4) · Zona Bahaya 5–60 °C (maks 4 jam Golden Hour).</div>
@endforeach

{{-- HALAMAN 5: I.d WAKTU BERANGKAT DAN TIBA DI SEKOLAH --}}
<div class="page-break"></div>
<div class="sub-h">d. Waktu Berangkat dan Waktu Tiba di Sekolah</div>
<table class="grid" style="width:82%;margin:3mm auto">
  <thead>
    <tr>
      <th class="th-main" style="width:28px">No.</th>
      <th class="th-main">Nama Sekolah / KPM</th>
      <th class="th-main" style="width:85px">Waktu Berangkat dari SPPG</th>
      <th class="th-main" style="width:85px">Waktu Tiba di Sekolah</th>
      <th class="th-main" style="width:120px">Suhu Saat Tiba di Sekolah (Saat Organoleptik oleh Guru)</th>
      <th class="th-main">Keterangan</th>
    </tr>
  </thead>
  <tbody>
    @php $minDist = max(10, $laporan['distribusi']->count()); @endphp
    @for($i = 0; $i < $minDist; $i++)
      @php $d = $laporan['distribusi']->get($i); @endphp
      <tr>
        <td>{{ $i + 1 }}</td>
        <td class="l">{{ $d->nama_sekolah ?? '' }}</td>
        <td>{{ $d->waktu_berangkat ?? '' }}</td>
        <td>{{ $d->waktu_tiba ?? '' }}</td>
        <td><b>{{ isset($d->suhu_tiba) ? $fmt($d->suhu_tiba).' °C' : '' }}</b></td>
        <td class="l">{{ $d->catatan ?? '' }}</td>
      </tr>
    @endfor
  </tbody>
</table>

{{-- HALAMAN 6: II. KENDALA & CATATAN DI LAPANGAN + TTD + FOTO --}}
<div class="page-break"></div>
<div class="band">II. KENDALA &amp; CATATAN DI LAPANGAN</div>
<div class="box-kendala">{{ $laporan['kendala'] ?: 'Tidak ada kendala operasional yang dilaporkan pada tanggal pelaksanaan ini.' }}</div>

@if($includeFoto && !empty($laporan['fotos']))
  <div class="sub-h" style="margin-top:4mm">Lampiran Foto Bukti Pengukuran Termometer</div>
  <table class="foto-grid">
    @foreach(array_chunk($laporan['fotos'], 4) as $chunk)
      <tr>
        @foreach($chunk as $f)
          <td>
            <img src="{{ $f['src'] }}" alt="Bukti suhu">
            <div style="font-size:6.8pt;font-weight:bold;margin-top:1mm">{{ $f['judul'] }}</div>
            <div style="font-size:6.4pt;color:#475569">{{ $f['sub'] }}</div>
          </td>
        @endforeach
        @for($k = count($chunk); $k < 4; $k++)<td></td>@endfor
      </tr>
    @endforeach
  </table>
@endif

<table class="ttd">
  <tr>
    <td>Mengetahui,<br><b>Pengawas Gizi / Ahli Gizi SPPG</b><br><br><br><br>( {{ $kop['ahli_gizi_nama'] ?: '........................................' }} )</td>
    <td>{{ \Illuminate\Support\Carbon::parse($laporan['tanggal'])->translatedFormat('j F Y') }}<br>Disusun oleh,<br><b>Kepala {{ $kop['nama'] }}</b><br><br><br><br>( {{ $kop['kepala_sppg_nama'] ?: '........................................' }} )</td>
  </tr>
</table>
</body></html>
