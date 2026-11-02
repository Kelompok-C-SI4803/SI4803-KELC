{{-- Bilah navigasi mandiri untuk halaman yang tidak memakai layouts.app. --}}
<style>
    .role-nav { background: #ffffff; border-bottom: 2px solid #090d16; font-family: system-ui, -apple-system, 'Segoe UI', sans-serif; }
    .role-nav-inner { max-width: 64rem; margin: 0 auto; padding: 0.75rem 1rem; display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem 1rem; }
    .role-nav-brand { font-weight: 800; color: #1e3a8a; text-decoration: none; margin-right: auto; }
    .role-nav ul { list-style: none; display: flex; flex-wrap: wrap; gap: 0.25rem 1rem; margin: 0; padding: 0; }
    .role-nav a { color: #1d4ed8; font-weight: 600; }
    .role-nav a[aria-current="page"] { color: #090d16; text-decoration-thickness: 3px; }
    .role-nav a:focus-visible, .role-nav button:focus-visible { outline: 3px solid #090d16; outline-offset: 2px; }
    .role-nav form { margin: 0; }
    .role-nav button { font: inherit; font-weight: 600; background: #1d4ed8; color: #ffffff; border: 2px solid #1e3a8a; padding: 0.3rem 0.9rem; cursor: pointer; }
</style>
<nav class="role-nav" aria-label="Navigasi Utama">
    <div class="role-nav-inner">
        <a class="role-nav-brand" href="{{ route('home') }}">PijatNetra</a>
        @auth
            <ul>
                <x-role-nav-links />
                <li><a href="{{ route('profile.edit') }}" @if (request()->routeIs('profile.edit')) aria-current="page" @endif>Profil</a></li>
            </ul>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit">Keluar</button>
            </form>
        @else
            <ul>
                <li><a href="{{ route('login') }}">Masuk</a></li>
                <li><a href="{{ route('register') }}">Daftar Akun</a></li>
            </ul>
        @endauth
    </div>
</nav>
