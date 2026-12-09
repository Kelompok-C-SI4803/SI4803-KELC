<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'PijatNetra') | Layanan Terapi Pijat Tunanetra Terpercaya</title>
    <meta name="description" content="@yield('meta_description', 'Sistem Informasi Manajemen dan Pemesanan Layanan Terapi Pijat Tunanetra yang ramah disabilitas, aman, dan inklusif.')">

    <!-- Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    @stack('styles')
    @yield('styles')
</head>
<body>
    <!-- Skip to main content link for screen readers -->
    <a href="#main-content" class="skip-link">Lewati ke konten utama (Skip to content)</a>

    <!-- Top Accessibility & Standards Bar -->
    <div class="top-bar" role="complementary" aria-label="Informasi Aksesibilitas">
        <div class="top-bar-container">
            <div style="display: flex; align-items: center; gap: 0.6rem;">
                <span class="badge-chip">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>
                    WCAG 2.1 AA Ready
                </span>
                <span class="badge-chip">TalkBack & VoiceOver Friendly</span>
            </div>
            <div style="display: flex; align-items: center; gap: 0.6rem;">
                <span style="color: #cbd5e1;">PijatNetra Kelompok A-C (SI-48-03)</span>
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

            <nav aria-label="Navigasi Utama">
                <ul class="nav-links">
                    @auth
                        <x-role-nav-links />
                    @else
                        <li><a href="{{ route('home') }}#tentang">Tentang Platform</a></li>
                        <li><a href="{{ route('home') }}#alur">Alur Layanan</a></li>
                        <li><a href="{{ route('home') }}#aksesibilitas">Standar Aksesibilitas</a></li>
                    @endauth
                </ul>
            </nav>

            <div class="auth-actions">
                @auth
                    <a href="{{ route('profile.edit') }}" class="user-nav-badge" aria-label="Profil Pengguna: {{ Auth::user()->name }}">
                        <img src="{{ Auth::user()->avatar_url }}" alt="Avatar {{ Auth::user()->name }}">
                        <span>{{ Str::limit(Auth::user()->name, 16) }}</span>
                        <span class="role-tag role-{{ Auth::user()->role }}">{{ Auth::user()->role }}</span>
                    </a>

                    <form method="POST" action="{{ route('logout') }}" style="display: inline;">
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
    </header>

    <!-- Main Content Area -->
    <main id="main-content" tabindex="-1">
        <div class="content-container">
            @if(session('success'))
                <div class="alert alert-success" role="status">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                    <div>
                        <strong>Sukses:</strong> {{ session('success') }}
                    </div>
                </div>
            @endif

            @if(session('status'))
                <div class="alert alert-status" role="status">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                    <div>{{ session('status') }}</div>
                </div>
            @endif

            @if(session('error'))
                <div class="alert alert-danger" role="alert">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
                    <div>
                        <strong>Galat:</strong> {{ session('error') }}
                    </div>
                </div>
            @endif

            @yield('content')
        </div>
    </main>

    <!-- Footer -->
    <footer class="site-footer" role="contentinfo">
        <div class="footer-container">
            <div class="footer-bottom">
                <p>&copy; {{ date('Y') }} PijatNetra. Hak Cipta Dilindungi Undang-Undang. Platform Terapi Pijat Inklusif Tunanetra.</p>
                <div style="display: flex; gap: 1rem;">
                    <a href="{{ route('home') }}" style="color: #94a3b8;">Beranda</a>
                    <a href="{{ route('home') }}#aksesibilitas" style="color: #94a3b8;">Aksesibilitas</a>
                </div>
            </div>
        </div>
    </footer>

    @yield('scripts')
</body>
</html>
