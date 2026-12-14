@extends('layouts.publik')
@section('judul', 'Cek Status')
@push('kepala')
@if ($siteKey)<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>@endif
@endpush
@section('isi')
<div class="panel kaca">
    <h2>Cek Status Usulan</h2>

    @unless ($turnstileSiap)
        <div class="peringatan">Verifikasi keamanan (Turnstile) belum dikonfigurasi admin.</div>
    @endunless

    <form method="post" action="{{ route('cek-status') }}">
        @csrf
        <div class="baris2">
            <div>
                <label for="kode_tiket">Kode tiket</label>
                <input type="text" id="kode_tiket" name="kode_tiket" value="{{ old('kode_tiket') }}" required maxlength="30" placeholder="TTE-XXXXXX">
            </div>
            <div>
                <label for="nip">NIP</label>
                <input type="text" id="nip" name="nip" value="{{ old('nip') }}" required inputmode="numeric" pattern="[0-9]{18}" maxlength="18" placeholder="18 digit">
            </div>
        </div>
        @if ($siteKey)
            <div style="margin-top:20px" class="cf-turnstile" data-sitekey="{{ $siteKey }}"></div>
        @endif
        <div class="aksi">
            <button class="tombol" type="submit" @disabled(! $turnstileSiap)>Cek Status</button>
            <a class="tombol sekunder" href="{{ route('beranda') }}">Kembali</a>
        </div>
    </form>

    @isset($tidakDitemukan)
        @if ($tidakDitemukan)
            <div class="galat">Data tidak ditemukan. Periksa kembali kode tiket dan NIP Anda.</div>
        @elseif ($hasil)
            <div class="sukses">
                <b>{{ $hasil->jenis_label }}</b> — {{ $hasil->nama }}<br>
                Status: <span class="lencana">{{ $hasil->status }}</span>
                <span style="color:var(--redup)">(masuk {{ $hasil->created_at->format('d-m-Y H:i') }})</span>
                @if ($hasil->catatan_publik)
                    <br>Catatan admin: {{ $hasil->catatan_publik }}
                @endif
            </div>
        @endif
    @endisset
</div>
@endsection
