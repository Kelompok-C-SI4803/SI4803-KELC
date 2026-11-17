@extends('layouts.app')

@section('title', 'Atur Ulang Kata Sandi')
@section('meta_description', 'Perbarui kata sandi akun PijatNetra Anda.')

@section('content')
<div style="max-width: 480px; margin: 2rem auto;">
    <div class="auth-card">
        <div class="auth-header">
            <div style="width: 50px; height: 50px; background: var(--color-blue-ice); border-radius: 12px; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 0.75rem; color: var(--color-blue-primary);">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M21 2l-2 2m-2-2l2 2"/><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><circle cx="12" cy="16" r="1"/></svg>
            </div>
            <h1>Atur Kata Sandi Baru</h1>
            <p>Masukkan kata sandi baru yang kuat dan aman untuk akun Anda.</p>
        </div>

        <form method="POST" action="{{ route('password.update') }}" novalidate>
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <!-- Email Address -->
            <div class="form-group">
                <label for="email" class="form-label">Alamat Email <span style="color: var(--color-danger);" aria-hidden="true">*</span></label>
                <input 
                    type="email" 
                    id="email" 
                    name="email" 
                    class="form-control @error('email') is-invalid @enderror" 
                    value="{{ old('email', $email) }}" 
                    required 
                    autocomplete="email"
                    aria-describedby="@error('email') email-error @enderror"
                >
                @error('email')
                    <div id="email-error" class="invalid-feedback" role="alert">{{ $message }}</div>
                @enderror
            </div>

            <!-- New Password -->
            <div class="form-group">
                <label for="password" class="form-label">Kata Sandi Baru <span style="color: var(--color-danger);" aria-hidden="true">*</span></label>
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
                <label for="password_confirmation" class="form-label">Konfirmasi Kata Sandi Baru <span style="color: var(--color-danger);" aria-hidden="true">*</span></label>
                <div style="position: relative;">
                    <input 
                        type="password" 
                        id="password_confirmation" 
                        name="password_confirmation" 
                        class="form-control" 
                        required 
                        autocomplete="new-password"
                        placeholder="Ulangi kata sandi baru"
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

            <button type="submit" class="btn btn-primary btn-block" style="margin-top: 1.5rem; padding: 0.85rem;">
                Simpan Kata Sandi Baru
            </button>
        </form>
    </div>
</div>
@endsection

@section('scripts')
<script>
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
