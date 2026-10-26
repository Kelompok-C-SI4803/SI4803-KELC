@extends('layouts.app')

@section('title', 'Masuk ke Akun')
@section('meta_description', 'Masuk ke portal PijatNetra untuk mengelola pemesanan terapi, profil terapis, atau akun pelanggan.')

@section('content')
<div style="max-width: 480px; margin: 2rem auto;">
    <div class="auth-card">
        <div class="auth-header">
            <div style="width: 50px; height: 50px; background: var(--color-blue-ice); border-radius: 12px; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 0.75rem; color: var(--color-blue-primary);">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg>
            </div>
            <h1>Selamat Datang Kembali</h1>
            <p>Masukkan email dan kata sandi Anda untuk masuk ke sistem PijatNetra.</p>
        </div>

        <form method="POST" action="{{ route('login') }}" novalidate>
            @csrf

            <!-- Email Address -->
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
                    autofocus
                    placeholder="nama@email.com"
                    aria-describedby="@error('email') email-error @enderror"
                >
                @error('email')
                    <div id="email-error" class="invalid-feedback" role="alert">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                        {{ $message }}
                    </div>
                @enderror
            </div>

            <!-- Password -->
            <div class="form-group">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.4rem;">
                    <label for="password" class="form-label" style="margin-bottom: 0;">Kata Sandi <span style="color: var(--color-danger);" aria-hidden="true">*</span></label>
                    <a href="{{ route('password.request') }}" style="font-size: 0.85rem; font-weight: 600;">Lupa kata sandi?</a>
                </div>
                <div style="position: relative;">
                    <input 
                        type="password" 
                        id="password" 
                        name="password" 
                        class="form-control @error('password') is-invalid @enderror" 
                        required 
                        autocomplete="current-password"
                        placeholder="••••••••"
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
                    <div id="password-error" class="invalid-feedback" role="alert">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                        {{ $message }}
                    </div>
                @enderror
            </div>

            <!-- Remember Me -->
            <div class="form-group" style="display: flex; align-items: center; gap: 0.5rem; margin-top: 1rem;">
                <input type="checkbox" id="remember" name="remember" style="width: 17px; height: 17px; cursor: pointer;" {{ old('remember') ? 'checked' : '' }}>
                <label for="remember" style="font-size: 0.9rem; color: var(--color-text-secondary); cursor: pointer; font-weight: 500;">
                    Ingat saya di perangkat ini
                </label>
            </div>

            <button type="submit" class="btn btn-primary btn-block" style="margin-top: 1.5rem; padding: 0.85rem;">
                Masuk Sekarang
            </button>
        </form>

        <div style="margin-top: 1.75rem; text-align: center; border-top: 1px solid var(--color-border); padding-top: 1.25rem; font-size: 0.925rem; color: var(--color-text-secondary);">
            Belum memiliki akun? <a href="{{ route('register') }}" style="font-weight: 700;">Daftar Akun Baru</a>
        </div>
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
