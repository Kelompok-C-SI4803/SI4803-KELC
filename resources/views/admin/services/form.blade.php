@extends('layouts.admin')

@php $isEdit = $service->exists; @endphp

@section('title', $isEdit ? 'Ubah Layanan' : 'Tambah Layanan')

@section('admin_content')
    <div class="page-head">
        <h1>{{ $isEdit ? 'Ubah Layanan' : 'Tambah Layanan' }}</h1>
    </div>

    @include('admin.partials.errors')

    <form class="auth-card form-card" method="POST" novalidate
          action="{{ $isEdit ? route('admin.services.update', $service) : route('admin.services.store') }}">
        @csrf
        @if($isEdit) @method('PUT') @endif

        <div class="form-group">
            <label class="form-label" for="name">Nama layanan <span aria-hidden="true">*</span></label>
            <input class="form-control @error('name') is-invalid @enderror" type="text" id="name" name="name"
                   required maxlength="255" value="{{ old('name', $service->name) }}"
                   @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
            @error('name') <p class="invalid-feedback" id="name-error">{{ $message }}</p> @enderror
            @if($isEdit) <p class="form-hint">Alamat (slug): {{ $service->slug }}</p> @endif
        </div>

        <div class="form-group">
            <label class="form-label" for="description">Deskripsi</label>
            <textarea class="form-control @error('description') is-invalid @enderror" id="description" name="description"
                      rows="4" maxlength="2000"
                      @error('description') aria-invalid="true" aria-describedby="description-error" @enderror>{{ old('description', $service->description) }}</textarea>
            @error('description') <p class="invalid-feedback" id="description-error">{{ $message }}</p> @enderror
        </div>

        <div class="form-group">
            <label class="form-label" for="default_duration_minutes">Durasi standar (menit) <span aria-hidden="true">*</span></label>
            <input class="form-control @error('default_duration_minutes') is-invalid @enderror" type="number"
                   id="default_duration_minutes" name="default_duration_minutes" required min="15" max="480" step="1"
                   value="{{ old('default_duration_minutes', $service->default_duration_minutes) }}"
                   @error('default_duration_minutes') aria-invalid="true" aria-describedby="durasi-error" @enderror>
            @error('default_duration_minutes') <p class="invalid-feedback" id="durasi-error">{{ $message }}</p> @enderror
        </div>

        <div class="form-group">
            <label class="form-label" for="base_price">Harga acuan minimum (Rp) <span aria-hidden="true">*</span></label>
            <input class="form-control @error('base_price') is-invalid @enderror" type="number" id="base_price" name="base_price"
                   required min="0" step="1"
                   value="{{ old('base_price', $isEdit ? (int) $service->base_price : '') }}"
                   aria-describedby="harga-hint @error('base_price') harga-error @enderror"
                   @error('base_price') aria-invalid="true" @enderror>
            <p class="form-hint" id="harga-hint">Terapis tidak boleh menetapkan tarif di bawah angka ini.</p>
            @error('base_price') <p class="invalid-feedback" id="harga-error">{{ $message }}</p> @enderror
        </div>

        <div class="form-group">
            <label class="form-label" for="icon">Nama ikon (opsional)</label>
            <input class="form-control @error('icon') is-invalid @enderror" type="text" id="icon" name="icon"
                   maxlength="255" value="{{ old('icon', $service->icon) }}"
                   @error('icon') aria-invalid="true" aria-describedby="icon-error" @enderror>
            @error('icon') <p class="invalid-feedback" id="icon-error">{{ $message }}</p> @enderror
        </div>

        <div class="form-group">
            <input type="hidden" name="is_active" value="0">
            <label class="check-row" for="is_active">
                <input type="checkbox" id="is_active" name="is_active" value="1" @checked(old('is_active', $service->is_active))>
                Layanan aktif (tampil untuk pelanggan dan terapis)
            </label>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Layanan' }}</button>
            <a class="btn btn-secondary" href="{{ route('admin.services.index') }}">Batal</a>
        </div>
    </form>
@endsection