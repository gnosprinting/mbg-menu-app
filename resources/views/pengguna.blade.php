@extends('layouts.shell')
@section('title','Pengguna')
@section('content')
@php
  $kelola = \App\Services\Akses::boleh('pengguna.kelola');
  $label = ['admin'=>'Admin SPPG','gizi'=>'Ahli Gizi','dapur'=>'Petugas Dapur','pengawas'=>'Pengawas','akuntan'=>'Akuntan'];
  $planLabel = \App\Services\Plan::label();
  $maxUsers = \App\Services\Plan::maxUsers();
  $activeUsers = $users->where('aktif', true)->count();
  $canAdd = \App\Services\Plan::canAddUser();
@endphp

<div class="page-top">
  <div>
    <h1>Pengguna &amp; Peran</h1>
    <p>{{ $users->count() }} akun ({{ $activeUsers }} aktif{{ $maxUsers !== null ? ' / maks '.$maxUsers : ' · tak terbatas' }}) · {{ $planLabel }}</p>
  </div>
  @if($kelola)
    <div class="actions">
      <span class="chip {{ $canAdd ? 'violet' : 'orange' }}">{{ $planLabel }}</span>
      @if($canAdd)
        <button class="btn" onclick="document.getElementById('form-user').scrollIntoView({behavior:'smooth'})">+ Undang pengguna</button>
      @endif
    </div>
  @endif
</div>

<div class="card">
  <div class="card-head"><div><h3>Daftar pengguna</h3><div class="sub">Status nonaktif tidak bisa masuk</div></div></div>
  <div class="table-wrap"><table>
    <thead><tr><th>Nama</th><th>Email</th><th>Peran</th><th>Lokasi</th><th>Status</th><th>Aksi</th></tr></thead>
    <tbody>
      @foreach($users as $u)
        <tr>
          <td class="strong">{{ $u->name }}</td>
          <td>{{ $u->email }}</td>
          <td><span class="chip {{ $u->peran==='admin'?'violet':($u->peran==='gizi'?'green':($u->peran==='dapur'?'orange':($u->peran==='akuntan'?'sky':'red'))) }}">{{ $label[$u->peran] ?? $u->peran }}</span></td>
          <td>{{ $u->lokasi ?? 'Semua lokasi' }}</td>
          <td><span class="chip {{ $u->aktif ? 'green' : 'orange' }}">{{ $u->aktif ? 'aktif' : 'nonaktif' }}</span></td>
          <td><div class="act-row">
            <x-act type="view" :href="'/pengguna/'.$u->id" />
            <x-act type="edit" :href="'/pengguna/'.$u->id" />
            @if($kelola && $u->id !== auth()->id())
              <x-act type="toggle" :action="'/pengguna/'.$u->id.'/toggle'" :confirm="$u->aktif ? 'Nonaktifkan akun ini?' : 'Aktifkan akun ini?'" :title="$u->aktif ? 'Nonaktifkan' : 'Aktifkan'" />
            @endif
          </div></td>
        </tr>
      @endforeach
    </tbody>
  </table></div>
</div>

@if($kelola)
<div class="card" id="form-user" style="margin-top:14px">
  <div class="card-head"><div><h3>Tambah pengguna</h3><div class="sub">Kata sandi awal minimal 6 karakter</div></div></div>
  @if(! $canAdd)
    <div class="alert info" style="margin-bottom:0">
      Kuota akun aktif paket <b>{{ $planLabel }}</b> (maks <b>{{ $maxUsers }} akun</b>) sudah penuh. Nonaktifkan akun yang tidak terpakai atau upgrade ke paket <b>SPPG Pro / Yayasan Custom</b> tanpa kehilangan data.
    </div>
  @else
  <form method="post" action="/pengguna">
    @csrf
    <div class="formgrid">
      <label class="field">Nama<input name="name" required></label>
      <label class="field">Email<input type="email" name="email" required></label>
      <label class="field">Peran
        <select name="peran"><option value="gizi">Ahli gizi</option><option value="dapur">Petugas dapur</option><option value="pengawas">Pengawas</option><option value="akuntan">Akuntan</option><option value="admin">Admin SPPG</option></select>
      </label>
      <label class="field">Lokasi
        <select name="lokasi_id">
          <option value="">Semua lokasi</option>
          @foreach(($lokasiList ?? collect()) as $l)<option value="{{ $l->id }}">{{ $l->nama }}</option>@endforeach
        </select>
      </label>
      <label class="field">Kata sandi<input type="password" name="password" minlength="6" required></label>
      <div class="field" style="justify-content:flex-end"><button class="btn" style="justify-content:center">Simpan</button></div>
    </div>
  </form>
  @endif
</div>
@endif

@endsection
