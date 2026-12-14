<?php

namespace App\Http\Controllers;

use App\Models\Pengajuan;
use App\Models\RiwayatStatus;
use App\Services\LampiranService;
use App\Services\TelegramService;
use App\Services\TurnstileService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PublikController extends Controller
{
    public function beranda()
    {
        return view('publik.beranda');
    }

    public function form(string $jenis, TurnstileService $turnstile)
    {
        abort_unless(array_key_exists($jenis, Pengajuan::JENIS_LABEL), 404);

        return view('publik.form', [
            'jenis' => $jenis,
            'judul' => Pengajuan::JENIS_LABEL[$jenis],
            'kategori' => Pengajuan::KATEGORI_LAPORAN,
            'siteKey' => $turnstile->siteKey(),
            'turnstileSiap' => $turnstile->terkonfigurasi() || $turnstile->bypassPengembangan(),
        ]);
    }

    public function kirim(Request $request, string $jenis, TurnstileService $turnstile, LampiranService $lampiran, TelegramService $telegram)
    {
        abort_unless(array_key_exists($jenis, Pengajuan::JENIS_LABEL), 404);

        if (! $turnstile->verifikasi($request->input('cf-turnstile-response'), $request->ip())) {
            throw ValidationException::withMessages([
                'turnstile' => 'Verifikasi keamanan (Turnstile) gagal atau belum dikonfigurasi. Muat ulang halaman lalu coba lagi.',
            ]);
        }

        $aturan = [
            'nama' => ['required', 'string', 'max:150'],
            'nip' => ['required', 'digits:18'],
            'jabatan' => ['required', 'string', 'max:200'],
            'whatsapp' => ['required', 'string', 'max:20'],
        ];

        if ($jenis === 'laporan') {
            $aturan += [
                'kategori' => ['required', Rule::in(Pengajuan::KATEGORI_LAPORAN)],
                'uraian' => ['required', 'string', 'max:5000'],
                'lampiran_laporan' => LampiranService::aturan(false),
            ];
        } else {
            $aturan += [
                'nik' => ['required', 'digits:16'],
                'pangkat' => ['required', 'string', 'max:100'],
                'file_ktp' => LampiranService::aturan(true),
                'file_sk_jabatan' => LampiranService::aturan(true),
                'dijalankan_admin' => ['nullable', 'boolean'],
                'nama_admin' => ['required_if:dijalankan_admin,1', 'nullable', 'string', 'max:150'],
                'file_sk_admin' => array_merge(
                    LampiranService::aturan(false),
                    ['required_if:dijalankan_admin,1']
                ),
            ];
        }

        $data = $request->validate($aturan, [
            'nip.digits' => 'NIP harus 18 digit angka.',
            'nik.digits' => 'NIK harus 16 digit angka.',
        ]);

        $whatsapp = $this->normalisasiWhatsapp($data['whatsapp']);
        if (! preg_match('/^62\d{8,13}$/', $whatsapp)) {
            throw ValidationException::withMessages([
                'whatsapp' => 'Nomor WhatsApp tidak valid. Gunakan nomor aktif, mis. 081234567890.',
            ]);
        }

        $pengajuan = DB::transaction(function () use ($request, $jenis, $data, $whatsapp, $lampiran) {
            if ($jenis !== 'laporan') {
                $aktif = Pengajuan::where('nip', $data['nip'])
                    ->where('jenis', $jenis)
                    ->whereNotIn('status', Pengajuan::STATUS_AKHIR)
                    ->exists();
                if ($aktif) {
                    throw ValidationException::withMessages([
                        'nip' => 'NIP ini sudah memiliki usulan '.Pengajuan::JENIS_LABEL[$jenis]
                            .' yang masih diproses. Silakan cek status dengan kode tiket Anda.',
                    ]);
                }
            }

            $pengajuan = Pengajuan::create([
                'kode_tiket' => $this->buatKodeTiket(),
                'jenis' => $jenis,
                'nama' => $data['nama'],
                'nip' => $data['nip'],
                'nik' => $data['nik'] ?? null,
                'jabatan' => $data['jabatan'],
                'pangkat' => $data['pangkat'] ?? null,
                'whatsapp' => $whatsapp,
                'kategori' => $data['kategori'] ?? null,
                'uraian' => $data['uraian'] ?? null,
                'dijalankan_admin' => (bool) ($data['dijalankan_admin'] ?? false),
                'nama_admin' => $data['nama_admin'] ?? null,
                'status' => 'Baru',
            ]);

            RiwayatStatus::create([
                'pengajuan_id' => $pengajuan->id,
                'status_ke' => 'Baru',
                'catatan' => 'Kiriman diterima dari form publik.',
                'oleh' => 'sistem',
            ]);

            if ($jenis === 'laporan') {
                if ($request->hasFile('lampiran_laporan')) {
                    $lampiran->simpan($pengajuan, 'laporan', $request->file('lampiran_laporan'));
                }
            } else {
                $lampiran->simpan($pengajuan, 'ktp', $request->file('file_ktp'));
                $lampiran->simpan($pengajuan, 'sk_jabatan', $request->file('file_sk_jabatan'));
                if ($pengajuan->dijalankan_admin && $request->hasFile('file_sk_admin')) {
                    $lampiran->simpan($pengajuan, 'sk_admin', $request->file('file_sk_admin'));
                }
            }

            return $pengajuan;
        });

        $telegram->notifikasiBaru($pengajuan);

        return redirect()->route('terima-kasih')->with([
            'kode_tiket' => $pengajuan->kode_tiket,
            'jenis_label' => $pengajuan->jenis_label,
        ]);
    }

    public function terimaKasih()
    {
        if (! session('kode_tiket')) {
            return redirect()->route('beranda');
        }

        return view('publik.terima-kasih', [
            'kode' => session('kode_tiket'),
            'jenisLabel' => session('jenis_label'),
        ]);
    }

    public function cekStatusForm(TurnstileService $turnstile)
    {
        return view('publik.cek-status', [
            'siteKey' => $turnstile->siteKey(),
            'turnstileSiap' => $turnstile->terkonfigurasi() || $turnstile->bypassPengembangan(),
            'hasil' => null,
        ]);
    }

    public function cekStatus(Request $request, TurnstileService $turnstile)
    {
        if (! $turnstile->verifikasi($request->input('cf-turnstile-response'), $request->ip())) {
            throw ValidationException::withMessages([
                'turnstile' => 'Verifikasi keamanan (Turnstile) gagal atau belum dikonfigurasi.',
            ]);
        }

        $data = $request->validate([
            'kode_tiket' => ['required', 'string', 'max:30'],
            'nip' => ['required', 'digits:18'],
        ], ['nip.digits' => 'NIP harus 18 digit angka.']);

        $pengajuan = Pengajuan::where('kode_tiket', strtoupper(trim($data['kode_tiket'])))
            ->where('nip', $data['nip'])
            ->first();

        return view('publik.cek-status', [
            'siteKey' => $turnstile->siteKey(),
            'turnstileSiap' => true,
            'hasil' => $pengajuan,
            'tidakDitemukan' => $pengajuan === null,
        ]);
    }

    private function buatKodeTiket(): string
    {
        do {
            $kode = 'TTE-'.strtoupper(Str::random(6));
        } while (Pengajuan::where('kode_tiket', $kode)->exists());

        return $kode;
    }

    private function normalisasiWhatsapp(string $nomor): string
    {
        $digit = preg_replace('/\D+/', '', $nomor);
        if (str_starts_with($digit, '0')) {
            $digit = '62'.substr($digit, 1);
        } elseif (str_starts_with($digit, '8')) {
            $digit = '62'.$digit;
        }

        return $digit;
    }
}
