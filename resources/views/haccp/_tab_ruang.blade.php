@php
  $boleh = fn (string $fitur) => \App\Services\Akses::boleh($fitur);
  $rule = $laporanRuang['rule'];
@endphp

<form method="get" action="/haccp" class="toolbar">
  <input type="hidden" name="tab" value="ruang">
  <select name="jenis" onchange="this.form.submit()" aria-label="Pilih jenis ruang penyimpanan">
    @foreach($ruangRules as $k => $r)
      <option value="{{ $k }}" @selected($jenisRuang === $k)>{{ $r['label'] }} ({{ $r['batas_label'] }})</option>
    @endforeach
  </select>
  <input type="date" name="dari" value="{{ $dari }}" aria-label="Dari tanggal">
  <input type="date" name="sampai" value="{{ $sampai }}" aria-label="Sampai tanggal">
  <button class="btn ghost sm" type="submit">Filter</button>
  <div class="grow"></div>
  <a class="btn sm" href="/export/suhu-ruang.pdf?jenis={{ $jenisRuang }}&dari={{ $dari }}&sampai={{ $sampai }}&foto=1"><i class="fa-solid fa-file-pdf"></i> Cetak PDF Periodik</a>
</form>

<div class="grid g-2-1">
  <div class="card">
    <div class="card-head">
      <div>
        <h3>{{ $rule['label'] }} · Batas Aman {{ $rule['batas_label'] }}</h3>
        <div class="sub">Standar Modul 1 BGN (SOP.11, SOP.20, SOP.21) &amp; SOP #22/#38 · pencatatan 2× sehari siap cetak TTD</div>
      </div>
      <div class="right"><span class="chip violet">{{ $laporanRuang['rows']->count() }} catatan</span></div>
    </div>

    @if($jenisRuang === 'gudang_kering')
      <div class="alert info" style="margin-bottom:10px;font-size:11.5px">
        <b>SOP.21 Gudang Kering:</b> Suhu wajib <b>≤ 25 °C</b>, kelembapan <b>RH ≤ 70%</b>, rak/palet jarak <b>≥ 15 cm dari lantai</b> (<b>dilarang</b> palet kayu/triplek &amp; campur bahan kimia), terapkan FIFO/FEFO.
      </div>
    @endif

    <div class="table-wrap"><table class="tbl-compact">
      <thead><tr><th>Hari, Tanggal</th><th>Unit / Sesi</th><th>Jam</th><th>Suhu / RH</th><th>Foto</th><th>Status CCP</th>@if($boleh('haccp.tulis'))<th></th>@endif</tr></thead>
      <tbody>
        @forelse($laporanRuang['rows'] as $r)
          <tr>
            <td style="white-space:nowrap">{{ \Illuminate\Support\Carbon::parse($r->tanggal)->translatedFormat('l, j M Y') }}</td>
            <td><b class="strong">{{ $r->nama_unit }}</b> <span class="muted">· Cek {{ $r->sesi }}</span></td>
            <td>{{ $r->libur ? '—' : ($r->jam ?: '—') }}</td>
            <td style="white-space:nowrap">
              @if($r->libur)
                <span class="chip sky">LIBUR</span>
              @else
                <b>{{ number_format((float)$r->suhu, 1, ',', '.') }} °C</b>
                @if(isset($r->kelembapan) && $r->kelembapan !== null)
                  <div class="muted" style="font-size:10.5px;{{ (float)$r->kelembapan > 70 ? 'color:#DC2626;font-weight:700' : '' }}">RH {{ number_format((float)$r->kelembapan, 0, ',', '.') }}%</div>
                @endif
              @endif
            </td>
            <td>
              @if($r->foto)
                <a href="{{ Storage::url($r->foto) }}" target="_blank" rel="noopener noreferrer"><img class="foto-thumb" src="{{ Storage::url($r->foto) }}" alt="Foto display"></a>
              @else <span class="muted">—</span> @endif
            </td>
            <td>
              <span class="chip {{ $r->status === 'aman' ? 'green' : ($r->status === 'deviasi' ? 'red' : 'orange') }}">{{ strtoupper($r->status) }}</span>
              @if($r->catatan)<div class="muted" style="font-size:10.5px">{{ $r->catatan }}</div>@endif
            </td>
            @if($boleh('haccp.tulis'))
              <td>
                <form method="post" action="/haccp/suhu-ruang/{{ $r->id }}/hapus" style="margin:0" onsubmit="return confirm('Hapus log suhu ini?')">
                  @csrf
                  <input type="hidden" name="jenis" value="{{ $jenisRuang }}">
                  <button class="icon-btn" style="width:28px;height:28px" title="Hapus"><i class="fa-solid fa-trash"></i></button>
                </form>
              </td>
            @endif
          </tr>
        @empty
          <tr><td colspan="7" class="empty">Belum ada catatan suhu {{ $rule['label'] }} pada rentang ini.</td></tr>
        @endforelse
      </tbody>
    </table></div>
  </div>

  @if($boleh('haccp.tulis'))
  <div class="card">
    <div class="card-head"><div><h3>Catat Suhu Ruang / Freezer</h3><div class="sub">Dukung scan foto layar digital (OCR)</div></div></div>
    <form method="post" action="/haccp/suhu-ruang" enctype="multipart/form-data">
      @csrf
      <div class="formgrid" style="grid-template-columns:1fr 1fr">
        <label class="field">Tanggal<input type="date" name="tanggal" value="{{ now()->toDateString() }}" required></label>
        <label class="field">Periode<input name="periode" value="Periode 1"></label>
        <label class="field">Jenis Ruang
          <select name="jenis_ruang" id="ruang-jenis">
            @foreach($ruangRules as $k => $r)<option value="{{ $k }}" @selected($jenisRuang === $k)>{{ $r['label'] }}</option>@endforeach
          </select>
        </label>
        <label class="field">Nama Unit<input name="nama_unit" value="{{ $laporanRuang['namaUnit'] }}" required></label>
        <label class="field">Sesi Cek
          <select name="sesi"><option value="1">Cek 1 (Dini Hari ~03:00)</option><option value="2">Cek 2 (Pagi ~08:00)</option></select>
        </label>
        <label class="field">Jam<input type="time" name="jam" value="{{ now()->format('H:i') }}"></label>
      </div>

      <div style="display:flex;gap:8px;align-items:flex-end;margin-top:8px">
        <label class="field" style="flex:1">Suhu (°C · klik ± untuk minus)
          <div class="temp-wrap">
            <input type="text" inputmode="decimal" name="suhu" id="ruang-suhu" placeholder="{{ $jenisRuang === 'freezer' ? '-19.5' : '3.0' }}">
            <button type="button" class="sign-btn" data-toggle-sign="#ruang-suhu" title="Ubah tanda minus (−/+)">±</button>
          </div>
        </label>
        <label class="ocr-btn" style="height:36px">
          <i class="fa-solid fa-camera"></i> Scan OCR
          <input type="file" name="foto" accept="image/*" capture="environment"
            data-ocr-target="#ruang-suhu" data-ocr-range="-50,80" data-ocr-status="#ruang-ocr-status">
        </label>
      </div>
      <span class="ocr-status" id="ruang-ocr-status"></span>

      <label class="field" id="ruang-rh-wrap" style="margin-top:8px">Kelembapan (% RH · batas ≤ 70% untuk Gudang Kering SOP.21)
        <input type="text" inputmode="decimal" name="kelembapan" id="ruang-rh" placeholder="mis. 58 (opsional selain gudang kering)">
      </label>

      <label style="display:flex;align-items:center;gap:7px;margin-top:10px;font-size:12px;font-weight:600">
        <input type="checkbox" name="libur" value="1"> Tandai hari ini LIBUR operasional
      </label>

      <label class="field" style="margin-top:8px">Catatan / Tindakan<input name="catatan" placeholder="Opsional"></label>
      <button class="btn" type="submit" style="width:100%;justify-content:center;margin-top:12px">Simpan Log Suhu Ruang</button>
    </form>
  </div>
  @endif
</div>

<script>
(function () {
  var sel = document.getElementById('ruang-jenis');
  var rhWrap = document.getElementById('ruang-rh-wrap');
  if (!sel || !rhWrap) return;
  function syncRh() {
    rhWrap.style.borderColor = sel.value === 'gudang_kering' ? '#7B4DFF' : '';
  }
  sel.addEventListener('change', syncRh);
  syncRh();
})();
</script>
