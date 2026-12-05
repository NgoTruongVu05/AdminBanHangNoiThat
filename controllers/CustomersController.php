<?php

require_once __DIR__ . '/ControllerHelpers.php';
require_once __DIR__ . '/../models/CustomerModel.php';

function handleCustomersPage(PDO $pdo)
{
    $model = new CustomerModel($pdo);
    $error = '';
    $form = null;
    $read = static function ($value) {
        return is_scalar($value) ? (string) $value : '';
    };
    $action = $read($_GET['action'] ?? '');
    $formId = $_GET['id'] ?? null;
    $search = trim($read($_GET['search'] ?? ''));
    $searchBy = $read($_GET['search_by'] ?? 'identity');
    if (!in_array($searchBy, ['identity', 'phone', 'email', 'orders', 'all'], true)) {
        $searchBy = 'identity';
    }
    $status = $read($_GET['status'] ?? '');
    if (!in_array($status, ['', '1', '0', 'none'], true)) {
        $status = '';
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $operation = $read($_POST['operation'] ?? '');
        try {
            appVerifyCsrfToken($_POST['csrf_token'] ?? null);

            if ($operation === 'save') {
                if (isset($_POST['id']) && $_POST['id'] !== '') {
                    throw new InvalidArgumentException('Hồ sơ đã tạo chỉ có thể cập nhật trạng thái tài khoản.');
                }
                $customer = $model->validateNewCustomer($_POST);
                if ($model->usernameExists($customer['tenDangNhap'])) {
                    throw new InvalidArgumentException('Tên đăng nhập đã được sử dụng.');
                }
                $passwordHash = password_hash($customer['matKhau'], PASSWORD_DEFAULT);
                if ($passwordHash === false) {
                    throw new RuntimeException('Không thể bảo vệ mật khẩu. Vui lòng thử lại.');
                }
                $model->create($customer, $passwordHash, $customer['addresses']);
                appRedirectWithFlash('customers', 'Đã thêm khách hàng và tài khoản đăng nhập.');
            }

            if ($operation === 'update_status') {
                $id = appPositiveId($_POST['id'] ?? null, 'Mã khách hàng');
                $accountStatus = filter_var(
                    $_POST['trangThai'] ?? null,
                    FILTER_VALIDATE_INT,
                    ['options' => ['min_range' => 0, 'max_range' => 1]]
                );
                if ($accountStatus === false) {
                    throw new InvalidArgumentException('Trạng thái tài khoản không hợp lệ.');
                }
                $model->updateStatus($id, $accountStatus);
                appRedirectWithFlash('customers', 'Đã cập nhật trạng thái tài khoản.');
            }

            throw new InvalidArgumentException('Thao tác khách hàng không hợp lệ.');
        } catch (PDOException $exception) {
            error_log('Customer operation failed: ' . $exception->getMessage());
            $error = $operation === 'save' && $exception->getCode() === '23000'
                ? 'Tên đăng nhập đã được sử dụng.'
                : 'Không thể lưu hồ sơ khách hàng do lỗi cơ sở dữ liệu.';
        } catch (InvalidArgumentException | DomainException | RuntimeException $exception) {
            $error = $exception->getMessage();
        }

        if ($operation === 'save' && (!isset($_POST['id']) || $_POST['id'] === '')) {
            $action = 'add';
            $form = [
                'tenDangNhap' => $read($_POST['tenDangNhap'] ?? ''),
                'hoTen' => $read($_POST['hoTen'] ?? ''),
                'SDT' => $read($_POST['SDT'] ?? ''),
                'email' => $read($_POST['email'] ?? ''),
                'addresses' => customerFormAddresses($_POST['addresses'] ?? []),
            ];
        } elseif ($operation === 'update_status' || $operation === 'save') {
            $action = 'edit';
            $formId = $_POST['id'] ?? null;
        }
    }

    if ($form === null && in_array($action, ['add', 'edit'], true)) {
        if ($action === 'add') {
            $form = [
                'tenDangNhap' => '',
                'hoTen' => '',
                'SDT' => '',
                'email' => '',
                'addresses' => [],
            ];
        } else {
            try {
                $id = appPositiveId($formId, 'Mã khách hàng');
                $form = $model->getById($id);
                if (!$form) {
                    $error = $error ?: 'Không tìm thấy khách hàng.';
                    $action = '';
                }
            } catch (InvalidArgumentException $exception) {
                $error = $error ?: $exception->getMessage();
                $action = '';
            }
        }
    }

    try {
        $customers = $model->getAll($search, $searchBy, $status);
    } catch (PDOException $exception) {
        error_log('Customer list failed: ' . $exception->getMessage());
        throw $exception;
    }

    return [
        'customers' => $customers,
        'customerSearch' => $search,
        'customerSearchBy' => $searchBy,
        'customerStatus' => $status,
        'customerAction' => $action,
        'customerForm' => $form,
        'customerError' => $error,
        'customerMessage' => appConsumeFlash(),
        'csrfToken' => appCsrfToken(),
    ];
}

function customerFormAddresses($addresses)
{
    if (!is_array($addresses)) {
        return [];
    }


    $read = static function ($value) {
        return is_scalar($value) ? trim((string) $value) : '';
    };
    $rows = [];
    foreach ($addresses as $address) {
        if (!is_array($address)) {
            continue;
        }
        $rows[] = [
            'tinhThanh' => $read($address['tinhThanh'] ?? ''),
            'phuongXa' => $read($address['phuongXa'] ?? ''),
            'duong' => $read($address['duong'] ?? ''),
            'macDinh' => $read($address['macDinh'] ?? '') === '1' ? 1 : 0,
        ];
    }

    return $rows;
}
