<?php
require_once __DIR__ . '/_common.php';
auth_require_petugas();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

buku_require_valid_csrf();
$id = $_POST['id'] ?? '';
if (!buku_valid_id($id)) {
    header('Location: index.php?status=not_found');
    exit;
}

$stmt = mysqli_prepare($koneksi, 'DELETE FROM buku WHERE id = ?');
if (!$stmt) {
    error_log('Gagal menyiapkan query hapus buku: ' . mysqli_error($koneksi));
    header('Location: index.php?status=delete_error');
    exit;
}

mysqli_stmt_bind_param($stmt, 's', $id);
if (!mysqli_stmt_execute($stmt)) {
    if (mysqli_stmt_errno($stmt) === 1451) {
        mysqli_stmt_close($stmt);
        header('Location: index.php?status=in_use');
        exit;
    }

    error_log('Gagal menghapus buku: ' . mysqli_stmt_error($stmt));
    mysqli_stmt_close($stmt);
    header('Location: index.php?status=delete_error');
    exit;
}

$deleted = mysqli_stmt_affected_rows($stmt) > 0;
mysqli_stmt_close($stmt);
header('Location: index.php?status=' . ($deleted ? 'deleted' : 'not_found'));
exit;