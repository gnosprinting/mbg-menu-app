@php
  $boleh = fn (string $fitur) => \App\Services\Akses::boleh($fitur);
@endphp

{{-- 1. Uji Organoleptik (SOP #23 — SNI 01-2346-2006) --}}
<div class="grid g-2-1" style="margin-bottom:14px">
  <div class="card">
    <div class="card-head">
      <div>
        <h3>1. Uji Organoleptik (SOP #23 · SNI 01-2346-2006)</h3>
        <div class="sub">Skor 1–5 (Warna, Aroma, Rasa, Tekstur) · skor ≤ 2 otomatis menandai <b>TIDAK AMAN</b> (tarik/ganti menu sesuai SOP #27)</div>
      </div>
      <span class="chip violet">{{ $organoleptik->count() }} uji</span>
    </div>
    <div class="table-wrap"><table class="tbl-compact">
      <thead><tr><th>Tanggal &amp; Tahap</th><th>Makanan</th><th>W / A / R / T</th><th>Kesimpulan</th><th>Keterangan</th></tr></thead>
      <tbody>
        @forelse($organoleptik as $o)
          <tr>
            <td style="white-space:nowrap">
              {{ \Illuminate\Support\Carbon::parse($o->tanggal)->translatedFormat('j M Y') }}
              @php
                $tahapOrgLbl = [
                  'saat_penerimaan' => 'Saat Penerimaan Bahan (Modul 1)',
                  'sebelum_antar' => 'Sebelum Pengantaran (SPPG)',
                  'saat_tiba' => 'Saat Tiba (Sekolah)',
                  'sebelum_konsumsi' => 'Sebelum Dikonsumsi',
                ][$o->tahap] ?? str_replace('_', ' ', ucfirst($o->tahap));
              @endphp
              <div class="muted" style="font-size:10.5px">{{ $tahapOrgLbl }} · {{ $o->lokasi_nama }}</div>
            </td>
            <td class="strong">{{ $o->nama_makanan }}</td>
            <td style="white-space:nowrap"><b>{{ $o->skor_warna }}</b> / <b>{{ $o->skor_aroma }}</b> / <b>{{ $o->skor_rasa }}</b> / <b>{{ $o->skor_tekstur }}</b></td>
            <td><span class="chip {{ $o->kesimpulan === 'aman' ? 'green' : 'red' }}">{{ $o->kesimpulan === 'aman' ? '✓ AMAN' : '× TIDAK AMAN' }}</span></td>
            <td class="muted">{{ $o->keterangan ?: '—' }}</td>
          </tr>
        @empty
          <tr><td colspan="5" class="empty">Belum ada catatan uji organoleptik.</td></tr>
        @endforelse
      </tbody>
    </table></div>
  </div>

  @if($boleh('haccp.tulis'))
  <div class="card">
    <div class="card-head"><div><h3>Catat Uji Organoleptik</h3><div class="sub">Skala 1 (buruk) s/d 5 (sangat baik)</div></div></div>
    <form method="post" action="/haccp/organoleptik">
      @csrf
      <div class="formgrid" style="grid-template-columns:1fr 1fr">
        <label class="field">Tanggal<input type="date" name="tanggal" value="{{ now()->toDateString() }}" required></label>
        <label class="field">Tahap Uji
          <select name="tahap">
            <option value="saat_penerimaan">Saat Penerimaan Bahan Baku (Modul 1)</option>
            <option value="sebelum_antar" selected>Sebelum Pengantaran (SPPG)</option>
            <option value="saat_tiba">Saat Tiba (Sekolah/Posyandu)</option>
            <option value="sebelum_konsumsi">Sebelum Dikonsumsi</option>
          </select>
        </label>
      </div>
      <div class="formgrid" style="grid-template-columns:1fr 1fr;margin-top:8px">
        <label class="field">Lokasi<input name="lokasi_nama" value="Dapur SPPG"></label>
        <label class="field">Nama Makanan<input name="nama_makanan" placeholder="Ayam semur kecap" required></label>
      </div>
      <div class="formgrid" style="grid-template-columns:repeat(4,1fr);margin-top:8px">
        <label class="field">Warna<input type="number" name="skor_warna" value="5" min="1" max="5" required></label>
        <label class="field">Aroma<input type="number" name="skor_aroma" value="5" min="1" max="5" required></label>
        <label class="field">Rasa<input type="number" name="skor_rasa" value="5" min="1" max="5" required></label>
        <label class="field">Tekstur<input type="number" name="skor_tekstur" value="5" min="1" max="5" required></label>
      </div>
      <label class="field" style="margin-top:8px">Keterangan<input name="keterangan" placeholder="Warna cerah, aroma segar, rasa pas"></label>
      <button class="btn sm" type="submit" style="width:100%;justify-content:center;margin-top:10px">Simpan Uji Organoleptik</button>
    </form>
  </div>
  @endif
</div>

{{-- 2. Bank Sampel Makanan (SOP #23) --}}
<div class="grid g-2-1">
  <div class="card">
    <div class="card-head">
      <div>
        <h3>2. Bank Sampel Makanan (SOP #23)</h3>
        <div class="sub">Wajib simpan sampel min. 100 g tiap menu dalam plastik klip steril di chiller 2–8 °C selama 3 × 24 jam</div>
      </div>
      <span class="chip violet">{{ $sampel->count() }} sampel</span>
    </div>
    <div class="table-wrap"><table class="tbl-compact">
      <thead><tr><th>Tanggal</th><th>Menu Sampel</th><th>Berat / Suhu</th><th>Simpan s/d</th><th>Status</th></tr></thead>
      <tbody>
        @forelse($sampel as $s)
          <tr>
            <td style="white-space:nowrap">{{ \Illuminate\Support\Carbon::parse($s->tanggal)->translatedFormat('j M Y') }} <span class="muted">· Antar #{{ $s->pengantaran_ke }}</span></td>
            <td class="strong">{{ $s->nama_makanan }}</td>
            <td>{{ $s->berat_gram }} g · <b>{{ number_format((float)$s->suhu_simpan, 1, ',', '.') }} °C</b></td>
            <td style="white-space:nowrap">{{ \Illuminate\Support\Carbon::parse($s->disimpan_sampai)->translatedFormat('j M Y') }}</td>
            <td>
              @if($boleh('haccp.tulis'))
                <form method="post" action="/haccp/sampel/{{ $s->id }}/status" style="margin:0">
                  @csrf
                  <select name="status" onchange="this.form.submit()" style="border:1px solid var(--line);border-radius:8px;padding:4px 7px;font:inherit;font-size:11px">
                    <option value="tersimpan" @selected($s->status === 'tersimpan')>Tersimpan</option>
                    <option value="dimusnahkan" @selected($s->status === 'dimusnahkan')>Dimusnahkan (&gt;3 hr)</option>
                    <option value="diuji_lab" @selected($s->status === 'diuji_lab')>Dikirim Uji Lab</option>
                  </select>
                </form>
              @else
                <span class="chip {{ $s->status === 'tersimpan' ? 'green' : ($s->status === 'diuji_lab' ? 'red' : 'sky') }}">{{ strtoupper($s->status) }}</span>
              @endif
            </td>
          </tr>
        @empty
          <tr><td colspan="5" class="empty">Belum ada catatan bank sampel makanan.</td></tr>
        @endforelse
      </tbody>
    </table></div>
  </div>

  @if($boleh('haccp.tulis'))
  <div class="card">
    <div class="card-head"><div><h3>Simpan Bank Sampel</h3><div class="sub">Otomatis hitung simpan 3 hari (+72 jam)</div></div></div>
    <form method="post" action="/haccp/sampel">
      @csrf
      <div class="formgrid" style="grid-template-columns:1fr 1fr">
        <label class="field">Tanggal<input type="date" name="tanggal" value="{{ now()->toDateString() }}" required></label>
        <label class="field">Pengantaran Ke-<input type="number" name="pengantaran_ke" value="1" min="1" max="5" required></label>
      </div>
      <label class="field" style="margin-top:8px">Nama Makanan Sampel<input name="nama_makanan" placeholder="Nasi + Ayam semur + Tahu + Tumis buncis" required></label>
      <div class="formgrid" style="grid-template-columns:1fr 1fr;margin-top:8px">
        <label class="field">Berat (gram · min 100)<input type="number" name="berat_gram" value="100" min="50" required></label>
        <label class="field">Suhu Chiller (°C · 2–8)<div class="temp-wrap"><input type="text" inputmode="decimal" name="suhu_simpan" id="smp-suhu" value="3.5" required><button type="button" class="sign-btn" data-toggle-sign="#smp-suhu" title="Ubah tanda minus (−/+)">±</button></div></label>
      </div>
      <label class="field" style="margin-top:8px">Catatan<input name="catatan" placeholder="Plastik klip steril berlabel"></label>
      <button class="btn sm" type="submit" style="width:100%;justify-content:center;margin-top:10px">Catat Bank Sampel</button>
    </form>
  </div>
  @endif
</div>
