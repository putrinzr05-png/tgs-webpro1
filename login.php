<?php
require_once __DIR__ . '/auth.php';

if (auth_user_id() !== null) {
    header('Location: ' . auth_url('BUKU/index.php'));
    exit;
}

require_once __DIR__ . '/koneksi.php';

$username = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    auth_require_valid_csrf();

    $submittedUsername = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    if (!is_string($submittedUsername) || !is_string($password)) {
        $error = 'Username atau password salah';
    } else {
        $username = trim($submittedUsername);
        $stmt = mysqli_prepare(
            $koneksi,
            'SELECT id, nama, `password` FROM users WHERE username = ? LIMIT 1'
        );

        if (!$stmt) {
            error_log('Gagal menyiapkan query login: ' . mysqli_error($koneksi));
            $error = 'Login gagal. Silakan coba lagi.';
        } else {
            mysqli_stmt_bind_param($stmt, 's', $username);

            if (!mysqli_stmt_execute($stmt)) {
                error_log('Gagal menjalankan query login: ' . mysqli_stmt_error($stmt));
                $error = 'Login gagal. Silakan coba lagi.';
            } else {
                mysqli_stmt_bind_result($stmt, $userId, $nama, $passwordHash);
                $found = mysqli_stmt_fetch($stmt);

                if ($found && is_string($passwordHash) && password_verify($password, $passwordHash)) {
                    mysqli_stmt_close($stmt);
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = (int) $userId;
                    $_SESSION['nama'] = $nama;
                    unset($_SESSION['auth_csrf_token']);
                    header('Location: ' . auth_url('BUKU/index.php'));
                    exit;
                }

                $error = 'Username atau password salah';
            }

            mysqli_stmt_close($stmt);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - UserHub</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; }
    </style>
</head>
<body class="min-h-screen bg-[#f5f7f2] text-[#1d302b]">
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto max-w-7xl px-4 py-4 sm:px-6 lg:px-8">
            <a href="login.php" class="flex items-center gap-3">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-800 text-lg font-bold text-white">U</span>
                <span>
                    <span class="block text-lg font-bold tracking-tight text-slate-900">UserHub</span>
                    <span class="block text-xs text-slate-500">Manajemen pengguna</span>
                </span>
            </a>
        </div>
    </header>
    <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <div class="mb-7">
            <p class="mb-2 text-sm font-semibold uppercase tracking-wider text-emerald-800">Manajemen pengguna</p>
            <h1 class="text-3xl font-bold tracking-tight text-slate-900">Login</h1>
            <p class="mt-2 text-slate-500">Masuk untuk mengakses aplikasi peminjaman buku.</p>
        </div>
        <section class="mx-auto max-w-xl rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8">
            <?php if ($error !== ''): ?>
                <div role="alert" class="mb-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>
            <form method="post" action="login.php" class="space-y-6">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(auth_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
                <div>
                    <label for="username" class="mb-2 block text-sm font-semibold text-slate-700">Username</label>
                    <input id="username" name="username" type="text" value="<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?>" autocomplete="username" required
                           class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm outline-none transition placeholder:text-slate-400 focus:border-emerald-700 focus:ring-4 focus:ring-emerald-100">
                </div>
                <div>
                    <label for="password" class="mb-2 block text-sm font-semibold text-slate-700">Password</label>
                    <input id="password" name="password" type="password" autocomplete="current-password" required
                           class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm outline-none transition placeholder:text-slate-400 focus:border-emerald-700 focus:ring-4 focus:ring-emerald-100">
                </div>
                <button type="submit" class="w-full rounded-xl bg-emerald-800 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-900">Login</button>
            </form>
        </section>
    </main>
    <footer class="border-t border-slate-200 bg-white">
        <div class="mx-auto max-w-7xl px-4 py-5 text-sm text-slate-500 sm:px-6 lg:px-8">
            UserHub &middot; Data tersimpan di database latihan3a
        </div>
    </footer>
</body>
</html>