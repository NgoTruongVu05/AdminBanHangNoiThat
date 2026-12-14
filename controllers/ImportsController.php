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

function importsExcelWorksheetRows(array $workbook, $sheetName, array $requiredHeaders)
{
    if (!array_key_exists($sheetName, $workbook) || !$workbook[$sheetName]) {
        throw new InvalidArgumentException('Tệp Excel phải có trang tính ' . $sheetName . ' và dòng tiêu đề.');
    }

    $rows = $workbook[$sheetName];
    $headers = array_map('trim', array_map('strval', $rows[0]));
    $columns = [];
    foreach ($requiredHeaders as $header) {
        $column = array_search($header, $headers, true);
        if ($column === false) {
            throw new InvalidArgumentException('Trang tính ' . $sheetName . ' thiếu cột ' . $header . '. Hãy tải mẫu Excel mới.');
        }
        $columns[$header] = $column;
    }

    $result = [];
    foreach (array_slice($rows, 1, null, true) as $index => $row) {
        $values = [];
        foreach ($columns as $header => $column) {
            $values[$header] = trim((string) ($row[$column] ?? ''));
        }
        if (count(array_filter($values, static function ($value) {
            return $value !== '';
        })) === 0) {
            continue;
        }
        $values['_row_number'] = $index + 1;
        $result[] = $values;
    }

    return $result;
}

function importsExcelReceipts(array $workbook)
{
    $receiptRows = importsExcelWorksheetRows($workbook, 'PHIEUNHAP', [
        'ID_phieuNhap',
        'ngayNhap',
        'trangThai',
        'tongTien',
        'ID_nhaCungCap',
        'tenNhaCungCap',
    ]);
    $detailRows = importsExcelWorksheetRows($workbook, 'CHITIETPHIEUNHAP', [
        'ID_phieuNhap',
        'ID_sanPham',
        'tenSanPham',
        'soLuong',
        'donGia',
        'thanhTien',
    ]);

    if (!$receiptRows) {
        throw new InvalidArgumentException('Trang tính PHIEUNHAP chưa có phiếu nhập.');
    }

    $receipts = [];
    foreach ($receiptRows as $row) {
        $rowNumber = $row['_row_number'];
        $sourceId = appPositiveId($row['ID_phieuNhap'], 'ID_phieuNhap ở trang PHIEUNHAP, dòng ' . $rowNumber);
        if (isset($receipts[$sourceId])) {
            throw new InvalidArgumentException('ID_phieuNhap bị trùng trong trang PHIEUNHAP, dòng ' . $rowNumber . '.');
        }
        if ($row['trangThai'] !== '0') {
            throw new InvalidArgumentException('trangThai ở dòng ' . $rowNumber . ' phải là 0 (Đang nhập); phiếu hoàn tất cần được duyệt trên web.');
        }
        if ($row['tenNhaCungCap'] === '') {
            throw new InvalidArgumentException('Thiếu tenNhaCungCap ở dòng ' . $rowNumber . ' của trang PHIEUNHAP.');
        }
        if (!is_numeric($row['tongTien']) || !is_finite((float) $row['tongTien']) || (float) $row['tongTien'] < 0) {
            throw new InvalidArgumentException('tongTien ở dòng ' . $rowNumber . ' không hợp lệ.');
        }
        $receipts[$sourceId] = [
            'source_id' => $sourceId,
            'expected_total' => round((float) $row['tongTien'], 2),
            'supplier_id' => appPositiveId($row['ID_nhaCungCap'], 'ID_nhaCungCap ở dòng ' . $rowNumber),
            'supplier_name' => $row['tenNhaCungCap'],
            'date' => importsExcelDate($row['ngayNhap'], $rowNumber),
            'items' => [],
        ];
    }

    foreach ($detailRows as $row) {
        $rowNumber = $row['_row_number'];
        $sourceId = appPositiveId($row['ID_phieuNhap'], 'ID_phieuNhap ở trang CHITIETPHIEUNHAP, dòng ' . $rowNumber);
        if (!isset($receipts[$sourceId])) {
            throw new InvalidArgumentException('Chi tiết ở dòng ' . $rowNumber . ' tham chiếu ID_phieuNhap không có trong trang PHIEUNHAP.');
        }
        $productId = appPositiveId($row['ID_sanPham'], 'ID_sanPham ở dòng ' . $rowNumber);
        if ($row['tenSanPham'] === '') {
            throw new InvalidArgumentException('Thiếu tenSanPham ở dòng ' . $rowNumber . ' của trang CHITIETPHIEUNHAP.');
        }
        $quantity = filter_var($row['soLuong'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $price = $row['donGia'];
        $lineTotal = $row['thanhTien'];
        if ($quantity === false || !is_numeric($price) || !is_finite((float) $price) || (float) $price <= 0
            || !is_numeric($lineTotal) || !is_finite((float) $lineTotal) || (float) $lineTotal < 0) {
            throw new InvalidArgumentException('Số lượng, đơn giá hoặc thành tiền không hợp lệ ở trang CHITIETPHIEUNHAP, dòng ' . $rowNumber . '.');
        }
        $calculatedLineTotal = round($quantity * (float) $price, 2);
        if (round((float) $lineTotal, 2) !== $calculatedLineTotal) {
            throw new InvalidArgumentException('thanhTien ở dòng ' . $rowNumber . ' phải bằng soLuong nhân donGia.');
        }
        foreach ($receipts[$sourceId]['items'] as $existingItem) {
            if ($existingItem['product_id'] === $productId) {
                throw new InvalidArgumentException('Mỗi sản phẩm chỉ được xuất hiện một lần trong một phiếu nhập (dòng ' . $rowNumber . ').');
            }
        }

        $receipts[$sourceId]['items'][] = [
            'product_id' => $productId,
            'product_name' => $row['tenSanPham'],
            'quantity' => $quantity,
            'unit_price' => $price,
        ];
    }

    foreach ($receipts as $receipt) {
        if (!$receipt['items']) {
            throw new InvalidArgumentException('Phiếu ' . $receipt['source_id'] . ' chưa có chi tiết trong trang CHITIETPHIEUNHAP.');
        }
        $calculatedTotal = 0;
        foreach ($receipt['items'] as $item) {
            $calculatedTotal += (int) $item['quantity'] * (float) $item['unit_price'];
        }
        if (round($calculatedTotal, 2) !== $receipt['expected_total']) {
            throw new InvalidArgumentException('tongTien của phiếu ' . $receipt['source_id'] . ' không khớp tổng thanhTien trong trang CHITIETPHIEUNHAP.');
        }
        if (count($receipts) > 100) {
            throw new InvalidArgumentException('Mỗi lần chỉ được nhập tối đa 100 phiếu.');
        }
    }

    return array_values(array_map(static function ($receipt) {
        return [
            'supplier_id' => $receipt['supplier_id'],
            'supplier_name' => $receipt['supplier_name'],
            'date' => $receipt['date'],
            'items' => $receipt['items'],
        ];
    }, $receipts));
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
            $receiptHeaders = ['ID_phieuNhap', 'ngayNhap', 'trangThai', 'tongTien', 'ID_nhaCungCap', 'tenNhaCungCap'];
            $detailHeaders = ['ID_phieuNhap', 'ID_sanPham', 'tenSanPham', 'soLuong', 'donGia', 'thanhTien'];
            $receiptRows = [];
            $detailRows = [];
            if ($action === 'export-excel') {
                foreach ($model->getAll($search, $status, $searchBy) as $receiptSummary) {
                    $receipt = $model->getById((int) $receiptSummary['ID_phieuNhap']);
                    if (!$receipt) {
                        continue;
                    }
                    $receiptRows[] = [
                        (int) $receipt['ID_phieuNhap'],
                        (string) $receipt['ngayNhap'],
                        (int) $receipt['trangThai'],
                        (float) $receipt['tongTien'],
                        (int) $receipt['ID_nhaCungCap'],
                        (string) $receipt['tenNhaCungCap'],
                    ];
                    foreach ($receipt['items'] as $item) {
                        $detailRows[] = [
                            (int) $receipt['ID_phieuNhap'],
                            (int) $item['ID_sanPham'],
                            (string) $item['tenSanPham'],
                            (int) $item['soLuong'],
                            (float) $item['donGia'],
                            (float) $item['thanhTien'],
                        ];
                    }
                }
            }

            $filename = $action === 'excel-template'
                ? 'mau-nhap-kho.xlsx'
                : 'danh-sach-phieu-nhap-' . date('Ymd-His') . '.xlsx';
            $sheets = [
                'PHIEUNHAP' => [
                    'headers' => $receiptHeaders,
                    'rows' => $receiptRows,
                    'widths' => [18, 20, 14, 18, 20, 30],
                ],
                'CHITIETPHIEUNHAP' => [
                    'headers' => $detailHeaders,
                    'rows' => $detailRows,
                    'widths' => [18, 18, 32, 14, 18, 18],
                ],
            ];
            if ($action === 'excel-template') {
                $sheets['HUONGDAN'] = [
                    'headers' => ['Sheet', 'Cột', 'Quy tắc nhập', 'Ví dụ'],
                    'rows' => [
                        ['PHIEUNHAP', 'Một dòng = một phiếu', 'Nhập thông tin chung của phiếu ở đây. Không nhập sản phẩm trong sheet này.', ''],
                        ['PHIEUNHAP', 'ID_phieuNhap', 'Mã liên kết số nguyên dương, duy nhất trong file. Lặp lại mã này ở các dòng chi tiết. Hệ thống tự tạo ID thật trong CSDL.', '101'],
                        ['PHIEUNHAP', 'ngayNhap', 'Ngày từ năm 2000; định dạng YYYY-MM-DD.', '2026-12-14'],
                        ['PHIEUNHAP', 'trangThai', 'Chỉ nhập 0 (Đang nhập). Duyệt phiếu trên web sau khi nhập để cập nhật tồn kho.', '0'],
                        ['PHIEUNHAP', 'tongTien', 'Tổng thành tiền của tất cả chi tiết có cùng ID_phieuNhap.', '900000'],
                        ['PHIEUNHAP', 'ID_nhaCungCap / tenNhaCungCap', 'Nhập ID và đúng tên nhà cung cấp đang hoạt động trong hệ thống.', '<ID NCC> / <Tên NCC>'],
                        ['CHITIETPHIEUNHAP', 'Một dòng = một sản phẩm', 'Muốn thêm nhiều sản phẩm vào một phiếu, thêm nhiều dòng và lặp lại ID_phieuNhap.', ''],
                        ['CHITIETPHIEUNHAP', 'ID_phieuNhap', 'Phải khớp với ID_phieuNhap trên sheet PHIEUNHAP.', '101'],
                        ['CHITIETPHIEUNHAP', 'ID_sanPham / tenSanPham', 'Nhập ID và đúng tên sản phẩm; sản phẩm phải thuộc nhà cung cấp của phiếu.', '<ID SP> / <Tên SP>'],
                        ['CHITIETPHIEUNHAP', 'soLuong', 'Số nguyên lớn hơn 0.', '2'],
                        ['CHITIETPHIEUNHAP', 'donGia', 'Đơn giá nhập thực tế từ nhà cung cấp, không phải giá bán của sản phẩm.', '200000'],
                        ['CHITIETPHIEUNHAP', 'thanhTien', 'Bằng soLuong × donGia.', '400000'],
                        ['Ví dụ chi tiết', 'Sản phẩm 1', 'Hai dòng dưới cùng thuộc phiếu 101; tổng tongTien ở PHIEUNHAP là 900000.', '101 | <ID SP 1> | <Tên SP 1> | 2 | 200000 | 400000'],
                        ['Ví dụ chi tiết', 'Sản phẩm 2', 'Thêm một dòng cho sản phẩm khác nhưng vẫn cùng ID phiếu 101.', '101 | <ID SP 2> | <Tên SP 2> | 1 | 500000 | 500000'],
                    ],
                    'widths' => [26, 34, 76, 62],
                ];
            }
            XlsxWorkbook::sendWorkbookDownload($filename, $sheets);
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

                $workbook = XlsxWorkbook::readWorkbook($file['tmp_name']);
                $count = $model->importPendingReceipts(importsExcelReceipts($workbook));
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
