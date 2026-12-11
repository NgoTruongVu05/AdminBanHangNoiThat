<?php

class OrderModel
{
    // Hóa đơn từ trang khách hàng lưu số tiền phải trả trong tongTien và để trống thanhTien.
    private const GROSS_TOTAL_SQL = 'CASE WHEN hd.thanhTien IS NULL THEN GREATEST(
        COALESCE(hd.tongTien, 0),
        COALESCE((SELECT SUM(ct.thanhTien) FROM CHITIETHOADON ct WHERE ct.ID_hoaDon = hd.ID_hoaDon), 0)
    ) ELSE COALESCE(hd.tongTien, 0) END';

    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function getAll(array $filters = [])
    {
        $grossTotal = self::GROSS_TOTAL_SQL;
        $sql = 'SELECT hd.ID_hoaDon, hd.ngayDat, hd.ngayGiao, ' . $grossTotal . ' AS tongTien,
                       COALESCE(hd.thanhTien, hd.tongTien, 0) AS thanhTien,
                       COALESCE(hd.trangThai, 1) AS trangThai, hd.ID_maCTKM, hd.ID_voucher,
                       kh.hoTen AS tenKhachHang, nv.hoTen AS tenNhanVien
                FROM HOADON hd
                LEFT JOIN KHACHHANG kh ON kh.ID_khachHang = hd.ID_khachHang
                LEFT JOIN NHANVIEN nv ON nv.CCCD = hd.CCCD_nhanVien
                WHERE 1 = 1';
        $parameters = [];
        $search = trim((string) ($filters['search'] ?? ''));
        $searchBy = $filters['searchBy'] ?? 'id';

        if ($search !== '') {
            $needle = '%' . $search . '%';
            $searchFields = [
                'id' => ["CONCAT('HD', hd.ID_hoaDon)"],
                'customer' => ['kh.hoTen'],
                'date' => ["DATE_FORMAT(hd.ngayDat, '%d/%m/%Y')", "DATE_FORMAT(hd.ngayDat, '%Y-%m-%d')"],
                'amount' => ["CAST($grossTotal AS CHAR)", "FORMAT($grossTotal, 0, 'vi_VN')"],
                'employee' => ['nv.hoTen'],
            ];
            $fields = $searchFields[$searchBy] ?? array_merge($searchFields['id'], $searchFields['customer']);
            if ($searchBy === 'all') {
                $fields = array_merge(...array_values($searchFields));
            }
            $conditions = [];
            foreach ($fields as $index => $field) {
                $parameter = 'keyword_' . $index;
                $conditions[] = "$field LIKE :$parameter";
                $parameters[$parameter] = $needle;
            }
            $sql .= ' AND (' . implode(' OR ', $conditions) . ')';
        }

        $status = $filters['status'] ?? '';
        if (in_array($status, ['0', '1', '2', '3'], true)) {
            $sql .= $status === '1' ? ' AND COALESCE(hd.trangThai, 1) = :status' : ' AND hd.trangThai = :status';
            $parameters['status'] = (int) $status;
        }

        $customer = trim((string) ($filters['customer'] ?? ''));
        if ($customer !== '') {
            $sql .= ' AND kh.hoTen LIKE :advanced_customer';
            $parameters['advanced_customer'] = '%' . $customer . '%';
        }
        $employee = trim((string) ($filters['employee'] ?? ''));
        if ($employee !== '') {
            $sql .= ' AND nv.hoTen LIKE :advanced_employee';
            $parameters['advanced_employee'] = '%' . $employee . '%';
        }
        if (($filters['dateFrom'] ?? '') !== '') {
            $sql .= ' AND hd.ngayDat >= :date_from';
            $parameters['date_from'] = $filters['dateFrom'];
        }
        if (($filters['dateTo'] ?? '') !== '') {
            $sql .= ' AND hd.ngayDat <= :date_to';
            $parameters['date_to'] = $filters['dateTo'];
        }
        if (($filters['amountMin'] ?? '') !== '') {
            $sql .= " AND ($grossTotal) >= :amount_min";
            $parameters['amount_min'] = $filters['amountMin'];
        }
        if (($filters['amountMax'] ?? '') !== '') {
            $sql .= " AND ($grossTotal) <= :amount_max";
            $parameters['amount_max'] = $filters['amountMax'];
        }
        $hasPromotion = "(COALESCE(TRIM(hd.ID_maCTKM), '') NOT IN ('', '0') OR COALESCE(TRIM(hd.ID_voucher), '') NOT IN ('', '0'))";
        if (($filters['promotion'] ?? '') === 'with') {
            $sql .= " AND $hasPromotion";
        } elseif (($filters['promotion'] ?? '') === 'without') {
            $sql .= " AND NOT $hasPromotion";
        }

        $sql .= ' ORDER BY hd.ID_hoaDon DESC';
        $statement = $this->pdo->prepare($sql);
        $statement->execute($parameters);

        return $statement->fetchAll();
    }

    public function countAll(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM HOADON')->fetchColumn();
    }

    public function getById($id)
    {
        $statement = $this->pdo->prepare(
            'SELECT hd.ID_hoaDon, hd.ngayDat, hd.ngayGiao, ' . self::GROSS_TOTAL_SQL . ' AS tongTien,
                    COALESCE(hd.thanhTien, hd.tongTien, 0) AS thanhTien, dc.duong,
                    COALESCE(hd.trangThai, 1) AS trangThai, hd.ID_khachHang, hd.ID_maCTKM, hd.ID_voucher,
                    kh.hoTen AS tenKhachHang, nv.hoTen AS tenNhanVien,
                    ctkm.tenCTKM,
                    voucher.phanTram AS voucherPhanTram,
                    kmhd.phanTram AS hoaDonPhanTram,
                    kmhd.mucTienKM
             FROM HOADON hd
             LEFT JOIN KHACHHANG kh ON kh.ID_khachHang = hd.ID_khachHang
             LEFT JOIN NHANVIEN nv ON nv.CCCD = hd.CCCD_nhanVien
             LEFT JOIN DIACHIGIAOHANG dc ON dc.ID_diaChi = hd.ID_diaChiGiaoHang
             LEFT JOIN CHUONGTRINHKHUYENMAI ctkm ON ctkm.ID_maCTKM = hd.ID_maCTKM
             LEFT JOIN KMTHEOVOUCHER voucher
               ON voucher.ID_voucher = hd.ID_voucher
              AND voucher.ID_maCTKM = hd.ID_maCTKM
             LEFT JOIN KMTHEOHD kmhd ON kmhd.ID_KM_HD = (
                 SELECT rule.ID_KM_HD FROM KMTHEOHD rule
                 WHERE rule.ID_maCTKM = hd.ID_maCTKM AND COALESCE(rule.mucTienKM, 0) <= hd.tongTien
                 ORDER BY rule.mucTienKM DESC, rule.ID_KM_HD LIMIT 1
             )
             WHERE hd.ID_hoaDon = :id'
        );
        $statement->execute(['id' => $id]);
        $order = $statement->fetch();
        if (!$order) {
            return null;
        }

        $detailStatement = $this->pdo->prepare(
            'SELECT ct.ID_sanPham, sp.tenSanPham, ct.soLuong, ct.donGia, ct.thanhTien
             FROM CHITIETHOADON ct
             LEFT JOIN SANPHAM sp ON sp.ID_sanPham = ct.ID_sanPham
             WHERE ct.ID_hoaDon = :id
             ORDER BY ct.ID_sanPham'
        );
        $detailStatement->execute(['id' => $id]);
        $order['items'] = $detailStatement->fetchAll();

        return $order;
    }

    public function transitionStatus($id, $newStatus, array $details = [])
    {
        if (!in_array($newStatus, [0, 2, 3], true)) {
            throw new InvalidArgumentException('Trạng thái hóa đơn không hợp lệ.');
        }

        $ownsTransaction = !$this->pdo->inTransaction();
        if ($ownsTransaction) {
            $this->pdo->beginTransaction();
        }
        try {
            $statement = $this->pdo->prepare(
                'SELECT trangThai FROM HOADON WHERE ID_hoaDon = :id FOR UPDATE'
            );
            $statement->execute(['id' => $id]);
            $currentStatus = $statement->fetchColumn();
            if ($currentStatus === false) {
                throw new InvalidArgumentException('Không tìm thấy hóa đơn.');
            }
            $currentStatus = (int) ($currentStatus ?? 1);
            if ($newStatus === 0 && !in_array($currentStatus, [1, 2], true)) {
                throw new DomainException('Chỉ được hủy hóa đơn chờ duyệt hoặc đã duyệt.');
            }
            if ($newStatus === 2 && $currentStatus !== 1) {
                throw new DomainException('Chỉ được duyệt hóa đơn đang chờ duyệt.');
            }
            if ($newStatus === 3 && $currentStatus !== 2) {
                throw new DomainException('Chỉ được cập nhật ngày giao cho hóa đơn đã duyệt.');
            }

            if ($newStatus === 0) {
                $this->restoreStock($id);
            }

            $assignments = 'trangThai = :status';
            $parameters = ['status' => $newStatus, 'id' => $id, 'previous' => $currentStatus];
            if ($newStatus === 2) {
                $assignments .= ', CCCD_nhanVien = :employee';
                $parameters['employee'] = $this->requireEmployee($details['employee'] ?? '');
            }
            if ($newStatus === 3) {
                $date = $details['deliveryDate'] ?? '';
                $parsed = preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date)
                    ? DateTimeImmutable::createFromFormat('!Y-m-d', $date)
                    : false;
                if (!$parsed || $parsed->format('Y-m-d') !== $date || $date < $this->today()) {
                    throw new DomainException('Ngày giao phải hợp lệ và từ hôm nay trở đi.');
                }
                $assignments .= ', ngayGiao = :delivery';
                $parameters['delivery'] = $date;
            }
            $update = $this->pdo->prepare("UPDATE HOADON SET $assignments WHERE ID_hoaDon = :id AND COALESCE(trangThai, 1) = :previous");
            $update->execute($parameters);
            if ($update->rowCount() !== 1) {
                throw new DomainException('Hóa đơn đã được cập nhật bởi thao tác khác.');
            }

            if ($ownsTransaction) {
                $this->pdo->commit();
            }
        } catch (Throwable $exception) {
            if ($ownsTransaction && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function today(): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh')))->format('Y-m-d');
    }

    public function findEmployee(string $username): string
    {
        $statement = $this->pdo->prepare(
            "SELECT nv.CCCD FROM DANGNHAP dn INNER JOIN NHANVIEN nv ON nv.CCCD = dn.CCCD_nhanVien
             WHERE dn.tenDangNhap = :username AND dn.loaiTaiKhoan = 'NHANVIEN' AND dn.trangThai = 1"
        );
        $statement->execute(['username' => $username]);
        return (string) $statement->fetchColumn();
    }

    public function getEmployees(): array
    {
        return $this->pdo->query('SELECT CCCD, hoTen FROM NHANVIEN ORDER BY hoTen')->fetchAll();
    }

    private function requireEmployee(string $employee): string
    {
        $statement = $this->pdo->prepare('SELECT CCCD FROM NHANVIEN WHERE CCCD = :employee');
        $statement->execute(['employee' => $employee]);
        $id = $statement->fetchColumn();
        if ($id === false) {
            throw new DomainException('Vui lòng chọn nhân viên lập hoặc duyệt hóa đơn.');
        }
        return (string) $id;
    }

    public function getCustomers(): array
    {
        return $this->pdo->query(
            "SELECT kh.ID_khachHang, kh.hoTen FROM KHACHHANG kh WHERE " . $this->activeCustomerCondition() . ' ORDER BY kh.hoTen'
        )->fetchAll();
    }

    private function activeCustomerCondition(): string
    {
        return "(NOT EXISTS (SELECT 1 FROM DANGNHAP dn WHERE dn.ID_khachHang = kh.ID_khachHang AND dn.loaiTaiKhoan = 'KHACHHANG')
                 OR EXISTS (SELECT 1 FROM DANGNHAP dn WHERE dn.ID_khachHang = kh.ID_khachHang AND dn.loaiTaiKhoan = 'KHACHHANG' AND dn.trangThai = 1))";
    }

    public function getAvailableProducts(): array
    {
        $statement = $this->pdo->prepare($this->orderProductQuery()
            . ' AND sp.soLuong > 0 AND sp.donGia > 0 ORDER BY sp.tenSanPham');
        $today = $this->today();
        $statement->execute(['starts' => $today, 'ends' => $today]);
        return $statement->fetchAll();
    }

    private function orderProductQuery(bool $forUpdate = false): string
    {
        $lock = $forUpdate ? ' FOR UPDATE' : '';
        return 'SELECT sp.ID_sanPham, sp.tenSanPham, sp.donGia, sp.soLuong, km.ID_maCTKM, km.phanTram,
                       ROUND(sp.donGia * (100 - COALESCE(km.phanTram, 0)) / 100, 2) AS giaBan
                FROM SANPHAM sp
                LEFT JOIN KMTHEOSANPHAM km ON km.ID_sanPham = sp.ID_sanPham AND km.ID_maCTKM = (
                    SELECT r.ID_maCTKM
                    FROM KMTHEOSANPHAM r
                    JOIN CHUONGTRINHKHUYENMAI p ON p.ID_maCTKM = r.ID_maCTKM
                    WHERE r.ID_sanPham = sp.ID_sanPham AND ' . $this->activePromotionCondition() . '
                    ORDER BY r.phanTram DESC, r.ID_maCTKM
                    LIMIT 1' . $lock . '
                )
                WHERE COALESCE(sp.trangThai, 1) <> 0 AND COALESCE(sp.isDeleted, 0) <> 1';
    }

    public function getPromotionOptions(): array
    {
        $options = [];
        $today = $this->today();
        foreach ([false, true] as $isVoucher) {
            $statement = $this->pdo->prepare($this->promotionQuery($isVoucher)
                . ' ORDER BY ' . ($isVoucher
                    ? 'r.phanTram DESC, p.tenCTKM, r.ID_voucher'
                    : 'p.tenCTKM, r.mucTienKM DESC, r.ID_KM_HD'));
            $statement->execute(['starts' => $today, 'ends' => $today]);
            foreach ($statement->fetchAll() as $rule) {
                $value = json_encode([$rule['ID_maCTKM'], $rule['voucher']]);
                $key = $isVoucher ? $value : json_encode([$rule['ID_maCTKM'], null, $rule['ruleId']]);
                if (!isset($options[$key])) {
                    $options[$key] = [
                        'value' => $value,
                        'label' => ($isVoucher ? '' : 'KM hóa đơn · ') . ($rule['tenCTKM'] ?: $rule['ID_maCTKM']),
                        'rules' => [[(float) $rule['minimum'], (float) $rule['phanTram']]],
                        'type' => $isVoucher ? 'voucher' : 'invoice',
                        'programId' => (string) $rule['ID_maCTKM'],
                        'ruleId' => (int) $rule['ruleId'],
                    ];
                    if ($isVoucher) {
                        $options[$key]['label'] .= ' · Voucher ' . $rule['voucher'];
                    }
                }
            }
        }
        return $options;
    }

    private function promotionQuery(bool $isVoucher): string
    {
        $fields = $isVoucher
            ? 'r.ID_voucher AS voucher, 0 AS minimum, NULL AS ruleId'
            : 'NULL AS voucher, COALESCE(r.mucTienKM, 0) AS minimum, r.ID_KM_HD AS ruleId';
        $table = $isVoucher ? 'KMTHEOVOUCHER' : 'KMTHEOHD';
        $remaining = $isVoucher ? ' AND r.soLuongHienTai > 0' : '';
        return "SELECT p.ID_maCTKM, p.tenCTKM, r.phanTram, $fields
                FROM CHUONGTRINHKHUYENMAI p INNER JOIN $table r ON r.ID_maCTKM = p.ID_maCTKM
                WHERE " . $this->activePromotionCondition() . $remaining;
    }

    private function activePromotionCondition(): string
    {
        return 'COALESCE(p.trangThai, 1) <> 0
                AND COALESCE(r.trangThai, 1) <> 0 AND p.ngayBD <= :starts AND p.ngayKT >= :ends
                AND r.phanTram > 0 AND r.phanTram <= 100';
    }

    private function applyPromotion(array $promotion, float $total, string $today): float
    {
        [$program, $voucher] = $promotion;
        $parameters = ['starts' => $today, 'ends' => $today, 'program' => $program];
        $sql = $this->promotionQuery($voucher !== null) . ' AND p.ID_maCTKM = :program';
        if ($voucher !== null) {
            $sql .= ' AND r.ID_voucher = :voucher';
            $parameters['voucher'] = $voucher;
        } else {
            $sql .= ' AND COALESCE(r.mucTienKM, 0) <= :total ORDER BY r.mucTienKM DESC, r.ID_KM_HD LIMIT 1';
            $parameters['total'] = $total;
        }
        $statement = $this->pdo->prepare($sql . ' FOR UPDATE');
        $statement->execute($parameters);
        $rule = $statement->fetch();
        if (!$rule) {
            throw new DomainException('Khuyến mãi không còn hiệu lực, đã hết lượt hoặc hóa đơn chưa đạt mức tối thiểu.');
        }
        if ($voucher !== null) {
            $update = $this->pdo->prepare(
                'UPDATE KMTHEOVOUCHER SET soLuongHienTai = soLuongHienTai - 1
                 WHERE ID_maCTKM = :program AND ID_voucher = :voucher AND soLuongHienTai > 0'
            );
            $update->execute(['program' => $program, 'voucher' => $voucher]);
            if ($update->rowCount() !== 1) {
                throw new DomainException('Voucher đã hết lượt sử dụng.');
            }
        }
        return max(0, $total - round($total * (float) $rule['phanTram'] / 100));
    }

    public function create(int $customerId, string $employee, array $quantities, ?array $promotion): int
    {
        if (!$quantities) {
            throw new DomainException('Vui lòng thêm ít nhất một sản phẩm.');
        }
        ksort($quantities, SORT_NUMERIC);
        $this->pdo->beginTransaction();
        try {
            $employee = $this->requireEmployee($employee);
            $customer = $this->pdo->prepare('SELECT kh.ID_khachHang FROM KHACHHANG kh WHERE kh.ID_khachHang = :id AND ' . $this->activeCustomerCondition());
            $customer->execute(['id' => $customerId]);
            if ($customer->fetchColumn() === false) {
                throw new DomainException('Khách hàng không tồn tại hoặc đã bị khóa.');
            }
            $address = $this->pdo->prepare(
                'SELECT ID_diaChi FROM DIACHIGIAOHANG WHERE ID_khachHang = :customer
                 ORDER BY COALESCE(macDinh, 0) DESC, ID_diaChi LIMIT 1'
            );
            $address->execute(['customer' => $customerId]);
            $addressId = $address->fetchColumn();

            $today = $this->today();
            $product = $this->pdo->prepare($this->orderProductQuery(true) . ' AND sp.ID_sanPham = :id FOR UPDATE');
            $items = [];
            $total = 0;
            foreach ($quantities as $productId => $quantity) {
                $product->execute(['id' => $productId, 'starts' => $today, 'ends' => $today]);
                $row = $product->fetch();
                if (!$row || $row['donGia'] <= 0 || $quantity <= 0 || $row['soLuong'] < $quantity) {
                    throw new DomainException('Sản phẩm ' . ($row['tenSanPham'] ?? ('#' . $productId)) . ' không còn bán, thiếu tồn kho hoặc có đơn giá không hợp lệ.');
                }
                $lineTotal = round((float) $row['giaBan'] * $quantity, 2);
                $items[$productId] = [
                    'quantity' => $quantity, 'price' => $row['giaBan'], 'total' => $lineTotal, 'program' => $row['ID_maCTKM'],
                ];
                $total += $lineTotal;
            }
            $total = round($total, 2);
            $payable = $promotion === null ? $total : $this->applyPromotion($promotion, $total, $today);
            $insert = $this->pdo->prepare(
                'INSERT INTO HOADON (ID_khachHang, CCCD_nhanVien, ngayDat, ID_diaChiGiaoHang, tongTien, thanhTien, trangThai, ID_maCTKM, ID_voucher)
                 VALUES (:customer, :employee, :orderDate, :address, :total, :payable, 2, :program, :voucher)'
            );
            $insert->execute([
                'customer' => $customerId, 'employee' => $employee, 'orderDate' => $today,
                'address' => $addressId === false ? null : $addressId, 'total' => $total, 'payable' => $payable,
                'program' => $promotion[0] ?? null, 'voucher' => $promotion[1] ?? null,
            ]);
            $orderId = (int) $this->pdo->lastInsertId();
            $insertDetail = $this->pdo->prepare(
                'INSERT INTO CHITIETHOADON (ID_hoaDon, ID_sanPham, soLuong, donGia, thanhTien, ID_maCTKM)
                 VALUES (:orderId, :product, :quantity, :price, :total, :program)'
            );
            $updateStock = $this->pdo->prepare('UPDATE SANPHAM SET soLuong = soLuong - :quantity WHERE ID_sanPham = :id');
            foreach ($items as $productId => $item) {
                $insertDetail->execute($item + ['orderId' => $orderId, 'product' => $productId]);
                $updateStock->execute(['quantity' => $item['quantity'], 'id' => $productId]);
            }
            $this->pdo->commit();
            return $orderId;
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $error;
        }
    }

    private function restoreStock($id)
    {
        $details = $this->pdo->prepare(
            'SELECT ID_sanPham, SUM(soLuong) AS soLuong FROM CHITIETHOADON
             WHERE ID_hoaDon = :id GROUP BY ID_sanPham ORDER BY ID_sanPham'
        );
        $details->execute(['id' => $id]);
        $items = $details->fetchAll();
        $update = $this->pdo->prepare(
            'UPDATE SANPHAM SET soLuong = COALESCE(soLuong, 0) + :quantity
             WHERE ID_sanPham = :product'
        );
        foreach ($items as $item) {
            $quantity = (int) $item['soLuong'];
            if ($quantity <= 0) {
                throw new DomainException('Số lượng sản phẩm trên hóa đơn không hợp lệ.');
            }
            $update->execute(['quantity' => $quantity, 'product' => $item['ID_sanPham']]);
            if ($update->rowCount() !== 1) {
                throw new DomainException('Không tìm thấy sản phẩm để hoàn tồn kho.');
            }
        }
    }
}
