<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Berkas Terapis - Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-900 font-sans">
    <div class="max-w-7xl mx-auto p-6">
        <h1 class="text-2xl font-bold mb-6 text-blue-900">Daftar Pending Verifikasi Terapis</h1>

        @if(session('success'))
            <div class="mb-4 p-4 bg-blue-100 border border-blue-500 text-blue-800 rounded">
                {{ session('success') }}
            </div>
        @endif

        <div class="bg-white border border-slate-300 rounded shadow-sm overflow-hidden">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-blue-600 text-white">
                        <th class="p-3 border-b border-blue-700">No</th>
                        <th class="p-3 border-b border-blue-700">Nama Terapis</th>
                        <th class="p-3 border-b border-blue-700">Email</th>
                        <th class="p-3 border-b border-blue-700">Status</th>
                        <th class="p-3 border-b border-blue-700">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($therapists as $index => $therapist)
                        <tr class="border-b border-slate-200 hover:bg-slate-50">
                            <td class="p-3">{{ $index + 1 }}</td>
                            <td class="p-3 font-medium">{{ $therapist->user->name ?? 'Tidak ada nama' }}</td>
                            <td class="p-3">{{ $therapist->user->email ?? '-' }}</td>
                            <td class="p-3">
                                <span class="px-2 py-1 bg-amber-100 text-amber-800 text-sm font-semibold rounded">
                                    {{ $therapist->status }}
                                </span>
                            </td>
                            <td class="p-3">
                                <a href="{{ route('admin.therapists.show', $therapist->id) }}" 
                                   class="px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded border border-blue-800">
                                    Periksa Berkas
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="p-6 text-center text-slate-500">
                                Tidak ada terapis yang menunggu verifikasi saat ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>