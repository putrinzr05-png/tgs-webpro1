<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../koneksi.php';

function buku_escape($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function buku_csrf_token()
{
    if (empty($_SESSION['buku_csrf_token'])) {
        $_SESSION['buku_csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['buku_csrf_token'];
}

function buku_require_valid_csrf()
{
    $token = $_POST['csrf_token'] ?? '';

    if (!is_string($token) || !hash_equals(buku_csrf_token(), $token)) {
        http_response_code(403);
        exit('Sesi formulir tidak valid. Muat ulang halaman, lalu coba lagi.');
    }
}

function buku_valid_id($id)
{
    return is_string($id) && preg_match('/\A[0-9]+\z/', $id) === 1;
}

function buku_post_text($field)
{
    $value = $_POST[$field] ?? '';

    return is_string($value) ? trim($value) : '';
}

function buku_text_length($value)
{
    return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
}

function buku_validate($values)
{
    $errors = [];

    if ($values['judul'] === '' || $values['pengarang'] === '') {
        $errors[] = 'Judul dan pengarang wajib diisi.';
    }
    if (buku_text_length($values['judul']) > 150) {
        $errors[] = 'Judul maksimal 150 karakter.';
    }
    if (buku_text_length($values['pengarang']) > 100) {
        $errors[] = 'Nama pengarang maksimal 100 karakter.';
    }
    if (buku_text_length($values['penerbit']) > 100) {
        $errors[] = 'Nama penerbit maksimal 100 karakter.';
    }
    if (buku_text_length($values['jenis']) > 100) {
        $errors[] = 'Jenis buku maksimal 100 karakter.';
    }

    foreach (['harga' => 'Harga', 'stok' => 'Stok'] as $field => $label) {
        if ($values[$field] !== '' && (preg_match('/\A[0-9]+\z/', $values[$field]) !== 1 || (float) $values[$field] > 2147483647)) {
            $errors[] = $label . ' harus berupa bilangan bulat 0 atau lebih.';
        }
    }

    if ($values['tahun_terbit'] !== '') {
        $year = filter_var(
            $values['tahun_terbit'],
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1901, 'max_range' => 2155]]
        );
        if ($year === false) {
            $errors[] = 'Tahun terbit harus antara 1901 dan 2155.';
        }
    }

    return $errors;
}

function buku_page_start($title, $activePage)
{
    $navigation = [
        'index' => ['label' => 'Koleksi Buku', 'href' => 'index.php'],
    ];
    if (auth_is_petugas()) {
        $navigation['tambah'] = ['label' => 'Tambah Buku', 'href' => 'tambah.php'];
        $navigation['pengembalian'] = ['label' => 'Pengembalian', 'href' => 'pengembalian.php'];
        $navigation['pengguna'] = ['label' => 'Data Pengguna', 'href' => '../folder_user/index.php'];
    } else {
        $navigation['riwayat'] = ['label' => 'Riwayat Saya', 'href' => 'riwayat.php'];
    }
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?= buku_escape($title); ?> - Pustaka</title>
        <script src="https://cdn.tailwindcss.com"></script>
        <style>
            body { font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; }
        </style>
    </head>
    <body class="min-h-screen bg-[#f5f7f2] text-[#1d302b]">
        <header class="border-b border-slate-200 bg-white">
            <div class="mx-auto flex max-w-7xl flex-col gap-4 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
                <a href="index.php" class="flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-800 text-lg font-bold text-white">B</span>
                    <span>
                        <span class="block text-lg font-bold tracking-tight text-slate-900">Pustaka</span>
                        <span class="block text-xs text-slate-500">Manajemen koleksi buku</span>
                    </span>
                </a>
                <div class="flex flex-wrap items-center gap-3">
                    <nav class="flex flex-wrap gap-2">
                        <?php foreach ($navigation as $key => $item): ?>
                            <a href="<?= buku_escape($item['href']); ?>"
                               class="rounded-lg px-4 py-2 text-sm font-semibold <?= $activePage === $key ? 'bg-emerald-50 text-emerald-800' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'; ?>">
                                <?= buku_escape($item['label']); ?>
                            </a>
                        <?php endforeach; ?>
                    </nav>
                    <div class="flex flex-wrap items-center gap-3 border-l border-slate-200 pl-3">
                        <span class="text-sm font-semibold text-slate-700"><?= buku_escape($_SESSION['nama'] ?? ''); ?></span>
                        <?php if (auth_is_petugas()): ?>
                            <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">Petugas</span>
                        <?php endif; ?>
                        <form method="post" action="../logout.php">
                            <input type="hidden" name="csrf_token" value="<?= buku_escape(auth_csrf_token()); ?>">
                            <button type="submit" class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">Logout</button>
                        </form>
                    </div>
                </div>
            </div>
        </header>
        <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
            <div class="mb-7">
                <p class="mb-2 text-sm font-semibold uppercase tracking-wider text-emerald-800">Database latihan3a · tabel buku</p>
                <h1 class="text-3xl font-bold tracking-tight text-slate-900"><?= buku_escape($title); ?></h1>
                <p class="mt-2 text-slate-500">Kelola katalog buku langsung dari database.</p>
            </div>
    <?php
}

function buku_page_end()
{
    ?>
        </main>
        <footer class="border-t border-slate-200 bg-white">
            <div class="mx-auto max-w-7xl px-4 py-5 text-sm text-slate-500 sm:px-6 lg:px-8">
                Pustaka &middot; Data tersimpan di database latihan3a
            </div>
        </footer>
    </body>
    </html>
    <?php
}

function buku_render_errors($errors)
{
    if (!$errors) {
        return;
    }
    ?>
    <div role="alert" class="mb-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
        <p class="font-semibold">Data belum dapat disimpan:</p>
        <ul class="mt-1 list-inside list-disc">
            <?php foreach ($errors as $error): ?>
                <li><?= buku_escape($error); ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php
}

function buku_render_fields($values)
{
    $fields = [
        ['name' => 'judul', 'label' => 'Judul buku', 'placeholder' => 'Masukkan judul buku', 'maxlength' => 150, 'required' => true],
        ['name' => 'pengarang', 'label' => 'Pengarang', 'placeholder' => 'Nama penulis', 'maxlength' => 100, 'required' => true],
        ['name' => 'jenis', 'label' => 'Jenis buku', 'placeholder' => 'Contoh: Novel, Cerpen, Biografi', 'maxlength' => 100, 'required' => false],
        ['name' => 'penerbit', 'label' => 'Penerbit', 'placeholder' => 'Nama penerbit (opsional)', 'maxlength' => 100, 'required' => false],
        ['name' => 'tahun_terbit', 'label' => 'Tahun terbit', 'placeholder' => 'Contoh: 2024', 'maxlength' => null, 'required' => false],
        ['name' => 'harga', 'label' => 'Harga (Rp)', 'placeholder' => 'Contoh: 85000', 'maxlength' => null, 'required' => false],
        ['name' => 'stok', 'label' => 'Stok', 'placeholder' => 'Jumlah buku', 'maxlength' => null, 'required' => false],
    ];
    ?>
    <div class="grid gap-5 sm:grid-cols-2">
        <?php foreach ($fields as $field): ?>
            <div>
                <label for="<?= buku_escape($field['name']); ?>" class="mb-2 block text-sm font-semibold text-slate-700">
                    <?= buku_escape($field['label']); ?>
                </label>
                <input id="<?= buku_escape($field['name']); ?>"
                       name="<?= buku_escape($field['name']); ?>"
                       type="<?= in_array($field['name'], ['tahun_terbit', 'harga', 'stok'], true) ? 'number' : 'text'; ?>"
                       value="<?= buku_escape($values[$field['name']]); ?>"
                       <?= $field['maxlength'] ? 'maxlength="' . $field['maxlength'] . '"' : ''; ?>
                       <?= $field['name'] === 'tahun_terbit' ? 'min="1901" max="2155" step="1"' : ''; ?>
                       <?= in_array($field['name'], ['harga', 'stok'], true) ? 'min="0" max="2147483647" step="1"' : ''; ?>
                       placeholder="<?= buku_escape($field['placeholder']); ?>"
                       <?= $field['required'] ? 'required' : ''; ?>
                       class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm outline-none transition placeholder:text-slate-400 focus:border-emerald-700 focus:ring-4 focus:ring-emerald-100">
            </div>
        <?php endforeach; ?>
    </div>
    <?php
}