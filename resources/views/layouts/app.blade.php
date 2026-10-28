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

    <style>
        :root {
            --color-black: #090d16;
            --color-black-soft: #111827;
            --color-black-surface: #1f2937;
            --color-blue-dark: #1e3a8a;
            --color-blue-primary: #1d4ed8;
            --color-blue-vibrant: #2563eb;
            --color-blue-light: #3b82f6;
            --color-blue-ice: #eff6ff;
            --color-blue-subtle: #dbeafe;
            --color-white: #ffffff;
            --color-white-off: #f8fafc;
            --color-border: #e2e8f0;
            --color-border-dark: #334155;
            --color-text-primary: #090d16;
            --color-text-secondary: #334155;
            --color-text-muted: #64748b;
            --color-success: #15803d;
            --color-success-bg: #f0fdf4;
            --color-success-border: #bbf7d0;
            --color-danger: #b91c1c;
            --color-danger-bg: #fef2f2;
            --color-danger-border: #fecaca;
            --font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            --base-font-size: 16px;
            --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.07), 0 2px 4px -2px rgba(0, 0, 0, 0.05);
            --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.08), 0 4px 6px -4px rgba(0, 0, 0, 0.04);
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        html {
            font-size: var(--base-font-size);
            scroll-behavior: smooth;
        }

        body {
            font-family: var(--font-family);
            background-color: var(--color-white-off);
            color: var(--color-text-primary);
            line-height: 1.6;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            -webkit-font-smoothing: antialiased;
        }

        /* Accessibility: Skip Link */
        .skip-link {
            position: absolute;
            top: -50px;
            left: 1rem;
            background: var(--color-blue-primary);
            color: var(--color-white);
            padding: 0.6rem 1.2rem;
            z-index: 9999;
            text-decoration: none;
            font-weight: 700;
            border-radius: 6px;
            transition: top 0.2s ease;
        }
        .skip-link:focus {
            top: 1rem;
            outline: 3px solid var(--color-black);
        }

        a {
            color: var(--color-blue-primary);
            text-decoration: none;
            transition: color 0.15s ease;
        }
        a:hover {
            color: var(--color-blue-dark);
            text-decoration: underline;
        }

        /* Top Accessibility Bar */
        .top-bar {
            background-color: var(--color-black);
            color: var(--color-white);
            padding: 0.5rem 1.5rem;
            font-size: 0.825rem;
            border-bottom: 1px solid var(--color-border-dark);
        }
        .top-bar-container {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.5rem;
        }
        .badge-chip {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            background: rgba(255, 255, 255, 0.1);
            color: var(--color-white);
            padding: 0.2rem 0.6rem;
            border-radius: 999px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        /* Header Navigation */
        .site-header {
            background-color: var(--color-white);
            border-bottom: 1px solid var(--color-border);
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: var(--shadow-sm);
        }
        .header-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 1rem 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 1.5rem;
        }
        .brand-logo {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-size: 1.35rem;
            font-weight: 800;
            color: var(--color-black);
            text-decoration: none;
            letter-spacing: -0.02em;
        }
        .brand-logo:hover {
            text-decoration: none;
        }
        .brand-icon {
            width: 38px;
            height: 38px;
            background: linear-gradient(135deg, var(--color-blue-dark), var(--color-blue-vibrant));
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--color-white);
            box-shadow: 0 4px 8px rgba(29, 78, 216, 0.25);
        }
        .nav-links {
            display: flex;
            list-style: none;
            gap: 1.5rem;
            align-items: center;
        }
        .nav-links a {
            color: var(--color-text-secondary);
            font-weight: 600;
            font-size: 0.925rem;
            padding: 0.4rem 0.6rem;
            border-radius: 6px;
        }
        .nav-links a:hover, .nav-links a.active {
            color: var(--color-blue-primary);
            background-color: var(--color-blue-ice);
            text-decoration: none;
        }

        .auth-actions {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        /* Buttons */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.65rem 1.25rem;
            border-radius: 8px;
            font-weight: 700;
            font-size: 0.925rem;
            cursor: pointer;
            transition: all 0.2s ease;
            text-decoration: none;
            border: 2px solid transparent;
            line-height: 1.2;
        }
        .btn:focus-visible {
            outline: 3px solid var(--color-blue-vibrant);
            outline-offset: 2px;
        }
        .btn-primary {
            background-color: var(--color-blue-primary);
            color: var(--color-white);
            border-color: var(--color-blue-primary);
        }
        .btn-primary:hover {
            background-color: var(--color-blue-dark);
            border-color: var(--color-blue-dark);
            color: var(--color-white);
            text-decoration: none;
            transform: translateY(-1px);
        }
        .btn-secondary {
            background-color: transparent;
            color: var(--color-text-primary);
            border-color: var(--color-border);
        }
        .btn-secondary:hover {
            background-color: var(--color-blue-ice);
            border-color: var(--color-blue-subtle);
            color: var(--color-blue-primary);
            text-decoration: none;
        }
        .btn-danger {
            background-color: #fee2e2;
            color: #991b1b;
            border-color: #fca5a5;
        }
        .btn-danger:hover {
            background-color: #fecaca;
            color: #7f1d1d;
            text-decoration: none;
        }
        .btn-sm {
            padding: 0.4rem 0.8rem;
            font-size: 0.85rem;
            border-radius: 6px;
        }
        .btn-block {
            width: 100%;
        }

        /* User Profile Badge */
        .user-nav-badge {
            display: flex;
            align-items: center;
            gap: 0.6rem;
            padding: 0.35rem 0.75rem 0.35rem 0.4rem;
            background: var(--color-white-off);
            border: 1px solid var(--color-border);
            border-radius: 999px;
            font-size: 0.875rem;
            font-weight: 600;
            color: var(--color-black);
        }
        .user-nav-badge img {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            object-fit: cover;
        }
        .role-tag {
            font-size: 0.7rem;
            font-weight: 700;
            padding: 0.15rem 0.45rem;
            border-radius: 999px;
            text-transform: uppercase;
        }
        .role-customer { background: #dbeafe; color: #1e40af; }
        .role-therapist { background: #dcfce7; color: #166534; }
        .role-admin { background: #fef3c7; color: #92400e; }

        /* Main Content Container */
        main {
            flex: 1;
        }
        .content-container {
            max-width: 1100px;
            margin: 2rem auto;
            padding: 0 1.5rem;
        }

        /* Alert Banners */
        .alert {
            padding: 1rem 1.25rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: flex-start;
            gap: 0.75rem;
            font-size: 0.95rem;
            line-height: 1.5;
        }
        .alert-success {
            background-color: var(--color-success-bg);
            border: 1px solid var(--color-success-border);
            color: var(--color-success);
        }
        .alert-danger {
            background-color: var(--color-danger-bg);
            border: 1px solid var(--color-danger-border);
            color: var(--color-danger);
        }
        .alert-status {
            background-color: var(--color-blue-ice);
            border: 1px solid var(--color-blue-subtle);
            color: var(--color-blue-dark);
        }

        /* Cards & Forms */
        .auth-card {
            background: var(--color-white);
            border: 1px solid var(--color-border);
            border-radius: 12px;
            padding: 2.25rem;
            box-shadow: var(--shadow-sm);
        }
        .auth-header {
            margin-bottom: 1.75rem;
            text-align: center;
        }
        .auth-header h1 {
            font-size: 1.65rem;
            font-weight: 800;
            color: var(--color-black);
            margin-bottom: 0.4rem;
        }
        .auth-header p {
            color: var(--color-text-muted);
            font-size: 0.95rem;
        }

        .form-group {
            margin-bottom: 1.25rem;
        }
        .form-label {
            display: block;
            font-weight: 700;
            font-size: 0.9rem;
            margin-bottom: 0.4rem;
            color: var(--color-text-secondary);
        }
        .form-control {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1.5px solid var(--color-border);
            border-radius: 8px;
            font-family: inherit;
            font-size: 0.95rem;
            color: var(--color-text-primary);
            background-color: var(--color-white);
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        .form-control:focus {
            outline: none;
            border-color: var(--color-blue-vibrant);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
        }
        .form-control.is-invalid {
            border-color: var(--color-danger);
            background-color: #fffbfa;
        }
        .invalid-feedback {
            color: var(--color-danger);
            font-size: 0.825rem;
            font-weight: 600;
            margin-top: 0.35rem;
            display: flex;
            align-items: center;
            gap: 0.35rem;
        }

        .form-hint {
            font-size: 0.8rem;
            color: var(--color-text-muted);
            margin-top: 0.3rem;
        }

        /* Footer */
        .site-footer {
            background-color: var(--color-black);
            color: var(--color-white);
            padding: 2.5rem 1.5rem 1.5rem;
            margin-top: auto;
            border-top: 1px solid var(--color-border-dark);
        }
        .footer-container {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }
        .footer-bottom {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
            border-top: 1px solid var(--color-border-dark);
            padding-top: 1.5rem;
            font-size: 0.85rem;
            color: #94a3b8;
        }

        @media (max-width: 768px) {
            .nav-links {
                display: none;
            }
            .header-container {
                flex-wrap: wrap;
            }
            .auth-card {
                padding: 1.5rem;
            }
        }
    </style>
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
                    <li><a href="{{ route('home') }}#tentang">Tentang Platform</a></li>
                    <li><a href="{{ route('home') }}#alur">Alur Layanan</a></li>
                    <li><a href="{{ route('home') }}#aksesibilitas">Standar Aksesibilitas</a></li>
                </ul>
            </nav>

            <div class="auth-actions">
                @auth
                @if(Auth::user()->role === 'admin')
                    <a href="{{ route('admin.dashboard') }}" class="btn btn-primary btn-sm">Dasbor Admin</a>
                @endif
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
                <div class="alert alert-success" role="alert">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                    <div>
                        <strong>Sukses:</strong> {{ session('success') }}
                    </div>
                </div>
            @endif

            @if(session('status'))
                <div class="alert alert-status" role="alert">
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
