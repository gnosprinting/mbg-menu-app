<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8">
<style>
  @page { margin: 15mm 14mm; }
  body { font-family: "DejaVu Sans", sans-serif; font-size: 8.8pt; color: #1b1b1b; }
  .kop { border-bottom: .6mm solid #5B2BE0; padding-bottom: 3mm; margin-bottom: 4mm; text-align: center; }
  .kop b { font-size: 11.5pt; color: #0B1020; display: block; }
  .kop small { display: block; font-size: 7.5pt; color: #555; }
  h1 { font-size: 12.5pt; color: #4A25C9; margin: 2mm 0 1mm; text-align: center; }
  .sub { font-size: 8.5pt; color: #555; margin: 0 0 4mm; text-align: center; }
  h2 { font-size: 9.5pt; color: #0B1020; margin: 4mm 0 2mm; border-left: 1mm solid #5B2BE0; padding-left: 2mm; }
  table { width: 100%; border-collapse: collapse; margin-bottom: 3mm; }
  th { background: #5B2BE0; color: #fff; font-size: 7.5pt; text-align: left; padding: 1.8mm; }
  td { border-bottom: .3mm solid #ddd; padding: 1.5mm 1.8mm; font-size: 8pt; }
  td.r, th.r { text-align: right; }
  .meta td { border: 0; padding: 1mm 1.5mm; font-size: 8.2pt; }
  .ttd { margin-top: 8mm; width: 100%; }
  .ttd td { border: 0; text-align: center; width: 50%; vertical-align: top; font-size: 8.2pt; }
  .note { font-size: 7.5pt; color: #666; }
</style></head>
<body>
  <div class="kop">
    <b>LAPORAN HARIAN OPERASIONAL SATUAN PELAYANAN PEMENUHAN GIZI (SPPG)</b>
    <small>{{ $kop['nama'] }}@if($kop['sppg_id']) · ID SPPG: {{ $kop['sppg_id'] }}@endif @if($kop['yayasan']) · {{ $kop['yayasan'] }}@endif</small>
    <small>{{ collect([$kop['alamat'], $kop['telepon'], $kop['email']])->filter()->implode(' · ') }}</small>
  </div>

  <table class="meta">
    <tr><td style="width:24%"><b>Hari / Tanggal</b></td><td>: {{ now()->translatedFormat('l, j F Y') }}</td><td style="width:22%"><b>Siklus / Hari</b></td><td>: Siklus {{ $siklus->jumlah_hari }} hari · Hari {{ $hari }}</td></tr>
    <tr><td><b>Nama Menu MBG</b></td><td>: {{ $menuNama }}</td><td><b>Total Porsi Produksi</b></td><td>: {{ number_format($anggaran['total_porsi'], 0, ',', '.') }} porsi</td></tr>
    <tr><td><b>Status SLHS</b></td><td>: {{ $kop['slhs']['label'] }} @if($kop['slhs']['nomor'])({{ $kop['slhs']['nomor'] }})@endif</td><td><b>Jadwal 3B</b></td><td>: {{ $kop['jadwal_3b'] }} ({{ number_format($anggaran['porsi_3b'], 0, ',', '.') }} porsi)</td></tr>
  </table>

  <h2>A. Rincian Komponen Menu &amp; Nilai Gizi ({{ $kat->nama }})</h2>
  <table>
    <thead><tr><th>Komponen / Peran</th><th>Bahan</th><th class="r">Berat (g)</th><th class="r">Energi (kkal)</th><th class="r">Protein (g)</th><th class="r">Lemak (g)</th><th class="r">KH (g)</th><th class="r">Serat (g)</th><th class="r">Natrium (mg)</th></tr></thead>
    <tbody>
      @foreach($komposisi['rows'] as $r)
        <tr>
          <td>{{ ucfirst($r['peran']) }}</td>
          <td>{{ $r['nama'] }}</td>
          <td class="r">{{ number_format($r['gram'], 1, ',', '.') }}</td>
          <td class="r">{{ number_format($r['energi'], 0, ',', '.') }}</td>
          <td class="r">{{ number_format($r['protein'], 1, ',', '.') }}</td>
          <td class="r">{{ number_format($r['lemak'], 1, ',', '.') }}</td>
          <td class="r">{{ number_format($r['kh'], 1, ',', '.') }}</td>
          <td class="r">{{ number_format($r['serat'] ?? 0, 1, ',', '.') }}</td>
          <td class="r">{{ number_format($r['natrium'], 0, ',', '.') }}</td>
        </tr>
      @endforeach
      <tr style="background:#F1EBFF;font-weight:bold">
        <td colspan="2">Total per sajian (Capaian {{ round($komposisi['pct']['energi']) }}% target {{ $kop['target_persen'] }}% AKG)</td>
        <td class="r">{{ number_format($komposisi['total']['gram'], 1, ',', '.') }}</td>
        <td class="r">{{ number_format($komposisi['total']['energi'], 0, ',', '.') }}</td>
        <td class="r">{{ number_format($komposisi['total']['protein'], 1, ',', '.') }}</td>
        <td class="r">{{ number_format($komposisi['total']['lemak'], 1, ',', '.') }}</td>
        <td class="r">{{ number_format($komposisi['total']['kh'], 1, ',', '.') }}</td>
        <td class="r">{{ number_format($komposisi['total']['serat'] ?? 0, 1, ',', '.') }}</td>
        <td class="r">{{ number_format($komposisi['total']['natrium'], 0, ',', '.') }}</td>
      </tr>
    </tbody>
  </table>
  <p class="note">Kepatuhan GGL (Perban BGN 5/2026): Natrium {{ number_format($ggl['natrium'], 0, ',', '.') }} mg (batas ≤ {{ number_format($ggl['batas_natrium'], 0, ',', '.') }} mg) · Energi lemak {{ number_format($ggl['lemak_pct'], 1, ',', '.') }}% (batas ≤ {{ $ggl['batas_lemak'] }}%) · Status: <b>{{ $ggl['patuh'] ? 'PATUH' : 'PERLU PERHATIAN' }}</b>.</p>

  <h2>B. Tahapan Produksi, Keamanan Pangan (HACCP), &amp; Distribusi</h2>
  <table>
    <thead><tr><th>Titik Kontrol / Tahapan</th><th>Standar / Batas</th><th>Hasil Pengukuran</th><th>Status</th><th>Catatan / Tindakan</th></tr></thead>
    <tbody>
      @forelse($haccp as $h)
        <tr>
          <td>{{ $h->titik_kontrol }}</td><td>{{ $h->batas }}</td><td>{{ $h->nilai }}</td>
          <td>{{ strtoupper($h->status) }}</td><td>{{ $h->tindakan ?: 'Sesuai SOP higienitas' }}</td>
        </tr>
      @empty
        <tr><td colspan="5">Belum ada catatan checklist HACCP hari ini.</td></tr>
      @endforelse
    </tbody>
  </table>

  <h2>C. Ringkasan Keuangan Harian SPPG (Estimasi Banper BGN 2026)</h2>
  <table>
    <thead><tr><th>Komponen Biaya</th><th>Dasar Perhitungan</th><th class="r">Plafon / Pagu (Rp)</th><th class="r">Estimasi Realisasi (Rp)</th></tr></thead>
    <tbody>
      <tr><td>1. Biaya Bahan Baku Pangan</td><td>{{ number_format($anggaran['porsi_kecil'], 0, ',', '.') }} kecil × Rp {{ number_format($anggaran['cfg']['pagu_kecil'], 0, ',', '.') }} + {{ number_format($anggaran['porsi_besar'], 0, ',', '.') }} besar × Rp {{ number_format($anggaran['cfg']['pagu_besar'], 0, ',', '.') }}</td><td class="r">Rp {{ number_format($anggaran['pagu_bahan'], 0, ',', '.') }}</td><td class="r">Rp {{ number_format($anggaran['realisasi_bahan'], 0, ',', '.') }}</td></tr>
      <tr><td>2. Biaya Operasional SPPG</td><td>{{ number_format($anggaran['total_porsi'], 0, ',', '.') }} porsi × maks Rp {{ number_format($anggaran['cfg']['pagu_operasional'], 0, ',', '.') }}</td><td class="r">Rp {{ number_format($anggaran['operasional'], 0, ',', '.') }}</td><td class="r">—</td></tr>
      <tr><td>3. Insentif Ketersediaan &amp; Mutu Layanan</td><td>{{ number_format($anggaran['total_porsi'], 0, ',', '.') }} penerima × Rp {{ number_format($anggaran['cfg']['pagu_insentif'], 0, ',', '.') }}</td><td class="r">Rp {{ number_format($anggaran['insentif'], 0, ',', '.') }}</td><td class="r">—</td></tr>
      <tr style="background:#F1EBFF;font-weight:bold"><td colspan="2">Total Plafon Harian Banper SPPG</td><td class="r">Rp {{ number_format($anggaran['total_banper'], 0, ',', '.') }}</td><td class="r">Sisa Pagu Bahan: Rp {{ number_format($anggaran['sisa_bahan'], 0, ',', '.') }}</td></tr>
    </tbody>
  </table>

  <table class="ttd">
    <tr>
      <td>Mengetahui,<br><b>Kepala SPPG</b><br><br><br><br>( {{ $kop['kepala_sppg_nama'] ?: '........................................' }} )</td>
      <td>{{ now()->translatedFormat('j F Y') }}<br>Dibuat Oleh, <b>Ahli Gizi / Pengawas Gizi SPPG</b><br><br><br><br>( {{ $kop['ahli_gizi_nama'] ?: '........................................' }} )</td>
    </tr>
  </table>
</body></html>
