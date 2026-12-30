@php
  $boleh = fn (string $fitur) => \App\Services\Akses::boleh($fitur);
  $batchAktif = $aktif['batch'] ?? null;
  $calc = $aktif['calc'] ?? null;
@endphp

@if($batchAktif && $calc && $calc['valid'])
  <div class="kpis">
    <div class="kpi" style="--tint:var(--mint);--accent:var(--emerald)">
      <div class="top"><span class="lbl">Batas Matang Pertama</span></div>
      <div class="val">{{ $calc['jam_matang_pertama'] }}</div>
      <div class="meta">makanan pertama wajib matang di SPPG</div>
    </div>
    <div class="kpi" style="--tint:var(--lilac);--accent:var(--violet)">
      <div class="top"><span class="lbl">Batas Konsumsi Akhir</span></div>
      <div class="val">{{ $calc['batas_konsumsi_akhir'] }}</div>
      <div class="meta">KPM terakhir {{ $calc['jam_konsumsi_terakhir'] }} + {{ $calc['toleransi_menit'] }} mnt</div>
    </div>
    <div class="kpi" style="--tint:var(--skybg);--accent:var(--sky)">
      <div class="top"><span class="lbl">Maks Selesai Resting</span></div>
      <div class="val">{{ $calc['jadwal_pendinginan_maks'] }}</div>
      <div class="meta">AC &lt; 20 °C · cek tiap 10 mnt → porsi saat 63–65 °C</div>
    </div>
    <div class="kpi" style="--tint:var(--lemon);--accent:var(--amber)">
      <div class="top"><span class="lbl">Total Porsi &amp; Armada</span></div>
      <div class="val">{{ number_format($calc['total_porsi'], 0, ',', '.') }}</div>
      <div class="meta">{{ count($calc['mobil']) }} mobil · {{ count($calc['rutes']) }} titik KPM</div>
    </div>
  </div>

  <div class="card" style="margin-bottom:14px">
    <div class="card-head">
      <div>
        <h3>{{ $batchAktif->nama_batch }} · {{ \Illuminate\Support\Carbon::parse($batchAktif->tanggal)->translatedFormat('l, j F Y') }}</h3>
        <div class="sub">Rumus Golden Hour: KPM terakhir ({{ $calc['jam_konsumsi_terakhir'] }}) + {{ $calc['toleransi_menit'] }} mnt = {{ $calc['batas_konsumsi_akhir'] }} − {{ $calc['batas_jam_konsumsi'] }} jam → Matang Pertama <b>{{ $calc['jam_matang_pertama'] }}</b></div>
      </div>
      <div class="right" style="display:flex;gap:8px;flex-wrap:wrap">
        <a class="btn sm" href="/haccp/label-ompreng?batch={{ $batchAktif->id }}" target="_blank" rel="noopener noreferrer"><i class="fa-solid fa-tag"></i> Cetak Label Ompreng (SOP #18)</a>
        @if($boleh('haccp.tulis'))
          <form method="post" action="/haccp/golden-hour/{{ $batchAktif->id }}/hapus" style="margin:0" onsubmit="return confirm('Hapus jadwal Golden Hour ini?')">
            @csrf
            <button class="btn danger sm" type="submit"><i class="fa-solid fa-trash"></i></button>
          </form>
        @endif
      </div>
    </div>

    @if($batchAktif->catatan)
      <div class="alert info" style="margin-bottom:12px">ℹ <span>{{ $batchAktif->catatan }}</span></div>
    @endif

    {{-- Visual Pemorsian FIFO vs Loading Mobil LIFO --}}
    <div class="grid g-2">
      @foreach($calc['mobil'] as $m)
        <div class="truck-box">
          <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:8px">
            <div>
              <b style="font-size:13.5px"><i class="fa-solid fa-truck" style="color:var(--violet)"></i> {{ $m['nama_mobil'] }}</b>
              <div class="muted" style="font-size:11px">{{ $m['jumlah_kpm'] }} KPM · {{ number_format($m['total_porsi'], 0, ',', '.') }} porsi</div>
            </div>
            <span class="chip orange">Angkut ompreng ≤ {{ $m['batas_angkut_ompreng'] }}</span>
          </div>

          <div class="grid g-2" style="gap:10px">
            <div>
              <div style="font-size:11px;font-weight:700;color:var(--emerald);text-transform:uppercase">1. Pemorsian (FIFO)</div>
              <div class="muted" style="font-size:10.5px;margin-bottom:4px">Matang paling awal → KPM pertama</div>
              @foreach($m['fifo_pemorsian'] as $rt)
                <div class="slot-row">
                  <div>
                    <b>#{{ $rt['urutan_antar'] }} {{ $rt['nama_kpm'] }}</b>
                    <div class="muted" style="font-size:10.5px">Makan {{ $rt['jam_konsumsi'] }} · Label ≤ <b>{{ $rt['batas_konsumsi'] }}</b></div>
                  </div>
                  <div style="text-align:right">
                    <span class="chip violet">{{ $rt['jumlah_porsi'] }} porsi</span>
                    @if(!empty($rt['pm_alergi']))<div class="chip red" style="margin-top:3px">{{ $rt['pm_alergi'] }} alergi</div>@endif
                  </div>
                </div>
              @endforeach
            </div>

            <div>
              <div style="font-size:11px;font-weight:700;color:var(--violet);text-transform:uppercase">2. Muat ke Mobil (LIFO)</div>
              <div class="muted" style="font-size:10.5px;margin-bottom:4px">Sisi dalam (muat dulu) → sisi luar</div>
              @foreach($m['lifo_loading'] as $idx => $rt)
                <div class="slot-row">
                  <div>
                    <b>Muat #{{ $rt['urutan_muat'] }} · {{ $rt['nama_kpm'] }}</b>
                    <div class="muted" style="font-size:10.5px">{{ $idx === 0 ? 'Sisi paling dalam (antar terakhir)' : ($idx === count($m['lifo_loading']) - 1 ? 'Sisi paling luar (antar pertama)' : 'Tengah · antar ke-'.$rt['urutan_antar']) }}</div>
                  </div>
                  <span class="chip {{ $idx === count($m['lifo_loading']) - 1 ? 'green' : 'sky' }}">Antar #{{ $rt['urutan_antar'] }}</span>
                </div>
              @endforeach
            </div>
          </div>
        </div>
      @endforeach
    </div>
  </div>
@endif

@if($batches->count() > 1)
  <div class="card" style="margin-bottom:14px">
    <div class="card-head"><div><h3>Riwayat Jadwal Golden Hour</h3><div class="sub">Klik untuk melihat detail FIFO/LIFO &amp; cetak label ompreng</div></div></div>
    <div class="table-wrap"><table class="tbl-compact">
      <thead><tr><th>Tanggal</th><th>Batch</th><th>KPM Terakhir</th><th>Batas Konsumsi</th><th>Matang Pertama</th><th></th></tr></thead>
      <tbody>
        @foreach($batches as $b)
          <tr>
            <td>{{ \Illuminate\Support\Carbon::parse($b->tanggal)->translatedFormat('j M Y') }}</td>
            <td class="strong">{{ $b->nama_batch }}</td>
            <td>{{ $b->jam_konsumsi_terakhir }}</td>
            <td>{{ $b->batas_konsumsi_akhir }}</td>
            <td><span class="chip green">{{ $b->jam_matang_pertama }}</span></td>
            <td class="num"><a class="link" href="/haccp?tab=golden&batch={{ $b->id }}">Buka →</a></td>
          </tr>
        @endforeach
      </tbody>
    </table></div>
  </div>
@endif

@if($boleh('haccp.tulis'))
<div class="card">
  <div class="card-head">
    <div>
      <h3>Kalkulator &amp; Buat Jadwal Golden Hour Baru</h3>
      <div class="sub">Masukkan jam konsumsi tiap KPM per mobil — jam matang pertama &amp; urutan FIFO/LIFO otomatis terhitung langsung</div>
    </div>
    <div class="right">
      <span class="chip violet" id="gh-live-preview">Matang Pertama: —</span>
    </div>
  </div>

  <form method="post" action="/haccp/golden-hour" id="gh-form">
    @csrf
    <div class="formgrid" style="grid-template-columns:repeat(5,1fr)">
      <label class="field">Tanggal<input type="date" name="tanggal" value="{{ $tanggal }}" required></label>
      <label class="field">Nama Batch<input name="nama_batch" value="Batch 1" required></label>
      <label class="field">Hari Siklus
        <select name="hari_siklus">
          @for($h = 1; $h <= $siklus->jumlah_hari; $h++)
            <option value="{{ $h }}">Hari {{ $h }}</option>
          @endfor
        </select>
      </label>
      <label class="field">Toleransi Makan (mnt)<input type="number" id="gh-tol" name="toleransi_menit" value="30" min="0" max="120" required></label>
      <label class="field">Batas Golden Hour (jam)<input type="number" id="gh-jam" name="batas_jam_konsumsi" value="4" min="1" max="8" required></label>
    </div>

    <div style="margin-top:12px;display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap">
      <b style="font-size:12.5px">Daftar Rute Mobil &amp; Jam Konsumsi KPM</b>
      <button type="button" class="btn ghost sm" id="gh-add-row"><i class="fa-solid fa-plus"></i> Tambah KPM</button>
    </div>

    <div class="table-wrap" style="margin-top:8px">
      <table class="tbl-compact" id="gh-table">
        <thead>
          <tr>
            <th>Mobil</th>
            <th style="width:72px">Urut</th>
            <th>Pilih Lokasi Master (opsional)</th>
            <th>Nama KPM / Sekolah</th>
            <th style="width:92px">Porsi</th>
            <th style="width:110px">Jam Makan</th>
            <th style="width:95px">Label ≤</th>
            <th style="width:42px"></th>
          </tr>
        </thead>
        <tbody id="gh-rows"></tbody>
      </table>
    </div>

    <label class="field" style="margin-top:10px">Catatan Operasional<input name="catatan" placeholder="Mis. Cek suhu 3 titik setelah matang, pendinginan tiap 10 mnt sampai 63-65 °C"></label>
    <button class="btn" type="submit" style="margin-top:12px"><i class="fa-solid fa-calculator"></i> Simpan Jadwal Golden Hour</button>
  </form>
</div>

<script>
(function () {
  var lokasiOpts = @json($lokasiList->map(fn($l) => ['id' => $l->id, 'nama' => $l->nama, 'porsi' => $l->total_porsi])->values());
  var tbody = document.getElementById('gh-rows');
  var addBtn = document.getElementById('gh-add-row');
  var preview = document.getElementById('gh-live-preview');
  var tolEl = document.getElementById('gh-tol');
  var jamEl = document.getElementById('gh-jam');
  if (!tbody || !addBtn) return;

  var idx = 0;
  function toMin(s) {
    var m = /^(\d{1,2}):(\d{2})$/.exec((s || '').trim());
    return m ? (parseInt(m[1], 10) * 60 + parseInt(m[2], 10)) : null;
  }
  function fmtMin(t) {
    var n = ((t % 1440) + 1440) % 1440;
    return String(Math.floor(n / 60)).padStart(2, '0') + ':' + String(n % 60).padStart(2, '0');
  }
  function recalc() {
    var tol = parseInt(tolEl.value || '30', 10) || 30;
    var batas = parseInt(jamEl.value || '4', 10) || 4;
    var maxM = null;
    tbody.querySelectorAll('tr').forEach(function (tr) {
      var jm = tr.querySelector('.gh-jam-inp');
      var lbl = tr.querySelector('.gh-lbl-out');
      var m = toMin(jm ? jm.value : '');
      if (m !== null) {
        if (maxM === null || m > maxM) maxM = m;
        if (lbl) lbl.textContent = fmtMin(m + tol);
      } else if (lbl) {
        lbl.textContent = '—';
      }
    });
    if (maxM !== null) {
      var akhir = maxM + tol;
      var matang = akhir - (batas * 60);
      preview.textContent = 'Matang Pertama: ' + fmtMin(matang) + ' (Batas Akhir: ' + fmtMin(akhir) + ')';
    } else {
      preview.textContent = 'Matang Pertama: —';
    }
  }
  function esc(s) {
    return String(s == null ? '' : s)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }
  function addRow(def) {
    def = def || {};
    var i = idx++;
    var tr = document.createElement('tr');
    var opts = '<option value="">— Manual —</option>' + lokasiOpts.map(function (l) {
      var lid = parseInt(l.id, 10) || 0;
      var lp = parseInt(l.porsi, 10) || 0;
      return '<option value="' + lid + '" data-nama="' + esc(l.nama) + '" data-porsi="' + lp + '">' + esc(l.nama) + ' (' + lp + ')</option>';
    }).join('');
    tr.innerHTML =
      '<td><input name="rutes[' + i + '][nama_mobil]" value="' + esc(def.mobil || 'Mobil 1') + '" required style="width:92px"></td>' +
      '<td><input type="number" name="rutes[' + i + '][urutan_antar]" value="' + (parseInt(def.urutan, 10) || 1) + '" min="1" style="width:58px"></td>' +
      '<td><select name="rutes[' + i + '][lokasi_id]" class="gh-lok-sel" style="min-width:130px">' + opts + '</select></td>' +
      '<td><input name="rutes[' + i + '][nama_kpm]" class="gh-nama-inp" value="' + esc(def.nama || '') + '" placeholder="Nama sekolah / KPM" required></td>' +
      '<td><input type="number" name="rutes[' + i + '][jumlah_porsi]" class="gh-porsi-inp" value="' + (parseInt(def.porsi, 10) || 100) + '" min="0" style="width:76px"></td>' +
      '<td><input type="time" name="rutes[' + i + '][jam_konsumsi]" class="gh-jam-inp" value="' + esc(def.jam || '08:30') + '" required></td>' +
      '<td class="strong gh-lbl-out">—</td>' +
      '<td><button type="button" class="icon-btn gh-del" title="Hapus" style="width:28px;height:28px"><i class="fa-solid fa-xmark"></i></button></td>';
    tbody.appendChild(tr);
    tr.querySelector('.gh-lok-sel').addEventListener('change', function (e) {
      var o = e.target.selectedOptions[0];
      if (o && o.value) {
        tr.querySelector('.gh-nama-inp').value = o.getAttribute('data-nama') || '';
        var p = parseInt(o.getAttribute('data-porsi') || '0', 10);
        if (p > 0) tr.querySelector('.gh-porsi-inp').value = p;
      }
    });
    tr.querySelector('.gh-jam-inp').addEventListener('input', recalc);
    tr.querySelector('.gh-del').addEventListener('click', function () { tr.remove(); recalc(); });
    recalc();
  }
  addBtn.addEventListener('click', function () {
    addRow({ mobil: 'Mobil 1', urutan: tbody.querySelectorAll('tr').length + 1, jam: '08:30' });
  });
  tolEl.addEventListener('input', recalc);
  jamEl.addEventListener('input', recalc);
  addRow({ mobil: 'Mobil 1', urutan: 1, nama: (lokasiOpts[0] && lokasiOpts[0].nama) || 'Sekolah A (KPM 1)', porsi: (lokasiOpts[0] && lokasiOpts[0].porsi) || 150, jam: '08:00' });
  addRow({ mobil: 'Mobil 1', urutan: 2, nama: (lokasiOpts[1] && lokasiOpts[1].nama) || 'Sekolah B (KPM 2)', porsi: (lokasiOpts[1] && lokasiOpts[1].porsi) || 150, jam: '08:30' });
})();
</script>
@endif
