@php
  $boleh = fn (string $fitur) => \App\Services\Akses::boleh($fitur);
@endphp

{{-- Kalibrasi Alat Ukur (SOP #21) --}}
<div class="grid g-2-1">
  <div class="card">
    <div class="card-head">
      <div>
        <h3>Kalibrasi Alat Ukur — Termometer &amp; Timbangan (SOP #21)</h3>
        <div class="sub">Termometer: uji Ice Point (air es 0 °C, toleransi ±0,5 °C) · Timbangan: ±1 g (≤ 5 kg) / ±5 g (&gt; 5 kg)</div>
      </div>
      <span class="chip violet">{{ $kalibrasi->count() }} log</span>
    </div>
    <div class="table-wrap"><table class="tbl-compact">
      <thead><tr><th>Tanggal</th><th>Alat / Merek</th><th>Acuan</th><th>Ukur</th><th>Selisih</th><th>Hasil</th></tr></thead>
      <tbody>
        @forelse($kalibrasi as $k)
          <tr>
            <td style="white-space:nowrap">{{ \Illuminate\Support\Carbon::parse($k->tanggal)->translatedFormat('j M Y') }} <span class="muted">{{ $k->waktu }}</span></td>
            <td><b class="strong">{{ $k->nama_merek }}</b><div class="muted" style="font-size:10.5px">{{ str_replace('_', ' ', ucfirst($k->jenis_alat)) }} @if($k->kapasitas)· {{ $k->kapasitas }}@endif</div></td>
            <td>{{ number_format((float)$k->nilai_acuan, 1, ',', '.') }}</td>
            <td><b>{{ number_format((float)$k->nilai_ukur, 1, ',', '.') }}</b></td>
            <td>{{ number_format((float)$k->selisih, 2, ',', '.') }} <span class="muted">(±{{ $k->batas_toleransi }})</span></td>
            <td><span class="chip {{ $k->hasil === 'akurat' ? 'green' : 'red' }}">{{ $k->hasil === 'akurat' ? '✓ AKURAT' : '× TIDAK AKURAT' }}</span></td>
          </tr>
        @empty
          <tr><td colspan="6" class="empty">Belum ada catatan pemeriksaan alat ukur.</td></tr>
        @endforelse
      </tbody>
    </table></div>
  </div>

  @if($boleh('haccp.tulis'))
  <div class="card">
    <div class="card-head"><div><h3>Catat Pemeriksaan Alat</h3><div class="sub">Sesuai Lampiran 4 SOP #21</div></div></div>
    <form method="post" action="/haccp/kalibrasi">
      @csrf
      <div class="formgrid" style="grid-template-columns:1fr 1fr">
        <label class="field">Tanggal<input type="date" name="tanggal" value="{{ now()->toDateString() }}" required></label>
        <label class="field">Jenis Alat
          <select name="jenis_alat" id="kal-jenis">
            <option value="termometer">Termometer (Ice Point 0 °C)</option>
            <option value="timbangan_digital">Timbangan Digital (≤ 5 kg · ±1 g)</option>
            <option value="timbangan_duduk">Timbangan Duduk (&gt; 5 kg · ±5 g)</option>
          </select>
        </label>
      </div>
      <div class="formgrid" style="grid-template-columns:1fr 1fr;margin-top:8px">
        <label class="field">Nama / Merek Alat<input name="nama_merek" placeholder="Termometer Digital #1" required></label>
        <label class="field">Kapasitas<input name="kapasitas" placeholder="-50..300 °C / 5 kg"></label>
        <label class="field">Nilai Acuan<div class="temp-wrap"><input type="text" inputmode="decimal" name="nilai_acuan" id="kal-acuan" value="0" required><button type="button" class="sign-btn" data-toggle-sign="#kal-acuan" title="Ubah tanda minus (−/+)">±</button></div></label>
        <label class="field">Hasil Ukur<div class="temp-wrap"><input type="text" inputmode="decimal" name="nilai_ukur" id="kal-ukur" placeholder="-0.2 atau 0.1" required><button type="button" class="sign-btn" data-toggle-sign="#kal-ukur" title="Ubah tanda minus (−/+)">±</button></div></label>
      </div>
      <label class="field" style="margin-top:8px">Catatan / Tindakan<input name="tindakan" placeholder="Opsional"></label>
      <button class="btn sm" type="submit" style="width:100%;justify-content:center;margin-top:10px">Simpan Kalibrasi</button>
    </form>
  </div>
  @endif
</div>

<script>
(function () {
  var sel = document.getElementById('kal-jenis');
  var ac = document.getElementById('kal-acuan');
  if (!sel || !ac) return;
  sel.addEventListener('change', function () {
    if (sel.value === 'termometer') ac.value = '0';
    else if (sel.value === 'timbangan_digital') ac.value = '500';
    else ac.value = '5000';
  });
})();
</script>
