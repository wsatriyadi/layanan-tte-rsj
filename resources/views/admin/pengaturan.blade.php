@extends('layouts.admin')
@section('judul', 'Pengaturan')
@section('isi')
<div class="rincian">
    <div class="panel kaca">
        <h2 style="font-size:1.05rem">Turnstile &amp; Telegram</h2>
        <p>
            Turnstile:
            @if ($turnstileTerkonfigurasi)
                <span class="lencana selesai">Terisi — form publik aktif</span>
            @else
                <span class="lencana tolak">Belum lengkap — form publik menolak kiriman</span>
            @endif
            <br>
            Telegram:
            @if ($telegramTerkonfigurasi)
                <span class="lencana selesai">Terisi — notifikasi aktif</span>
            @else
                <span class="lencana proses">Belum lengkap — notifikasi tidak terkirim</span>
            @endif
        </p>
        <form method="post" action="{{ route('admin.pengaturan.simpan') }}">
            @csrf @method('PUT')
            <label for="turnstile_site_key">Turnstile Site Key</label>
            <input type="text" id="turnstile_site_key" name="turnstile_site_key" value="{{ $turnstileSiteKey }}" autocomplete="off">
            <label for="turnstile_secret_key">Turnstile Secret Key</label>
            <input type="password" id="turnstile_secret_key" name="turnstile_secret_key" autocomplete="off"
                   placeholder="{{ $turnstileSecretTerisi ? 'Sudah terisi — kosongkan bila tidak diganti' : 'Belum terisi' }}">
            <label for="telegram_bot_token">Token Bot Telegram</label>
            <input type="password" id="telegram_bot_token" name="telegram_bot_token" autocomplete="off"
                   placeholder="{{ $telegramTokenTerisi ? 'Sudah terisi — kosongkan bila tidak diganti' : 'Belum terisi' }}">
            <label for="telegram_chat_id">Chat ID Telegram Admin</label>
            <input type="text" id="telegram_chat_id" name="telegram_chat_id" value="{{ $telegramChatId }}" autocomplete="off">
            <div class="aksi">
                <button class="tombol kecil" type="submit">Simpan Pengaturan</button>
            </div>
        </form>
        <form method="post" action="{{ route('admin.pengaturan.telegram-tes') }}" style="margin-top:10px">
            @csrf
            <button class="tombol sekunder kecil" type="submit">Kirim Pesan Tes Telegram</button>
        </form>
    </div>

    <div class="panel kaca">
        <h2 style="font-size:1.05rem">Ganti Kata Sandi Admin</h2>
        <form method="post" action="{{ route('admin.pengaturan.kata-sandi') }}">
            @csrf @method('PUT')
            <label for="kata_sandi_lama">Kata sandi lama</label>
            <input type="password" id="kata_sandi_lama" name="kata_sandi_lama" required autocomplete="current-password">
            <label for="password">Kata sandi baru (minimal 10 karakter)</label>
            <input type="password" id="password" name="password" required minlength="10" autocomplete="new-password">
            <label for="password_confirmation">Ulangi kata sandi baru</label>
            <input type="password" id="password_confirmation" name="password_confirmation" required minlength="10" autocomplete="new-password">
            <div class="aksi">
                <button class="tombol kecil" type="submit">Ganti Kata Sandi</button>
            </div>
        </form>
    </div>
</div>

<div class="panel kaca zona-bahaya">
    <h2 style="font-size:1.05rem">Zona Bahaya — Reset Data</h2>
    <p>Menghapus <strong>seluruh</strong> data usulan, laporan, lampiran, surat arsip, dan riwayat.
       Gunakan hanya untuk membersihkan data contoh/mock sebelum aplikasi dipakai produksi.
       Akun admin dan pengaturan Turnstile/Telegram tidak ikut terhapus.</p>
    <div class="aksi">
        <button class="tombol bahaya kecil" type="button" id="tombol-buka-reset">Reset Semua Data</button>
    </div>
</div>

<dialog class="modal-bahaya" id="modal-reset" aria-labelledby="judul-modal-reset">
    <h2 id="judul-modal-reset">⚠ PERINGATAN KERAS — Reset Semua Data</h2>
    <p>Anda akan menghapus <strong>SELURUH data</strong> berikut secara <strong>permanen</strong>:</p>
    <ul>
        <li>Semua usulan penerbitan &amp; perpanjangan TTE</li>
        <li>Semua laporan masalah</li>
        <li>Semua berkas lampiran (KTP, SK jabatan, SK admin, tangkapan layar)</li>
        <li>Semua surat arsip beserta berkas DOCX/PDF hasil generate</li>
        <li>Seluruh riwayat status</li>
    </ul>
    <p><strong>Data yang sudah dihapus TIDAK BISA dikembalikan.</strong>
       Jangan jalankan reset ini bila aplikasi sudah dipakai produksi dan berisi data pegawai sungguhan.
       Akun admin dan pengaturan Turnstile/Telegram tetap dipertahankan.</p>
    <form method="post" action="{{ route('admin.pengaturan.reset-data') }}" id="form-reset">
        @csrf @method('DELETE')
        <label for="frasa_konfirmasi">Ketik frasa berikut persis untuk melanjutkan: <code>{{ $frasaReset }}</code></label>
        <input type="text" id="frasa_konfirmasi" name="frasa_konfirmasi" autocomplete="off"
               placeholder="{{ $frasaReset }}">
        <label for="kata_sandi_reset">Kata sandi admin saat ini</label>
        <input type="password" id="kata_sandi_reset" name="kata_sandi_reset" autocomplete="current-password">
        <div class="aksi">
            <button class="tombol bahaya" type="submit" id="tombol-eksekusi-reset" disabled>
                Ya, Hapus Semua Data Permanen
            </button>
            <button class="tombol sekunder" type="button" id="tombol-batal-reset">Batal</button>
        </div>
    </form>
</dialog>

<script>
(function () {
    var modal = document.getElementById('modal-reset');
    var buka = document.getElementById('tombol-buka-reset');
    var batal = document.getElementById('tombol-batal-reset');
    var frasa = document.getElementById('frasa_konfirmasi');
    var sandi = document.getElementById('kata_sandi_reset');
    var eksekusi = document.getElementById('tombol-eksekusi-reset');
    var FRASA = @json($frasaReset);

    function periksa() {
        eksekusi.disabled = !(frasa.value === FRASA && sandi.value.length > 0);
    }
    frasa.addEventListener('input', periksa);
    sandi.addEventListener('input', periksa);

    buka.addEventListener('click', function () {
        frasa.value = '';
        sandi.value = '';
        periksa();
        if (typeof modal.showModal === 'function') { modal.showModal(); }
        else { modal.setAttribute('open', ''); }
        frasa.focus();
    });
    batal.addEventListener('click', function () { modal.close(); });

    @if ($errors->has('frasa_konfirmasi') || $errors->has('kata_sandi_reset'))
        // Reset sebelumnya ditolak server: buka lagi modal agar admin tahu.
        if (typeof modal.showModal === 'function') { modal.showModal(); }
        else { modal.setAttribute('open', ''); }
    @endif
})();
</script>
@endsection
