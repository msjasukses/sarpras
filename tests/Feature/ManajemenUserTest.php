<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ManajemenUserTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function u(string $email): User
    {
        return User::where('email', $email)->first();
    }

    public function test_hanya_admin_yang_bisa_mengelola_user(): void
    {
        $this->actingAs($this->u('admin@sarpras.test'));
        $this->get('/users')->assertOk()->assertSee('Daftar Pengguna')->assertSee('Hak Akses per Role')->assertSee('kepsek@sarpras.test');
        $this->get('/users?role=kepsek')->assertOk()->assertDontSee('petugas@sarpras.test');
        $this->get('/users/create')->assertOk();
        $this->get('/users/' . $this->u('petugas@sarpras.test')->id)->assertOk()->assertSee('Reset Password');
        $this->get('/')->assertSee('Manajemen User');

        foreach (['petugas@sarpras.test', 'kepsek@sarpras.test'] as $email) {
            $this->actingAs($this->u($email));
            $this->get('/users')->assertForbidden();
            $this->post('/users', [])->assertForbidden();
            $this->get('/')->assertOk()->assertDontSee('Manajemen User');
            $this->get('/profil')->assertOk()->assertSee('Ganti Password');
        }
    }

    public function test_buat_user_baru_lalu_login(): void
    {
        $this->actingAs($this->u('admin@sarpras.test'));
        $data = ['name' => 'Bu Rina', 'email' => 'rina@sarpras.test', 'role' => 'petugas', 'jabatan' => 'Staf Sarpras', 'aktif' => 1];

        $this->post('/users', $data + ['password' => 'pendek', 'password_confirmation' => 'pendek'])->assertSessionHasErrors('password');
        $this->post('/users', $data + ['password' => 'rahasia123', 'password_confirmation' => 'beda12345'])->assertSessionHasErrors('password');
        $this->post('/users', array_merge($data, ['email' => 'admin@sarpras.test', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123']))->assertSessionHasErrors('email');
        $this->post('/users', $data + ['password' => 'rahasia123', 'password_confirmation' => 'rahasia123'])->assertRedirect();

        $rina = $this->u('rina@sarpras.test');
        $this->assertSame('petugas', $rina->role);
        $this->assertTrue(Hash::check('rahasia123', $rina->password));

        auth()->logout();
        $this->post('/login', ['email' => 'rina@sarpras.test', 'password' => 'rahasia123'])->assertRedirect('/');
        $this->assertNotNull($rina->fresh()->terakhir_login_at);
    }

    public function test_akun_nonaktif_tidak_bisa_login_dan_sesi_diputus(): void
    {
        $admin = $this->u('admin@sarpras.test');
        $petugas = $this->u('petugas@sarpras.test');

        $this->actingAs($admin)->post("/users/{$petugas->id}/aktif")->assertSessionHas('success');
        $this->assertFalse($petugas->fresh()->aktif);

        // Sesi yang masih berjalan langsung dikeluarkan
        $this->actingAs($petugas->fresh())->get('/')->assertRedirect('/login');
        $this->assertGuest();

        $this->post('/login', ['email' => 'petugas@sarpras.test', 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();

        // Admin tidak bisa menonaktifkan / menghapus diri sendiri, dan role dirinya terkunci
        $this->actingAs($admin);
        $this->post("/users/{$admin->id}/aktif")->assertSessionHas('error');
        $this->delete("/users/{$admin->id}")->assertSessionHas('error');
        $this->put("/users/{$admin->id}", ['name' => 'Admin Baru', 'email' => 'admin@sarpras.test', 'role' => 'petugas'])->assertRedirect();
        $this->assertSame('admin', $admin->fresh()->role);
        $this->assertTrue($admin->fresh()->aktif);
        $this->assertSame('Admin Baru', $admin->fresh()->name);
    }

    public function test_hapus_user_dan_reset_password(): void
    {
        $this->actingAs($this->u('admin@sarpras.test'));

        // Kepsek sudah menandatangani BA / menyetujui di seeder, tetapi tidak mencatat data -> boleh dihapus? cek akun baru tanpa jejak
        $baru = User::create(['name' => 'Tamu', 'email' => 'tamu@sarpras.test', 'role' => 'petugas', 'password' => 'rahasia123']);
        $this->delete("/users/{$baru->id}")->assertRedirect('/users');
        $this->assertNull(User::find($baru->id));

        // Admin punya banyak catatan di seeder -> tidak dihapus, hanya dinonaktifkan. Pakai admin kedua sebagai pelaku.
        $admin2 = User::create(['name' => 'Admin Dua', 'email' => 'admin2@sarpras.test', 'role' => 'admin', 'password' => 'rahasia123'])->fresh();
        $this->actingAs($admin2)->delete('/users/' . $this->u('admin@sarpras.test')->id)->assertRedirect('/users');
        $this->assertNotNull($this->u('admin@sarpras.test'));
        $this->assertFalse($this->u('admin@sarpras.test')->aktif);

        $petugas = $this->u('petugas@sarpras.test');
        $this->put("/users/{$petugas->id}/password", ['password' => 'baru12345', 'password_confirmation' => 'baru12345'])->assertSessionHas('success');
        $this->assertTrue(Hash::check('baru12345', $petugas->fresh()->password));
    }

    public function test_profil_dan_ganti_password_sendiri(): void
    {
        $petugas = $this->u('petugas@sarpras.test');
        $this->actingAs($petugas);
        $this->put('/profil', ['name' => 'Petugas Baru', 'email' => 'petugas@sarpras.test', 'telepon' => '0812'])->assertSessionHas('success');
        $this->assertSame('Petugas Baru', $petugas->fresh()->name);

        $this->put('/profil/password', ['password_lama' => 'salah', 'password' => 'baru12345', 'password_confirmation' => 'baru12345'])
            ->assertSessionHasErrors('password_lama');
        $this->put('/profil/password', ['password_lama' => 'password', 'password' => 'baru12345', 'password_confirmation' => 'baru12345'])
            ->assertSessionHas('success');
        $this->assertTrue(Hash::check('baru12345', $petugas->fresh()->password));
    }

    public function test_percobaan_login_dibatasi(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'admin@sarpras.test', 'password' => 'salah']);
        }
        $this->post('/login', ['email' => 'admin@sarpras.test', 'password' => 'salah'])->assertStatus(429);
    }
}
