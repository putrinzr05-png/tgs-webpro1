<?php
require_once __DIR__ . '/_common.php';
auth_require_petugas();

$userId = (string) auth_user_id();

$values = [
    'judul' => '',
    'pengarang' => '',
    'jenis' => '',
    'penerbit' => '',
    'tahun_terbit' => '',
    'harga' => '',
    'stok' => '',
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
            'INSERT INTO buku (judul, pengarang, jenis, penerbit, `tahun terbit`, harga, stok, id_petugas) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );

        if (!$stmt) {
            error_log('Gagal menyiapkan query tambah buku: ' . mysqli_error($koneksi));
            $errors[] = 'Buku gagal ditambahkan. Silakan coba lagi.';
        } else {
            mysqli_stmt_bind_param($stmt, 'sssssiis', $values['judul'], $values['pengarang'], $jenis, $penerbit, $tahun, $harga, $stok, $userId);

            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                header('Location: index.php?status=created');
                exit;
            }

            error_log('Gagal menambahkan buku: ' . mysqli_stmt_error($stmt));
            mysqli_stmt_close($stmt);
            $errors[] = 'Buku gagal ditambahkan. Silakan coba lagi.';
        }
    }
}

buku_page_start('Tambah Buku', 'tambah');
?>
<section class="mx-auto max-w-3xl rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8">
    <?php buku_render_errors($errors); ?>
    <form method="post" action="tambah.php" class="space-y-6">
        <input type="hidden" name="csrf_token" value="<?= buku_escape(buku_csrf_token()); ?>">
        <?php buku_render_fields($values); ?>
        <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
            <a href="index.php" class="rounded-xl border border-slate-300 px-5 py-3 text-center text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Batal</a>
            <button type="submit" class="rounded-xl bg-emerald-800 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-900">Simpan buku</button>
        </div>
    </form>
</section>
<?php buku_page_end(); ?>