<?php
define('BASE_URL', '/AdminBanHangNoiThat');
define('ADMIN_USERNAME', 'admin_Shop');
define('ADMIN_PASSWORD', '123456');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$accounts = [
    ['id'=>1,'username'=>ADMIN_USERNAME,'password'=>ADMIN_PASSWORD,'role'=>'QUANTRIVIEN','fullName'=>'Administrator','status'=>1],
    ['id'=>2,'username'=>'staff1','role'=>'NHANVIEN','fullName'=>'Nguyễn Văn A','status'=>1]
];

function getAccountByUsername($username) {
    global $accounts;
    foreach($accounts as $acc) if($acc['username']===$username) return $acc;
    return null;
}

function isLoggedIn() { return isset($_SESSION['logged_in']) && $_SESSION['logged_in']===true; }
function authenticateAccount($username, $password) {
    if (!is_string($username) || !is_string($password)) {
        return false;
    }

    $account = getAccountByUsername(trim($username));
    if (!$account || (int)$account['status'] !== 1 || !isset($account['password'])
        || !hash_equals((string)$account['password'], $password)) {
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
        header('Location: ' . BASE_URL . '/index.php?login=1');
        exit;
    }
}
function getCurrentAccount() { return $_SESSION['current_account']??null; }
