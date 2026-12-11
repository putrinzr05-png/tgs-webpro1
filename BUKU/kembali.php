<?php
require_once __DIR__ . '/_common.php';

function buku_kembali_redirect($returnToUsers, $status)
{
    $destination = $returnToUsers ? '../folder_user/index.php' : 'pengembalian.php';
    if ($returnToUsers) {
        $status = 'return_' . $status;
    } elseif ($status === 'success') {
        $status = 'returned';
    }

    header('Location: ' . $destination . '?status=' . rawurlencode($status));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Metode tidak diizinkan.');
}

auth_require_petugas();
auth_require_valid_csrf();
$returnToUsers = ($_POST['return_to'] ?? '') === 'users';

$submittedId = $_POST['id_peminjaman'] ?? null;
$loanId = is_string($submittedId) && preg_match('/\A[0-9]+\z/', $submittedId) === 1
    ? ltrim($submittedId, '0')
    : '';

if ($loanId === '' || filter_var($loanId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
    buku_kembali_redirect($returnToUsers, 'invalid_id');
}

$today = date('Y-m-d');
$transactionStarted = false;

try {
    if (!mysqli_begin_transaction($koneksi)) {
        throw new RuntimeException('Gagal memulai transaksi: ' . mysqli_error($koneksi));
    }
    $transactionStarted = true;

    $stmt = mysqli_prepare(
        $koneksi,
        'SELECT id, id_buku, tanggal_pinjam, tanggal_kembali
         FROM peminjaman
         WHERE id = ?
         FOR UPDATE'
    );
    if (!$stmt) {
        throw new RuntimeException('Gagal menyiapkan pemeriksaan peminjaman: ' . mysqli_error($koneksi));
    }
    if (!mysqli_stmt_bind_param($stmt, 's', $loanId) || !mysqli_stmt_execute($stmt)) {
        $error = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new RuntimeException('Gagal memeriksa peminjaman: ' . $error);
    }
    if (!mysqli_stmt_bind_result($stmt, $lockedLoanId, $bookId, $tanggalPinjam, $tanggalKembali)) {
        $error = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new RuntimeException('Gagal membaca peminjaman: ' . $error);
    }

    $fetchResult = mysqli_stmt_fetch($stmt);
    if ($fetchResult === false) {
        $error = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new RuntimeException('Gagal membaca peminjaman: ' . $error);
    }
    $loanFound = $fetchResult === true;
    mysqli_stmt_close($stmt);

    if (!$loanFound) {
        if (!mysqli_rollback($koneksi)) {
            throw new RuntimeException('Gagal membatalkan transaksi: ' . mysqli_error($koneksi));
        }
        $transactionStarted = false;
        buku_kembali_redirect($returnToUsers, 'not_found');
    }

    if ($tanggalKembali !== null) {
        if (!mysqli_rollback($koneksi)) {
            throw new RuntimeException('Gagal membatalkan transaksi: ' . mysqli_error($koneksi));
        }
        $transactionStarted = false;
        buku_kembali_redirect($returnToUsers, 'already_returned');
    }

    if ($today < $tanggalPinjam) {
        if (!mysqli_rollback($koneksi)) {
            throw new RuntimeException('Gagal membatalkan transaksi: ' . mysqli_error($koneksi));
        }
        $transactionStarted = false;
        buku_kembali_redirect($returnToUsers, 'invalid_date');
    }

    $stmt = mysqli_prepare(
        $koneksi,
        'UPDATE peminjaman
         SET tanggal_kembali = ?
         WHERE id = ? AND tanggal_kembali IS NULL'
    );
    if (!$stmt) {
        throw new RuntimeException('Gagal menyiapkan query pengembalian: ' . mysqli_error($koneksi));
    }
    if (!mysqli_stmt_bind_param($stmt, 'ss', $today, $loanId) || !mysqli_stmt_execute($stmt)) {
        $error = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new RuntimeException('Gagal menyimpan tanggal kembali: ' . $error);
    }
    $updatedLoan = mysqli_stmt_affected_rows($stmt) === 1;
    mysqli_stmt_close($stmt);

    if (!$updatedLoan) {
        if (!mysqli_rollback($koneksi)) {
            throw new RuntimeException('Gagal membatalkan transaksi: ' . mysqli_error($koneksi));
        }
        $transactionStarted = false;
        buku_kembali_redirect($returnToUsers, 'update_failed');
    }

    $stmt = mysqli_prepare($koneksi, 'UPDATE buku SET stok = stok + 1 WHERE id = ?');
    if (!$stmt) {
        throw new RuntimeException('Gagal menyiapkan penambahan stok: ' . mysqli_error($koneksi));
    }
    $bookId = (string) $bookId;
    if (!mysqli_stmt_bind_param($stmt, 's', $bookId) || !mysqli_stmt_execute($stmt)) {
        $error = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new RuntimeException('Gagal menambah stok: ' . $error);
    }
    mysqli_stmt_close($stmt);

    if (!mysqli_commit($koneksi)) {
        throw new RuntimeException('Gagal menyelesaikan transaksi: ' . mysqli_error($koneksi));
    }
    $transactionStarted = false;
    buku_kembali_redirect($returnToUsers, 'success');
} catch (Throwable $exception) {
    if ($transactionStarted && !mysqli_rollback($koneksi)) {
        error_log('Gagal membatalkan transaksi pengembalian: ' . mysqli_error($koneksi));
    }
    error_log('Gagal memproses pengembalian: ' . $exception->getMessage());
    buku_kembali_redirect($returnToUsers, 'error');
}