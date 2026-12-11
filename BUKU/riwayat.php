<?php
require_once __DIR__ . '/_common.php';
auth_require_login();

$userId = (string) auth_user_id();
$stmt = mysqli_prepare(
    $koneksi,
    'SELECT b.judul, p.tanggal_pinjam, p.tanggal_kembali
     FROM peminjaman p
     INNER JOIN buku b ON b.id = p.id_buku
     WHERE p.id_peminjam = ?
     ORDER BY p.tanggal_pinjam DESC, p.id DESC'
);
if (!$stmt) {
    error_log('Gagal menyiapkan query riwayat pinjaman: ' . mysqli_error($koneksi));
    http_response_code(500);
    exit('Riwayat pinjaman gagal dimuat. Silakan coba lagi.');
}
if (!mysqli_stmt_bind_param($stmt, 's', $userId) || !mysqli_stmt_execute($stmt)) {
    error_log('Gagal menjalankan query riwayat pinjaman: ' . mysqli_stmt_error($stmt));
    mysqli_stmt_close($stmt);
    http_response_code(500);
    exit('Riwayat pinjaman gagal dimuat. Silakan coba lagi.');
}
if (!mysqli_stmt_bind_result($stmt, $judul, $tanggalPinjam, $tanggalKembali)) {
    error_log('Gagal membaca kolom riwayat pinjaman: ' . mysqli_stmt_error($stmt));
    mysqli_stmt_close($stmt);
    http_response_code(500);
    exit('Riwayat pinjaman gagal dimuat. Silakan coba lagi.');
}

$loans = [];
while (true) {
    $fetchResult = mysqli_stmt_fetch($stmt);
    if ($fetchResult === null) {
        break;
    }
    if ($fetchResult === false) {
        error_log('Gagal mengambil riwayat pinjaman: ' . mysqli_stmt_error($stmt));
        mysqli_stmt_close($stmt);
        http_response_code(500);
        exit('Riwayat pinjaman gagal dimuat. Silakan coba lagi.');
    }

    $loans[] = [
        'judul' => $judul,
        'tanggal_pinjam' => $tanggalPinjam,
        'tanggal_kembali' => $tanggalKembali,
    ];
}
mysqli_stmt_close($stmt);

buku_page_start('Riwayat Pinjaman', 'riwayat');
?>
<section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="border-b border-slate-200 px-5 py-5 sm:px-6">
        <h2 class="text-lg font-bold text-slate-900">Riwayat pinjaman saya</h2>
        <p class="mt-1 text-sm text-slate-500">Daftar buku yang pernah Anda pinjam.</p>
    </div>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200">
            <thead class="bg-slate-50">
                <tr>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500 sm:px-6">Judul</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Tanggal Pinjam</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Tanggal Kembali</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 bg-white">
                <?php if (!$loans): ?>
                    <tr>
                        <td colspan="4" class="px-6 py-14 text-center text-sm text-slate-500"><?= buku_escape('Belum ada riwayat pinjaman'); ?></td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($loans as $loan): ?>
                        <tr class="transition hover:bg-slate-50">
                            <td class="px-5 py-4 text-sm font-semibold text-slate-900 sm:px-6"><?= buku_escape($loan['judul']); ?></td>
                            <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-600"><?= buku_escape($loan['tanggal_pinjam']); ?></td>
                            <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-600"><?= buku_escape($loan['tanggal_kembali'] ?? '-'); ?></td>
                            <td class="whitespace-nowrap px-5 py-4 text-sm">
                                <?php if ($loan['tanggal_kembali'] === null): ?>
                                    <span class="rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-700"><?= buku_escape('Dipinjam'); ?></span>
                                <?php else: ?>
                                    <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700"><?= buku_escape('Dikembalikan'); ?></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php buku_page_end(); ?>