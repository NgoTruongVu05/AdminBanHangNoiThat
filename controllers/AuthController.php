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

function isLoggedIn() { return isset($_SESSION['logged_in']) && $_SESSION['logged_in']===true; }
function authenticateAccount($username, $password) {
    if (!is_string($username) || !is_string($password)) {
        return false;
    }

    $account = getAccountByUsername(trim($username));
    $storedPassword = (string) ($account['password'] ?? '');
    $passwordInfo = password_get_info($storedPassword);
    $passwordMatches = !empty($passwordInfo['algo'])
        ? password_verify($password, $storedPassword)
        : $storedPassword !== '' && hash_equals($storedPassword, $password);

    if (!$account || (int) $account['status'] !== 1 || !$passwordMatches) {
        return false;
    }

    unset($account['password']);
    session_regenerate_id(true);
    $_SESSION['logged_in'] = true;
    $_SESSION['current_account'] = $account;

    return true;
}

function requireAuth() {
    if (!isLoggedIn()) {
        $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        $baseUrl = str_replace('\\', '/', dirname($scriptName));
        if ($baseUrl === '.' || $baseUrl === '/') {
            $baseUrl = '';
        }

        header('Location: ' . rtrim($baseUrl, '/') . '/index.php?login=1');
        exit;
    }
}

function getCurrentAccount()
{
    return $_SESSION['current_account'] ?? null;
}

function requireAdmin()
{
    requireAuth();

    $account = getCurrentAccount();
    if (($account['role'] ?? '') !== 'QUANTRIVIEN') {
        http_response_code(403);
        exit('Bạn không có quyền truy cập chức năng này.');
    }
}
