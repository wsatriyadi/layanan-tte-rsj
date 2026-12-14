@extends('layouts.publik')
@section('judul', $judul)
@push('kepala')
@if ($siteKey)<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>@endif
@endpush
@section('isi')
<div class="panel kaca">
    <h2>{{ $judul }}</h2>

    @unless ($turnstileSiap)
        <div class="peringatan">Form belum dapat dikirim: verifikasi keamanan (Turnstile) belum dikonfigurasi admin. Silakan hubungi admin TTE.</div>
    @endunless

    <form method="post" action="{{ route('usul.kirim', $jenis) }}" enctype="multipart/form-data" data-kompres>
        @csrf
        <div class="baris2">
            <div>
                <label for="nama">Nama lengkap (beserta gelar)</label>
                <input type="text" id="nama" name="nama" value="{{ old('nama') }}" required maxlength="150">
            </div>
            <div>
                <label for="nip">NIP</label>
                <input type="text" id="nip" name="nip" value="{{ old('nip') }}" required inputmode="numeric" pattern="[0-9]{18}" maxlength="18" placeholder="18 digit">
            </div>
        </div>

        @if ($jenis !== 'laporan')
        <div class="baris2">
            <div>
                <label for="nik">NIK</label>
                <input type="text" id="nik" name="nik" value="{{ old('nik') }}" required inputmode="numeric" pattern="[0-9]{16}" maxlength="16" placeholder="16 digit">
            </div>
            <div>
                <label for="pangkat">Pangkat / Golongan</label>
                <input type="text" id="pangkat" name="pangkat" value="{{ old('pangkat') }}" required maxlength="100" placeholder="mis. Pembina (IV/a) / PPPK">
            </div>
        </div>
        @endif

        <div class="baris2">
            <div>
                <label for="jabatan">{{ $jenis === 'laporan' ? 'Jabatan' : 'Jabatan terakhir' }}</label>
                <input type="text" id="jabatan" name="jabatan" value="{{ old('jabatan') }}" required maxlength="200">
            </div>
            <div>
                <label for="whatsapp">Nomor WhatsApp aktif</label>
                <input type="tel" id="whatsapp" name="whatsapp" value="{{ old('whatsapp') }}" required maxlength="20" placeholder="08xxxxxxxxxx">
            </div>
        </div>

        @if ($jenis === 'laporan')
            <label for="kategori">Kategori masalah</label>
            <select id="kategori" name="kategori" required>
                <option value="">— Pilih kategori —</option>
                @foreach ($kategori as $k)
                    <option value="{{ $k }}" @selected(old('kategori') === $k)>{{ $k }}</option>
                @endforeach
            </select>

            <label for="uraian">Uraian masalah</label>
            <textarea id="uraian" name="uraian" rows="5" required maxlength="5000">{{ old('uraian') }}</textarea>

            <label for="lampiran_laporan">Lampiran tangkapan layar / dokumen (opsional)</label>
            <input type="file" id="lampiran_laporan" name="lampiran_laporan" accept=".pdf,.jpg,.jpeg,.png">
            <div class="bantuan">PDF/JPG/PNG, maks 2 MB. Foto besar dikompres otomatis.</div>
        @else
            <div class="baris2">
                <div>
                    <label for="file_ktp">File KTP</label>
                    <input type="file" id="file_ktp" name="file_ktp" accept=".pdf,.jpg,.jpeg,.png" required>
                    <div class="bantuan">PDF/JPG/PNG, maks 2 MB. Foto besar dikompres otomatis.</div>
                </div>
                <div>
                    <label for="file_sk_jabatan">File SK jabatan terakhir</label>
                    <input type="file" id="file_sk_jabatan" name="file_sk_jabatan" accept=".pdf,.jpg,.jpeg,.png" required>
                    <div class="bantuan">PDF/JPG/PNG, maks 2 MB.</div>
                </div>
            </div>

            <label class="cek">
                <input type="checkbox" id="dijalankan_admin" name="dijalankan_admin" value="1" @checked(old('dijalankan_admin'))>
                <span>TTE akan dijalankan oleh orang lain / bawahan</span>
            </label>

            <div id="blok-admin" style="display:none">
                <div class="baris2">
                    <div>
                        <label for="nama_admin">Nama admin</label>
                        <input type="text" id="nama_admin" name="nama_admin" value="{{ old('nama_admin') }}" maxlength="150">
                    </div>
                    <div>
                        <label for="file_sk_admin">File SK admin</label>
                        <input type="file" id="file_sk_admin" name="file_sk_admin" accept=".pdf,.jpg,.jpeg,.png">
                        <div class="bantuan">SK yang menetapkan admin tersebut menjalankan TTE pemohon. PDF/JPG/PNG, maks 2 MB.</div>
                    </div>
                </div>
            </div>
        @endif

        @if ($siteKey)
            <div style="margin-top:20px" class="cf-turnstile" data-sitekey="{{ $siteKey }}"></div>
        @endif

        <div class="aksi">
            <button class="tombol" type="submit" @disabled(! $turnstileSiap)>Kirim Usulan</button>
            <a class="tombol sekunder" href="{{ route('beranda') }}">Kembali</a>
        </div>
    </form>
</div>
@endsection
