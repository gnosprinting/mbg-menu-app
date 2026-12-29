<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8">
<style>
  @page { margin: 16mm 14mm; }
  body { font-family: "DejaVu Sans", sans-serif; font-size: 8.8pt; color: #1b1b1b; }
  .kop { border-bottom: .6mm solid #5B2BE0; padding-bottom: 3mm; margin-bottom: 4mm; text-align: center; }
  .kop b { font-size: 11.5pt; display: block; color: #0B1020; }
  .kop small { display: block; font-size: 7.5pt; color: #555; }
  h1 { font-size: 12.5pt; color: #4A25C9; margin: 2mm 0 1mm; text-align: center; }
  .sub { font-size: 8.5pt; color: #555; margin: 0 0 5mm; text-align: center; }
  h2 { font-size: 9.5pt; color: #0B1020; margin: 5mm 0 2mm; border-left: 1mm solid #5B2BE0; padding-left: 2mm; }
  table { width: 100%; border-collapse: collapse; margin-bottom: 4mm; }
  th { background: #5B2BE0; color: #fff; font-size: 7.5pt; text-align: left; padding: 1.8mm; }
  td { border-bottom: .3mm solid #ddd; padding: 1.5mm 1.8mm; font-size: 8pt; }
  td.r, th.r { text-align: right; }
  tr.total td { background: #F1EBFF; font-weight: bold; }
  .ttd { margin-top: 8mm; width: 100%; }
  .ttd td { border: 0; text-align: center; width: 50%; vertical-align: top; font-size: 8.2pt; }
  .note { font-size: 7.5pt; color: #666; }
</style></head>
<body>
  <div class="kop">
    <b>LAPORAN REALISASI &amp; PERTANGGUNGJAWABAN (SPJ) DANA BANPER MBG</b>
    <small>{{ $kop['nama'] }}@if($kop['sppg_id']) · ID SPPG: {{ $kop['sppg_id'] }}@endif @if($kop['yayasan']) · {{ $kop['yayasan'] }}@endif</small>
    <small>{{ collect([$kop['alamat'], $kop['telepon'], $kop['email']])->filter()->implode(' · ') }}</small>
  </div>
  <p class="sub">Acuan Pagu BGN 2026 · Siklus {{ $siklus->jumlah_hari }} Hari · Menu Hari {{ $hari }} ({{ $menuNama }}) · Tanggal {{ now()->translatedFormat('j F Y') }}</p>

  <h2>I. Ringkasan 3 Komponen Anggaran Bantuan Pemerintah (Banper) Harian</h2>
  <table>
    <thead><tr><th style="width:5%">No</th><th>Komponen Anggaran SPPG</th><th>Rincian Basis Porsi</th><th class="r">Plafon / Pagu (Rp)</th><th class="r">Realisasi / Estimasi (Rp)</th><th class="r">Sisa (Rp)</th></tr></thead>
    <tbody>
      <tr>
        <td>1</td>
        <td><b>Biaya Bahan Baku Pangan</b></td>
        <td>{{ number_format($anggaran['porsi_kecil'], 0, ',', '.') }} kecil (Rp {{ number_format($anggaran['cfg']['pagu_kecil'], 0, ',', '.') }}) + {{ number_format($anggaran['porsi_besar'], 0, ',', '.') }} besar (Rp {{ number_format($anggaran['cfg']['pagu_besar'], 0, ',', '.') }})</td>
        <td class="r">Rp {{ number_format($anggaran['pagu_bahan'], 0, ',', '.') }}</td>
        <td class="r">Rp {{ number_format($anggaran['realisasi_bahan'], 0, ',', '.') }}</td>
        <td class="r">Rp {{ number_format($anggaran['sisa_bahan'], 0, ',', '.') }}</td>
      </tr>
      <tr>
        <td>2</td>
        <td><b>Biaya Operasional Dapur SPPG</b></td>
        <td>{{ number_format($anggaran['total_porsi'], 0, ',', '.') }} porsi × plafon maks Rp {{ number_format($anggaran['cfg']['pagu_operasional'], 0, ',', '.') }}</td>
        <td class="r">Rp {{ number_format($anggaran['operasional'], 0, ',', '.') }}</td>
        <td class="r">Sesuai BKU/Nota</td>
        <td class="r">—</td>
      </tr>
      <tr>
        <td>3</td>
        <td><b>Insentif Ketersediaan &amp; Mutu Layanan</b></td>
        <td>{{ number_format($anggaran['total_porsi'], 0, ',', '.') }} penerima × Rp {{ number_format($anggaran['cfg']['pagu_insentif'], 0, ',', '.') }} (Perban BGN 13/2026)</td>
        <td class="r">Rp {{ number_format($anggaran['insentif'], 0, ',', '.') }}</td>
        <td class="r">Sesuai VA SPPG</td>
        <td class="r">—</td>
      </tr>
      <tr class="total">
        <td colspan="3">TOTAL ANGGARAN HARIAN BANPER SPPG</td>
        <td class="r">Rp {{ number_format($anggaran['total_banper'], 0, ',', '.') }}</td>
        <td class="r">Rp {{ number_format($anggaran['realisasi_bahan'], 0, ',', '.') }} (Bahan)</td>
        <td class="r">Rp {{ number_format($anggaran['sisa_bahan'], 0, ',', '.') }}</td>
      </tr>
    </tbody>
  </table>

  <h2>II. Lampiran Rekapitulasi Perhitungan Porsi &amp; Biaya Bahan Baku per Kategori</h2>
  <table>
    <thead><tr><th>Kode</th><th>Kategori Penerima</th><th>Tingkat Pagu</th><th class="r">Porsi</th><th class="r">Pagu / Porsi</th><th class="r">Total Pagu Bahan</th><th class="r">Estimasi Belanja</th><th class="r">Selisih</th></tr></thead>
    <tbody>
      @foreach($anggaran['rows'] as $r)
        <tr>
          <td>{{ $r['kode'] }}</td>
          <td>{{ $r['kategori'] }}</td>
          <td>{{ $r['tier'] }}</td>
          <td class="r">{{ number_format($r['porsi'], 0, ',', '.') }}</td>
          <td class="r">Rp {{ number_format($r['pagu_satuan'], 0, ',', '.') }}</td>
          <td class="r">Rp {{ number_format($r['pagu_total'], 0, ',', '.') }}</td>
          <td class="r">Rp {{ number_format($r['realisasi'], 0, ',', '.') }}</td>
          <td class="r">Rp {{ number_format($r['selisih'], 0, ',', '.') }}</td>
        </tr>
      @endforeach
    </tbody>
  </table>

  @if($po->count())
  <h2>III. Ringkasan Nota Pesanan (Purchase Order) Terkait</h2>
  <table>
    <thead><tr><th>Nomor PO</th><th>Tanggal</th><th>Status</th><th class="r">Total (Rp)</th><th>Catatan</th></tr></thead>
    <tbody>
      @foreach($po as $p)
        <tr>
          <td>{{ $p->nomor }}</td>
          <td>{{ \Illuminate\Support\Carbon::parse($p->tanggal)->translatedFormat('j M Y') }}</td>
          <td>{{ strtoupper($p->status) }}</td>
          <td class="r">Rp {{ number_format((int) $p->total, 0, ',', '.') }}</td>
          <td>{{ $p->catatan ?: '—' }}</td>
        </tr>
      @endforeach
    </tbody>
  </table>
  @endif

  <p class="note">Lampiran wajib SPJ fisik/SIPGN: SPTJB bermeterai, BAST harian bertanda tangan sekolah/posyandu, nota/faktur asli berstempel lunas, BKU, dan rekening koran VA SPPG.</p>

  <table class="ttd">
    <tr>
      <td>Mengetahui / Menyetujui,<br><b>Kepala SPPG</b><br><br><br><br>( {{ $kop['kepala_sppg_nama'] ?: '........................................' }} )</td>
      <td>{{ now()->translatedFormat('j F Y') }}<br>Disusun Oleh, <b>Akuntan / Pengawas Keuangan SPPG</b><br><br><br><br>( {{ $kop['akuntan_nama'] ?: '........................................' }} )</td>
    </tr>
  </table>
</body></html>
