@extends('layouts.admin')

@section('title', 'Pengguna')

@section('admin_content')
    <div class="page-head">
        <div>
            <h1>Pengguna</h1>
            <p class="page-sub">Nonaktifkan atau aktifkan kembali akun pelanggan dan terapis. Alasan wajib diisi dan tercatat di log audit.</p>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <div>
                <strong>Galat:</strong> periksa isian.
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <form method="GET" action="{{ route('admin.users.index') }}" class="form-card">
        <div class="form-group">
            <label for="q" class="form-label">Cari nama atau email</label>
            <input type="text" id="q" name="q" value="{{ request('q') }}" class="form-control" maxlength="100">
        </div>
        <div class="form-group">
            <label for="role" class="form-label">Peran</label>
            <select id="role" name="role" class="form-control">
                <option value="">Semua</option>
                <option value="customer" @selected(request('role') === 'customer')>Pelanggan</option>
                <option value="therapist" @selected(request('role') === 'therapist')>Terapis</option>
            </select>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Terapkan filter</button>
        </div>
    </form>

    <div class="table-card" style="margin-top: 1.5rem;">
        <div class="table-scroll">
            <table class="data-table">
                <caption>Daftar pengguna</caption>
                <thead>
                    <tr>
                        <th scope="col">Nama</th>
                        <th scope="col">Email</th>
                        <th scope="col">Peran</th>
                        <th scope="col">Status</th>
                        <th scope="col">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr>
                            <th scope="row">{{ $user->name }}</th>
                            <td>{{ $user->email }}</td>
                            <td>{{ $user->role === 'therapist' ? 'Terapis' : 'Pelanggan' }}</td>
                            <td>
                                @if ($user->is_active)
                                    <span class="chip chip-on">Aktif</span>
                                @else
                                    <span class="chip chip-off">Nonaktif</span>
                                @endif
                            </td>
                            <td>
                                <form method="POST" action="{{ route($user->is_active ? 'admin.users.deactivate' : 'admin.users.activate', $user) }}">
                                    @csrf
                                    @method('PATCH')
                                    <label for="alasan-{{ $user->id }}" class="form-label">Alasan</label>
                                    <input type="text" id="alasan-{{ $user->id }}" name="reason" class="form-control" required minlength="5" maxlength="500">
                                    <button type="submit" class="btn {{ $user->is_active ? 'btn-danger' : 'btn-primary' }} btn-sm" aria-label="{{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }} akun {{ $user->name }}">
                                        {{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5">Tidak ada pengguna yang sesuai.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="pager">
        @if ($users->previousPageUrl())
            <a class="btn btn-secondary btn-sm" href="{{ $users->previousPageUrl() }}">Halaman sebelumnya</a>
        @endif
        @if ($users->nextPageUrl())
            <a class="btn btn-secondary btn-sm" href="{{ $users->nextPageUrl() }}">Halaman berikutnya</a>
        @endif
    </div>
@endsection
