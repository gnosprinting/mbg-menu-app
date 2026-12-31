@php
  $boleh = fn (string $fitur) => \App\Services\Akses::boleh($fitur);
  $ringkas = $laporanPenerimaan['ringkas'] ?? ['total' => 0, 'diterima' => 0, 'peringatan' => 0, 'ditolak' => 0];
  $rows = $laporanPenerimaan['rows'] ?? collect();
  $fefoItems = $fefo['items'] ?? [];
  $qPdf = http_build_query(array_filter([
    'dari' => $dari,
    'sampai' => $sampai,
    'komoditas' => $filterKomoditas,
    'foto' => 1,
  ], fn ($v) => $v !== null && $v !== ''));
  $num = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, ',', '.'), '0'), ',');
@endphp

<style>
  .sop-guide{border:1px solid var(--line);border-radius:12px;padding:10px 12px;margin:10px 0;background:var(--bg);font-size:11.3px;line-height:1.45}
  .sop-guide-head{display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:6px}
  .sop-guide-cols{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:6px}
  .sop-box{padding:8px 10px;border-radius:10px;border:1px solid var(--line);background:var(--card)}
  .sop-box.do{border-color:#A7F3D0}
  .sop-box.dont{border-color:#FECACA}
  .sop-box h5{margin:0 0 5px;font-size:11px;text-transform:uppercase;letter-spacing:.3px}
  .sop-box.do h5{color:#059669}
  .sop-box.dont h5{color:#DC2626}
  .sop-box ul{margin:0;padding-left:16px}
  .sop-box li{margin-bottom:3px;color:var(--ink-2)}
  .chk-grid{display:grid;grid-template-columns:1fr;gap:6px;margin-top:8px;padding:9px 11px;border-radius:10px;border:1px solid var(--line);background:var(--bg)}
  .chk-item{display:flex;align-items:flex-start;gap:7px;font-size:11.5px;line-height:1.35;cursor:pointer}
  .chk-item input{margin-top:2px;flex:none}
  [data-theme="dark"] .sop-box.do{border-color:#065F46}
  [data-theme="dark"] .sop-box.dont{border-color:#7F1D1D}
  @media(max-width:720px){.sop-guide-cols{grid-template-columns:1fr}}
</style>

<div class="kpis">
  <div class="kpi" style="--tint:var(--lilac);--accent:var(--violet)"><div class="top"><span class="lbl">Total Penerimaan</span></div><div class="val">{{ $ringkas['total'] }}</div><div class="meta">batch bahan baku · Modul 1</div></div>
  <div class="kpi" style="--tint:var(--mint);--accent:var(--emerald)"><div class="top"><span class="lbl">Lolos SOP Modul 1</span></div><div class="val">{{ $ringkas['diterima'] }}</div><div class="meta">diterima sesuai batas</div></div>
  <div class="kpi" style="--tint:var(--lemon);--accent:var(--amber)"><div class="top"><span class="lbl">Catatan / Peringatan</span></div><div class="val">{{ $ringkas['peringatan'] }}</div><div class="meta">perlu tindak lanjut / FEFO</div></div>
  <div class="kpi" style="--tint:var(--rosebg);--accent:var(--rose)"><div class="top"><span class="lbl">Ditolak (CCP 1)</span></div><div class="val">{{ $ringkas['ditolak'] }}</div><div class="meta">otomatis masuk deviasi HACCP</div></div>
</div>

<form method="get" action="/haccp" class="toolbar">
  <input type="hidden" name="tab" value="penerimaan">
  <select name="komoditas" onchange="this.form.submit()" aria-label="Filter kategori komoditas Modul 1">
    <option value="">Semua 9 Komoditas Modul 1</option>
    @foreach($modul1Komoditas as $k => $info)
      <option value="{{ $k }}" @selected($filterKomoditas === $k)>{{ $info['label'] }} ({{ $info['sop'] }})</option>
    @endforeach
  </select>
  <input type="date" name="dari" value="{{ $dari }}" aria-label="Dari tanggal">
  <input type="date" name="sampai" value="{{ $sampai }}" aria-label="Sampai tanggal">
  <button class="btn ghost sm" type="submit">Filter</button>
  <div class="grow"></div>
  <a class="btn sm" href="/export/penerimaan-bahan.pdf?{{ $qPdf }}"><i class="fa-solid fa-file-pdf"></i> Cetak PDF Penerimaan M1</a>
</form>

<div class="grid g-2-1">
  <div>
    {{-- Daftar Riwayat Penerimaan Bahan Baku --}}
    <div class="card" style="margin-bottom:14px">
      <div class="card-head">
        <div>
          <h3>Log Penerimaan Bahan Baku (Modul 1 BGN · CCP 1)</h3>
          <div class="sub">SOP.11–SOP.21, SOP.25 &amp; Manual 1 · otomatis tersinkron ke Checklist Harian CCP 1</div>
        </div>
        <div class="right"><span class="chip violet">{{ $rows->count() }} catatan</span></div>
      </div>

      <div class="table-wrap"><table class="tbl-compact">
        <thead>
          <tr>
            <th>Tgl &amp; PO</th>
            <th>Komoditas &amp; Bahan</th>
            <th>Suhu &amp; Org.</th>
            <th>Kepatuhan Modul 1</th>
            <th>Foto</th>
            <th>Status</th>
            @if($boleh('haccp.tulis'))<th></th>@endif
          </tr>
        </thead>
        <tbody>
          @forelse($rows as $r)
            <tr>
              <td style="white-space:nowrap">
                {{ \Illuminate\Support\Carbon::parse($r->tanggal)->translatedFormat('j M Y') }}
                <div class="muted" style="font-size:10.5px">{{ $r->waktu ?: '—' }} @if($r->po_nomor)· <b>{{ $r->po_nomor }}</b>@endif</div>
              </td>
              <td>
                <b class="strong">{{ $r->nama_bahan }}</b>
                @if($r->qty)<span class="muted">({{ $num($r->qty) }} {{ $r->satuan ?: '' }})</span>@endif
                <div class="muted" style="font-size:10.5px">
                  <span class="chip sky" style="font-size:9.5px;padding:1px 6px">{{ $r->komoditas_label }}</span>
                  @if($r->pemasok)· {{ $r->pemasok }}@endif
                </div>
              </td>
              <td style="white-space:nowrap">
                @if($r->suhu_terima !== null)
                  <b>{{ number_format((float)$r->suhu_terima, 1, ',', '.') }} °C</b>
                  <span class="muted" style="font-size:10px">({{ $r->kondisi_suhu }})</span>
                @else
                  <span class="muted">— ({{ $r->kondisi_suhu }})</span>
                @endif
                <div style="font-size:10.5px" class="muted">Org: <b>{{ ucfirst($r->organoleptik) }}</b></div>
              </td>
              <td style="font-size:10.5px;line-height:1.45">
                @if($r->izin_edar)<div>Izin: <b>{{ $r->izin_edar }}</b></div>@endif
                <div>
                  {{ $r->halal_ok ? '✓ Halal' : '× Non-Halal' }} ·
                  {{ $r->kemasan_utuh ? '✓ Utuh' : '× Rusak' }} ·
                  {{ $r->bebas_bahaya_kimia ? '✓ Bebas Kimia' : '× Bahaya Kimia' }}
                </div>
                <div>
                  {{ $r->wadah_food_grade ? '✓ Food Grade' : '! Kemasan Pemasok' }}
                  @if($r->tanggal_kedaluwarsa)· ED: <b>{{ \Illuminate\Support\Carbon::parse($r->tanggal_kedaluwarsa)->format('d/m/y') }}</b>@endif
                  @if($r->tanggal_buka)· Buka: {{ \Illuminate\Support\Carbon::parse($r->tanggal_buka)->format('d/m/y') }}@endif
                </div>
              </td>
              <td>
                @if($r->foto)
                  <a href="{{ Storage::url($r->foto) }}" target="_blank" rel="noopener noreferrer"><img class="foto-thumb" src="{{ Storage::url($r->foto) }}" alt="Foto bahan"></a>
                @else
                  <span class="muted">—</span>
                @endif
              </td>
              <td>
                <span class="chip {{ $r->status === 'diterima' ? 'green' : ($r->status === 'ditolak' ? 'red' : 'orange') }}">{{ strtoupper($r->status) }}</span>
                @if($r->dilaporkan_pemasok)<div class="muted" style="font-size:10px">✓ Dilaporkan pemasok</div>@endif
                @if($r->catatan)<div class="muted" style="font-size:10.3px;max-width:210px">{{ $r->catatan }}</div>@endif
              </td>
              @if($boleh('haccp.tulis'))
                <td>
                  <form method="post" action="/haccp/penerimaan/{{ $r->id }}/hapus" style="margin:0" onsubmit="return confirm('Hapus catatan penerimaan ini?')">
                    @csrf
                    <button class="icon-btn" style="width:28px;height:28px" title="Hapus"><i class="fa-solid fa-trash"></i></button>
                  </form>
                </td>
              @endif
            </tr>
          @empty
            <tr><td colspan="7" class="empty">Belum ada catatan penerimaan bahan baku pada rentang ini.</td></tr>
          @endforelse
        </tbody>
      </table></div>
    </div>

    {{-- Antrean FEFO & Kedaluwarsa --}}
    <div class="card">
      <div class="card-head">
        <div>
          <h3>Prioritas FEFO &amp; Pemantauan Kedaluwarsa (SOP.21 &amp; Manual 1)</h3>
          <div class="sub">First Expired First Out — bahan yang paling cepat kedaluwarsa tampil paling atas</div>
        </div>
        <div class="right">
          @if(($fefo['expired'] ?? 0) > 0)<span class="chip red">{{ $fefo['expired'] }} kedaluwarsa</span>@endif
          @if(($fefo['segera'] ?? 0) > 0)<span class="chip orange">{{ $fefo['segera'] }} ≤ 7 hari</span>@endif
          <a class="link" href="/stok">Buka Stok →</a>
        </div>
      </div>
      <div class="table-wrap"><table class="tbl-compact">
        <thead><tr><th>Bahan &amp; Pemasok</th><th>Sumber</th><th>Qty</th><th>Tgl Terima / Buka</th><th>Kedaluwarsa (FEFO)</th><th>Status</th></tr></thead>
        <tbody>
          @forelse($fefoItems as $f)
            <tr>
              <td><b class="strong">{{ $f['nama'] }}</b><div class="muted" style="font-size:10.5px">{{ $f['pemasok'] }} · {{ $f['komoditas'] }}</div></td>
              <td><span class="chip sky">{{ $f['sumber'] }}</span></td>
              <td>{{ $f['qty'] }}</td>
              <td style="white-space:nowrap">{{ \Illuminate\Support\Carbon::parse($f['tanggal_terima'])->format('d M y') }}@if($f['tanggal_buka'])<div class="muted" style="font-size:10px">Buka: {{ \Illuminate\Support\Carbon::parse($f['tanggal_buka'])->format('d M y') }}</div>@endif</td>
              <td style="white-space:nowrap"><b>{{ \Illuminate\Support\Carbon::parse($f['tanggal_kedaluwarsa'])->translatedFormat('j M Y') }}</b></td>
              <td><span class="chip {{ $f['badge'] }}">{{ $f['label'] }}</span></td>
            </tr>
          @empty
            <tr><td colspan="6" class="empty">Belum ada batch dengan tanggal kedaluwarsa tercatat. Isi kolom Tanggal Kedaluwarsa saat menerima bahan atau mencatat mutasi stok.</td></tr>
          @endforelse
        </tbody>
      </table></div>
    </div>
  </div>

  {{-- Form Catat Penerimaan Bahan Baku (Modul 1 BGN) --}}
  @if($boleh('haccp.tulis'))
  <div class="card">
    <div class="card-head">
      <div>
        <h3>Catat Penerimaan Bahan Baku</h3>
        <div class="sub">Evaluasi otomatis standar 9 komoditas Modul 1 BGN · dukung kamera HP (OCR suhu)</div>
      </div>
    </div>

    <form method="post" action="/haccp/penerimaan" enctype="multipart/form-data">
      @csrf
      <div class="formgrid" style="grid-template-columns:1fr 1fr">
        <label class="field">Tanggal<input type="date" name="tanggal" value="{{ now()->toDateString() }}" required></label>
        <label class="field">Jam Terima<input type="time" name="waktu" value="{{ now()->format('H:i') }}"></label>
      </div>

      <label class="field" style="margin-top:8px">Kategori Komoditas (Modul 1 BGN)
        <select name="komoditas" id="m1-komoditas" required>
          @foreach($modul1Komoditas as $k => $info)
            <option value="{{ $k }}">{{ $info['label'] }} — {{ $info['sop'] }}</option>
          @endforeach
        </select>
      </label>

      {{-- Kartu Panduan SOP Dinamis (HARUS DILAKUKAN vs DILARANG) --}}
      <div class="sop-guide" id="m1-sop-guide">
        <div class="sop-guide-head">
          <b id="m1-sop-title">Panduan SOP Modul 1 BGN</b>
          <span class="chip violet" id="m1-sop-badge">SOP.11</span>
        </div>
        <div class="muted" id="m1-sop-hint" style="font-size:11px;font-weight:600"></div>
        <div class="sop-guide-cols">
          <div class="sop-box do">
            <h5>✓ Harus Dilakukan</h5>
            <ul id="m1-sop-harus"></ul>
          </div>
          <div class="sop-box dont">
            <h5>× Dilarang</h5>
            <ul id="m1-sop-larangan"></ul>
          </div>
        </div>
      </div>

      <div class="formgrid" style="grid-template-columns:1fr 1fr">
        <label class="field">Nama Bahan Baku<input name="nama_bahan" placeholder="mis. Ikan kembung segar / Ayam dada" required></label>
        <label class="field">Pemasok (Tertelusur)<input name="pemasok" placeholder="Nama RPU / UMKM / distributor"></label>
        <label class="field">Qty<input type="text" inputmode="decimal" name="qty" placeholder="25"></label>
        <label class="field">Satuan<input name="satuan" value="kg" placeholder="kg / kotak / ikat"></label>
      </div>

      <div class="formgrid" style="grid-template-columns:1fr 1fr;margin-top:8px">
        <label class="field">Referensi PO (Opsional)
          <select name="po_id">
            <option value="">— Tanpa PO —</option>
            @foreach($poList as $p)
              <option value="{{ $p->id }}">{{ $p->nomor }} ({{ $p->status }})</option>
            @endforeach
          </select>
        </label>
        <label class="field">Item Stok Gudang (Opsional)
          <select name="stok_item_id">
            <option value="">— Tidak ditautkan —</option>
            @foreach($stokList as $st)
              <option value="{{ $st->id }}">{{ $st->nama }} ({{ $st->satuan }})</option>
            @endforeach
          </select>
        </label>
      </div>

      <div class="formgrid" style="grid-template-columns:1fr 1fr;margin-top:8px">
        <label class="field">Kondisi Suhu
          <select name="kondisi_suhu" id="m1-kondisi">
            <option value="segar">Segar (Chilled 0–4 °C)</option>
            <option value="beku">Beku (Frozen ≤ -18 °C)</option>
            <option value="chiller">Chiller (0–4 °C)</option>
            <option value="ruang">Suhu Ruang / Kering</option>
          </select>
        </label>
        <label class="field">Uji Organoleptik
          <select name="organoleptik">
            <option value="baik">Baik (Warna, bau, tekstur normal)</option>
            <option value="kurang">Kurang Optimal (Perlu sortir)</option>
            <option value="tolak">Tolak (Busuk/asam/lendir/jamur)</option>
          </select>
        </label>
      </div>

      <div style="display:flex;gap:8px;align-items:flex-end;margin-top:8px">
        <label class="field" style="flex:1">Suhu Terima (°C · klik ± untuk minus)
          <div class="temp-wrap">
            <input type="text" inputmode="decimal" name="suhu_terima" id="m1-suhu" placeholder="2.5 atau -19.0">
            <button type="button" class="sign-btn" data-toggle-sign="#m1-suhu" title="Ubah tanda minus (−/+)">±</button>
          </div>
        </label>
        <label class="ocr-btn" style="height:36px">
          <i class="fa-solid fa-camera"></i> Scan / Foto
          <input type="file" name="foto" accept="image/*" capture="environment"
            data-ocr-target="#m1-suhu" data-ocr-range="-50,80" data-ocr-status="#m1-ocr-status">
        </label>
      </div>
      <span class="ocr-status" id="m1-ocr-status"></span>

      <div class="formgrid" style="grid-template-columns:1fr 1fr;margin-top:8px">
        <label class="field">Izin Edar (BPOM / PIRT)<input name="izin_edar" placeholder="BPOM RI MD / PIRT / NKV"></label>
        <label class="field">Catatan Organoleptik<input name="catatan_organoleptik" placeholder="Warna cerah, bau segar, kenyal"></label>
      </div>

      <div class="formgrid" style="grid-template-columns:1fr 1fr 1fr;margin-top:8px">
        <label class="field">Tgl Produksi<input type="date" name="tanggal_produksi"></label>
        <label class="field">Tgl Kedaluwarsa (FEFO)<input type="date" name="tanggal_kedaluwarsa"></label>
        <label class="field">Tgl Buka Kemasan<input type="date" name="tanggal_buka"></label>
      </div>

      {{-- Checklist Kepatuhan Modul 1 BGN --}}
      <div class="chk-grid">
        <b style="font-size:11.2px;color:var(--ink)">Verifikasi Kepatuhan Modul 1 BGN:</b>
        <label class="chk-item">
          <input type="hidden" name="sesuai_po" value="0">
          <input type="checkbox" name="sesuai_po" value="1" checked>
          <span>Kuantitas &amp; kualitas sesuai spesifikasi PO</span>
        </label>
        <label class="chk-item">
          <input type="hidden" name="kemasan_utuh" value="0">
          <input type="checkbox" name="kemasan_utuh" value="1" checked>
          <span>Kemasan / cangkang utuh (tidak bocor, menggembung, sobek, atau retak)</span>
        </label>
        <label class="chk-item">
          <input type="hidden" name="halal_ok" value="0">
          <input type="checkbox" name="halal_ok" value="1" checked>
          <span>Memiliki jaminan / sertifikat Halal (wajib daging, susu, &amp; bahan olahan)</span>
        </label>
        <label class="chk-item">
          <input type="hidden" name="bebas_bahaya_kimia" value="0">
          <input type="checkbox" name="bebas_bahaya_kimia" value="1" checked>
          <span>Bebas indikasi bahan kimia berbahaya (formalin, boraks, Rhodamin B)</span>
        </label>
        <label class="chk-item">
          <input type="hidden" name="wadah_food_grade" value="0">
          <input type="checkbox" name="wadah_food_grade" value="1" checked>
          <span>Dipindahkan ke wadah bersih food grade tertutup (bukan kemasan/kardus pemasok)</span>
        </label>
        <div id="m1-opsi-khusus"></div>
        <label class="chk-item" style="border-top:1px solid var(--line-2);padding-top:6px;margin-top:2px">
          <input type="hidden" name="dilaporkan_pemasok" value="0">
          <input type="checkbox" name="dilaporkan_pemasok" value="1">
          <span>Sudah dicatat &amp; dikabarkan ke pemasok (bila ada ketidaksesuaian PO/mutu)</span>
        </label>
        <label class="chk-item">
          <input type="hidden" name="masuk_stok" value="0">
          <input type="checkbox" name="masuk_stok" value="1">
          <span>Sekaligus catat mutasi <b>Stok Masuk (+FEFO)</b> jika lolos &amp; item stok dipilih</span>
        </label>
      </div>

      <label class="field" style="margin-top:8px">Catatan / Tindakan Korektif<input name="catatan" placeholder="Opsional (otomatis terisi evaluasi Modul 1)"></label>
      <button class="btn" type="submit" style="width:100%;justify-content:center;margin-top:12px">Simpan Penerimaan Modul 1</button>
    </form>
  </div>
  @endif
</div>

<script>
(function () {
  var rules = @json($modul1Komoditas);
  var sel = document.getElementById('m1-komoditas');
  var kondisi = document.getElementById('m1-kondisi');
  var titleEl = document.getElementById('m1-sop-title');
  var badgeEl = document.getElementById('m1-sop-badge');
  var hintEl = document.getElementById('m1-sop-hint');
  var harusEl = document.getElementById('m1-sop-harus');
  var larangEl = document.getElementById('m1-sop-larangan');
  var khususEl = document.getElementById('m1-opsi-khusus');
  if (!sel || !rules) return;

  function renderGuide() {
    var key = sel.value;
    var r = rules[key];
    if (!r) return;
    if (titleEl) titleEl.textContent = r.label;
    if (badgeEl) badgeEl.textContent = r.sop;
    if (hintEl) hintEl.textContent = 'Batas: ' + r.suhu_hint;
    if (kondisi && r.default_kondisi) kondisi.value = r.default_kondisi;

    if (harusEl) {
      harusEl.textContent = '';
      (r.harus || []).forEach(function (txt) {
        var li = document.createElement('li');
        li.textContent = txt;
        harusEl.appendChild(li);
      });
    }
    if (larangEl) {
      larangEl.textContent = '';
      (r.larangan || []).forEach(function (txt) {
        var li = document.createElement('li');
        li.textContent = txt;
        larangEl.appendChild(li);
      });
    }
    if (khususEl) {
      khususEl.textContent = '';
      var map = r.opsi_khusus || {};
      Object.keys(map).forEach(function (code) {
        var lbl = document.createElement('label');
        lbl.className = 'chk-item';
        var inp = document.createElement('input');
        inp.type = 'checkbox';
        inp.name = 'checklist[]';
        inp.value = code;
        inp.checked = true;
        var sp = document.createElement('span');
        sp.textContent = map[code];
        lbl.appendChild(inp);
        lbl.appendChild(sp);
        khususEl.appendChild(lbl);
      });
    }
  }

  sel.addEventListener('change', renderGuide);
  renderGuide();
})();
</script>
