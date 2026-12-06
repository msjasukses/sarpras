<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pemeliharaan', function (Blueprint $table) {
            $table->id();
            $table->string('nomor', 50)->unique();
            $table->string('jenis', 30); // gedung | alat_pembelajaran | ruang_lab
            $table->string('objek'); // nama gedung / alat / lab yang dipelihara
            $table->foreignId('ruangan_id')->nullable()->constrained('ruangan')->nullOnDelete();
            $table->foreignId('inventaris_id')->nullable()->constrained('inventaris')->nullOnDelete();
            $table->date('tanggal');
            $table->date('tanggal_selesai')->nullable();
            $table->string('tipe', 20)->default('perbaikan'); // rutin | perbaikan
            $table->text('uraian');
            $table->text('tindakan')->nullable();
            $table->string('pelaksana')->nullable();
            $table->decimal('biaya', 15, 2)->default(0);
            $table->string('status', 20)->default('dijadwalkan'); // dijadwalkan | proses | selesai
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pemeliharaan');
    }
};
