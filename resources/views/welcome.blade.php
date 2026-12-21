<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PijatNetra | Sistem Informasi Manajemen & Pemesanan Layanan Terapi Pijat Tunanetra</title>
    <meta name="description" content="Platform manajemen dan pemesanan layanan terapi pijat profesional oleh terapis tunanetra bersertifikasi. Aksesibel, transparan, dan inklusif.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/pages/welcome.css') }}">
</head>
<body>
    <a href="#main-content" class="skip-link">Lewati ke Konten Utama (Skip to Main Content)</a>

    <x-site-header />

    <main id="main-content" tabindex="-1">
        <div class="text-tools" role="group" aria-label="Ukuran teks">
            <span aria-hidden="true">Ukuran teks:</span>
            <button type="button" class="btn btn-secondary btn-sm" data-font="down" aria-label="Perkecil teks">A−</button>
            <button type="button" class="btn btn-secondary btn-sm" data-font="reset" aria-label="Ukuran teks normal">A</button>
            <button type="button" class="btn btn-secondary btn-sm" data-font="up" aria-label="Perbesar teks">A+</button>
        </div>

        <!-- Hero Section -->
        <section class="hero" aria-labelledby="hero-heading">
            <div class="hero-container">
                <div class="hero-content">
                    <div class="badge badge-info hero-tag">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                        Sistem Informasi Terverifikasi & Inklusif
                    </div>
                    <h1 id="hero-heading" class="hero-title">
                        Pemberdayaan Terapis Tunanetra dengan <span class="highlight">Layanan Terapi Terpercaya</span>
                    </h1>
                    <p class="hero-description">
                        Platform manajemen pemesanan terapi pijat yang dirancang ramah disabilitas (TalkBack/VoiceOver), menghubungkan pelanggan dengan terapis tunanetra bersertifikasi secara profesional, aman, dan berdaya guna.
                    </p>
                    <div class="hero-cta-group">
                        @auth
                            @if (Auth::user()->isCustomer())
                                <a class="btn btn-primary" href="{{ route('therapists.availability') }}">Cari Jadwal Terapis</a>
                            @else
                                <a class="btn btn-primary" href="{{ Auth::user()->homeUrl() }}">Buka Halaman Saya</a>
                            @endif
                        @else
                            <a class="btn btn-primary" href="{{ route('login') }}">Mulai Pesan Layanan</a>
                        @endauth
                        <a href="#alur" class="btn btn-secondary">Pelajari Alur Kerja</a>
                    </div>
                    <div class="hero-trust-bar">
                        <div class="trust-item">
                            <span class="trust-item-value">100%</span>
                            <span class="trust-item-label">Terapis Bersertifikasi</span>
                        </div>
                        <div class="trust-item">
                            <span class="trust-item-value">WCAG 2.1</span>
                            <span class="trust-item-label">Standar Aksesibilitas</span>
                        </div>
                        <div class="trust-item">
                            <span class="trust-item-value">Real-Time</span>
                            <span class="trust-item-label">Manajemen Slot Jadwal</span>
                        </div>
                    </div>
                </div>

                <!-- Hero Right: Interactive Dashboard Preview Card -->
                <div class="card" role="region" aria-label="Ringkasan Pilar Layanan">
                    <div class="card-head">
                        <h2 class="card-title">Pilar Utama Layanan</h2>
                        <span class="badge badge-info">Inklusif & Aman</span>
                    </div>
                    <ul class="preview-list">
                        <li class="preview-item">
                            <div class="preview-icon">01</div>
                            <div class="preview-text">
                                <h3>Aksesibilitas Tanpa Hambatan</h3>
                                <p>Kompatibel penuh dengan pembaca layar untuk kemandirian terapis dan pelanggan disabilitas.</p>
                            </div>
                        </li>
                        <li class="preview-item">
                            <div class="preview-icon">02</div>
                            <div class="preview-text">
                                <h3>Jadwal Anti-Bentrok</h3>
                                <p>Penguncian slot otomatis untuk memastikan janji temu berjalan tepat waktu.</p>
                            </div>
                        </li>
                        <li class="preview-item">
                            <div class="preview-icon">03</div>
                            <div class="preview-text">
                                <h3>Verifikasi Ketat & Transparan</h3>
                                <p>Validasi dokumen identitas dan sertifikat keahlian oleh admin platform secara ketat.</p>
                            </div>
                        </li>
                    </ul>
                </div>
            </div>
        </section>

        <!-- Core Pillars Section -->
        <section id="tentang" class="section section-white" aria-labelledby="features-heading">
            <div class="home-header">
                <span class="home-eyebrow">Nilai Tambah Platform</span>
                <h2 id="features-heading" class="home-title">Solusi Menyeluruh untuk Terapis & Pelanggan</h2>
                <p class="home-subtitle">Membangun ekosistem pekerjaan yang layak (SDG 8) dan mengurangi kesenjangan akses ekonomi (SDG 10).</p>
            </div>

            <div class="feature-grid">
                <div class="card feature-card">
                    <div class="feature-icon-box">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
                    </div>
                    <h3>Manajemen Slot & Wilayah</h3>
                    <p>Terapis dapat mengatur jam kerja mingguan, memblokir slot istirahat, serta menentukan area jangkauan dan tarif layanan secara fleksibel.</p>
                </div>

                <div class="card feature-card">
                    <div class="feature-icon-box">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
                    </div>
                    <h3>Keamanan & Audit Privasi</h3>
                    <p>Enkripsi data pribadi, catatan kesehatan terproteksi, autentikasi berbasis peran (RBAC), serta pencatatan audit log transaksi yang ketat.</p>
                </div>

                <div class="card feature-card">
                    <div class="feature-icon-box">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/></svg>
                    </div>
                    <h3>Bagi Hasil & Dompet Digital</h3>
                    <p>Perhitungan komisi otomatis yang transparan, penarikan saldo pendapatan langsung ke e-wallet, dan laporan keuangan terstruktur.</p>
                </div>
            </div>
        </section>

        <!-- Role Personas Section -->
        <section id="peran" class="section" aria-labelledby="roles-heading">
            <div class="home-header">
                <span class="home-eyebrow">Aktor & Peran</span>
                <h2 id="roles-heading" class="home-title">Sistem yang Dirancang Khusus untuk Tiga Peran</h2>
                <p class="home-subtitle">Setiap peran mendapatkan antarmuka yang disesuaikan dengan kebutuhan dan hak akses masing-masing.</p>
            </div>

            <div class="card role-box">
                <div class="role-tablist" role="tablist" aria-label="Pilihan Peran">
                    <button type="button" class="role-btn active" role="tab" aria-selected="true" aria-controls="role-customer" id="tab-customer">
                        1. Pelanggan (Customer)
                    </button>
                    <button type="button" class="role-btn" role="tab" aria-selected="false" aria-controls="role-therapist" id="tab-therapist">
                        2. Terapis Tunanetra
                    </button>
                    <button type="button" class="role-btn" role="tab" aria-selected="false" aria-controls="role-admin" id="tab-admin">
                        3. Admin Platform
                    </button>
                </div>

                <!-- Customer Pane -->
                <div class="role-content active" id="role-customer" role="tabpanel" aria-labelledby="tab-customer">
                    <div>
                        <h3 class="role-title">Kemudahan Mencari & Memesan Layanan Terapi</h3>
                        <p class="role-desc">Pelanggan dapat menemukan terapis terdekat yang sesuai dengan keluhan, memeriksa profil dan ulasan, serta melakukan pemesanan tanpa repot.</p>
                        <ul class="role-checklist">
                            <li>
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                                Filter pencarian berdasarkan lokasi, jenis terapi, rating, dan ketersediaan waktu.
                            </li>
                            <li>
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                                Informasi profil terapis yang transparan disertai sertifikasi resmi.
                            </li>
                            <li>
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                                Pembayaran aman dengan riwayat pemesanan yang jelas.
                            </li>
                        </ul>
                        <a href="{{ route('register') }}" class="btn btn-primary">
                            Daftar Akun Pelanggan
                        </a>
                    </div>
                    <div class="role-preview-box">
                        <div class="preview-box-header">PBI Terkait Pelanggan (Sprint 1)</div>
                        <ul class="pbi-list">
                            <li><strong>PBI 1:</strong> Manajemen Akun & Profil Pengguna</li>
                            <li><strong>PBI 6:</strong> Pencarian & Penyaringan Terapis</li>
                            <li><strong>PBI 7:</strong> Melihat Profil, Layanan, Tarif & Ulasan</li>
                            <li><strong>PBI 10:</strong> Pencarian Berdasarkan Wilayah & Jam Spesifik</li>
                        </ul>
                    </div>
                </div>

                <!-- Therapist Pane -->
                <div class="role-content" id="role-therapist" role="tabpanel" aria-labelledby="tab-therapist">
                    <div>
                        <h3 class="role-title">Kemandirian Bekerja Ramah Pembaca Layar</h3>
                        <p class="role-desc">Antarmuka terapis dioptimalkan agar dapat dioperasikan secara mandiri menggunakan teknologi bantu audio (TalkBack / VoiceOver).</p>
                        <ul class="role-checklist">
                            <li>
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                                Kontrol berlabel jelas dengan urutan fokus tabulator yang logis.
                            </li>
                            <li>
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                                Pengaturan jam operasional mandiri dan penguncian slot otomatis.
                            </li>
                            <li>
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                                Dompet pendapatan mandiri dengan penarikan berkala.
                            </li>
                        </ul>
                        <a href="{{ route('register', ['role' => 'therapist']) }}" class="btn btn-primary">
                            Daftar Sebagai Terapis Mitra
                        </a>
                    </div>
                    <div class="role-preview-box">
                        <div class="preview-box-header">PBI Terkait Terapis (Sprint 1)</div>
                        <ul class="pbi-list">
                            <li><strong>PBI 2:</strong> Pendaftaran Terapis & Dokumen Verifikasi</li>
                            <li><strong>PBI 8:</strong> Pengaturan Jam Kerja & Slot Waktu</li>
                            <li><strong>PBI 9:</strong> Pengaturan Area Wilayah Layanan & Tarif</li>
                            <li><strong>PBI 33:</strong> Enkripsi Data Pribadi & Keamanan Akun</li>
                        </ul>
                    </div>
                </div>

                <!-- Admin Pane -->
                <div class="role-content" id="role-admin" role="tabpanel" aria-labelledby="tab-admin">
                    <div>
                        <h3 class="role-title">Pengawasan & Pengendalian Kualitas Platform</h3>
                        <p class="role-desc">Admin bertindak sebagai penjamin mutu, memverifikasi sertifikat keahlian terapis, serta memantau kesehatan operasional sistem.</p>
                        <ul class="role-checklist">
                            <li>
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                                Verifikasi dan persetujuan/penolakan berkas pendaftaran mitra.
                            </li>
                            <li>
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                                Dasbor pemantauan komisi, katalog layanan, dan transaksi.
                            </li>
                            <li>
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                                Audit log lengkap untuk keamanan dan kepatuhan data.
                            </li>
                        </ul>
                        <button type="button" class="btn btn-secondary" onclick="openModal('Dasbor Admin', 'Dasbor pemantauan dan persetujuan verifikasi akan aktif pada Sprint 1 (PBI 3 & 5).')">
                            Pelajari Dasbor Admin
                        </button>
                    </div>
                    <div class="role-preview-box">
                        <div class="preview-box-header">PBI Terkait Admin (Sprint 1)</div>
                        <ul class="pbi-list">
                            <li><strong>PBI 3:</strong> Persetujuan/Penolakan Pendaftaran Terapis</li>
                            <li><strong>PBI 5:</strong> Dasbor Pemantauan, Katalog Layanan & Komisi</li>
                            <li><strong>PBI 33:</strong> Log Audit & Manajemen Akses Berbasis Peran</li>
                        </ul>
                    </div>
                </div>
            </div>
        </section>

        <!-- How It Works Section -->
        <section id="alur" class="section section-white" aria-labelledby="workflow-heading">
            <div class="home-header">
                <span class="home-eyebrow">Alur Kerja</span>
                <h2 id="workflow-heading" class="home-title">Bagaimana Layanan Berjalan</h2>
                <p class="home-subtitle">Alur sederhana dan terstruktur dari pencarian hingga sesi selesai.</p>
            </div>

            <div class="flow-grid">
                <div class="card">
                    <div class="step-number">1</div>
                    <h3 class="step-title">Pilih & Saring</h3>
                    <p class="step-desc">Pelanggan mencari terapis berdasarkan wilayah jangkauan, spesialisasi pijat, tarif, serta ulasan terverifikasi.</p>
                </div>
                <div class="card">
                    <div class="step-number">2</div>
                    <h3 class="step-title">Jadwalkan & Konfirmasi</h3>
                    <p class="step-desc">Tentukan tanggal dan jam dari slot ketersediaan terapis yang aktif tanpa risiko bentrok jadwal.</p>
                </div>
                <div class="card">
                    <div class="step-number">3</div>
                    <h3 class="step-title">Sesi & Konfirmasi</h3>
                    <p class="step-desc">Terapis hadir di lokasi, memulai sesi dengan verifikasi pelanggan, dan memberikan layanan profesional.</p>
                </div>
                <div class="card">
                    <div class="step-number">4</div>
                    <h3 class="step-title">Selesai & Ulasan</h3>
                    <p class="step-desc">Pembayaran otomatis tersalurkan ke saldo terapis secara transparan setelah sesi dinilai pelanggan.</p>
                </div>
            </div>
        </section>

        <!-- Accessibility Commitment Section -->
        <section id="aksesibilitas" class="section" aria-labelledby="accessibility-heading">
            <div class="accessibility-banner">
                <div>
                    <span class="home-eyebrow">Komitmen Aksesibilitas</span>
                    <h2 id="accessibility-heading" class="access-title">Inklusif dari Fondasi Desain</h2>
                    <p class="access-desc">
                        Aplikasi dibangun mengacu pada pedoman WCAG 2.1 AA dengan pengujian pembaca layar langsung. Kontras warna tinggi menggunakan palet Biru, Putih, dan Hitam untuk keterbacaan optimal tanpa efek visual yang mengaburkan fokus pembaca layar.
                    </p>
                </div>
                <div class="access-points">
                    <div class="access-point-item">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                        Navigasi keyboard lengkap tanpa mouse
                    </div>
                    <div class="access-point-item">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                        Label ARIA lengkap di setiap elemen kontrol
                    </div>
                    <div class="access-point-item">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                        Ukuran teks dinamis & rasio kontras tinggi
                    </div>
                </div>
            </div>
        </section>

        <!-- FAQ Section -->
        <section id="faq" class="section section-white" aria-labelledby="faq-heading">
            <div class="home-header">
                <span class="home-eyebrow">Pertanyaan Umum</span>
                <h2 id="faq-heading" class="home-title">Pertanyaan Seputar Platform</h2>
                <p class="home-subtitle">Jawaban cepat mengenai sistem pemesanan dan kemitraan terapis tunanetra.</p>
            </div>

            <div class="faq-container">
                <div class="card faq-item">
                    <button type="button" class="faq-question" aria-expanded="false">
                        <span>Bagaimana cara terapis tunanetra menggunakan aplikasi ini?</span>
                        <span class="faq-icon" aria-hidden="true">+</span>
                    </button>
                    <div class="faq-answer">
                        Aplikasi dirancang secara khusus agar kompatibel penuh dengan aplikasi pembaca layar bawaan smartphone (seperti Google TalkBack pada Android dan Apple VoiceOver pada iOS). Setiap tombol, formulir, dan indikator status dilengkapi label teks deskriptif dan struktur urutan fokus yang logis.
                    </div>
                </div>

                <div class="card faq-item">
                    <button type="button" class="faq-question" aria-expanded="false">
                        <span>Bagaimana sistem menjamin keamanan dan verifikasi terapis?</span>
                        <span class="faq-icon" aria-hidden="true">+</span>
                    </button>
                    <div class="faq-answer">
                        Setiap terapis wajib mengunggah identitas diri serta sertifikat keahlian terapi pijat yang valid. Pendaftaran akan ditinjau dan diverifikasi secara manual oleh admin platform sebelum akun terapis dapat menerima pesanan dari pelanggan.
                    </div>
                </div>

                <div class="card faq-item">
                    <button type="button" class="faq-question" aria-expanded="false">
                        <span>Apakah pelanggan dapat membatalkan atau mengubah jadwal pesanan?</span>
                        <span class="faq-icon" aria-hidden="true">+</span>
                    </button>
                    <div class="faq-answer">
                        Pelanggan dapat melakukan pembatalan atau penjadwalan ulang sesuai kebijakan platform (maksimal H-2 sebelum waktu kegiatan) untuk melindungi hak pelanggan dan menjaga kepastian kompensasi bagi terapis jika pembatalan terjadi mendadak.
                    </div>
                </div>
            </div>
        </section>
    </main>

    <x-site-footer />

    <!-- Interactive Notice Modal -->
    <dialog class="card info-dialog" id="info-modal" aria-labelledby="modal-title-elem">
        <div class="card-head">
            <h2 class="card-title" id="modal-title-elem">Informasi Sistem</h2>
        </div>
        <p id="modal-body-elem"></p>
        <form method="dialog" class="card-actions">
            <button type="submit" class="btn btn-primary">Tutup</button>
        </form>
    </dialog>

    <!-- Client-side script for interaction & accessibility -->
    <script>
        // Role Tabs Switching
        const roleButtons = document.querySelectorAll('.role-btn');
        const rolePanes = document.querySelectorAll('.role-content');

        roleButtons.forEach(button => {
            button.addEventListener('click', () => {
                const targetId = button.getAttribute('aria-controls');

                roleButtons.forEach(btn => {
                    btn.classList.remove('active');
                    btn.setAttribute('aria-selected', 'false');
                });
                rolePanes.forEach(pane => {
                    pane.classList.remove('active');
                });

                button.classList.add('active');
                button.setAttribute('aria-selected', 'true');
                const targetPane = document.getElementById(targetId);
                if (targetPane) {
                    targetPane.classList.add('active');
                }
            });
        });

        // FAQ Accordion
        const faqQuestions = document.querySelectorAll('.faq-question');
        faqQuestions.forEach(btn => {
            btn.addEventListener('click', () => {
                const parent = btn.parentElement;
                const isOpen = parent.classList.contains('open');

                document.querySelectorAll('.faq-item').forEach(item => {
                    item.classList.remove('open');
                    const qBtn = item.querySelector('.faq-question');
                    if (qBtn) qBtn.setAttribute('aria-expanded', 'false');
                    const icon = item.querySelector('.faq-icon');
                    if (icon) icon.textContent = '+';
                });

                if (!isOpen) {
                    parent.classList.add('open');
                    btn.setAttribute('aria-expanded', 'true');
                    const icon = btn.querySelector('.faq-icon');
                    if (icon) icon.textContent = '−';
                }
            });
        });

        // Ukuran teks (tersimpan, sama dengan halaman cari terapis)
        (function () {
            const KEY = 'pijatnetra-font';
            let size = 100;
            try { size = parseInt(localStorage.getItem(KEY) || '100', 10) || 100; } catch (e) {}
            function apply(value) {
                size = Math.min(150, Math.max(90, value));
                document.documentElement.style.fontSize = size + '%';
                try { localStorage.setItem(KEY, String(size)); } catch (e) {}
            }
            apply(size);
            document.querySelectorAll('[data-font]').forEach(button => {
                button.addEventListener('click', () => {
                    const action = button.dataset.font;
                    apply(action === 'up' ? size + 10 : action === 'down' ? size - 10 : 100);
                });
            });
        })();

        // Modal Helper (<dialog> menangani fokus dan tombol Escape)
        function openModal(title, message) {
            document.getElementById('modal-title-elem').textContent = title;
            document.getElementById('modal-body-elem').textContent = message;
            document.getElementById('info-modal').showModal();
        }
    </script>
</body>
</html>