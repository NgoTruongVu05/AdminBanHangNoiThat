<?php
require_once __DIR__ . '/controllers/AuthController.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');

    $username = (string) ($_POST['username'] ?? '');
    $password = (string) ($_POST['password'] ?? '');
    $account = getAccountByUsername($username);
    $storedPassword = (string) ($account['password'] ?? '');
    $passwordInfo = password_get_info($storedPassword);
    $passwordMatches = !empty($passwordInfo['algo'])
        ? password_verify($password, $storedPassword)
        : $storedPassword !== '' && hash_equals($storedPassword, $password);

    if ($account && (int) $account['status'] === 1 && $passwordMatches) {
        unset($account['password']);
        $_SESSION['logged_in'] = true;
        $_SESSION['current_account'] = $account;
        echo json_encode(['success' => true, 'account' => $account]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Tên đăng nhập hoặc mật khẩu không đúng']);
    }
    exit;
}

require __DIR__ . '/views/login.php';