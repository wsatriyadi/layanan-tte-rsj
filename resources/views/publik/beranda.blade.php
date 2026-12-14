@extends('layouts.publik')
@section('judul', 'Beranda')
@section('isi')
<div class="kartu-layanan">
    <a class="layanan kaca" href="{{ route('usul.form', 'penerbitan') }}">
        <div class="ikon"><svg viewBox="0 0 24 24"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg></div>
        <h2>Usul Penerbitan TTE</h2>
        <p>Pengajuan sertifikat elektronik / tanda tangan elektronik baru.</p>
    </a>
    <a class="layanan kaca" href="{{ route('usul.form', 'perpanjangan') }}">
        <div class="ikon"><svg viewBox="0 0 24 24"><path d="M21 12a9 9 0 1 1-2.64-6.36"/><path d="M21 3v6h-6"/></svg></div>
        <h2>Usul Perpanjangan TTE</h2>
        <p>Perpanjangan sertifikat elektronik / tanda tangan elektronik yang akan berakhir.</p>
    </a>
    <a class="layanan kaca" href="{{ route('usul.form', 'laporan') }}">
        <div class="ikon"><svg viewBox="0 0 24 24"><path d="M12 9v4"/><path d="M12 17h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg></div>
        <h2>Laporan Masalah</h2>
        <p>Lupa passphrase, sertifikat kedaluwarsa, gagal tanda tangan, dan masalah TTE lainnya.</p>
    </a>
</div>
@endsection
