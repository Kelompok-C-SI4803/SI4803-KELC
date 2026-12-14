@extends('layouts.app')
@section('title', 'Jadwal Ulang Pesanan | PijatNetra')
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/orders.css') }}">
@endpush
@section('content')
<div class="page-narrow">
    <div class="page-head">
        <h1>Jadwal Ulang Pesanan</h1>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <div>
                <strong>Periksa kembali pilihan Anda:</strong>
                <ul class="error-list">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        </div>
    @endif

    <section class="card" aria-labelledby="jadwal-saat-ini">
        <div class="card-head"><h2 class="card-title" id="jadwal-saat-ini">Jadwal Saat Ini</h2></div>
        <dl class="kv">
            <dt>Pesanan</dt><dd>{{ $order->order_number }}</dd>
            <dt>Terapis</dt><dd>{{ $order->therapistProfile->user->name }}</dd>
            <dt>Layanan</dt><dd>{{ $order->service->name }} ({{ $order->duration_minutes }} menit)</dd>
            <dt>Tanggal</dt><dd>{{ $order->booking_date->locale('id')->isoFormat('dddd, D MMMM Y') }}</dd>
            <dt>Jam</dt><dd>{{ substr($order->booking_time, 0, 5) }}</dd>
        </dl>
        <p class="form-hint order-note">
            Jadwal ulang bisa dilakukan sampai {{ $order->cancellationDeadline()->locale('id')->translatedFormat('d F Y, H:i') }} WIB.
            Uang muka (DP) tidak berubah.
        </p>
    </section>

    @if ($slots->isEmpty())
        <p class="card" role="status">
            Belum ada slot lain yang tersedia dari terapis ini. Coba lagi nanti.
        </p>
    @else
        <form method="POST" action="{{ route('orders.reschedule.store', $order) }}">
            @csrf

            <section class="card" aria-labelledby="pilih-slot">
                <div class="card-head"><h2 class="card-title" id="pilih-slot">Pilih Slot Baru</h2></div>

                @foreach ($slots as $tanggal => $daftar)
                    <fieldset class="form-fieldset">
                        <legend>{{ \Illuminate\Support\Carbon::parse($tanggal)->locale('id')->isoFormat('dddd, D MMMM Y') }}</legend>
                        @foreach ($daftar as $slot)
                            <label class="choice">
                                <input type="radio" name="time_slot_id" value="{{ $slot->id }}" required @checked((string) old('time_slot_id') === (string) $slot->id)>
                                <span>{{ substr($slot->start_time, 0, 5) }} - {{ substr($slot->end_time, 0, 5) }}</span>
                            </label>
                        @endforeach
                    </fieldset>
                @endforeach

                <button type="submit" class="btn btn-primary">Pindahkan jadwal</button>
            </section>
        </form>
    @endif

    <p class="card-actions"><a href="{{ route('orders.mine') }}">Kembali ke pesanan saya</a></p>
</div>
@endsection