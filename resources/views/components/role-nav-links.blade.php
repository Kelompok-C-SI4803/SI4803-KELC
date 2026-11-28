{{-- Tautan menu utama sesuai peran pengguna yang sedang masuk (dipakai di dalam <ul>). --}}
@auth
    @foreach (Auth::user()->navigationLinks() as $link)
        <li>
            <a href="{{ route($link['route']) }}" @if (request()->routeIs($link['route'])) aria-current="page" @endif>{{ $link['label'] }}</a>
        </li>
    @endforeach

    {{-- PBI 22: lonceng notifikasi terapis --}}
    @if (Auth::user()->isTherapist() && Auth::user()->therapistProfile?->status === 'approved')
        @php($unreadCount = Auth::user()->unreadNotifications()->count())
        <li>
            <a href="{{ route('therapist.notifications.index') }}"
               @if (request()->routeIs('therapist.notifications.index')) aria-current="page" @endif
               aria-label="Notifikasi, {{ $unreadCount }} belum dibaca">
                <span aria-hidden="true">🔔</span> Notifikasi
                @if ($unreadCount > 0)
                    <span aria-hidden="true" style="display:inline-block; min-width:1.4em; padding:0 0.35em; border-radius:999px; background:#090d16; color:#ffffff; font-size:0.8em; text-align:center;">{{ $unreadCount }}</span>
                @endif
            </a>
        </li>
    @endif
@endauth
