<?php
$activePage = $activePage ?? '';
$navigation = [
    'beranda' => ['label' => 'Beranda', 'href' => 'index.php'],
    'koleksi' => ['label' => 'Koleksi Buku', 'href' => 'koleksi.php'],
    'pengumuman' => ['label' => 'Pengumuman', 'href' => 'pengumuman.php'],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Jelajahi koleksi buku dan informasi terbaru dari Pustaka.">
    <title><?= htmlspecialchars($pageTitle ?? 'Pustaka', ENT_QUOTES, 'UTF-8'); ?> - Pustaka</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <header class="site-header">
        <div class="container header-content">
            <a class="brand" href="index.php" aria-label="Pustaka - Beranda">
                <span class="brand-icon" aria-hidden="true">P</span>
                <span class="brand-name">Pustaka</span>
            </a>
            <nav class="main-nav" aria-label="Navigasi utama">
                <?php foreach ($navigation as $key => $item): ?>
                    <a href="<?= htmlspecialchars($item['href'], ENT_QUOTES, 'UTF-8'); ?>"
                       <?= $activePage === $key ? 'aria-current="page"' : ''; ?>>
                        <?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?>
                    </a>
                <?php endforeach; ?>
            </nav>
            <a class="button button-small button-outline" href="../login.php">Masuk</a>
        </div>
    </header>
    <main>
