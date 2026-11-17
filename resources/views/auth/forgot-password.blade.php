@extends('layouts.app')

@section('title', 'Lupa Kata Sandi')
@section('meta_description', 'Minta tautan reset kata sandi akun PijatNetra Anda melalui email terdaftar.')

@section('content')
<div style="max-width: 480px; margin: 2rem auto;">
    <div class="auth-card">
        <div class="auth-header">
            <div style="width: 50px; height: 50px; background: var(--color-blue-ice); border-radius: 12px; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 0.75rem; color: var(--color-blue-primary);">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
            </div>
            <h1>Lupa Kata Sandi?</h1>
            <p>Masukkan alamat email akun Anda. Kami akan mengirimkan tautan untuk mengatur ulang kata sandi Anda.</p>
        </div>

        <form method="POST" action="{{ route('password.email') }}" novalidate>
            @csrf

            <!-- Email Address -->
            <div class="form-group">
                <label for="email" class="form-label">Alamat Email Terdaftar <span style="color: var(--color-danger);" aria-hidden="true">*</span></label>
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
                        {{ $message }}
                    </div>
                @enderror
            </div>

            <button type="submit" class="btn btn-primary btn-block" style="margin-top: 1.5rem; padding: 0.85rem;">
                Kirim Tautan Reset Kata Sandi
            </button>
        </form>

        <div style="margin-top: 1.75rem; text-align: center; border-top: 1px solid var(--color-border); padding-top: 1.25rem; font-size: 0.925rem;">
            <a href="{{ route('login') }}" style="font-weight: 700; display: inline-flex; align-items: center; gap: 0.4rem;">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
                Kembali ke Halaman Masuk
            </a>
        </div>
    </div>
</div>
@endsection
