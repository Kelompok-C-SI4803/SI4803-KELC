<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pencarian Jadwal Terapis</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 p-6">
    <div class="max-w-6xl mx-auto bg-white p-6 rounded-lg shadow-md">
        <h1 class="text-2xl font-bold mb-6 text-gray-800">Pencarian Jadwal Terapis</h1>

        <!-- Form Filter / Pencarian berdasarkan Hari -->
        <form method="GET" action="{{ route('schedules.search') }}" class="mb-6 grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Pilih Hari:</label>
                <select name="day_of_week" class="w-full border-gray-300 rounded-md shadow-sm border p-2">
                    <option value="">-- Semua Hari --</option>
                    <option value="0" {{ isset($day) && $day === '0' ? 'selected' : '' }}>Minggu</option>
                    <option value="1" {{ isset($day) && $day === '1' ? 'selected' : '' }}>Senin</option>
                    <option value="2" {{ isset($day) && $day === '2' ? 'selected' : '' }}>Selasa</option>
                    <option value="3" {{ isset($day) && $day === '3' ? 'selected' : '' }}>Rabu</option>
                    <option value="4" {{ isset($day) && $day === '4' ? 'selected' : '' }}>Kamis</option>
                    <option value="5" {{ isset($day) && $day === '5' ? 'selected' : '' }}>Jumat</option>
                    <option value="6" {{ isset($day) && $day === '6' ? 'selected' : '' }}>Sabtu</option>
                </select>
            </div>
            <div class="flex items-end">
                <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700 transition">Cari Jadwal</button>
            </div>
        </form>

        <!-- Tabel Hasil Pencarian -->
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 border">
                <thead class="bg-blue-600 text-white">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">No</th>
                        <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Nama Terapis</th>
                        <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Hari</th>
                        <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Jam Kerja</th>
                        <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Status Libur</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @php
                        $namaHari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
                    @endphp
                    @forelse($schedules as $index => $schedule)
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $index + 1 }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                {{ $schedule->therapistProfile->user->name ?? 'Terapis' }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                {{ $namaHari[$schedule->day_of_week] ?? 'Tidak diketahui' }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                {{ $schedule->start_time }} - {{ $schedule->end_time }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                @if($schedule->is_day_off)
                                    <span class="bg-red-100 text-red-800 text-xs px-2 py-1 rounded">Libur</span>
                                @else
                                    <span class="bg-green-100 text-green-800 text-xs px-2 py-1 rounded">Aktif</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-4 text-center text-sm text-gray-500">Tidak ada jadwal terapis yang ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>