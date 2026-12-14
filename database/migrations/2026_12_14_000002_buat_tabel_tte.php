<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengajuan', function (Blueprint $table) {
            $table->id();
            $table->string('kode_tiket', 20)->unique();
            $table->enum('jenis', ['penerbitan', 'perpanjangan', 'laporan']);
            $table->string('nama');
            $table->string('nip', 18)->index();
            $table->string('nik', 16)->nullable();
            $table->string('jabatan');
            $table->string('pangkat')->nullable();
            $table->string('whatsapp', 20);
            $table->string('kategori')->nullable();
            $table->text('uraian')->nullable();
            $table->boolean('dijalankan_admin')->default(false);
            $table->string('nama_admin')->nullable();
            $table->string('status', 40)->index();
            $table->text('catatan_publik')->nullable();
            $table->text('catatan_internal')->nullable();
            $table->timestamp('selesai_at')->nullable();
            $table->timestamp('data_sensitif_dihapus_at')->nullable();
            $table->timestamps();
        });

        Schema::create('lampiran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengajuan_id')->constrained('pengajuan')->cascadeOnDelete();
            $table->enum('jenis', ['ktp', 'sk_jabatan', 'sk_admin', 'laporan']);
            $table->string('nama_asli');
            $table->string('path');
            $table->string('mime', 100);
            $table->unsignedInteger('ukuran');
            $table->timestamps();
        });

        Schema::create('riwayat_status', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengajuan_id')->constrained('pengajuan')->cascadeOnDelete();
            $table->string('status_dari', 40)->nullable();
            $table->string('status_ke', 40);
            $table->text('catatan')->nullable();
            $table->string('oleh')->nullable();
            $table->timestamps();
        });

        Schema::create('surat', function (Blueprint $table) {
            $table->id();
            $table->enum('jenis', ['penerbitan', 'perpanjangan']);
            $table->string('docx_path');
            $table->string('pdf_path');
            $table->string('dibuat_oleh')->nullable();
            $table->timestamps();
        });

        Schema::create('surat_pengajuan', function (Blueprint $table) {
            $table->foreignId('surat_id')->constrained('surat')->cascadeOnDelete();
            $table->foreignId('pengajuan_id')->constrained('pengajuan')->cascadeOnDelete();
            $table->primary(['surat_id', 'pengajuan_id']);
        });

        Schema::create('unduhan_lampiran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lampiran_id')->constrained('lampiran')->cascadeOnDelete();
            $table->string('username')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamps();
        });

        Schema::create('pengaturan', function (Blueprint $table) {
            $table->string('kunci')->primary();
            $table->text('nilai')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengaturan');
        Schema::dropIfExists('unduhan_lampiran');
        Schema::dropIfExists('surat_pengajuan');
        Schema::dropIfExists('surat');
        Schema::dropIfExists('riwayat_status');
        Schema::dropIfExists('lampiran');
        Schema::dropIfExists('pengajuan');
    }
};
