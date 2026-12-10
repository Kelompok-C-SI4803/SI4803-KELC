@extends('layouts.app')

@section('title', 'Panduan UI')

@section('content')
    <div class="page-head">
        <div>
            <h1>Panduan UI PijatNetra</h1>
            <p class="page-sub">Contoh semua komponen standar di <code>public/css/app.css</code>. Salin markup dari halaman ini, jangan bikin gaya sendiri.</p>
        </div>
        <a class="btn btn-secondary btn-sm" href="{{ route('home') }}">Kembali ke Beranda</a>
    </div>

    <div class="alert alert-status" role="note">
        <div>
            <strong>Aturan:</strong> tanpa <code>&lt;style&gt;</code>, tanpa <code>style=&quot;...&quot;</code>, tanpa warna hex baru.
            Kalau butuh komponen yang belum ada di sini, tambahkan ke bagian <em>Komponen standar</em> di <code>app.css</code> lewat PR tersendiri, jangan di CSS halaman.
        </div>
    </div>

    {{-- Judul halaman --}}
    <h2 class="section-title">1. Judul halaman</h2>
    <div class="card">
        <div class="page-head">
            <div>
                <h1>Pesanan Saya</h1>
                <p class="page-sub">Status pesanan Anda, dari menunggu persetujuan sampai selesai.</p>
            </div>
            <a class="btn btn-primary btn-sm" href="#">Pesan Terapis</a>
        </div>
        <p class="form-hint">Setiap halaman diawali <code>.page-head</code> berisi satu <code>&lt;h1&gt;</code> dan <code>.page-sub</code>. Halaman formulir/detail satu kolom dibungkus <code>.page-narrow</code>.</p>
    </div>

    {{-- Tombol --}}
    <h2 class="section-title">2. Tombol</h2>
    <div class="card">
        <div class="card-actions">
            <button type="button" class="btn btn-primary">Simpan</button>
            <button type="button" class="btn btn-secondary">Batal</button>
            <button type="button" class="btn btn-danger">Batalkan Pesanan</button>
            <button type="button" class="btn btn-primary btn-sm">Kecil</button>
        </div>
        <p class="form-hint">Satu aksi utama (<code>.btn-primary</code>) per kelompok. Aksi berbahaya pakai <code>.btn-danger</code>.</p>
    </div>

    {{-- Kartu + kv + badge + steps --}}
    <h2 class="section-title">3. Kartu pesanan (card, kv, badge, steps)</h2>
    <section class="card" aria-labelledby="contoh-pesanan">
        <div class="card-head">
            <div>
                <h3 class="card-title" id="contoh-pesanan"><a href="#">Pesanan ORD-20261210-F69TBV</a></h3>
                <p class="card-sub">Dibuat 10 Des 2026, 14.15 WIB</p>
            </div>
            <span class="badge badge-info">Dikonfirmasi</span>
        </div>

        <ol class="steps" aria-label="Tahapan pesanan">
            <li class="done">Menunggu persetujuan</li>
            <li class="done">Dikonfirmasi</li>
            <li aria-current="step">Terapis tiba</li>
            <li>Berlangsung</li>
            <li>Selesai</li>
        </ol>

        <dl class="kv">
            <dt>Terapis</dt><dd>Terapis Ahmad Hidayat</dd>
            <dt>Layanan</dt><dd>Pijat Tradisional Kebugaran (60 menit)</dd>
            <dt>Jadwal</dt><dd>10/12/2026, 14.15 WIB</dd>
            <dt>Total</dt><dd>Rp 140.000</dd>
        </dl>

        <div class="card-actions">
            <a class="btn btn-primary btn-sm" href="#">Lihat detail pesanan</a>
            <button type="button" class="btn btn-danger btn-sm">Batalkan</button>
        </div>
    </section>

    <section class="card" aria-labelledby="contoh-batal">
        <div class="card-head">
            <h3 class="card-title" id="contoh-batal">Pesanan ORD-20261210-BNZKBV</h3>
            <span class="badge badge-danger">Dibatalkan</span>
        </div>
        <ol class="steps" aria-label="Tahapan pesanan">
            <li class="done">Menunggu persetujuan</li>
            <li class="ended" aria-current="step">Dibatalkan oleh Anda</li>
        </ol>
    </section>

    <div class="card">
        <p class="form-hint">Semua varian badge:</p>
        <div class="card-actions">
            <span class="badge badge-neutral">Menunggu</span>
            <span class="badge badge-info">Dikonfirmasi</span>
            <span class="badge badge-success">Selesai</span>
            <span class="badge badge-warning">Menunggu pelunasan</span>
            <span class="badge badge-danger">Ditolak</span>
        </div>
    </div>

    {{-- Tabs --}}
    <h2 class="section-title">4. Tab / filter</h2>
    <nav class="tabs" aria-label="Contoh filter pesanan">
        <a href="#" aria-current="page">Hari ini</a>
        <a href="#">Besok</a>
        <a href="#">Belum disetujui</a>
        <a href="#">Ditolak</a>
    </nav>

    {{-- Stats --}}
    <h2 class="section-title">5. Ringkasan angka</h2>
    <dl class="stats-grid">
        <div class="stat-card"><dt>Saldo saat ini</dt><dd>Rp 2.500.000</dd></div>
        <div class="stat-card"><dt>Pendapatan bulan ini</dt><dd>Rp 0</dd><span class="stat-note">Dari 0 pesanan selesai</span></div>
        <div class="stat-card"><dt>Poin reward</dt><dd>100</dd><a class="stat-link" href="#">Lihat riwayat</a></div>
    </dl>

    {{-- Tabel --}}
    <h2 class="section-title">6. Tabel</h2>
    <div class="table-card">
        <div class="table-scroll">
            <table class="data-table">
                <caption>Pesanan selesai bulan ini</caption>
                <thead>
                    <tr><th scope="col">Pesanan</th><th scope="col">Layanan</th><th scope="col">Status</th><th scope="col" class="num">Total</th></tr>
                </thead>
                <tbody>
                    <tr>
                        <th scope="row">ORD-20261210-BNZKBV<span class="sub">10/12/2026 14.23</span></th>
                        <td>Pijat Tradisional Kebugaran</td>
                        <td><span class="badge badge-warning">Menunggu pelunasan</span></td>
                        <td class="num">Rp 140.000</td>
                    </tr>
                    <tr>
                        <th scope="row">ORD-20261209-CMUCUW<span class="sub">09/12/2026 09.15</span></th>
                        <td>Pijat Refleksi Kaki</td>
                        <td><span class="badge badge-success">Lunas</span></td>
                        <td class="num">Rp 115.000</td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr><th scope="row" colspan="3">Total</th><td class="num">Rp 255.000</td></tr>
                </tfoot>
            </table>
        </div>
    </div>

    {{-- Form --}}
    <h2 class="section-title">7. Formulir</h2>
    <form class="card" action="#" onsubmit="return false;">
        <div class="form-group">
            <label class="form-label" for="contoh-nama">Nama lengkap</label>
            <input class="form-control" id="contoh-nama" type="text" value="Siti Rahmawati">
            <p class="form-hint">Sesuai KTP.</p>
        </div>
        <div class="form-group">
            <label class="form-label" for="contoh-telp">Nomor WhatsApp</label>
            <input class="form-control is-invalid" id="contoh-telp" type="tel" value="0812" aria-invalid="true" aria-describedby="contoh-telp-error">
            <p class="invalid-feedback" id="contoh-telp-error">Nomor WhatsApp minimal 10 digit.</p>
        </div>

        <fieldset class="form-fieldset">
            <legend>Senin</legend>
            <div class="form-group">
                <label class="check-row"><input type="checkbox"> Libur</label>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="contoh-mulai">Jam mulai</label>
                    <input class="form-control" id="contoh-mulai" type="time" value="08:00">
                </div>
                <div class="form-group">
                    <label class="form-label" for="contoh-selesai">Jam selesai</label>
                    <input class="form-control" id="contoh-selesai" type="time" value="17:00">
                </div>
            </div>
        </fieldset>

        <div class="form-row">
            <div class="form-group">
                <label class="form-label" for="contoh-wilayah">Wilayah</label>
                <select class="form-control" id="contoh-wilayah"><option>Semua wilayah</option><option>Bojongsoang</option></select>
            </div>
            <button type="button" class="btn btn-secondary">Terapkan filter</button>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Simpan perubahan</button>
            <a class="btn btn-secondary" href="#">Batal</a>
        </div>
    </form>

    {{-- Alert & empty --}}
    <h2 class="section-title">8. Pemberitahuan &amp; keadaan kosong</h2>
    <div class="alert alert-success" role="status"><div><strong>Sukses:</strong> Pesanan berhasil dibuat.</div></div>
    <div class="alert alert-status" role="status"><div><strong>Info:</strong> Terapis sedang dalam perjalanan.</div></div>
    <div class="alert alert-warning" role="status"><div><strong>Perhatian:</strong> Pelunasan jatuh tempo besok.</div></div>
    <div class="alert alert-danger" role="alert"><div><strong>Gagal:</strong> Slot sudah diambil pelanggan lain.</div></div>

    <div class="empty-state">
        <p>Belum ada pesanan. Pesan terapis pertama Anda sekarang.</p>
        <a class="btn btn-primary" href="#">Cari terapis</a>
    </div>
@endsection
