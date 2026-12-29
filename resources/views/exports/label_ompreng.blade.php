<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Cetak Label Segel Ompreng · {{ $batch->nama_batch }}</title>
<style>
  @page { size: A4 portrait; margin: 10mm; }
  *{box-sizing:border-box}
  body{font-family:'Plus Jakarta Sans','Inter',Arial,sans-serif;margin:0;padding:16px;background:#F1F5F9;color:#0F172A}
  .bar{max-width:210mm;margin:0 auto 14px;display:flex;justify-content:space-between;align-items:center;gap:10px;background:#0F172A;color:#fff;padding:12px 16px;border-radius:12px}
  .bar button,.bar a{background:#7B4DFF;color:#fff;border:0;padding:8px 14px;border-radius:8px;font:inherit;font-size:12.5px;font-weight:700;cursor:pointer;text-decoration:none}
  .bar a{background:rgba(255,255,255,.15)}
  .sheet{max-width:210mm;margin:0 auto;display:grid;grid-template-columns:repeat(2,1fr);gap:6mm}
  /* Ukuran stiker minimal 7 cm x 5 cm sesuai SOP #18 */
  .sticker{min-height:52mm;background:#fff;border:1.5px dashed #334155;border-radius:4mm;padding:4mm 5mm;display:flex;flex-direction:column;justify-content:space-between;page-break-inside:avoid}
  .st-head{display:flex;justify-content:space-between;align-items:flex-start;gap:6px;border-bottom:1px solid #CBD5E1;padding-bottom:2mm}
  .st-head b{font-size:10pt;display:block}
  .st-head small{font-size:7.5pt;color:#475569}
  .pill{font-size:7.5pt;font-weight:800;padding:2px 7px;border-radius:99px;background:#EDE9FE;color:#4C1D95;white-space:nowrap}
  .st-body{margin:2.5mm 0;font-size:8.5pt;line-height:1.4}
  .st-deadline{background:#0F172A;color:#fff;padding:2.2mm 3mm;border-radius:2mm;text-align:center;font-size:9pt;font-weight:800;letter-spacing:.02em;margin:2mm 0}
  .st-alergi{background:#FEE2E2;border:1px solid #FCA5A5;color:#991B1B;padding:1.5mm 2.5mm;border-radius:2mm;font-size:7.8pt;font-weight:700;margin-bottom:2mm}
  .st-warn{font-size:7.2pt;font-weight:800;text-align:center;color:#B91C1C;border-top:1px solid #E2E8F0;padding-top:1.5mm;text-transform:uppercase}
  @media print{
    body{background:#fff;padding:0}
    .bar{display:none}
    .sticker{border:1px dashed #64748B}
  }
</style>
</head>
<body>
  <div class="bar">
    <div>
      <b>Label Segel Ompreng (Min. 7 × 5 cm · SOP #18 BGN)</b><br>
      <small>{{ $batch->nama_batch }} · Matang Pertama {{ $calc['jam_matang_pertama'] }} · {{ count($calc['rutes']) }} titik KPM</small>
    </div>
    <div style="display:flex;gap:8px">
      <a href="/haccp?tab=golden&batch={{ $batch->id }}">← Kembali</a>
      <button type="button" onclick="window.print()">Cetak / Simpan PDF</button>
    </div>
  </div>

  <div class="sheet">
    @foreach($calc['rutes'] as $rt)
      <div class="sticker">
        <div class="st-head">
          <div>
            <b>{{ $sppgNama }}@if($sppgId) ({{ $sppgId }})@endif</b>
            <small>{{ \Illuminate\Support\Carbon::parse($batch->tanggal)->translatedFormat('l, j F Y') }} · {{ $batch->nama_batch }}</small>
          </div>
          <span class="pill">{{ $rt['nama_mobil'] }} · #{{ $rt['urutan_antar'] }}</span>
        </div>

        <div class="st-body">
          <div><b>Tujuan:</b> {{ $rt['nama_kpm'] }} ({{ $rt['jumlah_porsi'] }} porsi)</div>
          <div><b>Menu:</b> {{ $menuNama }}</div>
          <div><b>Matang:</b> {{ $calc['jam_matang_pertama'] }} · <b>Jam Makan:</b> {{ $rt['jam_konsumsi'] }} · <b>Muat #{{ $rt['urutan_muat'] }}</b></div>
        </div>

        <div class="st-deadline">
          HARUS DIKONSUMSI SEBELUM PUKUL {{ $rt['batas_konsumsi'] }}
        </div>

        @if(!empty($rt['pm_alergi']))
          <div class="st-alergi">
            ⚠ PERHATIAN ALERGI: Terdapat {{ $rt['pm_alergi'] }} penerima alergi di lokasi ini — cek porsi &amp; penanda khusus!
          </div>
        @endif

        <div class="st-warn">
          MAKANAN WAJIB DIKONSUMSI DI TEMPAT DAN TIDAK DIBAWA PULANG
        </div>
      </div>
    @endforeach
  </div>
</body>
</html>
