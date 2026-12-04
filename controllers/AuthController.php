<?php
require_once __DIR__ . '/../config/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function getAccountByUsername(string $username)
{
    global $pdo;

    $statement = $pdo->prepare(
        "SELECT dn.tenDangNhap AS username, dn.matKhau AS password,
                dn.trangThai AS status, nv.CCCD AS id, nv.hoTen AS fullName,
                CASE WHEN nv.vaiTro = 1 THEN 'QUANTRIVIEN' ELSE 'NHANVIEN' END AS role
         FROM DANGNHAP dn
         INNER JOIN NHANVIEN nv ON nv.CCCD = dn.CCCD_nhanVien
         WHERE dn.tenDangNhap = :username AND dn.loaiTaiKhoan = 'NHANVIEN'
         LIMIT 1"
    );
    $statement->execute(['username' => $username]);
    $account = $statement->fetch();

    return $account ?: null;
}

function isLoggedIn()
{
    return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
}

function requireAuth()
{
    if (!isLoggedIn()) {
        $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        $baseUrl = str_replace('\\', '/', dirname($scriptName));
        if ($baseUrl === '.' || $baseUrl === '/') {
            $baseUrl = '';
        }

        header('Location: ' . rtrim($baseUrl, '/') . '/login.php');
        exit;
    }
}

function getCurrentAccount()
{
    return $_SESSION['current_account'] ?? null;
}
