<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8">
<style>
  @page { size: A4 portrait; margin: 9.5mm 12.5mm; }
  * { box-sizing: border-box; }
  body { font-family: "DejaVu Sans", sans-serif; font-size: 8pt; color: #1E293B; margin: 0; line-height: 1.3; }

  .kop { border-bottom: 1.5pt solid #5B2BE0; padding-bottom: 2.2mm; margin-bottom: 3mm; }
  .kop-title { font-size: 11pt; font-weight: bold; color: #0F172A; }
  .kop-meta { font-size: 7.2pt; color: #475569; margin-top: 0.5mm; }

  .doc-head { margin-bottom: 2.8mm; }
  h1 { font-size: 13pt; color: #4A25C9; margin: 0 0 0.8mm; letter-spacing: -0.2pt; }
  .sub { font-size: 7.8pt; color: #475569; margin: 0; }
  .sub b { color: #0F172A; }

  /* 4 Kartu KPI rata lebar penuh */
  table.cards { width: 100%; border-collapse: separate; border-spacing: 2.2mm 0; margin: 0 -2.2mm 3.2mm -2.2mm; }
  table.cards td { width: 25%; border: 0.7pt solid #CBD5E1; border-radius: 2.2mm; padding: 2.2mm 2.6mm; background: #F8FAFC; vertical-align: top; }
  .c-lbl { font-size: 6.7pt; font-weight: bold; text-transform: uppercase; letter-spacing: 0.3pt; color: #64748B; }
  .c-val { font-size: 13pt; font-weight: bold; color: #4A25C9; margin: 0.6mm 0 0.4mm; line-height: 1.1; }
  .c-sub { font-size: 6.8pt; color: #475569; }

  .sec-lbl { font-size: 7.4pt; font-weight: bold; text-transform: uppercase; letter-spacing: 0.4pt; color: #334155; margin: 0 0 1.4mm; }

  table.data { width: 100%; border-collapse: collapse; margin-bottom: 3.2mm; }
  table.data th { background: #5B2BE0; color: #FFFFFF; font-size: 7.2pt; font-weight: bold; text-align: left; padding: 1.5mm 2.2mm; }
  table.data td { border-bottom: 0.4pt solid #E2E8F0; padding: 1.15mm 2.2mm; font-size: 7.6pt; color: #1E293B; vertical-align: middle; }
  table.data tbody tr:nth-child(even) td { background: #F8FAFC; }
  table.data tr.hl td { background: #F1EBFF !important; font-weight: bold; color: #3B1E9E; }
  table.data th.r, table.data td.r { text-align: right; }
  table.data th.c, table.data td.c { text-align: center; }

  .pill { display: inline-block; padding: 0.45mm 2.2mm; border-radius: 99px; font-size: 6.6pt; font-weight: bold; text-transform: uppercase; letter-spacing: 0.25pt; }
  .p-aman { background: #D1FAE5; color: #065F46; }
  .p-waspada { background: #FEF3C7; color: #92400E; }
  .p-kurang { background: #FFE4E6; color: #9F1239; }
  .p-lebih, .p-tinggi { background: #E0E7FF; color: #3730A3; }

  .foot-row { font-size: 6.8pt; color: #64748B; margin: 0 0 3.2mm; }
  table.ttd { width: 100%; border-collapse: collapse; page-break-inside: avoid; }
  table.ttd td { width: 50%; border: 0; text-align: center; font-size: 7.6pt; color: #1E293B; padding: 0 4mm; vertical-align: top; }
  .ttd-space { height: 11mm; }
</style></head>
<body>
  <div class="kop">
    <div class="kop-title">
      {{ $kop['nama'] }}@if(!empty($kop['sppg_id']) && !empty($kop['mode_baru'])) &middot; ID: {{ $kop['sppg_id'] }}@endif @if($kop['yayasan']) &middot; {{ $kop['yayasan'] }}@endif
    </div>
    <div class="kop-meta">{{ collect([$kop['alamat'], $kop['telepon'], $kop['email']])->filter()->implode(' · ') }}</div>
  </div>

  <div class="doc-head">
    <h1>Laporan Capaian Gizi &mdash; {{ $kat->nama }}</h1>
    <p class="sub">
      Hari {{ $hari }}@if(!empty($menu) && $menu !== '—') (<b>{{ $menu }}</b>)@endif &middot; Kebijakan MBG 25&ndash;30% AKG &middot; Target dipakai <b>{{ $kop['target_persen'] }}%</b>
    </p>
  </div>

  <table class="cards"><tr>
    @foreach([['Energi','energi','kkal'],['Protein','protein','g'],['Lemak','lemak','g'],['Karbohidrat','kh','g']] as [$lbl,$k,$u])
      <td>
        <div class="c-lbl">{{ $lbl }}</div>
        <div class="c-val">{{ round($data['pct'][$k]) }}%</div>
        <div class="c-sub">{{ number_format($data['total'][$k], $k === 'energi' ? 0 : 1, ',', '.') }} / {{ number_format($data['target'][$k], $k === 'energi' ? 0 : 1, ',', '.') }} {{ $u }}</div>
      </td>
    @endforeach
  </tr></table>

  <div class="sec-lbl">1. Rincian Zat Gizi Utama &mdash; {{ $kat->nama }}</div>
  <table class="data">
    <thead>
      <tr>
        <th style="width:32%">Zat Gizi</th>
        <th class="r" style="width:17%">AKG / Hari</th>
        <th class="r" style="width:17%">Target {{ $kop['target_persen'] }}%</th>
        <th class="r" style="width:17%">Hasil Menu</th>
        <th class="r" style="width:17%">Capaian</th>
      </tr>
    </thead>
    <tbody>
      @foreach([['Energi (kkal)','energi','akg_energi',0],['Protein (g)','protein','akg_protein',1],['Lemak (g)','lemak','akg_lemak',1],['Karbohidrat (g)','kh','akg_kh',1]] as [$lbl,$k,$akg,$d])
        <tr>
          <td><b>{{ $lbl }}</b></td>
          <td class="r">{{ number_format($data['target'][$akg], $d, ',', '.') }}</td>
          <td class="r">{{ number_format($data['target'][$k], $d, ',', '.') }}</td>
          <td class="r">{{ number_format($data['total'][$k], $d, ',', '.') }}</td>
          <td class="r"><b>{{ round($data['pct'][$k]) }}%</b></td>
        </tr>
      @endforeach
    </tbody>
  </table>

  <div class="sec-lbl">2. Rekap Capaian Seluruh Kategori Penerima (Hari {{ $hari }})</div>
  <table class="data">
    <thead>
      <tr>
        <th style="width:38%">Kategori Penerima</th>
        <th class="r" style="width:16%">Energi (kkal)</th>
        <th class="r" style="width:15%">Protein (g)</th>
        <th class="r" style="width:14%">Capaian</th>
        <th class="c" style="width:17%">Status</th>
      </tr>
    </thead>
    <tbody>
      @foreach($semua as $k)
        @php
          $st = ['aman'=>'aman','waspada'=>'waspada','kurang'=>'kurang','lebih'=>'lebih','tinggi'=>'tinggi'][$k->status] ?? $k->status;
          $pillCls = in_array($st, ['aman','waspada','kurang','lebih','tinggi'], true) ? 'p-'.$st : 'p-aman';
        @endphp
        <tr class="{{ (int) $k->id === (int) $kat->id ? 'hl' : '' }}">
          <td>{{ $k->nama }}</td>
          <td class="r">{{ number_format($k->energi, 0, ',', '.') }}</td>
          <td class="r">{{ number_format($k->protein, 1, ',', '.') }}</td>
          <td class="r"><b>{{ round($k->pct) }}%</b></td>
          <td class="c"><span class="pill {{ $pillCls }}">{{ $st }}</span></td>
        </tr>
      @endforeach
    </tbody>
  </table>

  <p class="foot-row">Dicetak {{ now()->translatedFormat('j F Y, H:i') }} &middot; {{ $kop['nama'] }} &middot; Referensi: TKPI 2018 &amp; AKG 2019 (Permenkes 28/2019).</p>

  @if(!empty($kop['mode_baru']))
    <table class="ttd"><tr>
      <td>
        Mengetahui,<br><b>Kepala SPPG</b>
        <div class="ttd-space"></div>
        ( {{ $kop['kepala_sppg_nama'] ?: '..................................' }} )
      </td>
      <td>
        Disusun Oleh,<br><b>Ahli Gizi / Pengawas Gizi</b>
        <div class="ttd-space"></div>
        ( {{ $kop['ahli_gizi_nama'] ?: '..................................' }} )
      </td>
    </tr></table>
  @endif
</body></html>
