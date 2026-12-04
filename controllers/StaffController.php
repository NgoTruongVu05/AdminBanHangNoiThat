<?php

require_once __DIR__ . '/ControllerHelpers.php';
require_once __DIR__ . '/../models/StaffModel.php';

function handleStaffPage(PDO $pdo)
{
    $model = new StaffModel($pdo);
    $error = '';
    $staffForm = [];
    $showStaffForm = false;
    $editStaffForm = [];
    $showEditStaffForm = false;
    $read = static function ($value) {
        return is_scalar($value) ? trim((string) $value) : '';
    };
    $search = $read($_GET['search'] ?? '');
    $searchBy = $read($_GET['search_by'] ?? 'identity');
    if (!in_array($searchBy, ['identity', 'contact', 'all'], true)) {
        $searchBy = 'identity';
    }
    $status = $read($_GET['status'] ?? '');
    if (!in_array($status, ['', 'active', 'locked', 'none'], true)) {
        $status = '';
    }
    $role = $read($_GET['role'] ?? '');
    if (!in_array($role, ['', '0', '1'], true)) {
        $role = '';
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $operation = $read($_POST['operation'] ?? '');
        try {
            appVerifyCsrfToken($_POST['csrf_token'] ?? null);

            if ($operation === 'create') {
                $newStaff = $model->validateNewStaff($_POST);
                if ($model->usernameExists($newStaff['tenDangNhap'])) {
                    throw new InvalidArgumentException('Tên đăng nhập đã được sử dụng.');
                }

                $passwordHash = password_hash($newStaff['matKhau'], PASSWORD_DEFAULT);
                if ($passwordHash === false) {
                    throw new RuntimeException('Không thể bảo vệ mật khẩu. Vui lòng thử lại.');
                }

                $model->create($newStaff, $passwordHash);
                appRedirectWithFlash('staff', 'Đã thêm nhân viên và tài khoản đăng nhập.');
            }

            if ($operation === 'update') {
                $cccd = $read($_POST['CCCD'] ?? '');
                if ($cccd === '' || strlen($cccd) > 20) {
                    throw new InvalidArgumentException('Mã CCCD nhân viên không hợp lệ.');
                }

                $model->updateInfo($cccd, $model->validateStaffDetails($_POST));
                appRedirectWithFlash('staff', 'Đã cập nhật thông tin nhân viên.');
            }

            if ($operation !== 'toggle-status') {
                throw new InvalidArgumentException('Thao tác nhân viên không hợp lệ.');
            }
            $cccd = $read($_POST['CCCD'] ?? '');
            if ($cccd === '' || strlen($cccd) > 20) {
                throw new InvalidArgumentException('Mã CCCD nhân viên không hợp lệ.');
            }

            $status = $model->toggleStatus($cccd);
            appRedirectWithFlash('staff', $status === 0 ? 'Đã khóa nhân viên.' : 'Đã mở khóa nhân viên.');
        } catch (InvalidArgumentException $exception) {
            $error = $exception->getMessage();
        } catch (PDOException $exception) {
            error_log('Staff operation failed: ' . $exception->getMessage());
            $error = $operation === 'create' && $exception->getCode() === '23000'
                ? 'CCCD hoặc tên đăng nhập đã được sử dụng.'
                : ($operation === 'create'
                    ? 'Không thể thêm nhân viên do lỗi cơ sở dữ liệu.'
                    : ($operation === 'update'
                        ? 'Không thể cập nhật thông tin nhân viên do lỗi cơ sở dữ liệu.'
                        : 'Không thể cập nhật trạng thái nhân viên do lỗi cơ sở dữ liệu.'));
        } catch (RuntimeException $exception) {
            $error = $exception->getMessage();
        }

        if ($operation === 'create') {
            $staffForm = [
                'tenDangNhap' => $read($_POST['tenDangNhap'] ?? ''),
                'CCCD' => $read($_POST['CCCD'] ?? ''),
                'hoTen' => $read($_POST['hoTen'] ?? ''),
                'sdt' => $read($_POST['sdt'] ?? ''),
                'email' => $read($_POST['email'] ?? ''),
                'vaiTro' => in_array($read($_POST['vaiTro'] ?? '0'), ['0', '1'], true)
                    ? $read($_POST['vaiTro'] ?? '0')
                    : '0',
            ];
            $showStaffForm = true;
        } elseif ($operation === 'update') {
            $editRole = $read($_POST['vaiTro'] ?? '0');
            $editStaffForm = [
                'CCCD' => $read($_POST['CCCD'] ?? ''),
                'hoTen' => $read($_POST['hoTen'] ?? ''),
                'sdt' => $read($_POST['sdt'] ?? ''),
                'email' => $read($_POST['email'] ?? ''),
                'vaiTro' => in_array($editRole, ['0', '1'], true) ? $editRole : '0',
            ];
            $showEditStaffForm = true;
        }
    }

    try {
        $staff = $model->getAll($search, $status, $searchBy, $role);
    } catch (PDOException $exception) {
        error_log('Staff list failed: ' . $exception->getMessage());
        throw $exception;
    }

    return [
        'staff' => $staff,
        'staffSearch' => $search,
        'staffSearchBy' => $searchBy,
        'staffStatus' => $status,
        'staffRole' => $role,
        'staffForm' => $staffForm,
        'showStaffForm' => $showStaffForm,
        'editStaffForm' => $editStaffForm,
        'showEditStaffForm' => $showEditStaffForm,
        'staffError' => $error,
        'staffMessage' => appConsumeFlash(),
        'csrfToken' => appCsrfToken(),
    ];
}
