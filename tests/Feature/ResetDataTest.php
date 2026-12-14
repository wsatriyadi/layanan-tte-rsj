<?php

namespace Tests\Feature;

use App\Models\Lampiran;
use App\Models\Pengajuan;
use App\Models\Pengaturan;
use App\Models\RiwayatStatus;
use App\Models\Surat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Uji tombol Reset Semua Data di Pengaturan admin.
 * Semua data di sini FIKTIF.
 */
class ResetDataTest extends TestCase
{
    use RefreshDatabase;

    private const KATA_SANDI = 'kata-sandi-contoh-123';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function buatAdmin(): User
    {
        return User::create([
            'name' => 'Admin Contoh',
            'username' => 'admin',
            'password' => Hash::make(self::KATA_SANDI),
        ]);
    }

    /** Tanam data contoh: pengajuan + lampiran + riwayat + surat + unduhan. */
    private function tanamDataContoh(): array
    {
        $pengajuan = Pengajuan::create([
            'kode_tiket' => 'TTE-CONTOH1',
            'jenis' => 'penerbitan',
            'nama' => 'Contoh Pegawai, S.Kom',
            'nip' => '198001012010011001',
            'nik' => '6301010101800001',
            'jabatan' => 'Kepala Seksi Contoh',
            'pangkat' => 'Penata (III/c)',
            'whatsapp' => '081234567890',
            'status' => 'Baru',
        ]);

        Storage::disk('local')->put('lampiran/contoh-ktp.pdf', 'isi-contoh');
        $lampiran = Lampiran::create([
            'pengajuan_id' => $pengajuan->id,
            'jenis' => 'ktp',
            'nama_asli' => 'ktp.pdf',
            'path' => 'lampiran/contoh-ktp.pdf',
            'mime' => 'application/pdf',
            'ukuran' => 10,
        ]);

        RiwayatStatus::create([
            'pengajuan_id' => $pengajuan->id,
            'status_dari' => null,
            'status_ke' => 'Baru',
            'catatan' => 'Contoh riwayat.',
            'oleh' => 'sistem',
        ]);

        Storage::disk('local')->put('surat/contoh.docx', 'isi-docx-contoh');
        Storage::disk('local')->put('surat/contoh.pdf', 'isi-pdf-contoh');
        $surat = Surat::create([
            'jenis' => 'penerbitan',
            'docx_path' => 'surat/contoh.docx',
            'pdf_path' => 'surat/contoh.pdf',
            'dibuat_oleh' => 'admin',
        ]);
        $surat->pengajuan()->sync([$pengajuan->id]);

        DB::table('unduhan_lampiran')->insert([
            'lampiran_id' => $lampiran->id,
            'username' => 'admin',
            'ip' => '127.0.0.1',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Pengaturan::simpan('telegram_chat_id', '123456789');
        Pengaturan::simpan('turnstile_site_key', 'site-key-contoh');

        return [$pengajuan, $lampiran, $surat];
    }

    private function assertDataContohUtuh(): void
    {
        $this->assertSame(1, Pengajuan::count());
        $this->assertSame(1, Lampiran::count());
        $this->assertSame(1, Surat::count());
        $this->assertSame(1, RiwayatStatus::count());
        $this->assertSame(1, DB::table('unduhan_lampiran')->count());
        Storage::disk('local')->assertExists('lampiran/contoh-ktp.pdf');
        Storage::disk('local')->assertExists('surat/contoh.docx');
        Storage::disk('local')->assertExists('surat/contoh.pdf');
    }

    public function test_tamu_tidak_bisa_reset(): void
    {
        $this->tanamDataContoh();

        $this->delete(route('admin.pengaturan.reset-data'), [
            'frasa_konfirmasi' => 'HAPUS SEMUA DATA',
            'kata_sandi_reset' => self::KATA_SANDI,
        ])->assertRedirect(route('admin.login'));

        $this->assertDataContohUtuh();
    }

    public function test_frasa_salah_dan_kata_sandi_salah_ditolak_data_utuh(): void
    {
        $admin = $this->buatAdmin();
        $this->tanamDataContoh();
        $this->actingAs($admin);

        // Halaman pengaturan memuat zona bahaya + peringatan keras.
        $this->get(route('admin.pengaturan'))
            ->assertOk()
            ->assertSee('Reset Semua Data')
            ->assertSee('PERINGATAN KERAS')
            ->assertSee('HAPUS SEMUA DATA');

        // Frasa tidak persis -> ditolak.
        $this->delete(route('admin.pengaturan.reset-data'), [
            'frasa_konfirmasi' => 'hapus semua data',
            'kata_sandi_reset' => self::KATA_SANDI,
        ])->assertSessionHasErrors('frasa_konfirmasi');
        $this->assertDataContohUtuh();

        // Frasa benar tetapi kata sandi salah -> ditolak.
        $this->delete(route('admin.pengaturan.reset-data'), [
            'frasa_konfirmasi' => 'HAPUS SEMUA DATA',
            'kata_sandi_reset' => 'kata-sandi-salah-999',
        ])->assertSessionHasErrors('kata_sandi_reset');
        $this->assertDataContohUtuh();

        // Tanpa isian sama sekali -> ditolak.
        $this->delete(route('admin.pengaturan.reset-data'), [])
            ->assertSessionHasErrors(['frasa_konfirmasi', 'kata_sandi_reset']);
        $this->assertDataContohUtuh();
    }

    public function test_reset_benar_menghapus_data_admin_dan_pengaturan_tetap(): void
    {
        $admin = $this->buatAdmin();
        $this->tanamDataContoh();
        $this->actingAs($admin);

        $this->delete(route('admin.pengaturan.reset-data'), [
            'frasa_konfirmasi' => 'HAPUS SEMUA DATA',
            'kata_sandi_reset' => self::KATA_SANDI,
        ])->assertRedirect()->assertSessionHas('sukses');

        // Seluruh data operasional + berkas fisik hilang.
        $this->assertSame(0, Pengajuan::count());
        $this->assertSame(0, Lampiran::count());
        $this->assertSame(0, Surat::count());
        $this->assertSame(0, RiwayatStatus::count());
        $this->assertSame(0, DB::table('surat_pengajuan')->count());
        $this->assertSame(0, DB::table('unduhan_lampiran')->count());
        Storage::disk('local')->assertMissing('lampiran/contoh-ktp.pdf');
        Storage::disk('local')->assertMissing('surat/contoh.docx');
        Storage::disk('local')->assertMissing('surat/contoh.pdf');

        // Akun admin + pengaturan dipertahankan.
        $this->assertSame(1, User::count());
        $this->assertSame('123456789', Pengaturan::ambil('telegram_chat_id'));
        $this->assertSame('site-key-contoh', Pengaturan::ambil('turnstile_site_key'));

        // Statistik dashboard kembali nol.
        $this->get(route('admin.dashboard'))->assertOk();

        // Admin tetap bisa login ulang setelah reset.
        $this->post(route('admin.logout'));
        $this->post(route('admin.login.kirim'), [
            'username' => 'admin',
            'password' => self::KATA_SANDI,
        ])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
    }
}
