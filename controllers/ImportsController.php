<?php

require_once __DIR__ . '/ControllerHelpers.php';
require_once __DIR__ . '/../models/ImportsModel.php';
require_once __DIR__ . '/../models/SupplierModel.php';
require_once __DIR__ . '/../models/XlsxWorkbook.php';

function importsExcelDate($value, $rowNumber)
{
    $value = trim((string) $value);
    if ($value === '') {
        throw new InvalidArgumentException('Dòng ' . $rowNumber . ': thiếu ngày nhập.');
    }

    if (is_numeric($value)) {
        $serial = (float) $value;
        if ($serial < 1 || $serial > 100000) {
            throw new InvalidArgumentException('Dòng ' . $rowNumber . ': ngày nhập Excel không hợp lệ.');
        }
        $date = (new DateTimeImmutable('1899-12-30'))->modify('+' . (int) floor($serial) . ' days');
        if ($date < new DateTimeImmutable('2000-01-01')) {
            throw new InvalidArgumentException('Dòng ' . $rowNumber . ': ngày nhập quá cũ hoặc không hợp lệ. Hãy nhập ngày đầy đủ, ví dụ 2026-12-07.');
        }
        return $date->format('Y-m-d');
    }

    foreach (['!Y-m-d', '!d/m/Y'] as $format) {
        $date = DateTimeImmutable::createFromFormat($format, $value);
        if ($date && $date->format(substr($format, 1)) === $value) {
            if ($date < new DateTimeImmutable('2000-01-01')) {
                throw new InvalidArgumentException('Dòng ' . $rowNumber . ': ngày nhập quá cũ hoặc không hợp lệ. Hãy nhập ngày đầy đủ, ví dụ 2026-12-07.');
            }
            return $date->format('Y-m-d');
        }
    }

    throw new InvalidArgumentException('Dòng ' . $rowNumber . ': ngày nhập phải có dạng YYYY-MM-DD hoặc DD/MM/YYYY.');
}

function importsExcelReceipts(array $rows)
{
    if (!$rows) {
        throw new InvalidArgumentException('Tệp Excel chưa có dòng tiêu đề.');
    }

    $requiredHeaders = [
        'Mã nhóm phiếu',
        'Ngày nhập (YYYY-MM-DD)',
        'Mã nhà cung cấp',
        'Mã sản phẩm',
        'Số lượng',
        'Đơn giá',
    ];
    $headers = array_map(static function ($value) {
        return trim((string) $value);
    }, $rows[0]);
    $columns = [];
    foreach ($requiredHeaders as $header) {
        $column = array_search($header, $headers, true);
        if ($column === false) {
            throw new InvalidArgumentException('Thiếu cột bắt buộc trong Excel: ' . $header . '. Hãy tải mẫu Excel để nhập đúng định dạng.');
        }
        $columns[$header] = $column;
    }

    $receipts = [];
    foreach (array_slice($rows, 1, null, true) as $index => $row) {
        $rowNumber = $index + 1;
        $values = [];
        foreach ($columns as $key => $column) {
            $values[$key] = trim((string) ($row[$column] ?? ''));
        }
        if (count(array_filter($values, static function ($value) {
            return $value !== '';
        })) === 0) {
            continue;
        }

        $group = $values['Mã nhóm phiếu'];
        if ($group === '') {
            throw new InvalidArgumentException('Dòng ' . $rowNumber . ': thiếu mã nhóm phiếu.');
        }
        $date = importsExcelDate($values['Ngày nhập (YYYY-MM-DD)'], $rowNumber);
        $supplierId = appPositiveId(preg_replace('/^NCC/i', '', $values['Mã nhà cung cấp']), 'Mã nhà cung cấp ở dòng ' . $rowNumber);
        $productId = appPositiveId(preg_replace('/^SP/i', '', $values['Mã sản phẩm']), 'Mã sản phẩm ở dòng ' . $rowNumber);

        if (!isset($receipts[$group])) {
            $receipts[$group] = [
                'supplier_id' => $supplierId,
                'date' => $date,
                'items' => [],
            ];
        } elseif ($receipts[$group]['supplier_id'] !== $supplierId || $receipts[$group]['date'] !== $date) {
            throw new InvalidArgumentException('Dòng ' . $rowNumber . ': các dòng cùng mã nhóm phiếu phải có cùng ngày và nhà cung cấp.');
        }

        $receipts[$group]['items'][] = [
            'product_id' => $productId,
            'quantity' => $values['Số lượng'],
            'unit_price' => $values['Đơn giá'],
        ];
        if (count($receipts) > 100) {
            throw new InvalidArgumentException('Mỗi lần chỉ được nhập tối đa 100 phiếu.');
        }
    }

    if (!$receipts) {
        throw new InvalidArgumentException('Tệp Excel không có dòng dữ liệu để nhập.');
    }

    return array_values($receipts);
}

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

    if ($_SERVER['REQUEST_METHOD'] === 'GET' && in_array($action, ['export-excel', 'excel-template'], true)) {
        try {
            $headers = $action === 'excel-template'
                ? [
                    'Mã nhóm phiếu',
                    'Ngày nhập (YYYY-MM-DD)',
                    'Mã nhà cung cấp',
                    'Mã sản phẩm',
                    'Số lượng',
                    'Đơn giá',
                ]
                : [
                    'Mã nhóm phiếu',
                    'Ngày nhập (YYYY-MM-DD)',
                    'Mã nhà cung cấp',
                    'Tên nhà cung cấp',
                    'Mã sản phẩm',
                    'Tên sản phẩm',
                    'Số lượng',
                    'Đơn giá',
                    'Thành tiền',
                    'Trạng thái',
                ];
            $rows = [];
            if ($action === 'export-excel') {
                foreach ($model->getAll($search, $status, $searchBy) as $receiptSummary) {
                    $receipt = $model->getById((int) $receiptSummary['ID_phieuNhap']);
                    if (!$receipt) {
                        continue;
                    }
                    foreach ($receipt['items'] as $item) {
                        $rows[] = [
                            'PN' . (int) $receipt['ID_phieuNhap'],
                            (string) $receipt['ngayNhap'],
                            (int) $receipt['ID_nhaCungCap'],
                            (string) $receipt['tenNhaCungCap'],
                            (int) $item['ID_sanPham'],
                            (string) $item['tenSanPham'],
                            (int) $item['soLuong'],
                            (float) $item['donGia'],
                            (float) $item['thanhTien'],
                            (int) $receipt['trangThai'] === 1 ? 'Đã hoàn tất' : 'Đang nhập',
                        ];
                    }
                }
            }

            $filename = $action === 'excel-template'
                ? 'mau-nhap-kho.xlsx'
                : 'danh-sach-phieu-nhap-' . date('Ymd-His') . '.xlsx';
            XlsxWorkbook::sendDownload($filename, $headers, $rows);
            exit;
        } catch (RuntimeException $exception) {
            $error = $exception->getMessage();
        } catch (PDOException $exception) {
            error_log('Import Excel export failed: ' . $exception->getMessage());
            $error = 'Không thể xuất Excel do lỗi cơ sở dữ liệu.';
        }
    }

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

            if ($operation === 'import-excel') {
                $file = $_FILES['excel_file'] ?? null;
                if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                    throw new InvalidArgumentException('Vui lòng chọn tệp Excel XLSX hợp lệ để nhập.');
                }
                if ((int) ($file['size'] ?? 0) > 10 * 1024 * 1024) {
                    throw new InvalidArgumentException('Tệp Excel không được vượt quá 10 MB.');
                }
                if (strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION)) !== 'xlsx') {
                    throw new InvalidArgumentException('Chỉ hỗ trợ tệp Excel định dạng .xlsx.');
                }
                if (!is_uploaded_file((string) ($file['tmp_name'] ?? ''))) {
                    throw new InvalidArgumentException('Tệp tải lên không hợp lệ. Vui lòng chọn lại tệp.');
                }

                $rows = XlsxWorkbook::readFirstSheet($file['tmp_name']);
                $count = $model->importPendingReceipts(importsExcelReceipts($rows));
                appRedirectWithFlash(
                    'imports',
                    'Đã nhập ' . $count . ' phiếu từ Excel ở trạng thái đang nhập. Tồn kho chưa thay đổi.'
                );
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
        'importSuppliers' => $supplierModel->getActiveOptions(
            $action === 'edit' && $form ? ($form['ID_nhaCungCap'] ?? null) : null
        ),
        'selectedReceipt' => $selectedReceipt,
        'importError' => $error,
        'importMessage' => appConsumeFlash(),
        'csrfToken' => appCsrfToken(),
    ];
}
