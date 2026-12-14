<?php

class ImportsModel
{
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function getAll($search = '', $status = '', $searchBy = 'all')
    {
        $sql = 'SELECT pn.ID_phieuNhap, pn.ngayNhap, pn.trangThai, pn.tongTien,
                       ncc.tenNhaCungCap,
                       COALESCE(NULLIF(ct.tongChiTiet, 0), pn.tongTien, 0) AS tongTienHienThi,
                       COALESCE(ct.soMatHang, 0) AS soMatHang
                FROM PHIEUNHAP pn
                LEFT JOIN NHACUNGCAP ncc ON ncc.ID_nhaCungCap = pn.ID_nhaCungCap
                LEFT JOIN (
                    SELECT ID_phieuNhap, SUM(thanhTien) AS tongChiTiet, COUNT(*) AS soMatHang
                    FROM CHITIETPHIEUNHAP GROUP BY ID_phieuNhap
                ) ct ON ct.ID_phieuNhap = pn.ID_phieuNhap
                WHERE 1 = 1';
        $params = [];

        if ($search !== '') {
            $needle = '%' . $search . '%';
            if ($searchBy === 'id') {
                $sql .= ' AND (CAST(pn.ID_phieuNhap AS CHAR) LIKE :id_search
                          OR CONCAT(\'PN\', pn.ID_phieuNhap) LIKE :receipt_search)';
                $params['id_search'] = $needle;
                $params['receipt_search'] = $needle;
            } elseif ($searchBy === 'supplier') {
                $sql .= ' AND ncc.tenNhaCungCap LIKE :supplier_search';
                $params['supplier_search'] = $needle;
            } else {
                $sql .= ' AND (CAST(pn.ID_phieuNhap AS CHAR) LIKE :id_search
                          OR CONCAT(\'PN\', pn.ID_phieuNhap) LIKE :receipt_search
                          OR ncc.tenNhaCungCap LIKE :supplier_search)';
                $params['id_search'] = $needle;
                $params['receipt_search'] = $needle;
                $params['supplier_search'] = $needle;
            }
        }

        if ($status !== '' && in_array($status, ['0', '1'], true)) {
            $sql .= ' AND pn.trangThai = :status';
            $params['status'] = (int) $status;
        }

        $sql .= ' ORDER BY pn.ID_phieuNhap DESC';
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);

        return $statement->fetchAll();
    }

    public function getById($id)
    {
        $statement = $this->pdo->prepare(
            'SELECT pn.ID_phieuNhap, pn.ngayNhap, pn.trangThai, pn.tongTien, pn.ID_nhaCungCap,
                    ncc.tenNhaCungCap
             FROM PHIEUNHAP pn
             LEFT JOIN NHACUNGCAP ncc ON ncc.ID_nhaCungCap = pn.ID_nhaCungCap
             WHERE pn.ID_phieuNhap = :id'
        );
        $statement->execute(['id' => $id]);
        $receipt = $statement->fetch();

        if (!$receipt) {
            return null;
        }

        $details = $this->pdo->prepare(
            'SELECT ct.ID_sanPham, sp.tenSanPham, ct.soLuong, ct.donGia, ct.thanhTien
             FROM CHITIETPHIEUNHAP ct
             INNER JOIN SANPHAM sp ON sp.ID_sanPham = ct.ID_sanPham
             WHERE ct.ID_phieuNhap = :id ORDER BY sp.tenSanPham'
        );
        $details->execute(['id' => $id]);
        $receipt['items'] = $details->fetchAll();

        return $receipt;
    }

    public function getProductOptions()
    {
        $statement = $this->pdo->query(
            'SELECT ID_sanPham, ID_nhaCungCap, tenSanPham, donGia FROM SANPHAM
             WHERE COALESCE(trangThai, 1) <> 0 ORDER BY tenSanPham'
        );

        return $statement->fetchAll();
    }

    public function create($supplierId, $date, $items)
    {
        $this->pdo->beginTransaction();
        try {
            $this->assertSupplierActive($supplierId);
            $total = $this->validateItems($items, $supplierId);
            $statement = $this->pdo->prepare(
                'INSERT INTO PHIEUNHAP (ngayNhap, trangThai, tongTien, ID_nhaCungCap)
                 VALUES (:date, 0, :total, :supplier)'
            );
            $statement->execute(['date' => $date, 'total' => $total, 'supplier' => $supplierId]);
            $receiptId = (int) $this->pdo->lastInsertId();
            $this->insertDetails($receiptId, $items);
            $this->pdo->commit();

            return $receiptId;
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $error;
        }
    }

    public function importPendingReceipts(array $receipts)
    {
        if (!$receipts || count($receipts) > 100) {
            throw new InvalidArgumentException('Tệp Excel phải có từ 1 đến 100 phiếu nhập.');
        }

        $this->pdo->beginTransaction();
        try {
            $insert = $this->pdo->prepare(
                'INSERT INTO PHIEUNHAP (ngayNhap, trangThai, tongTien, ID_nhaCungCap)
                 VALUES (:date, 0, :total, :supplier)'
            );

            foreach ($receipts as $receipt) {
                $supplierId = filter_var($receipt['supplier_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                $date = (string) ($receipt['date'] ?? '');
                $items = $receipt['items'] ?? null;
                if ($supplierId === false || !is_array($items)) {
                    throw new InvalidArgumentException('Thông tin nhà cung cấp hoặc sản phẩm trong Excel không hợp lệ.');
                }

                $this->assertSupplierActive($supplierId, $receipt['supplier_name'] ?? null);
                $total = $this->validateItems($items, $supplierId);
                $insert->execute(['date' => $date, 'total' => $total, 'supplier' => $supplierId]);
                $receiptId = (int) $this->pdo->lastInsertId();
                $this->insertDetails($receiptId, $items);
            }

            $this->pdo->commit();
            return count($receipts);
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $error;
        }
    }

    public function updatePending($id, $supplierId, $date, $items)
    {
        $this->pdo->beginTransaction();
        try {
            $receipt = $this->lockReceipt($id);
            if (!$receipt || (int) $receipt['trangThai'] !== 0) {
                throw new DomainException('Chỉ được chỉnh sửa phiếu đang nhập.');
            }
            if ((int) $supplierId !== (int) $receipt['ID_nhaCungCap']) {
                $this->assertSupplierActive($supplierId);
            }
            $total = $this->validateItems($items, $supplierId);

            $update = $this->pdo->prepare(
                'UPDATE PHIEUNHAP SET ngayNhap = :date, tongTien = :total, ID_nhaCungCap = :supplier
                 WHERE ID_phieuNhap = :id'
            );
            $update->execute([
                'date' => $date,
                'total' => $total,
                'supplier' => $supplierId,
                'id' => $id,
            ]);

            $delete = $this->pdo->prepare('DELETE FROM CHITIETPHIEUNHAP WHERE ID_phieuNhap = :id');
            $delete->execute(['id' => $id]);
            $this->insertDetails($id, $items);
            $this->pdo->commit();
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $error;
        }
    }

    public function approve($id)
    {
        $this->pdo->beginTransaction();
        try {
            $receipt = $this->lockReceipt($id);
            if (!$receipt || (int) $receipt['trangThai'] !== 0) {
                throw new DomainException('Chỉ được duyệt phiếu đang nhập.');
            }

            $details = $this->pdo->prepare(
                'SELECT ID_sanPham, soLuong FROM CHITIETPHIEUNHAP
                 WHERE ID_phieuNhap = :id ORDER BY ID_sanPham'
            );
            $details->execute(['id' => $id]);
            $items = $details->fetchAll();
            if (!$items) {
                throw new DomainException('Phiếu nhập chưa có sản phẩm.');
            }

            $stock = $this->pdo->prepare(
                'SELECT soLuong FROM SANPHAM WHERE ID_sanPham = :id FOR UPDATE'
            );
            $updateStock = $this->pdo->prepare(
                'UPDATE SANPHAM SET soLuong = COALESCE(soLuong, 0) + :quantity
                 WHERE ID_sanPham = :id'
            );
            foreach ($items as $item) {
                $stock->execute(['id' => $item['ID_sanPham']]);
                if ($stock->fetch() === false) {
                    throw new DomainException('Không tìm thấy sản phẩm trong phiếu nhập.');
                }
                $updateStock->execute([
                    'quantity' => (int) $item['soLuong'],
                    'id' => $item['ID_sanPham'],
                ]);
            }

            $updateReceipt = $this->pdo->prepare(
                'UPDATE PHIEUNHAP SET trangThai = 1 WHERE ID_phieuNhap = :id'
            );
            $updateReceipt->execute(['id' => $id]);
            $this->pdo->commit();
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $error;
        }
    }

    private function lockReceipt($id)
    {
        $statement = $this->pdo->prepare(
            'SELECT ID_phieuNhap, trangThai, ID_nhaCungCap
             FROM PHIEUNHAP WHERE ID_phieuNhap = :id FOR UPDATE'
        );
        $statement->execute(['id' => $id]);
        $receipt = $statement->fetch();

        return $receipt ?: null;
    }

    private function assertSupplierActive($supplierId, $expectedName = null)
    {
        $statement = $this->pdo->prepare(
            'SELECT tenNhaCungCap FROM NHACUNGCAP WHERE ID_nhaCungCap = :id AND trangThai = 1'
        );
        $statement->execute(['id' => $supplierId]);
        $supplierName = $statement->fetchColumn();
        if ($supplierName === false) {
            throw new InvalidArgumentException('Nhà cung cấp không tồn tại hoặc đang bị khóa.');
        }
        if ($expectedName !== null && trim((string) $expectedName) !== trim((string) $supplierName)) {
            throw new InvalidArgumentException('Tên nhà cung cấp trong Excel không khớp với ID_nhaCungCap.');
        }
    }

    private function validateItems($items, $supplierId)
    {
        if (!$items) {
            throw new InvalidArgumentException('Vui lòng thêm ít nhất một sản phẩm.');
        }

        $productIds = [];
        $total = 0;
        $productCheck = $this->pdo->prepare(
            'SELECT ID_sanPham, tenSanPham FROM SANPHAM
             WHERE ID_sanPham = :id AND ID_nhaCungCap = :supplier AND COALESCE(trangThai, 1) <> 0'
        );
        foreach ($items as $item) {
            $productId = filter_var($item['product_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $quantity = filter_var($item['quantity'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $price = $item['unit_price'] ?? null;
            if ($productId === false || $quantity === false || !is_numeric($price) || (float) $price <= 0) {
                throw new InvalidArgumentException('Sản phẩm, số lượng hoặc đơn giá không hợp lệ.');
            }
            if (isset($productIds[$productId])) {
                throw new InvalidArgumentException('Mỗi sản phẩm chỉ được xuất hiện một lần trong phiếu.');
            }

            $productCheck->execute(['id' => $productId, 'supplier' => $supplierId]);
            $product = $productCheck->fetch();
            if ($product === false) {
                throw new InvalidArgumentException('Sản phẩm không thuộc nhà cung cấp đã chọn hoặc đã ngừng kinh doanh.');
            }
            if (isset($item['product_name']) && trim((string) $item['product_name']) !== trim((string) $product['tenSanPham'])) {
                throw new InvalidArgumentException('Tên sản phẩm trong Excel không khớp với ID_sanPham.');
            }

            $productIds[$productId] = true;
            $total += $quantity * (float) $price;
        }

        return round($total, 2);
    }

    private function insertDetails($receiptId, $items)
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO CHITIETPHIEUNHAP (ID_phieuNhap, ID_sanPham, soLuong, donGia, thanhTien)
             VALUES (:receipt, :product, :quantity, :price, :subtotal)'
        );
        foreach ($items as $item) {
            $quantity = (int) $item['quantity'];
            $price = round((float) $item['unit_price'], 2);
            $statement->execute([
                'receipt' => $receiptId,
                'product' => (int) $item['product_id'],
                'quantity' => $quantity,
                'price' => $price,
                'subtotal' => round($quantity * $price, 2),
            ]);
        }
    }
}
