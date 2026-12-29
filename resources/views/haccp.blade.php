@extends('layouts.shell')
@section('title','HACCP & Suhu')
@section('content')
@php
  $boleh = fn (string $fitur) => \App\Services\Akses::boleh($fitur);
  $bolehRencana = in_array(\App\Services\Akses::peran(), ['admin', 'gizi', 'pengawas'], true);
  $tab = $tab ?? 'checklist';
  $tanggal = $tanggal ?? now()->toDateString();
  $tabLinks = [
    'checklist' => ['ico' => 'fa-shield-halved', 'lbl' => 'Checklist & SLHS'],
    'golden'    => ['ico' => 'fa-clock',         'lbl' => 'Golden Hour & FIFO'],
    'suhu'      => ['ico' => 'fa-temperature-high','lbl' => 'Suhu Makanan (4 Tahap)'],
    'ruang'     => ['ico' => 'fa-snowflake',     'lbl' => 'Suhu Ruang & Freezer'],
    'kalibrasi' => ['ico' => 'fa-vial-circle-check','lbl' => 'Kalibrasi & Organoleptik'],
    'rencana'   => ['ico' => 'fa-file-contract', 'lbl' => 'Rencana HACCP (12 Langkah)'],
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
    <a class="btn ghost sm" href="/export/suhu-harian.pdf?tanggal={{ $tanggal }}&foto=1"><i class="fa-solid fa-file-pdf"></i> PDF Suhu Harian</a>
    <a class="btn ghost sm" href="/export/suhu-ruang.pdf"><i class="fa-solid fa-snowflake"></i> PDF Suhu Ruang</a>
    <a class="btn sm" href="/export/rencana-haccp.pdf"><i class="fa-solid fa-file-contract"></i> PDF Rencana HACCP</a>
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
  @php
    $aman = $logs->where('status','aman')->count();
    $total = max($logs->count(),1);
    $rentangAktif = $rentang ?? 'hari';
    $judulRentang = ['hari' => 'Checklist hari ini', '14' => 'Checklist 14 hari terakhir', '30' => 'Checklist 30 hari terakhir', 'semua' => 'Seluruh riwayat checklist'][$rentangAktif] ?? 'Checklist';
  @endphp

  <div class="kpis">
    <div class="kpi" style="--tint:var(--lilac);--accent:var(--violet)"><div class="top"><span class="lbl">Titik kontrol</span></div><div class="val">{{ $logs->count() }}</div><div class="meta">suhu, waktu, kebersihan</div></div>
    <div class="kpi" style="--tint:var(--mint);--accent:var(--emerald)"><div class="top"><span class="lbl">Sesuai batas</span></div><div class="val">{{ $aman }}</div><div class="meta">{{ $logs->count() ? round($aman / $total * 100) : 0 }}% checklist</div></div>
    <div class="kpi" style="--tint:var(--rosebg);--accent:var(--rose)"><div class="top"><span class="lbl">Deviasi terbuka</span></div><div class="val">{{ $deviasi }}</div><div class="meta">perlu tindakan korektif</div></div>
    <div class="kpi" style="--tint:var(--skybg);--accent:var(--sky)"><div class="top"><span class="lbl">Suhu masak terakhir</span></div><div class="val">{{ $suhuMasak ?? '—' }}</div><div class="meta">batas CCP 3 minimal ≥ 75 °C</div></div>
  </div>

  @if(!empty($modeBaru) && !empty($slhs))
    <div class="card" style="margin-bottom:14px;border-left:4px solid {{ $slhs['cls'] === 'green' ? '#12B981' : ($slhs['cls'] === 'red' ? '#FF5C6C' : '#FFB020') }}">
      <div class="card-head" style="margin-bottom:6px">
        <div>
          <h3>Kepatuhan SLHS &amp; Lingkungan SPPG (Aturan BGN 2026)</h3>
          <div class="sub">Sertifikat Laik Higiene Sanitasi wajib aktif · standar air bersih memasak, IPAL, &amp; pengelolaan limbah/sisa pangan</div>
        </div>
        <div class="right">
          <span class="chip {{ $slhs['cls'] }}">{{ $slhs['label'] }}</span>
          @if(\App\Services\Akses::boleh('pengaturan.lihat'))<a class="link" href="/pengaturan">Perbarui →</a>@endif
        </div>
      </div>
      <div class="footnote" style="margin-top:0">
        Nomor SLHS: <b>{{ $slhs['nomor'] ?: 'belum diisi' }}</b> · Berlaku sampai: <b>{{ $slhs['berlaku'] ? \Illuminate\Support\Carbon::parse($slhs['berlaku'])->translatedFormat('j F Y') : '—' }}</b>.
      </div>
    </div>
  @endif

  <div class="card">
    <div class="card-head">
      <div><h3>{{ $judulRentang }}</h3><div class="sub">Diisi petugas dapur · diverifikasi pengawas HACCP</div></div>
      <div class="right" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
        <div class="seg">
          <a class="{{ $rentangAktif === 'hari' ? 'on' : '' }}" href="/haccp?tab=checklist&rentang=hari">Hari ini</a>
          <a class="{{ $rentangAktif === '14' ? 'on' : '' }}" href="/haccp?tab=checklist&rentang=14">14 hari</a>
          <a class="{{ $rentangAktif === '30' ? 'on' : '' }}" href="/haccp?tab=checklist&rentang=30">30 hari</a>
          <a class="{{ $rentangAktif === 'semua' ? 'on' : '' }}" href="/haccp?tab=checklist&rentang=semua">Riwayat</a>
        </div>
        <a class="btn ghost sm" href="/export/haccp.pdf?rentang={{ $rentangAktif }}">Checklist PDF</a>
      </div>
    </div>
    <div class="table-wrap"><table class="tbl-compact">
      <thead><tr><th>Tanggal</th><th>Titik kontrol</th><th>Batas</th><th>Nilai</th><th>Status</th><th>Tindakan</th></tr></thead>
      <tbody>
        @forelse($logs as $l)
          <tr>
            <td style="white-space:nowrap">{{ \Illuminate\Support\Carbon::parse($l->tanggal)->translatedFormat('j M Y') }}</td>
            <td class="strong">{{ $l->titik_kontrol }}</td>
            <td>{{ $l->batas }}</td>
            <td>{{ $l->nilai }}</td>
            <td><span class="chip {{ $l->status === 'aman' ? 'green' : 'red' }}">{{ $l->status === 'aman' ? '✓ aman' : '× deviasi' }}</span></td>
            <td class="muted">{{ $l->tindakan ?: '—' }}</td>
          </tr>
        @empty
          <tr><td colspan="6" class="empty">Belum ada catatan HACCP pada rentang ini. <a class="link" href="/haccp?tab=checklist&rentang=semua">Lihat seluruh riwayat →</a></td></tr>
        @endforelse
      </tbody>
    </table></div>
  </div>

  @php $dev = $logs->where('status','deviasi'); @endphp
  @if($boleh('haccp.tulis'))
  <div class="grid g-2" id="form-haccp" style="margin-top:14px">
    <div class="card">
      <div class="card-head"><div><h3>Catat checklist</h3><div class="sub">Satu baris per titik kontrol · mendukung antrian offline</div></div></div>
      <form method="post" action="/haccp" data-offline>
        @csrf
        <input type="hidden" name="tanggal" value="{{ now()->toDateString() }}">
        <div class="formgrid" style="grid-template-columns:1fr 1fr">
          <label class="field">Titik kontrol<input name="titik_kontrol" value="{{ old('titik_kontrol') }}" placeholder="Suhu chiller" required></label>
          <label class="field">Batas<input name="batas" value="{{ old('batas') }}" placeholder="≤ 4 °C" required></label>
          <label class="field">Nilai<input name="nilai" value="{{ old('nilai') }}" placeholder="3,0 °C" required></label>
          <label class="field">Status
            <select name="status"><option value="aman" @selected(old('status') === 'aman')>Aman</option><option value="deviasi" @selected(old('status') === 'deviasi')>Deviasi</option></select>
          </label>
        </div>
        <label class="field" style="margin-top:8px">Tindakan (wajib bila deviasi)<input name="tindakan" value="{{ old('tindakan') }}"></label>
        <div class="footnote" data-offline-note></div>
        <button class="btn" style="width:100%;justify-content:center;margin-top:12px">Simpan checklist</button>
      </form>
    </div>

    <div class="card">
      <div class="card-head"><div><h3>Tutup deviasi</h3><div class="sub">{{ $dev->count() }} deviasi terbuka</div></div></div>
      @forelse($dev as $d)
        <div style="border-top:1px solid var(--line-2);padding-top:10px;margin-top:10px">
          <b style="font-size:12px">{{ $d->titik_kontrol }}</b> <span class="muted">· {{ $d->nilai }} · {{ \Illuminate\Support\Carbon::parse($d->tanggal)->translatedFormat('j M') }}</span>
          <form method="post" action="/haccp/{{ $d->id }}/tutup" style="display:flex;gap:8px;margin-top:8px">
            @csrf
            <input name="tindakan" placeholder="Tindakan korektif" style="flex:1;border:1px solid var(--line);border-radius:10px;padding:7px 9px;font:inherit;font-size:11.8px" required>
            <button class="btn sm">Tutup</button>
          </form>
        </div>
      @empty
        <div class="empty">Tidak ada deviasi terbuka.</div>
      @endforelse
    </div>
  </div>
  @endif

@elseif($tab === 'golden')
  @include('haccp._tab_golden')
@elseif($tab === 'suhu')
  @include('haccp._tab_suhu')
@elseif($tab === 'ruang')
  @include('haccp._tab_ruang')
@elseif($tab === 'kalibrasi')
  @include('haccp._tab_kalibrasi')
@elseif($tab === 'rencana')
  @include('haccp._tab_rencana')
@endif

@if(in_array($tab, ['suhu', 'ruang'], true))
  <script src="/js/suhu-ocr.js?v=2" defer></script>
@endif

@endsection
