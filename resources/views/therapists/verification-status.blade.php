<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Status Verifikasi Terapis | PijatNetra</title>
    <style>
        body {
            margin: 0;
            padding: 2rem;
            background: #f8fafc;
            color: #090d16;
            font-family: Arial, sans-serif;
            line-height: 1.6;
        }

        main {
            max-width: 720px;
            margin: 3rem auto;
            padding: 2rem;
            background: #fff;
            border: 2px solid #cbd5e1;
            border-radius: 12px;
        }

        h1 {
            margin-top: 0;
            color: #1e3a8a;
        }

        .status {
            padding: 1rem;
            border: 2px solid #93c5fd;
            border-radius: 8px;
            background: #eff6ff;
        }

        .reason {
            padding: 1rem;
            border-left: 4px solid #b91c1c;
            background: #fef2f2;
        }

        a {
            color: #1d4ed8;
            font-weight: 700;
        }

        a:focus {
            outline: 3px solid #1d4ed8;
            outline-offset: 3px;
        }
    </style>
</head>
<body>
    <x-role-nav-bar />
    <main>
        <h1>Status Pendaftaran Terapis</h1>

        @if ($profile->status === 'rejected')
            <section class="status" aria-labelledby="status-title">
                <h2 id="status-title">Pendaftaran Ditolak</h2>
                <p>Admin belum dapat menyetujui pendaftaran Anda. Silakan tinjau alasan berikut.</p>
                <div class="reason">
                    <strong>Alasan penolakan:</strong>
                    <p>{{ $profile->rejection_reason ?: 'Admin belum memberikan alasan.' }}</p>
                </div>
            </section>
        @elseif ($profile->status === 'approved')
            <section class="status" aria-labelledby="status-title">
                <h2 id="status-title">Pendaftaran Disetujui</h2>
                <p>Akun terapis Anda telah diverifikasi dan fitur portal sudah dapat digunakan.</p>
            </section>
        @else
            <section class="status" aria-labelledby="status-title" role="status">
                <h2 id="status-title">Menunggu Verifikasi Admin</h2>
                <p>Pendaftaran dan dokumen Anda telah diterima. Fitur jadwal, tarif, dan wilayah layanan akan tersedia setelah admin menyetujui pendaftaran Anda.</p>
            </section>
        @endif

        <p><a href="{{ route('home') }}">Kembali ke beranda</a></p>
    </main>
</body>
</html>
