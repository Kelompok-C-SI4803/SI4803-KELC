<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') | Admin PijatNetra</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        /* Palet ketat Biru-Putih-Hitam, tanpa glow/shadow, border tegas (README bagian 5) */
        :root {
            --black: #090d16; --black-soft: #111827; --slate: #334155;
            --blue: #1d4ed8; --blue-dark: #1e3a8a; --blue-ice: #eff6ff; --blue-subtle: #dbeafe;
            --white: #ffffff; --off-white: #f8fafc;
            --font: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        html { font-size: 16px; }
        body { font-family: var(--font); background: var(--off-white); color: var(--black); line-height: 1.6; }
        a { color: var(--blue); font-weight: 600; }
        h1 { font-size: 1.75rem; margin-bottom: 1rem; }
        h2 { font-size: 1.25rem; margin: 1.5rem 0 .75rem; }
        p { margin-bottom: .75rem; }

        .skip-link { position: absolute; left: 1rem; top: -4rem; background: var(--blue); color: var(--white); padding: .5rem 1rem; border: 2px solid var(--black); z-index: 100; }
        .skip-link:focus { top: 1rem; }
        :focus-visible { outline: 3px solid var(--blue); outline-offset: 2px; }
        .topbar :focus-visible { outline-color: var(--white); }

        .topbar { background: var(--black-soft); color: var(--white); border-bottom: 4px solid var(--blue); }
        .topbar-inner { max-width: 1040px; margin: 0 auto; padding: .75rem 1rem; display: flex; flex-wrap: wrap; align-items: center; gap: .75rem 1.5rem; }
        .brand { font-weight: 800; font-size: 1.15rem; }
        .brand small { font-weight: 600; color: var(--blue-subtle); margin-left: .25rem; }
        .topbar ul { list-style: none; display: flex; flex-wrap: wrap; gap: .25rem; }
        .topbar nav a { display: block; color: var(--white); text-decoration: none; padding: .4rem .8rem; border: 2px solid transparent; }
        .topbar nav a[aria-current="page"] { border-color: var(--white); background: var(--blue); }
        .topbar nav a:hover { border-color: var(--blue-subtle); }
        .tools { margin-left: auto; display: flex; gap: .4rem; align-items: center; }
        .tools button { background: transparent; color: var(--white); border: 2px solid var(--white); padding: .2rem .6rem; font: inherit; font-weight: 700; cursor: pointer; }

        main { max-width: 1040px; margin: 0 auto; padding: 1.5rem 1rem 3rem; }
        main:focus { outline: none; }

        .notice { border: 2px solid var(--blue); background: var(--blue-ice); padding: .75rem 1rem; margin-bottom: 1rem; }
        .notice-error { border-color: var(--black); background: var(--white); border-left-width: 8px; }
        .notice ul { margin: .5rem 0 0 1.25rem; }

        .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem; }
        .stat { background: var(--white); border: 2px solid var(--black); padding: 1rem; }
        .stat dt { font-weight: 600; color: var(--slate); }
        .stat dd { font-size: 2rem; font-weight: 800; color: var(--blue); line-height: 1.2; }
        .stat dd small { display: block; font-size: .85rem; font-weight: 500; color: var(--slate); }

        .card { background: var(--white); border: 2px solid var(--black); padding: 1.25rem; max-width: 640px; }
        label { display: block; font-weight: 700; margin: 1rem 0 .25rem; }
        .hint { color: var(--slate); font-size: .9rem; margin-bottom: .25rem; }
        input[type=text], input[type=number], textarea { width: 100%; padding: .55rem .7rem; border: 2px solid var(--black); background: var(--white); font: inherit; color: var(--black); }
        input[aria-invalid="true"], textarea[aria-invalid="true"] { border-width: 4px; }
        .field-error { font-weight: 700; margin-top: .25rem; }
        .check { display: flex; align-items: center; gap: .6rem; font-weight: 700; margin-top: 1rem; }
        .check input { width: 1.4rem; height: 1.4rem; accent-color: var(--blue); }

        .btn { display: inline-block; background: var(--blue); color: var(--white); border: 2px solid var(--blue); padding: .5rem 1.1rem; font: inherit; font-weight: 700; text-decoration: none; cursor: pointer; }
        .btn:hover { background: var(--blue-dark); border-color: var(--blue-dark); }
        .btn-outline { background: var(--white); color: var(--black); border-color: var(--black); }
        .btn-outline:hover { background: var(--blue-ice); border-color: var(--black); }
        .actions { display: flex; flex-wrap: wrap; gap: .5rem; margin-top: 1.25rem; }

        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; background: var(--white); }
        caption { text-align: left; font-weight: 700; padding: .5rem 0; }
        th, td { border: 2px solid var(--black); padding: .6rem .75rem; text-align: left; vertical-align: top; }
        th { background: var(--blue-ice); }
        td .sub, th .sub { display: block; color: var(--slate); font-size: .85rem; font-weight: 500; }
        .badge { display: inline-block; border: 2px solid var(--black); padding: 0 .5rem; font-weight: 700; font-size: .85rem; }
        .badge-on { background: var(--blue); color: var(--white); border-color: var(--blue); }
        .row-actions { display: flex; flex-wrap: wrap; gap: .4rem; }
        .row-actions form { display: inline; }
        .pager { display: flex; gap: .5rem; margin-top: 1rem; }
        .toolbar { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: .5rem; margin-bottom: 1rem; }
        footer { text-align: center; color: var(--slate); font-size: .85rem; padding-bottom: 2rem; }
    </style>
</head>
<body>
@php
    $menu = [
        ['Dasbor', 'admin.dashboard', 'admin.dashboard'],
        ['Katalog Layanan', 'admin.services.index', 'admin.services.*'],
        ['Komisi', 'admin.commission.edit', 'admin.commission.*'],
        ['Riwayat Konfigurasi', 'admin.history', 'admin.history'],
    ];
@endphp
<a class="skip-link" href="#konten-utama">Lewati ke konten utama</a>

<header class="topbar">
    <div class="topbar-inner">
        <span class="brand">PijatNetra <small>Admin</small></span>
        <nav aria-label="Navigasi admin">
            <ul>
                @foreach($menu as [$label, $route, $pattern])
                    <li><a href="{{ route($route) }}" @if(request()->routeIs($pattern)) aria-current="page" @endif>{{ $label }}</a></li>
                @endforeach
            </ul>
        </nav>
        <div class="tools" role="group" aria-label="Ukuran teks">
            <button type="button" id="font-kecil" aria-label="Perkecil ukuran teks">A-</button>
            <button type="button" id="font-normal" aria-label="Ukuran teks normal">A</button>
            <button type="button" id="font-besar" aria-label="Perbesar ukuran teks">A+</button>
        </div>
        @if(Route::has('logout'))
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-outline">Keluar</button>
            </form>
        @endif
    </div>
</header>

<main id="konten-utama" tabindex="-1">
    @if(session('status'))
        <div class="notice" role="status">{{ session('status') }}</div>
    @endif
    @if(session('error'))
        <div class="notice notice-error" role="alert"><strong>Kesalahan:</strong> {{ session('error') }}</div>
    @endif

    @yield('content')
</main>

<footer>PijatNetra &middot; Panel Admin &middot; Kelompok A-C SI-48-03</footer>

<script>
    (function () {
        var root = document.documentElement, key = 'pn-font-size';
        function apply(px) { root.style.fontSize = px + 'px'; try { localStorage.setItem(key, px); } catch (e) {} }
        try { var saved = parseInt(localStorage.getItem(key), 10); if (saved) root.style.fontSize = saved + 'px'; } catch (e) {}
        function current() { return parseInt(getComputedStyle(root).fontSize, 10) || 16; }
        document.getElementById('font-kecil').addEventListener('click', function () { apply(Math.max(12, current() - 2)); });
        document.getElementById('font-normal').addEventListener('click', function () { apply(16); });
        document.getElementById('font-besar').addEventListener('click', function () { apply(Math.min(26, current() + 2)); });
        var err = document.getElementById('ringkasan-error'); if (err) err.focus();
    })();
</script>
</body>
</html>