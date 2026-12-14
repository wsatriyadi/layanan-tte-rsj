<?php

namespace Tests\Feature;

use App\Models\Pengajuan;
use App\Models\Pengaturan;
use App\Models\User;
use App\Services\TelegramService;
use App\Services\TurnstileService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Kunci Turnstile dan token/chat ID Telegram HANYA dikelola lewat menu
 * Pengaturan dashboard admin (tersimpan di database), tidak lewat .env.
 * Semua nilai di sini contoh fiktif untuk pengujian.
 */
class PengaturanTurnstileTelegramTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        // Tanpa bypass: perilaku produksi.
        config(['tte.dev_bypass_turnstile' => false]);
    }

    private function dataUsulan(): array
    {
        $pdf = fn (string $nama) => UploadedFile::fake()->createWithContent(
            $nama,
            "%PDF-1.4\n1 0 obj<</Type/Catalog>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF"
        );

        return [
            'nama' => 'Contoh Pegawai Satu, S.Kom',
            'nip' => '198001012010011001',
            'nik' => '6301010101800001',
            'pangkat' => 'Penata (III/c)',
            'jabatan' => 'Kepala Seksi Contoh',
            'whatsapp' => '081234567890',
            'file_ktp' => $pdf('ktp.pdf'),
            'file_sk_jabatan' => $pdf('sk.pdf'),
            'cf-turnstile-response' => 'token-contoh',
        ];
    }

    public function test_nilai_env_dan_config_tidak_dipakai(): void
    {
        // config/tte.php tidak lagi memuat kunci Turnstile/Telegram.
        $this->assertArrayNotHasKey('turnstile_site_key', config('tte'));
        $this->assertArrayNotHasKey('turnstile_secret_key', config('tte'));
        $this->assertArrayNotHasKey('telegram_bot_token', config('tte'));
        $this->assertArrayNotHasKey('telegram_chat_id', config('tte'));

        // Seandainya env/config lama masih terisi, nilainya harus diabaikan
        // selama pengaturan database kosong.
        config([
            'tte.turnstile_site_key' => 'site-key-dari-env',
            'tte.turnstile_secret_key' => 'secret-dari-env',
            'tte.telegram_bot_token' => 'token-dari-env',
            'tte.telegram_chat_id' => '111222333',
        ]);
        Http::fake();

        $turnstile = app(TurnstileService::class);
        $telegram = app(TelegramService::class);
        $this->assertFalse($turnstile->terkonfigurasi());
        $this->assertNull($turnstile->siteKey());
        $this->assertFalse($telegram->terkonfigurasi());
        $this->assertFalse($telegram->kirim('pesan contoh'));

        // Form publik tetap menolak dan site key env tidak ditampilkan.
        $this->get('/usul/penerbitan')
            ->assertOk()
            ->assertSee('belum dikonfigurasi admin')
            ->assertDontSee('site-key-dari-env');
        $this->post('/usul/penerbitan', $this->dataUsulan())
            ->assertSessionHasErrors('turnstile');
        $this->assertSame(0, Pengajuan::count());

        // Tidak ada panggilan keluar (Turnstile/Telegram) sama sekali.
        Http::assertNothingSent();
    }

    public function test_nilai_dari_pengaturan_database_dipakai(): void
    {
        Pengaturan::simpan('turnstile_site_key', 'site-key-contoh');
        Pengaturan::simpan('turnstile_secret_key', 'secret-contoh');
        Pengaturan::simpan('telegram_bot_token', 'token-bot-contoh');
        Pengaturan::simpan('telegram_chat_id', '987654321');

        Http::fake([
            'challenges.cloudflare.com/*' => Http::response(['success' => true]),
            'api.telegram.org/*' => Http::response(['ok' => true]),
        ]);

        // Site key dari database tampil di form publik.
        $this->get('/usul/penerbitan')
            ->assertOk()
            ->assertSee('site-key-contoh')
            ->assertDontSee('belum dikonfigurasi admin');

        // Kiriman lolos verifikasi dan notifikasi Telegram terkirim.
        $this->post('/usul/penerbitan', $this->dataUsulan())
            ->assertRedirect(route('terima-kasih'));
        $this->assertSame(1, Pengajuan::count());

        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'siteverify')
            && $r['secret'] === 'secret-contoh');
        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'api.telegram.org/bottoken-bot-contoh/sendMessage')
            && (string) $r['chat_id'] === '987654321');
    }

    public function test_halaman_pengaturan_status_dan_rahasia_tidak_tampil(): void
    {
        $admin = User::create([
            'name' => 'Admin Contoh',
            'username' => 'admin',
            'password' => Hash::make('kata-sandi-contoh-123'),
        ]);
        $this->actingAs($admin);

        // Awalnya belum terisi.
        $this->get(route('admin.pengaturan'))
            ->assertOk()
            ->assertSee('Belum lengkap — form publik menolak kiriman')
            ->assertSee('Belum lengkap — notifikasi tidak terkirim');

        // Admin mengisi lewat menu Pengaturan.
        $this->put(route('admin.pengaturan.simpan'), [
            'turnstile_site_key' => 'site-key-contoh',
            'turnstile_secret_key' => 'secret-contoh-rahasia',
            'telegram_bot_token' => 'token-bot-contoh-rahasia',
            'telegram_chat_id' => '987654321',
        ])->assertRedirect();

        // Status berubah terisi; rahasia tidak ditampilkan utuh.
        $this->get(route('admin.pengaturan'))
            ->assertOk()
            ->assertSee('Terisi — form publik aktif')
            ->assertSee('Terisi — notifikasi aktif')
            ->assertSee('site-key-contoh')
            ->assertDontSee('secret-contoh-rahasia')
            ->assertDontSee('token-bot-contoh-rahasia');
    }
}
