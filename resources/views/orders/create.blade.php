@extends('layouts.app')
@section('title', 'Formulir Pemesanan | PijatNetra')
@section('content')
<style>
    .od { max-width:720px; margin:0 auto; padding:2rem 0 4rem; color:#090d16; }
    .od * { box-sizing:border-box; }
    .od h1 { font-size:1.8rem; font-weight:800; }
    .od-card { margin-top:1.25rem; background:#fff; border:2px solid #e2e8f0; border-radius:12px; padding:1.5rem; }
    .od-card h2 { font-size:1.15rem; font-weight:800; padding-bottom:.6rem; margin-bottom:.9rem; border-bottom:2px solid #e2e8f0; }
    .od-dl { display:grid; grid-template-columns:max-content 1fr; gap:.4rem 1rem; }
    .od-dl dt { font-weight:700; color:#475569; }
    .od-field { margin-top:1rem; display:flex; flex-direction:column; gap:.35rem; }
    .od-field label { font-weight:700; }
    .od-field select, .od-field textarea { width:100%; padding:.7rem .8rem; border:2px solid #090d16; border-radius:8px; font:inherit; background:#fff; }
    .od-field select:focus-visible, .od-field textarea:focus-visible { outline:4px solid #1d4ed8; outline-offset:2px; }
    .od-hint { font-size:.85rem; color:#475569; }
    .od-error { font-size:.9rem; font-weight:700; color:#b91c1c; }
    .od-alert { margin-top:1.25rem; padding:1rem 1.1rem; border:2px solid #b91c1c; border-radius:8px; background:#fef2f2; color:#7f1d1d; }
    .od-alert ul { margin:.4rem 0 0 1.2rem; list-style:disc; }
    .od-sum { display:grid; grid-template-columns:1fr auto; gap:.4rem 1rem; }
    .od-sum dd { text-align:right; font-weight:700; }
    .od-btn { margin-top:1.5rem; padding:.9rem 2rem; background:#1d4ed8; color:#fff; border:2px solid #090d16; border-radius:8px; box-shadow:4px 4px 0 #090d16; font:inherit; font-weight:800; cursor:pointer; }
    .od-btn:hover { background:#1e3a8a; }
    .od-btn:focus-visible { outline:4px solid #090d16; outline-offset:3px; }
    @media (max-width:640px) { .od-btn { width:100%; } .od-dl { grid-template-columns:1fr; } }
</style>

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
                <p class="od-hint" style="margin-top:.6rem;">Angka final dihitung ulang oleh sistem saat pesanan dikirim.</p>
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
