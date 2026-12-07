<?php

class DashboardModel
{
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function getMonthlyRevenueForQuarter($year, $quarter, $productId = null)
    {
        $year = (int) $year;
        $quarter = (int) $quarter;
        if ($year < 1900 || $year > 2200 || $quarter < 1 || $quarter > 4) {
            throw new InvalidArgumentException('Năm hoặc quý không hợp lệ.');
        }

        $startMonth = (($quarter - 1) * 3) + 1;
        $startDate = sprintf('%04d-%02d-01', $year, $startMonth);
        $endDate = (new DateTimeImmutable($startDate))->modify('+3 months')->format('Y-m-d');
        $sql = 'SELECT MONTH(hd.ngayDat) AS monthNumber,
                       COALESCE(SUM(ct.thanhTien), 0) AS revenue,
                       COUNT(DISTINCT hd.ID_hoaDon) AS orderCount
                FROM CHITIETHOADON ct
                INNER JOIN HOADON hd ON hd.ID_hoaDon = ct.ID_hoaDon
                WHERE hd.trangThai = 3
                  AND hd.ngayDat >= :start_date
                  AND hd.ngayDat < :end_date';
        $parameters = [
            'start_date' => $startDate,
            'end_date' => $endDate,
        ];

        if ($productId !== null) {
            $sql .= ' AND ct.ID_sanPham = :product_id';
            $parameters['product_id'] = (int) $productId;
        }
        $sql .= ' GROUP BY MONTH(hd.ngayDat) ORDER BY monthNumber';

        $statement = $this->pdo->prepare($sql);
        $statement->execute($parameters);

        return $statement->fetchAll();
    }

    public function getEmployeeInvoiceStatistics($period, $year, $quarter)
    {
        $year = (int) $year;
        $quarter = (int) $quarter;
        if (!in_array($period, ['quarter', 'year'], true) || $year < 1900 || $year > 2200 || $quarter < 1 || $quarter > 4) {
            throw new InvalidArgumentException('Kỳ thống kê nhân viên không hợp lệ.');
        }

        $startDate = sprintf('%04d-01-01', $year);
        $endDate = sprintf('%04d-01-01', $year + 1);
        if ($period === 'quarter') {
            $startMonth = (($quarter - 1) * 3) + 1;
            $startDate = sprintf('%04d-%02d-01', $year, $startMonth);
            $endDate = (new DateTimeImmutable($startDate))->modify('+3 months')->format('Y-m-d');
        }

        $query = 'SELECT nv.CCCD, nv.hoTen AS name,
                         COUNT(hd.ID_hoaDon) AS count,
                         COALESCE(SUM(CASE WHEN MONTH(hd.ngayDat) BETWEEN 1 AND 3 THEN hd.thanhTien ELSE 0 END), 0) AS quarter1,
                         COALESCE(SUM(CASE WHEN MONTH(hd.ngayDat) BETWEEN 4 AND 6 THEN hd.thanhTien ELSE 0 END), 0) AS quarter2,
                         COALESCE(SUM(CASE WHEN MONTH(hd.ngayDat) BETWEEN 7 AND 9 THEN hd.thanhTien ELSE 0 END), 0) AS quarter3,
                         COALESCE(SUM(CASE WHEN MONTH(hd.ngayDat) BETWEEN 10 AND 12 THEN hd.thanhTien ELSE 0 END), 0) AS quarter4,
                         COALESCE(SUM(hd.thanhTien), 0) AS total
                  FROM NHANVIEN nv
                  LEFT JOIN HOADON hd ON hd.CCCD_nhanVien = nv.CCCD
                       AND hd.trangThai = 3
                       AND hd.ngayDat >= :start_date
                       AND hd.ngayDat < :end_date
                  GROUP BY nv.CCCD, nv.hoTen
                  HAVING total > 0
                  ORDER BY total DESC, name ASC';
        $statement = $this->pdo->prepare($query);
        $statement->execute(['start_date' => $startDate, 'end_date' => $endDate]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getProductFinancialStatistics($year)
    {
        $query = 'SELECT sp.ID_sanPham, sp.tenSanPham,
                         SUM(ct.thanhTien) AS revenue,
                         SUM(CASE WHEN MONTH(hd.ngayDat) BETWEEN 1 AND 3 THEN ct.thanhTien ELSE 0 END) AS quarter1,
                         SUM(CASE WHEN MONTH(hd.ngayDat) BETWEEN 4 AND 6 THEN ct.thanhTien ELSE 0 END) AS quarter2,
                         SUM(CASE WHEN MONTH(hd.ngayDat) BETWEEN 7 AND 9 THEN ct.thanhTien ELSE 0 END) AS quarter3,
                         SUM(CASE WHEN MONTH(hd.ngayDat) BETWEEN 10 AND 12 THEN ct.thanhTien ELSE 0 END) AS quarter4
                  FROM CHITIETHOADON ct
                  INNER JOIN HOADON hd ON hd.ID_hoaDon = ct.ID_hoaDon
                  INNER JOIN SANPHAM sp ON sp.ID_sanPham = ct.ID_sanPham
                  WHERE hd.trangThai = 3 AND YEAR(hd.ngayDat) = :year
                  GROUP BY sp.ID_sanPham, sp.tenSanPham
                  ORDER BY revenue DESC, sp.tenSanPham ASC';
        $statement = $this->pdo->prepare($query);
        $statement->execute(['year' => (int) $year]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getReport($year)
    {
        $orderSummary = $this->pdo->query(
            'SELECT COALESCE(SUM(tongTien), 0) AS revenue, COUNT(*) AS completedOrders
             FROM HOADON WHERE trangThai = 3'
        )->fetch();

        $importSummary = $this->pdo->query(
            'SELECT COALESCE(SUM(COALESCE(NULLIF(ct.tongChiTiet, 0), pn.tongTien, 0)), 0) AS importCost,
                    COUNT(*) AS completedImports
             FROM PHIEUNHAP pn
             LEFT JOIN (
                 SELECT ID_phieuNhap, SUM(thanhTien) AS tongChiTiet
                 FROM CHITIETPHIEUNHAP GROUP BY ID_phieuNhap
             ) ct ON ct.ID_phieuNhap = pn.ID_phieuNhap
             WHERE pn.trangThai = 1'
        )->fetch();

        $stock = $this->pdo->query(
            'SELECT COALESCE(SUM(CASE WHEN COALESCE(trangThai, 1) <> 0 THEN COALESCE(soLuong, 0) ELSE 0 END), 0) AS stock,
                    SUM(CASE WHEN COALESCE(trangThai, 1) <> 0 THEN 1 ELSE 0 END) AS productCount
             FROM SANPHAM'
        )->fetch();
        $customerCount = (int) $this->pdo->query('SELECT COUNT(*) FROM KHACHHANG')->fetchColumn();

        $financialOrders = $this->pdo->query(
            'SELECT ID_hoaDon, ngayDat, tongTien, CCCD_nhanVien, ID_khachHang
             FROM HOADON WHERE trangThai = 3 AND ngayDat IS NOT NULL
             ORDER BY ngayDat, ID_hoaDon'
        )->fetchAll();

        $financialImports = $this->pdo->query(
            'SELECT pn.ID_phieuNhap, pn.ngayNhap,
                    COALESCE(NULLIF(ct.tongChiTiet, 0), pn.tongTien, 0) AS amount
             FROM PHIEUNHAP pn
             LEFT JOIN (
                 SELECT ID_phieuNhap, SUM(thanhTien) AS tongChiTiet
                 FROM CHITIETPHIEUNHAP GROUP BY ID_phieuNhap
             ) ct ON ct.ID_phieuNhap = pn.ID_phieuNhap
             WHERE pn.trangThai = 1 AND pn.ngayNhap IS NOT NULL
             ORDER BY pn.ngayNhap, pn.ID_phieuNhap'
        )->fetchAll();

        $productSales = $this->pdo->query(
            'SELECT hd.ID_hoaDon, hd.ngayDat, ct.ID_sanPham, sp.tenSanPham, ct.thanhTien AS amount
             FROM CHITIETHOADON ct
             INNER JOIN HOADON hd ON hd.ID_hoaDon = ct.ID_hoaDon
             INNER JOIN SANPHAM sp ON sp.ID_sanPham = ct.ID_sanPham
             WHERE hd.trangThai = 3 AND hd.ngayDat IS NOT NULL
             ORDER BY hd.ngayDat, hd.ID_hoaDon, sp.tenSanPham'
        )->fetchAll();

        $employees = $this->pdo->query(
            'SELECT CCCD AS id, hoTen AS name FROM NHANVIEN ORDER BY hoTen'
        )->fetchAll();
        $customers = $this->pdo->query(
            'SELECT ID_khachHang AS id, hoTen AS name FROM KHACHHANG ORDER BY hoTen'
        )->fetchAll();

        $years = [];
        foreach (array_merge($financialOrders, $financialImports) as $transaction) {
            $transactionYear = (int) substr((string) ($transaction['ngayDat'] ?? $transaction['ngayNhap'] ?? ''), 0, 4);
            if ($transactionYear > 0) {
                $years[$transactionYear] = $transactionYear;
            }
        }
        $years = array_values($years);
        rsort($years, SORT_NUMERIC);

        if (!$years) {
            $years = [(int) date('Y')];
        }
        $productYears = [];
        foreach ($productSales as $sale) {
            $saleYear = (int) substr((string) $sale['ngayDat'], 0, 4);
            if ($saleYear > 0) {
                $productYears[$saleYear] = $saleYear;
            }
        }
        $productYears = array_values($productYears);
        rsort($productYears, SORT_NUMERIC);
        $invoiceYears = [];
        foreach ($financialOrders as $order) {
            $invoiceYear = (int) substr((string) $order['ngayDat'], 0, 4);
            if ($invoiceYear > 0) {
                $invoiceYears[$invoiceYear] = $invoiceYear;
            }
        }
        $invoiceYears = array_values($invoiceYears);
        sort($invoiceYears, SORT_NUMERIC);
        if ($productYears && !in_array((int) $year, $productYears, true)) {
            $year = $productYears[0];
        } elseif (!$productYears && !in_array((int) $year, array_map('intval', $years), true)) {
            $year = (int) $years[0];
        }

        $quarterTotals = [];
        for ($quarter = 1; $quarter <= 4; $quarter++) {
            $quarterTotals[$quarter] = ['revenue' => 0, 'orderIds' => []];
        }
        foreach ($productSales as $sale) {
            $saleYear = (int) substr((string) $sale['ngayDat'], 0, 4);
            if ($saleYear !== (int) $year) {
                continue;
            }
            $month = (int) substr((string) $sale['ngayDat'], 5, 2);
            $quarter = (int) floor(($month - 1) / 3) + 1;
            $quarterTotals[$quarter]['revenue'] += (float) $sale['amount'];
            $quarterTotals[$quarter]['orderIds'][(string) $sale['ID_hoaDon']] = true;
        }
        foreach ($quarterTotals as &$quarterData) {
            $quarterData['orderCount'] = count($quarterData['orderIds']);
            unset($quarterData['orderIds']);
        }
        unset($quarterData);

        $productStatement = $this->pdo->prepare(
            'SELECT sp.ID_sanPham, sp.tenSanPham, SUM(ct.thanhTien) AS revenue
             FROM CHITIETHOADON ct
             INNER JOIN HOADON hd ON hd.ID_hoaDon = ct.ID_hoaDon
             INNER JOIN SANPHAM sp ON sp.ID_sanPham = ct.ID_sanPham
             WHERE hd.trangThai = 3 AND YEAR(hd.ngayDat) = :year
             GROUP BY sp.ID_sanPham, sp.tenSanPham
             ORDER BY revenue DESC, sp.tenSanPham'
        );
        $productStatement->execute(['year' => (int) $year]);

        return [
            'revenue' => (float) $orderSummary['revenue'],
            'completedOrders' => (int) $orderSummary['completedOrders'],
            'importCost' => (float) $importSummary['importCost'],
            'completedImports' => (int) $importSummary['completedImports'],
            'profit' => (float) $orderSummary['revenue'] - (float) $importSummary['importCost'],
            'stock' => (int) $stock['stock'],
            'productCount' => (int) $stock['productCount'],
            'customerCount' => $customerCount,
            'years' => array_map('intval', $years),
            'invoiceYears' => array_map('intval', $invoiceYears),
            'productYears' => array_map('intval', $productYears),
            'year' => (int) $year,
            'products' => $productStatement->fetchAll(),
            'quarters' => $quarterTotals,
            'financialOrders' => $financialOrders,
            'financialImports' => $financialImports,
            'productSales' => $productSales,
            'employees' => $employees,
            'customers' => $customers,
        ];
    }
}
