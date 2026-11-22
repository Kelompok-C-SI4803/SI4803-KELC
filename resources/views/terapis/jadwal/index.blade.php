@extends('layouts.app')

@section('title', 'Jadwal Kerja Terapis')

@section('styles')
<style>
    .panel { background: var(--color-white); border: 2px solid var(--color-black); border-radius: 12px; padding: 1.25rem; margin-bottom: 1.5rem; }
    .panel h2 { font-size: 1.2rem; font-weight: 800; color: var(--color-blue-dark); margin-bottom: 0.75rem; }
    .panel h3 { font-size: 1rem; font-weight: 700; margin: 1rem 0 0.5rem; }
    .panel p { margin-bottom: 0.6rem; }
    .panel fieldset { border: 2px solid var(--color-black); border-radius: 8px; margin-bottom: 1rem; padding: 0.75rem 1rem; }
    .panel legend { font-weight: 700; padding: 0 0.5rem; }
    .panel label { font-weight: 600; margin-right: 0.35rem; }
    .panel input[type=time] { border: 2px solid var(--color-black); border-radius: 6px; padding: 0.4rem; font: inherit; margin-right: 0.75rem; }
    .panel button { border: 2px solid var(--color-blue-dark); border-radius: 8px; background: var(--color-blue-primary); color: var(--color-white); padding: 0.5rem 1rem; font: inherit; font-weight: 700; cursor: pointer; }
    .panel button:hover { background: var(--color-blue-dark); }
    .galat { border: 2px solid var(--color-black); background: var(--color-white); padding: 0.75rem; margin-bottom: 1rem; }
    .slot-list { list-style: none; display: flex; flex-wrap: wrap; gap: 0.5rem; }
    .slot { border: 2px solid var(--color-blue-primary); background: var(--color-white); padding: 0.5rem; border-radius: 8px; }
    .slot-blocked { border: 2px dashed var(--color-black); background: var(--color-white-off); }
    .slot-blocked button { background: var(--color-white); color: var(--color-black); border-color: var(--color-black); }
    .slot-booked { border: 4px double var(--color-black); }
</style>
@endsection

@section('content')
    <h1>Jadwal Kerja</h1>

    @if ($errors->any())
        <div class="galat" role="alert">
            <p><strong>Galat:</strong> periksa hal berikut.</p>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="panel" aria-labelledby="judul-jam-kerja">
        <h2 id="judul-jam-kerja">Jam kerja mingguan</h2>

        <form method="POST" action="{{ route('terapis.jadwal.update') }}">
            @csrf
            @method('PUT')

            @foreach ($dayOrder as $day)
                @php
                    $row = $schedules->get($day);
                    $off = old('days') !== null ? (bool) old("days.$day.is_day_off") : ($row?->is_day_off ?? ($day === 0));
                    $start = old("days.$day.start_time", $row ? substr($row->start_time, 0, 5) : '08:00');
                    $end = old("days.$day.end_time", $row ? substr($row->end_time, 0, 5) : '17:00');
                @endphp
                <fieldset>
                    <legend>{{ $dayNames[$day] }}</legend>
                    <p>
                        <input type="checkbox" id="libur-{{ $day }}" name="days[{{ $day }}][is_day_off]" value="1" @checked($off)>
                        <label for="libur-{{ $day }}">Libur</label>
                    </p>
                    <p>
                        <label for="mulai-{{ $day }}">Jam mulai</label>
                        <input type="time" id="mulai-{{ $day }}" name="days[{{ $day }}][start_time]" value="{{ $start }}" required>
                        <label for="selesai-{{ $day }}">Jam selesai</label>
                        <input type="time" id="selesai-{{ $day }}" name="days[{{ $day }}][end_time]" value="{{ $end }}" required>
                    </p>
                </fieldset>
            @endforeach

            <button type="submit">Simpan jam kerja</button>
        </form>
    </section>

    <section class="panel" aria-labelledby="judul-slot">
        <h2 id="judul-slot">Slot waktu {{ $weekStart->format('d/m/Y') }} sampai {{ $weekEnd->format('d/m/Y') }}</h2>

        <p>
            <a class="btn btn-secondary btn-sm" href="{{ route('terapis.jadwal.index', ['minggu' => $weekStart->copy()->subWeek()->toDateString()]) }}">Minggu sebelumnya</a>
            <a class="btn btn-secondary btn-sm" href="{{ route('terapis.jadwal.index', ['minggu' => $weekStart->copy()->addWeek()->toDateString()]) }}">Minggu berikutnya</a>
        </p>

        <p>Keterangan: Tersedia (garis biru), Diblokir (garis putus-putus), Dipesan (garis ganda, tidak dapat diubah).</p>

        @foreach ($weekDates as $date)
            @php $daySlots = $slots->get($date->toDateString(), collect()); @endphp
            <section aria-labelledby="hari-{{ $date->toDateString() }}">
                <h3 id="hari-{{ $date->toDateString() }}">{{ $dayNames[$date->dayOfWeek] }}, {{ $date->format('d/m/Y') }}</h3>

                @if ($daySlots->isEmpty())
                    <p>Tidak ada slot (hari libur atau di luar rentang 14 hari ke depan).</p>
                @else
                    <ul class="slot-list">
                        @foreach ($daySlots as $slot)
                            @php $waktu = substr($slot->start_time, 0, 5).' sampai '.substr($slot->end_time, 0, 5); @endphp
                            <li id="slot-{{ $slot->id }}" class="slot slot-{{ $slot->status }}">
                                @if ($slot->status === 'booked')
                                    <span>{{ $waktu }}: Dipesan, tidak dapat diubah</span>
                                @else
                                    <form method="POST" action="{{ route('terapis.jadwal.slot.update', $slot) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="{{ $slot->status === 'available' ? 'blocked' : 'available' }}">
                                        <button type="submit">
                                            {{ $waktu }}: {{ $slot->status === 'available' ? 'Tersedia. Tekan untuk blokir' : 'Diblokir. Tekan untuk buka' }}
                                        </button>
                                    </form>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        @endforeach
    </section>
@endsection
