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
    $search = trim($read($_GET['search'] ?? ''));
    $searchBy = $read($_GET['search_by'] ?? 'identity');
    if (!in_array($searchBy, ['identity', 'phone', 'email'], true)) {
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
                $id = empty($_POST['id']) ? null : appPositiveId($_POST['id'], 'Mã khách hàng');
                $customer = $model->validate($_POST, $id === null);

                if ($id === null) {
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

                $existingCustomer = $model->getById($id);
                if (!$existingCustomer) {
                    throw new InvalidArgumentException('Không tìm thấy khách hàng.');
                }
                $accountStatus = null;
                if ((int) $existingCustomer['soTaiKhoan'] > 0) {
                    $accountStatus = filter_var(
                        $_POST['trangThai'] ?? null,
                        FILTER_VALIDATE_INT,
                        ['options' => ['min_range' => 0, 'max_range' => 1]]
                    );
                    if ($accountStatus === false) {
                        throw new InvalidArgumentException('Trạng thái tài khoản không hợp lệ.');
                    }
                }
                $model->update($id, $customer, $accountStatus);
                appRedirectWithFlash('customers', 'Đã cập nhật hồ sơ khách hàng.');
            }

            throw new InvalidArgumentException('Thao tác khách hàng không hợp lệ.');
        } catch (InvalidArgumentException $exception) {
            $error = $exception->getMessage();
            if ($operation === 'save') {
                $action = empty($_POST['id']) ? 'add' : 'edit';
                $form = customerFormFromPost($_POST);
            }
        } catch (DomainException $exception) {
            $error = $exception->getMessage();
            if ($operation === 'save') {
                $action = empty($_POST['id']) ? 'add' : 'edit';
                $form = customerFormFromPost($_POST);
            }
        } catch (PDOException $exception) {
            error_log('Customer operation failed: ' . $exception->getMessage());
            $error = $exception->getCode() === '23000'
                ? 'Tên đăng nhập đã được sử dụng.'
                : 'Không thể lưu hồ sơ khách hàng do lỗi cơ sở dữ liệu.';
            if ($operation === 'save') {
                $action = empty($_POST['id']) ? 'add' : 'edit';
                $form = customerFormFromPost($_POST);
            }
        } catch (RuntimeException $exception) {
            $error = $exception->getMessage();
            if ($operation === 'save') {
                $action = empty($_POST['id']) ? 'add' : 'edit';
                $form = customerFormFromPost($_POST);
            }
        }
    }

    if ($form === null && in_array($action, ['add', 'edit'], true)) {
        if ($action === 'add') {
            $form = [
                'ID_khachHang' => null,
                'tenDangNhap' => '',
                'matKhau' => '',
                'hoTen' => '',
                'SDT' => '',
                'email' => '',
                'trangThai' => 1,
                'addresses' => [],
            ];
        } else {
            try {
                $id = appPositiveId($_GET['id'] ?? null, 'Mã khách hàng');
                $form = $model->getById($id);
                if (!$form) {
                    $error = 'Không tìm thấy khách hàng.';
                    $action = '';
                }
            } catch (InvalidArgumentException $exception) {
                $error = $exception->getMessage();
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

    function customerFormFromPost(array $post)
    {
        $form = $post;
        $form['ID_khachHang'] = $post['id'] ?? null;
        $form['addresses'] = customerFormAddresses($post['addresses'] ?? []);

        return $form;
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
            'ID_diaChi' => $read($address['ID_diaChi'] ?? ''),
            'tinhThanh' => $read($address['tinhThanh'] ?? ''),
            'phuongXa' => $read($address['phuongXa'] ?? ''),
            'duong' => $read($address['duong'] ?? ''),
            'macDinh' => $read($address['macDinh'] ?? '') === '1' ? 1 : 0,
        ];
    }

    return $rows;
}
