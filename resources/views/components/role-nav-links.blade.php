{{-- Tautan menu utama sesuai peran pengguna yang sedang masuk (dipakai di dalam <ul>). --}}
@auth
    @foreach (Auth::user()->navigationLinks() as $link)
        <li>
            <a href="{{ route($link['route']) }}" @if (request()->routeIs($link['route'])) aria-current="page" @endif>{{ $link['label'] }}</a>
        </li>
    @endforeach
@endauth
