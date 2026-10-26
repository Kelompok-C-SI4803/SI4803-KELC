<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') | PijatNetra</title>
    <style>
        :root {
            --hitam: #090d16;
            --biru: #1d4ed8;
            --biru-tua: #1e3a8a;
            --biru-muda: #eff6ff;
            --putih: #ffffff;
            --latar: #f8fafc;
        }
        *, *::before, *::after { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, -apple-system, 'Segoe UI', sans-serif; background: var(--latar); color: var(--hitam); line-height: 1.6; }
        header, main { max-width: 64rem; margin: 0 auto; padding: 1rem; }
        header { border-bottom: 2px solid var(--hitam); }
        h1, h2, h3 { color: var(--biru-tua); }
        a { color: var(--biru); }
        :focus-visible { outline: 3px solid var(--biru); outline-offset: 2px; }
        .skip-link { position: absolute; left: 0; top: -48px; background: var(--hitam); color: var(--putih); padding: 0.75rem 1rem; }
        .skip-link:focus { top: 0; }
        .panel { background: var(--putih); border: 2px solid var(--hitam); padding: 1rem; margin-bottom: 1.5rem; }
        fieldset { border: 2px solid var(--hitam); margin: 0 0 1rem; padding: 0.75rem 1rem; }
        legend { font-weight: 700; padding: 0 0.5rem; }
        label { font-weight: 600; }
        input[type=time], input[type=date], input[type=text] { border: 2px solid var(--hitam); padding: 0.4rem; font: inherit; background: var(--putih); color: var(--hitam); }
        button, .btn { display: inline-block; border: 2px solid var(--biru-tua); background: var(--biru); color: var(--putih); padding: 0.5rem 1rem; font: inherit; font-weight: 600; cursor: pointer; text-decoration: none; }
        button:hover, .btn:hover { background: var(--biru-tua); }
        .pesan { border: 2px solid var(--biru); background: var(--biru-muda); padding: 0.75rem; margin-bottom: 1rem; }
        .galat { border: 2px solid var(--hitam); background: var(--putih); padding: 0.75rem; margin-bottom: 1rem; }
        .slot-list { list-style: none; padding: 0; display: flex; flex-wrap: wrap; gap: 0.5rem; }
        .slot { border: 2px solid var(--biru); background: var(--putih); padding: 0.5rem; }
        .slot-blocked { border: 2px dashed var(--hitam); background: var(--latar); }
        .slot-blocked button { background: var(--putih); color: var(--hitam); border-color: var(--hitam); }
        .slot-booked { border: 4px double var(--hitam); }
        .scroll-x { overflow-x: auto; }
        table.log { width: 100%; border-collapse: collapse; }
        table.log caption { text-align: left; font-weight: 700; padding-bottom: 0.5rem; }
        table.log th, table.log td { border: 2px solid var(--hitam); padding: 0.4rem; text-align: left; vertical-align: top; }
        table.log pre { white-space: pre-wrap; margin: 0; }
    </style>
</head>
<body>
    <a class="skip-link" href="#konten">Lewati ke konten utama</a>
    <header><strong>PijatNetra</strong></header>
    <main id="konten" tabindex="-1">
        @yield('content')
    </main>
</body>
</html>