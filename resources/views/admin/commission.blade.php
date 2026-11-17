@extends('layouts.admin')

@section('title', 'Komisi Platform')

@section('admin_content')
    <div class="page-head">
        <div>
            <h1>Komisi Platform</h1>
            <p class="page-sub">Atur bagian transaksi yang diterima platform.</p>
        </div>
    </div>

    @include('admin.partials.errors')

    <form class="auth-card form-card" method="POST" action="{{ route('admin.commission.update') }}" novalidate>
        @csrf
        @method('PUT')

        <div class="form-group">
            <label class="form-label" for="platform_commission_percent">Persentase komisi platform (%) <span aria-hidden="true">*</span></label>
            <input class="form-control @error('platform_commission_percent') is-invalid @enderror" type="number"
                   id="platform_commission_percent" name="platform_commission_percent"
                   required min="0" max="50" step="0.01"
                   value="{{ old('platform_commission_percent', $commission) }}"
                   aria-describedby="komisi-hint @error('platform_commission_percent') komisi-error @enderror"
                   @error('platform_commission_percent') aria-invalid="true" @enderror>
            <p class="form-hint" id="komisi-hint">Isi antara 0 sampai 50.</p>
            @error('platform_commission_percent') <p class="invalid-feedback" id="komisi-error">{{ $message }}</p> @enderror
        </div>

        @php $contoh = 100000; $pct = (float) old('platform_commission_percent', $commission); @endphp
        <div class="alert alert-status" role="note">
            <div>
                Contoh: pada transaksi Rp {{ number_format($contoh, 0, ',', '.') }}, platform menerima
                <strong>Rp {{ number_format($contoh * $pct / 100, 0, ',', '.') }}</strong> dan terapis menerima
                <strong>Rp {{ number_format($contoh - ($contoh * $pct / 100), 0, ',', '.') }}</strong>.
            </div>
        </div>

        <div class="form-actions" style="margin-top: 0;">
            <button type="submit" class="btn btn-primary">Simpan Komisi</button>
            <a class="btn btn-secondary" href="{{ route('admin.dashboard') }}">Batal</a>
        </div>
    </form>

    <h2 class="section-title">Pengaturan Platform Lainnya (hanya baca)</h2>
    <div class="table-card">
        <div class="table-scroll">
            <table class="data-table">
                <caption>Pengaturan ini dikelola pada fitur terkait masing-masing</caption>
                <thead>
                    <tr><th scope="col">Pengaturan</th><th scope="col">Nilai</th></tr>
                </thead>
                <tbody>
                    @forelse($others as $setting)
                        <tr>
                            <th scope="row">{{ $setting->description ?: $setting->key }}</th>
                            <td>{{ $setting->value }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="2">Belum ada pengaturan lain.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <p style="margin-top: 1rem;"><a href="{{ route('admin.history') }}">Lihat riwayat perubahan konfigurasi</a></p>
@endsection