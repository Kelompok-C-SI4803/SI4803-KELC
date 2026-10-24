<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'PijatNetra')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 text-gray-900">
    <a href="#konten" class="sr-only focus:not-sr-only focus:absolute focus:left-2 focus:top-2 focus:border-2 focus:border-gray-900 focus:bg-white focus:p-3">Lewati ke konten utama</a>
    <header class="bg-blue-900 p-4 text-white"><p class="text-lg font-bold">PijatNetra</p></header>
    <main id="konten" tabindex="-1" class="mx-auto max-w-4xl p-4">
        @yield('content')
    </main>
</body>
</html>
