<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pendaftaran Terapis | PijatNetra</title>
    <style>
        :root {
            --color-black: #090d16;
            --color-blue-primary: #1d4ed8;
            --color-blue-dark: #1e3a8a;
            --color-white: #ffffff;
            --color-off-white: #f8fafc;
            --color-border: #dbeafe;
            --color-text: #1f2937;
            --color-muted: #475569;
            --color-success: #166534;
            --color-danger: #b91c1c;
        }

        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: var(--color-off-white);
            color: var(--color-text);
        }

        .container {
            max-width: 960px;
            margin: 48px auto;
            padding: 0 20px;
        }

        .card {
            background: var(--color-white);
            border: 2px solid var(--color-border);
            border-radius: 14px;
            padding: 28px;
        }

        h1 {
            margin-top: 0;
            font-size: 2rem;
            color: var(--color-black);
        }

        .subtitle {
            margin-bottom: 24px;
            color: var(--color-muted);
            line-height: 1.6;
        }

        .alert {
            padding: 14px 16px;
            border: 2px solid var(--color-border);
            border-radius: 8px;
            margin-bottom: 22px;
            font-weight: 600;
        }

        .alert-success {
            background: #ecfdf5;
            border-color: #86efac;
            color: var(--color-success);
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }

        .field {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .field.full {
            grid-column: 1 / -1;
        }

        label {
            font-weight: 700;
        }

        input, textarea {
            width: 100%;
            border: 2px solid #cbd5e1;
            border-radius: 8px;
            padding: 12px 14px;
            font-size: 1rem;
            background: var(--color-white);
        }

        textarea {
            min-height: 130px;
            resize: vertical;
        }

        input:focus, textarea:focus {
            outline: 3px solid #bfdbfe;
            border-color: var(--color-blue-primary);
        }

        .hint {
            color: var(--color-muted);
            font-size: 0.9rem;
        }

        .upload-box {
            border: 2px dashed #93c5fd;
            border-radius: 10px;
            padding: 16px;
            background: #eff6ff;
        }

        .actions {
            display: flex;
            gap: 12px;
            margin-top: 28px;
            flex-wrap: wrap;
        }

        .btn {
            border: 2px solid var(--color-blue-primary);
            border-radius: 8px;
            padding: 12px 18px;
            background: var(--color-blue-primary);
            color: var(--color-white);
            font-size: 1rem;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
        }

        .btn.secondary {
            background: var(--color-white);
            color: var(--color-blue-primary);
        }

        .error-list {
            list-style: none;
            padding: 0;
            margin: 0 0 18px;
            display: grid;
            gap: 8px;
        }

        .error-list li {
            background: #fef2f2;
            border: 2px solid #fecaca;
            color: var(--color-danger);
            border-radius: 8px;
            padding: 8px 10px;
            font-weight: 600;
        }

        @media (max-width: 640px) {
            .card { padding: 20px; }
            h1 { font-size: 1.6rem; }
        }
    </style>
</head>
<body>
    <main class="container">
        <section class="card" aria-labelledby="title">
            <h1 id="title">Daftar Sebagai Terapis</h1>
            <p class="subtitle">Lengkapi data diri dan unggah dokumen verifikasi agar akun Anda dapat diverifikasi oleh admin platform.</p>

            @if (session('success'))
                <div class="alert alert-success" role="status">
                    {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <ul class="error-list" aria-live="polite">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            @endif

            <form method="POST" action="{{ route('therapist.register.store') }}" enctype="multipart/form-data" novalidate>
                @csrf

                <div class="form-grid">
                    <div class="field">
                        <label for="name">Nama lengkap</label>
                        <input id="name" name="name" type="text" value="{{ old('name') }}" required aria-required="true">
                    </div>

                    <div class="field">
                        <label for="email">Email</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" required aria-required="true">
                    </div>

                    <div class="field">
                        <label for="phone">Nomor telepon</label>
                        <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" required aria-required="true">
                    </div>

                    <div class="field">
                        <label for="nik">NIK</label>
                        <input id="nik" name="nik" type="text" inputmode="numeric" value="{{ old('nik') }}" maxlength="16" required aria-required="true">
                    </div>

                    <div class="field">
                        <label for="years_of_experience">Pengalaman kerja (tahun)</label>
                        <input id="years_of_experience" name="years_of_experience" type="number" min="0" max="60" value="{{ old('years_of_experience', 0) }}" required aria-required="true">
                    </div>

                    <div class="field">
                        <label for="password">Password</label>
                        <input id="password" name="password" type="password" required aria-required="true">
                    </div>

                    <div class="field">
                        <label for="password_confirmation">Konfirmasi password</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" required aria-required="true">
                    </div>

                    <div class="field full">
                        <label for="bio">Profil singkat & keterampilan</label>
                        <textarea id="bio" name="bio" required aria-required="true">{{ old('bio') }}</textarea>
                        <span class="hint">Minimal 20 karakter. Jelaskan pengalaman, keahlian, dan fokus pelayanan Anda.</span>
                    </div>

                    <div class="field full upload-box">
                        <label for="document_ktp">Upload KTP / Identitas</label>
                        <input id="document_ktp" name="document_ktp" type="file" accept=".pdf,.jpg,.jpeg,.png" required aria-required="true">
                        <span class="hint">Format yang didukung: PDF, JPG, JPEG, PNG. Maksimal 5MB.</span>
                    </div>

                    <div class="field full upload-box">
                        <label for="document_certificate">Upload Sertifikat Keahlian</label>
                        <input id="document_certificate" name="document_certificate" type="file" accept=".pdf,.jpg,.jpeg,.png" required aria-required="true">
                        <span class="hint">Format yang didukung: PDF, JPG, JPEG, PNG. Maksimal 5MB.</span>
                    </div>
                </div>

                <div class="actions">
                    <button class="btn" type="submit">Kirim Pendaftaran</button>
                    <a class="btn secondary" href="{{ url('/') }}">Kembali ke Beranda</a>
                </div>
            </form>
        </section>
    </main>
</body>
</html>
