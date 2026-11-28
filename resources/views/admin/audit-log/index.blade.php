@extends('layouts.admin')

@section('title', 'Log Audit')

@section('admin_content')
    <div class="page-head">
        <div>
            <h1>Log Audit</h1>
            <p class="page-sub">Catatan aktivitas penting pada sistem, terbaru di atas.</p>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <div>
                <strong>Galat:</strong> periksa isian filter.
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <form method="GET" action="{{ route('admin.audit-log.index') }}" class="form-card">
        <div class="form-group">
            <label for="action" class="form-label">Awalan aksi (contoh: slot atau order)</label>
            <input type="text" id="action" name="action" value="{{ request('action') }}" class="form-control">
        </div>
        <div class="form-group">
            <label for="from" class="form-label">Dari tanggal</label>
            <input type="date" id="from" name="from" value="{{ request('from') }}" class="form-control">
        </div>
        <div class="form-group">
            <label for="to" class="form-label">Sampai tanggal</label>
            <input type="date" id="to" name="to" value="{{ request('to') }}" class="form-control">
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Terapkan filter</button>
        </div>
    </form>

    <h2 class="section-title">Riwayat aktivitas</h2>

    <div class="table-card">
        <div class="table-scroll">
            <table class="data-table">
                <caption>Daftar aktivitas penting pada sistem</caption>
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
                            <td>{{ $log->created_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</td>
                            <td>{{ $log->user?->name ?? 'Sistem' }}</td>
                            <td>{{ $log->action }}</td>
                            <td>{{ $log->entity_type }} {{ $log->entity_id }}</td>
                            <td>{{ $log->ip_address }}</td>
                            <td>
                                @if ($log->old_values || $log->new_values)
                                    <details>
                                        <summary>Lihat perubahan</summary>
                                        <pre style="white-space: pre-wrap;">Sebelum: {{ json_encode($log->old_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}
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
    </div>

    <div class="pager">
        @if ($logs->previousPageUrl())
            <a class="btn btn-secondary btn-sm" href="{{ $logs->previousPageUrl() }}">Halaman sebelumnya</a>
        @endif
        @if ($logs->nextPageUrl())
            <a class="btn btn-secondary btn-sm" href="{{ $logs->nextPageUrl() }}">Halaman berikutnya</a>
        @endif
    </div>
@endsection
