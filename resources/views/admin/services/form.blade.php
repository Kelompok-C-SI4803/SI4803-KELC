@extends('layouts.admin')

@php $isEdit = $service->exists; @endphp

@section('title', $isEdit ? 'Ubah Layanan' : 'Tambah Layanan')

@section('content')
    <h1>{{ $isEdit ? 'Ubah Layanan' : 'Tambah Layanan' }}</h1>

    @include('admin.partials.errors')

    <form class="card" method="POST" novalidate
          action="{{ $isEdit ? route('admin.services.update', $service) : route('admin.services.store') }}">
        @csrf
        @if($isEdit) @method('PUT') @endif

        <label for="name">Nama layanan</label>
        <input type="text" id="name" name="name" required maxlength="255"
               value="{{ old('name', $service->name) }}"
               @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
        @error('name') <p class="field-error" id="name-error">{{ $message }}</p> @enderror
        @if($isEdit) <p class="hint">Alamat (slug): {{ $service->slug }}</p> @endif

        <label for="description">Deskripsi</label>
        <textarea id="description" name="description" rows="4" maxlength="2000"
                  @error('description') aria-invalid="true" aria-describedby="description-error" @enderror>{{ old('description', $service->description) }}</textarea>
        @error('description') <p class="field-error" id="description-error">{{ $message }}</p> @enderror

        <label for="default_duration_minutes">Durasi standar (menit)</label>
        <input type="number" id="default_duration_minutes" name="default_duration_minutes" required min="15" max="480" step="1"
               value="{{ old('default_duration_minutes', $service->default_duration_minutes) }}"
               @error('default_duration_minutes') aria-invalid="true" aria-describedby="durasi-error" @enderror>
        @error('default_duration_minutes') <p class="field-error" id="durasi-error">{{ $message }}</p> @enderror

        <label for="base_price">Harga acuan minimum (Rp)</label>
        <p class="hint" id="harga-hint">Terapis tidak boleh menetapkan tarif di bawah angka ini.</p>
        <input type="number" id="base_price" name="base_price" required min="0" step="1"
               value="{{ old('base_price', $isEdit ? (int) $service->base_price : '') }}"
               aria-describedby="harga-hint @error('base_price') harga-error @enderror"
               @error('base_price') aria-invalid="true" @enderror>
        @error('base_price') <p class="field-error" id="harga-error">{{ $message }}</p> @enderror

        <label for="icon">Nama ikon (opsional)</label>
        <input type="text" id="icon" name="icon" maxlength="255" value="{{ old('icon', $service->icon) }}"
               @error('icon') aria-invalid="true" aria-describedby="icon-error" @enderror>
        @error('icon') <p class="field-error" id="icon-error">{{ $message }}</p> @enderror

        <div class="check">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" id="is_active" name="is_active" value="1" @checked(old('is_active', $service->is_active))>
            <label for="is_active" style="margin:0">Layanan aktif (tampil untuk pelanggan dan terapis)</label>
        </div>

        <div class="actions">
            <button type="submit" class="btn">{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Layanan' }}</button>
            <a class="btn btn-outline" href="{{ route('admin.services.index') }}">Batal</a>
        </div>
    </form>
@endsection