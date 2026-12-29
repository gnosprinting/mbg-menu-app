<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8">
<style>
  @page { margin: 16mm 15mm; }
  body { font-family: "DejaVu Sans", sans-serif; font-size: 9pt; color: #1b1b1b; line-height: 1.45; }
  .kop { border-bottom: .7mm solid #0B1020; padding-bottom: 3mm; margin-bottom: 5mm; text-align: center; }
  .kop b { font-size: 11.5pt; display: block; }
  .kop small { display: block; font-size: 7.8pt; color: #444; }
  h1 { font-size: 12pt; text-align: center; margin: 2mm 0 1mm; text-decoration: underline; }
  .nomor { text-align: center; font-size: 8.5pt; color: #444; margin: 0 0 5mm; }
  table { width: 100%; border-collapse: collapse; margin: 3mm 0 4mm; }
  th { background: #5B2BE0; color: #fff; font-size: 7.8pt; text-align: left; padding: 2mm; }
  td { border: .3mm solid #ccc; padding: 1.7mm 2mm; font-size: 8.2pt; }
  td.r, th.r { text-align: right; }
  .meta td { border: 0; padding: 1mm 1.5mm; }
  .ttd { margin-top: 8mm; width: 100%; }
  .ttd td { border: 0; text-align: center; vertical-align: top; width: 50%; font-size: 8.5pt; }
</style></head>
<body>
  <div class="kop">
    <b>{{ strtoupper($kop['nama']) }}@if($kop['yayasan']) — {{ strtoupper($kop['yayasan']) }}@endif</b>
    <small>PROGRAM MAKAN BERGIZI GRATIS (MBG) · BADAN GIZI NASIONAL (BGN)@if($kop['sppg_id']) · ID SPPG: {{ $kop['sppg_id'] }}@endif</small>
    <small>{{ collect([$kop['alamat'], $kop['telepon'], $kop['email']])->filter()->implode(' · ') }}</small>
  </div>

  <h1>BERITA ACARA SERAH TERIMA (BAST) MAKAN BERGIZI GRATIS</h1>
  <p class="nomor">Nomor: BAST/{{ now()->format('Ymd') }}/H{{ $hari }}/{{ $lokasiTerpilih ? 'L'.$lokasiTerpilih->id : 'ALL' }}</p>

  <p>Pada hari ini, <b>{{ now()->translatedFormat('l') }}</b> tanggal <b>{{ now()->translatedFormat('j F Y') }}</b>, kami yang bertanda tangan di bawah ini:</p>
  <table class="meta">
    <tr><td style="width:26%"><b>1. Pihak Pertama (Penyerah)</b></td><td>: {{ $kop['kepala_sppg_nama'] ?: 'Kepala / Petugas Distribusi SPPG' }} — {{ $kop['nama'] }}</td></tr>
    <tr><td><b>2. Pihak Kedua (Penerima)</b></td><td>: {{ $lokasiTerpilih ? $lokasiTerpilih->nama.' ('.ucfirst($lokasiTerpilih->jenis).')' : 'Seluruh Satuan Pendidikan / Posyandu Penerima Manfaat ('.$lokasiList->count().' titik)' }}</td></tr>
  </table>

  <p>Dengan ini Pihak Pertama telah menyerahkan paket makanan Program Makan Bergizi Gratis (MBG) untuk <b>Siklus {{ $siklus->jumlah_hari }} Hari — Hari {{ $hari }} (Menu: {{ $menuNama }})</b> kepada Pihak Kedua dengan rincian rekapitulasi penerima manfaat sebagai berikut:</p>

  <table>
    <thead><tr><th style="width:6%">No</th><th>Nama Sekolah / Posyandu / Titik Layanan</th><th>Jenis</th><th>Kategori / Jenjang</th><th class="r">Jumlah Sasaran</th><th class="r">Porsi Diserahkan</th><th>Keterangan</th></tr></thead>
    <tbody>
      @php $no = 1; $grandTotal = 0; @endphp
      @foreach($lokasiList as $l)
        @foreach($l->baris as $b)
          @php $grandTotal += (int) $b->jumlah; @endphp
          <tr>
            <td>{{ $no++ }}</td>
            <td>{{ $l->nama }}</td>
            <td>{{ ucfirst($l->jenis) }}</td>
            <td>{{ $b->kategori }}</td>
            <td class="r">{{ number_format($b->jumlah, 0, ',', '.') }}</td>
            <td class="r">{{ number_format($b->jumlah, 0, ',', '.') }}</td>
            <td>Baik, utuh, segel aman</td>
          </tr>
        @endforeach
      @endforeach
      <tr style="background:#F1EBFF;font-weight:bold">
        <td colspan="4">TOTAL PORSI TERSALURKAN</td>
        <td class="r">{{ number_format($grandTotal, 0, ',', '.') }}</td>
        <td class="r">{{ number_format($grandTotal, 0, ',', '.') }}</td>
        <td>Sesuai</td>
      </tr>
    </tbody>
  </table>

  <p><b>Kondisi Makanan &amp; Alat Makan:</b> Diterima dalam kondisi baik, higienis, utuh, dan segel aman pada saat serah terima. Demikian Berita Acara Serah Terima ini dibuat dengan sebenarnya untuk dipergunakan sebagaimana mestinya dalam rangka pertanggungjawaban Program MBG Badan Gizi Nasional.</p>

  <table class="ttd">
    <tr>
      <td><b>PIHAK KEDUA</b><br>Tim PJ MBG / Penerima<br><br><br><br>( ........................................ )</td>
      <td><b>PIHAK PERTAMA</b><br>{{ $kop['nama'] }}<br><br><br><br>( {{ $kop['kepala_sppg_nama'] ?: '........................................' }} )</td>
    </tr>
    <tr>
      <td colspan="2" style="padding-top:6mm">Mengetahui / Menyetujui,<br><b>Kepala Sekolah / Pimpinan Instansi Penerima</b><br><br><br><br>( ........................................ )</td>
    </tr>
  </table>
</body></html>
