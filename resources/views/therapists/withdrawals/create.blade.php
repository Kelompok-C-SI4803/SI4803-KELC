@extends('layouts.app')

@section('title', 'Tarik Saldo')

@section('styles')
<style>
    .withdraw-card { max-width: 640px; }
    .balance-box { background: var(--color-white); border: 2px solid var(--color-black); border-radius: 12px; padding: 1rem 1.25rem; margin-bottom: 1.25rem; }
    .balance-box strong { display: block; font-size: 1.75rem; color: var(--color-blue-primary); }
</style>
@endsection

@section('content')
    <h1>Tarik Saldo</h1>
    <p class="form-hint">Ajukan penarikan saldo pendapatan ke dompet digital Anda. Saldo langsung dikurangi dan penarikan otomatis diproses.</p>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <div>
                <strong>Galat:</strong>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <div class="balance-box">
        Saldo yang dapat ditarik
        <strong>Rp {{ number_format($balance, 0, ',', '.') }}</strong>
    </div>

    <form class="auth-card withdraw-card" method="POST" action="{{ route('therapist.withdrawals.store') }}" novalidate
          onsubmit="const b = this.querySelector('button[type=submit]'); b.disabled = true; b.textContent = 'Memproses...';">
        @csrf

        <div class="form-group">
            <label class="form-label" for="amount">Jumlah penarikan (Rp) <span aria-hidden="true">*</span></label>
            <input class="form-control @error('amount') is-invalid @enderror" type="number" id="amount" name="amount"
                   required min="{{ $minAmount }}" step="1" inputmode="numeric" value="{{ old('amount') }}"
                   aria-describedby="amount-hint @error('amount') amount-error @enderror"
                   @error('amount') aria-invalid="true" @enderror>
            <p class="form-hint" id="amount-hint">Minimal Rp {{ number_format($minAmount, 0, ',', '.') }}.</p>
            @error('amount') <p class="invalid-feedback" id="amount-error">{{ $message }}</p> @enderror
        </div>

        <div class="form-group">
            <label class="form-label" for="ewallet_provider">Dompet digital tujuan <span aria-hidden="true">*</span></label>
            <select class="form-control @error('ewallet_provider') is-invalid @enderror" id="ewallet_provider" name="ewallet_provider" required
                    @error('ewallet_provider') aria-invalid="true" aria-describedby="provider-error" @enderror>
                <option value="">Pilih dompet digital</option>
                @foreach ($providers as $value => $label)
                    <option value="{{ $value }}" @selected(old('ewallet_provider') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            @error('ewallet_provider') <p class="invalid-feedback" id="provider-error">{{ $message }}</p> @enderror
        </div>

        <div class="form-group">
            <label class="form-label" for="ewallet_number">Nomor e-wallet <span aria-hidden="true">*</span></label>
            <input class="form-control @error('ewallet_number') is-invalid @enderror" type="text" id="ewallet_number" name="ewallet_number"
                   required inputmode="numeric" autocomplete="off" maxlength="20"
                   aria-describedby="number-hint @error('ewallet_number') number-error @enderror"
                   @error('ewallet_number') aria-invalid="true" @enderror>
            <p class="form-hint" id="number-hint">10 sampai 15 digit angka. Nomor disimpan terenkripsi.</p>
            @error('ewallet_number') <p class="invalid-feedback" id="number-error">{{ $message }}</p> @enderror
        </div>

        <div style="display: flex; flex-wrap: wrap; gap: 0.75rem; margin-top: 1.25rem;">
            <button type="submit" class="btn btn-primary">Ajukan Penarikan</button>
            <a class="btn btn-secondary" href="{{ route('therapist.earnings.index') }}">Batal</a>
        </div>
    </form>
@endsection