<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supplier', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('bidang')->nullable(); // mis. Elektronik & IT
            $table->string('kontak_person')->nullable();
            $table->string('telepon', 50)->nullable();
            $table->string('email')->nullable();
            $table->text('alamat')->nullable();
            $table->string('npwp', 30)->nullable();
            $table->boolean('aktif')->default(true);
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        Schema::table('pengadaan', function (Blueprint $table) {
            $table->string('prioritas', 10)->default('sedang')->after('sumber_dana'); // rendah|sedang|tinggi|mendesak
            $table->date('dibutuhkan_tanggal')->nullable()->after('prioritas');
            $table->foreignId('supplier_id')->nullable()->after('dibutuhkan_tanggal')->constrained('supplier')->nullOnDelete();
        });

        Schema::table('penerimaan', function (Blueprint $table) {
            $table->foreignId('supplier_id')->nullable()->after('penerima')->constrained('supplier')->nullOnDelete();
            $table->string('no_faktur', 100)->nullable()->after('pemasok');
            $table->unsignedTinyInteger('penilaian')->nullable()->after('no_faktur'); // 1-5 bintang untuk supplier
        });

        // Foto & dokumen: foto barang, BAST, faktur, penawaran harga, dll.
        Schema::create('dokumentasi', function (Blueprint $table) {
            $table->id();
            $table->string('jenis', 20)->default('foto_barang');
            $table->string('judul')->nullable();
            $table->string('file');
            $table->string('nama_asli')->nullable();
            $table->string('mime', 100)->nullable();
            $table->unsignedInteger('ukuran')->default(0);
            $table->foreignId('inventaris_id')->nullable()->constrained('inventaris')->nullOnDelete();
            $table->foreignId('pengadaan_id')->nullable()->constrained('pengadaan')->nullOnDelete();
            $table->foreignId('penerimaan_id')->nullable()->constrained('penerimaan')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dokumentasi');
        Schema::table('penerimaan', function (Blueprint $table) {
            $table->dropConstrainedForeignId('supplier_id');
            $table->dropColumn(['no_faktur', 'penilaian']);
        });
        Schema::table('pengadaan', function (Blueprint $table) {
            $table->dropConstrainedForeignId('supplier_id');
            $table->dropColumn(['prioritas', 'dibutuhkan_tanggal']);
        });
        Schema::dropIfExists('supplier');
    }
};
