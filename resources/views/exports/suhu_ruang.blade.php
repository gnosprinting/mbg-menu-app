<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8">
<style>
  @page { margin: 14mm 12mm; }
  body { font-family: "DejaVu Sans", sans-serif; font-size: 8.4pt; color: #0F172A; line-height: 1.4; }
  .kop { width: 100%; border-collapse: collapse; border-bottom: 1.5pt solid #1E3A8A; margin-bottom: 4mm; }
  .kop td { border: 0; vertical-align: middle; padding: 1mm 2mm; }
  .kop-title { font-size: 11pt; font-weight: bold; }
  .kop-sub { font-size: 7.8pt; color: #475569; }
  h1 { text-align: center; font-size: 10.8pt; margin: 2mm 0 1mm; text-transform: uppercase; color: #1E3A8A; }
  .sub { text-align: center; font-size: 8.2pt; color: #475569; margin-bottom: 4mm; }
  table.meta { width: 100%; border-collapse: collapse; margin-bottom: 4mm; }
  table.meta td { border: 0; padding: .8mm 1.5mm; font-size: 8.2pt; }
  table.tbl { width: 100%; border-collapse: collapse; }
  table.tbl th { background: #1E3A8A; color: #fff; padding: 2mm 1.8mm; font-size: 7.8pt; border: .4pt solid #1E3A8A; text-align: center; }
  table.tbl td { border: .4pt solid #94A3B8; padding: 1.6mm 1.8mm; font-size: 8pt; vertical-align: middle; }
  table.tbl td.c { text-align: center; }
  .badge { display: inline-block; padding: .6mm 2mm; border-radius: 3px; font-size: 7pt; font-weight: bold; }
  .b-aman { background: #DCFCE7; color: #166534; }
  .b-warn { background: #FEF3C7; color: #92400E; }
  .b-dev  { background: #FEE2E2; color: #991B1B; }
  .b-libur { background: #E0F2FE; color: #075985; }
  .thumb { max-width: 22mm; max-height: 15mm; border: .3pt solid #CBD5E1; }
  table.ttd { width: 100%; margin-top: 10mm; border-collapse: collapse; }
  table.ttd td { border: 0; width: 50%; text-align: center; vertical-align: top; font-size: 8.5pt; }
</style></head>
<body>
@php
  $rule = $laporan['rule'];
  $showRh = $laporan['jenisRuang'] === 'gudang_kering' || $laporan['rows']->contains(fn($x) => isset($x->kelembapan) && $x->kelembapan !== null);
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

<h1>LAPORAN PEMANTAUAN SUHU {{ strtoupper($rule['label']) }}</h1>
<div class="sub">{{ $laporan['periodeLabel'] }} · {{ \Illuminate\Support\Carbon::parse($laporan['dari'])->translatedFormat('j F Y') }} s/d {{ \Illuminate\Support\Carbon::parse($laporan['sampai'])->translatedFormat('j F Y') }}</div>

<table class="meta">
  <tr>
    <td style="width:18%"><b>Unit / Lokasi</b></td><td style="width:32%">: {{ $laporan['namaUnit'] }}</td>
    <td style="width:18%"><b>Standar Batas</b></td><td style="width:32%">: {{ $rule['batas_label'] }} (Modul 1 BGN &amp; SOP #22/#38)</td>
  </tr>
</table>

<table class="tbl">
  <thead>
    <tr>
      <th style="width:24mm">Hari, Tgl</th>
      <th style="width:14mm">Sesi</th>
      <th style="width:14mm">Jam</th>
      <th style="width:18mm">Suhu (°C)</th>
      @if($showRh)
        <th style="width:15mm">RH (%)</th>
      @endif
      <th style="width:20mm">Status</th>
      @if($includeFoto)<th style="width:24mm">Foto</th>@endif
      <th>Catatan / Tindakan</th>
    </tr>
  </thead>
  <tbody>
    @forelse($laporan['rows'] as $r)
      <tr>
        <td>{{ \Illuminate\Support\Carbon::parse($r->tanggal)->translatedFormat('l, j M') }}</td>
        <td class="c">Cek {{ $r->sesi }}</td>
        <td class="c">{{ $r->libur ? '—' : ($r->jam ?: '—') }}</td>
        <td class="c">
          @if($r->libur)
            <span class="badge b-libur">LIBUR</span>
          @else
            <b>{{ number_format((float)$r->suhu, 1, ',', '.') }} °C</b>
          @endif
        </td>
        @if($showRh)
          <td class="c">
            @if(!$r->libur && isset($r->kelembapan) && $r->kelembapan !== null)
              <b style="{{ (float)$r->kelembapan > 70 ? 'color:#991B1B' : '' }}">{{ number_format((float)$r->kelembapan, 0, ',', '.') }}%</b>
            @else — @endif
          </td>
        @endif
        <td class="c">
          @if($r->libur)
            <span class="badge b-libur">LIBUR</span>
          @else
            <span class="badge {{ $r->status === 'aman' ? 'b-aman' : ($r->status === 'deviasi' ? 'b-dev' : 'b-warn') }}">{{ strtoupper($r->status) }}</span>
          @endif
        </td>
        @if($includeFoto)
          <td class="c">
            @if(!empty($r->foto_src))<img class="thumb" src="{{ $r->foto_src }}" alt="Foto">@else — @endif
          </td>
        @endif
        <td>{{ $r->catatan ?: '—' }}</td>
      </tr>
    @empty
      <tr><td colspan="{{ ($includeFoto ? 7 : 6) + ($showRh ? 1 : 0) }}" class="c">Belum ada catatan suhu ruang pada periode ini.</td></tr>
    @endforelse
  </tbody>
</table>

<table class="ttd">
  <tr>
    <td>&nbsp;<br><b>PENGAWAS GIZI</b><br><br><br><br>( {{ $kop['ahli_gizi_nama'] ?: '........................................' }} )</td>
    <td>Mengetahui,<br><b>KA SPPG</b><br><br><br><br>( {{ $kop['kepala_sppg_nama'] ?: '........................................' }} )</td>
  </tr>
</table>
</body></html>
