@extends('layouts.app')

@section('styles')
<style>
    .admin-tabs { display: flex; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 1.75rem; padding-bottom: 1rem; border-bottom: 1px solid var(--color-border); }
    .admin-tabs a { padding: 0.5rem 0.9rem; border-radius: 8px; font-weight: 600; font-size: 0.925rem; color: var(--color-text-secondary); }
    .admin-tabs a:hover { background: var(--color-blue-ice); color: var(--color-blue-primary); text-decoration: none; }
    .admin-tabs a[aria-current="page"] { background: var(--color-blue-primary); color: var(--color-white); }
    .admin-tabs a:focus-visible { outline: 3px solid var(--color-blue-vibrant); outline-offset: 2px; }

    .page-head { display: flex; justify-content: space-between; align-items: center; gap: 1rem; flex-wrap: wrap; margin-bottom: 1.25rem; }
    .page-head h1 { font-size: 1.65rem; font-weight: 800; color: var(--color-black); }
    .page-sub { color: var(--color-text-muted); font-size: 0.95rem; margin-top: 0.25rem; }
    .section-title { font-size: 1.15rem; font-weight: 800; margin: 2rem 0 0.75rem; }

    .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); gap: 1rem; }
    .stat-card { background: var(--color-white); border: 1px solid var(--color-border); border-radius: 12px; padding: 1.25rem; box-shadow: var(--shadow-sm); }
    .stat-card dt { font-size: 0.875rem; font-weight: 600; color: var(--color-text-muted); }
    .stat-card dd { font-size: 2rem; font-weight: 800; color: var(--color-blue-primary); line-height: 1.25; margin-top: 0.25rem; }
    .stat-card .stat-note { display: block; font-size: 0.8rem; font-weight: 500; color: var(--color-text-muted); }
    .stat-card .stat-link { display: inline-block; margin-top: 0.4rem; font-size: 0.85rem; font-weight: 700; }

    .table-card { background: var(--color-white); border: 1px solid var(--color-border); border-radius: 12px; box-shadow: var(--shadow-sm); overflow: hidden; }
    .table-scroll { overflow-x: auto; }
    .data-table { width: 100%; border-collapse: collapse; font-size: 0.925rem; }
    .data-table caption { text-align: left; padding: 1rem 1.25rem; font-weight: 700; color: var(--color-text-secondary); }
    .data-table th, .data-table td { padding: 0.85rem 1.25rem; text-align: left; vertical-align: top; border-top: 1px solid var(--color-border); }
    .data-table thead th { background: var(--color-white-off); font-size: 0.78rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: var(--color-text-secondary); }
    .data-table tbody th { font-weight: 700; color: var(--color-black); }
    .data-table .sub { display: block; font-size: 0.8rem; font-weight: 500; color: var(--color-text-muted); }
    .data-table .row-actions { display: flex; flex-wrap: wrap; gap: 0.4rem; }
    .data-table .row-actions form { display: inline; }
    .chip { display: inline-block; padding: 0.15rem 0.6rem; border-radius: 999px; font-size: 0.78rem; font-weight: 700; }
    .chip-on { background: var(--color-success-bg); color: var(--color-success); border: 1px solid var(--color-success-border); }
    .chip-off { background: var(--color-white-off); color: var(--color-text-muted); border: 1px solid var(--color-border); }

    .form-card { max-width: 680px; }
    .check-row { display: flex; align-items: center; gap: 0.6rem; font-weight: 600; }
    .check-row input { width: 1.2rem; height: 1.2rem; accent-color: var(--color-blue-primary); }
    .form-actions { display: flex; flex-wrap: wrap; gap: 0.75rem; margin-top: 1.5rem; }
    .pager { display: flex; gap: 0.5rem; margin-top: 1rem; }
</style>
@endsection

@section('content')
    @php
        $menu = [
            ['Dasbor', 'admin.dashboard', 'admin.dashboard'],
            ['Katalog Layanan', 'admin.services.index', 'admin.services.*'],
            ['Komisi', 'admin.commission.edit', 'admin.commission.*'],
            ['Riwayat Konfigurasi', 'admin.history', 'admin.history'],
            ['Verifikasi Terapis', 'admin.therapists.verification', 'admin.therapists.*'],
            ['Laporan Transaksi', 'admin.transactions.index', 'admin.transactions.*'],
            ['Pengguna', 'admin.users.index', 'admin.users.*'],
            ['Moderasi Ulasan', 'admin.reviews.index', 'admin.reviews.*'],
            ['Log Audit', 'admin.audit-log.index', 'admin.audit-log.*'],
        ];
    @endphp

    <nav class="admin-tabs" aria-label="Navigasi admin">
        @foreach($menu as [$label, $route, $pattern])
            <a href="{{ route($route) }}" @if(request()->routeIs($pattern)) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>

    @yield('admin_content')
@endsection
