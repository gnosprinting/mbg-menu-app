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
  table { width: 100%; border-collapse: collapse; }
  th { background: #5B2BE0; color: #fff; font-size: 7.5pt; text-align: left; padding: 2mm 1.5mm; }
  td { border-bottom: .3mm solid #ddd; padding: 1.6mm 1.5mm; font-size: 8pt; }
  .bad { color: #C2273C; font-weight: bold; }
  .ok { color: #087F5B; font-weight: bold; }
  .note { margin-top: 4mm; font-size: 7.5pt; color: #666; }
</style></head>
<body>
  <div class="kop">
    <b>{{ $kop['nama'] }}</b>@if($kop['yayasan']) · {{ $kop['yayasan'] }}@endif
    <small>{{ collect([$kop['alamat'], $kop['telepon'], $kop['email']])->filter()->implode(' · ') }}</small>
  </div>
  <h1>Laporan HACCP</h1>
  <p class="sub">Periode: {{ $periode }} · {{ $logs->count() }} catatan · {{ $logs->where('status','deviasi')->count() }} deviasi terbuka</p>
  <table>
    <thead><tr><th>Tanggal</th><th>Titik kontrol</th><th>Batas</th><th>Nilai</th><th>Status</th><th>Tindakan korektif</th></tr></thead>
    <tbody>
      @forelse($logs as $l)
        <tr>
          <td>{{ \Illuminate\Support\Carbon::parse($l->tanggal)->translatedFormat('j M Y') }}</td>
          <td>{{ $l->titik_kontrol }}</td>
          <td>{{ $l->batas }}</td>
          <td>{{ $l->nilai }}</td>
          <td class="{{ $l->status === 'aman' ? 'ok' : 'bad' }}">{{ strtoupper($l->status) }}</td>
          <td>{{ $l->tindakan ?: '—' }}</td>
        </tr>
      @empty
        <tr><td colspan="6">Belum ada catatan HACCP pada periode ini.</td></tr>
      @endforelse
    </tbody>
  </table>
  <p class="note">Dicetak {{ now()->translatedFormat('j F Y H:i') }} · {{ $kop['nama'] }}.</p>
</body></html>
