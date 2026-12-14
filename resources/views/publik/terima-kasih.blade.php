@extends('layouts.publik')
@section('judul', 'Kiriman Diterima')
@section('isi')
<div class="panel kaca" style="text-align:center">
    <h2>Kiriman Diterima</h2>
    <p>{{ $jenisLabel }} Anda sudah masuk dan akan diproses admin.</p>
    <p>Simpan kode tiket berikut untuk mengecek status (bersama NIP Anda):</p>
    <div class="kode-tiket">{{ $kode }}</div>
    <div class="aksi" style="justify-content:center">
        <a class="tombol" href="{{ route('cek-status.form') }}">Cek Status</a>
        <a class="tombol sekunder" href="{{ route('beranda') }}">Ke Beranda</a>
    </div>
</div>
@endsection
