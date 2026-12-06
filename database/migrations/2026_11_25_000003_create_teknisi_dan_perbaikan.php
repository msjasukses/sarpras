<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teknisi', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('keahlian')->nullable(); // mis. Teknisi Elektronik
            $table->string('jenis', 20)->default('internal'); // internal | vendor
            $table->string('perusahaan')->nullable();
            $table->string('telepon', 50)->nullable();
            $table->string('email')->nullable();
            $table->boolean('aktif')->default(true);
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        Schema::table('pemeliharaan', function (Blueprint $table) {
            $table->foreignId('teknisi_id')->nullable()->after('pelaksana')->constrained('teknisi')->nullOnDelete();
            $table->string('dilaporkan_oleh')->nullable()->after('teknisi_id');
            $table->string('prioritas', 10)->default('sedang')->after('dilaporkan_oleh'); // rendah|sedang|tinggi|darurat
            $table->dateTime('mulai_dikerjakan')->nullable()->after('tanggal_selesai');
            $table->string('kondisi_setelah', 20)->nullable()->after('biaya'); // kondisi aset setelah diperbaiki
        });

        Schema::table('dokumentasi', function (Blueprint $table) {
            $table->foreignId('pemeliharaan_id')->nullable()->after('penerimaan_id')->constrained('pemeliharaan')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('dokumentasi', fn (Blueprint $t) => $t->dropConstrainedForeignId('pemeliharaan_id'));
        Schema::table('pemeliharaan', function (Blueprint $table) {
            $table->dropConstrainedForeignId('teknisi_id');
            $table->dropColumn(['dilaporkan_oleh', 'prioritas', 'mulai_dikerjakan', 'kondisi_setelah']);
        });
        Schema::dropIfExists('teknisi');
    }
};
