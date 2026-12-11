<?php
require_once __DIR__ . '/_common.php';
auth_require_petugas();

$id = $_GET['id'] ?? $_POST['id'] ?? '';
if (!buku_valid_id($id)) {
    header('Location: index.php?status=not_found');
    exit;
}

$stmt = mysqli_prepare(
    $koneksi,
    'SELECT judul, pengarang, jenis, penerbit, `tahun terbit`, harga, stok FROM buku WHERE id = ? LIMIT 1'
);
if (!$stmt) {
    http_response_code(500);
    exit('Data buku gagal dimuat: ' . buku_escape(mysqli_error($koneksi)));
}
mysqli_stmt_bind_param($stmt, 's', $id);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $judul, $pengarang, $jenis, $penerbit, $tahun, $harga, $stok);
$found = mysqli_stmt_fetch($stmt);
mysqli_stmt_close($stmt);

if (!$found) {
    header('Location: index.php?status=not_found');
    exit;
}

$values = [
    'judul' => $judul,
    'pengarang' => $pengarang,
    'jenis' => $jenis ?? '',
    'penerbit' => $penerbit ?? '',
    'tahun_terbit' => $tahun ?? '',
    'harga' => $harga,
    'stok' => $stok,
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    buku_require_valid_csrf();

    foreach ($values as $field => $unused) {
        $values[$field] = buku_post_text($field);
    }
    $errors = buku_validate($values);

    if (!$errors) {
        $penerbit = $values['penerbit'] === '' ? null : $values['penerbit'];
        $jenis = $values['jenis'] === '' ? null : $values['jenis'];
        $tahun = $values['tahun_terbit'] === '' ? null : $values['tahun_terbit'];
        $harga = $values['harga'] === '' ? null : (int) $values['harga'];
        $stok = $values['stok'] === '' ? null : (int) $values['stok'];
        $stmt = mysqli_prepare(
            $koneksi,
            'UPDATE buku SET judul = ?, pengarang = ?, jenis = ?, penerbit = ?, `tahun terbit` = ?, harga = ?, stok = ? WHERE id = ?'
        );

        if (!$stmt) {
            error_log('Gagal menyiapkan query edit buku: ' . mysqli_error($koneksi));
            $errors[] = 'Perubahan gagal disimpan. Silakan coba lagi.';
        } else {
            mysqli_stmt_bind_param($stmt, 'sssssiis', $values['judul'], $values['pengarang'], $jenis, $penerbit, $tahun, $harga, $stok, $id);

            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                header('Location: index.php?status=updated');
                exit;
            }

            error_log('Gagal mengedit buku: ' . mysqli_stmt_error($stmt));
            mysqli_stmt_close($stmt);
            $errors[] = 'Perubahan gagal disimpan. Silakan coba lagi.';
        }
    }
}

buku_page_start('Edit Buku', 'index');
?>
<section class="mx-auto max-w-3xl rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8">
    <?php buku_render_errors($errors); ?>
    <form method="post" action="edit.php?id=<?= rawurlencode($id); ?>" class="space-y-6">
        <input type="hidden" name="csrf_token" value="<?= buku_escape(buku_csrf_token()); ?>">
        <input type="hidden" name="id" value="<?= buku_escape($id); ?>">
        <?php buku_render_fields($values); ?>
        <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
            <a href="index.php" class="rounded-xl border border-slate-300 px-5 py-3 text-center text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Batal</a>
            <button type="submit" class="rounded-xl bg-emerald-800 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-900">Simpan perubahan</button>
        </div>
    </form>
</section>
<?php buku_page_end(); ?>