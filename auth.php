<?php
require_once __DIR__ . '/config.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function auth_user_id()
{
    return $_SESSION['user_id'] ?? null;
}

function auth_is_petugas()
{
    $userId = auth_user_id();

    if ((!is_int($userId) && !is_string($userId)) || !ctype_digit((string) $userId)) {
        return false;
    }

    return in_array((int) $userId, PETUGAS_IDS, true);
}

function auth_url($path)
{
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $basePath = dirname($scriptName);

    if (preg_match('~/(?:BUKU|folder_user)$~', $basePath) === 1) {
        $basePath = dirname($basePath);
    }
    if ($basePath === '/' || $basePath === '.') {
        $basePath = '';
    }

    return rtrim($basePath, '/') . '/' . ltrim($path, '/');
}

function auth_require_login()
{
    if (auth_user_id() === null) {
        header('Location: ' . auth_url('login.php'));
        exit;
    }
}

function auth_require_petugas()
{
    auth_require_login();

    if (!auth_is_petugas()) {
        http_response_code(403);
        exit('Akses ditolak.');
    }
}

function auth_csrf_token()
{
    if (empty($_SESSION['auth_csrf_token'])) {
        $_SESSION['auth_csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['auth_csrf_token'];
}

function auth_require_valid_csrf()
{
    $token = $_POST['csrf_token'] ?? '';

    if (!is_string($token) || !hash_equals(auth_csrf_token(), $token)) {
        http_response_code(403);
        exit('Sesi formulir tidak valid. Muat ulang halaman, lalu coba lagi.');
    }
}