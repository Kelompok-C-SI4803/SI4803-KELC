{{-- Tautan menu utama sesuai peran pengguna yang sedang masuk (dipakai di dalam <ul>). Menu aktif: aria-current="page". --}}
@auth
    @foreach (Auth::user()->navigationLinks() as $link)
        <li>
            <a href="{{ route($link['route']) }}" @if (request()->routeIs(...($link['match'] ?? [$link['route']]))) aria-current="page" @endif>{{ $link['label'] }}</a>
        </li>
    @endforeach

    {{-- PBI 22: lonceng notifikasi terapis --}}
    @if (Auth::user()->isTherapist() && Auth::user()->therapistProfile?->status === 'approved')
        @php($unreadCount = Auth::user()->unreadNotifications()->count())
        <li>
            <a href="{{ route('therapist.notifications.index') }}"
               @if (request()->routeIs('therapist.notifications.*')) aria-current="page" @endif
               aria-label="Notifikasi, {{ $unreadCount }} belum dibaca">
                <span aria-hidden="true">🔔</span> Notifikasi
                @if ($unreadCount > 0)
                    <span class="nav-badge" aria-hidden="true">{{ $unreadCount }}</span>
                @endif
            </a>
        </li>
    @endif
@endauth