<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Profil & ganti password untuk pengguna yang sedang login (semua role). */
class ProfilController extends Controller
{
    public function edit(Request $request)
    {
        return view('users.profil', ['item' => $request->user()]);
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'nip' => 'nullable|string|max:30',
            'jabatan' => 'nullable|string|max:255',
            'telepon' => 'nullable|string|max:50',
        ], ['email.unique' => 'Email ini sudah dipakai akun lain.']);
        $user->update($data);
        return back()->with('success', 'Profil diperbarui.');
    }

    public function password(Request $request)
    {
        $request->validate([
            'password_lama' => 'required|current_password',
            'password' => ['required', 'confirmed', 'different:password_lama', Password::min(8)->letters()->numbers()],
        ], [
            'password_lama.current_password' => 'Password lama salah.',
            'password.confirmed' => 'Konfirmasi password tidak sama.',
            'password.different' => 'Password baru harus berbeda dari password lama.',
        ]);
        $request->user()->update(['password' => $request->password]);
        return back()->with('success', 'Password berhasil diganti.');
    }
}
