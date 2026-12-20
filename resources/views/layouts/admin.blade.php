@extends('layouts.app')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/admin.css') }}">
@endpush

@section('content')
    @yield('admin_content')
@endsection