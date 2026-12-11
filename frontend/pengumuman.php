<?php
$activePage = 'pengumuman';
$pageTitle = 'Pengumuman';
require __DIR__ . '/includes/header.php';
?>
<section class="page-intro">
    <div class="container page-heading">
        <p class="eyebrow">Kabar dari Pustaka</p>
        <h1>Pengumuman</h1>
        <p>Informasi dan kabar terbaru untuk pengunjung Pustaka.</p>
    </div>
</section>
<section class="content-section">
    <div class="container announcement-list">
        <article class="announcement-card">
            <time class="announcement-date" datetime="2026-12-04">4 Desember 2026</time>
            <div><h2>Selamat datang di Pustaka</h2><p>Halaman informasi dan koleksi buku Pustaka kini dapat dijelajahi secara online.</p></div>
            <span class="tag">Informasi</span>
        </article>
        <article class="announcement-card">
            <time class="announcement-date" datetime="2026-11-28">28 November 2026</time>
            <div><h2>Koleksi bacaan pilihan</h2><p>Jelajahi halaman koleksi untuk melihat contoh buku dari beragam kategori.</p></div>
            <span class="tag">Koleksi</span>
        </article>
        <article class="announcement-card">
            <time class="announcement-date" datetime="2026-11-20">20 November 2026</time>
            <div><h2>Fitur peminjaman buku</h2><p>Untuk mengakses layanan peminjaman buku, silakan masuk menggunakan akun Anda.</p></div>
            <a class="text-link" href="../login.php">Masuk &rarr;</a>
        </article>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
