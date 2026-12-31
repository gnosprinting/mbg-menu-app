<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8">
<style>
  @page { margin: 12mm 11mm; }
  body { font-family: "DejaVu Sans", sans-serif; font-size: 7.8pt; color: #0F172A; line-height: 1.38; }
  .kop { width: 100%; border-collapse: collapse; border-bottom: 1.5pt solid #1E3A8A; margin-bottom: 3.5mm; }
  .kop td { border: 0; vertical-align: middle; padding: 1mm 2mm; }
  .kop-title { font-size: 11pt; font-weight: bold; }
  .kop-sub { font-size: 7.5pt; color: #475569; }
  h1 { text-align: center; font-size: 10.6pt; margin: 1.5mm 0 1mm; text-transform: uppercase; color: #1E3A8A; }
  .sub { text-align: center; font-size: 7.8pt; color: #475569; margin-bottom: 3.5mm; }
  table.kpi { width: 100%; border-collapse: separate; border-spacing: 2.5mm 0; margin: 0 -2.5mm 3.5mm; }
  table.kpi td { width: 25%; border: .5pt solid #CBD5E1; background: #F8FAFC; padding: 2mm 3mm; text-align: center; }
  .kpi-lbl { font-size: 6.8pt; text-transform: uppercase; color: #64748B; letter-spacing: .3px; }
  .kpi-val { font-size: 11.5pt; font-weight: bold; margin-top: .5mm; }
  table.tbl { width: 100%; border-collapse: collapse; }
  table.tbl th { background: #1E3A8A; color: #fff; padding: 1.8mm 1.5mm; font-size: 7.2pt; border: .4pt solid #1E3A8A; text-align: center; }
  table.tbl td { border: .4pt solid #94A3B8; padding: 1.4mm 1.5mm; font-size: 7.3pt; vertical-align: top; }
  table.tbl td.c { text-align: center; }
  .badge { display: inline-block; padding: .5mm 1.8mm; border-radius: 2px; font-size: 6.6pt; font-weight: bold; }
  .b-ok   { background: #DCFCE7; color: #166534; }
  .b-warn { background: #FEF3C7; color: #92400E; }
  .b-no   { background: #FEE2E2; color: #991B1B; }
  .muted  { color: #64748B; font-size: 6.7pt; }
  .thumb  { max-width: 19mm; max-height: 13mm; border: .3pt solid #CBD5E1; }
  .foot-note { margin-top: 3mm; font-size: 7pt; color: #475569; }
  table.ttd { width: 100%; margin-top: 7mm; border-collapse: collapse; }
  table.ttd td { border: 0; width: 33.3%; text-align: center; vertical-align: top; font-size: 8pt; }
</style></head>
<body>
@php
  $ringkas = $laporan['ringkas'];
  $rows = $laporan['rows'];
  $num = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, ',', '.'), '0'), ',');
  $komLabel = !empty($laporan['komoditas'])
    ? (\App\Services\SuhuHaccp::MODUL1_KOMODITAS[$laporan['komoditas']]['label'] ?? $laporan['komoditas'])
    : 'Seluruh 9 Komoditas Modul 1 BGN';
@endphp

<table class="kop">
  <tr>
    @if(!empty($kop['logo_b64']))
      <td style="width:15mm"><img src="{{ $kop['logo_b64'] }}" style="width:13mm;height:13mm" alt="Logo"></td>
    @endif
    <td style="text-align:center">
      <div class="kop-title">{{ strtoupper($kop['nama']) }}</div>
      <div class="kop-sub">@if($kop['yayasan']){{ $kop['yayasan'] }} · @endif @if($kop['sppg_id'])ID SPPG: {{ $kop['sppg_id'] }}@endif</div>
      <div class="kop-sub">{{ collect([$kop['alamat'], $kop['telepon'], $kop['email']])->filter()->implode(' · ') }}</div>
    </td>
    @if(!empty($kop['logo_b64']))<td style="width:15mm"></td>@endif
  </tr>
</table>

<h1>LAPORAN PENERIMAAN &amp; KEPATUHAN BAHAN BAKU (MODUL 1 BGN · CCP 1)</h1>
<div class="sub">
  Periode: {{ \Illuminate\Support\Carbon::parse($laporan['dari'])->translatedFormat('j F Y') }} s/d {{ \Illuminate\Support\Carbon::parse($laporan['sampai'])->translatedFormat('j F Y') }}
  · Cakupan: {{ $komLabel }} · Acuan: SOP.11, SOP.12, SOP.18–21, SOP.25 &amp; Manual 1 BGN
</div>

<table class="kpi">
  <tr>
    <td><div class="kpi-lbl">Total Penerimaan</div><div class="kpi-val" style="color:#1E3A8A">{{ $ringkas['total'] }} batch</div></td>
    <td><div class="kpi-lbl">Diterima (Lolos SOP)</div><div class="kpi-val" style="color:#166534">{{ $ringkas['diterima'] }} batch</div></td>
    <td><div class="kpi-lbl">Peringatan / Catatan</div><div class="kpi-val" style="color:#92400E">{{ $ringkas['peringatan'] }} batch</div></td>
    <td><div class="kpi-lbl">Ditolak (Deviasi CCP 1)</div><div class="kpi-val" style="color:#991B1B">{{ $ringkas['ditolak'] }} batch</div></td>
  </tr>
</table>

<table class="tbl">
  <thead>
    <tr>
      <th style="width:19mm">Tgl / Jam</th>
      <th style="width:30mm">Komoditas &amp; SOP</th>
      <th style="width:42mm">Bahan Baku, Qty &amp; Pemasok</th>
      <th style="width:18mm">Suhu Terima</th>
      <th style="width:20mm">Organoleptik</th>
      <th style="width:42mm">Kepatuhan Modul 1 (PO/Halal/Kimia/FG)</th>
      <th style="width:20mm">ED / FEFO</th>
      @if($includeFoto)<th style="width:21mm">Foto</th>@endif
      <th style="width:18mm">Status</th>
      <th>Catatan / Tindak Lanjut</th>
    </tr>
  </thead>
  <tbody>
    @forelse($rows as $r)
      <tr>
        <td class="c">
          {{ \Illuminate\Support\Carbon::parse($r->tanggal)->format('d/m/Y') }}
          <div class="muted">{{ $r->waktu ?: '—' }}@if($r->po_nomor)<br>{{ $r->po_nomor }}@endif</div>
        </td>
        <td>
          <b>{{ $r->komoditas_label }}</b>
          <div class="muted">{{ $r->komoditas_sop }}</div>
        </td>
        <td>
          <b>{{ $r->nama_bahan }}</b>
          @if($r->qty)<span class="muted">({{ $num($r->qty) }} {{ $r->satuan ?: '' }})</span>@endif
          @if($r->pemasok)<div class="muted">Pemasok: {{ $r->pemasok }}</div>@endif
        </td>
        <td class="c">
          @if($r->suhu_terima !== null)
            <b>{{ number_format((float)$r->suhu_terima, 1, ',', '.') }} °C</b>
          @else
            —
          @endif
          <div class="muted">{{ ucfirst($r->kondisi_suhu) }}</div>
        </td>
        <td class="c">
          <b>{{ ucfirst($r->organoleptik) }}</b>
          @if($r->catatan_organoleptik)<div class="muted">{{ $r->catatan_organoleptik }}</div>@endif
        </td>
        <td>
          {{ $r->sesuai_po ? '✓ PO' : '× PO' }} ·
          {{ $r->kemasan_utuh ? '✓ Utuh' : '× Rusak' }} ·
          {{ $r->halal_ok ? '✓ Halal' : '× Non-Halal' }}<br>
          {{ $r->bebas_bahaya_kimia ? '✓ Bebas Kimia' : '× Kimia' }} ·
          {{ $r->wadah_food_grade ? '✓ Food Grade' : '! Wadah Pemasok' }}
          @if($r->izin_edar)<div class="muted">Izin: {{ $r->izin_edar }}</div>@endif
        </td>
        <td class="c">
          @if($r->tanggal_kedaluwarsa)
            <b>{{ \Illuminate\Support\Carbon::parse($r->tanggal_kedaluwarsa)->format('d/m/Y') }}</b>
          @else
            —
          @endif
          @if($r->tanggal_buka)<div class="muted">Buka: {{ \Illuminate\Support\Carbon::parse($r->tanggal_buka)->format('d/m/y') }}</div>@endif
        </td>
        @if($includeFoto)
          <td class="c">
            @if(!empty($r->foto_src))<img class="thumb" src="{{ $r->foto_src }}" alt="Foto">@else — @endif
          </td>
        @endif
        <td class="c">
          <span class="badge {{ $r->status === 'diterima' ? 'b-ok' : ($r->status === 'ditolak' ? 'b-no' : 'b-warn') }}">{{ strtoupper($r->status) }}</span>
          @if($r->dilaporkan_pemasok)<div class="muted">Lapor pemasok</div>@endif
        </td>
        <td>
          {{ $r->catatan ?: '—' }}
          @if($r->petugas)<div class="muted">Petugas: {{ $r->petugas }}</div>@endif
        </td>
      </tr>
    @empty
      <tr><td colspan="{{ $includeFoto ? 10 : 9 }}" class="c">Belum ada catatan penerimaan bahan baku pada periode ini.</td></tr>
    @endforelse
  </tbody>
</table>

<div class="foot-note">
  Standar Modul 1 BGN: Ikan/Daging segar 0–4 °C, beku ≤ -18 °C; Susu pasteurisasi ≤ 4 °C; Susu UHT full cream plain 18–24 °C; Sayur daun 5–7 °C; Umbi 15–21 °C; Gudang kering ≤ 25 °C &amp; RH ≤ 70% (rak ≥ 15 cm non-kayu); Telur dry cleaning (tidak dicuci saat terima); Daging mentah tidak dicuci sebelum simpan; Bebas formalin/boraks/Rhodamin B; FIFO/FEFO.
</div>

<table class="ttd">
  <tr>
    <td>&nbsp;<br><b>PETUGAS PENERIMA / GUDANG</b><br><br><br><br>( ........................................ )</td>
    <td>&nbsp;<br><b>AHLI GIZI / PENGAWAS HACCP</b><br><br><br><br>( {{ $kop['ahli_gizi_nama'] ?: '........................................' }} )</td>
    <td>Mengetahui,<br><b>KEPALA SPPG</b><br><br><br><br>( {{ $kop['kepala_sppg_nama'] ?: '........................................' }} )</td>
  </tr>
</table>
</body></html>
