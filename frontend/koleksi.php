<?php
$activePage = 'koleksi';
$pageTitle = 'Koleksi Buku';
require_once __DIR__ . '/../koneksi.php';

$books = [];
$collectionError = false;
$result = mysqli_query(
    $koneksi,
    'SELECT judul, jenis, pengarang, penerbit, `tahun terbit` AS tahun
     FROM buku
     ORDER BY id DESC'
);
if ($result === false) {
    error_log('Gagal memuat koleksi buku frontend: ' . mysqli_error($koneksi));
    $collectionError = true;
} else {
    while ($book = mysqli_fetch_assoc($result)) {
        $books[] = $book;
    }
    mysqli_free_result($result);
}

$coverStyles = ['cover-sage', 'cover-rust', 'cover-blue', 'cover-gold', 'cover-plum', 'cover-teal'];
require __DIR__ . '/includes/header.php';
?>
<section class="page-intro">
    <div class="container page-heading">
        <p class="eyebrow">Baca, jelajahi, temukan</p>
        <h1>Koleksi Buku</h1>
        <p>Temukan bacaan pilihan dari berbagai kategori di koleksi Pustaka.</p>
    </div>
</section>
<section class="content-section">
    <div class="container">
        <?php if ($collectionError): ?>
            <p class="empty-note collection-note" role="alert">Koleksi buku gagal dimuat. Silakan coba lagi nanti.</p>
        <?php elseif (!$books): ?>
            <p class="empty-note collection-note">Belum ada buku di koleksi.</p>
        <?php else: ?>
            <div class="book-grid">
                <?php foreach ($books as $index => $book): ?>
                    <?php
                    $title = (string) ($book['judul'] ?? '');
                    $kind = trim((string) ($book['jenis'] ?? ''));
                    $author = trim((string) ($book['pengarang'] ?? ''));
                    $publisher = trim((string) ($book['penerbit'] ?? ''));
                    $year = trim((string) ($book['tahun'] ?? ''));
                    $escape = static function ($value) {
                        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
                    };
                    ?>
                    <article class="book-card">
                        <div class="book-cover <?= $coverStyles[$index % count($coverStyles)]; ?>" role="img" aria-label="Sampul buku <?= $escape($title); ?>">
                            <span><?= $escape($kind !== '' ? $kind : 'Jenis belum diisi'); ?></span>
                            <strong><?= $escape($title); ?></strong>
                            <small><?= $escape($author); ?></small>
                        </div>
                        <div class="book-info">
                            <h2><?= $escape($title); ?></h2>
                            <p><?= $escape($author); ?></p>
                            <span class="tag"><?= $escape($kind !== '' ? $kind : 'Jenis belum diisi'); ?></span>
                            <?php if ($publisher !== '' || $year !== ''): ?>
                                <p class="book-meta">
                                    <?= $publisher !== '' ? $escape($publisher) : ''; ?>
                                    <?= $publisher !== '' && $year !== '' ? ' · ' : ''; ?>
                                    <?= $year !== '' ? $escape($year) : ''; ?>
                                </p>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <p class="collection-action"><a class="button button-large" href="../login.php">Masuk ke Pustaka</a></p>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
