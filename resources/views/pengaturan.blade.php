@extends('layouts.shell')
@section('title','Pengaturan')
@section('content')

<div class="page-top">
  <div><h1>Pengaturan</h1><p>Mode regulasi BGN · identitas SPPG · logo · ambang perhitungan · lokasi</p></div>
  <div class="actions">
    <span class="chip violet">{{ \App\Services\Plan::label() }}</span>
    <span class="chip {{ ($regulasi['mode_regulasi'] ?? 'baru_2026') === 'baru_2026' ? 'green' : 'orange' }}">
      {{ ($regulasi['mode_regulasi'] ?? 'baru_2026') === 'baru_2026' ? 'Mode: Peraturan Baru BGN 2026' : 'Mode: Standar Lama' }}
    </span>
  </div>
</div>

@php
  $isAdmin = (auth()->user()->peran ?? '') === 'admin';
  $bolehToggleRegulasi = \App\Services\Plan::allows('regulasi_toggle');
  $reg = $regulasi ?? \App\Services\Regulasi::config();
  $slhsInfo = $slhs ?? \App\Services\Regulasi::statusSlhs();
@endphp

<div class="card" style="margin-bottom:14px;border-left:4px solid {{ $reg['mode_regulasi'] === 'baru_2026' ? '#12B981' : '#FFB020' }}">
  <div class="card-head">
    <div>
      <h3>Mode Regulasi BGN (Khusus Admin)</h3>
      <div class="sub">Pilih menggunakan fitur Peraturan Baru BGN 2026 (Perban 5/2026, Perban 13/2026, SK 401.1/2025) atau tetap memakai fitur Mode Lama</div>
    </div>
    <div class="right">
      <span class="chip {{ $slhsInfo['cls'] }}">{{ $slhsInfo['label'] }}</span>
    </div>
  </div>

  @if($isAdmin && $bolehToggleRegulasi)
    <form method="post" action="/pengaturan/regulasi">
      @csrf
      <div class="grid g-2" style="margin-bottom:12px">
        <label class="mode-card {{ $reg['mode_regulasi'] === 'baru_2026' ? 'on' : '' }}">
          <input type="radio" name="mode_regulasi" value="baru_2026" @checked($reg['mode_regulasi'] === 'baru_2026')>
          <div>
            <b>Peraturan Baru BGN 2026 (Direkomendasikan)</b>
            <small>Pagu bahan 2 tingkat (Rp 8.000 / Rp 10.000), plafon operasional Rp 3.000, insentif Rp 2.000, cek GGL Perban 5/2026, jadwal 3B 2×/minggu, pantauan SLHS, serta format laporan terbaru (Laporan Harian SPPG, BAST, SPJ 3 komponen, Lampiran XVI).</small>
          </div>
        </label>
        <label class="mode-card {{ $reg['mode_regulasi'] === 'lama' ? 'on' : '' }}">
          <input type="radio" name="mode_regulasi" value="lama" @checked($reg['mode_regulasi'] === 'lama')>
          <div>
            <b>Mode Lama (Standar Awal)</b>
            <small>Pagu bahan tunggal Rp 10.000/porsi untuk seluruh kategori, tanpa plafon operasional/insentif 2026, tanpa panel GGL/SLHS, dan menggunakan format laporan ringkas awal.</small>
          </div>
        </label>
      </div>

      <div class="formgrid">
        <label class="field">ID SPPG (BGN)<input name="sppg_id" value="{{ $reg['sppg_id'] }}" placeholder="mis. SPPG-6372-001"></label>
        <label class="field">Pagu bahan kecil (Balita/PAUD/SD 1–3)<input type="number" name="pagu_kecil" value="{{ $reg['pagu_kecil'] }}" min="1000" required></label>
        <label class="field">Pagu bahan besar (SD 4–6/SMP/SMA/3B)<input type="number" name="pagu_besar" value="{{ $reg['pagu_besar'] }}" min="1000" required></label>
        <label class="field">Plafon operasional / porsi (Rp)<input type="number" name="pagu_operasional" value="{{ $reg['pagu_operasional'] }}" min="0" required></label>
        <label class="field">Insentif fasilitas / porsi (Rp)<input type="number" name="pagu_insentif" value="{{ $reg['pagu_insentif'] }}" min="0" required></label>
        <label class="field">Jadwal distribusi 3B (2×/minggu)<input name="jadwal_3b" value="{{ $reg['jadwal_3b'] }}" placeholder="Senin & Kamis"></label>
        <label class="field">Batas lemak GGL (% energi)<input type="number" name="batas_lemak_max" value="{{ $reg['batas_lemak_max'] }}" min="10" max="60" required></label>
        <label class="field">Batas natrium umum GGL (mg/porsi)<input type="number" name="batas_natrium_umum" value="{{ $reg['batas_natrium_umum'] }}" min="200" max="3000" required></label>
        <label class="field" id="slhs" style="scroll-margin-top:24px">Nomor SLHS<input name="slhs_nomor" value="{{ $reg['slhs_nomor'] }}" placeholder="mis. SLHS/2026/001"></label>
        <label class="field">Masa berlaku SLHS<input type="date" name="slhs_berlaku" value="{{ $reg['slhs_berlaku'] }}"></label>
        <label class="field">Nama Kepala SPPG (TTD Laporan)<input name="kepala_sppg_nama" value="{{ $reg['kepala_sppg_nama'] }}" placeholder="Nama Kepala SPPG"></label>
        <label class="field">Nama Ahli Gizi / Pengawas Gizi<input name="ahli_gizi_nama" value="{{ $reg['ahli_gizi_nama'] }}" placeholder="Nama Ahli Gizi"></label>
        <label class="field">Nama Akuntan / Pengawas Keuangan<input name="akuntan_nama" value="{{ $reg['akuntan_nama'] }}" placeholder="Nama Akuntan SPPG"></label>
      </div>
      <div style="display:flex;align-items:center;gap:10px;margin-top:12px;flex-wrap:wrap">
        <button class="btn" type="submit"><i class="fa-solid fa-sliders"></i> Simpan Mode Regulasi</button>
        <span class="muted" style="font-size:11.2px">Perubahan langsung diterapkan ke Beranda, Kebutuhan Bahan, Komposisi, HACCP, dan seluruh format Laporan.</span>
      </div>
    </form>
  @elseif($isAdmin && ! $bolehToggleRegulasi)
    <div class="alert info" style="margin-bottom:0">
      Mode aktif saat ini: <b>{{ $reg['mode_regulasi'] === 'baru_2026' ? 'Peraturan Baru BGN 2026' : 'Mode Lama (Standar Awal)' }}</b>.
      Saklar beralih Mode Regulasi BGN 2026 / Lama &amp; penyesuaian parameter Banper tersedia pada paket <b>Langganan SPPG Pro</b> atau <b>Yayasan / Custom Domain</b>.
    </div>
  @else
    <div class="alert info" style="margin-bottom:0">
      Mode aktif saat ini: <b>{{ $reg['mode_regulasi'] === 'baru_2026' ? 'Peraturan Baru BGN 2026' : 'Mode Lama (Standar Awal)' }}</b>.
      Hanya <b>Admin SPPG</b> yang dapat mengganti mode regulasi dan parameter BGN.
    </div>
  @endif
</div>

<div class="grid g-2">
  <form method="post" action="/pengaturan">
    @csrf
    <div class="card">
      <div class="card-head"><div><h3>Kop surat</h3><div class="sub">Dipakai pada surat, berita acara, PO, laporan</div></div></div>
      <div class="formgrid" style="grid-template-columns:1fr 1fr">
        <label class="field">Nama SPPG<input name="sppg_nama" value="{{ $settings['sppg_nama'] ?? '' }}"></label>
        <label class="field">Nama yayasan<input name="sppg_yayasan" value="{{ $settings['sppg_yayasan'] ?? '' }}"></label>
        <label class="field">Telepon<input name="sppg_telepon" value="{{ $settings['sppg_telepon'] ?? '' }}"></label>
        <label class="field">Email<input name="sppg_email" value="{{ $settings['sppg_email'] ?? '' }}"></label>
        <label class="field" style="grid-column:span 2">Alamat<input name="sppg_alamat" value="{{ $settings['sppg_alamat'] ?? '' }}"></label>
      </div>
    </div>

    <div class="card" style="margin-top:14px">
      <div class="card-head"><div><h3>Ambang perhitungan</h3><div class="sub">Berlaku semua kategori</div></div></div>
      <div class="formgrid" style="grid-template-columns:1fr 1fr">
        <label class="field">Target capaian (% AKG)<input type="number" name="target_persen" value="{{ $settings['target_persen'] ?? 30 }}"></label>
        <label class="field">Buffer belanja (%)<input type="number" name="buffer_belanja" value="{{ $settings['buffer_belanja'] ?? 10 }}"></label>
        <label class="field">Batas natrium preeklampsia (mg)<input type="number" name="natrium_max" value="{{ $settings['natrium_max'] ?? 600 }}"></label>
      </div>
      <button class="btn" style="margin-top:12px">Simpan pengaturan</button>
    </div>
  </form>

  <div>
    <div class="card">
      <div class="card-head"><div><h3>Logo SPPG</h3><div class="sub">Tampil di sidebar dan halaman login</div></div></div>
      <div style="display:flex;align-items:center;gap:14px">
        @if(!empty($settings['logo']))
          <img src="{{ Storage::url($settings['logo']) }}" alt="Logo" style="width:64px;height:64px;border-radius:16px;object-fit:cover;border:1px solid var(--line)">
        @else
          <div style="width:64px;height:64px;border-radius:16px;background:linear-gradient(135deg,#8B5CFF,#4F46E5);color:#fff;display:flex;align-items:center;justify-content:center;font-size:24px;font-weight:800">M</div>
        @endif
        <div class="muted" style="font-size:11.5px">PNG/JPG, maksimal 2 MB. Disarankan rasio 1:1.</div>
      </div>
      <form method="post" action="/pengaturan/logo" enctype="multipart/form-data" style="margin-top:12px">
        @csrf
        <input type="file" name="logo" accept="image/*" required style="font-size:11.5px">
        <button class="btn" style="margin-top:10px">Unggah logo</button>
      </form>
    </div>

    <div class="card" style="margin-top:14px">
      <div class="card-head">
        <div><h3>Lokasi (Sekolah &amp; Posyandu)</h3><div class="sub">Pagu harian per lokasi</div></div>
        <div class="right"><a class="link" href="/master-penerima#form-lokasi">Kelola →</a></div>
      </div>
      <div class="table-wrap"><table>
        <thead><tr><th>Lokasi</th><th>Jenis</th><th class="num">Pagu/hari</th></tr></thead>
        <tbody>
          @forelse($lokasi as $l)
            <tr><td>{{ $l->nama }}</td><td><span class="chip {{ $l->jenis === 'sekolah' ? 'violet' : 'sky' }}">{{ $l->jenis }}</span></td><td class="num">Rp {{ number_format($l->pagu_harian, 0, ',', '.') }}</td></tr>
          @empty
            <tr><td colspan="3" class="empty">Belum ada Sekolah/Posyandu. <a class="link" href="/master-penerima#form-lokasi">Tambah di Master Penerima →</a></td></tr>
          @endforelse
        </tbody>
      </table></div>
    </div>
  </div>
</div>

<div class="card" style="margin-top:14px">
  <div class="card-head">
    <div><h3>Pola siklus menu</h3><div class="sub">Menentukan keluarga siklus dan panjang hari yang dipakai seluruh perhitungan</div></div>
    <div class="right"><span class="chip violet">Aktif: {{ $pola }} · {{ $panjang }} hari</span></div>
  </div>
  @if(\App\Services\Akses::boleh('menu.tulis'))
  <form method="post" action="/pengaturan/siklus">
    @csrf
    <div class="formgrid" style="grid-template-columns:1fr 1fr">
      <label class="field">Pola siklus
        <select name="pola_siklus" id="pola-sel">
          <option value="5/10" {{ $pola === '5/10' ? 'selected' : '' }}>5/10 — 5 hari pelayanan/minggu (rekomendasi)</option>
          <option value="6/12" {{ $pola === '6/12' ? 'selected' : '' }}>6/12 — pola lama 6 hari pelayanan</option>
        </select>
      </label>
      <label class="field">Panjang siklus aktif
        <select name="panjang_siklus" id="panjang-sel">
          @foreach([5, 10, 6, 12] as $o)
            <option value="{{ $o }}" data-pola="{{ in_array($o, [5, 10], true) ? '5/10' : '6/12' }}" {{ $panjang === $o ? 'selected' : '' }}>{{ $o }} hari{{ $o === 5 || $o === 6 ? ' (mingguan)' : ' (dua mingguan)' }}</option>
          @endforeach
        </select>
      </label>
    </div>
    <div class="footnote" style="margin-top:8px">
      Pola 5/10 selaras dengan 5 hari pelayanan efektif per minggu (Peraturan BGN 13/2026). Pola 6/12 dipertahankan untuk dapur dengan 6 hari pelayanan; menu hari ke-6/12 akan bergeser bila hanya 5 hari pelayanan.
      Siklus aktif sekarang: <b>{{ $siklusAktif->nama }}</b>.
    </div>
    <button class="btn" style="margin-top:12px">Simpan pola siklus</button>
  </form>
  @else
    <div class="footnote" style="margin-top:4px">
      Siklus aktif sekarang: <b>{{ $siklusAktif->nama }}</b> (pola <b>{{ $pola }}</b> · {{ $panjang }} hari). Perubahan pola siklus &amp; penyusunan menu merupakan wewenang <b>Ahli Gizi</b>.
    </div>
  @endif
</div>

<div class="card" style="margin-top:14px">
  <div class="card-head"><div><h3>Kategori &amp; target</h3><div class="sub">{{ $kategori->count() }} kategori · dikelola Ahli Gizi</div></div>@if(\App\Services\Akses::boleh('gizi.tulis'))<div class="right"><a class="link" href="/master-kategori">Buka →</a></div>@endif</div>
  <div class="table-wrap"><table>
    <thead><tr><th>Kategori</th><th class="num">AKG energi</th><th class="num">AKG protein</th><th class="num">Target energi</th><th class="num">Target protein</th></tr></thead>
    <tbody>
      @foreach($kategori as $k)
        <tr>
          <td>{{ $k->nama }}</td>
          <td class="num">{{ number_format($k->akg_energi, 0, ',', '.') }}</td>
          <td class="num">{{ number_format($k->akg_protein, 1, ',', '.') }}</td>
          <td class="num">{{ $k->target_energi ? number_format($k->target_energi, 0, ',', '.') : round($k->akg_energi * (($settings['target_persen'] ?? 30) / 100)) }}</td>
          <td class="num">{{ $k->target_protein ? number_format($k->target_protein, 1, ',', '.') : number_format($k->akg_protein * (($settings['target_persen'] ?? 30) / 100), 1, ',', '.') }}</td>
        </tr>
      @endforeach
    </tbody>
  </table></div>
</div>

@if($isAdmin)
<div class="card" style="margin-top:14px" id="backup-db">
  <div class="card-head">
    <div>
      <h3>Backup Database Harian (Khusus Admin)</h3>
      <div class="sub">Cadangan otomatis setiap pukul 02:00 WITA terkompresi (.sql.gz, retensi 14 berkas) · tersedia pada paket SPPG Pro &amp; Custom</div>
    </div>
    <div class="right">
      @if(! \App\Services\Demo::enabled() && \App\Services\Plan::allows('backup_harian'))
        <form method="post" action="/pengaturan/backup" style="margin:0">
          @csrf
          <button class="btn sm" type="submit"><i class="fa-solid fa-database"></i> Buat Backup Sekarang</button>
        </form>
      @elseif(\App\Services\Demo::enabled())
        <span class="chip sky">Nonaktif di Mode Demo</span>
      @else
        <span class="chip orange">Paket SPPG Pro / Custom</span>
      @endif
    </div>
  </div>
  @if(\App\Services\Demo::enabled())
    <div class="alert info" style="margin-bottom:0">Fitur buat &amp; unduh backup database hanya aktif pada instalasi produksi SPPG (<code>APP_DEMO=false</code>).</div>
  @elseif(! \App\Services\Plan::allows('backup_harian'))
    <div class="alert info" style="margin-bottom:0">Backup database harian otomatis &amp; unduh cadangan `.sql.gz` tersedia pada paket <b>Langganan SPPG Pro</b> atau <b>Yayasan / Custom Domain</b>.</div>
  @else
    <div class="table-wrap"><table class="tbl-compact">
      <thead><tr><th>Nama Berkas</th><th>Waktu Dibuat</th><th class="num">Ukuran</th><th>Aksi</th></tr></thead>
      <tbody>
        @forelse(($backups ?? []) as $bk)
          <tr>
            <td class="strong">{{ $bk['name'] }}</td>
            <td>{{ \Illuminate\Support\Carbon::createFromTimestamp($bk['mtime'])->translatedFormat('j M Y H:i') }}</td>
            <td class="num">{{ max(1, (int) round($bk['size'] / 1024)) }} KB</td>
            <td><a class="btn ghost sm" href="{{ route('pengaturan.backup.download', $bk['name']) }}"><i class="fa-solid fa-download"></i> Unduh .sql.gz</a></td>
          </tr>
        @empty
          <tr><td colspan="4" class="empty">Belum ada berkas backup. Klik "Buat Backup Sekarang" atau aktifkan cron scheduler harian.</td></tr>
        @endforelse
      </tbody>
    </table></div>
  @endif
</div>
@endif


<script>
(() => {
  const pola = document.getElementById('pola-sel');
  const panjang = document.getElementById('panjang-sel');
  if (!pola || !panjang) return;
  const sync = () => {
    const p = pola.value;
    let first = null;
    [...panjang.options].forEach(o => {
      const cocok = o.dataset.pola === p;
      o.hidden = !cocok;
      o.disabled = !cocok;
      if (cocok && !first) first = o;
    });
    if (panjang.selectedOptions[0]?.disabled && first) panjang.value = first.value;
  };
  pola.addEventListener('change', sync);
  sync();
})();
</script>

@endsection
