<?php

namespace Tests\Feature;

use App\Models\Pengajuan;
use App\Models\Surat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Uji alur inti sesuai kriteria penerimaan PRD.
 * Semua data di sini FIKTIF (nama contoh, NIP/NIK angka berurutan).
 */
class AlurTteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        // Bypass Turnstile hanya untuk pengujian.
        config(['tte.dev_bypass_turnstile' => true]);
    }

    private function berkasPdf(string $nama = 'dokumen.pdf'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            $nama,
            "%PDF-1.4\n1 0 obj<</Type/Catalog>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF"
        );
    }

    private function dataUsulan(array $timpah = []): array
    {
        return array_merge([
            'nama' => 'Contoh Pegawai Satu, S.Kom',
            'nip' => '198001012010011001',
            'nik' => '6301010101800001',
            'pangkat' => 'Penata (III/c)',
            'jabatan' => 'Kepala Seksi Contoh',
            'whatsapp' => '081234567890',
            'file_ktp' => $this->berkasPdf('ktp.pdf'),
            'file_sk_jabatan' => $this->berkasPdf('sk.pdf'),
        ], $timpah);
    }

    private function buatAdmin(): User
    {
        return User::create([
            'name' => 'Admin Contoh',
            'username' => 'admin',
            'password' => Hash::make('kata-sandi-contoh-123'),
        ]);
    }

    public function test_setup_admin_sekali_jalan_lalu_terkunci(): void
    {
        $this->get('/setup')->assertOk();
        $this->post('/setup', [
            'name' => 'Admin Contoh',
            'username' => 'admin',
            'password' => 'kata-sandi-contoh-123',
            'password_confirmation' => 'kata-sandi-contoh-123',
        ])->assertRedirect(route('admin.dashboard'));

        $this->post('/admin/logout');
        $this->get('/setup')->assertRedirect(route('admin.login'));
        $this->post('/setup', [
            'name' => 'Penyusup',
            'username' => 'penyusup',
            'password' => 'kata-sandi-penyusup-123',
            'password_confirmation' => 'kata-sandi-penyusup-123',
        ])->assertNotFound();
        $this->assertSame(1, User::count());
    }

    public function test_kirim_tiga_jenis_form_dan_duplikat_ditolak(): void
    {
        $this->post('/usul/penerbitan', $this->dataUsulan())
            ->assertRedirect(route('terima-kasih'));
        $this->assertDatabaseHas('pengajuan', ['jenis' => 'penerbitan', 'status' => 'Baru']);

        // Duplikat aktif NIP sama + jenis sama ditolak.
        $this->post('/usul/penerbitan', $this->dataUsulan())
            ->assertSessionHasErrors('nip');
        $this->assertSame(1, Pengajuan::where('jenis', 'penerbitan')->count());

        // Perpanjangan NIP yang sama boleh (jenis berbeda).
        $this->post('/usul/perpanjangan', $this->dataUsulan())
            ->assertRedirect(route('terima-kasih'));

        // Laporan masalah tanpa NIK/KTP.
        $this->post('/usul/laporan', [
            'nama' => 'Contoh Pegawai Satu, S.Kom',
            'nip' => '198001012010011001',
            'jabatan' => 'Kepala Seksi Contoh',
            'whatsapp' => '081234567890',
            'kategori' => 'Lupa passphrase/kata sandi',
            'uraian' => 'Contoh uraian masalah fiktif untuk pengujian.',
        ])->assertRedirect(route('terima-kasih'));

        $this->assertSame(3, Pengajuan::count());
        $this->assertSame(4, \App\Models\Lampiran::count()); // 2 + 2 + 0
    }

    public function test_tanpa_turnstile_kiriman_ditolak(): void
    {
        config(['tte.dev_bypass_turnstile' => false]);
        config(['tte.turnstile_site_key' => null, 'tte.turnstile_secret_key' => null]);

        $this->post('/usul/penerbitan', $this->dataUsulan())
            ->assertSessionHasErrors('turnstile');
        $this->assertSame(0, Pengajuan::count());
    }

    public function test_cek_status_kode_tiket_dan_nip(): void
    {
        $this->post('/usul/penerbitan', $this->dataUsulan());
        $pengajuan = Pengajuan::first();

        $this->post('/cek-status', [
            'kode_tiket' => $pengajuan->kode_tiket,
            'nip' => $pengajuan->nip,
        ])->assertOk()->assertSee('Baru')->assertDontSee($pengajuan->nik);

        $this->post('/cek-status', [
            'kode_tiket' => $pengajuan->kode_tiket,
            'nip' => '198001012010011999',
        ])->assertOk()->assertSee('Data tidak ditemukan');
    }

    public function test_admin_status_surat_kolektif_ekspor_dan_lampiran_privat(): void
    {
        $admin = $this->buatAdmin();

        // Dua pemohon penerbitan fiktif.
        $this->post('/usul/penerbitan', $this->dataUsulan());
        $this->post('/usul/penerbitan', $this->dataUsulan([
            'nama' => 'Contoh Pegawai Dua, S.Kep',
            'nip' => '198502022015022002',
            'nik' => '6301020202850002',
            'pangkat' => 'Penata Muda (III/a)',
            'jabatan' => 'Kepala Ruangan Contoh',
        ]));
        [$satu, $dua] = Pengajuan::orderBy('id')->get();

        // Lampiran tidak bisa diakses tanpa login.
        $lampiran = $satu->lampiran()->first();
        $this->get(route('admin.lampiran.unduh', $lampiran))
            ->assertRedirect(route('admin.login'));

        $this->actingAs($admin);

        // NIK tersamar di daftar.
        $this->get(route('admin.pengajuan.index'))
            ->assertOk()
            ->assertSee($satu->nik_tersamar)
            ->assertDontSee($satu->nik);

        // Ubah status keduanya menjadi Siap Diteruskan.
        foreach ([$satu, $dua] as $p) {
            $this->post(route('admin.pengajuan.status', $p), ['status' => 'Siap Diteruskan'])
                ->assertRedirect();
        }

        // Generate surat kolektif.
        $this->post(route('admin.surat.simpan'), [
            'jenis' => 'penerbitan',
            'pengajuan_id' => [$satu->id, $dua->id],
        ])->assertRedirect();

        $surat = Surat::first();
        $this->assertNotNull($surat);
        $this->assertSame('Surat Dibuat', $satu->fresh()->status);
        Storage::disk('local')->assertExists($surat->docx_path);
        Storage::disk('local')->assertExists($surat->pdf_path);

        // Isi DOCX: placeholder SRIKANDI utuh + kedua pemohon di tabel.
        $zip = new \ZipArchive;
        $zip->open(Storage::disk('local')->path($surat->docx_path));
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();
        foreach (['nomor_naskah', 'ttd_pengirim', 'nama_pengirim', 'nip_pengirim'] as $ph) {
            $this->assertStringContainsString($ph, $xml);
        }
        $this->assertStringContainsString('Contoh Pegawai Satu', $xml);
        $this->assertStringContainsString('Contoh Pegawai Dua', $xml);
        $this->assertStringContainsString('198502022015022002', $xml);

        // PDF valid dan memuat placeholder (teks tidak terkompresi di Dompdf
        // bisa ter-encode; cukup pastikan header PDF + ukuran wajar).
        $pdf = Storage::disk('local')->get($surat->pdf_path);
        $this->assertStringStartsWith('%PDF', $pdf);
        $this->assertGreaterThan(5000, strlen($pdf));

        // Pratinjau + arsip + unduh.
        $this->get(route('admin.surat.pratinjau', $surat))
            ->assertOk()->assertSee('${nomor_naskah}', false);
        $this->get(route('admin.surat.index'))->assertOk()->assertSee('Contoh Pegawai Satu');
        $this->get(route('admin.surat.unduh', [$surat, 'docx']))->assertOk();
        $this->get(route('admin.surat.unduh', [$surat, 'pdf']))->assertOk();

        // Ekspor Excel.
        $respons = $this->get(route('admin.pengajuan.ekspor'));
        $respons->assertOk();
        $this->assertStringContainsString(
            'spreadsheetml',
            $respons->headers->get('Content-Type')
        );

        // Unduh lampiran sebagai admin tercatat.
        $this->get(route('admin.lampiran.unduh', $lampiran))->assertOk();
        $this->assertDatabaseHas('unduhan_lampiran', ['lampiran_id' => $lampiran->id]);

        // Dashboard statistik tampil.
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Kiriman Baru');
    }

    public function test_retensi_menghapus_data_sensitif_setelah_setahun(): void
    {
        $this->post('/usul/penerbitan', $this->dataUsulan());
        $pengajuan = Pengajuan::first();
        $pengajuan->update([
            'status' => 'Selesai',
            'selesai_at' => now()->subDays(400),
        ]);

        $this->artisan('tte:retensi')->assertSuccessful();

        $pengajuan->refresh();
        $this->assertNull($pengajuan->nik);
        $this->assertNotNull($pengajuan->data_sensitif_dihapus_at);
        $this->assertSame(0, $pengajuan->lampiran()->count());
        // Data non-sensitif tetap ada.
        $this->assertSame('Contoh Pegawai Satu, S.Kom', $pengajuan->nama);
    }
}
