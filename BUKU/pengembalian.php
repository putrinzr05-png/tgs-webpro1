<?php
require_once __DIR__ . '/_common.php';
auth_require_petugas();

$result = mysqli_query(
    $koneksi,
    'SELECT p.id, p.tanggal_pinjam, u.nama, b.judul
     FROM peminjaman p
     LEFT JOIN users u ON u.id = p.id_peminjam
     INNER JOIN buku b ON b.id = p.id_buku
     WHERE p.tanggal_kembali IS NULL
     ORDER BY p.tanggal_pinjam DESC, p.id DESC'
);

if (!$result) {
    error_log('Gagal memuat pinjaman aktif: ' . mysqli_error($koneksi));
    http_response_code(500);
    exit('Daftar pinjaman aktif gagal dimuat. Silakan coba lagi.');
}

$statusMessages = [
    'returned' => ['Buku berhasil dikembalikan.', 'emerald'],
    'not_found' => ['Data tidak ditemukan', 'amber'],
    'already_returned' => ['Sudah dikembalikan', 'amber'],
    'invalid_id' => ['ID peminjaman tidak valid.', 'rose'],
    'invalid_date' => ['Tanggal kembali tidak boleh lebih awal dari tanggal pinjam.', 'rose'],
    'update_failed' => ['Pengembalian gagal disimpan. Silakan coba lagi.', 'rose'],
    'return_error' => ['Pengembalian gagal diproses. Silakan coba lagi.', 'rose'],
];
$status = $_GET['status'] ?? '';
if (!is_string($status)) {
    $status = '';
}
$totalLoans = mysqli_num_rows($result);

buku_page_start('Pengembalian', 'pengembalian');
?>
<section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="border-b border-slate-200 px-5 py-5 sm:px-6">
        <h2 class="text-lg font-bold text-slate-900">Pinjaman aktif</h2>
        <p class="mt-1 text-sm text-slate-500"><?= buku_escape(number_format($totalLoans)); ?> pinjaman menunggu pengembalian</p>
    </div>

    <?php if (isset($statusMessages[$status])): ?>
        <?php [$message, $color] = $statusMessages[$status]; ?>
        <div role="status" class="mx-5 mt-5 rounded-xl border border-<?= $color; ?>-200 bg-<?= $color; ?>-50 px-4 py-3 text-sm text-<?= $color; ?>-800 sm:mx-6">
            <?= buku_escape($message); ?>
        </div>
    <?php endif; ?>

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200">
            <thead class="bg-slate-50">
                <tr>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500 sm:px-6">Nama Peminjam</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Judul Buku</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Tanggal Pinjam</th>
                    <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500 sm:px-6">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 bg-white">
                <?php if ($totalLoans === 0): ?>
                    <tr>
                        <td colspan="4" class="px-6 py-14 text-center text-sm text-slate-500"><?= buku_escape('Tidak ada pinjaman aktif'); ?></td>
                    </tr>
                <?php else: ?>
                    <?php while ($loan = mysqli_fetch_assoc($result)): ?>
                        <tr class="transition hover:bg-slate-50">
                            <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-700 sm:px-6"><?= buku_escape($loan['nama'] ?? '(pengguna dihapus)'); ?></td>
                            <td class="px-5 py-4 text-sm font-semibold text-slate-900"><?= buku_escape($loan['judul']); ?></td>
                            <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-600"><?= buku_escape($loan['tanggal_pinjam']); ?></td>
                            <td class="whitespace-nowrap px-5 py-4 text-right sm:px-6">
                                <form action="kembali.php" method="post">
                                    <input type="hidden" name="csrf_token" value="<?= buku_escape(auth_csrf_token()); ?>">
                                    <input type="hidden" name="id_peminjaman" value="<?= buku_escape($loan['id']); ?>">
                                    <button type="submit" class="rounded-lg border border-emerald-200 px-3 py-2 text-xs font-semibold text-emerald-700 transition hover:bg-emerald-50"><?= buku_escape('Kembalikan'); ?></button>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php
mysqli_free_result($result);
buku_page_end();