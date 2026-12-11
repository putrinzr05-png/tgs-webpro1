<?php
require_once __DIR__ . '/_common.php';

$id = $_GET['id'] ?? $_POST['id'] ?? '';
if (!crud_valid_id($id)) {
    header('Location: index.php?status=not_found');
    exit;
}

$stmt = mysqli_prepare($koneksi, 'SELECT username, nama, kode, email FROM users WHERE id = ? LIMIT 1');
if (!$stmt) {
    http_response_code(500);
    exit('Data pengguna gagal dimuat: ' . crud_escape(mysqli_error($koneksi)));
}
mysqli_stmt_bind_param($stmt, 's', $id);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $username, $nama, $kode, $email);
$found = mysqli_stmt_fetch($stmt);
mysqli_stmt_close($stmt);

if (!$found) {
    header('Location: index.php?status=not_found');
    exit;
}

$values = ['username' => $username, 'nama' => $nama, 'kode' => $kode, 'email' => $email];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    crud_require_valid_csrf();

    foreach ($values as $field => $unused) {
        $values[$field] = crud_post_text($field);
    }
    $password = $_POST['password'] ?? '';
    $errors = crud_validate_user($values['username'], $values['nama'], $values['kode'], $values['email']);

    if (!is_string($password)) {
        $errors[] = 'Password tidak valid.';
    } elseif ($password !== '' && strlen($password) < 8) {
        $errors[] = 'Password minimal 8 karakter.';
    }

    if (!$errors) {
        if ($password === '') {
            $stmt = mysqli_prepare(
                $koneksi,
                'UPDATE users SET username = ?, nama = ?, kode = ?, email = ? WHERE id = ?'
            );
            if ($stmt) {
                mysqli_stmt_bind_param(
                    $stmt,
                    'sssss',
                    $values['username'],
                    $values['nama'],
                    $values['kode'],
                    $values['email'],
                    $id
                );
            }
        } else {
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = mysqli_prepare(
                $koneksi,
                'UPDATE users SET username = ?, nama = ?, kode = ?, email = ?, password = ? WHERE id = ?'
            );
            if ($stmt) {
                mysqli_stmt_bind_param(
                    $stmt,
                    'ssssss',
                    $values['username'],
                    $values['nama'],
                    $values['kode'],
                    $values['email'],
                    $passwordHash,
                    $id
                );
            }
        }

        if (!$stmt) {
            error_log('Gagal menyiapkan query edit pengguna: ' . mysqli_error($koneksi));
            $errors[] = 'Perubahan gagal disimpan. Silakan coba lagi.';
        } elseif (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            header('Location: index.php?status=updated');
            exit;
        } else {
            if (mysqli_stmt_errno($stmt) === 1062) {
                $errors[] = 'Email tersebut sudah digunakan pengguna lain.';
            } else {
                error_log('Gagal mengedit pengguna: ' . mysqli_stmt_error($stmt));
                $errors[] = 'Perubahan gagal disimpan. Silakan coba lagi.';
            }
            mysqli_stmt_close($stmt);
        }
    }
}

crud_page_start('Edit Pengguna', 'Perbarui informasi pengguna yang dipilih.', 'index');
?>
<section class="mx-auto max-w-3xl rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8">
    <?php crud_render_errors($errors); ?>
    <form method="post" action="edit.php?id=<?= rawurlencode($id); ?>" class="space-y-6">
        <input type="hidden" name="csrf_token" value="<?= crud_escape(crud_csrf_token()); ?>">
        <input type="hidden" name="id" value="<?= crud_escape($id); ?>">
        <?php crud_render_user_fields($values, true); ?>
        <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
            <a href="index.php" class="rounded-xl border border-slate-300 px-5 py-3 text-center text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Batal</a>
            <button type="submit" class="rounded-xl bg-emerald-800 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-900">Simpan perubahan</button>
        </div>
    </form>
</section>
<?php crud_page_end(); ?>
