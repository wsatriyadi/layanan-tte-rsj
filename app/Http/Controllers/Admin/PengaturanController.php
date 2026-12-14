<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pengaturan;
use App\Services\TelegramService;
use App\Services\TurnstileService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class PengaturanController extends Controller
{
    /** Frasa yang wajib diketik persis untuk menjalankan reset data. */
    public const FRASA_RESET = 'HAPUS SEMUA DATA';

    public function index(TurnstileService $turnstile, TelegramService $telegram)
    {
        return view('admin.pengaturan', [
            'turnstileSiteKey' => $turnstile->siteKey(),
            'turnstileSecretTerisi' => filled($turnstile->secretKey()),
            'telegramChatId' => $telegram->chatId(),
            'telegramTokenTerisi' => filled($telegram->token()),
            'turnstileTerkonfigurasi' => $turnstile->terkonfigurasi(),
            'telegramTerkonfigurasi' => $telegram->terkonfigurasi(),
            'frasaReset' => self::FRASA_RESET,
        ]);
    }

    public function simpan(Request $request)
    {
        $data = $request->validate([
            'turnstile_site_key' => ['nullable', 'string', 'max:255'],
            'turnstile_secret_key' => ['nullable', 'string', 'max:255'],
            'telegram_bot_token' => ['nullable', 'string', 'max:255'],
            'telegram_chat_id' => ['nullable', 'string', 'max:50'],
        ]);

        Pengaturan::simpan('turnstile_site_key', $data['turnstile_site_key'] ?? null);
        Pengaturan::simpan('telegram_chat_id', $data['telegram_chat_id'] ?? null);
        // Rahasia hanya diganti bila diisi baru; kosong = tetap memakai yang lama.
        if (! empty($data['turnstile_secret_key'])) {
            Pengaturan::simpan('turnstile_secret_key', $data['turnstile_secret_key']);
        }
        if (! empty($data['telegram_bot_token'])) {
            Pengaturan::simpan('telegram_bot_token', $data['telegram_bot_token']);
        }

        return back()->with('sukses', 'Pengaturan disimpan.');
    }

    public function telegramTes(TelegramService $telegram)
    {
        if (! $telegram->terkonfigurasi()) {
            return back()->withErrors(['telegram' => 'Token bot dan chat ID Telegram belum lengkap.']);
        }

        $berhasil = $telegram->kirim('Pesan tes dari Layanan TTE RSJ Sambang Lihum. Notifikasi kiriman baru akan masuk ke chat ini.');

        return $berhasil
            ? back()->with('sukses', 'Pesan tes Telegram terkirim.')
            : back()->withErrors(['telegram' => 'Pesan tes gagal terkirim. Periksa token bot dan chat ID.']);
    }

    public function gantiKataSandi(Request $request)
    {
        $data = $request->validate([
            'kata_sandi_lama' => ['required', 'string'],
            'password' => ['required', 'string', 'min:10', 'confirmed'],
        ], ['password.min' => 'Kata sandi baru minimal 10 karakter.']);

        $admin = $request->user();
        if (! Hash::check($data['kata_sandi_lama'], $admin->password)) {
            throw ValidationException::withMessages([
                'kata_sandi_lama' => 'Kata sandi lama salah.',
            ]);
        }

        $admin->update(['password' => Hash::make($data['password'])]);

        return back()->with('sukses', 'Kata sandi diganti.');
    }

    /**
     * Reset semua data operasional (untuk membersihkan data contoh/mock
     * sebelum go-live). Pengaman berlapis: frasa konfirmasi persis +
     * kata sandi admin saat ini, diverifikasi di server.
     *
     * Dihapus permanen: pengajuan, lampiran (DB + berkas fisik), surat
     * arsip (+ berkas DOCX/PDF hasil generate), riwayat status, dan
     * catatan unduhan lampiran. Akun admin dan pengaturan dipertahankan.
     */
    public function resetData(Request $request)
    {
        $data = $request->validate([
            'frasa_konfirmasi' => ['required', 'string'],
            'kata_sandi_reset' => ['required', 'string'],
        ], [
            'frasa_konfirmasi.required' => 'Ketik frasa konfirmasi untuk melanjutkan reset.',
            'kata_sandi_reset.required' => 'Masukkan kata sandi admin untuk melanjutkan reset.',
        ]);

        if ($data['frasa_konfirmasi'] !== self::FRASA_RESET) {
            throw ValidationException::withMessages([
                'frasa_konfirmasi' => 'Frasa konfirmasi tidak tepat. Ketik persis: '.self::FRASA_RESET,
            ]);
        }

        $admin = $request->user();
        if (! Hash::check($data['kata_sandi_reset'], $admin->password)) {
            throw ValidationException::withMessages([
                'kata_sandi_reset' => 'Kata sandi admin salah. Reset dibatalkan, tidak ada data yang dihapus.',
            ]);
        }

        $jumlah = [
            'pengajuan' => DB::table('pengajuan')->count(),
            'lampiran' => DB::table('lampiran')->count(),
            'surat' => DB::table('surat')->count(),
            'riwayat_status' => DB::table('riwayat_status')->count(),
        ];

        DB::transaction(function () {
            DB::table('unduhan_lampiran')->delete();
            DB::table('riwayat_status')->delete();
            DB::table('lampiran')->delete();
            DB::table('surat_pengajuan')->delete();
            DB::table('surat')->delete();
            DB::table('pengajuan')->delete();
        });

        // Berkas fisik di disk privat, termasuk sisa berkas yatim.
        Storage::disk('local')->deleteDirectory('lampiran');
        Storage::disk('local')->deleteDirectory('surat');

        Log::warning('Reset semua data dijalankan dari dashboard admin.', [
            'oleh' => $admin->username,
            'waktu' => now()->toDateTimeString(),
            'jumlah_dihapus' => $jumlah,
        ]);

        return back()->with('sukses', sprintf(
            'Reset selesai. %d pengajuan, %d lampiran, %d surat arsip, dan %d riwayat status dihapus permanen. '
            .'Akun admin dan pengaturan tetap dipertahankan.',
            $jumlah['pengajuan'],
            $jumlah['lampiran'],
            $jumlah['surat'],
            $jumlah['riwayat_status'],
        ));
    }
}
