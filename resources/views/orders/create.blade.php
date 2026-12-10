@extends('layouts.app')
@section('title', 'Formulir Pemesanan | PijatNetra')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/order-form.css') }}">
@endpush

@section('content')
<div class="od">
    <h1>Formulir Pemesanan</h1>

    @if ($errors->any())
        <div class="od-alert" role="alert">
            <strong>Periksa kembali isian Anda:</strong>
            <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <section class="od-card" aria-labelledby="ringkasan-jadwal">
        <h2 id="ringkasan-jadwal">Jadwal yang Dipilih</h2>
        <dl class="od-dl">
            <dt>Terapis</dt><dd>{{ $profile->user->name }}</dd>
            <dt>Tanggal</dt><dd>{{ $timeSlot->slot_date->locale('id')->isoFormat('dddd, D MMMM Y') }}</dd>
            <dt>Jam</dt><dd>{{ substr($timeSlot->start_time, 0, 5) }} - {{ substr($timeSlot->end_time, 0, 5) }}</dd>
        </dl>
    </section>

    @if ($services->isEmpty() || $areas->isEmpty())
        <p class="od-alert" role="alert">
            Terapis ini belum dapat menerima pesanan untuk slot tersebut (belum ada layanan yang sesuai atau wilayah layanan).
            <a href="{{ route('therapists.show', $profile) }}">Kembali ke profil terapis</a>.
        </p>
    @else
        <form method="POST" action="{{ route('orders.store') }}">
            @csrf
            <input type="hidden" name="time_slot_id" value="{{ $timeSlot->id }}">

            <section class="od-card" aria-labelledby="detail-pesanan">
                <h2 id="detail-pesanan">Detail Pesanan</h2>

                <div class="od-field">
                    <label for="service_id">Layanan</label>
                    <select id="service_id" name="service_id" required>
                        <option value="" data-price="0">-- Pilih layanan --</option>
                        @foreach ($services as $service)
                            <option value="{{ $service->id }}" data-price="{{ (float) $service->pivot->price }}" @selected(old('service_id') == $service->id)>
                                {{ $service->name }} ({{ $service->pivot->duration_minutes }} menit) - Rp {{ number_format($service->pivot->price, 0, ',', '.') }}
                            </option>
                        @endforeach
                    </select>
                    @error('service_id') <span class="od-error">{{ $message }}</span> @enderror
                </div>

                <div class="od-field">
                    <label for="service_area_id">Wilayah Layanan</label>
                    <select id="service_area_id" name="service_area_id" required>
                        <option value="" data-transport="0">-- Pilih wilayah --</option>
                        @foreach ($areas as $area)
                            <option value="{{ $area->id }}" data-transport="{{ (float) $area->pivot->transport_fee }}" @selected(old('service_area_id', auth()->user()->saved_service_area_id) == $area->id)>
                                {{ $area->district }}, {{ $area->city }} (transport Rp {{ number_format($area->pivot->transport_fee, 0, ',', '.') }})
                            </option>
                        @endforeach
                    </select>
                    @error('service_area_id') <span class="od-error">{{ $message }}</span> @enderror
                </div>

                <div class="od-field">
                    <label for="service_address">Alamat Lengkap</label>
                    <textarea id="service_address" name="service_address" rows="3" required minlength="10" maxlength="500" aria-describedby="alamat-hint">{{ old('service_address', auth()->user()->saved_address) }}</textarea>
                    <span id="alamat-hint" class="od-hint">
                        Tulis nama jalan, nomor rumah, RT/RW, dan patokan.
                        @if (auth()->user()->saved_address) Terisi otomatis dari lokasi tersimpan Anda; ubah bila perlu. @endif
                    </span>
                    @error('service_address') <span class="od-error">{{ $message }}</span> @enderror
                </div>

                {{-- R1: lokasi tersimpan --}}
                <div class="od-field">
                    <input type="hidden" name="save_location" value="0">
                    <label for="save_location">
                        <input type="checkbox" id="save_location" name="save_location" value="1" @checked(old('save_location', '1') == '1')>
                        Simpan wilayah dan alamat ini untuk pesanan berikutnya
                    </label>
                </div>

                <div class="od-field">
                    <label for="notes">Catatan untuk Terapis (opsional)</label>
                    <textarea id="notes" name="notes" rows="2" maxlength="1000">{{ old('notes') }}</textarea>
                    @error('notes') <span class="od-error">{{ $message }}</span> @enderror
                </div>
            </section>

            <section class="od-card" aria-labelledby="rincian-biaya">
                <h2 id="rincian-biaya">Perkiraan Biaya</h2>
                <dl class="od-sum" aria-live="polite">
                    <dt>Tarif layanan</dt><dd id="sum-tarif">Rp 0</dd>
                    <dt>Biaya transport</dt><dd id="sum-transport">Rp 0</dd>
                    <dt>Total</dt><dd id="sum-total">Rp 0</dd>
                    <dt>Uang muka (DP {{ $dpPercent }}%)</dt><dd id="sum-dp">Rp 0</dd>
                    <dt>Sisa dibayar setelah sesi</dt><dd id="sum-sisa">Rp 0</dd>
                </dl>
                <p class="od-hint">Angka final dihitung ulang oleh sistem saat pesanan dikirim.</p>
            </section>

            <button type="submit" class="od-btn">Kirim Pesanan</button>
        </form>

        <script>
            (function () {
                var dpPercent = @json($dpPercent);
                var service = document.getElementById('service_id');
                var area = document.getElementById('service_area_id');
                function rupiah(n) { return 'Rp ' + Math.round(n).toLocaleString('id-ID'); }
                function nilai(select, key) {
                    var o = select.options[select.selectedIndex];
                    return o && o.dataset[key] ? parseFloat(o.dataset[key]) : 0;
                }
                function hitung() {
                    var tarif = nilai(service, 'price'), transport = nilai(area, 'transport');
                    var total = tarif + transport, dp = Math.round(total * dpPercent / 100);
                    document.getElementById('sum-tarif').textContent = rupiah(tarif);
                    document.getElementById('sum-transport').textContent = rupiah(transport);
                    document.getElementById('sum-total').textContent = rupiah(total);
                    document.getElementById('sum-dp').textContent = rupiah(dp);
                    document.getElementById('sum-sisa').textContent = rupiah(total - dp);
                }
                service.addEventListener('change', hitung);
                area.addEventListener('change', hitung);
                hitung();
            })();
        </script>
    @endif
</div>
@endsection
