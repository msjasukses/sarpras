<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'role',
        'nip',
        'jabatan',
        'telepon',
        'aktif',
        'terakhir_login_at',
        'password',
    ];

    public const ROLE = ['admin' => 'Admin', 'kepsek' => 'Kepala Sekolah', 'petugas' => 'Petugas Sarpras'];

    public const WARNA_ROLE = ['admin' => 'danger', 'kepsek' => 'primary', 'petugas' => 'success'];

    /** Ringkasan hak akses tiap role (ditampilkan di halaman manajemen user). */
    public const HAK_AKSES = [
        'admin' => 'Semua menu, persetujuan, dan manajemen user.',
        'kepsek' => 'Semua menu dan persetujuan (peminjaman, pengadaan, penghapusan, mutasi). Tidak bisa mengelola user.',
        'petugas' => 'Pencatatan harian: aset, stok, peminjaman, pemeliharaan, pengajuan. Tidak bisa menyetujui atau mengelola user.',
    ];

    public function getRoleLabelAttribute(): string
    {
        return self::ROLE[$this->role] ?? ucfirst((string) $this->role);
    }

    public function getInisialAttribute(): string
    {
        $kata = preg_split('/\s+/', trim($this->name));
        return strtoupper(mb_substr($kata[0] ?? '?', 0, 1) . mb_substr($kata[1] ?? '', 0, 1));
    }

    public function getWarnaAvatarAttribute(): string
    {
        $warna = ['#2563eb', '#16a34a', '#f59e0b', '#7c3aed', '#db2777', '#0891b2', '#ea580c'];
        return $warna[crc32((string) $this->email) % count($warna)];
    }

    /** Admin dan Kepala Sekolah boleh menyetujui peminjaman, pengadaan, penghapusan, dan mutasi. */
    public function bisaMenyetujui(): bool
    {
        return in_array($this->role, ['admin', 'kepsek']);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'terakhir_login_at' => 'datetime',
            'aktif' => 'boolean',
            'password' => 'hashed',
        ];
    }
}
