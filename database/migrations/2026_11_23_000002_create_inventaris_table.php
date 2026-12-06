<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventaris', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 50)->unique();
            $table->string('nama');
            $table->foreignId('kategori_id')->constrained('kategori')->restrictOnDelete();
            $table->foreignId('ruangan_id')->nullable()->constrained('ruangan')->nullOnDelete();
            $table->string('merk')->nullable();
            $table->text('spesifikasi')->nullable();
            $table->unsignedSmallInteger('tahun_perolehan')->nullable();
            $table->string('sumber_dana')->nullable();
            $table->decimal('harga', 15, 2)->default(0);
            $table->unsignedInteger('jumlah')->default(1);
            $table->string('satuan', 30)->default('unit');
            $table->string('kondisi', 20)->default('baik'); // baik | rusak_ringan | rusak_berat
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventaris');
    }
};
