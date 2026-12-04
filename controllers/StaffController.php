<?php

require_once __DIR__ . '/ControllerHelpers.php';
require_once __DIR__ . '/../models/StaffModel.php';

function handleStaffPage(PDO $pdo)
{
    $model = new StaffModel($pdo);
    $error = '';
    $read = static function ($value) {
        return is_scalar($value) ? trim((string) $value) : '';
    };
    $search = $read($_GET['search'] ?? '');
    $status = $read($_GET['status'] ?? '');
    if (!in_array($status, ['', 'active', 'locked', 'none'], true)) {
        $status = '';
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        try {
            appVerifyCsrfToken($_POST['csrf_token'] ?? null);
            if ($read($_POST['operation'] ?? '') !== 'toggle-status') {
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
            error_log('Staff status update failed: ' . $exception->getMessage());
            $error = 'Không thể cập nhật trạng thái nhân viên do lỗi cơ sở dữ liệu.';
        } catch (RuntimeException $exception) {
            $error = $exception->getMessage();
        }
    }

    try {
        $staff = $model->getAll($search, $status);
    } catch (PDOException $exception) {
        error_log('Staff list failed: ' . $exception->getMessage());
        throw $exception;
    }

    return [
        'staff' => $staff,
        'staffSearch' => $search,
        'staffStatus' => $status,
        'staffError' => $error,
        'staffMessage' => appConsumeFlash(),
        'csrfToken' => appCsrfToken(),
    ];
}
