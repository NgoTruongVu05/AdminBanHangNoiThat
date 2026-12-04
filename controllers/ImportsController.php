<?php

require_once __DIR__ . '/ControllerHelpers.php';
require_once __DIR__ . '/../models/ImportsModel.php';
require_once __DIR__ . '/../models/SupplierModel.php';

function handleImportsPage(PDO $pdo)
{
    $model = new ImportsModel($pdo);
    $supplierModel = new SupplierModel($pdo);
    $error = '';
    $action = $_GET['action'] ?? '';
    $search = trim((string) ($_GET['search'] ?? ''));
    $searchBy = (string) ($_GET['search_by'] ?? 'all');
    if (!in_array($searchBy, ['all', 'id', 'supplier'], true)) {
        $searchBy = 'all';
    }
    $status = (string) ($_GET['status'] ?? '');
    $form = null;
    $formItems = [];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        try {
            appVerifyCsrfToken($_POST['csrf_token'] ?? null);
            $operation = $_POST['operation'] ?? '';
            $id = empty($_POST['id']) ? null : appPositiveId($_POST['id'], 'Mã phiếu nhập');

            if ($operation === 'save') {
                $date = trim((string) ($_POST['ngayNhap'] ?? ''));
                $dateValue = DateTime::createFromFormat('!Y-m-d', $date);
                if (!$dateValue || $dateValue->format('Y-m-d') !== $date) {
                    throw new InvalidArgumentException('Ngày nhập không hợp lệ.');
                }

                $supplierId = appPositiveId($_POST['ID_nhaCungCap'] ?? null, 'Nhà cung cấp');
                $productIds = $_POST['product_id'] ?? [];
                $quantities = $_POST['quantity'] ?? [];
                $prices = $_POST['unit_price'] ?? [];
                if (!is_array($productIds) || !is_array($quantities) || !is_array($prices)
                    || count($productIds) !== count($quantities) || count($productIds) !== count($prices)) {
                    throw new InvalidArgumentException('Danh sách sản phẩm không hợp lệ.');
                }

                $items = [];
                foreach ($productIds as $index => $productId) {
                    if (trim((string) $productId) === '' && trim((string) ($quantities[$index] ?? '')) === ''
                        && trim((string) ($prices[$index] ?? '')) === '') {
                        continue;
                    }
                    $items[] = [
                        'product_id' => $productId,
                        'quantity' => $quantities[$index] ?? null,
                        'unit_price' => $prices[$index] ?? null,
                    ];
                }

                if ($id === null) {
                    $model->create($supplierId, $date, $items);
                    appRedirectWithFlash('imports', 'Đã tạo phiếu nhập ở trạng thái đang nhập.');
                }

                $model->updatePending($id, $supplierId, $date, $items);
                appRedirectWithFlash('imports', 'Đã cập nhật phiếu nhập.');
            }

            if ($operation === 'approve') {
                $model->approve(appPositiveId($_POST['id'] ?? null, 'Mã phiếu nhập'));
                appRedirectWithFlash('imports', 'Đã duyệt phiếu nhập và cập nhật tồn kho.');
            }

            throw new InvalidArgumentException('Thao tác phiếu nhập không hợp lệ.');
        } catch (InvalidArgumentException $exception) {
            $error = $exception->getMessage();
            if (($_POST['operation'] ?? '') === 'save') {
                $action = empty($_POST['id']) ? 'create' : 'edit';
                $form = $_POST;
                $form['ID_phieuNhap'] = $_POST['id'] ?? null;
                $formItems = [];
                foreach ((array) ($_POST['product_id'] ?? []) as $index => $productId) {
                    $formItems[] = [
                        'ID_sanPham' => $productId,
                        'soLuong' => $_POST['quantity'][$index] ?? '',
                        'donGia' => $_POST['unit_price'][$index] ?? '',
                    ];
                }
            }
        } catch (DomainException $exception) {
            $error = $exception->getMessage();
        } catch (PDOException $exception) {
            error_log('Import operation failed: ' . $exception->getMessage());
            $error = 'Không thể lưu phiếu nhập do lỗi cơ sở dữ liệu.';
        } catch (RuntimeException $exception) {
            $error = $exception->getMessage();
        }
    }

    if ($form === null && in_array($action, ['create', 'edit'], true)) {
        if ($action === 'create') {
            $form = [
                'ID_phieuNhap' => null,
                'ngayNhap' => date('Y-m-d'),
                'ID_nhaCungCap' => '',
            ];
            $formItems = [['ID_sanPham' => '', 'soLuong' => '', 'donGia' => '']];
        } else {
            try {
                $id = appPositiveId($_GET['id'] ?? null, 'Mã phiếu nhập');
                $form = $model->getById($id);
                if (!$form) {
                    $error = 'Không tìm thấy phiếu nhập.';
                    $action = '';
                } elseif ((int) $form['trangThai'] !== 0) {
                    $error = 'Chỉ được chỉnh sửa phiếu đang nhập.';
                    $action = '';
                    $form = null;
                } else {
                    $formItems = $form['items'];
                }
            } catch (InvalidArgumentException $exception) {
                $error = $exception->getMessage();
                $action = '';
            }
        }
    }

    $receipts = $model->getAll($search, $status, $searchBy);
    $selectedReceipt = null;
    if ($receipts) {
        $requestedId = $_GET['id'] ?? $receipts[0]['ID_phieuNhap'];
        try {
            $selectedId = appPositiveId($requestedId, 'Mã phiếu nhập');
            foreach ($receipts as $receipt) {
                if ((int) $receipt['ID_phieuNhap'] === $selectedId) {
                    $selectedReceipt = $model->getById($selectedId);
                    break;
                }
            }
            if ($selectedReceipt === null) {
                $selectedReceipt = $model->getById((int) $receipts[0]['ID_phieuNhap']);
            }
        } catch (InvalidArgumentException $exception) {
            $error = $exception->getMessage();
            $selectedReceipt = $model->getById((int) $receipts[0]['ID_phieuNhap']);
        }
    }

    return [
        'imports' => $receipts,
        'importSearch' => $search,
        'importSearchBy' => $searchBy,
        'importStatus' => $status,
        'importAction' => $action,
        'importForm' => $form,
        'importFormItems' => $formItems,
        'importProducts' => $model->getProductOptions(),
        'importSuppliers' => $supplierModel->getActiveOptions(),
        'selectedReceipt' => $selectedReceipt,
        'importError' => $error,
        'importMessage' => appConsumeFlash(),
        'csrfToken' => appCsrfToken(),
    ];
}
