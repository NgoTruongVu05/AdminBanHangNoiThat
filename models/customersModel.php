<?php
require_once __DIR__ . '/../config.php';

function getCustomers(array $filters = []) {
    global $pdo;

    $conditions = [];
    $parameters = [];
    $search = trim((string)($filters['search'] ?? ''));
    $searchBy = $filters['searchBy'] ?? 'id_name';

    if ($search !== '') {
        switch ($searchBy) {
            case 'phone':
                $conditions[] = 'kh.SDT LIKE :phone_search';
                $parameters['phone_search'] = '%' . $search . '%';
                break;
            case 'email':
                $conditions[] = 'kh.email LIKE :email_search';
                $parameters['email_search'] = '%' . $search . '%';
                break;
            default:
                $conditions[] = '(CAST(kh.ID_khachHang AS CHAR) LIKE :id_search OR kh.hoTen LIKE :name_search)';
                $parameters['id_search'] = '%' . $search . '%';
                $parameters['name_search'] = '%' . $search . '%';
                break;
        }
    }

    switch ($filters['status'] ?? '') {
        case 'active':
            $conditions[] = 'dn.trangThai = 1';
            break;
        case 'inactive':
            $conditions[] = 'dn.soTaiKhoan IS NOT NULL AND (dn.trangThai IS NULL OR dn.trangThai <> 1)';
            break;
        case 'no-account':
            $conditions[] = 'dn.soTaiKhoan IS NULL';
            break;
    }

    $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
    $sql = "
        SELECT
            kh.ID_khachHang,
            kh.hoTen,
            kh.SDT,
            kh.email,
            COALESCE(hd.soDonHang, 0) AS soDonHang,
            dn.trangThai,
            COALESCE(dn.soTaiKhoan, 0) AS soTaiKhoan
        FROM khachhang AS kh
        LEFT JOIN (
            SELECT
                ID_khachHang,
                MAX(trangThai) AS trangThai,
                COUNT(*) AS soTaiKhoan
            FROM dangnhap
            WHERE loaiTaiKhoan = 'KHACHHANG'
            GROUP BY ID_khachHang
        ) AS dn
            ON dn.ID_khachHang = kh.ID_khachHang
        LEFT JOIN (
            SELECT ID_khachHang, COUNT(*) AS soDonHang
            FROM hoadon
            GROUP BY ID_khachHang
        ) AS hd
            ON hd.ID_khachHang = kh.ID_khachHang
        {$where}
        ORDER BY kh.ID_khachHang
    ";

    $statement = $pdo->prepare($sql);
    $statement->execute($parameters);

    return $statement->fetchAll();
}

function getCustomerById(int $customerId) {
    global $pdo;

    $sql = "
        SELECT
            kh.ID_khachHang,
            kh.hoTen,
            kh.SDT,
            kh.email,
            dn.trangThai,
            COALESCE(dn.soTaiKhoan, 0) AS soTaiKhoan
        FROM khachhang AS kh
        LEFT JOIN (
            SELECT
                ID_khachHang,
                MAX(trangThai) AS trangThai,
                COUNT(*) AS soTaiKhoan
            FROM dangnhap
            WHERE loaiTaiKhoan = 'KHACHHANG'
            GROUP BY ID_khachHang
        ) AS dn
            ON dn.ID_khachHang = kh.ID_khachHang
        WHERE kh.ID_khachHang = :customer_id
    ";

    $statement = $pdo->prepare($sql);
    $statement->execute(['customer_id' => $customerId]);

    return $statement->fetch() ?: null;
}

function customerUsernameExists(string $username): bool {
    global $pdo;

    $statement = $pdo->prepare("
        SELECT 1
        FROM dangnhap
        WHERE tenDangNhap = :username
            AND loaiTaiKhoan = 'KHACHHANG'
        LIMIT 1
    ");
    $statement->execute(['username' => $username]);

    return $statement->fetchColumn() !== false;
}

function createCustomer(array $customer, string $passwordHash, array $addresses): int {
    global $pdo;

    $ownsTransaction = !$pdo->inTransaction();
    if ($ownsTransaction) {
        $pdo->beginTransaction();
    }

    try {
        $customerStatement = $pdo->prepare("
            INSERT INTO khachhang (hoTen, SDT, email)
            VALUES (:name, :phone, :email)
        ");
        $customerStatement->execute([
            'name' => $customer['hoTen'],
            'phone' => $customer['SDT'],
            'email' => $customer['email'],
        ]);
        $customerId = (int)$pdo->lastInsertId();

        $accountStatement = $pdo->prepare("
            INSERT INTO dangnhap (
                tenDangNhap,
                loaiTaiKhoan,
                matKhau,
                ID_khachHang,
                trangThai,
                ngayTao
            )
            VALUES (:username, 'KHACHHANG', :password, :customer_id, 1, NOW())
        ");
        $accountStatement->execute([
            'username' => $customer['tenDangNhap'],
            'password' => $passwordHash,
            'customer_id' => $customerId,
        ]);

        if ($addresses) {
            $addressStatement = $pdo->prepare("
                INSERT INTO diachigiaohang (
                    ID_khachHang,
                    tinhThanh,
                    phuongXa,
                    duong,
                    macDinh
                )
                VALUES (:customer_id, :province_id, :ward_id, :street, :is_default)
            ");
            foreach ($addresses as $address) {
                $addressStatement->execute([
                    'customer_id' => $customerId,
                    'province_id' => $address['tinhThanh'],
                    'ward_id' => $address['phuongXa'],
                    'street' => $address['duong'],
                    'is_default' => $address['macDinh'],
                ]);
            }
        }

        if ($ownsTransaction) {
            $pdo->commit();
        }

        return $customerId;
    } catch (PDOException $exception) {
        if ($ownsTransaction && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}

function updateCustomerProfile(int $customerId, array $customer, ?int $accountStatus): void {
    global $pdo;

    $pdo->beginTransaction();

    try {
        $statement = $pdo->prepare("
            UPDATE khachhang
            SET hoTen = :name, SDT = :phone, email = :email
            WHERE ID_khachHang = :customer_id
        ");
        $statement->execute([
            'name' => $customer['hoTen'],
            'phone' => $customer['SDT'],
            'email' => $customer['email'],
            'customer_id' => $customerId,
        ]);

        if ($accountStatus !== null) {
            $statusStatement = $pdo->prepare("
                UPDATE dangnhap
                SET trangThai = :status
                WHERE ID_khachHang = :customer_id
                    AND loaiTaiKhoan = 'KHACHHANG'
            ");
            $statusStatement->execute([
                'status' => $accountStatus,
                'customer_id' => $customerId,
            ]);
        }

        $pdo->commit();
    } catch (PDOException $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}
