<?php
/**
 * Helper global untuk aplikasi Sistem Inventory PT Adalah Pokoknya.
 */

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

/**
 * Base URL dinamis (tanpa trailing slash).
 * Contoh: http://localhost/web_dhede
 */
if (!defined('BASE_URL')) {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
    // Hitung subfolder dari DOCUMENT_ROOT
    $docRoot   = rtrim(str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT'] ?? ''), '/');
    $appRoot   = rtrim(str_replace('\\', '/', dirname(__DIR__)), '/');
    $subFolder = str_replace($docRoot, '', $appRoot);
    define('BASE_URL', $scheme . '://' . $host . $subFolder);
}

/**
 * Escape output HTML untuk mencegah XSS.
 */
function e($text): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

/**
 * Ambil atau buat CSRF token pada session aktif.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verifikasi CSRF token dari request POST.
 */
function verify_csrf(?string $token): bool
{
    return is_string($token) && isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Simpan pesan flash sementara di session.
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/**
 * Ambil dan hapus pesan flash dari session.
 */
function get_flash(): ?array
{
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

/**
 * Cek apakah user sudah login. Jika belum, redirect ke halaman login.
 */
function require_login(): void
{
    if (!isset($_SESSION['username'])) {
        header('Location: ../public/index.php?status=warning&msg=' . urlencode('Silakan login terlebih dahulu!'));
        exit;
    }
}

/**
 * Cek apakah user memiliki role Admin (2) atau Super Admin (3).
 */
function is_admin(): bool
{
    return in_array((int) ($_SESSION['level'] ?? 0), [2, 3], true);
}

/**
 * Cek apakah user adalah Super Admin (3).
 */
function is_super_admin(): bool
{
    return (int) ($_SESSION['level'] ?? 0) === 3;
}

/**
 * Wajibkan akses Admin/Super Admin pada halaman tertentu.
 */
function require_admin(): void
{
    if (!is_admin()) {
        set_flash('danger', 'Anda tidak memiliki izin untuk mengakses halaman tersebut.');
        header('Location: dashboard.php');
        exit;
    }
}

/**
 * Label human-readable untuk level user.
 */
function level_label(int $level): string
{
    return match ($level) {
        3 => 'Super Admin',
        2 => 'Admin',
        default => 'User',
    };
}

/**
 * Format angka ke format Rupiah.
 */
function format_rupiah(float|int|string $amount): string
{
    return 'Rp ' . number_format((float) $amount, 0, ',', '.');
}

/**
 * Resolve path foto profil user dengan fallback ke foto default jika file tidak ditemukan.
 */
function resolve_user_photo(?string $fotoPath): string
{
    $defaultUrl = BASE_URL . '/assets/images/default.jpg';
    $fotoPath   = trim((string) $fotoPath);

    if ($fotoPath === '') {
        return $defaultUrl;
    }

    if (preg_match('#^https?://#i', $fotoPath)) {
        return $fotoPath;
    }

    $appRoot  = dirname(__DIR__);
    $relative = ltrim(str_replace('\\', '/', $fotoPath), '/');
    while (str_starts_with($relative, '../')) {
        $relative = substr($relative, 3);
    }

    if ($relative !== '' && is_file($appRoot . '/' . $relative)) {
        return BASE_URL . '/' . $relative;
    }

    $basename = basename($relative);
    if ($basename !== '' && is_file($appRoot . '/assets/images/profiles/' . $basename)) {
        return BASE_URL . '/assets/images/profiles/' . rawurlencode($basename);
    }

    return $defaultUrl;
}
