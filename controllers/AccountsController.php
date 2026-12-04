<?php

require_once __DIR__ . '/ControllerHelpers.php';
require_once __DIR__ . '/../models/AccountModel.php';

function handleAccountsPage(PDO $pdo)
{
    $model = new AccountModel($pdo);
    $error = '';
    $accountForm = [];
    $showAccountForm = false;
    $read = static function ($value) {
        return is_scalar($value) ? trim((string) $value) : '';
    };
    $search = $read($_GET['search'] ?? '');
    $status = $read($_GET['status'] ?? '');
    if (!in_array($status, ['', 'active', 'locked'], true)) {
        $status = '';
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $operation = $read($_POST['operation'] ?? '');
        try {
            appVerifyCsrfToken($_POST['csrf_token'] ?? null);
            if ($operation !== 'update') {
                throw new InvalidArgumentException('Thao tác tài khoản không hợp lệ.');
            }

            $account = $model->validateUpdate($_POST);
            $passwordHash = null;
            if ($account['matKhau'] !== '') {
                $passwordHash = password_hash($account['matKhau'], PASSWORD_DEFAULT);
                if ($passwordHash === false) {
                    throw new RuntimeException('Không thể bảo vệ mật khẩu. Vui lòng thử lại.');
                }
            }

            $model->updateAccount($account, $passwordHash);
            appRedirectWithFlash('accounts', 'Đã cập nhật tài khoản.');
        } catch (InvalidArgumentException $exception) {
            $error = $exception->getMessage();
        } catch (PDOException $exception) {
            error_log('Account update failed: ' . $exception->getMessage());
            $error = $exception->getCode() === '23000'
                ? 'Tên đăng nhập đã được sử dụng.'
                : 'Không thể cập nhật tài khoản do lỗi cơ sở dữ liệu.';
        } catch (RuntimeException $exception) {
            $error = $exception->getMessage();
        }

        if ($operation === 'update') {
            $accountType = $read($_POST['loaiTaiKhoan'] ?? '');
            $accountForm = [
                'oldUsername' => $read($_POST['oldUsername'] ?? ''),
                'tenDangNhap' => $read($_POST['tenDangNhap'] ?? ''),
                'loaiTaiKhoan' => in_array($accountType, ['NHANVIEN', 'KHACHHANG'], true)
                    ? $accountType
                    : 'NHANVIEN',
            ];
            $showAccountForm = true;
        }
    }

    try {
        $accounts = $model->getAll($search, $status);
    } catch (PDOException $exception) {
        error_log('Account list failed: ' . $exception->getMessage());
        throw $exception;
    }

    return [
        'accounts' => $accounts,
        'accountSearch' => $search,
        'accountStatus' => $status,
        'accountForm' => $accountForm,
        'showAccountForm' => $showAccountForm,
        'accountError' => $error,
        'accountMessage' => appConsumeFlash(),
        'csrfToken' => appCsrfToken(),
    ];
}
