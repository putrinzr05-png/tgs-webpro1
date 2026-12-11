<?php
require_once __DIR__ . '/_common.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Metode tidak diizinkan.');
}

auth_require_login();
buku_require_valid_csrf();

if (auth_is_petugas()) {
    header('Location: index.php?status=petugas_cannot_borrow');
    exit;
}

$submittedBookId = $_POST['id_buku'] ?? null;
$bookId = is_string($submittedBookId) && preg_match('/\A[0-9]+\z/', $submittedBookId) === 1
    ? ltrim($submittedBookId, '0')
    : '';

if (
    $bookId === ''
    || strlen($bookId) > 10
    || (strlen($bookId) === 10 && strcmp($bookId, '4294967295') > 0)
) {
    header('Location: index.php?status=invalid_book');
    exit;
}

$userId = (string) auth_user_id();
$today = date('Y-m-d');
$transactionStarted = false;

try {
    if (!mysqli_begin_transaction($koneksi)) {
        throw new RuntimeException('Gagal memulai transaksi: ' . mysqli_error($koneksi));
    }
    $transactionStarted = true;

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
        header('Location: index.php?status=book_not_found');
        exit;
    }

    $stmt = mysqli_prepare(
        $koneksi,
        'SELECT id FROM peminjaman
         WHERE id_buku = ? AND id_peminjam = ? AND tanggal_kembali IS NULL
         FOR UPDATE'
    );
    if (!$stmt) {
        throw new RuntimeException('Gagal menyiapkan pemeriksaan peminjaman: ' . mysqli_error($koneksi));
    }
    if (!mysqli_stmt_bind_param($stmt, 'ss', $bookId, $userId) || !mysqli_stmt_execute($stmt)) {
        $error = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new RuntimeException('Gagal memeriksa pinjaman aktif pengguna: ' . $error);
    }
    if (!mysqli_stmt_bind_result($stmt, $activeLoanId)) {
        $error = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new RuntimeException('Gagal membaca pinjaman aktif pengguna: ' . $error);
    }
    $fetchResult = mysqli_stmt_fetch($stmt);
    if ($fetchResult === false) {
        $error = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new RuntimeException('Gagal membaca pinjaman aktif pengguna: ' . $error);
    }
    $alreadyBorrowed = $fetchResult === true;
    mysqli_stmt_close($stmt);

    if ($alreadyBorrowed) {
        if (!mysqli_rollback($koneksi)) {
            throw new RuntimeException('Gagal membatalkan transaksi: ' . mysqli_error($koneksi));
        }
        $transactionStarted = false;
        header('Location: index.php?status=you_already_borrowed');
        exit;
    }

    $stmt = mysqli_prepare(
        $koneksi,
        'UPDATE buku SET stok = stok - 1 WHERE id = ? AND stok > 0'
    );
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
        header('Location: index.php?status=out_of_stock');
        exit;
    }

    $stmt = mysqli_prepare(
        $koneksi,
        'INSERT INTO peminjaman (id_buku, id_peminjam, tanggal_pinjam) VALUES (?, ?, ?)'
    );
    if (!$stmt) {
        throw new RuntimeException('Gagal menyiapkan query peminjaman: ' . mysqli_error($koneksi));
    }
    if (!mysqli_stmt_bind_param($stmt, 'sss', $bookId, $userId, $today) || !mysqli_stmt_execute($stmt)) {
        $error = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new RuntimeException('Gagal menyimpan peminjaman: ' . $error);
    }
    mysqli_stmt_close($stmt);

    if (!mysqli_commit($koneksi)) {
        throw new RuntimeException('Gagal menyelesaikan transaksi: ' . mysqli_error($koneksi));
    }
    $transactionStarted = false;
    header('Location: index.php?status=borrow_success');
    exit;
} catch (Throwable $exception) {
    if ($transactionStarted && !mysqli_rollback($koneksi)) {
        error_log('Gagal membatalkan transaksi peminjaman: ' . mysqli_error($koneksi));
    }
    error_log('Gagal memproses peminjaman: ' . $exception->getMessage());
    header('Location: index.php?status=borrow_error');
    exit;
}
