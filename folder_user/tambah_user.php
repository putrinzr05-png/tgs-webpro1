<?php
require_once __DIR__ . '/_common.php';

$values = ['username' => '', 'nama' => '', 'kode' => '', 'email' => ''];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    crud_require_valid_csrf();

    foreach ($values as $field => $unused) {
        $values[$field] = crud_post_text($field);
    }
    $password = $_POST['password'] ?? '';
    $errors = crud_validate_user($values['username'], $values['nama'], $values['kode'], $values['email']);

    if (!is_string($password) || $password === '') {
        $errors[] = 'Password wajib diisi.';
    } elseif (strlen($password) < 8) {
        $errors[] = 'Password minimal 8 karakter.';
    }

    if (!$errors) {
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = mysqli_prepare(
            $koneksi,
            'INSERT INTO users (username, nama, kode, email, password) VALUES (?, ?, ?, ?, ?)'
        );

        if (!$stmt) {
            error_log('Gagal menyiapkan query tambah pengguna: ' . mysqli_error($koneksi));
            $errors[] = 'Pengguna gagal ditambahkan. Silakan coba lagi.';
        } else {
            mysqli_stmt_bind_param(
                $stmt,
                'sssss',
                $values['username'],
                $values['nama'],
                $values['kode'],
                $values['email'],
                $passwordHash
            );

            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                header('Location: index.php?status=created');
                exit;
            }

            if (mysqli_stmt_errno($stmt) === 1062) {
                $errors[] = 'Email tersebut sudah terdaftar.';
            } else {
                error_log('Gagal menambahkan pengguna: ' . mysqli_stmt_error($stmt));
                $errors[] = 'Pengguna gagal ditambahkan. Silakan coba lagi.';
            }
            mysqli_stmt_close($stmt);
        }
    }
}

crud_page_start('Tambah Pengguna', 'Isi informasi pengguna baru untuk menyimpannya ke database.', 'tambah');
?>
<section class="mx-auto max-w-3xl rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8">
    <?php crud_render_errors($errors); ?>
    <form method="post" action="tambah_user.php" class="space-y-6">
        <input type="hidden" name="csrf_token" value="<?= crud_escape(crud_csrf_token()); ?>">
        <?php crud_render_user_fields($values, false); ?>
        <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
            <a href="index.php" class="rounded-xl border border-slate-300 px-5 py-3 text-center text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Batal</a>
            <button type="submit" class="rounded-xl bg-emerald-800 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-900">Simpan pengguna</button>
        </div>
    </form>
</section>
<?php crud_page_end(); ?>
