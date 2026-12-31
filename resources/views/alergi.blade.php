@extends('layouts.shell')
@section('title','Alergi & Varian')
@section('content')
@php
  $boleh = fn (string $fitur) => \App\Services\Akses::boleh($fitur);
  $terpicuIds = collect($terpicu)->pluck('id')->all();
  $rp = fn ($v) => number_format((float) $v, 0, ',', '.');
  $terpicuCount = count($terpicu);
  $penggantiTerisi = collect($terpicuIds)->filter(fn ($id) => $pengganti->has($id))->count();
  $siapUnduh = $terpicuCount === 0 || $penggantiTerisi >= $terpicuCount;
@endphp

<div class="page-top">
  <div><h1>Alergi &amp; Varian</h1><p>Satu sumber data: PM alergi, menu pengganti, aturan per kategori, dan varian preeklampsia</p></div>
  <div class="actions">
    @if($tab === 'periksa')
      <form method="get" action="/alergi" style="margin:0">
        <input type="hidden" name="tab" value="periksa">
        <select name="hari" onchange="this.form.submit()" style="border:1px solid var(--line);border-radius:10px;padding:7px 10px;font:inherit;font-size:11.8px">
          @for($h = 1; $h <= $jumlah; $h++)<option value="{{ $h }}" @selected($h == $hari)>Hari {{ $h }}</option>@endfor
        </select>
      </form>
    @endif
    @if($boleh('gizi.tulis'))
      <a class="btn ghost" href="/master-alergen">Master alergen</a>
    @endif
    <a class="btn ghost" href="/export/alergi.xlsx?hari={{ $hari }}">Excel</a>
    <a class="btn" href="/export/alergi.pdf?hari={{ $hari }}">Unduh laporan</a>
  </div>
</div>

<div class="tabs">
  <a class="{{ $tab === 'periksa' ? 'on' : '' }}" href="/alergi?tab=periksa&hari={{ $hari }}"><i class="fa-solid fa-clipboard-check"></i> Pemeriksaan hari ini</a>
  <a class="{{ $tab === 'aturan' ? 'on' : '' }}" href="/alergi?tab=aturan"><i class="fa-solid fa-shield-heart"></i> Aturan &amp; varian</a>
</div>

@if($tab === 'periksa')
  <div class="stepper">
    <div class="step done"><b>1 · Data PM alergi</b>{{ $pm->count() }} PM di {{ $pm->pluck('lokasi')->unique()->count() }} lokasi ✓</div>
    <div class="step {{ $terpicuCount ? 'on' : 'done' }}"><b>2 · Periksa menu</b>{{ $terpicuCount }} terpicu hari {{ $hari }}</div>
    <div class="step {{ $siapUnduh ? 'done' : 'on' }}"><b>3 · Menu pengganti</b>{{ $terpicuCount ? ($penggantiTerisi.'/'.$terpicuCount.' terisi') : 'tidak diperlukan ✓' }}</div>
    <div class="step {{ $siapUnduh ? 'done' : '' }}"><b>4 · Unduh laporan</b>{{ $siapUnduh ? 'siap diunduh ✓' : 'lengkapi pengganti' }}</div>
  </div>

  @if($terpicuCount)
    <div class="alert {{ $siapUnduh ? 'info' : 'bad' }}">
      {{ $siapUnduh ? '✓' : '⚠' }} {{ $terpicuCount }} PM terpicu menu hari {{ $hari }} — {{ $menu->nama ?? '—' }}.
      Menu pengganti terisi: {{ $penggantiTerisi }}/{{ $terpicuCount }}.
    </div>
  @else
    <div class="alert ok">✓ Tidak ada PM terpicu pada menu hari {{ $hari }} — {{ $menu->nama ?? '—' }}.</div>
  @endif

  <div class="grid g-2-1">
    <div class="card">
      <div class="card-head"><div><h3>Penerima manfaat alergi</h3><div class="sub">Kategori PM dipakai sebagai dasar porsi · isi pengganti bagi PM yang terpicu</div></div></div>
      <div class="table-wrap"><table>
        <thead><tr><th>Nama</th><th>Kelas</th><th>Kategori PM</th><th>Lokasi</th><th>Alergen</th><th>Status</th><th>Pengganti (Hari {{ $hari }})</th></tr></thead>
        <tbody>
          @forelse($pm as $p)
            @php
              $isTerpicu = in_array($p->id, $terpicuIds);
              $pg = $pengganti->get($p->id);
            @endphp
            <tr>
              <td class="strong">{{ $p->nama }}</td>
              <td>{{ $p->kelas ?: '—' }}</td>
              <td>{{ $p->kategori ?? '—' }}</td>
              <td>{{ $p->lokasi }}</td>
              <td>@foreach($p->alergen as $a)<span class="chip red">{{ $a }}</span> @endforeach</td>
              <td>
                @if($isTerpicu)
                  <span class="chip red">× terpicu</span>
                @else
                  <span class="chip green">✓ aman</span>
                @endif
              </td>
              <td>
                @if($isTerpicu)
                  @if($boleh('menu.tulis'))
                    <form method="post" action="/alergi/pengganti" style="display:flex;gap:6px;align-items:center;min-width:190px">
                      @csrf
                      <input type="hidden" name="hari" value="{{ $hari }}">
                      <input type="hidden" name="pm_alergi_id" value="{{ $p->id }}">
                      <input name="menu_pengganti" value="{{ $pg->menu_pengganti ?? '' }}" placeholder="mis. Ayam panggang" required style="flex:1;min-width:120px;border:1px solid var(--line);border-radius:8px;padding:5px 8px;font:inherit;font-size:11.2px">
                      <button class="btn sm" type="submit">Simpan</button>
                    </form>
                  @else
                    <span class="{{ $pg ? 'strong' : 'muted' }}">{{ $pg->menu_pengganti ?? 'belum diisi' }}</span>
                  @endif
                @else
                  <span class="muted">—</span>
                @endif
              </td>
            </tr>
          @empty
            <tr><td colspan="7" class="empty">Belum ada PM alergi.</td></tr>
          @endforelse
        </tbody>
      </table></div>
      <div class="footnote">Pencocokan memakai nama bahan pada resep (termasuk tambahan 3B), bukan pengganti pemeriksaan medis.</div>
    </div>

    <div>
      @if($boleh('menu.tulis'))
      <div class="card">
        <div class="card-head"><div><h3>Tambah PM alergi</h3><div class="sub">Porsi mengikuti kategori PM</div></div></div>
        <form method="post" action="/pm-alergi">
          @csrf
          <label class="field">Nama<input name="nama" value="{{ old('nama') }}" required></label>
          <div class="formgrid" style="grid-template-columns:1fr 1fr;margin-top:8px">
            <label class="field">Kelas<input name="kelas" value="{{ old('kelas') }}" placeholder="2 / VII / balita"></label>
            <label class="field">Kategori PM
              <select name="kategori_id" required>
                @foreach($kategori as $k)<option value="{{ $k->id }}" @selected(old('kategori_id') == $k->id)>{{ $k->nama }}</option>@endforeach
              </select>
            </label>
          </div>
          <label class="field" style="margin-top:8px">Lokasi
            <select name="lokasi_id" required>
              @foreach($lokasi as $l)<option value="{{ $l->id }}" @selected(old('lokasi_id') == $l->id)>{{ $l->nama }}</option>@endforeach
            </select>
          </label>
          <div class="field" style="margin-top:10px">Alergen <span class="muted" style="font-weight:400">· pilih satu atau lebih</span></div>
          <div class="alergen-box {{ $alergen->count() > 10 ? 'is-long' : '' }}">
            @foreach($alergen as $a)
              <label class="alergen-item">
                <input type="checkbox" name="alergen[]" value="{{ $a->id }}">
                <span>{{ $a->nama }}</span>
              </label>
            @endforeach
          </div>
          @if($alergen->count() > 10)
            <button type="button" class="alergen-more" onclick="
              var box=document.querySelector('.alergen-box');
              var more=box.classList.toggle('open');
              this.textContent = more ? 'Sembunyikan sebagian' : 'Tampilkan semua ({{ $alergen->count() }})';
            ">Tampilkan semua ({{ $alergen->count() }})</button>
          @endif
          <button class="btn" style="width:100%;justify-content:center">Simpan PM</button>
        </form>
        <div class="footnote">Alergen baru bisa ditambahkan di menu Master Alergen.</div>
      </div>
      @endif

      <div class="card" style="margin-top:14px">
        <div class="card-head"><div><h3>Hasil pemeriksaan</h3><div class="sub">Menu hari {{ $hari }}</div></div></div>
        @forelse($terpicu as $t)
          @php $pg = $pengganti->get($t->id); @endphp
          <div class="item">
            <div class="thumb">!</div>
            <div>
              <b>{{ $t->nama }}</b>
              <small>Terpicu: {{ implode(', ', $t->bahan) }}@if($pg) · Pengganti: {{ $pg->menu_pengganti }}@endif</small>
            </div>
            <div class="right"><span class="badge {{ $pg ? 'up' : 'down' }}">{{ $pg ? 'siap' : 'terpicu' }}</span></div>
          </div>
        @empty
          <div class="empty">Tidak ada benturan bahan.</div>
        @endforelse
      </div>
    </div>
  </div>

@else
  <div class="alert ok" style="margin-bottom:14px">
    <b>Dari mana datanya?</b> Aturan alergi per kategori dihitung dari <b>Master Alergen → relasi alergen–bahan</b> dan <b>PM alergi</b> di tab Pemeriksaan.
    Menambah PM atau mengubah relasi alergen bahan langsung mengubah tabel ini.
  </div>

  <div class="grid g-2">
    <div class="card" style="border-left:4px solid #FF5C6C">
      <div class="card-head"><div><h3>Alergi per kategori</h3><div class="sub">Agregasi PM alergi → kategori → alergen</div></div><div class="right"><span class="chip red">{{ $aturan->pluck('kategori')->unique()->count() }} kategori</span></div></div>
      <div class="table-wrap"><table class="tbl-compact">
        <thead><tr><th>Kategori</th><th>Alergen</th><th>Bahan dihindari</th><th class="num">PM</th></tr></thead>
        <tbody>
          @forelse($aturan as $a)
            <tr>
              <td class="strong">{{ $a->kategori }}</td>
              <td><span class="chip red">{{ $a->alergen }}</span></td>
              <td class="muted" style="font-size:11px">{{ $a->bahan ? implode(', ', $a->bahan) : 'belum dipetakan' }}</td>
              <td class="num">{{ $a->pm }}</td>
            </tr>
          @empty
            <tr><td colspan="4" class="empty">Belum ada PM alergi.</td></tr>
          @endforelse
        </tbody>
      </table></div>
      <div class="footnote">Bahan dihindari berasal dari pemetaan alergen → bahan di Master Alergen.</div>
    </div>

    <div class="card" style="border-left:4px solid #22A6FF">
      <div class="card-head"><div><h3>{{ $pre->nama ?? 'Preeklampsia' }}</h3><div class="sub">Batas natrium {{ $rp($natriumMax) }} mg per porsi</div></div><div class="right"><span class="chip sky">1 kategori</span></div></div>
      <div class="list">
        <div class="item"><div><b>Target energi</b><small>per porsi</small></div><div class="right"><span class="badge info">{{ $rp($pre->target_energi ?? 765) }} kkal</span></div></div>
        <div class="item"><div><b>Target protein</b><small>per porsi</small></div><div class="right"><span class="badge info">{{ number_format($pre->target_protein ?? 22.5, 1, ',', '.') }} g</span></div></div>
        <div class="item"><div><b>Natrium maksimum</b><small>ambang aplikasi</small></div><div class="right"><span class="badge warn">{{ $rp($natriumMax) }} mg</span></div></div>
        <div class="item"><div><b>Dilarang</b><small>garam meja, kecap, penyedap, ikan asin, kerupuk</small></div><div class="right"><span class="chip red">ketat</span></div></div>
      </div>
      <div class="alert warn" style="margin-top:12px">Menu siklus standar belum otomatis rendah natrium. Periksa tabel di bawah.</div>
    </div>
  </div>

  <div class="card" style="margin-top:14px">
    <div class="card-head"><div><h3>Pemeriksaan menu preeklampsia — {{ $jumlah }} hari</h3><div class="sub">Dihitung dari komposisi menu yang berlaku</div></div>@if($boleh('gizi.lihat'))<div class="right"><a class="link" href="/komposisi?kategori={{ $pre->id ?? '' }}">Lihat komposisi →</a></div>@endif</div>
    <div class="table-wrap"><table class="tbl-compact">
      <thead><tr><th>Hari</th><th>Menu</th><th class="num">Energi</th><th class="num">Natrium</th><th>Status</th></tr></thead>
      <tbody>
        @forelse($menuPre as $m)
          <tr>
            <td class="strong">{{ $m['hari'] }}</td>
            <td>{{ $m['menu'] }}</td>
            <td class="num">{{ $rp($m['energi']) }} kkal</td>
            <td class="num">{{ $rp($m['natrium']) }} mg</td>
            <td>@if($m['aman'])<span class="chip green">✓ aman</span>@else<span class="chip red">× lewat batas</span>@endif</td>
          </tr>
        @empty
          <tr><td colspan="5" class="empty">Belum ada menu untuk dihitung.</td></tr>
        @endforelse
      </tbody>
    </table></div>
    <div class="footnote">Status aman bila natrium per porsi ≤ {{ $rp($natriumMax) }} mg.</div>
  </div>

  @if(!empty($modeBaru))
  <div class="card" style="margin-top:14px;border-left:4px solid #12B981">
    <div class="card-head">
      <div><h3>Distribusi Kelompok Prioritas 3B (Juknis BGN 2026)</h3><div class="sub">Ibu Hamil, Ibu Menyusui, dan Balita Non-PAUD · intervensi 1.000 HPK</div></div>
      <div class="right"><span class="chip green">{{ $rp($porsi3b ?? 0) }} penerima 3B</span></div>
    </div>
    <div class="grid g-3">
      <div><b style="font-size:12px">Jadwal 2× seminggu</b><p class="card-desc">Distribusi terjadwal <b>{{ $regulasi['jadwal_3b'] ?? 'Senin & Kamis' }}</b> bersama kader Posyandu / TPK (diantar atau diambil di pos layanan).</p></div>
      <div><b style="font-size:12px">Kombinasi paket 3B</b><p class="card-desc">Makanan lengkap siap santap <b>+</b> paket sehat pendukung (telur, buah, minuman khusus bumil/busui, atau MPASI bertekstur untuk baduta).</p></div>
      <div><b style="font-size:12px">Kepatuhan cakupan SPPG</b><p class="card-desc">BGN memantau aktif cakupan 3B tiap SPPG. Pastikan data penerima 3B &amp; tambahan menu 3B selalu tercatat di siklus.</p></div>
    </div>
  </div>
  @endif

  <div class="card" style="margin-top:14px">
    <div class="card-head"><div><h3>Cara kerja dua lapis</h3><div class="sub">Pemeriksaan per PM vs aturan per kategori</div></div></div>
    <div class="grid g-3">
      <div><b style="font-size:12px">Pemeriksaan hari ini</b><p class="card-desc">Per <b>individu PM</b> dan per <b>hari menu</b>: bahan menu hari itu dicocokkan dengan alergen tiap PM, lalu ditandai siapa yang terpicu.</p></div>
      <div><b style="font-size:12px">Aturan &amp; varian</b><p class="card-desc">Per <b>kategori</b>: alergen yang harus dihindari, bahan yang mengandung alergen itu, serta varian preeklampsia rendah natrium.</p></div>
      <div><b style="font-size:12px">Satu sumber data</b><p class="card-desc">Keduanya memakai master alergen, relasi alergen–bahan, dan kategori PM yang sama — kini dalam satu halaman bertab.</p></div>
    </div>
  </div>
@endif

@endsection
