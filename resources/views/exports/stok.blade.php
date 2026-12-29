<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8">
<style>
  @page { margin: 16mm 13mm; }
  body { font-family: "DejaVu Sans", sans-serif; font-size: 9pt; color: #1b1b1b; }
  .kop { border-bottom: .5mm solid #5B2BE0; padding-bottom: 3mm; margin-bottom: 4mm; }
  .kop b { font-size: 11pt; color: #0B1020; }
  .kop small { display: block; font-size: 7.5pt; color: #555; }
  h1 { font-size: 14pt; color: #4A25C9; margin: 0 0 2mm; }
  .sub { font-size: 9pt; color: #555; margin: 0 0 5mm; }
  h2 { font-size: 11pt; color: #0B1020; margin: 6mm 0 2mm; }
  table { width: 100%; border-collapse: collapse; margin-bottom: 4mm; }
  th { background: #5B2BE0; color: #fff; font-size: 7.5pt; text-align: left; padding: 2mm 1.5mm; }
  td { border-bottom: .3mm solid #ddd; padding: 1.6mm 1.5mm; font-size: 8pt; }
  td.r, th.r { text-align: right; }
  .note { margin-top: 4mm; font-size: 7.5pt; color: #666; }
</style></head>
<body>
  <div class="kop">
    <b>{{ $kop['nama'] }}</b>@if($kop['yayasan']) · {{ $kop['yayasan'] }}@endif
    <small>{{ collect([$kop['alamat'], $kop['telepon'], $kop['email']])->filter()->implode(' · ') }}</small>
  </div>
  <h1>Laporan Stok &amp; Purchase Order</h1>
  <p class="sub">Per {{ now()->translatedFormat('j F Y H:i') }} · {{ $items->count() }} item stok</p>
  <table>
    <thead><tr><th>Item</th><th>Jenis</th><th>Satuan</th><th class="r">Stok</th><th class="r">Minimum</th><th>Status</th><th class="r">Harga</th></tr></thead>
    <tbody>
      @foreach($items as $i)
        <tr>
          <td>{{ $i->nama }}</td><td>{{ $i->jenis }}</td><td>{{ $i->satuan }}</td>
          <td class="r">{{ rtrim(rtrim(number_format((float) $i->stok, 2, ',', '.'), '0'), ',') }}</td>
          <td class="r">{{ rtrim(rtrim(number_format((float) $i->minimum, 2, ',', '.'), '0'), ',') }}</td>
          <td>{{ $i->stok <= 0 ? 'Habis' : ($i->stok < $i->minimum ? 'Menipis' : 'Aman') }}</td>
          <td class="r">Rp {{ number_format((int) $i->harga, 0, ',', '.') }}</td>
        </tr>
      @endforeach
    </tbody>
  </table>
  @if($po->count())
    <h2>Riwayat Purchase Order Terakhir</h2>
    <table>
      <thead><tr><th>Nomor</th><th>Tanggal</th><th>Status</th><th class="r">Total</th><th>Catatan</th></tr></thead>
      <tbody>
        @foreach($po as $p)
          <tr>
            <td>{{ $p->nomor }}</td>
            <td>{{ \Illuminate\Support\Carbon::parse($p->tanggal)->translatedFormat('j M Y') }}</td>
            <td>{{ $p->status }}</td>
            <td class="r">Rp {{ number_format((int) $p->total, 0, ',', '.') }}</td>
            <td>{{ $p->catatan ?: '—' }}</td>
          </tr>
        @endforeach
      </tbody>
    </table>
  @endif
  <p class="note">Dicetak {{ now()->translatedFormat('j F Y H:i') }} · {{ $kop['nama'] }}.</p>
</body></html>
