@php
  $bolehRencana = in_array(\App\Services\Akses::peran(), ['admin', 'gizi', 'pengawas'], true);
  $meta = $rencana['meta'];
  $bukti = $rencana['bukti'];
@endphp

<div class="card" style="margin-bottom:14px;border-left:4px solid #7B4DFF">
  <div class="card-head">
    <div>
      <h3>Dokumen Induk Rencana HACCP 12 Langkah Otomatis</h3>
      <div class="sub">Disusun otomatis menurut Codex CXC 1-1969 rev. 2022 &amp; Perban BGN 4/2026 dari siklus aktif ({{ $rencana['siklus']->nama }}), {{ count($rencana['analisisBahan']) }} bahan, {{ number_format($rencana['totalPorsi'], 0, ',', '.') }} porsi, 6 CCP, 16 PRP &amp; bukti log nyata 30 hari terakhir.</div>
    </div>
    <div class="right" style="display:flex;gap:8px;flex-wrap:wrap">
      <a class="btn" href="/export/rencana-haccp.pdf?siklus_id={{ $rencana['siklus']->id }}&dari={{ $rencana['dari'] }}&sampai={{ $rencana['sampai'] }}">
        <i class="fa-solid fa-file-pdf"></i> Cetak PDF Rencana HACCP (12 Langkah)
      </a>
    </div>
  </div>

  <div class="kpis" style="margin-bottom:0">
    <div class="kpi" style="--tint:var(--lilac);--accent:var(--violet)"><div class="top"><span class="lbl">Menu &amp; Bahan</span></div><div class="val">{{ $rencana['menuHari']->count() }} / {{ count($rencana['analisisBahan']) }}</div><div class="meta">hari menu · bahan dianalisis otomatis</div></div>
    <div class="kpi" style="--tint:var(--mint);--accent:var(--emerald)"><div class="top"><span class="lbl">Alergen &amp; PM</span></div><div class="val">{{ count($rencana['alergenDiMenu']) }} jenis</div><div class="meta">{{ $rencana['pmAlergiSummary']->sum('jml') }} catatan PM alergi terdata</div></div>
    <div class="kpi" style="--tint:var(--skybg);--accent:var(--sky)"><div class="top"><span class="lbl">Log Suhu (30 hr)</span></div><div class="val">{{ $bukti['suhu_masak'] + $bukti['suhu_pendinginan'] + $bukti['suhu_pemorsian'] }}</div><div class="meta">{{ $bukti['suhu_ruang'] }} ruang · {{ $bukti['kalibrasi'] }} kalibrasi · {{ $bukti['organoleptik'] }} organoleptik</div></div>
    <div class="kpi" style="--tint:var(--rosebg);--accent:var(--rose)"><div class="top"><span class="lbl">Deviasi (30 hr)</span></div><div class="val">{{ $bukti['haccp_deviasi'] }}</div><div class="meta">{{ $bukti['haccp_tertutup'] }} deviasi sudah ditutup</div></div>
  </div>
</div>

<div class="grid g-2" style="margin-bottom:14px">
  {{-- Checklist Kelengkapan 12 Langkah --}}
  <div class="card">
    <div class="card-head"><div><h3>Kelengkapan 12 Langkah HACCP</h3><div class="sub">5 langkah awal + 7 prinsip HACCP</div></div></div>
    <div class="table-wrap"><table class="tbl-compact">
      <thead><tr><th>#</th><th>Langkah</th><th>Status</th><th>Ringkasan</th></tr></thead>
      <tbody>
        @foreach($rencana['checklist12'] as $c)
          <tr>
            <td>{{ $c['no'] }}</td>
            <td class="strong">{{ $c['judul'] }}</td>
            <td>
              <span class="chip {{ $c['status'] === 'Lengkap' ? 'green' : ($c['status'] === 'Perlu dicek ulang' ? 'orange' : 'sky') }}">{{ $c['status'] }}</span>
            </td>
            <td class="muted">{{ $c['ket'] }}</td>
          </tr>
        @endforeach
      </tbody>
    </table></div>
  </div>

  {{-- Form Kelengkapan Tim, Konfirmasi Diagram, Validasi & Revisi --}}
  <div class="card">
    <div class="card-head"><div><h3>Lengkapi Langkah 1, 5, 11 &amp; 12</h3><div class="sub">Isi pelatihan tim, konfirmasi dapur, validasi &amp; riwayat revisi agar 12/12 langkah berstatus Lengkap</div></div></div>
    @if($bolehRencana)
      <form method="post" action="/haccp/rencana-meta">
        @csrf
        <div class="formgrid" style="grid-template-columns:1fr 1fr">
          <label class="field">Periode Dari<input type="date" name="periode_dari" value="{{ $rencana['dari'] }}" required></label>
          <label class="field">Periode Sampai<input type="date" name="periode_sampai" value="{{ $rencana['sampai'] }}" required></label>
        </div>

        <div style="margin-top:10px;font-size:11.8px;font-weight:700">Langkah 1 — Tim HACCP &amp; Pelatihan</div>
        @foreach($rencana['tim'] as $idx => $t)
          <div class="formgrid" style="grid-template-columns:1fr 1fr;margin-top:6px;padding:8px;border:1px solid var(--line);border-radius:10px;background:var(--bg)">
            <label class="field">Nama<input name="tim_nama[]" value="{{ $t['nama'] }}"></label>
            <label class="field">Jabatan / Peran<input name="tim_jabatan[]" value="{{ $t['jabatan'] }}"></label>
            <label class="field">Tanggung Jawab<input name="tim_tugas[]" value="{{ $t['tugas'] }}"></label>
            <label class="field">Pelatihan / Keahlian<input name="tim_pelatihan[]" value="{{ $t['pelatihan'] ?? '' }}" placeholder="Mis. Pelatihan Higiene & HACCP BGN"></label>
          </div>
        @endforeach

        <div class="formgrid" style="grid-template-columns:1fr 1fr;margin-top:10px">
          <label class="field">Langkah 5 · Tgl Konfirmasi Dapur<input type="date" name="diagram_dikonfirmasi_tgl" value="{{ $meta->diagram_dikonfirmasi_tgl ?? '' }}"></label>
          <label class="field">Dicek Oleh<input name="diagram_dikonfirmasi_oleh" value="{{ $meta->diagram_dikonfirmasi_oleh ?? '' }}" placeholder="Ketua Tim / Ahli Gizi"></label>
        </div>
        <label class="field" style="margin-top:6px">Temuan / Penyesuaian Diagram Alir<input name="diagram_temuan" value="{{ $meta->diagram_temuan ?? '' }}" placeholder="Sesuai kondisi dapur SPPG"></label>

        <div class="formgrid" style="grid-template-columns:1fr 1fr;margin-top:10px">
          <label class="field">Langkah 11 · Tgl Validasi Tim<input type="date" name="validasi_tgl" value="{{ $meta->validasi_tgl ?? '' }}"></label>
          <label class="field">Divalidasi Oleh<input name="validasi_oleh" value="{{ $meta->validasi_oleh ?? '' }}" placeholder="Tim HACCP SPPG"></label>
        </div>
        <label class="field" style="margin-top:6px">Langkah 12 · Tambah Catatan Revisi Baru<input name="revisi_baru" placeholder="Mis. Rev 1.0 — Penyusunan awal & validasi 6 CCP"></label>

        <button class="btn sm" type="submit" style="width:100%;justify-content:center;margin-top:12px">Simpan Kelengkapan Rencana HACCP</button>
      </form>
    @else
      <div class="empty">Hanya Admin, Ahli Gizi, dan Pengawas HACCP yang dapat mengubah metadata Rencana HACCP.</div>
    @endif
  </div>
</div>

{{-- Ringkasan 6 CCP --}}
<div class="card">
  <div class="card-head"><div><h3>Ringkasan 6 Titik Kendali Kritis (CCP 1 – CCP 6)</h3><div class="sub">Ditetapkan via Pohon Keputusan P1–P4 Codex 2022 · tercetak lengkap bersama 16 PRP &amp; Acuan Lab pada PDF Rencana HACCP</div></div></div>
  <div class="table-wrap"><table class="tbl-compact">
    <thead><tr><th>CCP</th><th>Tahap</th><th>Batas Kritis (BGN 4/2026)</th><th>Tindakan Perbaikan</th></tr></thead>
    <tbody>
      @foreach($rencana['ccps'] as $c)
        <tr>
          <td style="white-space:nowrap;width:1%"><span class="chip violet">{{ $c['kode'] }}</span></td>
          <td class="strong">{{ $c['tahap'] }}</td>
          <td>{{ $c['batas'] }}</td>
          <td class="muted">{{ $c['koreksi'] }}</td>
        </tr>
      @endforeach
    </tbody>
  </table></div>
</div>
