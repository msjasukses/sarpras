<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Klasifikasi kategori: kode (dipakai di kode aset), golongan KIB, ikon & warna tampilan
        Schema::table('kategori', function (Blueprint $table) {
            $table->string('kode', 10)->nullable()->unique()->after('id');
            $table->string('golongan', 2)->nullable()->after('nama');
            $table->string('ikon', 40)->nullable()->after('golongan');
            $table->string('warna', 20)->nullable()->after('ikon');
        });

        // Detail & spesifikasi aset
        Schema::table('inventaris', function (Blueprint $table) {
            $table->string('nomor_seri')->nullable()->after('merk');
            $table->json('spesifikasi_detail')->nullable()->after('spesifikasi');
            $table->date('garansi_sampai')->nullable()->after('sumber_dana');
            $table->string('foto')->nullable()->after('keterangan');
        });
    }

    public function down(): void
    {
        Schema::table('inventaris', function (Blueprint $table) {
            $table->dropColumn(['nomor_seri', 'spesifikasi_detail', 'garansi_sampai', 'foto']);
        });
        Schema::table('kategori', function (Blueprint $table) {
            $table->dropUnique(['kode']);
            $table->dropColumn(['kode', 'golongan', 'ikon', 'warna']);
        });
    }
};
