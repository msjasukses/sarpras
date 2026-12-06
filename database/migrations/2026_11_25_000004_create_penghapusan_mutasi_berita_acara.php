<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Aset yang dihapuskan diarsipkan (soft delete), riwayatnya tetap tersimpan
        Schema::table('inventaris', fn (Blueprint $t) => $t->softDeletes());

        // Umur ekonomis kategori (tahun) untuk menghitung nilai buku
        Schema::table('kategori', fn (Blueprint $t) => $t->unsignedTinyInteger('umur_ekonomis')->nullable()->after('golongan'));

        Schema::create('penghapusan', function (Blueprint $table) {
            $table->id();
            $table->string('nomor', 50)->unique();
            $table->foreignId('inventaris_id')->nullable()->constrained('inventaris')->nullOnDelete();
            $table->foreignId('aset_dihapus_id')->nullable()->constrained('inventaris')->nullOnDelete(); // record yg diarsipkan (bisa pecahan)
            $table->unsignedInteger('jumlah')->default(1);
            $table->date('tanggal');
            $table->string('pengaju');
            $table->string('alasan', 20); // rusak_berat | usang | hilang | tidak_ekonomis | lainnya
            $table->text('keterangan')->nullable();
            $table->string('metode', 20)->default('dimusnahkan'); // dimusnahkan | dilelang | dihibahkan | dijual
            $table->decimal('nilai_buku', 15, 2)->default(0);
            $table->string('status', 20)->default('diajukan'); // diajukan | disetujui | ditolak
            $table->foreignId('disetujui_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('disetujui_pada')->nullable();
            $table->string('catatan_persetujuan')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('mutasi_aset', function (Blueprint $table) {
            $table->id();
            $table->string('nomor', 50)->unique();
            $table->foreignId('inventaris_id')->nullable()->constrained('inventaris')->nullOnDelete();
            $table->foreignId('aset_hasil_id')->nullable()->constrained('inventaris')->nullOnDelete(); // record setelah dipindah (bisa pecahan)
            $table->unsignedInteger('jumlah')->default(1);
            $table->string('jenis', 20)->default('antar_ruang'); // antar_ruang | antar_unit
            $table->foreignId('ruangan_asal_id')->nullable()->constrained('ruangan')->nullOnDelete();
            $table->foreignId('ruangan_tujuan_id')->nullable()->constrained('ruangan')->nullOnDelete();
            $table->string('unit_tujuan')->nullable(); // untuk mutasi keluar sekolah / ke unit lain
            $table->date('tanggal');
            $table->string('pengaju');
            $table->text('alasan');
            $table->string('status', 20)->default('diajukan'); // diajukan | disetujui | selesai | ditolak
            $table->foreignId('disetujui_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('disetujui_pada')->nullable();
            $table->string('catatan_persetujuan')->nullable();
            $table->date('tanggal_pelaksanaan')->nullable();
            $table->string('penerima')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('berita_acara', function (Blueprint $table) {
            $table->id();
            $table->string('nomor', 50)->unique();
            $table->string('jenis', 20); // penghapusan | mutasi
            $table->foreignId('penghapusan_id')->nullable()->constrained('penghapusan')->nullOnDelete();
            $table->foreignId('mutasi_id')->nullable()->constrained('mutasi_aset')->nullOnDelete();
            $table->date('tanggal');
            $table->string('perihal');
            $table->json('data'); // salinan isi BA saat diterbitkan
            $table->string('pihak_pertama')->nullable();
            $table->string('pihak_kedua')->nullable();
            $table->string('mengetahui')->nullable();
            $table->foreignId('ditandatangani_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('ditandatangani_pada')->nullable();
            $table->string('kode_verifikasi', 64)->unique();
            $table->timestamps();
        });

        Schema::table('dokumentasi', function (Blueprint $table) {
            $table->foreignId('penghapusan_id')->nullable()->after('pemeliharaan_id')->constrained('penghapusan')->nullOnDelete();
            $table->foreignId('mutasi_id')->nullable()->after('penghapusan_id')->constrained('mutasi_aset')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('dokumentasi', function (Blueprint $t) {
            $t->dropConstrainedForeignId('penghapusan_id');
            $t->dropConstrainedForeignId('mutasi_id');
        });
        Schema::dropIfExists('berita_acara');
        Schema::dropIfExists('mutasi_aset');
        Schema::dropIfExists('penghapusan');
        Schema::table('kategori', fn (Blueprint $t) => $t->dropColumn('umur_ekonomis'));
        Schema::table('inventaris', fn (Blueprint $t) => $t->dropSoftDeletes());
    }
};
