@extends('layouts.sementara')

@section('title', 'Log Audit')

@section('content')
    <h1>Log Audit</h1>

    @if ($errors->any())
        <div class="galat" role="alert">
            <p><strong>Galat:</strong> periksa isian filter.</p>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="GET" action="{{ route('admin.audit-log.index') }}" class="panel">
        <p>
            <label for="action">Awalan aksi (contoh: slot atau schedule)</label>
            <input type="text" id="action" name="action" value="{{ request('action') }}">
        </p>
        <p>
            <label for="from">Dari tanggal</label>
            <input type="date" id="from" name="from" value="{{ request('from') }}">
            <label for="to">Sampai tanggal</label>
            <input type="date" id="to" name="to" value="{{ request('to') }}">
        </p>
        <button type="submit">Terapkan filter</button>
    </form>

    <div class="panel scroll-x">
        <table class="log">
            <caption>Daftar aktivitas penting pada sistem, terbaru di atas</caption>
            <thead>
                <tr>
                    <th scope="col">Waktu</th>
                    <th scope="col">Pengguna</th>
                    <th scope="col">Aksi</th>
                    <th scope="col">Objek</th>
                    <th scope="col">IP</th>
                    <th scope="col">Perubahan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($logs as $log)
                    <tr>
                        <td>{{ $log->created_at->format('d/m/Y H:i') }}</td>
                        <td>{{ $log->user?->name ?? 'Sistem' }}</td>
                        <td>{{ $log->action }}</td>
                        <td>{{ $log->entity_type }} {{ $log->entity_id }}</td>
                        <td>{{ $log->ip_address }}</td>
                        <td>
                            @if ($log->old_values || $log->new_values)
                                <details>
                                    <summary>Lihat perubahan</summary>
                                    <pre>Sebelum: {{ json_encode($log->old_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}
Sesudah: {{ json_encode($log->new_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                </details>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6">Belum ada aktivitas tercatat.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <p>
        @if ($logs->previousPageUrl())
            <a class="btn" href="{{ $logs->previousPageUrl() }}">Halaman sebelumnya</a>
        @endif
        @if ($logs->nextPageUrl())
            <a class="btn" href="{{ $logs->nextPageUrl() }}">Halaman berikutnya</a>
        @endif
    </p>
@endsection