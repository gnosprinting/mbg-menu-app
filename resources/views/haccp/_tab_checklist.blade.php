@php
  $boleh = fn (string $fitur) => \App\Services\Akses::boleh($fitur);
  $bolehTemplate = in_array(\App\Services\Akses::peran(), ['admin', 'gizi', 'pengawas'], true);
  $autoList = collect($autoChecklist ?? []);
  $savedCount = $autoList->where('saved', true)->count();
  $totalTpl = max($autoList->count(), 1);
  $amanAuto = $autoList->where('status', 'aman')->count();
  $dev = $openDeviasi ?? $logs->where('status', 'deviasi');
  $rentangAktif = $rentang ?? 'hari';
  $judulRentang = ['hari' => 'Riwayat hari ini', '14' => 'Riwayat 14 hari terakhir', '30' => 'Riwayat 30 hari terakhir', 'semua' => 'Seluruh riwayat checklist'][$rentangAktif] ?? 'Riwayat checklist';
@endphp

<style>
  .chk-toggle{display:inline-flex;gap:4px;white-space:nowrap}
  .chk-opt{display:inline-flex;align-items:center;gap:4px;padding:5px 9px;border-radius:8px;border:1px solid var(--line);background:var(--card);font-size:11.2px;font-weight:700;cursor:pointer;color:var(--ink-2);transition:.14s}
  .chk-opt input{display:none}
  .chk-opt.is-aman:has(input:checked){background:#DCFCE7;border-color:#10B981;color:#065F46}
  .chk-opt.is-dev:has(input:checked){background:#FEE2E2;border-color:#EF4444;color:#991B1B}
  .chk-inp{width:100%;min-width:130px;border:1px solid var(--line);border-radius:8px;padding:5px 8px;font:inherit;font-size:11.5px;background:var(--card);color:var(--ink)}
  .chk-row-dev td{background:rgba(254,226,226,.35)}
  [data-theme="dark"] .chk-opt.is-aman:has(input:checked){background:#0F2E25;border-color:#10B981;color:#6EE7B7}
  [data-theme="dark"] .chk-opt.is-dev:has(input:checked){background:#3A1520;border-color:#EF4444;color:#FCA5A5}
  [data-theme="dark"] .chk-row-dev td{background:rgba(127,29,29,.22)}
</style>

<div class="kpis">
  <div class="kpi" style="--tint:var(--lilac);--accent:var(--violet)"><div class="top"><span class="lbl">Checklist SOP</span></div><div class="val">{{ $savedCount }} / {{ $autoList->count() }}</div><div class="meta">tersimpan untuk {{ \Illuminate\Support\Carbon::parse($tanggal)->translatedFormat('j M') }}</div></div>
  <div class="kpi" style="--tint:var(--mint);--accent:var(--emerald)"><div class="top"><span class="lbl">Sesuai batas</span></div><div class="val">{{ $amanAuto }}</div><div class="meta">{{ round($amanAuto / $totalTpl * 100) }}% titik kontrol</div></div>
  <div class="kpi" style="--tint:var(--rosebg);--accent:var(--rose)"><div class="top"><span class="lbl">Deviasi terbuka</span></div><div class="val">{{ $deviasi }}</div><div class="meta">lintas tanggal · wajib ditutup</div></div>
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

{{-- Checklist Harian Otomatis SOP BGN 2026 --}}
<div class="card" style="margin-bottom:14px">
  <div class="card-head">
    <div>
      <h3>Checklist Harian Otomatis (Standar SOP BGN 2026)</h3>
      <div class="sub">12 titik baku CCP 1–6 &amp; PRP otomatis terisi · nilai suhu/kalibrasi/organoleptik tersinkron otomatis dari tab lain · cukup klik Sesuai/Deviasi lalu Simpan</div>
    </div>
    <div class="right" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
      <form method="get" action="/haccp" style="margin:0;display:flex;gap:6px;align-items:center">
        <input type="hidden" name="tab" value="checklist">
        <input type="date" name="tanggal" value="{{ $tanggal }}" onchange="this.form.submit()" aria-label="Tanggal checklist" style="border:1px solid var(--line);border-radius:9px;padding:5px 8px;font:inherit;font-size:11.8px">
      </form>
      <a class="btn ghost sm" href="/export/haccp.pdf?rentang={{ $rentangAktif }}"><i class="fa-solid fa-file-pdf"></i> Checklist PDF</a>
    </div>
  </div>

  <form method="post" action="/haccp/checklist-batch" id="chk-auto-form">
    @csrf
    <input type="hidden" name="tanggal" value="{{ $tanggal }}">
    <div class="table-wrap">
      <table class="tbl-compact">
        <thead>
          <tr>
            <th style="width:1%">Kode</th>
            <th>Titik Kontrol &amp; Standar SOP BGN</th>
            <th style="width:22%">Nilai / Hasil Aktual</th>
            <th style="width:1%">Status</th>
            <th style="width:22%">Catatan / Tindakan Korektif</th>
          </tr>
        </thead>
        <tbody>
          @forelse($autoList as $i => $row)
            <tr class="{{ $row['status'] === 'deviasi' ? 'chk-row-dev' : '' }}" data-chk-row>
              <td style="white-space:nowrap">
                <input type="hidden" name="items[{{ $i }}][template_id]" value="{{ $row['template_id'] }}">
                <span class="chip {{ str_starts_with($row['kode'], 'CCP') ? 'violet' : ($row['kode'] === 'PRP Ketat' ? 'orange' : 'sky') }}">{{ $row['kode'] }}</span>
              </td>
              <td>
                <b class="strong">{{ $row['titik_kontrol'] }}</b>
                @if($row['saved'])
                  <span class="chip green" style="margin-left:4px;font-size:9.8px;padding:1px 6px">Tersimpan</span>
                @elseif($row['auto_sumber_label'])
                  <span class="chip sky" style="margin-left:4px;font-size:9.8px;padding:1px 6px">{{ $row['auto_sumber_label'] }}</span>
                @endif
                <div class="muted" style="font-size:10.8px;line-height:1.4">{{ $row['batas'] }}</div>
              </td>
              <td>
                @if($boleh('haccp.tulis'))
                  <input class="chk-inp" name="items[{{ $i }}][nilai]" value="{{ $row['nilai'] }}" placeholder="Sesuai SOP">
                @else
                  <span>{{ $row['nilai'] }}</span>
                @endif
              </td>
              <td style="white-space:nowrap">
                @if($boleh('haccp.tulis'))
                  <div class="chk-toggle">
                    <label class="chk-opt is-aman">
                      <input type="radio" name="items[{{ $i }}][status]" value="aman" @checked($row['status'] !== 'deviasi')> ✓ Aman
                    </label>
                    <label class="chk-opt is-dev">
                      <input type="radio" name="items[{{ $i }}][status]" value="deviasi" @checked($row['status'] === 'deviasi')> × Deviasi
                    </label>
                  </div>
                @else
                  <span class="chip {{ $row['status'] === 'aman' ? 'green' : 'red' }}">{{ $row['status'] === 'aman' ? '✓ aman' : '× deviasi' }}</span>
                @endif
              </td>
              <td>
                @if($boleh('haccp.tulis'))
                  <input class="chk-inp" name="items[{{ $i }}][tindakan]" value="{{ $row['tindakan'] }}" placeholder="Isi tindakan jika deviasi...">
                @else
                  <span class="muted">{{ $row['tindakan'] ?: '—' }}</span>
                @endif
              </td>
            </tr>
          @empty
            <tr><td colspan="5" class="empty">Belum ada template checklist aktif. Aktifkan atau tambahkan template di bawah.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>

    @if($boleh('haccp.tulis') && $autoList->isNotEmpty())
      <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-top:12px">
        <div style="display:flex;gap:8px;flex-wrap:wrap">
          <button type="button" class="btn ghost sm" id="chk-all-aman"><i class="fa-solid fa-check-double"></i> Tandai Semua Aman</button>
          @if($bolehTemplate)
            <a class="btn ghost sm" href="#kelola-template" onclick="var d=document.getElementById('det-template');if(d)d.open=true;"><i class="fa-solid fa-sliders"></i> Edit Template SOP</a>
          @endif
        </div>
        <button type="submit" class="btn"><i class="fa-solid fa-floppy-disk"></i> Simpan Checklist {{ \Illuminate\Support\Carbon::parse($tanggal)->translatedFormat('j M Y') }}</button>
      </div>
    @endif
  </form>
</div>

{{-- Tutup Deviasi Terbuka (Lintas Tanggal — Khusus Admin, Ahli Gizi & Pengawas HACCP) --}}
@if(in_array(auth()->user()?->peran, ['admin', 'gizi', 'pengawas'], true))
<div class="card" style="margin-bottom:14px">
  <div class="card-head">
    <div><h3>Tutup Deviasi Terbuka</h3><div class="sub">{{ $dev->count() }} deviasi terbuka (lintas tanggal) · tutup dengan mencatat tindakan korektif</div></div>
    <span class="chip {{ $dev->count() ? 'red' : 'green' }}">{{ $dev->count() ? $dev->count().' perlu tindakan' : 'Semua aman' }}</span>
  </div>
  @forelse($dev as $d)
    <div style="border-top:1px solid var(--line-2);padding-top:10px;margin-top:10px">
      <b style="font-size:12px">{{ $d->titik_kontrol }}</b> <span class="muted">· {{ $d->nilai }} · {{ \Illuminate\Support\Carbon::parse($d->tanggal)->translatedFormat('j M Y') }}</span>
      <form method="post" action="/haccp/{{ $d->id }}/tutup" style="display:flex;gap:8px;margin-top:8px">
        @csrf
        <input name="tindakan" value="{{ $d->tindakan }}" placeholder="Tindakan korektif yang sudah dilakukan..." style="flex:1;border:1px solid var(--line);border-radius:10px;padding:7px 9px;font:inherit;font-size:11.8px" required>
        <button class="btn sm">Tutup Deviasi</button>
      </form>
    </div>
  @empty
    <div class="empty">Tidak ada deviasi terbuka. Deviasi akan otomatis muncul di sini bila ada checklist atau suhu di luar batas CCP.</div>
  @endforelse
</div>
@endif

{{-- Kelola / Custom Template Checklist SOP (Admin, Ahli Gizi, Pengawas) --}}
@if($bolehTemplate)
<details class="acc" id="det-template" style="margin-bottom:14px;background:var(--card)">
  <summary id="kelola-template"><i class="fa-solid fa-sliders"></i> Kelola &amp; Edit Template Checklist SOP ({{ ($allTemplates ?? collect())->count() }} item · Admin / Gizi / Pengawas)</summary>
  <div style="margin-top:12px">
    <div class="table-wrap">
      <table class="tbl-compact">
        <thead><tr><th style="width:62px">Urut</th><th style="width:100px">Kode</th><th>Titik Kontrol</th><th>Standar Batas SOP</th><th style="width:1%">Aksi</th></tr></thead>
        <tbody>
          @foreach(($allTemplates ?? collect()) as $t)
            <tr style="{{ $t->aktif ? '' : 'opacity:.55' }}">
              <td colspan="4" style="padding:4px 6px">
                <form method="post" action="/haccp/template/{{ $t->id }}" style="display:grid;grid-template-columns:54px 92px 1fr 1.4fr auto;gap:6px;align-items:center;margin:0">
                  @csrf
                  <input class="chk-inp" style="min-width:0" type="number" name="urutan" value="{{ $t->urutan }}" min="1" max="99" required>
                  <input class="chk-inp" style="min-width:0" name="kode" value="{{ $t->kode }}" required>
                  <input class="chk-inp" style="min-width:0" name="titik_kontrol" value="{{ $t->titik_kontrol }}" required>
                  <input class="chk-inp" style="min-width:0" name="batas" value="{{ $t->batas }}" required>
                  <button class="btn ghost sm" type="submit">Simpan</button>
                </form>
              </td>
              <td style="white-space:nowrap">
                <form method="post" action="/haccp/template/{{ $t->id }}/toggle" style="margin:0">
                  @csrf
                  <button class="btn {{ $t->aktif ? 'danger' : 'ghost' }} sm" type="submit">{{ $t->aktif ? 'Nonaktif' : 'Aktifkan' }}</button>
                </form>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>

    <form method="post" action="/haccp/template" style="margin-top:12px;border-top:1px solid var(--line-2);padding-top:12px">
      @csrf
      <b style="font-size:12px;display:block;margin-bottom:8px">+ Tambah Item Checklist Custom SPPG</b>
      <div class="formgrid" style="grid-template-columns:80px 110px 1fr 1.4fr">
        <label class="field">Urutan<input type="number" name="urutan" placeholder="13" min="1" max="99"></label>
        <label class="field">Kode<input name="kode" value="PRP" placeholder="PRP / CCP" required></label>
        <label class="field">Titik Kontrol<input name="titik_kontrol" placeholder="Mis. Cek Kebersihan Kendaraan Pengantar" required></label>
        <label class="field">Standar Batas<input name="batas" placeholder="Mis. Boks bersih, kering, bebas bau & bahan kimia (SOP #38)" required></label>
      </div>
      <button class="btn sm" type="submit" style="margin-top:10px">Tambah ke Template</button>
    </form>
  </div>
</details>
@endif

{{-- Riwayat Checklist Tersimpan --}}
<details class="acc" style="background:var(--card)">
  <summary><i class="fa-solid fa-clock-rotate-left"></i> {{ $judulRentang }} ({{ $logs->count() }} catatan tersimpan)</summary>
  <div style="margin-top:10px">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:8px">
      <div class="seg">
        <a class="{{ $rentangAktif === 'hari' ? 'on' : '' }}" href="/haccp?tab=checklist&tanggal={{ $tanggal }}&rentang=hari">Hari ini</a>
        <a class="{{ $rentangAktif === '14' ? 'on' : '' }}" href="/haccp?tab=checklist&tanggal={{ $tanggal }}&rentang=14">14 hari</a>
        <a class="{{ $rentangAktif === '30' ? 'on' : '' }}" href="/haccp?tab=checklist&tanggal={{ $tanggal }}&rentang=30">30 hari</a>
        <a class="{{ $rentangAktif === 'semua' ? 'on' : '' }}" href="/haccp?tab=checklist&tanggal={{ $tanggal }}&rentang=semua">Semua</a>
      </div>
      <a class="btn ghost sm" href="/export/haccp.pdf?rentang={{ $rentangAktif }}">Unduh Riwayat PDF</a>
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
          <tr><td colspan="6" class="empty">Belum ada riwayat checklist tersimpan pada rentang ini.</td></tr>
        @endforelse
      </tbody>
    </table></div>
  </div>
</details>

<script>
(function () {
  var allBtn = document.getElementById('chk-all-aman');
  if (allBtn) {
    allBtn.addEventListener('click', function () {
      document.querySelectorAll('#chk-auto-form input[type="radio"][value="aman"]').forEach(function (r) {
        r.checked = true;
        var tr = r.closest('tr');
        if (tr) tr.classList.remove('chk-row-dev');
      });
    });
  }
  document.querySelectorAll('#chk-auto-form input[type="radio"]').forEach(function (r) {
    r.addEventListener('change', function () {
      var tr = r.closest('tr');
      if (tr) tr.classList.toggle('chk-row-dev', r.value === 'deviasi' && r.checked);
    });
  });
})();
</script>
