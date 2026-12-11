<?php
require_once __DIR__ . '/_common.php';

$result = mysqli_query(
    $koneksi,
    'SELECT u.id, u.username, u.nama, u.kode, u.email, u.created_at,
            COALESCE(
                GROUP_CONCAT(b.judul ORDER BY p.id DESC SEPARATOR \', \'),
                \'Tidak meminjam\'
            ) AS status_pinjam
     FROM users u
     LEFT JOIN peminjaman p
       ON p.id_peminjam = u.id AND p.tanggal_kembali IS NULL
     LEFT JOIN buku b ON b.id = p.id_buku
     GROUP BY u.id, u.username, u.nama, u.kode, u.email, u.created_at
     ORDER BY u.id DESC'
);
if (!$result) {
    http_response_code(500);
    error_log('Gagal memuat data pengguna: ' . mysqli_error($koneksi));
    exit('Data pengguna gagal dimuat. Silakan coba lagi.');
}

$activeLoansResult = mysqli_query(
    $koneksi,
    'SELECT p.id, p.id_peminjam, p.id_buku, b.judul
     FROM peminjaman p
     INNER JOIN buku b ON b.id = p.id_buku
     WHERE p.tanggal_kembali IS NULL
     ORDER BY p.id DESC'
);
if (!$activeLoansResult) {
    error_log('Gagal memuat pinjaman aktif pengguna: ' . mysqli_error($koneksi));
    http_response_code(500);
    exit('Status pinjaman gagal dimuat. Silakan coba lagi.');
}
$activeLoansByUser = [];
while ($activeLoan = mysqli_fetch_assoc($activeLoansResult)) {
    $userKey = (string) $activeLoan['id_peminjam'];
    $activeLoansByUser[$userKey][] = [
        'id' => (string) $activeLoan['id'],
        'id_buku' => (string) $activeLoan['id_buku'],
        'judul' => $activeLoan['judul'],
    ];
}
mysqli_free_result($activeLoansResult);

$availableBooksResult = mysqli_query(
    $koneksi,
    'SELECT id, judul, stok FROM buku WHERE stok > 0 ORDER BY judul ASC, id ASC'
);
if (!$availableBooksResult) {
    error_log('Gagal memuat buku untuk peminjaman: ' . mysqli_error($koneksi));
    http_response_code(500);
    exit('Daftar buku gagal dimuat. Silakan coba lagi.');
}
$availableBooks = [];
while ($availableBook = mysqli_fetch_assoc($availableBooksResult)) {
    $availableBooks[] = $availableBook;
}
mysqli_free_result($availableBooksResult);

$booksResult = mysqli_query(
    $koneksi,
    'SELECT id, judul, pengarang, penerbit, `tahun terbit`, stok
     FROM buku
     ORDER BY judul ASC, id ASC'
);
if (!$booksResult) {
    error_log('Gagal memuat koleksi buku di halaman pengguna: ' . mysqli_error($koneksi));
    http_response_code(500);
    exit('Koleksi buku gagal dimuat. Silakan coba lagi.');
}
$books = [];
while ($book = mysqli_fetch_assoc($booksResult)) {
    $books[] = $book;
}
mysqli_free_result($booksResult);

$statusMessages = [
    'created' => ['Pengguna berhasil ditambahkan.', 'emerald'],
    'updated' => ['Data pengguna berhasil diperbarui.', 'emerald'],
    'deleted' => ['Pengguna berhasil dihapus.', 'emerald'],
    'not_found' => ['Data pengguna tidak ditemukan.', 'amber'],
    'delete_error' => ['Pengguna gagal dihapus. Silakan coba lagi.', 'rose'],
    'in_use' => ['Data tidak bisa dihapus karena sudah dipakai di riwayat peminjaman', 'rose'],
    'loan_created' => ['Peminjaman berhasil dicatat.', 'emerald'],
    'loan_exists' => ['Pengguna masih meminjam buku ini.', 'amber'],
    'loan_stock_empty' => ['Stok habis.', 'rose'],
    'loan_target_missing' => ['Pengguna tidak ditemukan.', 'rose'],
    'loan_invalid' => ['Data peminjaman tidak valid.', 'rose'],
    'loan_error' => ['Peminjaman gagal diproses. Silakan coba lagi.', 'rose'],
    'loan_book_missing' => ['Buku tidak ditemukan.', 'rose'],
    'loan_target_is_petugas' => ['Petugas tidak dapat menjadi peminjam.', 'rose'],
    'return_success' => ['Buku berhasil dikembalikan.', 'emerald'],
    'return_not_found' => ['Data peminjaman tidak ditemukan.', 'amber'],
    'return_already_returned' => ['Buku sudah dikembalikan.', 'amber'],
    'return_invalid_date' => ['Tanggal kembali tidak boleh lebih awal dari tanggal pinjam.', 'rose'],
    'return_update_failed' => ['Pengembalian gagal disimpan. Silakan coba lagi.', 'rose'],
    'return_invalid_id' => ['ID peminjaman tidak valid.', 'rose'],
    'return_error' => ['Pengembalian gagal diproses. Silakan coba lagi.', 'rose'],
];
$status = $_GET['status'] ?? '';
if (!is_string($status)) {
    $status = '';
}

crud_page_start('Data Pengguna', 'Lihat dan kelola semua pengguna yang tersimpan.', 'index');
?>
<nav aria-label="Bagian halaman" class="mb-5 flex flex-wrap gap-2">
    <a href="#users" class="rounded-lg border border-emerald-200 bg-white px-4 py-2 text-sm font-semibold text-emerald-800 transition hover:bg-emerald-50">Data pengguna</a>
    <a href="#collection" class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Koleksi buku (<?= crud_escape(number_format(count($books))); ?>)</a>
</nav>

<section id="users" class="mb-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="flex flex-col gap-4 border-b border-slate-200 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
        <div>
            <h2 class="text-lg font-bold text-slate-900">Daftar pengguna</h2>
            <p class="mt-1 text-sm text-slate-500"><?= crud_escape(number_format(mysqli_num_rows($result))); ?> pengguna terdaftar</p>
        </div>
        <a href="tambah_user.php" class="inline-flex items-center justify-center rounded-xl bg-emerald-800 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-900">
            <span class="mr-2 text-lg leading-none">+</span> Tambah pengguna
        </a>
    </div>

    <?php if (isset($statusMessages[$status])): ?>
        <?php [$message, $color] = $statusMessages[$status]; ?>
        <div class="mx-5 mt-5 rounded-xl border border-<?= $color; ?>-200 bg-<?= $color; ?>-50 px-4 py-3 text-sm text-<?= $color; ?>-800 sm:mx-6">
            <?= crud_escape($message); ?>
        </div>
    <?php endif; ?>

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200">
            <thead class="bg-slate-50">
                <tr>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500 sm:px-6">Pengguna</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Kode</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Email</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Dibuat</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Peran</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Status Pinjam</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Pinjam</th>
                    <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500 sm:px-6">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 bg-white">
                <?php if (mysqli_num_rows($result) === 0): ?>
                    <tr>
                        <td colspan="8" class="px-6 py-14 text-center">
                            <p class="font-semibold text-slate-700">Belum ada pengguna</p>
                            <p class="mt-1 text-sm text-slate-500">Tambahkan pengguna pertama untuk memulai.</p>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php while ($user = mysqli_fetch_assoc($result)): ?>
                        <?php
                        $userKey = (string) $user['id'];
                        $userIsPetugas = in_array((int) $user['id'], PETUGAS_IDS, true);
                        $userActiveLoans = $activeLoansByUser[$userKey] ?? [];
                        $borrowedBookIds = array_column($userActiveLoans, 'id_buku');
                        $userAvailableBooks = array_values(array_filter(
                            $availableBooks,
                            function ($book) use ($borrowedBookIds) {
                                return !in_array((string) $book['id'], $borrowedBookIds, true);
                            }
                        ));
                        ?>
                        <tr class="transition hover:bg-slate-50">
                            <td class="whitespace-nowrap px-5 py-4 sm:px-6">
                                <div class="flex items-center gap-3">
                                    <span class="flex h-10 w-10 items-center justify-center rounded-full bg-emerald-100 font-bold text-emerald-800">
                                        <?= crud_escape(strtoupper(substr($user['nama'], 0, 1))); ?>
                                    </span>
                                    <span>
                                        <span class="block font-semibold text-slate-900"><?= crud_escape($user['nama']); ?></span>
                                        <span class="block text-sm text-slate-500">@<?= crud_escape($user['username']); ?></span>
                                    </span>
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-600"><?= crud_escape($user['kode']); ?></td>
                            <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-600"><?= crud_escape($user['email']); ?></td>
                            <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-500"><?= crud_escape($user['created_at'] ?? '-'); ?></td>
                            <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-600"><?= crud_escape(in_array((int) $user['id'], PETUGAS_IDS, true) ? 'Petugas' : 'Pengguna'); ?></td>
                            <td class="max-w-sm px-5 py-4 text-sm text-slate-600">
                                <span><?= crud_escape($user['status_pinjam']); ?></span>
                                <?php foreach ($userActiveLoans as $activeLoan): ?>
                                    <form action="../BUKU/kembali.php" method="post" class="mt-2">
                                        <input type="hidden" name="csrf_token" value="<?= crud_escape(auth_csrf_token()); ?>">
                                        <input type="hidden" name="id_peminjaman" value="<?= crud_escape($activeLoan['id']); ?>">
                                        <input type="hidden" name="return_to" value="users">
                                        <button type="submit" class="rounded-lg border border-emerald-200 px-3 py-1.5 text-xs font-semibold text-emerald-700 transition hover:bg-emerald-50">
                                            <?= crud_escape('Kembalikan: ' . $activeLoan['judul']); ?>
                                        </button>
                                    </form>
                                <?php endforeach; ?>
                            </td>
                            <td class="px-5 py-4">
                                <?php if (!$userIsPetugas && $userAvailableBooks): ?>
                                    <form action="../BUKU/pinjamkan.php" method="post" class="flex min-w-56 flex-col gap-2">
                                        <input type="hidden" name="csrf_token" value="<?= crud_escape(auth_csrf_token()); ?>">
                                        <input type="hidden" name="id_peminjam" value="<?= crud_escape($user['id']); ?>">
                                        <select name="id_buku" required class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-700">
                                            <option value=""><?= crud_escape('Pilih buku'); ?></option>
                                            <?php foreach ($userAvailableBooks as $book): ?>
                                                <option value="<?= crud_escape($book['id']); ?>">
                                                    <?= crud_escape($book['judul'] . ' (stok: ' . $book['stok'] . ')'); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" class="self-start rounded-lg border border-emerald-200 px-3 py-1.5 text-xs font-semibold text-emerald-800 transition hover:bg-emerald-50"><?= crud_escape('Pinjam'); ?></button>
                                    </form>
                                <?php elseif (!$userIsPetugas): ?>
                                    <span class="text-xs text-slate-500"><?= crud_escape('Tidak ada buku tersedia'); ?></span>
                                <?php else: ?>
                                    <span class="text-xs text-slate-400">—</span>
                                <?php endif; ?>
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 text-right sm:px-6">
                                <div class="flex justify-end gap-2">
                                    <a href="edit.php?id=<?= rawurlencode($user['id']); ?>" class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700 transition hover:border-emerald-200 hover:bg-emerald-50 hover:text-emerald-800">Edit</a>
                                    <form action="hapus.php" method="post" onsubmit="return confirm('Yakin ingin menghapus pengguna ini?');">
                                        <input type="hidden" name="csrf_token" value="<?= crud_escape(crud_csrf_token()); ?>">
                                        <input type="hidden" name="id" value="<?= crud_escape($user['id']); ?>">
                                        <button type="submit" class="rounded-lg border border-rose-200 px-3 py-2 text-xs font-semibold text-rose-700 transition hover:bg-rose-50">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<section id="collection" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="flex flex-col gap-4 border-b border-slate-200 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
        <div>
            <h2 class="text-lg font-bold text-slate-900">Koleksi buku</h2>
            <p class="mt-1 text-sm text-slate-500"><?= crud_escape(number_format(count($books))); ?> buku terdaftar · cek stok dan ketersediaan tanpa pindah halaman</p>
        </div>
        <a href="../BUKU/index.php" class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Kelola koleksi</a>
    </div>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200">
            <thead class="bg-slate-50">
                <tr>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500 sm:px-6">Buku</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Penerbit</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Tahun</th>
                    <th class="px-5 py-3 text-center text-xs font-semibold uppercase tracking-wider text-slate-500">Stok</th>
                    <th class="px-5 py-3 text-center text-xs font-semibold uppercase tracking-wider text-slate-500">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 bg-white">
                <?php if (!$books): ?>
                    <tr>
                        <td colspan="5" class="px-6 py-10 text-center text-sm text-slate-500">Belum ada buku dalam koleksi.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($books as $book): ?>
                        <tr class="transition hover:bg-slate-50">
                            <td class="min-w-64 px-5 py-4 sm:px-6">
                                <span class="block font-semibold text-slate-900"><?= crud_escape($book['judul']); ?></span>
                                <span class="mt-1 block text-sm text-slate-500"><?= crud_escape($book['pengarang']); ?></span>
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-600"><?= crud_escape($book['penerbit'] ?? '—'); ?></td>
                            <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-600"><?= crud_escape($book['tahun terbit'] ?? '—'); ?></td>
                            <td class="whitespace-nowrap px-5 py-4 text-center">
                                <span class="inline-flex min-w-10 justify-center rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-800"><?= crud_escape($book['stok'] ?? '—'); ?></span>
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 text-center">
                                <?php if ($book['stok'] !== null && (int) $book['stok'] > 0): ?>
                                    <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">Tersedia</span>
                                <?php else: ?>
                                    <span class="rounded-full bg-rose-50 px-3 py-1 text-xs font-semibold text-rose-700">Habis</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php
mysqli_free_result($result);
crud_page_end();
