@extends('layouts.admin')

@section('title', 'Katalog Layanan')

@section('content')
    <div class="toolbar">
        <h1>Katalog Layanan</h1>
        <a class="btn" href="{{ route('admin.services.create') }}">Tambah Layanan</a>
    </div>

    <div class="table-wrap">
        <table>
            <caption>Daftar jenis layanan terapi ({{ $services->count() }} layanan)</caption>
            <thead>
                <tr>
                    <th scope="col">Nama Layanan</th>
                    <th scope="col">Durasi Standar</th>
                    <th scope="col">Harga Acuan</th>
                    <th scope="col">Status</th>
                    <th scope="col">Dipakai Terapis</th>
                    <th scope="col">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($services as $service)
                    <tr>
                        <th scope="row">
                            {{ $service->name }}
                            <span class="sub">{{ $service->slug }}</span>
                        </th>
                        <td>{{ $service->default_duration_minutes }} menit</td>
                        <td>Rp {{ number_format($service->base_price, 0, ',', '.') }}</td>
                        <td>
                            @if($service->is_active)
                                <span class="badge badge-on">Aktif</span>
                            @else
                                <span class="badge">Nonaktif</span>
                            @endif
                        </td>
                        <td>{{ $service->therapists_count }} terapis</td>
                        <td>
                            <div class="row-actions">
                                <a class="btn btn-outline" href="{{ route('admin.services.edit', $service) }}" aria-label="Ubah layanan {{ $service->name }}">Ubah</a>
                                <form method="POST" action="{{ route('admin.services.destroy', $service) }}"
                                      onsubmit="return confirm(@js('Hapus layanan ' . $service->name . '? Tindakan ini tidak bisa dibatalkan.'))">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline" aria-label="Hapus layanan {{ $service->name }}">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6">Belum ada layanan di katalog.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection