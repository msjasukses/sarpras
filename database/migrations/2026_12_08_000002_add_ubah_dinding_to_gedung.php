<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gedung', function (Blueprint $table) {
            // Ubahan tembok gedung 3D otomatis, diedit langsung di tampilan 3D.
            // Kunci "lantai|x,z" (titik tengah tembok, meter, 1 desimal) => {h: true} (dihapus) atau {o: [{t, j}]} (jendela/pintu).
            $table->json('ubah_dinding')->nullable()->after('tata_denah');
        });
    }

    public function down(): void
    {
        Schema::table('gedung', fn (Blueprint $table) => $table->dropColumn('ubah_dinding'));
    }
};
