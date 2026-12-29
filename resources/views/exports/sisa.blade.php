<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8">
<style>
  @page { margin: 16mm 14mm; }
  body { font-family: "DejaVu Sans", sans-serif; font-size: 9pt; color: #1b1b1b; }
  .kop { border-bottom: .5mm solid #5B2BE0; padding-bottom: 3mm; margin-bottom: 4mm; }
  .kop b { font-size: 11pt; color: #0B1020; }
  .kop small { display: block; font-size: 7.5pt; color: #555; }
  h1 { font-size: 14pt; color: #4A25C9; margin: 0 0 2mm; }
  .sub { font-size: 9pt; color: #555; margin: 0 0 5mm; }
  table { width: 100%; border-collapse: collapse; }
  th { background: #5B2BE0; color: #fff; font-size: 7.5pt; text-align: left; padding: 2mm 1.5mm; }
  td { border-bottom: .3mm solid #ddd; padding: 1.8mm 1.5mm; font-size: 8.5pt; }
  td.r, th.r { text-align: right; }
  tr.total td { background: #F1EBFF; font-weight: bold; }
  .note { margin-top: 4mm; font-size: 7.5pt; color: #666; }
</style></head>
<body>
  <div class="kop">
    <b>{{ $kop['nama'] }}</b>@if($kop['yayasan']) · {{ $kop['yayasan'] }}@endif
    <small>{{ collect([$kop['alamat'], $kop['telepon'], $kop['email']])->filter()->implode(' · ') }}</small>
  </div>
  <h1>Laporan Sisa Makanan</h1>
  <p class="sub">Periode: {{ $periode }} · target sisa di bawah 5%</p>
  <table>
    <thead><tr><th>Kelompok pangan</th><th class="r">Disajikan (kg)</th><th class="r">Sisa (kg)</th><th class="r">Persentase</th></tr></thead>
    <tbody>
      @forelse($rows as $r)
        @php $p = $r->disajikan > 0 ? $r->sisa / $r->disajikan * 100 : 0; @endphp
        <tr>
          <td>{{ $r->kelompok }}</td>
          <td class="r">{{ number_format((float) $r->disajikan, 1, ',', '.') }}</td>
          <td class="r">{{ number_format((float) $r->sisa, 1, ',', '.') }}</td>
          <td class="r">{{ number_format($p, 1, ',', '.') }}%</td>
        </tr>
      @empty
        <tr><td colspan="4">Belum ada catatan sisa makanan pada periode ini.</td></tr>
      @endforelse
      <tr class="total">
        <td>Total</td>
        <td class="r">{{ number_format($totalSaji, 1, ',', '.') }}</td>
        <td class="r">{{ number_format($totalSisa, 1, ',', '.') }}</td>
        <td class="r">{{ number_format($pct, 1, ',', '.') }}%</td>
      </tr>
    </tbody>
  </table>
  <p class="note">Dicetak {{ now()->translatedFormat('j F Y H:i') }} · {{ $kop['nama'] }}.</p>
</body></html>
