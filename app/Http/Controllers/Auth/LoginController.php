<?php
namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class LoginController extends Controller
{
    public function showLoginForm()
    {
        return view('auth.login'); // sesuaikan path view Anda
    }

    public function login(Request $request)
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        // cari user berdasarkan username
        $user = User::where('username', $request->username)->first();

        if (! $user) {
            // username tidak ditemukan
            return back()
                ->withErrors(['username' => 'Username tidak ditemukan'])
                ->withInput($request->only('username'));
        }

        // cek password
        if (! Hash::check($request->password, $user->password)) {
            return back()
                ->withErrors(['password' => 'Password salah'])
                ->withInput($request->only('username'));
        }

        // login
        Auth::login($user, $request->filled('remember'));

        // sukses -> redirect ke intended
        return redirect()->intended('/');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/login');
    }
}
