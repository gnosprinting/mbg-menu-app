<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8">
<style>
  @page { margin: 18mm 14mm; }
  body { font-family: "DejaVu Sans", sans-serif; font-size: 9pt; color: #1b1b1b; }
  .kop { border-bottom: .5mm solid #5B2BE0; padding-bottom: 3mm; margin-bottom: 4mm; }
  .kop b { font-size: 11pt; color: #0B1020; }
  .kop small { display: block; font-size: 7.5pt; color: #555; }
  h1 { font-size: 14pt; color: #4A25C9; margin: 0 0 2mm; }
  .sub { font-size: 9pt; color: #555; margin: 0 0 5mm; }
  table { width: 100%; border-collapse: collapse; }
  th { background: #5B2BE0; color: #fff; font-size: 7.5pt; text-align: left; padding: 2mm 1.5mm; }
  td { border-bottom: .3mm solid #ddd; padding: 1.6mm 1.5mm; font-size: 8pt; }
  td.r, th.r { text-align: right; }
  tr.total td { background: #F1EBFF; font-weight: bold; }
  .note { margin-top: 4mm; font-size: 7.5pt; color: #666; }
</style></head>
<body>
  <div class="kop">
    <b>{{ $kop['nama'] }}</b>@if(!empty($kop['sppg_id']) && !empty($kop['mode_baru'])) · ID: {{ $kop['sppg_id'] }}@endif @if($kop['yayasan']) · {{ $kop['yayasan'] }}@endif
    <small>{{ collect([$kop['alamat'], $kop['telepon'], $kop['email']])->filter()->implode(' · ') }}</small>
  </div>
  <h1>Kebutuhan Bahan — {{ $kat->nama }}</h1>
  <p class="sub">Hari {{ $hari }} · {{ $porsi }} porsi · buffer {{ $kop['buffer_belanja'] }}% · harga per {{ now()->translatedFormat('j F Y') }}</p>
  <table>
    <thead><tr><th>Bahan</th><th class="r">Gram/porsi</th><th class="r">Kebutuhan</th><th class="r">Harga satuan</th><th class="r">Harga/porsi</th><th class="r">Subtotal</th></tr></thead>
    <tbody>
      @foreach($keb['rows'] as $b)
        <tr>
          <td>{{ $b['nama'] }}</td>
          <td class="r">{{ number_format($b['gram_porsi'], 1, ',', '.') }}</td>
          <td class="r">{{ number_format($b['qty'], 2, ',', '.') }} {{ $b['satuan'] }}</td>
          <td class="r">Rp {{ number_format($b['harga'], 0, ',', '.') }}</td>
          <td class="r">Rp {{ number_format($b['harga_porsi'], 0, ',', '.') }}</td>
          <td class="r">Rp {{ number_format($b['subtotal'], 0, ',', '.') }}</td>
        </tr>
      @endforeach
      <tr class="total"><td colspan="5">Total belanja</td><td class="r">Rp {{ number_format($keb['total'], 0, ',', '.') }}</td></tr>
    </tbody>
  </table>
  <p class="note">Pagu {{ $porsi }} porsi (Rp {{ number_format($paguSatuan ?? 10000, 0, ',', '.') }}/porsi): Rp {{ number_format($pagu, 0, ',', '.') }} · terpakai {{ $pagu > 0 ? round($keb['total'] / $pagu * 100) : 0 }}%.</p>
  <p class="note">Dicetak {{ now()->translatedFormat('j F Y H:i') }} · {{ $kop['nama'] }}.</p>
  @if(!empty($kop['mode_baru']))
    <table style="margin-top:8mm;width:100%"><tr>
      <td style="border:0;text-align:center;width:50%">Mengetahui,<br><b>Kepala SPPG</b><br><br><br>( {{ $kop['kepala_sppg_nama'] ?: '..................................' }} )</td>
      <td style="border:0;text-align:center;width:50%">Disusun Oleh,<br><b>Ahli Gizi / Akuntan SPPG</b><br><br><br>( {{ $kop['akuntan_nama'] ?: ($kop['ahli_gizi_nama'] ?: '..................................') }} )</td>
    </tr></table>
  @endif
</body></html>
