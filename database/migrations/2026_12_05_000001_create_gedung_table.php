<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gedung', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->unique(); // dicocokkan dengan ruangan.gedung
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->json('denah')->nullable(); // sudut bangunan: [[lng, lat], ...]
            $table->unsignedSmallInteger('jumlah_lantai')->default(1);
            $table->decimal('tinggi_lantai', 4, 1)->default(3.5); // meter
            $table->string('warna', 7)->default('#2563eb');
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gedung');
    }
};
