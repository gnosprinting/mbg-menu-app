<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8">
<style>
  @page { margin: 14mm 14mm; }
  body { font-family: "DejaVu Sans", sans-serif; font-size: 8.6pt; color: #0F172A; line-height: 1.45; }
  .kop { width: 100%; border-collapse: collapse; border-bottom: 1.5pt solid #1E3A8A; margin-bottom: 4.5mm; }
  .kop td { border: 0; vertical-align: middle; padding: 1mm 2mm; }
  .kop-title { font-size: 11.5pt; font-weight: bold; }
  .kop-sub { font-size: 7.8pt; color: #475569; }
  h1 { text-align: center; font-size: 11.5pt; margin: 2mm 0 1mm; text-transform: uppercase; color: #1E3A8A; letter-spacing: .3px; }
  .sub { text-align: center; font-size: 8.2pt; color: #475569; margin-bottom: 4.5mm; }
  table.meta { width: 100%; border-collapse: collapse; margin-bottom: 4.5mm; border: .5pt solid #CBD5E1; background: #F8FAFC; }
  table.meta td { border: 0; padding: 1.4mm 2.5mm; font-size: 8.2pt; vertical-align: middle; }
  .badge { display: inline-block; padding: .5mm 2.2mm; border-radius: 2px; font-size: 7.2pt; font-weight: bold; }
  .b-ok   { background: #DCFCE7; color: #166534; }
  .b-sky  { background: #E0F2FE; color: #075985; }
  .b-warn { background: #FEF3C7; color: #92400E; }
  .b-no   { background: #FEE2E2; color: #991B1B; }
  table.tbl { width: 100%; border-collapse: collapse; }
  table.tbl th { background: #1E3A8A; color: #fff; padding: 2mm 2mm; font-size: 8pt; border: .4pt solid #1E3A8A; }
  table.tbl th.r, table.tbl td.r { text-align: right; }
  table.tbl th.c, table.tbl td.c { text-align: center; }
  table.tbl td { border: .4pt solid #94A3B8; padding: 1.8mm 2mm; font-size: 8.2pt; vertical-align: middle; }
  table.tbl tr.tot td { background: #EFF6FF; font-weight: bold; font-size: 8.8pt; color: #1E3A8A; border-top: 1pt solid #1E3A8A; }
  .note-box { margin-top: 4mm; padding: 2.5mm 3mm; border: .5pt solid #CBD5E1; background: #F8FAFC; font-size: 7.8pt; color: #334155; }
  table.ttd { width: 100%; margin-top: 10mm; border-collapse: collapse; }
  table.ttd td { border: 0; width: 33.3%; text-align: center; vertical-align: top; font-size: 8.2pt; }
</style></head>
<body>
@php
  $num = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, ',', '.'), '0'), ',');
  $stMap = [
    'menunggu'  => ['b-warn', 'MENUNGGU PERSETUJUAN'],
    'disetujui' => ['b-sky',  'DISETUJUI'],
    'diterima'  => ['b-ok',   'BARANG DITERIMA'],
    'ditolak'   => ['b-no',   'DITOLAK'],
  ];
  $st = $stMap[$po->status] ?? ['b-sky', strtoupper((string) $po->status)];
@endphp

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

<h1>SURAT PURCHASE ORDER (PO)</h1>
<div class="sub">Pengadaan Bahan Pangan &amp; Operasional Dapur SPPG</div>

<table class="meta">
  <tr>
    <td style="width:18%"><b>Nomor PO</b></td>
    <td style="width:36%">: <b>{{ $po->nomor }}</b></td>
    <td style="width:16%"><b>Tanggal PO</b></td>
    <td style="width:30%">: {{ \Illuminate\Support\Carbon::parse($po->tanggal)->translatedFormat('j F Y') }}</td>
  </tr>
  <tr>
    <td><b>Dibuat Oleh</b></td>
    <td>: {{ $users[$po->user_id] ?? 'Petugas SPPG' }}</td>
    <td><b>Status PO</b></td>
    <td>: <span class="badge {{ $st[0] }}">{{ $st[1] }}</span></td>
  </tr>
  <tr>
    <td><b>Catatan PO</b></td>
    <td colspan="3">: {{ $po->catatan ?: 'Pengadaan bahan baku sesuai standar mutu & keamanan pangan Modul 1 BGN' }}</td>
  </tr>
  @if($po->alasan_tolak)
    <tr>
      <td><b>Alasan Penolakan</b></td>
      <td colspan="3" style="color:#991B1B">: {{ $po->alasan_tolak }}</td>
    </tr>
  @endif
</table>

<table class="tbl">
  <thead>
    <tr>
      <th class="c" style="width:9mm">No</th>
      <th>Nama Barang / Bahan Baku</th>
      <th class="r" style="width:18mm">Qty</th>
      <th class="c" style="width:16mm">Satuan</th>
      <th class="r" style="width:28mm">Harga Satuan</th>
      <th class="r" style="width:30mm">Subtotal</th>
    </tr>
  </thead>
  <tbody>
    @foreach($items as $idx => $it)
      <tr>
        <td class="c">{{ $idx + 1 }}</td>
        <td><b>{{ $it->nama }}</b></td>
        <td class="r">{{ $num($it->qty) }}</td>
        <td class="c">{{ $it->satuan }}</td>
        <td class="r">Rp {{ number_format((int) $it->harga, 0, ',', '.') }}</td>
        <td class="r">Rp {{ number_format((int) $it->subtotal, 0, ',', '.') }}</td>
      </tr>
    @endforeach
    <tr class="tot">
      <td colspan="5" class="r">TOTAL NILAI PURCHASE ORDER</td>
      <td class="r">Rp {{ number_format((int) $po->total, 0, ',', '.') }}</td>
    </tr>
  </tbody>
</table>

<div class="note-box">
  <b>Ketentuan Penerimaan Barang (Modul 1 BGN):</b>
  1) Bahan pangan segar (ikan/daging/unggas/susu pasteurisasi) wajib tiba pada suhu <b>0–4 °C</b> dan produk beku <b>≤ -18 °C</b>.
  2) Kemasan utuh/tersegel, tidak kedaluwarsa, memiliki izin edar BPOM/PIRT &amp; sertifikat Halal (untuk produk olahan/hewani/susu), serta bebas bahan kimia berbahaya (formalin, boraks, Rhodamin B).
  3) Barang yang tidak sesuai spesifikasi PO berhak ditolak saat pemeriksaan penerimaan SPPG.
</div>

<table class="ttd">
  <tr>
    <td>&nbsp;<br><b>DIBUAT OLEH</b><br><br><br><br>( {{ $users[$po->user_id] ?? '....................................' }} )</td>
    <td>Menyetujui,<br><b>AKUNTAN / KEPALA SPPG</b><br><br><br><br>( {{ $users[$po->disetujui_oleh] ?? ($kop['akuntan_nama'] ?: ($kop['kepala_sppg_nama'] ?: '....................................')) }} )</td>
    <td>&nbsp;<br><b>PENERIMA BARANG / DAPUR</b><br><br><br><br>( {{ $users[$po->diterima_oleh] ?? '....................................' }} )</td>
  </tr>
</table>
</body></html>
