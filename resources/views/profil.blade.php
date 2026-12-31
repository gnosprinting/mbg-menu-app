@extends('layouts.shell')
@section('title','Profil & Kata Sandi')
@section('content')
@php
  $role = \App\Services\Akses::label($user->peran ?? null);
@endphp

<div class="page-top">
  <div><h1>Profil &amp; Keamanan Akun</h1><p>Kelola informasi akun dan ubah kata sandi Anda secara mandiri</p></div>
  <div class="actions"><span class="chip violet">{{ $role }}</span></div>
</div>

<div class="grid g-2">
  <div class="card">
    <div class="card-head"><div><h3>Informasi akun</h3><div class="sub">Data pengguna yang sedang masuk</div></div></div>
    <div class="table-wrap"><table class="tbl-compact">
      <tbody>
        <tr><td class="muted" style="width:130px">Nama lengkap</td><td class="strong">{{ $user->name }}</td></tr>
        <tr><td class="muted">Email login</td><td>{{ $user->email }}</td></tr>
        <tr><td class="muted">Peran SPPG</td><td><span class="chip violet">{{ $role }}</span></td></tr>
        <tr><td class="muted">Lokasi tugas</td><td>{{ $lokasiNama }}</td></tr>
        <tr><td class="muted">Status akun</td><td><span class="chip green">Aktif</span></td></tr>
      </tbody>
    </table></div>
    <div class="footnote">Untuk mengubah nama, email, atau peran akun, hubungi Admin SPPG Anda.</div>
  </div>

  <div class="card">
    <div class="card-head"><div><h3>Ubah kata sandi</h3><div class="sub">Minimal 8 karakter · sesi perangkat lain akan otomatis dikeluarkan</div></div></div>
    @if(\App\Services\Demo::enabled())
      <div class="alert info" style="margin-bottom:0">
        Penggantian kata sandi akun demo dinonaktifkan pada mode demo publik agar pengunjung lain tetap dapat masuk.
      </div>
    @else
      <form method="post" action="/profil/password">
        @csrf
        <label class="field">Kata sandi saat ini
          <input type="password" name="password_lama" required autocomplete="current-password">
        </label>
        <label class="field" style="margin-top:10px">Kata sandi baru (minimal 8 karakter)
          <input type="password" name="password_baru" minlength="8" required autocomplete="new-password">
        </label>
        <label class="field" style="margin-top:10px">Ulangi kata sandi baru
          <input type="password" name="password_baru_confirmation" minlength="8" required autocomplete="new-password">
        </label>
        <button class="btn" type="submit" style="margin-top:14px"><i class="fa-solid fa-key"></i> Simpan kata sandi baru</button>
      </form>
    @endif
  </div>
</div>

@endsection
