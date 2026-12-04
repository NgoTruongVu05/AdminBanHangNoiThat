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
function requireAuth() {
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }
}
function getCurrentAccount() { return $_SESSION['current_account']??null; }
