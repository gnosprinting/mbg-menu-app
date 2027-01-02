@extends('layouts.shell')
@section('title','HACCP & Suhu')
@section('content')
@php
  $boleh = fn (string $fitur) => \App\Services\Akses::boleh($fitur);
  $bolehRencana = in_array(\App\Services\Akses::peran(), ['admin', 'gizi', 'pengawas'], true);
  $tab = $tab ?? 'checklist';
  $tanggal = $tanggal ?? now()->toDateString();
  $tabLinks = [
    'checklist'  => ['ico' => 'fa-shield-halved',    'lbl' => 'Checklist & SLHS'],
    'penerimaan' => ['ico' => 'fa-truck-ramp-box',   'lbl' => 'Penerimaan Bahan (M1)'],
    'golden'     => ['ico' => 'fa-clock',            'lbl' => 'Golden Hour & FIFO'],
    'suhu'       => ['ico' => 'fa-temperature-high', 'lbl' => 'Suhu Makanan (4 Tahap)'],
    'ruang'      => ['ico' => 'fa-snowflake',        'lbl' => 'Suhu Ruang & Gudang'],
    'kalibrasi'    => ['ico' => 'fa-scale-balanced',    'lbl' => 'Kalibrasi'],
    'organoleptik' => ['ico' => 'fa-vial-circle-check', 'lbl' => 'Organoleptik'],
    'rencana'    => ['ico' => 'fa-file-contract',    'lbl' => 'Rencana HACCP (12 Langkah)'],
  ];
@endphp

<style>
  .haccp-tabs{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:14px}
  .haccp-tabs a{display:inline-flex;align-items:center;gap:7px;padding:8px 13px;border-radius:11px;border:1px solid var(--line);background:var(--card);color:var(--ink-2);font-size:12px;font-weight:700;text-decoration:none;transition:.15s}
  .haccp-tabs a:hover{border-color:#C4B5FD;color:var(--violet)}
  .haccp-tabs a.on{background:linear-gradient(135deg,#7B4DFF,#5B3BE8);border-color:transparent;color:#fff;box-shadow:0 6px 16px rgba(91,59,232,.22)}
  .ocr-btn{display:inline-flex;align-items:center;gap:6px;padding:6px 11px;border-radius:9px;border:1px dashed #7B4DFF;background:var(--lilac);color:#4A25C9;font-size:11.5px;font-weight:700;cursor:pointer;position:relative;overflow:hidden}
  .ocr-btn input[type="file"]{position:absolute;inset:0;opacity:0;cursor:pointer}
  .ocr-status{display:block;font-size:11px;margin-top:4px;color:var(--muted)}
  .ocr-status.ok{color:#059669;font-weight:600}
  .ocr-status.warn{color:#B45309;font-weight:600}
  .ocr-status.info{color:#5B3BE8;font-weight:600}
  .ocr-preview{display:none;align-items:center;gap:10px;margin-top:6px;padding:6px 9px;border-radius:10px;border:1px solid var(--line);background:var(--card);font-size:11px}
  .ocr-preview.show{display:inline-flex;flex-wrap:wrap}
  .ocr-preview img{width:54px;height:40px;object-fit:cover;border-radius:7px;border:1px solid var(--line)}
  .ocr-preview a{color:var(--violet);font-weight:700;text-decoration:none}
  .ocr-preview a:hover{text-decoration:underline}
  .chip{white-space:nowrap}
  .temp-wrap{display:flex;gap:5px;align-items:center}
  .temp-wrap input{flex:1;min-width:0}
  .sign-btn{flex:none;height:34px;min-width:34px;padding:0 8px;border-radius:9px;border:1px solid var(--line);background:var(--bg);color:var(--ink);font:inherit;font-size:13px;font-weight:800;cursor:pointer}
  .sign-btn:hover{border-color:#7B4DFF;color:#5B3BE8}
  /* Cegah input date/time meluber ke kanan di iOS Safari */
  .field input[type="date"],.field input[type="time"]{width:100%;max-width:100%;min-width:0;box-sizing:border-box;-webkit-appearance:none;appearance:none}
  .foto-thumb{width:46px;height:36px;object-fit:cover;border-radius:7px;border:1px solid var(--line);vertical-align:middle}
  .truck-box{border:1px solid var(--line);border-radius:14px;padding:12px;background:var(--bg)}
  .slot-row{display:flex;align-items:center;justify-content:space-between;gap:8px;padding:7px 10px;border-radius:10px;background:var(--card);border:1px solid var(--line);margin-top:6px;font-size:11.8px}
  details.acc{border:1px solid var(--line);border-radius:12px;padding:9px 12px;margin-top:10px;background:var(--bg)}
  details.acc summary{cursor:pointer;font-weight:700;font-size:12px;color:var(--ink)}
  [data-theme="dark"] .ocr-btn{background:#241C3F;color:#C4B5FD;border-color:#7B4DFF}
</style>

<div class="page-top">
  <div>
    <h1>HACCP &amp; Pemantauan Suhu</h1>
    <p>Keamanan pangan SPPG · Golden Hour, Pilot Project Suhu BGN, SOP Sept 2026 &amp; Rencana HACCP 12 Langkah</p>
  </div>
  <div class="actions">
    <a class="btn ghost sm" href="/export/penerimaan-bahan.pdf"><i class="fa-solid fa-truck-ramp-box"></i> PDF Penerimaan M1</a>
    <a class="btn ghost sm" href="/export/suhu-harian.pdf?tanggal={{ $tanggal }}&foto=1"><i class="fa-solid fa-file-pdf"></i> PDF Suhu Harian</a>
    <a class="btn ghost sm" href="/export/suhu-ruang.pdf"><i class="fa-solid fa-snowflake"></i> PDF Suhu Ruang</a>
    @if(\App\Services\Plan::allows('laporan_bgn_resmi'))
      <a class="btn sm" href="/export/rencana-haccp.pdf"><i class="fa-solid fa-file-contract"></i> PDF Rencana HACCP</a>
    @endif
  </div>
</div>

<nav class="haccp-tabs" aria-label="Modul HACCP dan Suhu">
  @foreach($tabLinks as $k => $info)
    <a class="{{ $tab === $k ? 'on' : '' }}" href="/haccp?tab={{ $k }}{{ $k === 'suhu' ? '&tanggal='.$tanggal : '' }}">
      <i class="fa-solid {{ $info['ico'] }}"></i> {{ $info['lbl'] }}
    </a>
  @endforeach
</nav>

@if($deviasi)
  <div class="alert bad">⚠ {{ $deviasi }} deviasi HACCP belum ditutup. Lengkapi tindakan korektif di tab Checklist sebelum layanan berikutnya.</div>
@endif

@if($tab === 'checklist')
  @include('haccp._tab_checklist')
@elseif($tab === 'penerimaan')
  @include('haccp._tab_penerimaan')
@elseif($tab === 'golden')
  @include('haccp._tab_golden')
@elseif($tab === 'suhu')
  @include('haccp._tab_suhu')
@elseif($tab === 'ruang')
  @include('haccp._tab_ruang')
@elseif($tab === 'kalibrasi')
  @include('haccp._tab_kalibrasi')
@elseif($tab === 'organoleptik')
  @include('haccp._tab_organoleptik')
@elseif($tab === 'rencana')
  @include('haccp._tab_rencana')
@endif

@if(in_array($tab, ['penerimaan', 'suhu', 'ruang', 'kalibrasi', 'organoleptik'], true))
  <script src="/js/suhu-ocr.js?v=3" defer></script>
@endif

@endsection
