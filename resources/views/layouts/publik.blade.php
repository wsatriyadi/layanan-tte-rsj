<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('judul', 'Layanan TTE') — RSJ Sambang Lihum</title>
<link rel="icon" href="{{ asset('images/logo-rsj-sambang-lihum.png') }}">
<link rel="stylesheet" href="{{ asset('css/app.css') }}">
@stack('kepala')
</head>
<body>
<div class="bungkus">
    <header class="kepala kaca">
        <img src="{{ asset('images/lambang-kalsel.png') }}" alt="Lambang Provinsi Kalimantan Selatan">
        <img src="{{ asset('images/logo-rsj-sambang-lihum.png') }}" alt="Logo RSJ Sambang Lihum">
        <div class="judul">
            <h1>Layanan TTE RSJ Sambang Lihum</h1>
            <p>Rumah Sakit Jiwa Sambang Lihum — Provinsi Kalimantan Selatan</p>
        </div>
        <div class="spasi"></div>
        <a class="tombol sekunder kecil" href="{{ route('cek-status.form') }}">Cek Status</a>
    </header>

    @if (session('sukses'))
        <div class="sukses">{{ session('sukses') }}</div>
    @endif
    @if ($errors->any())
        <div class="galat"><ul>
            @foreach ($errors->all() as $pesan)<li>{{ $pesan }}</li>@endforeach
        </ul></div>
    @endif

    @yield('isi')
</div>
<script src="{{ asset('js/app.js') }}"></script>
@stack('kaki')
</body>
</html>
