<?php

function appEscape($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function appCsrfToken()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function appVerifyCsrfToken($token)
{
    if (!is_string($token) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        throw new RuntimeException('Phiên làm việc không hợp lệ. Vui lòng tải lại trang và thử lại.');
    }
}

function appConsumeFlash()
{
    $message = $_SESSION['flash_message'] ?? '';
    unset($_SESSION['flash_message']);

    return $message;
}

function appRedirectWithFlash($page, $message, array $query = [])
{
    $_SESSION['flash_message'] = $message;
    header('Location: index.php?' . http_build_query(['page' => $page] + $query));
    exit;
}

function appPositiveId($value, $fieldName = 'Mã')
{
    $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id === false) {
        throw new InvalidArgumentException($fieldName . ' không hợp lệ.');
    }

    return $id;
}
