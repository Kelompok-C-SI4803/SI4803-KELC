<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cari Terapis — PijatNetra</title>
    <style>
        /* Palet: biru, putih, hitam. Tanpa glow/shadow; batas tegas 2px. */
        :root { --blue: #1d4ed8; --blue-dark: #1e3a8a; --white: #ffffff; --off: #f8fafc; --black: #111827; }
        * { box-sizing: border-box; }
        html { font-size: 100%; }
        body { margin: 0; font-family: system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif; line-height: 1.6; color: var(--black); background: var(--off); }
        a { color: var(--blue); }
        :focus-visible { outline: 3px solid var(--blue-dark); outline-offset: 2px; }
        .skip { position: absolute; left: -9999px; top: 0; background: var(--blue-dark); color: var(--white); padding: .75rem 1rem; z-index: 10; }
        .skip:focus { left: 0; }
        header.site { background: var(--black); color: var(--white); border-bottom: 4px solid var(--blue); }
        .wrap { max-width: 72rem; margin: 0 auto; padding: 1rem; }
        .site .wrap { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 1rem; }
        .site h1 { margin: 0; font-size: 1.4rem; }
        .fontsize { display: flex; gap: .5rem; align-items: center; }
        .fontsize button { font: inherit; background: var(--white); color: var(--black); border: 2px solid var(--white); padding: .25rem .75rem; cursor: pointer; }
        .layout { display: grid; gap: 1.5rem; grid-template-columns: 1fr; }
        @media (min-width: 60rem) { .layout { grid-template-columns: 20rem 1fr; align-items: start; } }
        .filter { background: var(--white); border: 2px solid var(--black); padding: 1rem; }
        .field { margin-bottom: 1rem; }
        label { display: block; font-weight: 600; margin-bottom: .25rem; }
        input[type=search], input[type=number], select { width: 100%; font: inherit; padding: .5rem; border: 2px solid var(--black); background: var(--white); color: var(--black); }
        input[aria-invalid=true] { border-color: #b91c1c; }
        fieldset { border: 2px solid var(--black); margin: 0 0 1rem; padding: .75rem; }
        legend { font-weight: 700; padding: 0 .25rem; }
        .check { display: flex; align-items: flex-start; gap: .5rem; margin-bottom: .5rem; }
        .check input { width: 1.25rem; height: 1.25rem; margin-top: .25rem; accent-color: var(--blue); flex: none; }
        .check label { margin: 0; font-weight: 400; }
        .row { display: grid; grid-template-columns: 1fr 1fr; gap: .75rem; }
        .row .field { margin: 0; }
        .actions { display: flex; flex-wrap: wrap; gap: .75rem; }
        .btn { display: inline-block; font: inherit; font-weight: 700; text-decoration: none; text-align: center; background: var(--blue); color: var(--white); border: 2px solid var(--blue); padding: .6rem 1rem; cursor: pointer; }
        .btn:hover { background: var(--blue-dark); border-color: var(--blue-dark); }
        .btn-outline { background: var(--white); color: var(--blue); }
        .btn-outline:hover { background: var(--off); color: var(--blue-dark); }
        .alert { border: 2px solid #b91c1c; background: var(--white); padding: .75rem; margin-bottom: 1rem; }
        .alert p { margin: 0 0 .25rem; }
        .alert ul { margin: 0; padding-left: 1.25rem; }
        .results h2 { margin-top: 0; font-size: 1.25rem; }
        .grid { list-style: none; margin: 0; padding: 0; display: grid; gap: 1rem; grid-template-columns: repeat(auto-fill, minmax(18rem, 1fr)); }
        .card { background: var(--white); border: 2px solid var(--black); padding: 1rem; height: 100%; display: flex; flex-direction: column; }
        .card-head { display: flex; justify-content: space-between; align-items: flex-start; gap: .5rem; }
        .card h3 { margin: 0; font-size: 1.15rem; }
        .badge { font-size: .85rem; font-weight: 700; padding: .1rem .5rem; border: 2px solid var(--black); white-space: nowrap; }
        .badge-on { background: var(--blue); color: var(--white); border-color: var(--blue); }
        .badge-off { background: var(--white); color: var(--black); }
        .facts { margin: .75rem 0; display: grid; gap: .25rem; }
        .facts div { display: flex; gap: .5rem; }
        .facts dt { font-weight: 700; min-width: 6.5rem; }
        .facts dd { margin: 0; }
        .price { font-weight: 700; color: var(--blue-dark); }
        .services-label { margin: 0; font-weight: 700; }
        .services { margin: .25rem 0 1rem; padding-left: 1.25rem; flex: 1; }
        .empty { background: var(--white); border: 2px solid var(--black); padding: 1.25rem; }
        .pager { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: .75rem; margin-top: 1.5rem; }
        .pager .disabled { border: 2px solid var(--black); padding: .6rem 1rem; color: #4b5563; }
    </style>
</head>
<body>
    <a class="skip" href="#hasil">Lewati ke hasil pencarian</a>
    <x-role-nav-bar />

    <header class="site">
        <div class="wrap">
            <h1>PijatNetra</h1>
            <div class="fontsize" role="group" aria-label="Ukuran teks">
                <span aria-hidden="true">Ukuran teks:</span>
                <button type="button" data-font="down" aria-label="Perkecil teks">A−</button>
                <button type="button" data-font="reset" aria-label="Ukuran teks normal">A</button>
                <button type="button" data-font="up" aria-label="Perbesar teks">A+</button>
            </div>
        </div>
    </header>

    <main class="wrap">
        <h2 style="margin-top:0">Cari terapis pijat tunanetra</h2>
        <p><a href="{{ route('therapists.availability') }}">Cari berdasarkan tanggal, jam, dan wilayah &rarr;</a></p>

        <div class="layout">
            <x-therapist-filter :services="$services" :districts="$districts" :sorts="$sorts" />

            <section class="results" aria-labelledby="hasil">
                <h2 id="hasil" tabindex="-1">Hasil pencarian</h2>
                <p role="status" aria-live="polite">
                    @if ($therapists->total() > 0)
                        Ditemukan {{ $therapists->total() }} terapis. Menampilkan {{ $therapists->firstItem() }}–{{ $therapists->lastItem() }}.
                    @else
                        Tidak ada terapis yang cocok.
                    @endif
                </p>

                @if ($therapists->isEmpty())
                    <div class="empty">
                        <p><strong>Belum ada terapis yang sesuai dengan filter Anda.</strong></p>
                        <p>Coba perluas rentang harga, turunkan rating minimum, atau kurangi pilihan layanan.</p>
                        <a class="btn" href="{{ route('therapists.search') }}">Atur ulang filter</a>
                    </div>
                @else
                    <ul class="grid">
                        @foreach ($therapists as $therapist)
                            <li><x-therapist-card :therapist="$therapist" /></li>
                        @endforeach
                    </ul>

                    @if ($therapists->hasPages())
                        <nav class="pager" aria-label="Navigasi halaman hasil pencarian">
                            @if ($therapists->previousPageUrl())
                                <a class="btn btn-outline" href="{{ $therapists->previousPageUrl() }}" rel="prev">Sebelumnya</a>
                            @else
                                <span class="disabled" aria-disabled="true">Sebelumnya</span>
                            @endif

                            <span>Halaman {{ $therapists->currentPage() }} dari {{ $therapists->lastPage() }}</span>

                            @if ($therapists->nextPageUrl())
                                <a class="btn btn-outline" href="{{ $therapists->nextPageUrl() }}" rel="next">Berikutnya</a>
                            @else
                                <span class="disabled" aria-disabled="true">Berikutnya</span>
                            @endif
                        </nav>
                    @endif
                @endif
            </section>
        </div>
    </main>

    <script>
        (function () {
            var KEY = 'pijatnetra-font', root = document.documentElement, size = 100;
            try { size = parseInt(localStorage.getItem(KEY) || '100', 10) || 100; } catch (e) {}
            function apply(v) {
                size = Math.min(150, Math.max(90, v));
                root.style.fontSize = size + '%';
                try { localStorage.setItem(KEY, String(size)); } catch (e) {}
            }
            apply(size);
            document.querySelectorAll('[data-font]').forEach(function (b) {
                b.addEventListener('click', function () {
                    var a = b.getAttribute('data-font');
                    apply(a === 'up' ? size + 10 : a === 'down' ? size - 10 : 100);
                });
            });
        })();
    </script>
</body>
</html>
