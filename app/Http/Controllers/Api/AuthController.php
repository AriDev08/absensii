<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\Siswa;
use Illuminate\Support\Facades\Log;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        Log::info('LOGIN REQUEST from Flutter', [
            'ip' => $request->ip(),
            'ua' => $request->userAgent(),
            'body' => $request->all(),
        ]);

        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $username = $request->input('username');
        $password = $request->input('password');

        // 1) Coba authenticate normal (tabel users)
        $credentials = ['username' => $username, 'password' => $password];

        if (Auth::attempt($credentials)) {
            $user = Auth::user();
            $token = $user->createToken('mobile-token')->plainTextToken;

            return response()->json([
                'message' => 'Login berhasil',
                'token' => $token,
                // hanya kirim field aman
                'user' => $user->only(['id','name','username','email','role','siswa_id','guru_id']),
            ], 200);
        }

        // 2) Coba login via tabel siswas (username = nis, password = nokartu)
        $siswa = Siswa::where('nis', $username)->first();

        if ($siswa && !empty($siswa->nokartu) && $siswa->nokartu === $password) {
            // cari user terkait siswa
            $user = User::where('siswa_id', $siswa->id)->first();

            // auto-create minimal user untuk siswa jika belum ada
            if (! $user) {
                $uUsername = $siswa->nis;
                $base = $uUsername;
                $i = 1;
                while (User::where('username', $uUsername)->exists()) {
                    $uUsername = $base . '.' . $i++;
                }

                $user = User::create([
                    'name' => $siswa->nama ?? ('Siswa ' . $siswa->id),
                    'username' => $uUsername,
                    'email' => null,
                    'no_wa' => '',
                    // simpan password hash (boleh isi dengan nis atau random)
                    'password' => Hash::make($siswa->nis),
                    'role' => 'siswa',
                    'siswa_id' => $siswa->id,
                ]);
            }

            $token = $user->createToken('mobile-token')->plainTextToken;

            return response()->json([
                'message' => 'Login berhasil (via siswa)',
                'token' => $token,
                'user' => $user->only(['id','name','username','email','role','siswa_id']),
            ], 200);
        }

        // gagal
        return response()->json(['message' => 'Username atau password salah'], 401);
    }

    public function logout(Request $request)
    {
        $user = $request->user();
        if ($user && $request->user()->currentAccessToken()) {
            $request->user()->currentAccessToken()->delete();
            return response()->json(['message' => 'Berhasil logout']);
        }
        return response()->json(['message' => 'User tidak ditemukan'], 401);
    }

    public function me(Request $request)
    {
        return response()->json(['user' => $request->user()]);
    }
}
