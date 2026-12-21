@extends('layouts.app')

@section('title', 'Kelola Profil Akun')
@section('meta_description', 'Kelola informasi pribadi, foto profil, dan kata sandi akun PijatNetra Anda.')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/profile.css') }}">
@endpush

@section('content')
<div class="page-head">
    <div>
        <h1>Manajemen Profil Pengguna</h1>
        <p class="page-sub">Kelola data pribadi, foto avatar, keamanan kredensial, dan informasi peran akun Anda.</p>
    </div>
    <a href="{{ route('home') }}" class="btn btn-secondary btn-sm">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
        Kembali ke Beranda
    </a>
</div>

<div class="profile-grid">
    <!-- Sidebar: Profile Summary Card -->
    <aside>
        <div class="card profile-summary">
            <div class="avatar-wrapper">
                <img id="avatar-preview" src="{{ $user->avatar_url }}" alt="Foto profil {{ $user->name }}" class="avatar-img">
            </div>

            <h2 class="card-title">{{ $user->name }}</h2>
            <div class="profile-summary-tags">
                <span class="role-tag role-{{ $user->role }}">
                    Peran: {{ ucfirst($user->role) }}
                </span>
                @if($user->is_active)
                    <span class="badge badge-success">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="12" cy="12" r="10"/></svg>
                        Akun Aktif
                    </span>
                @else
                    <span class="badge badge-danger">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="12" cy="12" r="10"/></svg>
                        Nonaktif
                    </span>
                @endif
            </div>

            <dl class="kv">
                <dt>ID Pengguna</dt><dd>#USR-{{ str_pad($user->id, 4, '0', STR_PAD_LEFT) }}</dd>
                <dt>Bergabung</dt><dd>{{ $user->created_at->format('d M Y') }}</dd>
                <dt>Terakhir Diperbarui</dt><dd>{{ $user->updated_at->diffForHumans() }}</dd>
            </dl>

            @if($user->isTherapist() && $user->therapistProfile)
                <div class="alert alert-status">
                    <div>
                        <div class="partner-title">Status Mitra Terapis:</div>
                        <div>
                            @if($user->therapistProfile->status === 'approved' || $user->therapistProfile->status === 'verified')
                                <span class="badge badge-success">Terverifikasi Resmi</span>
                            @elseif($user->therapistProfile->status === 'rejected')
                                <span class="badge badge-danger">Perlu Revisi Berkas</span>
                            @else
                                <span class="badge badge-warning">Menunggu Verifikasi Admin</span>
                            @endif
                        </div>
                        <p class="partner-note">
                            Dokumen legalitas dan sertifikasi Anda diperiksa berkala oleh tim operasional PijatNetra.
                        </p>
                    </div>
                </div>
            @endif
        </div>
    </aside>

    <!-- Main Forms Area -->
    <section aria-labelledby="form-section-title">
        <h2 id="form-section-title" class="sr-only">Formulir Pengelolaan Profil</h2>

        <!-- Card 1: Informasi Profil & Foto -->
        <div class="card">
            <div class="card-head">
                <div class="profile-card-title-group">
                    <div class="profile-card-icon">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    </div>
                    <div>
                        <h3 class="card-title">Informasi Pribadi & Kontak</h3>
                        <p class="card-sub">Perbarui nama, kontak WhatsApp, dan foto profil Anda.</p>
                    </div>
                </div>
            </div>

            <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" novalidate>
                @csrf
                @method('PUT')

                <!-- Full Name -->
                <div class="form-group">
                    <label for="name" class="form-label">Nama Lengkap <span class="required-mark" aria-hidden="true">*</span></label>
                    <input
                        type="text"
                        id="name"
                        name="name"
                        class="form-control @error('name') is-invalid @enderror"
                        value="{{ old('name', $user->name) }}"
                        required
                        autocomplete="name"
                        aria-describedby="@error('name') name-error @enderror"
                    >
                    @error('name')
                        <div id="name-error" class="invalid-feedback" role="alert">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-row">
                    <!-- Email -->
                    <div class="form-group">
                        <label for="email" class="form-label">Alamat Email <span class="required-mark" aria-hidden="true">*</span></label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            class="form-control @error('email') is-invalid @enderror"
                            value="{{ old('email', $user->email) }}"
                            required
                            autocomplete="email"
                            aria-describedby="@error('email') email-error @enderror"
                        >
                        @error('email')
                            <div id="email-error" class="invalid-feedback" role="alert">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Phone -->
                    <div class="form-group">
                        <label for="phone" class="form-label">Nomor Telepon / WhatsApp <span class="required-mark" aria-hidden="true">*</span></label>
                        <input
                            type="tel"
                            id="phone"
                            name="phone"
                            class="form-control @error('phone') is-invalid @enderror"
                            value="{{ old('phone', $user->phone) }}"
                            required
                            autocomplete="tel"
                            aria-describedby="@error('phone') phone-error @enderror"
                        >
                        @error('phone')
                            <div id="phone-error" class="invalid-feedback" role="alert">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <!-- Avatar Upload -->
                <div class="form-group">
                    <label for="avatar" class="form-label">Unggah Foto Profil Baru</label>
                    <input
                        type="file"
                        id="avatar"
                        name="avatar"
                        accept="image/jpeg,image/png,image/jpg,image/webp"
                        class="form-control @error('avatar') is-invalid @enderror"
                        onchange="previewAvatar(this)"
                        aria-describedby="avatar-hint @error('avatar') avatar-error @enderror"
                    >
                    <div id="avatar-hint" class="form-hint">Mendukung format JPG, PNG, atau WEBP (Maksimal 2 MB).</div>
                    @error('avatar')
                        <div id="avatar-error" class="invalid-feedback" role="alert">{{ $message }}</div>
                    @enderror
                </div>

                {{-- R1: lokasi tersimpan pelanggan, dipakai otomatis di formulir pesanan --}}
                @if ($user->isCustomer())
                    <fieldset class="form-fieldset">
                        <legend>Lokasi Tersimpan (opsional)</legend>
                        <p id="lokasi-hint" class="form-hint">Dipakai otomatis saat Anda memesan, jadi tidak perlu mengisi lokasi lagi.</p>

                        <div class="form-group">
                            <label for="saved_service_area_id" class="form-label">Wilayah</label>
                            <select id="saved_service_area_id" name="saved_service_area_id"
                                    class="form-control @error('saved_service_area_id') is-invalid @enderror"
                                    aria-describedby="lokasi-hint @error('saved_service_area_id') area-error @enderror">
                                <option value="">-- Belum dipilih --</option>
                                @foreach ($areas as $area)
                                    <option value="{{ $area->id }}" @selected(old('saved_service_area_id', $user->saved_service_area_id) == $area->id)>
                                        {{ $area->district }}, {{ $area->city }}
                                    </option>
                                @endforeach
                            </select>
                            @error('saved_service_area_id')
                                <div id="area-error" class="invalid-feedback" role="alert">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-group">
                            <label for="saved_address" class="form-label">Alamat lengkap</label>
                            <textarea id="saved_address" name="saved_address" rows="3" maxlength="500"
                                      class="form-control @error('saved_address') is-invalid @enderror"
                                      aria-describedby="lokasi-hint @error('saved_address') address-error @enderror">{{ old('saved_address', $user->saved_address) }}</textarea>
                            @error('saved_address')
                                <div id="address-error" class="invalid-feedback" role="alert">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- PPLKELC-30: titik lokasi tersimpan dengan peta OpenStreetMap --}}
                        <x-location-picker
                            map-id="lokasi-profil"
                            lat-name="saved_latitude"
                            lng-name="saved_longitude"
                            :lat-value="$user->saved_latitude"
                            :lng-value="$user->saved_longitude"
                            address-id="saved_address"
                        />
                    </fieldset>
                @endif

                <div class="form-actions profile-form-actions">
                    <button type="submit" class="btn btn-primary">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                        Simpan Perubahan Profil
                    </button>
                </div>
            </form>
        </div>

        <!-- Card 2: Perbarui Kata Sandi -->
        <div class="card">
            <div class="card-head">
                <div class="profile-card-title-group">
                    <div class="profile-card-icon profile-card-icon-danger">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                    </div>
                    <div>
                        <h3 class="card-title">Keamanan & Kata Sandi</h3>
                        <p class="card-sub">Gunakan kombinasi minimal 8 karakter dengan huruf, angka, dan simbol.</p>
                    </div>
                </div>
            </div>

            <form method="POST" action="{{ route('profile.password') }}" novalidate>
                @csrf
                @method('PUT')

                <!-- Current Password -->
                <div class="form-group">
                    <label for="current_password" class="form-label">Kata Sandi Saat Ini <span class="required-mark" aria-hidden="true">*</span></label>
                    <input
                        type="password"
                        id="current_password"
                        name="current_password"
                        class="form-control @error('current_password') is-invalid @enderror"
                        required
                        autocomplete="current-password"
                        placeholder="Masukkan kata sandi lama Anda"
                        aria-describedby="@error('current_password') current-password-error @enderror"
                    >
                    @error('current_password')
                        <div id="current-password-error" class="invalid-feedback" role="alert">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-row">
                    <!-- New Password -->
                    <div class="form-group">
                        <label for="new_password" class="form-label">Kata Sandi Baru <span class="required-mark" aria-hidden="true">*</span></label>
                        <input
                            type="password"
                            id="new_password"
                            name="password"
                            class="form-control @error('password') is-invalid @enderror"
                            required
                            autocomplete="new-password"
                            placeholder="Minimal 8 karakter"
                            aria-describedby="@error('password') new-password-error @enderror"
                        >
                        @error('password')
                            <div id="new-password-error" class="invalid-feedback" role="alert">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Password Confirmation -->
                    <div class="form-group">
                        <label for="new_password_confirmation" class="form-label">Ulangi Kata Sandi Baru <span class="required-mark" aria-hidden="true">*</span></label>
                        <input
                            type="password"
                            id="new_password_confirmation"
                            name="password_confirmation"
                            class="form-control"
                            required
                            autocomplete="new-password"
                            placeholder="Ketik ulang kata sandi baru"
                        >
                    </div>
                </div>

                <div class="form-actions profile-form-actions">
                    <button type="submit" class="btn btn-secondary">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                        Perbarui Kata Sandi
                    </button>
                </div>
            </form>
        </div>
    </section>
</div>
@endsection

@section('scripts')
<script>
    function previewAvatar(input) {
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                document.getElementById('avatar-preview').src = e.target.result;
            }
            reader.readAsDataURL(input.files[0]);
        }
    }
</script>
@endsection
