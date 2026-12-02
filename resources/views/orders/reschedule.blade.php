@extends('layouts.app')
@section('title', 'Jadwal Ulang Pesanan | PijatNetra')
@section('content')
<style>
    .od { max-width:720px; margin:0 auto; padding:2rem 0 4rem; color:#090d16; }
    .od * { box-sizing:border-box; }
    .od h1 { font-size:1.8rem; font-weight:800; }
    .od-card { margin-top:1.25rem; background:#fff; border:2px solid #e2e8f0; border-radius:12px; padding:1.5rem; }
    .od-card h2 { font-size:1.15rem; font-weight:800; padding-bottom:.6rem; margin-bottom:.9rem; border-bottom:2px solid #e2e8f0; }
    .od-dl { display:grid; grid-template-columns:max-content 1fr; gap:.4rem 1rem; }
    .od-dl dt { font-weight:700; color:#475569; }
    .od-slots { border:0; padding:0; margin:0 0 1.25rem; }
    .od-slots legend { font-weight:800; margin-bottom:.5rem; }
    .od-slot { display:flex; align-items:center; gap:.6rem; padding:.6rem .8rem; border:2px solid #090d16; border-radius:8px; margin-bottom:.5rem; cursor:pointer; background:#fff; }
    .od-slot:focus-within { outline:4px solid #1d4ed8; outline-offset:2px; }
    .od-slot input { width:1.2rem; height:1.2rem; }
    .od-hint { font-size:.85rem; color:#475569; }
    .od-alert { margin-top:1.25rem; padding:1rem 1.1rem; border:2px solid #b91c1c; border-radius:8px; background:#fef2f2; color:#7f1d1d; }
    .od-btn { margin-top:1rem; padding:.9rem 2rem; background:#1d4ed8; color:#fff; border:2px solid #090d16; border-radius:8px; box-shadow:4px 4px 0 #090d16; font:inherit; font-weight:800; cursor:pointer; }
    .od-btn:hover { background:#1e3a8a; }
    .od-btn:focus-visible { outline:4px solid #090d16; outline-offset:3px; }
    @media (max-width:640px) { .od-btn { width:100%; } .od-dl { grid-template-columns:1fr; } }
</style>

<div class="od">
    <h1>Jadwal Ulang Pesanan</h1>

    @if ($errors->any())
        <div class="od-alert" role="alert">
            <strong>Periksa kembali pilihan Anda:</strong>
            <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <section class="od-card" aria-labelledby="jadwal-saat-ini">
        <h2 id="jadwal-saat-ini">Jadwal Saat Ini</h2>
        <dl class="od-dl">
            <dt>Pesanan</dt><dd>{{ $order->order_number }}</dd>
            <dt>Terapis</dt><dd>{{ $order->therapistProfile->user->name }}</dd>
            <dt>Layanan</dt><dd>{{ $order->service->name }} ({{ $order->duration_minutes }} menit)</dd>
            <dt>Tanggal</dt><dd>{{ $order->booking_date->locale('id')->isoFormat('dddd, D MMMM Y') }}</dd>
            <dt>Jam</dt><dd>{{ substr($order->booking_time, 0, 5) }}</dd>
        </dl>
        <p class="od-hint" style="margin-top:.75rem;">
            Jadwal ulang bisa dilakukan sampai {{ $order->cancellationDeadline()->locale('id')->translatedFormat('d F Y, H:i') }} WIB.
            Uang muka (DP) tidak berubah.
        </p>
    </section>

    @if ($slots->isEmpty())
        <p class="od-card" role="status">
            Belum ada slot lain yang tersedia dari terapis ini. Coba lagi nanti.
        </p>
    @else
        <form method="POST" action="{{ route('orders.reschedule.store', $order) }}">
            @csrf

            <section class="od-card" aria-labelledby="pilih-slot">
                <h2 id="pilih-slot">Pilih Slot Baru</h2>

                @foreach ($slots as $tanggal => $daftar)
                    <fieldset class="od-slots">
                        <legend>{{ \Illuminate\Support\Carbon::parse($tanggal)->locale('id')->isoFormat('dddd, D MMMM Y') }}</legend>
                        @foreach ($daftar as $slot)
                            <label class="od-slot">
                                <input type="radio" name="time_slot_id" value="{{ $slot->id }}" required @checked((string) old('time_slot_id') === (string) $slot->id)>
                                <span>{{ substr($slot->start_time, 0, 5) }} - {{ substr($slot->end_time, 0, 5) }}</span>
                            </label>
                        @endforeach
                    </fieldset>
                @endforeach

                <button type="submit" class="od-btn">Pindahkan jadwal</button>
            </section>
        </form>
    @endif

    <p style="margin-top:1.25rem;"><a href="{{ route('orders.mine') }}">Kembali ke pesanan saya</a></p>
</div>
@endsection