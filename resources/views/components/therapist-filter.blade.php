@props(['services', 'districts', 'sorts'])

@php
    $selectedServices = array_map('intval', (array) old('services', request('services', [])));
    $val = fn (string $key) => old($key, request($key));
@endphp

<form method="GET" action="{{ route('therapists.search') }}" role="search" aria-label="Cari dan saring terapis" class="card">
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <div>
                <p><strong>Periksa kembali isian filter:</strong></p>
                <ul class="error-list">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <div class="form-group">
        <label class="form-label" for="q">Nama terapis atau spesialisasi pijat</label>
        <input class="form-control" type="search" id="q" name="q" value="{{ $val('q') }}" maxlength="100" autocomplete="off"
               placeholder="Contoh: refleksi, akupresur, atau nama terapis">
    </div>

    <fieldset class="form-fieldset">
        <legend>Jenis layanan</legend>
        @foreach ($services as $service)
            <div class="check-row filter-check">
                <input type="checkbox" id="service-{{ $service->id }}" name="services[]" value="{{ $service->id }}"
                       @checked(in_array($service->id, $selectedServices, true))>
                <label for="service-{{ $service->id }}">{{ $service->name }}</label>
            </div>
        @endforeach
    </fieldset>

    <div class="form-group">
        <label class="form-label" for="district">Wilayah (kecamatan)</label>
        <select class="form-control" id="district" name="district">
            <option value="">Semua wilayah</option>
            @foreach ($districts as $district)
                <option value="{{ $district }}" @selected($val('district') === $district)>{{ $district }}</option>
            @endforeach
        </select>
    </div>

    <fieldset class="form-fieldset">
        <legend>Rentang harga per sesi (Rupiah)</legend>
        <div class="form-row">
            <div class="form-group">
                <label class="form-label" for="min_price">Harga minimum</label>
                <input class="form-control @error('min_price') is-invalid @enderror" type="number" id="min_price" name="min_price" value="{{ $val('min_price') }}"
                       min="0" step="1000" inputmode="numeric" @error('min_price') aria-invalid="true" @enderror>
            </div>
            <div class="form-group">
                <label class="form-label" for="max_price">Harga maksimum</label>
                <input class="form-control @error('max_price') is-invalid @enderror" type="number" id="max_price" name="max_price" value="{{ $val('max_price') }}"
                       min="0" step="1000" inputmode="numeric" @error('max_price') aria-invalid="true" @enderror>
            </div>
        </div>
    </fieldset>

    <div class="form-group">
        <label class="form-label" for="min_rating">Rating minimum</label>
        <select class="form-control" id="min_rating" name="min_rating">
            <option value="">Semua rating</option>
            @foreach ([5, 4, 3, 2, 1] as $star)
                <option value="{{ $star }}" @selected((string) $val('min_rating') === (string) $star)>{{ $star }} bintang ke atas</option>
            @endforeach
        </select>
    </div>

    <div class="check-row filter-check">
        <input type="checkbox" id="available_only" name="available_only" value="1" @checked($val('available_only'))>
        <label for="available_only">Hanya terapis yang sedang menerima pesanan</label>
    </div>

    <div class="form-group">
        <label class="form-label" for="sort">Urutkan berdasarkan</label>
        <select class="form-control" id="sort" name="sort">
            @foreach ($sorts as $key => $label)
                <option value="{{ $key }}" @selected((string) $val('sort') === (string) $key)>{{ $label }}</option>
            @endforeach
        </select>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Terapkan filter</button>
        <a class="btn btn-secondary" href="{{ route('therapists.search') }}">Atur ulang</a>
    </div>
</form>