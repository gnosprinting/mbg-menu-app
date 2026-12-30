@php
  $boleh = fn (string $fitur) => \App\Services\Akses::boleh($fitur);
  $komponenHari = \App\Services\SuhuHaccp::komponenMenuHari($hariSiklus ?? 1);
  $tahapMap = [
    'masak' => ['kode' => 'I.a', 'judul' => 'Suhu Masakan Setelah Matang (CCP 3 · ≥ 75 °C)', 'rows' => $laporanHarian['masak']],
    'pendinginan' => ['kode' => 'I.b', 'judul' => 'Proses Pendinginan Makanan / Resting (CCP 4 · AC < 20 °C · ≤ 60 mnt)', 'rows' => $laporanHarian['pendinginan']],
    'pemorsian' => ['kode' => 'I.c', 'judul' => 'Pemorsian / Masuk Ompreng (CCP 5 · ≥ 60 °C / 63–65 °C)', 'rows' => $laporanHarian['pemorsian']],
  ];
@endphp

<form method="get" action="/haccp" class="toolbar">
  <input type="hidden" name="tab" value="suhu">
  <label style="display:flex;align-items:center;gap:6px;font-size:12px;font-weight:700">Tanggal:
    <input type="date" name="tanggal" value="{{ $tanggal }}" onchange="this.form.submit()">
  </label>
  <select name="hari" onchange="this.form.submit()" aria-label="Pilih hari siklus untuk prefill">
    @for($h = 1; $h <= $siklus->jumlah_hari; $h++)
      <option value="{{ $h }}" @selected(($hariSiklus ?? 1) == $h)>Prefill Siklus Hari {{ $h }}</option>
    @endfor
  </select>
  <div class="grow"></div>
  <a class="btn sm" href="/export/suhu-harian.pdf?tanggal={{ $tanggal }}&foto=1"><i class="fa-solid fa-file-pdf"></i> Cetak PDF Harian (+ Foto)</a>
  <a class="btn ghost sm" href="/export/suhu-harian.pdf?tanggal={{ $tanggal }}&foto=0"><i class="fa-solid fa-file-lines"></i> PDF Tanpa Foto</a>
</form>

@if($boleh('haccp.tulis'))
<div class="card" style="margin-bottom:14px">
  <div class="card-head">
    <div>
      <h3>Input Pemantauan Suhu Makanan (3 Titik / Ulangan + Kamera OCR)</h3>
      <div class="sub">Klik tombol komponen menu di bawah untuk isi cepat · foto termometer otomatis dikompresi &amp; dibaca OCR (fallback ketik manual jika offline)</div>
    </div>
  </div>

  @if(!empty($komponenHari))
    <div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:10px;align-items:center">
      <span class="muted" style="font-size:11.5px;font-weight:700">Isi cepat Hari {{ $hariSiklus ?? 1 }}:</span>
      @foreach($komponenHari as $km)
        <button type="button" class="btn ghost sm prefill-menu-btn"
          data-kat="{{ $km['kategori_menu'] }}" data-menu="{{ $km['nama_menu'] }}">
          + {{ $km['kategori_menu'] }}: {{ \Illuminate\Support\Str::limit($km['nama_menu'], 28) }}
        </button>
      @endforeach
    </div>
  @endif

  <form method="post" action="/haccp/suhu-makanan" enctype="multipart/form-data">
    @csrf
    <input type="hidden" name="tanggal" value="{{ $tanggal }}">

    <div class="formgrid" style="grid-template-columns:repeat(4,1fr)">
      <label class="field">Tahap (Pilot Project BGN)
        <select name="tahap" id="suhu-tahap" required>
          <option value="masak">I.a · Setelah Matang (≥ 75 °C)</option>
          <option value="pendinginan">I.b · Pendinginan / Resting (≤ 60 mnt)</option>
          <option value="pemorsian">I.c · Pemorsian / Ompreng (63–65 °C)</option>
        </select>
      </label>
      <label class="field">Kategori Menu
        <select name="kategori_menu" id="suhu-kat" required>
          <option value="Karbohidrat">Karbohidrat</option>
          <option value="Protein Hewani">Protein Hewani</option>
          <option value="Protein Nabati">Protein Nabati</option>
          <option value="Serat / Sayur">Serat / Sayur</option>
          <option value="Buah">Buah (tidak dimasak)</option>
        </select>
      </label>
      <label class="field">Nama Menu / Olahan
        <input name="nama_menu" id="suhu-nama" placeholder="Mis. Ayam semur kecap" required>
      </label>
      <label class="field">Kloter
        <input type="number" name="kloter" value="1" min="1" max="10">
      </label>
    </div>

    <div class="formgrid" style="grid-template-columns:repeat(4,1fr);margin-top:8px">
      <label class="field">Waktu Mulai<input type="time" name="waktu_mulai" value="{{ now()->format('H:i') }}"></label>
      <label class="field">Waktu Selesai<input type="time" name="waktu_selesai"></label>
      <label class="field">Suhu Ruang (°C · opsional)<div class="temp-wrap"><input type="text" inputmode="decimal" id="mkn-suhu-ruang" name="suhu_ruang" placeholder="AC < 20 / Porsi ≤ 30"><button type="button" class="sign-btn" data-toggle-sign="#mkn-suhu-ruang" title="Ubah tanda minus (−/+)">±</button></div></label>
      <label class="field">Catatan / Tindakan<input name="catatan" placeholder="Opsional (otomatis terisi evaluasi CCP)"></label>
    </div>

    {{-- Ulangan 1 (Selalu terbuka) --}}
    <div style="margin-top:12px;padding:12px;border:1px solid var(--line);border-radius:12px;background:var(--bg)">
      <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:8px">
        <b style="font-size:12.2px">Ulangan 1 · Ukur 3 Titik Berbeda</b>
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
          <span class="chip violet" id="u1-rata-badge">Rata-rata: — °C</span>
          <label class="ocr-btn">
            <i class="fa-solid fa-camera"></i> Scan / Foto Suhu (OCR)
            <input type="file" name="u1_foto" accept="image/*" capture="environment"
              data-ocr-target="#u1-t1" data-ocr-range="-50,150" data-ocr-status="#u1-ocr-status">
          </label>
        </div>
      </div>
      <div class="formgrid" style="grid-template-columns:repeat(4,1fr)">
        <label class="field">Waktu Cek<input type="time" name="u1_waktu" value="{{ now()->format('H:i') }}"></label>
        <label class="field">Titik 1 (°C)<div class="temp-wrap"><input type="text" inputmode="decimal" name="u1_t1" id="u1-t1" class="u1-pt" placeholder="92.5 atau -20.1" required><button type="button" class="sign-btn" data-toggle-sign="#u1-t1" title="Ubah tanda minus (−/+)">±</button></div></label>
        <label class="field">Titik 2 (°C)<div class="temp-wrap"><input type="text" inputmode="decimal" name="u1_t2" id="u1-t2" class="u1-pt" placeholder="93.0"><button type="button" class="sign-btn" data-toggle-sign="#u1-t2" title="Ubah tanda minus (−/+)">±</button></div></label>
        <label class="field">Titik 3 (°C)<div class="temp-wrap"><input type="text" inputmode="decimal" name="u1_t3" id="u1-t3" class="u1-pt" placeholder="92.2"><button type="button" class="sign-btn" data-toggle-sign="#u1-t3" title="Ubah tanda minus (−/+)">±</button></div></label>
      </div>
      <span class="ocr-status" id="u1-ocr-status"></span>
    </div>

    {{-- Ulangan 2 & 3 (Opsional / Collapsible) --}}
    <details class="acc">
      <summary>+ Tambah Ulangan 2 &amp; Ulangan 3 (Cek Berkala Tiap 10 Menit)</summary>
      <div style="margin-top:10px;display:grid;gap:10px">
        <div style="padding:10px;border:1px solid var(--line);border-radius:10px;background:var(--card)">
          <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:6px">
            <b style="font-size:11.8px">Ulangan 2</b>
            <label class="ocr-btn">
              <i class="fa-solid fa-camera"></i> Scan U2
              <input type="file" name="u2_foto" accept="image/*" capture="environment"
                data-ocr-target="#u2-t1" data-ocr-range="-50,150" data-ocr-status="#u2-ocr-status">
            </label>
          </div>
          <div class="formgrid" style="grid-template-columns:repeat(4,1fr)">
            <label class="field">Waktu<input type="time" name="u2_waktu"></label>
            <label class="field">Titik 1 (°C)<div class="temp-wrap"><input type="text" inputmode="decimal" name="u2_t1" id="u2-t1"><button type="button" class="sign-btn" data-toggle-sign="#u2-t1" title="Ubah tanda minus (−/+)">±</button></div></label>
            <label class="field">Titik 2 (°C)<div class="temp-wrap"><input type="text" inputmode="decimal" name="u2_t2" id="u2-t2"><button type="button" class="sign-btn" data-toggle-sign="#u2-t2" title="Ubah tanda minus (−/+)">±</button></div></label>
            <label class="field">Titik 3 (°C)<div class="temp-wrap"><input type="text" inputmode="decimal" name="u2_t3" id="u2-t3"><button type="button" class="sign-btn" data-toggle-sign="#u2-t3" title="Ubah tanda minus (−/+)">±</button></div></label>
          </div>
          <span class="ocr-status" id="u2-ocr-status"></span>
        </div>

        <div style="padding:10px;border:1px solid var(--line);border-radius:10px;background:var(--card)">
          <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:6px">
            <b style="font-size:11.8px">Ulangan 3</b>
            <label class="ocr-btn">
              <i class="fa-solid fa-camera"></i> Scan U3
              <input type="file" name="u3_foto" accept="image/*" capture="environment"
                data-ocr-target="#u3-t1" data-ocr-range="-50,150" data-ocr-status="#u3-ocr-status">
            </label>
          </div>
          <div class="formgrid" style="grid-template-columns:repeat(4,1fr)">
            <label class="field">Waktu<input type="time" name="u3_waktu"></label>
            <label class="field">Titik 1 (°C)<div class="temp-wrap"><input type="text" inputmode="decimal" name="u3_t1" id="u3-t1"><button type="button" class="sign-btn" data-toggle-sign="#u3-t1" title="Ubah tanda minus (−/+)">±</button></div></label>
            <label class="field">Titik 2 (°C)<div class="temp-wrap"><input type="text" inputmode="decimal" name="u3_t2" id="u3-t2"><button type="button" class="sign-btn" data-toggle-sign="#u3-t2" title="Ubah tanda minus (−/+)">±</button></div></label>
            <label class="field">Titik 3 (°C)<div class="temp-wrap"><input type="text" inputmode="decimal" name="u3_t3" id="u3-t3"><button type="button" class="sign-btn" data-toggle-sign="#u3-t3" title="Ubah tanda minus (−/+)">±</button></div></label>
          </div>
          <span class="ocr-status" id="u3-ocr-status"></span>
        </div>
      </div>
    </details>

    <button class="btn" type="submit" style="margin-top:12px"><i class="fa-solid fa-floppy-disk"></i> Simpan Pemantauan Suhu</button>
  </form>
</div>
@endif

{{-- Tabel I.a, I.b, I.c --}}
@foreach($tahapMap as $kodeTahap => $grp)
  <div class="card" style="margin-bottom:14px">
    <div class="card-head">
      <div><h3>{{ $grp['kode'] }} · {{ $grp['judul'] }}</h3><div class="sub">{{ \Illuminate\Support\Carbon::parse($tanggal)->translatedFormat('l, j F Y') }}</div></div>
      <div class="right"><span class="chip violet">{{ $grp['rows']->count() }} menu</span></div>
    </div>
    <div class="table-wrap"><table class="tbl-compact">
      <thead>
        <tr>
          <th>Menu (Kategori)</th>
          <th>Ulangan 1 (3 Titik / Rata)</th>
          <th>Ulangan 2</th>
          <th>Ulangan 3</th>
          <th>Mulai–Selesai</th>
          <th>Foto</th>
          <th>Status CCP</th>
          @if($boleh('haccp.tulis'))<th></th>@endif
        </tr>
      </thead>
      <tbody>
        @forelse($grp['rows'] as $row)
          <tr>
            <td>
              <b class="strong">{{ $row->nama_menu }}</b>
              <div class="muted" style="font-size:10.8px">{{ $row->kategori_menu }} · Kloter {{ $row->kloter }} @if($row->suhu_ruang !== null) · Ruang {{ number_format((float)$row->suhu_ruang, 1, ',', '.') }} °C @endif</div>
            </td>
            <td>
              @if($row->u1_rata !== null)
                <b>{{ number_format((float)$row->u1_rata, 1, ',', '.') }} °C</b> <span class="muted">({{ $row->u1_waktu ?: '—' }})</span>
                <div class="muted" style="font-size:10.5px">T1: {{ $row->u1_t1 ?? '—' }} · T2: {{ $row->u1_t2 ?? '—' }} · T3: {{ $row->u1_t3 ?? '—' }}</div>
              @else — @endif
            </td>
            <td>
              @if($row->u2_rata !== null)
                <b>{{ number_format((float)$row->u2_rata, 1, ',', '.') }} °C</b> <span class="muted">({{ $row->u2_waktu ?: '—' }})</span>
              @else <span class="muted">—</span> @endif
            </td>
            <td>
              @if($row->u3_rata !== null)
                <b>{{ number_format((float)$row->u3_rata, 1, ',', '.') }} °C</b> <span class="muted">({{ $row->u3_waktu ?: '—' }})</span>
              @else <span class="muted">—</span> @endif
            </td>
            <td style="white-space:nowrap">
              {{ $row->waktu_mulai ?: '—' }} – {{ $row->waktu_selesai ?: '—' }}
              @if($row->durasi_menit !== null)<div class="muted" style="font-size:10.5px">{{ $row->durasi_menit }} menit</div>@endif
            </td>
            <td>
              @php $fotoUtama = $row->u1_foto ?: ($row->u2_foto ?: $row->u3_foto); @endphp
              @if($fotoUtama)
                <a href="{{ Storage::url($fotoUtama) }}" target="_blank" rel="noopener noreferrer"><img class="foto-thumb" src="{{ Storage::url($fotoUtama) }}" alt="Foto termometer"></a>
              @else <span class="muted">—</span> @endif
            </td>
            <td>
              <span class="chip {{ $row->status === 'aman' ? 'green' : ($row->status === 'deviasi' ? 'red' : 'orange') }}">{{ strtoupper($row->status) }}</span>
              <div class="muted" style="font-size:10.5px;max-width:200px">{{ $row->catatan }}</div>
            </td>
            @if($boleh('haccp.tulis'))
              <td>
                <form method="post" action="/haccp/suhu-makanan/{{ $row->id }}/hapus" style="margin:0" onsubmit="return confirm('Hapus catatan suhu ini?')">
                  @csrf
                  <input type="hidden" name="tanggal" value="{{ $tanggal }}">
                  <button class="icon-btn" style="width:28px;height:28px" title="Hapus"><i class="fa-solid fa-trash"></i></button>
                </form>
              </td>
            @endif
          </tr>
        @empty
          <tr><td colspan="8" class="empty">Belum ada catatan suhu {{ $grp['kode'] }} pada tanggal ini.</td></tr>
        @endforelse
      </tbody>
    </table></div>
  </div>
@endforeach

{{-- Tabel I.d Distribusi & Bagian II Kendala Lapangan --}}
<div class="grid g-2">
  <div class="card">
    <div class="card-head"><div><h3>I.d · Waktu Berangkat, Tiba &amp; Suhu di Sekolah</h3><div class="sub">Saat uji organoleptik oleh guru · target durasi antar ≤ 30 menit</div></div></div>
    <div class="table-wrap"><table class="tbl-compact">
      <thead><tr><th>Sekolah / KPM</th><th>Berangkat → Tiba</th><th>Suhu Tiba</th><th>Status</th></tr></thead>
      <tbody>
        @forelse($laporanHarian['distribusi'] as $d)
          <tr>
            <td class="strong">{{ $d->nama_sekolah }}</td>
            <td>{{ $d->waktu_berangkat ?: '—' }} → {{ $d->waktu_tiba ?: '—' }} @if($d->durasi_menit !== null)<span class="muted">({{ $d->durasi_menit }} mnt)</span>@endif</td>
            <td><b>{{ $d->suhu_tiba !== null ? number_format((float)$d->suhu_tiba, 1, ',', '.').' °C' : '—' }}</b></td>
            <td><span class="chip {{ $d->status === 'aman' ? 'green' : ($d->status === 'deviasi' ? 'red' : 'orange') }}">{{ strtoupper($d->status) }}</span></td>
          </tr>
        @empty
          <tr><td colspan="4" class="empty">Belum ada catatan keberangkatan/tiba sekolah.</td></tr>
        @endforelse
      </tbody>
    </table></div>

    @if($boleh('haccp.tulis'))
      <form method="post" action="/haccp/distribusi" enctype="multipart/form-data" style="margin-top:12px;border-top:1px solid var(--line-2);padding-top:12px">
        @csrf
        <input type="hidden" name="tanggal" value="{{ $tanggal }}">
        <div class="formgrid" style="grid-template-columns:1fr 1fr">
          <label class="field">Nama Sekolah / KPM<input name="nama_sekolah" list="list-lokasi-dist" placeholder="SDN 1 ..." required></label>
          <datalist id="list-lokasi-dist">@foreach($lokasiList as $l)<option value="{{ $l->nama }}">@endforeach</datalist>
          <label class="field">Suhu Saat Tiba (°C)
            <div class="temp-wrap">
              <input type="text" inputmode="decimal" name="suhu_tiba" id="dist-suhu" placeholder="60.5">
              <button type="button" class="sign-btn" data-toggle-sign="#dist-suhu" title="Ubah tanda minus (−/+)">±</button>
            </div>
          </label>
          <label class="field">Berangkat SPPG<input type="time" name="waktu_berangkat"></label>
          <label class="field">Tiba di Sekolah<input type="time" name="waktu_tiba"></label>
        </div>
        <div style="display:flex;gap:8px;align-items:center;margin-top:8px;flex-wrap:wrap">
          <label class="ocr-btn">
            <i class="fa-solid fa-camera"></i> Scan Foto Suhu Tiba
            <input type="file" name="foto" accept="image/*" capture="environment"
              data-ocr-target="#dist-suhu" data-ocr-range="-50,150" data-ocr-status="#dist-ocr-status">
          </label>
          <input name="catatan" placeholder="Catatan organoleptik guru..." style="flex:1;min-width:140px;border:1px solid var(--line);border-radius:9px;padding:7px 9px;font:inherit;font-size:11.8px">
        </div>
        <span class="ocr-status" id="dist-ocr-status"></span>
        <button class="btn sm" type="submit" style="margin-top:10px">Simpan Data Distribusi</button>
      </form>
    @endif
  </div>

  <div class="card">
    <div class="card-head"><div><h3>II. Kendala &amp; Catatan di Lapangan</h3><div class="sub">Tampil pada halaman penutup PDF Laporan Suhu Harian KOP SPPG</div></div></div>
    @if($boleh('haccp.tulis'))
      <form method="post" action="/haccp/catatan-harian">
        @csrf
        <input type="hidden" name="tanggal" value="{{ $tanggal }}">
        <label class="field">Kendala / Evaluasi Lapangan ({{ \Illuminate\Support\Carbon::parse($tanggal)->translatedFormat('j M Y') }})
          <textarea name="kendala" rows="6" placeholder="Catat kendala teknis dapur, lalu lintas pengiriman, tindak lanjut deviasi, atau masukan sekolah...">{{ $laporanHarian['kendala'] }}</textarea>
        </label>
        <button class="btn sm" type="submit" style="margin-top:10px">Simpan Catatan Lapangan</button>
      </form>
    @else
      <p style="font-size:12.5px;white-space:pre-line">{{ $laporanHarian['kendala'] ?: 'Belum ada catatan lapangan pada tanggal ini.' }}</p>
    @endif
  </div>
</div>

<script>
(function () {
  document.querySelectorAll('.prefill-menu-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var kat = document.getElementById('suhu-kat');
      var nm = document.getElementById('suhu-nama');
      if (kat) kat.value = btn.getAttribute('data-kat') || 'Protein Hewani';
      if (nm) { nm.value = btn.getAttribute('data-menu') || ''; nm.focus(); }
    });
  });
  var pts = document.querySelectorAll('.u1-pt');
  var badge = document.getElementById('u1-rata-badge');
  function calcU1() {
    var vals = [];
    pts.forEach(function (i) { var v = parseFloat(String(i.value || '').replace(',', '.')); if (!isNaN(v)) vals.push(v); });
    if (!vals.length) { if (badge) badge.textContent = 'Rata-rata: — °C'; return; }
    var avg = vals.reduce(function (a, b) { return a + b; }, 0) / vals.length;
    if (badge) badge.textContent = 'Rata-rata: ' + avg.toFixed(1).replace('.', ',') + ' °C';
  }
  pts.forEach(function (i) { i.addEventListener('input', calcU1); });
})();
</script>
