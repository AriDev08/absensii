{{-- resources/views/auth/login.blade.php --}}
<!doctype html>
<html lang="{{ str_replace('_','-', app()->getLocale()) }}">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>{{ isset($title) ? $title : 'Login - ' . config('app.name') }}</title>

  {{-- Tailwind cepat (untuk development) --}}
  <script src="https://cdn.tailwindcss.com"></script>

  <style>
    /* Sedikit styling tambahan untuk tampilan */
    body { background: linear-gradient(180deg,#eef2ff 0%, #fff 60%); }
    .glass { background: rgba(255,255,255,0.8); backdrop-filter: blur(6px); }
  </style>
</head>
<body class="min-h-screen flex items-center justify-center py-12 px-4">

  <div class="w-full max-w-3xl mx-auto">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 items-stretch">
      {{-- Left: Branding / Ilustrasi --}}
      <div class="hidden md:flex flex-col items-center justify-center p-8 rounded-2xl glass shadow-lg">
        <div class="w-28 h-28 rounded-full bg-gradient-to-br from-indigo-600 to-indigo-400 flex items-center justify-center text-4xl font-extrabold text-white">
          {{ strtoupper(substr(config('app.name','A'),0,1)) }}
        </div>
        <h3 class="mt-6 text-2xl font-semibold text-gray-800">{{ config('app.name', 'Aplikasi') }}</h3>
        <p class="mt-2 text-sm text-gray-600 text-center px-4">
          Masuk untuk mengelola data siswa, absensi, dan kartu RFID. Tampilan ini ringan dan responsif.
        </p>
      </div>

      {{-- Right: Form --}}
      <div class="bg-white rounded-2xl shadow-lg p-8">
        <h2 class="text-2xl font-semibold text-gray-800 mb-4">Masuk ke akun Anda</h2>

        {{-- optional: tetap tampilkan semua error di atas sebagai fallback --}}
        @if ($errors->any() && !($errors->has('username') || $errors->has('password')))
          <div class="mb-4 text-sm text-red-600">
            <ul class="list-disc ml-5">
              @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
              @endforeach
            </ul>
          </div>
        @endif

        <form method="POST" action="{{ route('login') }}" class="space-y-4" id="loginForm" novalidate>
          @csrf

          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Username</label>
            <input type="text" name="username" value="{{ old('username') }}" required autofocus
              class="w-full rounded-lg border border-gray-200 px-4 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-300 @error('username') border-red-500 ring-red-100 @enderror" />
            @error('username')
              <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
            @enderror
          </div>

          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Password</label>
            <input type="password" name="password" required
              class="w-full rounded-lg border border-gray-200 px-4 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-300 @error('password') border-red-500 ring-red-100 @enderror" />
            @error('password')
              <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
            @enderror
          </div>

          <div class="flex items-center justify-between text-sm">
            <label class="inline-flex items-center gap-2">
              <input type="checkbox" name="remember" id="remember" class="rounded text-indigo-600 focus:ring-0">
              <span class="text-gray-600">Ingat saya</span>
            </label>
            <a href="#" class="text-indigo-600 hover:underline">Lupa password?</a>
          </div>

          <div class="pt-2">
            <button type="submit"
              id="loginBtn"
              class="w-full inline-flex items-center justify-center gap-3 bg-indigo-600 hover:bg-indigo-700 text-white font-medium py-2 px-4 rounded-lg">
              <svg id="login-spinner" class="hidden animate-spin h-4 w-4" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
              </svg>
              <span id="login-text">Masuk</span>
            </button>
          </div>
        </form>

        <p class="mt-6 text-center text-sm text-gray-500">
          Belum punya akun?
          <a href="#" class="text-indigo-600 hover:underline">Hubungi admin</a>
        </p>
      </div>
    </div>
  </div>

  <script>
    // tampilkan spinner saat submit
    const form = document.getElementById('loginForm');
    const spinner = document.getElementById('login-spinner');
    const loginText = document.getElementById('login-text');
    const loginBtn = document.getElementById('loginBtn');

    form?.addEventListener('submit', function(){
      spinner.classList.remove('hidden');
      loginText.textContent = 'Sedang masuk...';
      // disable button agar tidak double submit
      loginBtn.disabled = true;
    });

    // fokus otomatis ke field yang error bila ada
    document.addEventListener('DOMContentLoaded', function(){
      @if($errors->has('username'))
        document.querySelector('input[name="username"]').focus();
      @elseif($errors->has('password'))
        document.querySelector('input[name="password"]').focus();
      @endif
    });
  </script>
</body>
</html>
