@extends('layouts.shell')
@section('title','Master Penerima')
@section('content')

<div class="page-top">
  <div><h1>Master Penerima Manfaat</h1><p>Sekolah &amp; Posyandu binaan beserta jumlah penerima per kategori</p></div>
  <div class="actions">
    @if(\App\Services\Akses::boleh('master.tulis'))
      <button class="btn ghost" onclick="document.getElementById('form-lokasi').scrollIntoView({behavior:'smooth'})">+ Sekolah / Posyandu</button>
      <button class="btn" onclick="document.getElementById('form-pm').scrollIntoView({behavior:'smooth'})">+ Tambah penerima</button>
    @endif
  </div>
</div>

<div class="kpis">
  <div class="kpi" style="--tint:var(--lilac);--accent:var(--violet)"><div class="top"><span class="lbl">Lokasi</span></div><div class="val">{{ $lokasi->count() }}</div><div class="meta">{{ $lokasi->where('jenis','sekolah')->count() }} sekolah · {{ $lokasi->where('jenis','posyandu')->count() }} posyandu</div><div class="ico-r"><i class="fa-solid fa-location-dot"></i></div></div>
  <div class="kpi" style="--tint:var(--skybg);--accent:var(--sky)"><div class="top"><span class="lbl">Total penerima</span></div><div class="val">{{ number_format($total['total'], 0, ',', '.') }}</div><div class="meta">{{ $total['per_kategori']->count() }} kategori terpakai</div><div class="ico-r"><i class="fa-solid fa-users"></i></div></div>
  <div class="kpi" style="--tint:var(--mint);--accent:var(--emerald)"><div class="top"><span class="lbl">Kategori</span></div><div class="val">{{ $kategori->count() }}</div><div class="meta">master kategori</div><div class="ico-r"><i class="fa-solid fa-layer-group"></i></div></div>
  <div class="kpi" style="--tint:var(--lemon);--accent:var(--amber)"><div class="top"><span class="lbl">PM alergi</span></div><div class="val">{{ $lokasi->sum('alergi') }}</div><div class="meta">perlu dicek harian</div><div class="ico-r"><i class="fa-solid fa-triangle-exclamation"></i></div></div>
</div>

<div class="card">
  <div class="card-head"><div><h3>Daftar lokasi &amp; penerima</h3><div class="sub">Setiap baris = satu kategori pada satu lokasi</div></div><div class="right"><span class="chip violet">{{ $lokasi->count() }} lokasi</span></div></div>
  <div class="table-wrap"><table class="tbl-compact">
    <thead><tr><th>Lokasi</th><th>Kategori PM</th><th class="num">Jumlah</th><th class="num">PM alergi</th><th>Aksi</th></tr></thead>
    <tbody>
      @forelse($lokasi as $l)
        <tr class="row-group">
          <td class="strong" rowspan="{{ max($l->baris->count(),1) + 1 }}">
            {{ $l->nama }}
            <div class="muted" style="font-weight:400">{{ ucfirst($l->jenis) }} · pagu Rp {{ number_format($l->pagu_harian, 0, ',', '.') }}</div>
            @if($l->alamat)<div class="muted" style="font-weight:400;font-size:10.5px">{{ $l->alamat }}</div>@endif
            @if(\App\Services\Akses::boleh('master.tulis'))
              <div style="margin-top:6px;display:flex;gap:6px;flex-wrap:wrap">
                <details style="font-weight:400;font-size:11px">
                  <summary style="cursor:pointer;color:var(--violet);font-weight:700">Ubah lokasi</summary>
                  <form method="post" action="/lokasi/{{ $l->id }}" style="margin-top:6px;display:grid;gap:6px;min-width:200px">
                    @csrf
                    <input name="nama" value="{{ $l->nama }}" required placeholder="Nama sekolah / posyandu" style="border:1px solid var(--line);border-radius:8px;padding:5px 7px;font:inherit">
                    <select name="jenis" style="border:1px solid var(--line);border-radius:8px;padding:5px 7px;font:inherit">
                      <option value="sekolah" @selected($l->jenis === 'sekolah')>Sekolah</option>
                      <option value="posyandu" @selected($l->jenis === 'posyandu')>Posyandu</option>
                    </select>
                    <input name="alamat" value="{{ $l->alamat }}" placeholder="Alamat" style="border:1px solid var(--line);border-radius:8px;padding:5px 7px;font:inherit">
                    <input type="number" name="pagu_harian" value="{{ $l->pagu_harian }}" min="0" placeholder="Pagu harian (Rp)" style="border:1px solid var(--line);border-radius:8px;padding:5px 7px;font:inherit">
                    <button class="btn sm" type="submit">Simpan</button>
                  </form>
                </details>
                @if($l->baris->isEmpty() && ($l->alergi ?? 0) === 0)
                  <form method="post" action="/lokasi/{{ $l->id }}/hapus" style="margin:0" onsubmit="return confirm('Hapus {{ $l->nama }}?')">
                    @csrf
                    <button type="submit" style="border:0;background:transparent;color:#C2273C;font-size:11px;font-weight:700;cursor:pointer;padding:0">Hapus</button>
                  </form>
                @endif
              </div>
            @endif
          </td>
          <td colspan="4" class="muted">Total {{ number_format($l->total, 0, ',', '.') }} porsi · {{ $l->baris->count() }} kategori</td>
        </tr>
        @forelse($l->baris as $b)
          <tr>
            <td>{{ $b->kategori }}</td>
            <td class="num">{{ number_format($b->jumlah, 0, ',', '.') }}</td>
            <td class="num">{{ $b->alergi ?? 0 }}</td>
            <td><div class="act-row">
              <x-act type="view" :href="'/master-penerima/'.$b->id" />
              <x-act type="edit" :href="'/master-penerima/'.$b->id" fitur="master.tulis" />
              <x-act type="delete" :action="'/penerima-kategori/'.$b->id.'/hapus'" confirm="Hapus baris penerima ini?" fitur="master.tulis" />
            </div></td>
          </tr>
        @empty
          <tr><td colspan="4" class="empty">Belum ada penerima pada lokasi ini.</td></tr>
        @endforelse
      @empty
        <tr><td colspan="5" class="empty">Belum ada Sekolah atau Posyandu terdaftar. Tambahkan terlebih dahulu melalui form "Tambah Sekolah / Posyandu" di bawah.</td></tr>
      @endforelse
    </tbody>
  </table></div>
  <div class="footnote">Hapus hanya berhasil bila tidak ada PM alergi yang terkait pada lokasi &amp; kategori tersebut.</div>
</div>

@if(\App\Services\Akses::boleh('master.tulis'))
<div class="grid g-2" style="margin-top:14px">
  <div class="card" id="form-lokasi">
    <div class="card-head"><div><h3>Tambah Sekolah / Posyandu</h3><div class="sub">Daftarkan lokasi layanan SPPG (khusus Sekolah atau Posyandu)</div></div></div>
    <form method="post" action="/lokasi">
      @csrf
      <div class="formgrid" style="grid-template-columns:1fr 1fr">
        <label class="field">Nama Sekolah / Posyandu<input name="nama" placeholder="mis. SDN 01 Harapan / Posyandu Mawar" required></label>
        <label class="field">Jenis
          <select name="jenis" required>
            <option value="sekolah">Sekolah</option>
            <option value="posyandu">Posyandu</option>
          </select>
        </label>
        <label class="field">Alamat<input name="alamat" placeholder="Alamat lengkap lokasi"></label>
        <label class="field">Pagu harian (Rp · opsional)<input type="number" name="pagu_harian" min="0" value="0"></label>
      </div>
      <button class="btn" style="margin-top:12px">Simpan lokasi</button>
    </form>
  </div>

  <div class="card" id="form-pm">
    <div class="card-head"><div><h3>Tambah / ubah penerima</h3><div class="sub">Kombinasi lokasi + kategori yang sudah ada akan diperbarui</div></div></div>
    @if($lokasi->isEmpty())
      <div class="alert info" style="margin-bottom:0">Tambahkan minimal satu <b>Sekolah</b> atau <b>Posyandu</b> di sebelah kiri terlebih dahulu untuk mengisi jumlah penerima manfaat.</div>
    @else
    <form method="post" action="/penerima-kategori">
      @csrf
      <div class="formgrid" style="grid-template-columns:1fr 1fr">
        <label class="field">Lokasi
          <select name="lokasi_id" required>
            @foreach($lokasi as $l)<option value="{{ $l->id }}">{{ $l->nama }} ({{ ucfirst($l->jenis) }})</option>@endforeach
          </select>
        </label>
        <label class="field">Kategori PM
          <select name="kategori_id" required>
            @foreach($kategori as $k)<option value="{{ $k->id }}">{{ $k->nama }}</option>@endforeach
          </select>
        </label>
        <label class="field">Jumlah<input type="number" name="jumlah" min="0" value="0" required></label>
        <div class="field" style="justify-content:flex-end"><button class="btn" style="justify-content:center">Simpan</button></div>
      </div>
    </form>
    @endif
  </div>
</div>
@endif

@endsection
