@extends('layouts.admin')

@section('title', 'Riwayat Konfigurasi')

@php
    $labels = [
        'service.created' => 'Layanan ditambahkan',
        'service.updated' => 'Layanan diubah',
        'service.deleted' => 'Layanan dihapus',
        'commission.updated' => 'Komisi platform diubah',
    ];
    $fieldLabels = [
        'platform_commission_percent' => 'Komisi platform (%)',
        'default_duration_minutes' => 'Durasi (menit)',
        'base_price' => 'Harga acuan',
        'name' => 'Nama',
        'description' => 'Deskripsi',
        'icon' => 'Ikon',
        'is_active' => 'Status',
    ];
    $show = function ($field, $value) {
        if ($field === 'is_active') {
            return $value ? 'Aktif' : 'Nonaktif';
        }
        return ($value === null || $value === '') ? '-' : $value;
    };
@endphp

@section('admin_content')
    <div class="page-head">
        <div>
            <h1>Riwayat Konfigurasi</h1>
            <p class="page-sub">Catatan perubahan katalog layanan dan komisi platform.</p>
        </div>
    </div>

    <div class="table-card">
        <div class="table-scroll">
            <table class="data-table">
                <caption>Riwayat terbaru</caption>
                <thead>
                    <tr>
                        <th scope="col">Waktu</th>
                        <th scope="col">Admin</th>
                        <th scope="col">Aksi</th>
                        <th scope="col">Perubahan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                        @php $new = $log->new_values ?? []; $old = $log->old_values ?? []; @endphp
                        <tr>
                            <td>{{ $log->created_at?->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</td>
                            <td>{{ $log->user?->name ?? 'Tidak diketahui' }}</td>
                            <td>{{ $labels[$log->action] ?? $log->action }}</td>
                            <td>
                                @if($log->action === 'service.created')
                                    {{ $new['name'] ?? '-' }}
                                @elseif($log->action === 'service.deleted')
                                    {{ $old['name'] ?? '-' }}
                                @else
                                    @foreach($new as $field => $value)
                                        <span class="sub" style="color: inherit;">
                                            {{ $fieldLabels[$field] ?? $field }}:
                                            {{ $show($field, $old[$field] ?? null) }} &rarr; {{ $show($field, $value) }}
                                        </span>
                                    @endforeach
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4">Belum ada riwayat perubahan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <nav class="pager" aria-label="Halaman riwayat">
        @if($logs->previousPageUrl())
            <a class="btn btn-secondary btn-sm" href="{{ $logs->previousPageUrl() }}">Sebelumnya</a>
        @endif
        @if($logs->nextPageUrl())
            <a class="btn btn-secondary btn-sm" href="{{ $logs->nextPageUrl() }}">Berikutnya</a>
        @endif
    </nav>
@endsection