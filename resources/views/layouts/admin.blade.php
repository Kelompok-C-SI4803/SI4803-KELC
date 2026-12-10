@extends('layouts.app')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/admin.css') }}">
@endpush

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
