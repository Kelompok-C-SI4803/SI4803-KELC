@extends('layouts.admin')

@section('title', 'Riwayat Konfigurasi')

@php
    $labels = [
        'service.created' => 'Layanan ditambahkan',
        'service.updated' => 'Layanan diubah',
        'service.deleted' => 'Layanan dihapus',
        'commission.updated' => 'Komisi platform diubah',
    ];
@endphp

@section('content')
    <h1>Riwayat Konfigurasi</h1>
    <p>Catatan perubahan katalog layanan dan komisi platform.</p>

    <div class="table-wrap">
        <table>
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
                    <tr>
                        <td>{{ $log->created_at?->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</td>
                        <td>{{ $log->user?->name ?? 'Tidak diketahui' }}</td>
                        <td>{{ $labels[$log->action] ?? $log->action }}</td>
                        <td>
                            @php $new = $log->new_values ?? []; $old = $log->old_values ?? []; @endphp
                            @if($log->action === 'service.created')
                                {{ $new['name'] ?? '-' }}
                            @elseif($log->action === 'service.deleted')
                                {{ $old['name'] ?? '-' }}
                            @else
                                @foreach($new as $field => $value)
                                    <span class="sub" style="color:inherit">
                                        {{ $field }}: {{ is_bool($old[$field] ?? null) ? ($old[$field] ? 'ya' : 'tidak') : ($old[$field] ?? '-') }}
                                        &rarr; {{ is_bool($value) ? ($value ? 'ya' : 'tidak') : $value }}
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

    <nav class="pager" aria-label="Halaman riwayat">
        @if($logs->previousPageUrl())
            <a class="btn btn-outline" href="{{ $logs->previousPageUrl() }}">Sebelumnya</a>
        @endif
        @if($logs->nextPageUrl())
            <a class="btn btn-outline" href="{{ $logs->nextPageUrl() }}">Berikutnya</a>
        @endif
    </nav>
@endsection