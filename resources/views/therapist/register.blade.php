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

        .field-error {
            min-height: 1.25em;
            color: var(--color-danger);
            font-size: 0.9rem;
            font-weight: 700;
        }

        [aria-invalid="true"] {
            border-color: var(--color-danger);
        }

        .form-summary:empty {
            display: none;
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

            <div class="alert form-summary" id="form-summary" role="alert" aria-live="assertive" tabindex="-1"></div>

            <form id="therapist-registration-form" method="POST" action="{{ route('therapist.register.store') }}" enctype="multipart/form-data" novalidate>
                @csrf

                <div class="form-grid">
                    <div class="field">
                        <label for="name">Nama lengkap</label>
                        <input id="name" name="name" type="text" value="{{ old('name') }}" required aria-required="true" maxlength="255" aria-describedby="name-error">
                        <span class="field-error" id="name-error" aria-live="polite">@error('name'){{ $message }}@enderror</span>
                    </div>

                    <div class="field">
                        <label for="email">Email</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" required aria-required="true" maxlength="255" aria-describedby="email-error">
                        <span class="field-error" id="email-error" aria-live="polite">@error('email'){{ $message }}@enderror</span>
                    </div>

                    <div class="field">
                        <label for="phone">Nomor telepon</label>
                        <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" required aria-required="true" maxlength="20" pattern="[0-9+() -]+" aria-describedby="phone-error">
                        <span class="field-error" id="phone-error" aria-live="polite">@error('phone'){{ $message }}@enderror</span>
                    </div>

                    <div class="field">
                        <label for="nik">NIK</label>
                        <input id="nik" name="nik" type="text" inputmode="numeric" value="{{ old('nik') }}" maxlength="16" minlength="16" pattern="[0-9]{16}" required aria-required="true" aria-describedby="nik-error">
                        <span class="field-error" id="nik-error" aria-live="polite">@error('nik'){{ $message }}@enderror</span>
                    </div>

                    <div class="field">
                        <label for="years_of_experience">Pengalaman kerja (tahun)</label>
                        <input id="years_of_experience" name="years_of_experience" type="number" min="0" max="60" step="1" value="{{ old('years_of_experience', 0) }}" required aria-required="true" aria-describedby="years_of_experience-error">
                        <span class="field-error" id="years_of_experience-error" aria-live="polite">@error('years_of_experience'){{ $message }}@enderror</span>
                    </div>

                    <div class="field">
                        <label for="password">Password</label>
                        <input id="password" name="password" type="password" minlength="8" required aria-required="true" aria-describedby="password-error">
                        <span class="field-error" id="password-error" aria-live="polite">@error('password'){{ $message }}@enderror</span>
                    </div>

                    <div class="field">
                        <label for="password_confirmation">Konfirmasi password</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" required aria-required="true" aria-describedby="password_confirmation-error">
                        <span class="field-error" id="password_confirmation-error" aria-live="polite">@error('password_confirmation'){{ $message }}@enderror</span>
                    </div>

                    <div class="field full">
                        <label for="bio">Profil singkat & keterampilan</label>
                        <textarea id="bio" name="bio" minlength="20" maxlength="2000" required aria-required="true" aria-describedby="bio-hint bio-error">{{ old('bio') }}</textarea>
                        <span class="hint" id="bio-hint">Minimal 20 karakter. Jelaskan pengalaman, keahlian, dan fokus pelayanan Anda.</span>
                        <span class="field-error" id="bio-error" aria-live="polite">@error('bio'){{ $message }}@enderror</span>
                    </div>

                    <div class="field full upload-box">
                        <label for="document_ktp">Upload KTP / Identitas</label>
                        <input id="document_ktp" name="document_ktp" type="file" accept=".pdf,.jpg,.jpeg,.png" required aria-required="true" aria-describedby="document_ktp-hint document_ktp-error">
                        <span class="hint" id="document_ktp-hint">Format yang didukung: PDF, JPG, JPEG, PNG. Maksimal 5MB.</span>
                        <span class="field-error" id="document_ktp-error" aria-live="polite">@error('document_ktp'){{ $message }}@enderror</span>
                    </div>

                    <div class="field full upload-box">
                        <label for="document_certificate">Upload Sertifikat Keahlian</label>
                        <input id="document_certificate" name="document_certificate" type="file" accept=".pdf,.jpg,.jpeg,.png" required aria-required="true" aria-describedby="document_certificate-hint document_certificate-error">
                        <span class="hint" id="document_certificate-hint">Format yang didukung: PDF, JPG, JPEG, PNG. Maksimal 5MB.</span>
                        <span class="field-error" id="document_certificate-error" aria-live="polite">@error('document_certificate'){{ $message }}@enderror</span>
                    </div>
                </div>

                <div class="actions">
                    <button class="btn" type="submit">Kirim Pendaftaran</button>
                    <a class="btn secondary" href="{{ url('/') }}">Kembali ke Beranda</a>
                </div>
            </form>
        </section>
    </main>
    <script>
        const form = document.getElementById('therapist-registration-form');
        const summary = document.getElementById('form-summary');
        const fields = [...form.querySelectorAll('input:not([type="hidden"]), textarea')];
        const allowedExtensions = ['pdf', 'jpg', 'jpeg', 'png'];

        function validationMessage(field) {
            if (field.validity.valueMissing) {
                return 'Kolom ini wajib diisi.';
            }

            if (field.name === 'email' && field.validity.typeMismatch) {
                return 'Masukkan alamat email yang valid.';
            }

            if (field.name === 'phone' && field.validity.patternMismatch) {
                return 'Nomor telepon hanya boleh berisi angka, spasi, tanda +, tanda kurung, atau tanda hubung.';
            }

            if (field.name === 'nik' && field.validity.patternMismatch) {
                return 'NIK harus terdiri dari tepat 16 angka.';
            }

            if (field.validity.tooShort) {
                return field.name === 'bio'
                    ? 'Profil singkat harus terdiri dari minimal 20 karakter.'
                    : 'Password harus terdiri dari minimal 8 karakter.';
            }

            if (field.validity.tooLong) {
                return 'Teks melebihi batas karakter yang diperbolehkan.';
            }

            if (field.validity.rangeUnderflow || field.validity.rangeOverflow || field.validity.stepMismatch) {
                return 'Pengalaman harus berupa bilangan bulat antara 0 dan 60 tahun.';
            }

            if (field.name === 'password_confirmation' && field.value !== document.getElementById('password').value) {
                return 'Konfirmasi password harus sama dengan password.';
            }

            if (field.type === 'file' && field.files.length > 0) {
                const file = field.files[0];
                const extension = file.name.split('.').pop().toLowerCase();

                if (!allowedExtensions.includes(extension)) {
                    return 'Pilih file berformat PDF, JPG, JPEG, atau PNG.';
                }

                if (file.size > 5 * 1024 * 1024) {
                    return 'Ukuran file maksimal 5MB.';
                }
            }

            return '';
        }

        function validateField(field) {
            const error = validationMessage(field);
            const errorElement = document.getElementById(`${field.name}-error`);

            field.setAttribute('aria-invalid', error ? 'true' : 'false');
            errorElement.textContent = error;

            return !error;
        }

        fields.forEach((field) => {
            field.addEventListener('input', () => {
                validateField(field);
                if (field.name === 'password') {
                    validateField(document.getElementById('password_confirmation'));
                }
            });
            field.addEventListener('change', () => validateField(field));
            field.addEventListener('blur', () => validateField(field));
        });

        form.addEventListener('submit', (event) => {
            const invalidFields = fields.filter((field) => !validateField(field));

            if (invalidFields.length > 0) {
                event.preventDefault();
                summary.textContent = `Masih ada ${invalidFields.length} kolom yang perlu diperbaiki. Periksa pesan di bawah setiap kolom.`;
                summary.focus();
                invalidFields[0].focus();
            }
        });
    </script>
</body>
</html>
