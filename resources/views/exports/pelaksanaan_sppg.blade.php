<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8">
<style>
  @page { margin: 16mm 14mm; }
  body { font-family: "DejaVu Sans", sans-serif; font-size: 8.8pt; color: #1b1b1b; }
  .kop { border-bottom: .6mm solid #5B2BE0; padding-bottom: 3mm; margin-bottom: 4mm; text-align: center; }
  .kop b { font-size: 11.5pt; display: block; color: #0B1020; }
  .kop small { display: block; font-size: 7.5pt; color: #555; }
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
    <b>LAPORAN PELAKSANAAN PROGRAM MAKAN BERGIZI GRATIS (LAMPIRAN XVI SK BGN 401.1/2025)</b>
    <small>{{ $kop['nama'] }}@if($kop['sppg_id']) · ID SPPG: {{ $kop['sppg_id'] }}@endif @if($kop['yayasan']) · {{ $kop['yayasan'] }}@endif</small>
    <small>{{ collect([$kop['alamat'], $kop['telepon'], $kop['email']])->filter()->implode(' · ') }}</small>
  </div>

  <h2>BAB I · Identitas Layanan &amp; Kepatuhan SPPG</h2>
  <table>
    <tbody>
      <tr><td style="width:28%"><b>Nama / ID SPPG</b></td><td>{{ $kop['nama'] }} {{ $kop['sppg_id'] ? '('.$kop['sppg_id'].')' : '' }}</td><td style="width:24%"><b>Pola Siklus Aktif</b></td><td>{{ $pola }} · {{ $siklus->jumlah_hari }} hari efektif</td></tr>
      <tr><td><b>Periode Pelaporan</b></td><td>{{ now()->translatedFormat('F Y') }}</td><td><b>Status SLHS</b></td><td>{{ $kop['slhs']['label'] }} {{ $kop['slhs']['nomor'] ? '('.$kop['slhs']['nomor'].')' : '' }}</td></tr>
      <tr><td><b>Jadwal Kelompok 3B</b></td><td>{{ $kop['jadwal_3b'] }} (2×/minggu)</td><td><b>Total Penerima Aktif</b></td><td>{{ number_format($totalPenerima, 0, ',', '.') }} penerima manfaat</td></tr>
    </tbody>
  </table>

  <h2>BAB II · Rekapitulasi Penerima Manfaat (Peserta Didik, Pendidik, &amp; Kelompok 3B)</h2>
  <table>
    <thead><tr><th>Lokasi / Satuan Pendidikan / Posyandu</th><th>Jenis</th><th>Rincian Kategori &amp; Jumlah</th><th class="r">Total Porsi</th></tr></thead>
    <tbody>
      @foreach($lokasi as $l)
        <tr>
          <td><b>{{ $l->nama }}</b></td>
          <td>{{ ucfirst($l->jenis) }}</td>
          <td>{{ $l->baris->map(fn ($b) => $b->kategori.' ('.$b->jumlah.')')->implode(', ') ?: '—' }}</td>
          <td class="r">{{ number_format($l->total, 0, ',', '.') }}</td>
        </tr>
      @endforeach
      <tr class="total"><td colspan="3">TOTAL PENERIMA MANFAAT TERLAYANI</td><td class="r">{{ number_format($totalPenerima, 0, ',', '.') }}</td></tr>
    </tbody>
  </table>

  <h2>BAB III · Daftar Menu Siklus Aktif, Kecukupan Gizi &amp; Kepatuhan GGL ({{ $sd->nama }})</h2>
  <table>
    <thead><tr><th style="width:7%">Hari</th><th>Nama Menu MBG</th><th>Metode</th><th class="r">Energi (kkal)</th><th class="r">Protein (g)</th><th class="r">Capaian</th><th class="r">Natrium (mg)</th><th>GGL</th></tr></thead>
    <tbody>
      @foreach($menus as $m)
        <tr>
          <td>H{{ $m->hari }}</td>
          <td>{{ $m->nama }}</td>
          <td>{{ $m->metode ?: '—' }}</td>
          <td class="r">{{ number_format($m->energi, 0, ',', '.') }}</td>
          <td class="r">{{ number_format($m->protein, 1, ',', '.') }}</td>
          <td class="r">{{ round($m->capaian) }}%</td>
          <td class="r">{{ number_format($m->natrium, 0, ',', '.') }}</td>
          <td>{{ $m->ggl_patuh ? 'Patuh' : 'Cek GGL' }}</td>
        </tr>
      @endforeach
    </tbody>
  </table>

  <h2>BAB IV · Susunan Tim Pelaksana Program MBG di SPPG</h2>
  <table>
    <thead><tr><th>Nama</th><th>Peran / Jabatan</th><th>Email</th><th>Status</th></tr></thead>
    <tbody>
      @foreach($tim as $u)
        <tr>
          <td>{{ $u->name }}</td>
          <td>{{ \App\Services\Akses::label($u->peran) }}</td>
          <td>{{ $u->email }}</td>
          <td>{{ $u->aktif ? 'Aktif' : 'Nonaktif' }}</td>
        </tr>
      @endforeach
    </tbody>
  </table>

  <p class="note">Lampiran dokumentasi foto (open camera) distribusi harian dan arsip digital diunggah ke portal SIPGN BGN sesuai ketentuan SK Kepala BGN No. 401.1/2025.</p>

  <table class="ttd">
    <tr>
      <td>Mengetahui,<br><b>Kepala SPPG</b><br><br><br><br>( {{ $kop['kepala_sppg_nama'] ?: '........................................' }} )</td>
      <td>{{ now()->translatedFormat('j F Y') }}<br>Disusun Oleh, <b>Pengawas / Ahli Gizi SPPG</b><br><br><br><br>( {{ $kop['ahli_gizi_nama'] ?: '........................................' }} )</td>
    </tr>
  </table>
</body></html>
