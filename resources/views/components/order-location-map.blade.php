@props(['order'])

@php
    $punyaTitik = $order->service_latitude !== null && $order->service_longitude !== null;
@endphp

@if ($punyaTitik)
    @php
        $lat = (float) $order->service_latitude;
        $lng = (float) $order->service_longitude;
    @endphp

    @once
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css">
        <style>
            .order-map-box summary { cursor: pointer; }
            .order-map { height: 260px; width: 100%; margin: .5rem 0; border: 1px solid #cbd5e1; border-radius: .5rem; }
            .order-map:focus-visible { outline: 3px solid #1d4ed8; outline-offset: 2px; }
        </style>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                document.querySelectorAll('[data-order-map]').forEach(function (box) {
                    var started = false;

                    box.addEventListener('toggle', function () {
                        if (!box.open) { return; }

                        var mapEl = box.querySelector('.order-map');

                        if (started) {
                            setTimeout(function () { if (mapEl._map) { mapEl._map.invalidateSize(); } }, 50);
                            return;
                        }
                        started = true;

                        if (typeof L === 'undefined') {
                            mapEl.textContent = 'Peta tidak dapat dimuat. Gunakan tautan OpenStreetMap di bawah.';
                            return;
                        }

                        var lat = parseFloat(box.dataset.lat);
                        var lng = parseFloat(box.dataset.lng);

                        var map = L.map(mapEl, { keyboard: true }).setView([lat, lng], 16);
                        mapEl._map = map;

                        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                            maxZoom: 19,
                            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
                        }).addTo(map);

                        L.marker([lat, lng], { keyboard: false, title: 'Lokasi pelanggan' }).addTo(map);

                        setTimeout(function () { map.invalidateSize(); }, 100);
                    });
                });
            });
        </script>
    @endonce

    <details class="order-map-box" data-order-map data-lat="{{ $lat }}" data-lng="{{ $lng }}">
        <summary>Lihat lokasi di peta</summary>
        <div class="order-map" tabindex="0" role="application"
             aria-label="Peta lokasi pelanggan untuk pesanan {{ $order->order_number }}. Gunakan tombol panah untuk menggeser dan tombol plus atau minus untuk zoom."></div>
    </details>

    <a href="https://www.openstreetmap.org/?mlat={{ $lat }}&amp;mlon={{ $lng }}#map=17/{{ $lat }}/{{ $lng }}"
       target="_blank" rel="noopener noreferrer">Buka di OpenStreetMap<span class="sr-only"> (membuka tab baru)</span></a>
@else
    <span>Pelanggan belum menandai titik di peta. Gunakan alamat tertulis.</span>
@endif
