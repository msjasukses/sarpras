<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gedung', function (Blueprint $table) {
            $table->string('warna_dinding', 7)->nullable()->after('warna'); // kosong: krem bawaan
            $table->string('warna_atap', 7)->nullable()->after('warna_dinding'); // kosong: genteng tanah liat asli
        });
    }

    public function down(): void
    {
        Schema::table('gedung', function (Blueprint $table) {
            $table->dropColumn(['warna_dinding', 'warna_atap']);
        });
    }
};
