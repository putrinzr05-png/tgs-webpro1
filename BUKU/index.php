<?php
require_once __DIR__ . '/_common.php';
auth_require_login();

$userId = (string) auth_user_id();
$stmt = mysqli_prepare(
    $koneksi,
    'SELECT b.id, b.judul, b.pengarang, b.penerbit, b.`tahun terbit`, b.harga, b.stok,
            EXISTS (
                SELECT 1
                FROM peminjaman p
                WHERE p.id_buku = b.id
                  AND p.id_peminjam = ?
                  AND p.tanggal_kembali IS NULL
            ) AS sedang_dipinjam
     FROM buku b
     ORDER BY b.id DESC'
);
if (!$stmt) {
    error_log('Gagal menyiapkan query daftar buku: ' . mysqli_error($koneksi));
    http_response_code(500);
    exit('Data buku gagal dimuat. Silakan coba lagi.');
}
if (!mysqli_stmt_bind_param($stmt, 's', $userId) || !mysqli_stmt_execute($stmt)) {
    error_log('Gagal menjalankan query daftar buku: ' . mysqli_stmt_error($stmt));
    mysqli_stmt_close($stmt);
    http_response_code(500);
    exit('Data buku gagal dimuat. Silakan coba lagi.');
}
if (!mysqli_stmt_bind_result($stmt, $bookId, $judul, $pengarang, $penerbit, $tahun, $harga, $stok, $sedangDipinjam)) {
    error_log('Gagal membaca daftar buku: ' . mysqli_stmt_error($stmt));
    mysqli_stmt_close($stmt);
    http_response_code(500);
    exit('Data buku gagal dimuat. Silakan coba lagi.');
}

$books = [];
while (true) {
    $fetchResult = mysqli_stmt_fetch($stmt);
    if ($fetchResult === null) {
        break;
    }
    if ($fetchResult === false) {
        error_log('Gagal mengambil daftar buku: ' . mysqli_stmt_error($stmt));
        mysqli_stmt_close($stmt);
        http_response_code(500);
        exit('Data buku gagal dimuat. Silakan coba lagi.');
    }

    $books[] = [
        'id' => $bookId,
        'judul' => $judul,
        'pengarang' => $pengarang,
        'penerbit' => $penerbit,
        'tahun terbit' => $tahun,
        'harga' => $harga,
        'stok' => $stok,
        'sedang_dipinjam' => $sedangDipinjam,
    ];
}
mysqli_stmt_close($stmt);

$statusMessages = [
    'created' => ['Buku berhasil ditambahkan.', 'emerald'],
    'updated' => ['Data buku berhasil diperbarui.', 'emerald'],
    'deleted' => ['Buku berhasil dihapus.', 'emerald'],
    'not_found' => ['Data buku tidak ditemukan.', 'amber'],
    'delete_error' => ['Buku gagal dihapus. Silakan coba lagi.', 'rose'],
    'in_use' => ['Data tidak bisa dihapus karena sudah dipakai di riwayat peminjaman', 'rose'],
    'borrow_success' => ['Peminjaman berhasil.', 'emerald'],
    'book_not_found' => ['Buku tidak ditemukan.', 'rose'],
    'you_already_borrowed' => ['Anda masih meminjam buku ini', 'amber'],
    'out_of_stock' => ['Stok habis', 'rose'],
    'petugas_cannot_borrow' => ['Petugas tidak dapat meminjam buku', 'rose'],
    'invalid_book' => ['ID buku tidak valid.', 'rose'],
    'borrow_error' => ['Peminjaman gagal. Silakan coba lagi.', 'rose'],
];
$status = $_GET['status'] ?? '';
if (!is_string($status)) {
    $status = '';
}
$totalBuku = count($books);
$isPetugas = auth_is_petugas();

buku_page_start('Koleksi Buku', 'index');
?>
<section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="flex flex-col gap-4 border-b border-slate-200 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
        <div>
            <h2 class="text-lg font-bold text-slate-900">Daftar buku</h2>
            <p class="mt-1 text-sm text-slate-500"><?= buku_escape(number_format($totalBuku)); ?> buku terdaftar</p>
        </div>
        <?php if ($isPetugas): ?>
            <a href="tambah.php" class="inline-flex items-center justify-center rounded-xl bg-emerald-800 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-900">
                <span class="mr-2 text-lg leading-none">+</span> Tambah buku
            </a>
        <?php endif; ?>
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
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500 sm:px-6">Buku</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Penerbit</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Tahun</th>
                    <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">Harga</th>
                    <th class="px-5 py-3 text-center text-xs font-semibold uppercase tracking-wider text-slate-500">Stok</th>
                    <th class="px-5 py-3 text-center text-xs font-semibold uppercase tracking-wider text-slate-500">Status</th>
                    <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500 sm:px-6">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 bg-white">
                <?php if ($totalBuku === 0): ?>
                    <tr>
                        <td colspan="7" class="px-6 py-14 text-center">
                            <p class="font-semibold text-slate-700">Belum ada buku</p>
                            <p class="mt-1 text-sm text-slate-500">Tambahkan buku pertama ke koleksi.</p>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($books as $book): ?>
                        <tr class="transition hover:bg-slate-50">
                            <td class="min-w-64 px-5 py-4 sm:px-6">
                                <span class="block font-semibold text-slate-900"><?= buku_escape($book['judul']); ?></span>
                                <span class="mt-1 block text-sm text-slate-500"><?= buku_escape($book['pengarang']); ?></span>
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-600"><?= buku_escape($book['penerbit'] ?? '—'); ?></td>
                            <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-600"><?= buku_escape($book['tahun terbit'] ?? '—'); ?></td>
                            <td class="whitespace-nowrap px-5 py-4 text-right text-sm font-semibold text-slate-700"><?= buku_escape($book['harga'] === null ? '—' : 'Rp ' . number_format((int) $book['harga'], 0, ',', '.')); ?></td>
                            <td class="whitespace-nowrap px-5 py-4 text-center">
                                <span class="inline-flex min-w-10 justify-center rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-800"><?= buku_escape($book['stok'] === null ? '—' : $book['stok']); ?></span>
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 text-center">
                                <?php if ($book['stok'] !== null && (int) $book['stok'] > 0): ?>
                                    <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700"><?= buku_escape('Tersedia'); ?></span>
                                <?php else: ?>
                                    <span class="rounded-full bg-rose-50 px-3 py-1 text-xs font-semibold text-rose-700"><?= buku_escape('Habis'); ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 text-right sm:px-6">
                                <div class="flex justify-end gap-2">
                                    <?php if ($isPetugas): ?>
                                        <a href="edit.php?id=<?= rawurlencode((string) $book['id']); ?>" class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700 transition hover:border-emerald-200 hover:bg-emerald-50 hover:text-emerald-800"><?= buku_escape('Edit'); ?></a>
                                        <form action="hapus.php" method="post" onsubmit="return confirm('Yakin ingin menghapus buku ini?');">
                                            <input type="hidden" name="csrf_token" value="<?= buku_escape(buku_csrf_token()); ?>">
                                            <input type="hidden" name="id" value="<?= buku_escape($book['id']); ?>">
                                            <button type="submit" class="rounded-lg border border-rose-200 px-3 py-2 text-xs font-semibold text-rose-700 transition hover:bg-rose-50"><?= buku_escape('Hapus'); ?></button>
                                        </form>
                                    <?php elseif ($book['sedang_dipinjam']): ?>
                                        <span class="rounded-lg bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-700"><?= buku_escape('Sedang Anda pinjam'); ?></span>
                                    <?php elseif ($book['stok'] !== null && (int) $book['stok'] > 0): ?>
                                        <form action="pinjam.php" method="post">
                                            <input type="hidden" name="csrf_token" value="<?= buku_escape(buku_csrf_token()); ?>">
                                            <input type="hidden" name="id_buku" value="<?= buku_escape($book['id']); ?>">
                                            <button type="submit" class="rounded-lg border border-emerald-200 px-3 py-2 text-xs font-semibold text-emerald-700 transition hover:bg-emerald-50"><?= buku_escape('Pinjam'); ?></button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php
buku_page_end();