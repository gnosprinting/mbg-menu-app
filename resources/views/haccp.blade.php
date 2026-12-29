@extends('layouts.shell')
@section('title','HACCP')
@section('content')
@php
  $boleh = fn (string $fitur) => \App\Services\Akses::boleh($fitur);
  $aman = $logs->where('status','aman')->count();
  $total = max($logs->count(),1);
  $rentangAktif = $rentang ?? 'hari';
  $judulRentang = ['hari' => 'Checklist hari ini', '14' => 'Checklist 14 hari terakhir', '30' => 'Checklist 30 hari terakhir', 'semua' => 'Seluruh riwayat checklist'][$rentangAktif] ?? 'Checklist';
@endphp

<div class="page-top">
  <div><h1>HACCP</h1><p>Checklist titik kendali kritis · {{ now()->translatedFormat('l, j F Y') }}</p></div>
  <div class="actions">
    <div class="seg">
      <a class="{{ $rentangAktif === 'hari' ? 'on' : '' }}" href="/haccp?rentang=hari">Hari ini</a>
      <a class="{{ $rentangAktif === '14' ? 'on' : '' }}" href="/haccp?rentang=14">14 hari</a>
      <a class="{{ $rentangAktif === '30' ? 'on' : '' }}" href="/haccp?rentang=30">30 hari</a>
      <a class="{{ $rentangAktif === 'semua' ? 'on' : '' }}" href="/haccp?rentang=semua">Riwayat</a>
    </div>
    <a class="btn ghost" href="/export/haccp.pdf?rentang={{ $rentangAktif }}">PDF</a>
    @if($boleh('haccp.tulis'))<button class="btn" onclick="document.getElementById('form-haccp').scrollIntoView({behavior:'smooth'})">Isi checklist</button>@endif
  </div>
</div>

<div class="kpis">
  <div class="kpi" style="--tint:var(--lilac);--accent:var(--violet)"><div class="top"><span class="lbl">Titik kontrol</span></div><div class="val">{{ $logs->count() }}</div><div class="meta">suhu, waktu, kebersihan</div></div>
  <div class="kpi" style="--tint:var(--mint);--accent:var(--emerald)"><div class="top"><span class="lbl">Sesuai batas</span></div><div class="val">{{ $aman }}</div><div class="meta">{{ $logs->count() ? round($aman / $total * 100) : 0 }}% checklist</div></div>
  <div class="kpi" style="--tint:var(--rosebg);--accent:var(--rose)"><div class="top"><span class="lbl">Deviasi</span></div><div class="val">{{ $deviasi }}</div><div class="meta">perlu tindakan</div></div>
  <div class="kpi" style="--tint:var(--skybg);--accent:var(--sky)"><div class="top"><span class="lbl">Suhu masak</span></div><div class="val">{{ $suhuMasak ?? '—' }}</div><div class="meta">terakhir · batas minimal 70 °C</div></div>
</div>

@if($deviasi)
  <div class="alert bad">⚠ {{ $deviasi }} deviasi belum ditutup. Lengkapi tindakan korektif sebelum layanan berikutnya.</div>
@endif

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
      SPPG tanpa SLHS aktif berisiko penghentian sementara (suspend) dan penahanan pencairan dana operasional/insentif.
    </div>
  </div>
@endif

<div class="card">
  <div class="card-head"><div><h3>{{ $judulRentang }}</h3><div class="sub">Diisi petugas dapur · diverifikasi pengawas HACCP</div></div><div class="right"><span class="chip green">{{ $aman }} dari {{ $logs->count() }}</span></div></div>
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
        <tr><td colspan="6" class="empty">Belum ada catatan HACCP pada rentang ini. <a class="link" href="/haccp?rentang=semua">Lihat seluruh riwayat →</a></td></tr>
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

@endsection
