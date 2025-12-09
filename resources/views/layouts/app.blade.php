<!doctype html>
<html lang="id" class="{{ request()->cookie('theme') === 'dark' ? 'dark' : '' }} antialiased">
<head>
  <meta charset="utf-8" />
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>@yield('title', 'Dashboard') — Absensi</title>

  <!-- VERY EARLY: theme init to avoid FOUC -->
  <script>
    (function(){
      try {
        // read cookie helper
        function readCookie(name){
          var m = document.cookie.match('(?:^|; )' + name + '=([^;]*)');
          return m ? decodeURIComponent(m[1]) : null;
        }

        // priority: localStorage -> cookie -> system
        var saved = null;
        try { saved = localStorage.getItem('theme'); } catch(e){ saved = null; }

        if (saved === 'dark' || saved === 'light') {
          document.documentElement.classList.toggle('dark', saved === 'dark');
        } else {
          var c = readCookie('theme');
          if (c === 'dark' || c === 'light') {
            document.documentElement.classList.toggle('dark', c === 'dark');
          } else if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
            document.documentElement.classList.add('dark');
          } else {
            document.documentElement.classList.remove('dark');
          }
        }

        // expose theme value for debugging / server-side usage if needed
        document.documentElement.setAttribute('data-theme', document.documentElement.classList.contains('dark') ? 'dark' : 'light');
      } catch(e){}
    })();
  </script>

  <style>
    :root{
      --brand: #0b3a66;
      --muted: #6b7280;
      --card: #ffffff;
      --bg: #ffffff;
      --text: #111827;
      --muted-text: #6b7280;
    }
    .dark{
      --brand: #93c5fd;
      --muted: #9ca3af;
      --card: #0b1220;
      --bg: #0f1724;
      --text: #f8fafc;
      --muted-text: #94a3b8;
    }
    html,body{
      background: var(--bg);
      color: var(--text);
    }
    .card-bg { background: var(--card); color: var(--text); }
    ::-webkit-scrollbar { width: 10px; height:10px; }
    ::-webkit-scrollbar-thumb { background: rgba(15,23,42,0.06); border-radius: 999px; }
    .dark ::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.06); }
  </style>

  <script>
    window.tailwind = window.tailwind || {};
    tailwind.config = { darkMode: 'class', theme: { extend: {} } }
  </script>
  <script src="https://cdn.tailwindcss.com"></script>

  <!-- libs -->
  <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

  <!-- font -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">

  @stack('head')
</head>

<body class="min-h-screen flex flex-col">
  <!-- Topbar -->
  <header class="border-b" style="background: var(--card);">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <div class="flex items-center justify-between h-16">
        <div class="flex items-center gap-3">
          <div class="w-10 h-10 rounded-md bg-gradient-to-br from-blue-700 to-cyan-500 flex items-center justify-center text-white font-bold">WH</div>
          <div>
            <div class="text-sm font-semibold" style="color:var(--brand)">SMK Wira Harapan</div>
            <div class="text-xs" style="color:var(--muted-text); margin-top: -2px;">Sistem RFID Sekolah</div>
          </div>
        </div>

        <!-- Theme toggle -->
        <div class="flex items-center gap-3">
          <button id="themeToggle" aria-label="Toggle dark mode" aria-pressed="false" class="group p-2 rounded-md hover:bg-gray-100 dark:hover:bg-gray-700">
            <svg id="sun" class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" role="img" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M12 3v2m0 14v2m9-9h-2M5 12H3m15.36-6.36l-1.42 1.42M7.05 16.95l-1.42 1.42m12.02 0l1.42-1.42M7.05 7.05L5.63 5.63M12 8a4 4 0 100 8 4 4 0 000-8z" />
            </svg>
            <svg id="moon" class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" role="img" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z" />
            </svg>
          </button>
        </div>
      </div>
    </div>
  </header>

  <!-- Page content -->
  <div class="flex-1 flex overflow-hidden">
    <aside class="hidden md:block w-64 border-r" style="background: var(--card);">
      <div class="h-full p-4 overflow-y-auto">
        <div class="space-y-4">
          <div class="text-xs uppercase" style="color:var(--muted-text)">Menu</div>
          <ul class="space-y-1">
            <li>
              <a href="{{ route('siswa.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-md hover:bg-gray-50">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none"><path d="M12 11c0 .9-.4 1.7-1 2.2M21 12a9 9 0 11-18 0 9 9 0 0118 0z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                <span class="text-sm">Siswa</span>
              </a>
            </li>
            <li>
              <a href="{{ route('jurusan.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-md hover:bg-gray-50">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none"><path d="M12 11c0 .9-.4 1.7-1 2.2M21 12a9 9 0 11-18 0 9 9 0 0118 0z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                <span class="text-sm">Jurusan</span>
              </a>
            </li>
            <li>
              <a href="{{ route('kelas.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-md hover:bg-gray-50">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none"><path d="M3 7h18M3 12h18M3 17h18" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
                <span class="text-sm">Kelas</span>
              </a>
            </li>
            <li>
              <a href="{{ route('jadwal.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-md hover:bg-gray-50">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none"><rect x="3" y="4" width="18" height="16" rx="2" stroke="currentColor" stroke-width="1.5"/></svg>
                <span class="text-sm">Jadwal</span>
              </a>
            </li>
            <li>
              <a href="{{ route('absen.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-md hover:bg-gray-50">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none"><rect x="3" y="4" width="18" height="16" rx="2" stroke="currentColor" stroke-width="1.5"/></svg>
                <span class="text-sm">Absensi</span>
              </a>
            </li>
          </ul>

          <div class="mt-6">
            <div class="text-xs uppercase" style="color:var(--muted-text)">Pengaturan</div>
            <ul class="mt-2 space-y-1">
              <li>
                <a href="{{ route('locations.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-md hover:bg-gray-50">
                  <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none"><rect x="3" y="4" width="18" height="16" rx="2" stroke="currentColor" stroke-width="1.5"/></svg>
                  <span class="text-sm">Lokasi</span>
                </a>
              </li>
              <li>
                <a href="{{ route('users.index') }}" class="text-sm px-3 py-2 block rounded hover:bg-gray-50">Users</a>
              </li>
              <li>
                <a href="{{ route('violations.index') }}" class="text-sm px-3 py-2 block rounded hover:bg-gray-50">pelanggaran</a>
              </li>
            </ul>
          </div>
        </div>
      </div>
    </aside>

    <main class="flex-1 overflow-auto p-6">
      <div class="max-w-7xl mx-auto">
        <div class="mb-6 flex items-center justify-between">
          <div>
            <h1 class="text-2xl font-semibold">@yield('title', 'Dashboard')</h1>
            <p class="text-sm mt-1" style="color:var(--muted-text)">@yield('subtitle')</p>
          </div>
        </div>

        <div>
          @yield('content')
        </div>

        <footer class="mt-10 text-center text-sm" style="color:var(--muted-text)">
          &copy; {{ date('Y') }} MIMIGIDI
        </footer>
      </div>
    </main>
  </div>

  <script>
    // set cookie helper (days default 365)
    function setCookie(name, value, days) {
      var maxAge = (days||365) * 24 * 60 * 60;
      document.cookie = name + "=" + encodeURIComponent(value) + ";path=/;max-age=" + maxAge + ";SameSite=Lax";
    }

    function setTheme(isDark){
      try {
        var val = isDark ? 'dark' : 'light';
        try { localStorage.setItem('theme', val); } catch(e){}
        try { setCookie('theme', val, 365); } catch(e){}
        document.documentElement.classList.toggle('dark', !!isDark);
        document.documentElement.setAttribute('data-theme', isDark ? 'dark' : 'light');
      } catch(e){}
      try {
        const root = getComputedStyle(document.documentElement);
        document.body.style.background = root.getPropertyValue('--bg') || (isDark ? '#0f1724' : '#ffffff');
        document.body.style.color = root.getPropertyValue('--text') || (isDark ? '#f8fafc' : '#111827');
      } catch(e){}
      syncIcons();
    }

    function syncIcons(){
      const isDark = document.documentElement.classList.contains('dark');
      const sun = document.getElementById('sun'), moon = document.getElementById('moon'), btn = document.getElementById('themeToggle');
      if(!sun || !moon) return;
      sun.hidden = isDark;
      moon.hidden = !isDark;
      if(btn) btn.setAttribute('aria-pressed', String(isDark));
    }

    document.addEventListener('DOMContentLoaded', function(){
      const btn = document.getElementById('themeToggle');
      if(btn) btn.addEventListener('click', function(){
        const willBeDark = !document.documentElement.classList.contains('dark');
        setTheme(willBeDark);
      });

      // react to OS preference if user hasn't chosen
      if(window.matchMedia){
        try {
          window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', e=>{
            try {
              if(!localStorage.getItem('theme')) setTheme(e.matches);
            } catch(e){}
          });
        } catch(e){}
      }

      // initial sync: set inline fallback colors and icons
      try {
        const isDarkNow = document.documentElement.classList.contains('dark');
        const root = getComputedStyle(document.documentElement);
        document.body.style.background = root.getPropertyValue('--bg') || (isDarkNow ? '#0f1724' : '#ffffff');
        document.body.style.color = root.getPropertyValue('--text') || (isDarkNow ? '#f8fafc' : '#111827');
      } catch(e){}
      syncIcons();
    });

    // keep icons synced if other scripts change class
    new MutationObserver(syncIcons).observe(document.documentElement, { attributes:true, attributeFilter:['class'] });
  </script>

  @stack('scripts')
</body>
</html>
