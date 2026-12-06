<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Riwayat mutasi aset: pencatatan awal, pindah lokasi, perubahan kondisi, pengadaan, dll.
        Schema::create('riwayat_inventaris', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventaris_id')->constrained('inventaris')->cascadeOnDelete();
            $table->date('tanggal');
            $table->string('jenis', 20); // pencatatan | pindah | kondisi | pengadaan | pecah | koreksi
            $table->foreignId('ruangan_asal_id')->nullable()->constrained('ruangan')->nullOnDelete();
            $table->foreignId('ruangan_tujuan_id')->nullable()->constrained('ruangan')->nullOnDelete();
            $table->string('kondisi_asal', 20)->nullable();
            $table->string('kondisi_tujuan', 20)->nullable();
            $table->unsignedInteger('jumlah')->nullable();
            $table->string('keterangan')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Jadwal servis berkala
        Schema::table('pemeliharaan', function (Blueprint $table) {
            $table->unsignedSmallInteger('interval_hari')->nullable()->after('tipe');
            $table->foreignId('lanjutan_id')->nullable()->after('interval_hari')->constrained('pemeliharaan')->nullOnDelete();
        });

        // Sirkulasi peminjaman barang & ruang
        Schema::create('peminjaman', function (Blueprint $table) {
            $table->id();
            $table->string('nomor', 50)->unique();
            $table->string('tipe', 10); // barang | ruang
            $table->foreignId('ruangan_id')->nullable()->constrained('ruangan')->nullOnDelete();
            $table->string('peminjam');
            $table->string('kategori_peminjam', 20)->default('guru'); // guru | siswa | tendik | umum
            $table->string('unit')->nullable(); // kelas / unit kerja
            $table->string('kontak')->nullable();
            $table->text('keperluan');
            $table->dateTime('mulai');
            $table->dateTime('selesai');
            $table->string('status', 20)->default('diajukan'); // diajukan|disetujui|ditolak|dipinjam|dikembalikan|dibatalkan
            $table->foreignId('disetujui_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('disetujui_pada')->nullable();
            $table->string('catatan_persetujuan')->nullable();
            $table->dateTime('dipinjam_pada')->nullable();
            $table->dateTime('dikembalikan_pada')->nullable();
            $table->string('catatan_pengembalian')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['status', 'mulai', 'selesai']);
        });

        Schema::create('peminjaman_detail', function (Blueprint $table) {
            $table->id();
            $table->foreignId('peminjaman_id')->constrained('peminjaman')->cascadeOnDelete();
            $table->foreignId('inventaris_id')->constrained('inventaris')->cascadeOnDelete();
            $table->unsignedInteger('jumlah')->default(1);
            $table->string('kondisi_kembali', 20)->nullable();
            $table->string('keterangan')->nullable();
            $table->timestamps();
        });

        // Pengadaan (pengajuan) & penerimaan barang baru
        Schema::create('pengadaan', function (Blueprint $table) {
            $table->id();
            $table->string('nomor', 50)->unique();
            $table->date('tanggal');
            $table->string('pengaju');
            $table->string('unit')->nullable();
            $table->string('judul');
            $table->text('alasan')->nullable();
            $table->string('sumber_dana')->nullable();
            $table->string('status', 20)->default('diajukan'); // diajukan|disetujui|ditolak|sebagian|selesai
            $table->foreignId('disetujui_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('disetujui_pada')->nullable();
            $table->string('catatan_persetujuan')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('pengadaan_detail', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengadaan_id')->constrained('pengadaan')->cascadeOnDelete();
            $table->string('jenis', 20); // inventaris | bhp
            $table->string('nama_barang');
            $table->foreignId('kategori_id')->nullable()->constrained('kategori')->nullOnDelete();
            $table->foreignId('barang_id')->nullable()->constrained('barang_habis_pakai')->nullOnDelete();
            $table->text('spesifikasi')->nullable();
            $table->unsignedInteger('jumlah');
            $table->string('satuan', 30)->default('unit');
            $table->decimal('harga_estimasi', 15, 2)->default(0);
            $table->unsignedInteger('jumlah_diterima')->default(0);
            $table->timestamps();
        });

        Schema::create('penerimaan', function (Blueprint $table) {
            $table->id();
            $table->string('nomor', 50)->unique();
            $table->foreignId('pengadaan_id')->constrained('pengadaan')->cascadeOnDelete();
            $table->date('tanggal');
            $table->string('penerima');
            $table->string('pemasok')->nullable();
            $table->foreignId('ruangan_id')->nullable()->constrained('ruangan')->nullOnDelete();
            $table->text('catatan')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('penerimaan_detail', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penerimaan_id')->constrained('penerimaan')->cascadeOnDelete();
            $table->foreignId('pengadaan_detail_id')->constrained('pengadaan_detail')->cascadeOnDelete();
            $table->unsignedInteger('jumlah');
            $table->decimal('harga_satuan', 15, 2)->default(0);
            $table->foreignId('inventaris_id')->nullable()->constrained('inventaris')->nullOnDelete();
            $table->foreignId('barang_id')->nullable()->constrained('barang_habis_pakai')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penerimaan_detail');
        Schema::dropIfExists('penerimaan');
        Schema::dropIfExists('pengadaan_detail');
        Schema::dropIfExists('pengadaan');
        Schema::dropIfExists('peminjaman_detail');
        Schema::dropIfExists('peminjaman');
        Schema::table('pemeliharaan', function (Blueprint $table) {
            $table->dropConstrainedForeignId('lanjutan_id');
            $table->dropColumn('interval_hari');
        });
        Schema::dropIfExists('riwayat_inventaris');
    }
};
