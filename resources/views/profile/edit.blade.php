@extends('layouts.app')

@section('title', 'Kelola Profil Akun')
@section('meta_description', 'Kelola informasi pribadi, foto profil, dan kata sandi akun PijatNetra Anda.')

@section('styles')
<style>
    .profile-grid {
        display: grid;
        grid-template-columns: 320px 1fr;
        gap: 2rem;
        align-items: start;
    }
    .profile-card {
        background: var(--color-white);
        border: 1px solid var(--color-border);
        border-radius: 12px;
        padding: 1.75rem;
        box-shadow: var(--shadow-sm);
        margin-bottom: 1.5rem;
    }
    .avatar-wrapper {
        position: relative;
        width: 110px;
        height: 110px;
        margin: 0 auto 1.25rem;
    }
    .avatar-img {
        width: 100%;
        height: 100%;
        border-radius: 50%;
        object-fit: cover;
        border: 3px solid var(--color-blue-primary);
        box-shadow: var(--shadow-md);
    }
    .status-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        padding: 0.25rem 0.75rem;
        border-radius: 999px;
        font-size: 0.8rem;
        font-weight: 700;
    }
    .badge-active { background: #dcfce7; color: #15803d; }
    .badge-pending { background: #fef3c7; color: #b45309; }
    .badge-rejected { background: #fee2e2; color: #b91c1c; }

    .meta-list {
        list-style: none;
        margin-top: 1.25rem;
        border-top: 1px solid var(--color-border);
        padding-top: 1.25rem;
        display: flex;
        flex-direction: column;
        gap: 0.85rem;
        font-size: 0.9rem;
    }
    .meta-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .meta-label {
        color: var(--color-text-muted);
        font-weight: 500;
    }
    .meta-val {
        font-weight: 600;
        color: var(--color-black);
    }

    @media (max-width: 860px) {
        .profile-grid {
            grid-template-columns: 1fr;
        }
    }
</style>
@endsection

@section('content')
<div style="margin-bottom: 2rem;">
    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
        <div>
            <h1 style="font-size: 1.75rem; font-weight: 800; color: var(--color-black);">Manajemen Profil Pengguna</h1>
            <p style="color: var(--color-text-muted); font-size: 0.95rem;">Kelola data pribadi, foto avatar, keamanan kredensial, dan informasi peran akun Anda.</p>
        </div>
        <div>
            <a href="{{ route('home') }}" class="btn btn-secondary btn-sm">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                Kembali ke Beranda
            </a>
        </div>
    </div>
</div>

<div class="profile-grid">
    <!-- Sidebar: Profile Summary Card -->
    <aside>
        <div class="profile-card" style="text-align: center;">
            <div class="avatar-wrapper">
                <img id="avatar-preview" src="{{ $user->avatar_url }}" alt="Foto profil {{ $user->name }}" class="avatar-img">
            </div>

            <h2 style="font-size: 1.25rem; font-weight: 800; color: var(--color-black); margin-bottom: 0.25rem;">{{ $user->name }}</h2>
            <div style="margin-bottom: 0.75rem;">
                <span class="role-tag role-{{ $user->role }}" style="font-size: 0.8rem; padding: 0.25rem 0.65rem;">
                    Peran: {{ ucfirst($user->role) }}
                </span>
            </div>

            <div style="margin-bottom: 1rem;">
                @if($user->is_active)
                    <span class="status-badge badge-active">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="12" r="10"/></svg>
                        Akun Aktif
                    </span>
                @else
                    <span class="status-badge badge-rejected">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="12" r="10"/></svg>
                        Nonaktif
                    </span>
                @endif
            </div>

            <ul class="meta-list">
                <li class="meta-item">
                    <span class="meta-label">ID Pengguna</span>
                    <span class="meta-val">#USR-{{ str_pad($user->id, 4, '0', STR_PAD_LEFT) }}</span>
                </li>
                <li class="meta-item">
                    <span class="meta-label">Bergabung</span>
                    <span class="meta-val">{{ $user->created_at->format('d M Y') }}</span>
                </li>
                <li class="meta-item">
                    <span class="meta-label">Terakhir Diperbarui</span>
                    <span class="meta-val">{{ $user->updated_at->diffForHumans() }}</span>
                </li>
            </ul>

            @if($user->isTherapist() && $user->therapistProfile)
                <div style="margin-top: 1.5rem; text-align: left; background: var(--color-blue-ice); padding: 1rem; border-radius: 8px; border: 1px solid var(--color-blue-subtle);">
                    <div style="font-weight: 700; font-size: 0.875rem; color: var(--color-blue-dark); margin-bottom: 0.35rem;">
                        Status Mitra Terapis:
                    </div>
                    <div>
                        @if($user->therapistProfile->status === 'approved' || $user->therapistProfile->status === 'verified')
                            <span class="status-badge badge-active">Terverifikasi Resmi</span>
                        @elseif($user->therapistProfile->status === 'rejected')
                            <span class="status-badge badge-rejected">Perlu Revisi Berkas</span>
                        @else
                            <span class="status-badge badge-pending">Menunggu Verifikasi Admin</span>
                        @endif
                    </div>
                    <p style="font-size: 0.8rem; color: var(--color-text-secondary); margin-top: 0.5rem; line-height: 1.4;">
                        Dokumen legalitas dan sertifikasi Anda diperiksa berkala oleh tim operasional PijatNetra.
                    </p>
                </div>
            @endif
        </div>
    </aside>

    <!-- Main Forms Area -->
    <section aria-labelledby="form-section-title">
        <h2 id="form-section-title" style="display: none;">Formulir Pengelolaan Profil</h2>

        <!-- Card 1: Informasi Profil & Foto -->
        <div class="profile-card">
            <div style="display: flex; align-items: center; gap: 0.75rem; margin-bottom: 1.5rem; border-bottom: 1px solid var(--color-border); padding-bottom: 1rem;">
                <div style="width: 40px; height: 40px; background: var(--color-blue-ice); color: var(--color-blue-primary); border-radius: 10px; display: flex; align-items: center; justify-content: center;">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                </div>
                <div>
                    <h3 style="font-size: 1.25rem; font-weight: 700; color: var(--color-black);">Informasi Pribadi & Kontak</h3>
                    <p style="font-size: 0.875rem; color: var(--color-text-muted);">Perbarui nama, kontak WhatsApp, dan foto profil Anda.</p>
                </div>
            </div>

            <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" novalidate>
                @csrf
                @method('PUT')

                <!-- Full Name -->
                <div class="form-group">
                    <label for="name" class="form-label">Nama Lengkap <span style="color: var(--color-danger);" aria-hidden="true">*</span></label>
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

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.25rem;">
                    <!-- Email -->
                    <div class="form-group">
                        <label for="email" class="form-label">Alamat Email <span style="color: var(--color-danger);" aria-hidden="true">*</span></label>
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
                        <label for="phone" class="form-label">Nomor Telepon / WhatsApp <span style="color: var(--color-danger);" aria-hidden="true">*</span></label>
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
                <div class="form-group" style="margin-top: 0.5rem;">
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
                    <fieldset class="form-group" style="margin-top: 0.5rem; border: 0; padding: 0;">
                        <legend class="form-label">Lokasi Tersimpan (opsional)</legend>
                        <p id="lokasi-hint" class="form-hint">Dipakai otomatis saat Anda memesan, jadi tidak perlu mengisi lokasi lagi.</p>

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

                        <label for="saved_address" class="form-label" style="margin-top: 0.75rem;">Alamat lengkap</label>
                        <textarea id="saved_address" name="saved_address" rows="3" maxlength="500"
                                  class="form-control @error('saved_address') is-invalid @enderror"
                                  aria-describedby="lokasi-hint @error('saved_address') address-error @enderror">{{ old('saved_address', $user->saved_address) }}</textarea>
                        @error('saved_address')
                            <div id="address-error" class="invalid-feedback" role="alert">{{ $message }}</div>
                        @enderror
                    </fieldset>
                @endif

                <div style="margin-top: 1.75rem; text-align: right;">
                    <button type="submit" class="btn btn-primary">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                        Simpan Perubahan Profil
                    </button>
                </div>
            </form>
        </div>

        <!-- Card 2: Perbarui Kata Sandi -->
        <div class="profile-card">
            <div style="display: flex; align-items: center; gap: 0.75rem; margin-bottom: 1.5rem; border-bottom: 1px solid var(--color-border); padding-bottom: 1rem;">
                <div style="width: 40px; height: 40px; background: #fee2e2; color: #b91c1c; border-radius: 10px; display: flex; align-items: center; justify-content: center;">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                </div>
                <div>
                    <h3 style="font-size: 1.25rem; font-weight: 700; color: var(--color-black);">Keamanan & Kata Sandi</h3>
                    <p style="font-size: 0.875rem; color: var(--color-text-muted);">Gunakan kombinasi minimal 8 karakter dengan huruf, angka, dan simbol.</p>
                </div>
            </div>

            <form method="POST" action="{{ route('profile.password') }}" novalidate>
                @csrf
                @method('PUT')

                <!-- Current Password -->
                <div class="form-group">
                    <label for="current_password" class="form-label">Kata Sandi Saat Ini <span style="color: var(--color-danger);" aria-hidden="true">*</span></label>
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

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.25rem;">
                    <!-- New Password -->
                    <div class="form-group">
                        <label for="new_password" class="form-label">Kata Sandi Baru <span style="color: var(--color-danger);" aria-hidden="true">*</span></label>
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
                        <label for="new_password_confirmation" class="form-label">Ulangi Kata Sandi Baru <span style="color: var(--color-danger);" aria-hidden="true">*</span></label>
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

                <div style="margin-top: 1.75rem; text-align: right;">
                    <button type="submit" class="btn btn-secondary" style="border-color: var(--color-border-dark);">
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
