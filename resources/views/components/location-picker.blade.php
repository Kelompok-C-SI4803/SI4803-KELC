@props([
    'mapId' => 'lokasi',
    'latName' => 'service_latitude',
    'lngName' => 'service_longitude',
    'latValue' => null,
    'lngValue' => null,
    'addressId' => 'service_address',
    'required' => false,
])

@php
    $latNow = old($latName, $latValue);
    $lngNow = old($lngName, $lngValue);
@endphp

@once
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css">
    <style>
        .location-picker { margin-bottom: 1rem; }
        .location-search { display: flex; flex-wrap: wrap; gap: .5rem; align-items: center; }
        .location-search .form-control { flex: 1 1 14rem; }
        .location-results { list-style: none; margin: .5rem 0 0; padding: 0; display: grid; gap: .25rem; }
        .location-results button { width: 100%; text-align: left; }
        .location-map { height: 320px; width: 100%; margin: .75rem 0 .5rem; border: 1px solid #cbd5e1; border-radius: .5rem; }
        .location-map:focus-visible { outline: 3px solid #1d4ed8; outline-offset: 2px; }
        .location-manual { margin-top: .5rem; }
        .location-manual summary { cursor: pointer; }
        .location-manual-fields { display: flex; flex-wrap: wrap; gap: 1rem; margin-top: .5rem; }
        .location-manual-fields .form-group { flex: 1 1 10rem; }
    </style>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>
@endonce

<div class="location-picker" id="{{ $mapId }}-wrapper">
    <div class="form-group">
        <label class="form-label" for="{{ $mapId }}-cari">Cari alamat di peta</label>
        <div class="location-search">
            <input type="search" id="{{ $mapId }}-cari" class="form-control" autocomplete="off"
                   placeholder="Contoh: Dayeuhkolot, Bandung" aria-describedby="{{ $mapId }}-bantuan">
            <button type="button" class="btn btn-secondary" id="{{ $mapId }}-tombol-cari">Cari</button>
            <button type="button" class="btn btn-secondary" id="{{ $mapId }}-tombol-lokasi">Gunakan lokasi saya</button>
        </div>
        <ul class="location-results" id="{{ $mapId }}-hasil" aria-label="Hasil pencarian alamat"></ul>
    </div>

    <div id="{{ $mapId }}-peta" class="location-map" tabindex="0" role="application"
         aria-label="Peta untuk memilih titik lokasi" aria-describedby="{{ $mapId }}-bantuan"></div>

    <p id="{{ $mapId }}-bantuan" class="form-hint">
        Klik peta atau geser penanda untuk memilih titik lokasi. Dengan keyboard: fokuskan peta, gunakan tombol panah
        untuk menggeser, tombol + dan - untuk zoom, lalu tekan Enter untuk menaruh penanda di titik tengah peta.
        Alamat lengkap tetap perlu ditulis pada kolom alamat.
    </p>

    <p id="{{ $mapId }}-status" class="form-hint" role="status">
        @if ($latNow !== null && $latNow !== '' && $lngNow !== null && $lngNow !== '')
            Titik lokasi: {{ $latNow }}, {{ $lngNow }}.
        @else
            Belum ada titik lokasi yang dipilih.
        @endif
    </p>

    <details class="location-manual" @if ($errors->has($latName) || $errors->has($lngName)) open @endif>
        <summary>Isi koordinat secara manual</summary>
        <div class="location-manual-fields">
            <div class="form-group">
                <label class="form-label" for="{{ $mapId }}-lat">Lintang (latitude)</label>
                <input type="number" step="any" min="-90" max="90" id="{{ $mapId }}-lat" name="{{ $latName }}"
                       class="form-control @error($latName) is-invalid @enderror" value="{{ $latNow }}">
                @error($latName) <p class="invalid-feedback" role="alert">{{ $message }}</p> @enderror
            </div>
            <div class="form-group">
                <label class="form-label" for="{{ $mapId }}-lng">Bujur (longitude)</label>
                <input type="number" step="any" min="-180" max="180" id="{{ $mapId }}-lng" name="{{ $lngName }}"
                       class="form-control @error($lngName) is-invalid @enderror" value="{{ $lngNow }}">
                @error($lngName) <p class="invalid-feedback" role="alert">{{ $message }}</p> @enderror
            </div>
        </div>
    </details>
</div>

<script>
    (function () {
        var prefix = @json($mapId);
        var wajib = @json($required);
        var latInput = document.getElementById(prefix + '-lat');
        var lngInput = document.getElementById(prefix + '-lng');
        var status = document.getElementById(prefix + '-status');
        var mapEl = document.getElementById(prefix + '-peta');
        var searchInput = document.getElementById(prefix + '-cari');
        var searchBtn = document.getElementById(prefix + '-tombol-cari');
        var gpsBtn = document.getElementById(prefix + '-tombol-lokasi');
        var results = document.getElementById(prefix + '-hasil');
        var addressField = document.getElementById(@json($addressId));

        if (typeof L === 'undefined') {
            status.textContent = 'Peta tidak dapat dimuat. Isi koordinat secara manual atau periksa koneksi internet.';
            return;
        }

        var DEFAULT_CENTER = [-6.9175, 107.6191];
        var hasInitial = latInput.value !== '' && lngInput.value !== '';
        var start = hasInitial ? [parseFloat(latInput.value), parseFloat(lngInput.value)] : DEFAULT_CENTER;

        var map = L.map(mapEl, { keyboard: true }).setView(start, hasInitial ? 16 : 13);
        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
        }).addTo(map);

        var marker = null;

        function valid(lat, lng) {
            return isFinite(lat) && isFinite(lng) && Math.abs(lat) <= 90 && Math.abs(lng) <= 180;
        }

        function setPoint(lat, lng, pan) {
            latInput.value = lat.toFixed(7);
            lngInput.value = lng.toFixed(7);

            if (marker === null) {
                marker = L.marker([lat, lng], { draggable: true, keyboard: false, title: 'Titik lokasi (geser untuk mengubah)' }).addTo(map);
                marker.on('dragend', function () {
                    var p = marker.getLatLng();
                    setPoint(p.lat, p.lng, false);
                });
            } else {
                marker.setLatLng([lat, lng]);
            }

            if (pan) {
                map.setView([lat, lng], Math.max(map.getZoom(), 16));
            }

            status.textContent = 'Titik lokasi dipilih: ' + lat.toFixed(5) + ', ' + lng.toFixed(5) + '.';
        }

        map.on('click', function (e) {
            setPoint(e.latlng.lat, e.latlng.lng, false);
        });

        mapEl.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                var c = map.getCenter();
                setPoint(c.lat, c.lng, false);
            }
        });

        function dariIsian() {
            var lat = parseFloat(latInput.value);
            var lng = parseFloat(lngInput.value);
            if (valid(lat, lng)) {
                setPoint(lat, lng, true);
            } else {
                status.textContent = 'Koordinat tidak valid. Lintang antara -90 dan 90, bujur antara -180 dan 180.';
            }
        }
        latInput.addEventListener('change', dariIsian);
        lngInput.addEventListener('change', dariIsian);

        gpsBtn.addEventListener('click', function () {
            if (!navigator.geolocation) {
                status.textContent = 'Peramban Anda tidak mendukung geolokasi. Pilih titik di peta atau cari alamat.';
                return;
            }
            status.textContent = 'Mencari lokasi Anda...';
            navigator.geolocation.getCurrentPosition(function (pos) {
                setPoint(pos.coords.latitude, pos.coords.longitude, true);
            }, function () {
                status.textContent = 'Lokasi tidak dapat diakses. Izinkan akses lokasi, atau pilih titik di peta.';
            }, { enableHighAccuracy: true, timeout: 10000 });
        });

        function cari() {
            var q = searchInput.value.trim();
            results.innerHTML = '';
            if (q.length < 3) {
                status.textContent = 'Ketik minimal 3 huruf untuk mencari alamat.';
                return;
            }
            status.textContent = 'Mencari alamat...';

            fetch('https://nominatim.openstreetmap.org/search?format=jsonv2&limit=5&countrycodes=id&accept-language=id&q=' + encodeURIComponent(q))
                .then(function (r) {
                    if (!r.ok) { throw new Error('gagal'); }
                    return r.json();
                })
                .then(function (list) {
                    if (!list.length) {
                        status.textContent = 'Alamat tidak ditemukan. Coba kata kunci lain atau pilih titik di peta.';
                        return;
                    }
                    status.textContent = list.length + ' hasil ditemukan. Pilih salah satu.';
                    list.forEach(function (item) {
                        var li = document.createElement('li');
                        var b = document.createElement('button');
                        b.type = 'button';
                        b.className = 'btn btn-secondary btn-sm';
                        b.textContent = item.display_name;
                        b.addEventListener('click', function () {
                            setPoint(parseFloat(item.lat), parseFloat(item.lon), true);
                            if (addressField && addressField.value.trim() === '') {
                                addressField.value = item.display_name.slice(0, 500);
                            }
                            results.innerHTML = '';
                        });
                        li.appendChild(b);
                        results.appendChild(li);
                    });
                })
                .catch(function () {
                    status.textContent = 'Pencarian alamat gagal. Periksa koneksi atau pilih titik langsung di peta.';
                });
        }

        searchBtn.addEventListener('click', cari);
        searchInput.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                cari();
            }
        });

        var form = mapEl.closest('form');
        if (form && wajib) {
            form.addEventListener('submit', function (e) {
                if (latInput.value === '' || lngInput.value === '') {
                    e.preventDefault();
                    status.textContent = 'Pilih titik lokasi terlebih dahulu: klik peta, cari alamat, atau gunakan lokasi saya.';
                    mapEl.focus();
                }
            });
        }

        if (hasInitial && valid(start[0], start[1])) {
            setPoint(start[0], start[1], false);
        }

        setTimeout(function () { map.invalidateSize(); }, 200);
    })();
</script>
