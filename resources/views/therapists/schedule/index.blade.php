@extends('layouts.app')

@section('title', 'Jadwal Kerja Terapis')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/schedule.css') }}">
@endpush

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