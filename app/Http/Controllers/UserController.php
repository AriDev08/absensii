<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $q = $request->query('q');

        $users = User::when($q, function($query, $q) {
                $query->where('name', 'like', "%{$q}%")
                      ->orWhere('email', 'like', "%{$q}%")
                      ->orWhere('username', 'like', "%{$q}%")
                      ->orWhere('jabatan', 'like', "%{$q}%");
            })
            ->orderBy('id', 'desc')
            ->paginate(15)
            ->withQueryString();

        return view('users.index', compact('users', 'q'));
    }

    public function create()
    {
        $roles = ['siswa','guru','admin'];
        return view('users.create', compact('roles'));
    }

    public function store(Request $request)
    {
        $rules = [
            'username' => ['nullable','string','max:50','unique:users,username'],
            'name'     => ['required','string','max:150'],
            'email'    => ['nullable','email','max:150','unique:users,email'],
            'no_wa'    => ['nullable','string','max:20'],
            'role'     => ['required', Rule::in(['siswa','guru','admin'])],
            'jabatan'  => ['nullable','string','max:150'],
            'password' => ['nullable','string','min:6'],
        ];

        $data = $request->validate($rules);

        $plainPassword = $data['password'] ?? Str::random(8);

        $user = User::create([
            'username' => $data['username'] ?? null,
            'name'     => $data['name'],
            'email'    => $data['email'] ?? null,
            'no_wa'    => $data['no_wa'] ?? null,
            'role'     => $data['role'],
            'jabatan'  => $data['jabatan'] ?? null,
            'password' => Hash::make($plainPassword),
        ]);

        // Di development: tampilkan password sementara. Di production: kirim via email/WA.
        return redirect()->route('users.index')->with('success', 'User berhasil dibuat. Password: ' . $plainPassword);
    }
}
