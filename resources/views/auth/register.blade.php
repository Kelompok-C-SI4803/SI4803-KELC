@extends('layouts.app')

@section('title', 'Pendaftaran Akun Baru')
@section('meta_description', 'Daftar sebagai Pelanggan atau Mitra Terapis Tunanetra di platform PijatNetra.')

@section('styles')
<style>
    .role-options {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1rem;
        margin-bottom: 1.5rem;
    }
    .role-card {
        border: 2px solid var(--color-border);
        border-radius: 10px;
        padding: 1rem;
        cursor: pointer;
        transition: all 0.2s ease;
        text-align: center;
        background: var(--color-white);
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 0.5rem;
    }
    .role-card:hover {
        border-color: var(--color-blue-light);
        background: var(--color-blue-ice);
    }
    .role-radio:checked + .role-card {
        border-color: var(--color-blue-primary);
        background-color: var(--color-blue-ice);
        box-shadow: 0 0 0 2px var(--color-blue-primary);
    }
    .role-radio {
        position: absolute;
        opacity: 0;
        pointer-events: none;
    }
    .role-title {
        font-weight: 700;
        font-size: 0.95rem;
        color: var(--color-black);
    }
    .role-desc {
        font-size: 0.8rem;
        color: var(--color-text-muted);
        line-height: 1.4;
    }
</style>
@endsection

@section('content')
<div style="max-width: 560px; margin: 2rem auto;">
    <div class="auth-card">
        <div class="auth-header">
            <div style="width: 50px; height: 50px; background: var(--color-blue-ice); border-radius: 12px; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 0.75rem; color: var(--color-blue-primary);">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><line x1="20" y1="8" x2="20" y2="14"/><line x1="23" y1="11" x2="17" y2="11"/></svg>
            </div>
            <h1>Buat Akun Baru</h1>
            <p>Bergabunglah dengan ekosistem terapi pijat inklusif PijatNetra.</p>
        </div>

        <form method="POST" action="{{ route('register') }}" enctype="multipart/form-data">
            @csrf

            <!-- Role Selection -->
            <fieldset class="form-group" style="border: none; padding: 0;">
                <legend class="form-label">Daftar Sebagai: <span style="color: var(--color-danger);" aria-hidden="true">*</span></legend>
                <div class="role-options">
                    <label style="position: relative; cursor: pointer;">
                        <input type="radio" name="role" value="customer" class="role-radio" {{ old('role', request('role') === 'therapist' ? 'therapist' : 'customer') === 'customer' ? 'checked' : '' }} required>
                        <div class="role-card" tabindex="0">
                            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="color: var(--color-blue-primary);" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                            <span class="role-title">Pelanggan</span>
                            <span class="role-desc">Pesan sesi pijat ramah disabilitas ke rumah atau klinik.</span>
                        </div>
                    </label>

                    <label style="position: relative; cursor: pointer;">
                        <input type="radio" name="role" value="therapist" class="role-radio" {{ old('role', request('role')) === 'therapist' ? 'checked' : '' }} required>
                        <div class="role-card" tabindex="0">
                            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="color: #166534;" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
                            <span class="role-title">Mitra Terapis</span>
                            <span class="role-desc">Terapis tunanetra bersertifikasi untuk menawarkan jasa profesional.</span>
                        </div>
                    </label>
                </div>
                @error('role')
                    <div class="invalid-feedback" role="alert">
                        {{ $message }}
                    </div>
                @enderror
            </fieldset>

            <!-- Name -->
            <div class="form-group">
                <label for="name" class="form-label">Nama Lengkap <span style="color: var(--color-danger);" aria-hidden="true">*</span></label>
                <input 
                    type="text" 
                    id="name" 
                    name="name" 
                    class="form-control @error('name') is-invalid @enderror" 
                    value="{{ old('name') }}" 
                    required 
                    autocomplete="name"
                    placeholder="Contoh: Budi Santoso"
                    aria-describedby="@error('name') name-error @enderror"
                >
                @error('name')
                    <div id="name-error" class="invalid-feedback" role="alert">{{ $message }}</div>
                @enderror
            </div>

            <!-- Email -->
            <div class="form-group">
                <label for="email" class="form-label">Alamat Email <span style="color: var(--color-danger);" aria-hidden="true">*</span></label>
                <input 
                    type="email" 
                    id="email" 
                    name="email" 
                    class="form-control @error('email') is-invalid @enderror" 
                    value="{{ old('email') }}" 
                    required 
                    autocomplete="email"
                    placeholder="nama@email.com"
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
                    value="{{ old('phone') }}" 
                    required 
                    autocomplete="tel"
                    placeholder="081234567890"
                    aria-describedby="@error('phone') phone-error @enderror"
                >
                <div class="form-hint">Nomor aktif untuk konfirmasi jadwal dan koordinasi pesanan.</div>
                @error('phone')
                    <div id="phone-error" class="invalid-feedback" role="alert">{{ $message }}</div>
                @enderror
            </div>

            <fieldset
                id="therapist-registration-fields"
                class="form-group"
                style="border: 2px solid var(--color-border); border-radius: 10px; padding: 1rem;"
                {{ old('role', request('role')) === 'therapist' ? '' : 'hidden disabled' }}
            >
                <legend class="form-label" style="padding: 0 0.5rem;">Dokumen Mitra Terapis</legend>
                <p class="form-hint" style="margin-bottom: 1rem;">Bio dan keahlian, pengalaman, NIK, KTP/identitas, dan sertifikat keahlian diperlukan untuk verifikasi admin. Format dokumen PDF, JPG, JPEG, atau PNG; maksimal 5MB per file.</p>

                <div class="form-group">
                    <label for="bio" class="form-label">Bio / Keahlian <span style="color: var(--color-danger);" aria-hidden="true">*</span></label>
                    <textarea
                        id="bio"
                        name="bio"
                        class="form-control @error('bio') is-invalid @enderror"
                        rows="4"
                        minlength="20"
                        maxlength="2000"
                        aria-describedby="bio-hint @error('bio')bio-error @enderror"
                    >{{ old('bio') }}</textarea>
                    <div class="form-hint" id="bio-hint">Jelaskan keahlian, jenis terapi, dan pengalaman Anda (20–2000 karakter).</div>
                    @error('bio')
                        <div id="bio-error" class="invalid-feedback" role="alert">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="years_of_experience" class="form-label">Pengalaman (tahun) <span style="color: var(--color-danger);" aria-hidden="true">*</span></label>
                    <input
                        type="number"
                        id="years_of_experience"
                        name="years_of_experience"
                        class="form-control @error('years_of_experience') is-invalid @enderror"
                        value="{{ old('years_of_experience') }}"
                        min="0"
                        max="60"
                        step="1"
                        inputmode="numeric"
                        aria-describedby="experience-hint @error('years_of_experience')experience-error @enderror"
                    >
                    <div class="form-hint" id="experience-hint">Masukkan bilangan bulat antara 0 dan 60 tahun.</div>
                    @error('years_of_experience')
                        <div id="experience-error" class="invalid-feedback" role="alert">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="nik" class="form-label">NIK <span style="color: var(--color-danger);" aria-hidden="true">*</span></label>
                    <input
                        type="text"
                        id="nik"
                        name="nik"
                        class="form-control @error('nik') is-invalid @enderror"
                        value="{{ old('nik') }}"
                        inputmode="numeric"
                        minlength="16"
                        maxlength="16"
                        pattern="[0-9]{16}"
                        autocomplete="off"
                        aria-describedby="nik-hint @error('nik')nik-error @enderror"
                    >
                    <div class="form-hint" id="nik-hint">Masukkan tepat 16 angka. NIK disimpan secara terenkripsi.</div>
                    @error('nik')
                        <div id="nik-error" class="invalid-feedback" role="alert">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="document_ktp" class="form-label">KTP / Identitas <span style="color: var(--color-danger);" aria-hidden="true">*</span></label>
                    <input
                        type="file"
                        id="document_ktp"
                        name="document_ktp"
                        class="form-control @error('document_ktp') is-invalid @enderror"
                        accept=".pdf,.jpg,.jpeg,.png"
                        aria-describedby="document-ktp-hint @error('document_ktp')document-ktp-error @enderror"
                    >
                    <div class="form-hint" id="document-ktp-hint">PDF, JPG, JPEG, atau PNG; maksimal 5MB.</div>
                    @error('document_ktp')
                        <div id="document-ktp-error" class="invalid-feedback" role="alert">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group" style="margin-bottom: 0;">
                    <label for="document_certificate" class="form-label">Sertifikat Keahlian <span style="color: var(--color-danger);" aria-hidden="true">*</span></label>
                    <input
                        type="file"
                        id="document_certificate"
                        name="document_certificate"
                        class="form-control @error('document_certificate') is-invalid @enderror"
                        accept=".pdf,.jpg,.jpeg,.png"
                        aria-describedby="document-certificate-hint @error('document_certificate')document-certificate-error @enderror"
                    >
                    <div class="form-hint" id="document-certificate-hint">PDF, JPG, JPEG, atau PNG; maksimal 5MB.</div>
                    @error('document_certificate')
                        <div id="document-certificate-error" class="invalid-feedback" role="alert">{{ $message }}</div>
                    @enderror
                </div>
            </fieldset>

            <!-- Password -->
            <div class="form-group">
                <label for="password" class="form-label">Kata Sandi <span style="color: var(--color-danger);" aria-hidden="true">*</span></label>
                <div style="position: relative;">
                    <input 
                        type="password" 
                        id="password" 
                        name="password" 
                        class="form-control @error('password') is-invalid @enderror" 
                        required 
                        autocomplete="new-password"
                        placeholder="Minimal 8 karakter"
                        aria-describedby="@error('password') password-error @enderror"
                    >
                    <button 
                        type="button" 
                        onclick="togglePasswordVisibility('password', this)" 
                        style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); background: none; border: none; cursor: pointer; color: var(--color-text-muted); padding: 4px;"
                        aria-label="Tampilkan atau sembunyikan kata sandi"
                    >
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                    </button>
                </div>
                @error('password')
                    <div id="password-error" class="invalid-feedback" role="alert">{{ $message }}</div>
                @enderror
            </div>

            <!-- Password Confirmation -->
            <div class="form-group">
                <label for="password_confirmation" class="form-label">Ulangi Kata Sandi <span style="color: var(--color-danger);" aria-hidden="true">*</span></label>
                <div style="position: relative;">
                    <input 
                        type="password" 
                        id="password_confirmation" 
                        name="password_confirmation" 
                        class="form-control" 
                        required 
                        autocomplete="new-password"
                        placeholder="Ketik ulang kata sandi"
                    >
                    <button 
                        type="button" 
                        onclick="togglePasswordVisibility('password_confirmation', this)" 
                        style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); background: none; border: none; cursor: pointer; color: var(--color-text-muted); padding: 4px;"
                        aria-label="Tampilkan atau sembunyikan konfirmasi kata sandi"
                    >
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-block" style="margin-top: 1.75rem; padding: 0.85rem;">
                Daftar Sekarang
            </button>
        </form>

        <div style="margin-top: 1.75rem; text-align: center; border-top: 1px solid var(--color-border); padding-top: 1.25rem; font-size: 0.925rem; color: var(--color-text-secondary);">
            Sudah memiliki akun? <a href="{{ route('login') }}" style="font-weight: 700;">Masuk di sini</a>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    const therapistFields = document.getElementById('therapist-registration-fields');
    const roleOptions = document.querySelectorAll('input[name="role"]');

    function updateTherapistFields() {
        const isTherapist = document.querySelector('input[name="role"]:checked')?.value === 'therapist';

        therapistFields.hidden = !isTherapist;
        therapistFields.disabled = !isTherapist;
        therapistFields.querySelectorAll('input, textarea').forEach((field) => {
            field.required = isTherapist;
        });
    }

    roleOptions.forEach((roleOption) => {
        roleOption.addEventListener('change', updateTherapistFields);
    });

    document.querySelectorAll('#document_ktp, #document_certificate').forEach((input) => {
        input.addEventListener('change', () => {
            const file = input.files[0];
            input.setCustomValidity(file && file.size > 5 * 1024 * 1024
                ? 'Ukuran file maksimal 5MB.'
                : '');
        });
    });

    updateTherapistFields();

    function togglePasswordVisibility(fieldId, btn) {
        const input = document.getElementById(fieldId);
        if (input.type === 'password') {
            input.type = 'text';
            btn.setAttribute('aria-label', 'Sembunyikan kata sandi');
        } else {
            input.type = 'password';
            btn.setAttribute('aria-label', 'Tampilkan kata sandi');
        }
    }
</script>
@endsection
