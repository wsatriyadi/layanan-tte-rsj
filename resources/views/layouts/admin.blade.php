<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('judul', 'Dashboard') — Layanan TTE RSJ Sambang Lihum</title>
<link rel="icon" href="{{ asset('images/logo-rsj-sambang-lihum.png') }}">
<link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<div class="kerangka">
    <aside class="sidebar">
        <div class="merek">
            <img src="{{ asset('images/logo-rsj-sambang-lihum.png') }}" alt="Logo RSJ">
            <div><b>Layanan TTE</b><span>RSJ Sambang Lihum</span></div>
        </div>
        <nav class="menu">
            <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'aktif' : '' }}">
                <svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>
                <span>Dashboard</span></a>
            <a href="{{ route('admin.pengajuan.index') }}" class="{{ request()->routeIs('admin.pengajuan.*') ? 'aktif' : '' }}">
                <svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6"/><path d="M9 13h6M9 17h6"/></svg>
                <span>Pengajuan</span></a>
            <a href="{{ route('admin.surat.buat') }}" class="{{ request()->routeIs('admin.surat.buat') ? 'aktif' : '' }}">
                <svg viewBox="0 0 24 24"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                <span>Buat Surat</span></a>
            <a href="{{ route('admin.surat.index') }}" class="{{ request()->routeIs('admin.surat.index', 'admin.surat.pratinjau') ? 'aktif' : '' }}">
                <svg viewBox="0 0 24 24"><path d="M3 9h18v11a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1Z"/><path d="M3 9l2.5-5h13L21 9"/><path d="M10 13h4"/></svg>
                <span>Arsip Surat</span></a>
            <a href="{{ route('admin.pengaturan') }}" class="{{ request()->routeIs('admin.pengaturan') ? 'aktif' : '' }}">
                <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1a2 2 0 1 1-2.9 2.9l-.1-.1a1.7 1.7 0 0 0-1.9-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.2a1.7 1.7 0 0 0-1-1.5 1.7 1.7 0 0 0-1.9.3l-.1.1a2 2 0 1 1-2.9-2.9l.1-.1a1.7 1.7 0 0 0 .3-1.9 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.2a1.7 1.7 0 0 0 1.5-1 1.7 1.7 0 0 0-.3-1.9l-.1-.1a2 2 0 1 1 2.9-2.9l.1.1a1.7 1.7 0 0 0 1.9.3h0a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.2a1.7 1.7 0 0 0 1 1.5h0a1.7 1.7 0 0 0 1.9-.3l.1-.1a2 2 0 1 1 2.9 2.9l-.1.1a1.7 1.7 0 0 0-.3 1.9v0a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.2a1.7 1.7 0 0 0-1.4 1Z"/></svg>
                <span>Pengaturan</span></a>
        </nav>
        <div class="bawah">
            <form method="post" action="{{ route('admin.logout') }}">
                @csrf
                <button class="tombol sekunder kecil" type="submit" style="width:100%;justify-content:center">
                    <span>Keluar ({{ auth()->user()->username }})</span>
                </button>
            </form>
        </div>
    </aside>

    <div class="isi">
        <div class="navbar">
            <button class="tombol-menu" type="button" aria-label="Menu">
                <svg viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
            <div class="remah"><span>Admin /</span> @yield('judul', 'Dashboard')</div>
            <div class="spasi"></div>
            <a class="tombol sekunder kecil" href="{{ route('beranda') }}" target="_blank" rel="noopener">Lihat Situs</a>
        </div>
        <main class="konten">
            @if (session('sukses'))
                <div class="sukses">{{ session('sukses') }}</div>
            @endif
            @if ($errors->any())
                <div class="galat"><ul>
                    @foreach ($errors->all() as $pesan)<li>{{ $pesan }}</li>@endforeach
                </ul></div>
            @endif
            @yield('isi')
        </main>
    </div>
</div>
<script src="{{ asset('js/app.js') }}"></script>
</body>
</html>
