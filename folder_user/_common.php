<?php
require_once __DIR__ . '/../auth.php';
auth_require_petugas();
require_once __DIR__ . '/../koneksi.php';

function crud_escape($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function crud_csrf_token()
{
    if (empty($_SESSION['crud_csrf_token'])) {
        $_SESSION['crud_csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['crud_csrf_token'];
}

function crud_require_valid_csrf()
{
    $token = $_POST['csrf_token'] ?? '';

    if (!is_string($token) || !hash_equals(crud_csrf_token(), $token)) {
        http_response_code(403);
        exit('Sesi formulir tidak valid. Muat ulang halaman, lalu coba lagi.');
    }
}

function crud_valid_id($id)
{
    return is_string($id) && preg_match('/\A[0-9]+\z/', $id) === 1;
}

function crud_post_text($field)
{
    $value = $_POST[$field] ?? '';

    return is_string($value) ? trim($value) : '';
}

function crud_validate_user($username, $nama, $kode, $email)
{
    $errors = [];

    if ($username === '' || $nama === '' || $kode === '' || $email === '') {
        $errors[] = 'Semua kolom wajib diisi.';
    }
    if (strlen($username) > 50 || strlen($nama) > 50) {
        $errors[] = 'Username dan nama maksimal 50 karakter.';
    }
    if (strlen($kode) > 10) {
        $errors[] = 'Kode maksimal 10 karakter.';
    }
    if (strlen($email) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Alamat email tidak valid atau melebihi 100 karakter.';
    }

    return $errors;
}

function crud_page_start($title, $description, $activePage)
{
    $navigation = [
        'index' => ['label' => 'Data Pengguna', 'href' => 'index.php'],
        'tambah' => ['label' => 'Tambah Pengguna', 'href' => 'tambah_user.php'],
    ];
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?= crud_escape($title); ?> - UserHub</title>
        <script src="https://cdn.tailwindcss.com"></script>
        <style>
            body { font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; }
        </style>
    </head>
    <body class="min-h-screen bg-[#f5f7f2] text-[#1d302b]">
        <header class="border-b border-slate-200 bg-white">
            <div class="mx-auto flex max-w-7xl flex-col gap-4 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
                <a href="index.php" class="flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-800 text-lg font-bold text-white">U</span>
                    <span>
                        <span class="block text-lg font-bold tracking-tight text-slate-900">UserHub</span>
                        <span class="block text-xs text-slate-500">Manajemen pengguna</span>
                    </span>
                </a>
                <div class="flex flex-wrap items-center gap-3">
                    <nav class="flex flex-wrap gap-2">
                        <?php foreach ($navigation as $key => $item): ?>
                            <a href="<?= crud_escape($item['href']); ?>"
                               class="rounded-lg px-4 py-2 text-sm font-semibold <?= $activePage === $key ? 'bg-emerald-50 text-emerald-800' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'; ?>">
                                <?= crud_escape($item['label']); ?>
                            </a>
                        <?php endforeach; ?>
                    </nav>
                    <div class="flex flex-wrap items-center gap-3 border-l border-slate-200 pl-3">
                        <span class="text-sm font-semibold text-slate-700"><?= crud_escape($_SESSION['nama'] ?? ''); ?></span>
                        <?php if (auth_is_petugas()): ?>
                            <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">Petugas</span>
                        <?php endif; ?>
                        <form method="post" action="../logout.php">
                            <input type="hidden" name="csrf_token" value="<?= crud_escape(auth_csrf_token()); ?>">
                            <button type="submit" class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">Logout</button>
                        </form>
                    </div>
                </div>
            </div>
        </header>
        <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
            <div class="mb-7">
                <p class="mb-2 text-sm font-semibold uppercase tracking-wider text-emerald-800">Manajemen pengguna</p>
                <h1 class="text-3xl font-bold tracking-tight text-slate-900"><?= crud_escape($title); ?></h1>
                <p class="mt-2 text-slate-500"><?= crud_escape($description); ?></p>
            </div>
    <?php
}

function crud_page_end()
{
    ?>
        </main>
        <footer class="border-t border-slate-200 bg-white">
            <div class="mx-auto max-w-7xl px-4 py-5 text-sm text-slate-500 sm:px-6 lg:px-8">
                UserHub &middot; Data tersimpan di database latihan3a
            </div>
        </footer>
    </body>
    </html>
    <?php
}

function crud_render_errors($errors)
{
    if (!$errors) {
        return;
    }
    ?>
    <div role="alert" class="mb-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
        <p class="font-semibold">Data belum dapat disimpan:</p>
        <ul class="mt-1 list-inside list-disc">
            <?php foreach ($errors as $error): ?>
                <li><?= crud_escape($error); ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php
}

function crud_render_user_fields($values, $isEdit)
{
    $fields = [
        ['name' => 'nama', 'label' => 'Nama lengkap', 'placeholder' => 'Contoh: Siti Aminah', 'maxlength' => 50],
        ['name' => 'username', 'label' => 'Username', 'placeholder' => 'Contoh: sitiaminah', 'maxlength' => 50],
        ['name' => 'kode', 'label' => 'Kode pengguna', 'placeholder' => 'Contoh: USR001', 'maxlength' => 10],
        ['name' => 'email', 'label' => 'Email', 'placeholder' => 'nama@email.com', 'maxlength' => 100],
    ];
    ?>
    <div class="grid gap-5 sm:grid-cols-2">
        <?php foreach ($fields as $field): ?>
            <div>
                <label for="<?= crud_escape($field['name']); ?>" class="mb-2 block text-sm font-semibold text-slate-700">
                    <?= crud_escape($field['label']); ?>
                </label>
                <input id="<?= crud_escape($field['name']); ?>"
                       name="<?= crud_escape($field['name']); ?>"
                       type="<?= $field['name'] === 'email' ? 'email' : 'text'; ?>"
                       value="<?= crud_escape($values[$field['name']]); ?>"
                       maxlength="<?= $field['maxlength']; ?>"
                       placeholder="<?= crud_escape($field['placeholder']); ?>"
                       autocomplete="off"
                       required
                       class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm outline-none transition placeholder:text-slate-400 focus:border-emerald-700 focus:ring-4 focus:ring-emerald-100">
            </div>
        <?php endforeach; ?>
        <div class="sm:col-span-2">
            <label for="password" class="mb-2 block text-sm font-semibold text-slate-700">
                Password <?= $isEdit ? '(opsional)' : ''; ?>
            </label>
            <input id="password"
                   name="password"
                   type="password"
                   minlength="8"
                   <?= $isEdit ? '' : 'required'; ?>
                   autocomplete="new-password"
                   placeholder="<?= $isEdit ? 'Kosongkan jika tidak ingin mengganti password' : 'Minimal 8 karakter'; ?>"
                   class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm outline-none transition placeholder:text-slate-400 focus:border-emerald-700 focus:ring-4 focus:ring-emerald-100">
            <p class="mt-2 text-xs text-slate-500">
                <?= $isEdit ? 'Password lama tetap digunakan jika kolom ini dikosongkan.' : 'Password akan disimpan dalam bentuk hash.'; ?>
            </p>
        </div>
    </div>
    <?php
}
