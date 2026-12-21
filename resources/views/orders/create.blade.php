@extends('layouts.app')
@section('title', 'Formulir Pemesanan | PijatNetra')

@section('content')
@php $bisaMemesan = $services->isNotEmpty() && $areas->isNotEmpty(); @endphp

<div class="page-narrow">
    <div class="page-head">
        <div>
            <h1>Formulir Pemesanan</h1>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <div>
                <strong>Periksa kembali isian Anda:</strong>
                <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        </div>
    @endif

    @unless ($bisaMemesan)
        <div class="alert alert-danger" role="alert">
            <div>
                Terapis ini belum dapat menerima pesanan untuk slot tersebut (belum ada layanan yang sesuai atau wilayah layanan).
                <a href="{{ route('therapists.show', $profile) }}">Kembali ke profil terapis</a>.
            </div>
        </div>
    @endunless

    @if ($bisaMemesan)
    <form method="POST" action="{{ route('orders.store') }}">
        @csrf
        <input type="hidden" name="time_slot_id" value="{{ $timeSlot->id }}">
    @endif

        <section class="card" aria-labelledby="ringkasan-jadwal">
            <div class="card-head">
                <h2 class="card-title" id="ringkasan-jadwal">Jadwal yang Dipilih</h2>
            </div>
            <dl class="kv">
                <dt>Terapis</dt><dd>{{ $profile->user->name }}</dd>
                <dt>Tanggal</dt><dd>{{ $timeSlot->slot_date->locale('id')->isoFormat('dddd, D MMMM Y') }}</dd>
                <dt>Jam</dt><dd>{{ substr($timeSlot->start_time, 0, 5) }} - {{ substr($timeSlot->end_time, 0, 5) }}</dd>
            </dl>
        </section>

    @if ($bisaMemesan)
        <section class="card" aria-labelledby="detail-pesanan">
            <div class="card-head">
                <h2 class="card-title" id="detail-pesanan">Detail Pesanan</h2>
            </div>

            <div class="form-group">
                <label class="form-label" for="service_id">Layanan</label>
                <select class="form-control @error('service_id') is-invalid @enderror" id="service_id" name="service_id" required>
                    <option value="" data-price="0">-- Pilih layanan --</option>
                    @foreach ($services as $service)
                        <option value="{{ $service->id }}" data-price="{{ (float) $service->pivot->price }}" @selected(old('service_id') == $service->id)>
                            {{ $service->name }} ({{ $service->pivot->duration_minutes }} menit) - Rp {{ number_format($service->pivot->price, 0, ',', '.') }}
                        </option>
                    @endforeach
                </select>
                @error('service_id') <p class="invalid-feedback" role="alert">{{ $message }}</p> @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="service_area_id">Wilayah Layanan</label>
                <select class="form-control @error('service_area_id') is-invalid @enderror" id="service_area_id" name="service_area_id" required>
                    <option value="" data-transport="0">-- Pilih wilayah --</option>
                    @foreach ($areas as $area)
                        <option value="{{ $area->id }}" data-transport="{{ (float) $area->pivot->transport_fee }}" @selected(old('service_area_id', auth()->user()->saved_service_area_id) == $area->id)>
                            {{ $area->district }}, {{ $area->city }} (transport Rp {{ number_format($area->pivot->transport_fee, 0, ',', '.') }})
                        </option>
                    @endforeach
                </select>
                @error('service_area_id') <p class="invalid-feedback" role="alert">{{ $message }}</p> @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="service_address">Alamat Lengkap</label>
                <textarea class="form-control @error('service_address') is-invalid @enderror" id="service_address" name="service_address" rows="3" required minlength="10" maxlength="500" aria-describedby="alamat-hint">{{ old('service_address', auth()->user()->saved_address) }}</textarea>
                <p id="alamat-hint" class="form-hint">
                    Tulis nama jalan, nomor rumah, RT/RW, dan patokan.
                    @if (auth()->user()->saved_address) Terisi otomatis dari lokasi tersimpan Anda; ubah bila perlu. @endif
                </p>
                @error('service_address') <p class="invalid-feedback" role="alert">{{ $message }}</p> @enderror
            </div>

            {{-- PPLKELC-30: titik lokasi dengan peta OpenStreetMap --}}
            <fieldset class="form-fieldset">
                <legend>Titik Lokasi di Peta</legend>
                <x-location-picker
                    map-id="lokasi-pesanan"
                    lat-name="service_latitude"
                    lng-name="service_longitude"
                    :lat-value="auth()->user()->saved_latitude"
                    :lng-value="auth()->user()->saved_longitude"
                    address-id="service_address"
                    :required="true"
                />
            </fieldset>

            {{-- R1: lokasi tersimpan --}}
            <div class="form-group">
                <input type="hidden" name="save_location" value="0">
                <div class="check-row">
                    <input type="checkbox" id="save_location" name="save_location" value="1" @checked(old('save_location', '1') == '1')>
                    <label for="save_location">Simpan wilayah dan alamat ini untuk pesanan berikutnya</label>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="notes">Catatan untuk Terapis (opsional)</label>
                <textarea class="form-control @error('notes') is-invalid @enderror" id="notes" name="notes" rows="2" maxlength="1000">{{ old('notes') }}</textarea>
                @error('notes') <p class="invalid-feedback" role="alert">{{ $message }}</p> @enderror
            </div>
        </section>

        <section class="card" aria-labelledby="rincian-biaya">
            <div class="card-head">
                <h2 class="card-title" id="rincian-biaya">Perkiraan Biaya</h2>
            </div>
            <dl class="kv" aria-live="polite">
                <dt>Tarif layanan</dt><dd id="sum-tarif">Rp 0</dd>
                <dt>Biaya transport</dt><dd id="sum-transport">Rp 0</dd>
                <dt>Total</dt><dd id="sum-total">Rp 0</dd>
                <dt>Uang muka (DP {{ $dpPercent }}%)</dt><dd id="sum-dp">Rp 0</dd>
                <dt>Sisa dibayar setelah sesi</dt><dd id="sum-sisa">Rp 0</dd>
            </dl>
            <p class="form-hint">Angka final dihitung ulang oleh sistem saat pesanan dikirim.</p>
        </section>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Kirim Pesanan</button>
        </div>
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
