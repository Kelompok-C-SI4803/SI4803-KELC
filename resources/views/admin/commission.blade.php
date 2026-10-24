@extends('layouts.admin')

@section('title', 'Komisi Platform')

@section('content')
    <h1>Komisi Platform</h1>

    @include('admin.partials.errors')

    <form class="card" method="POST" action="{{ route('admin.commission.update') }}" novalidate>
        @csrf
        @method('PUT')

        <label for="platform_commission_percent">Persentase komisi platform (%)</label>
        <p class="hint" id="komisi-hint">Bagian dari setiap transaksi yang diterima platform. Isi antara 0 sampai 50.</p>
        <input type="number" id="platform_commission_percent" name="platform_commission_percent"
               required min="0" max="50" step="0.01"
               value="{{ old('platform_commission_percent', $commission) }}"
               aria-describedby="komisi-hint @error('platform_commission_percent') komisi-error @enderror"
               @error('platform_commission_percent') aria-invalid="true" @enderror>
        @error('platform_commission_percent') <p class="field-error" id="komisi-error">{{ $message }}</p> @enderror

        @php $contoh = 100000; $pct = (float) old('platform_commission_percent', $commission); @endphp
        <p class="hint" style="margin-top:1rem">
            Contoh: pada transaksi Rp {{ number_format($contoh, 0, ',', '.') }}, platform menerima
            Rp {{ number_format($contoh * $pct / 100, 0, ',', '.') }} dan terapis menerima
            Rp {{ number_format($contoh - ($contoh * $pct / 100), 0, ',', '.') }}.
        </p>

        <div class="actions">
            <button type="submit" class="btn">Simpan Komisi</button>
            <a class="btn btn-outline" href="{{ route('admin.dashboard') }}">Batal</a>
        </div>
    </form>

    <h2>Pengaturan Platform Lainnya (hanya baca)</h2>
    <div class="table-wrap">
        <table>
            <caption>Pengaturan ini dikelola pada fitur terkait masing-masing</caption>
            <thead><tr><th scope="col">Pengaturan</th><th scope="col">Nilai</th></tr></thead>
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

    <p style="margin-top:1rem"><a href="{{ route('admin.history') }}">Lihat riwayat perubahan konfigurasi</a></p>
@endsection