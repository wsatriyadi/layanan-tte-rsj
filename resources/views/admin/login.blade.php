@extends('layouts.publik')
@section('judul', 'Masuk Admin')
@section('isi')
<div class="panel kaca" style="max-width:440px;margin:0 auto">
    <h2>Masuk Admin</h2>
    <form method="post" action="{{ route('admin.login.kirim') }}">
        @csrf
        <label for="username">Username</label>
        <input type="text" id="username" name="username" value="{{ old('username') }}" required autocomplete="username" autofocus>
        <label for="password">Kata sandi</label>
        <input type="password" id="password" name="password" required autocomplete="current-password">
        <div class="aksi">
            <button class="tombol" type="submit">Masuk</button>
        </div>
    </form>
</div>
@endsection
