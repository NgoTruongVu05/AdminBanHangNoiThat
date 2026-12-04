<?php

require_once __DIR__ . '/ControllerHelpers.php';
require_once __DIR__ . '/../models/SupplierModel.php';

function handleSuppliersPage(PDO $pdo)
{
    $model = new SupplierModel($pdo);
    $error = '';
    $form = null;
    $action = $_GET['action'] ?? '';
    $search = trim((string) ($_GET['search'] ?? ''));
    $searchBy = (string) ($_GET['search_by'] ?? 'identity');
    if (!in_array($searchBy, ['identity', 'contact', 'all'], true)) {
        $searchBy = 'identity';
    }
    $status = (string) ($_GET['status'] ?? '');

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        try {
            appVerifyCsrfToken($_POST['csrf_token'] ?? null);
            $operation = $_POST['operation'] ?? '';
            if ($operation === 'save') {
                $id = empty($_POST['id']) ? null : appPositiveId($_POST['id'], 'Mã nhà cung cấp');
                $model->save($_POST, $id);
                appRedirectWithFlash('suppliers', $id === null ? 'Đã thêm nhà cung cấp.' : 'Đã cập nhật nhà cung cấp.');
            }

            $id = appPositiveId($_POST['id'] ?? null, 'Mã nhà cung cấp');
            if ($operation === 'toggle-status') {
                $supplier = $model->getById($id);
                if (!$supplier) {
                    throw new InvalidArgumentException('Không tìm thấy nhà cung cấp.');
                }
                $model->updateStatus($id, (int) $supplier['trangThai'] === 1 ? 0 : 1);
                appRedirectWithFlash('suppliers', 'Đã cập nhật trạng thái nhà cung cấp.');
            }
            if ($operation === 'delete') {
                $model->deleteUnused($id);
                appRedirectWithFlash('suppliers', 'Đã xóa nhà cung cấp.');
            }

            throw new InvalidArgumentException('Thao tác nhà cung cấp không hợp lệ.');
        } catch (InvalidArgumentException $exception) {
            $error = $exception->getMessage();
            if (($_POST['operation'] ?? '') === 'save') {
                $action = empty($_POST['id']) ? 'add' : 'edit';
                $form = $_POST;
                $form['ID_nhaCungCap'] = $_POST['id'] ?? null;
            }
        } catch (DomainException $exception) {
            $error = $exception->getMessage();
        } catch (PDOException $exception) {
            error_log('Supplier operation failed: ' . $exception->getMessage());
            $error = 'Không thể lưu thay đổi nhà cung cấp do lỗi cơ sở dữ liệu.';
        } catch (RuntimeException $exception) {
            $error = $exception->getMessage();
        }
    }

    if ($form === null && in_array($action, ['add', 'edit'], true)) {
        if ($action === 'add') {
            $form = [
                'ID_nhaCungCap' => null,
                'tenNhaCungCap' => '',
                'tinhThanh' => '',
                'phuongXa' => '',
                'duong' => '',
                'sdt' => '',
            ];
        } else {
            try {
                $id = appPositiveId($_GET['id'] ?? null, 'Mã nhà cung cấp');
                $form = $model->getById($id);
                if (!$form) {
                    $error = 'Không tìm thấy nhà cung cấp.';
                    $action = '';
                }
            } catch (InvalidArgumentException $exception) {
                $error = $exception->getMessage();
                $action = '';
            }
        }
    }

    try {
        $suppliers = $model->getAll($search, $status, $searchBy);
    } catch (PDOException $exception) {
        error_log('Supplier list failed: ' . $exception->getMessage());
        throw $exception;
    }

    return [
        'suppliers' => $suppliers,
        'supplierSearch' => $search,
        'supplierSearchBy' => $searchBy,
        'supplierStatus' => $status,
        'supplierAction' => $action,
        'supplierForm' => $form,
        'supplierError' => $error,
        'supplierMessage' => appConsumeFlash(),
        'csrfToken' => appCsrfToken(),
    ];
}
