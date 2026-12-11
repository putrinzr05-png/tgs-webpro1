<?php
require_once __DIR__ . '/_common.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Metode tidak diizinkan.');
}

auth_require_petugas();
auth_require_valid_csrf();

$normalizeId = function ($value) {
    if (!is_string($value) || preg_match('/\A[0-9]+\z/', $value) !== 1) {
        return '';
    }

    $value = ltrim($value, '0');
    if (
        $value === ''
        || strlen($value) > 10
        || (strlen($value) === 10 && strcmp($value, '4294967295') > 0)
    ) {
        return '';
    }

    return $value;
};

$borrowerId = $normalizeId($_POST['id_peminjam'] ?? null);
$bookId = $normalizeId($_POST['id_buku'] ?? null);

if ($borrowerId === '' || $bookId === '') {
    header('Location: ../folder_user/index.php?status=loan_invalid');
    exit;
}
if (in_array((int) $borrowerId, PETUGAS_IDS, true)) {
    header('Location: ../folder_user/index.php?status=loan_target_is_petugas');
    exit;
}

$today = date('Y-m-d');
$transactionStarted = false;

try {
    if (!mysqli_begin_transaction($koneksi)) {
        throw new RuntimeException('Gagal memulai transaksi: ' . mysqli_error($koneksi));
    }
    $transactionStarted = true;

    $stmt = mysqli_prepare($koneksi, 'SELECT id FROM users WHERE id = ? FOR UPDATE');
    if (!$stmt) {
        throw new RuntimeException('Gagal menyiapkan pemeriksaan pengguna: ' . mysqli_error($koneksi));
    }
    if (!mysqli_stmt_bind_param($stmt, 's', $borrowerId) || !mysqli_stmt_execute($stmt)) {
        $error = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new RuntimeException('Gagal memeriksa pengguna: ' . $error);
    }
    if (!mysqli_stmt_bind_result($stmt, $lockedUserId)) {
        $error = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new RuntimeException('Gagal membaca pengguna: ' . $error);
    }
    $fetchResult = mysqli_stmt_fetch($stmt);
    if ($fetchResult === false) {
        $error = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new RuntimeException('Gagal membaca pengguna: ' . $error);
    }
    $userFound = $fetchResult === true;
    mysqli_stmt_close($stmt);

    if (!$userFound) {
        if (!mysqli_rollback($koneksi)) {
            throw new RuntimeException('Gagal membatalkan transaksi: ' . mysqli_error($koneksi));
        }
        $transactionStarted = false;
        header('Location: ../folder_user/index.php?status=loan_target_missing');
        exit;
    }

    $stmt = mysqli_prepare($koneksi, 'SELECT id FROM buku WHERE id = ? FOR UPDATE');
    if (!$stmt) {
        throw new RuntimeException('Gagal menyiapkan pemeriksaan buku: ' . mysqli_error($koneksi));
    }
    if (!mysqli_stmt_bind_param($stmt, 's', $bookId) || !mysqli_stmt_execute($stmt)) {
        $error = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new RuntimeException('Gagal memeriksa buku: ' . $error);
    }
    if (!mysqli_stmt_bind_result($stmt, $lockedBookId)) {
        $error = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new RuntimeException('Gagal membaca buku: ' . $error);
    }
    $fetchResult = mysqli_stmt_fetch($stmt);
    if ($fetchResult === false) {
        $error = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new RuntimeException('Gagal membaca buku: ' . $error);
    }
    $bookFound = $fetchResult === true;
    mysqli_stmt_close($stmt);

    if (!$bookFound) {
        if (!mysqli_rollback($koneksi)) {
            throw new RuntimeException('Gagal membatalkan transaksi: ' . mysqli_error($koneksi));
        }
        $transactionStarted = false;
        header('Location: ../folder_user/index.php?status=loan_book_missing');
        exit;
    }

    $stmt = mysqli_prepare(
        $koneksi,
        'SELECT id FROM peminjaman
         WHERE id_buku = ? AND id_peminjam = ? AND tanggal_kembali IS NULL
         FOR UPDATE'
    );
    if (!$stmt) {
        throw new RuntimeException('Gagal menyiapkan pemeriksaan pinjaman: ' . mysqli_error($koneksi));
    }
    if (!mysqli_stmt_bind_param($stmt, 'ss', $bookId, $borrowerId) || !mysqli_stmt_execute($stmt)) {
        $error = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new RuntimeException('Gagal memeriksa pinjaman aktif: ' . $error);
    }
    if (!mysqli_stmt_bind_result($stmt, $activeLoanId)) {
        $error = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new RuntimeException('Gagal membaca pinjaman aktif: ' . $error);
    }
    $fetchResult = mysqli_stmt_fetch($stmt);
    if ($fetchResult === false) {
        $error = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new RuntimeException('Gagal membaca pinjaman aktif: ' . $error);
    }
    $alreadyBorrowed = $fetchResult === true;
    mysqli_stmt_close($stmt);

    if ($alreadyBorrowed) {
        if (!mysqli_rollback($koneksi)) {
            throw new RuntimeException('Gagal membatalkan transaksi: ' . mysqli_error($koneksi));
        }
        $transactionStarted = false;
        header('Location: ../folder_user/index.php?status=loan_exists');
        exit;
    }

    $stmt = mysqli_prepare($koneksi, 'UPDATE buku SET stok = stok - 1 WHERE id = ? AND stok > 0');
    if (!$stmt) {
        throw new RuntimeException('Gagal menyiapkan pengurangan stok: ' . mysqli_error($koneksi));
    }
    if (!mysqli_stmt_bind_param($stmt, 's', $bookId) || !mysqli_stmt_execute($stmt)) {
        $error = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new RuntimeException('Gagal mengurangi stok: ' . $error);
    }
    $stockUpdated = mysqli_stmt_affected_rows($stmt) === 1;
    mysqli_stmt_close($stmt);

    if (!$stockUpdated) {
        if (!mysqli_rollback($koneksi)) {
            throw new RuntimeException('Gagal membatalkan transaksi: ' . mysqli_error($koneksi));
        }
        $transactionStarted = false;
        header('Location: ../folder_user/index.php?status=loan_stock_empty');
        exit;
    }

    $stmt = mysqli_prepare(
        $koneksi,
        'INSERT INTO peminjaman (id_buku, id_peminjam, tanggal_pinjam) VALUES (?, ?, ?)'
    );
    if (!$stmt) {
        throw new RuntimeException('Gagal menyiapkan query peminjaman: ' . mysqli_error($koneksi));
    }
    if (!mysqli_stmt_bind_param($stmt, 'sss', $bookId, $borrowerId, $today) || !mysqli_stmt_execute($stmt)) {
        $error = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new RuntimeException('Gagal menyimpan peminjaman: ' . $error);
    }
    mysqli_stmt_close($stmt);

    if (!mysqli_commit($koneksi)) {
        throw new RuntimeException('Gagal menyelesaikan transaksi: ' . mysqli_error($koneksi));
    }
    $transactionStarted = false;
    header('Location: ../folder_user/index.php?status=loan_created');
    exit;
} catch (Throwable $exception) {
    if ($transactionStarted && !mysqli_rollback($koneksi)) {
        error_log('Gagal membatalkan transaksi peminjaman: ' . mysqli_error($koneksi));
    }
    error_log('Gagal memproses peminjaman atas nama pengguna: ' . $exception->getMessage());
    header('Location: ../folder_user/index.php?status=loan_error');
    exit;
}
