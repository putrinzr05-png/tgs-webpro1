<?php
$activePage = 'beranda';
$pageTitle = 'Beranda';
require __DIR__ . '/includes/header.php';
?>
<section class="hero">
    <div class="container hero-content">
        <div>
            <p class="eyebrow">Selamat datang di Pustaka</p>
            <h1>Temukan cerita, perluas wawasan.</h1>
            <p class="hero-copy">Jelajahi pilihan bacaan untuk menemani hari dan menemukan inspirasi baru. Mulai petualangan membacamu di sini.</p>
            <div class="hero-actions">
                <a class="button button-large" href="koleksi.php">Jelajahi Koleksi <span aria-hidden="true">&rarr;</span></a>
                <a class="button button-large button-outline" href="pengumuman.php">Lihat Pengumuman</a>
            </div>
        </div>
        <div class="book-art" aria-label="Ilustrasi buku Pustaka">
            <div class="book-stack" aria-hidden="true">
                <div class="book book-back">
                    <span class="book-label">Catatan perjalanan</span>
                    <span class="book-title">Jauh<br>ke Dalam</span>
                    <span class="book-detail">Sebuah kisah</span>
                </div>
                <div class="book book-front">
                    <span class="book-label">Ruang untuk bertumbuh</span>
                    <span class="book-title">Seni<br>Membaca</span>
                    <span class="book-detail">Pustaka pilihan</span>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-heading">
            <div>
                <p class="eyebrow">Pilihan untukmu</p>
                <h2>Jelajahi koleksi buku</h2>
                <p>Beberapa bacaan pilihan untuk memulai perjalananmu.</p>
            </div>
            <a class="text-link" href="koleksi.php">Lihat semua buku &rarr;</a>
        </div>
        <div class="book-grid">
            <article class="book-card">
                <div class="book-cover cover-sage"><span>Pengembangan diri</span><strong>Filosofi<br>Terpuji</strong></div>
                <div class="book-info"><h3>Filosofi Teras</h3><p>Henry Manampiring</p><span class="tag">Pengembangan diri</span></div>
            </article>
            <article class="book-card">
                <div class="book-cover cover-rust"><span>Fiksi</span><strong>Laut<br>Bercerita</strong></div>
                <div class="book-info"><h3>Laut Bercerita</h3><p>Leila S. Chudori</p><span class="tag">Novel</span></div>
            </article>
            <article class="book-card">
                <div class="book-cover cover-blue"><span>Inspirasi</span><strong>Atomic<br>Habits</strong></div>
                <div class="book-info"><h3>Atomic Habits</h3><p>James Clear</p><span class="tag">Kebiasaan</span></div>
            </article>
        </div>
    </div>
</section>

<section class="section section-soft">
    <div class="container">
        <div class="section-heading">
            <div>
                <p class="eyebrow">Info terbaru</p>
                <h2>Pengumuman</h2>
                <p>Informasi singkat seputar layanan Pustaka.</p>
            </div>
            <a class="text-link" href="pengumuman.php">Semua pengumuman &rarr;</a>
        </div>
        <article class="announcement-card">
            <time class="announcement-date" datetime="2026-12-04">4 Desember 2026</time>
            <div><h3>Selamat datang di Pustaka</h3><p>Halaman informasi dan koleksi buku Pustaka kini dapat dijelajahi secara online.</p></div>
            <span class="tag">Informasi</span>
        </article>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
