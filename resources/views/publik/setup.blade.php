@extends('layouts.publik')
@section('judul', 'Setup Admin')
@section('isi')
<div class="panel kaca" style="max-width:520px;margin:0 auto">
    <h2>Setup Admin Pertama</h2>
    <p style="color:var(--redup)">Halaman ini hanya muncul sekali. Setelah akun admin dibuat, halaman setup terkunci permanen.</p>
    <form method="post" action="{{ route('setup.simpan') }}">
        @csrf
        <label for="name">Nama admin</label>
        <input type="text" id="name" name="name" value="{{ old('name') }}" required maxlength="100">
        <label for="username">Username</label>
        <input type="text" id="username" name="username" value="{{ old('username') }}" required maxlength="50" autocomplete="username">
        <label for="password">Kata sandi (minimal 10 karakter)</label>
        <input type="password" id="password" name="password" required minlength="10" autocomplete="new-password">
        <label for="password_confirmation">Ulangi kata sandi</label>
        <input type="password" id="password_confirmation" name="password_confirmation" required minlength="10" autocomplete="new-password">
        <div class="aksi">
            <button class="tombol" type="submit">Buat Akun Admin</button>
        </div>
    </form>
</div>
@endsection
