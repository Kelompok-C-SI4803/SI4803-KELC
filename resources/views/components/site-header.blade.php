{{-- Bilah aksesibilitas + header navigasi utama. Satu-satunya navbar di aplikasi: dipakai layouts.app dan halaman mandiri (beranda).
     Desktop (>= 1024px): selalu satu baris, menu yang tidak muat pindah ke dropdown "Lainnya" (public/js/site-nav.js).
     Mobile: tombol hamburger. Menu aktif ditandai aria-current="page". --}}
<script>document.documentElement.classList.add('js');</script>

<!-- Top Accessibility & Standards Bar -->
<div class="top-bar" role="complementary" aria-label="Informasi Aksesibilitas">
    <div class="top-bar-container">
        <div class="top-bar-group">
            <span class="badge-chip">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>
                WCAG 2.1 AA Ready
            </span>
            <span class="badge-chip">TalkBack & VoiceOver Friendly</span>
        </div>
        <div class="top-bar-group">
            <span class="top-bar-note">PijatNetra Kelompok A-C (SI-48-03)</span>
        </div>
    </div>
</div>

<!-- Main Navigation Header -->
<header class="site-header" role="banner">
    <div class="header-container">
        <a href="{{ route('home') }}" class="brand-logo" aria-label="PijatNetra Beranda">
            <div class="brand-icon" aria-hidden="true">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 2a10 10 0 1 0 10 10A10 10 0 0 0 12 2zm0 18a8 8 0 1 1 8-8 8 8 0 0 1-8 8z"/><circle cx="12" cy="12" r="3"/></svg>
            </div>
            <span>PijatNetra</span>
        </a>

        <button type="button" class="nav-toggle" aria-expanded="false" aria-controls="header-menu">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
            <span>Menu</span>
        </button>

        <div class="header-menu" id="header-menu">
            <nav class="main-nav" aria-label="Navigasi Utama">
                <ul class="nav-links" data-nav-list>
                    @auth
                        <x-role-nav-links />
                    @else
                        <li><a href="{{ route('home') }}#tentang">Tentang Platform</a></li>
                        <li><a href="{{ route('home') }}#alur">Alur Layanan</a></li>
                        <li><a href="{{ route('home') }}#aksesibilitas">Standar Aksesibilitas</a></li>
                    @endauth

                    <li class="nav-more" data-nav-more hidden>
                        <button type="button" class="nav-more-toggle" aria-expanded="false" aria-controls="nav-more-list">
                            Lainnya
                            <span class="sr-only" data-nav-more-current hidden>, berisi halaman yang sedang dibuka</span>
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><polyline points="6 9 12 15 18 9"/></svg>
                        </button>
                        <ul class="nav-more-list" id="nav-more-list" data-nav-more-list hidden></ul>
                    </li>
                </ul>
            </nav>

            <div class="auth-actions">
                @auth
                    <a href="{{ route('profile.edit') }}" class="user-nav-badge" @if (request()->routeIs('profile.*')) aria-current="page" @endif aria-label="Profil Pengguna: {{ Auth::user()->name }}">
                        <img src="{{ Auth::user()->avatar_url }}" alt="Avatar {{ Auth::user()->name }}">
                        <span>{{ Str::limit(Auth::user()->name, 16) }}</span>
                        <span class="role-tag role-{{ Auth::user()->role }}">{{ Auth::user()->role }}</span>
                    </a>

                    <form method="POST" action="{{ route('logout') }}" class="inline-form">
                        @csrf
                        <button type="submit" class="btn btn-secondary btn-sm" aria-label="Keluar dari akun">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                            Keluar
                        </button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="btn btn-secondary btn-sm">Masuk</a>
                    <a href="{{ route('register') }}" class="btn btn-primary btn-sm">Daftar Akun</a>
                @endauth
            </div>
        </div>
    </div>
</header>

<script src="{{ asset('js/site-nav.js') }}" defer></script>