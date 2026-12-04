<?php

function catalogCsrfToken() {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    if (empty($_SESSION['catalog_csrf_token'])) {
        $_SESSION['catalog_csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['catalog_csrf_token'];
}

function catalogVerifyCsrfToken($token) {
    if (!is_string($token) || !isset($_SESSION['catalog_csrf_token'])
        || !hash_equals($_SESSION['catalog_csrf_token'], $token)) {
        throw new InvalidArgumentException('Phiên làm việc không hợp lệ. Hãy tải lại trang và thử lại.');
    }
}

function catalogPositiveId($value) {
    $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id === false) {
        throw new InvalidArgumentException('Mã dữ liệu không hợp lệ.');
    }

    return $id;
}

function catalogRedirectWithFlash($page, $type, $message) {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    $_SESSION['catalog_flash'][$page] = ['type' => $type, 'message' => $message];
    header('Location: index.php?page=' . rawurlencode($page), true, 303);
    exit;
}

function catalogConsumeFlash($page) {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    $flash = $_SESSION['catalog_flash'][$page] ?? null;
    unset($_SESSION['catalog_flash'][$page]);

    return $flash;
}
