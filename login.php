<?php
require_once __DIR__ . '/controllers/AuthController.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');

    $username = (string) ($_POST['username'] ?? '');
    $password = (string) ($_POST['password'] ?? '');
    $account = getAccountByUsername($username);

    if ($account && isset($account['password']) && hash_equals($account['password'], $password)) {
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