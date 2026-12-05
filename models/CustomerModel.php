<?php

class CustomerModel
{
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function getAll($search = '', $searchBy = 'identity', $status = '')
    {
        $sql = 'SELECT kh.ID_khachHang, kh.hoTen, kh.SDT, kh.email,
                       COALESCE(hd.soDonHang, 0) AS soDonHang,
                       dn.trangThai, COALESCE(dn.soTaiKhoan, 0) AS soTaiKhoan
                FROM KHACHHANG kh
                LEFT JOIN (
                    SELECT ID_khachHang, MAX(trangThai) AS trangThai, COUNT(*) AS soTaiKhoan
                    FROM DANGNHAP
                    WHERE loaiTaiKhoan = \'KHACHHANG\'
                    GROUP BY ID_khachHang
                ) dn ON dn.ID_khachHang = kh.ID_khachHang
                LEFT JOIN (
                    SELECT ID_khachHang, COUNT(*) AS soDonHang
                    FROM HOADON
                    WHERE trangThai = 3
                    GROUP BY ID_khachHang
                ) hd ON hd.ID_khachHang = kh.ID_khachHang
                WHERE 1 = 1';
        $params = [];

        if ($search !== '') {
            $needle = '%' . $search . '%';
            $identity = ['CAST(kh.ID_khachHang AS CHAR)', 'kh.hoTen'];
            $orders = 'CAST(COALESCE(hd.soDonHang, 0) AS CHAR)';
            $fields = match ($searchBy) {
                'phone' => ['kh.SDT'],
                'email' => ['kh.email'],
                'orders' => [$orders],
                'all' => array_merge($identity, ['kh.SDT', 'kh.email', $orders]),
                default => $identity,
            };
            $conditions = [];
            foreach ($fields as $index => $field) {
                $parameter = 'keyword_' . $index;
                $conditions[] = "$field LIKE :$parameter";
                $params[$parameter] = $needle;
            }
            $sql .= ' AND (' . implode(' OR ', $conditions) . ')';
        }

        if ($status === '1') {
            $sql .= ' AND dn.trangThai = 1';
        } elseif ($status === '0') {
            $sql .= ' AND dn.soTaiKhoan > 0 AND (dn.trangThai IS NULL OR dn.trangThai <> 1)';
        } elseif ($status === 'none') {
            $sql .= ' AND dn.soTaiKhoan IS NULL';
        }

        $sql .= ' ORDER BY kh.ID_khachHang ASC';
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);

        return $statement->fetchAll();
    }

    public function getById($id)
    {
        $statement = $this->pdo->prepare(
            'SELECT kh.ID_khachHang, kh.hoTen, kh.SDT, kh.email,
                    dn.tenDangNhap, dn.trangThai,
                    CASE WHEN dn.tenDangNhap IS NULL THEN 0 ELSE 1 END AS soTaiKhoan
             FROM KHACHHANG kh
             LEFT JOIN DANGNHAP dn
               ON dn.ID_khachHang = kh.ID_khachHang
              AND dn.loaiTaiKhoan = \'KHACHHANG\'
             WHERE kh.ID_khachHang = :id'
        );
        $statement->execute(['id' => $id]);
        $customer = $statement->fetch();
        if (!$customer) {
            return null;
        }

        $addressStatement = $this->pdo->prepare(
            'SELECT ID_diaChi, tinhThanh, phuongXa, duong, macDinh
             FROM DIACHIGIAOHANG
             WHERE ID_khachHang = :id
             ORDER BY macDinh DESC, ID_diaChi ASC'
        );
        $addressStatement->execute(['id' => $id]);
        $customer['addresses'] = $addressStatement->fetchAll();

        return $customer;
    }

    public function usernameExists($username)
    {
        $statement = $this->pdo->prepare(
            'SELECT 1 FROM DANGNHAP
             WHERE tenDangNhap = :username AND loaiTaiKhoan = \'KHACHHANG\'
             LIMIT 1'
        );
        $statement->execute(['username' => $username]);

        return $statement->fetchColumn() !== false;
    }

    public function validateNewCustomer(array $data)
    {
        $read = static function ($value) {
            return is_scalar($value) ? trim((string) $value) : '';
        };
        $name = $read($data['hoTen'] ?? '');
        $phone = $read($data['SDT'] ?? '');
        $email = $read($data['email'] ?? '');

        if ($name === '') {
            throw new InvalidArgumentException('Vui lòng nhập họ và tên khách hàng.');
        }
        if (mb_strlen($name, 'UTF-8') > 255) {
            throw new InvalidArgumentException('Họ và tên không được vượt quá 255 ký tự.');
        }
        if (mb_strlen($phone, 'UTF-8') > 20 || ($phone !== '' && !preg_match('/^[0-9+()\\-\\s]{7,20}$/', $phone))) {
            throw new InvalidArgumentException('Số điện thoại không hợp lệ.');
        }
        if (mb_strlen($email, 'UTF-8') > 255 || ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL))) {
            throw new InvalidArgumentException('Địa chỉ email không hợp lệ.');
        }

        $customer = [
            'hoTen' => $name,
            'SDT' => $phone !== '' ? $phone : null,
            'email' => $email !== '' ? $email : null,
            'addresses' => [],
        ];

        $addresses = $data['addresses'] ?? [];
        if (!is_array($addresses)) {
            throw new InvalidArgumentException('Danh sách địa chỉ không hợp lệ.');
        }
        if (count($addresses) > 20) {
            throw new InvalidArgumentException('Mỗi khách hàng có thể thêm tối đa 20 địa chỉ.');
        }

        foreach ($addresses as $address) {
            if (!is_array($address)) {
                throw new InvalidArgumentException('Thông tin địa chỉ không hợp lệ.');
            }
            $province = $address['tinhThanh'] ?? null;
            $ward = $address['phuongXa'] ?? null;
            if ($province === '' && $ward === '' && trim($read($address['duong'] ?? '')) === '') {
                continue;
            }
            $province = filter_var(
                $province,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1, 'max_range' => 2147483647]]
            );
            $ward = filter_var(
                $ward,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1, 'max_range' => 2147483647]]
            );
            $street = $read($address['duong'] ?? '');
            if ($province === false || $ward === false || $street === '') {
                throw new InvalidArgumentException('Vui lòng nhập đầy đủ tỉnh/thành, phường/xã và số nhà, tên đường.');
            }
            if (mb_strlen($street, 'UTF-8') > 255) {
                throw new InvalidArgumentException('Số nhà, tên đường không được vượt quá 255 ký tự.');
            }
            $customer['addresses'][] = [
                'tinhThanh' => $province,
                'phuongXa' => $ward,
                'duong' => $street,
                'macDinh' => !empty($address['macDinh']) ? 1 : 0,
            ];
        }

        $defaultFound = false;
        foreach ($customer['addresses'] as &$address) {
            if ($address['macDinh'] === 1 && !$defaultFound) {
                $defaultFound = true;
            } else {
                $address['macDinh'] = 0;
            }
        }
        unset($address);
        if ($customer['addresses'] && !$defaultFound) {
            $customer['addresses'][0]['macDinh'] = 1;
        }

        $username = $read($data['tenDangNhap'] ?? '');
        $password = is_scalar($data['matKhau'] ?? null) ? (string) $data['matKhau'] : '';
        if ($username === '' || mb_strlen($username, 'UTF-8') > 100) {
            throw new InvalidArgumentException('Tên đăng nhập là bắt buộc và tối đa 100 ký tự.');
        }
        if (mb_strlen($password, 'UTF-8') < 8 || mb_strlen($password, 'UTF-8') > 255) {
            throw new InvalidArgumentException('Mật khẩu phải có từ 8 đến 255 ký tự.');
        }
        $customer['tenDangNhap'] = $username;
        $customer['matKhau'] = $password;

        return $customer;
    }

    public function create($customer, $passwordHash, array $addresses)
    {
        $ownsTransaction = !$this->pdo->inTransaction();
        if ($ownsTransaction) {
            $this->pdo->beginTransaction();
        }
        try {
            $statement = $this->pdo->prepare(
                'INSERT INTO KHACHHANG (hoTen, SDT, email)
                 VALUES (:name, :phone, :email)'
            );
            $statement->execute([
                'name' => $customer['hoTen'],
                'phone' => $customer['SDT'],
                'email' => $customer['email'],
            ]);
            $customerId = (int) $this->pdo->lastInsertId();

            $accountStatement = $this->pdo->prepare(
                'INSERT INTO DANGNHAP
                    (tenDangNhap, loaiTaiKhoan, matKhau, ID_khachHang, trangThai)
                 VALUES (:username, \'KHACHHANG\', :password, :customer_id, 1)'
            );
            $accountStatement->execute([
                'username' => $customer['tenDangNhap'],
                'password' => $passwordHash,
                'customer_id' => $customerId,
            ]);

            if ($addresses) {
                $addressStatement = $this->pdo->prepare(
                    'INSERT INTO DIACHIGIAOHANG
                        (ID_khachHang, tinhThanh, phuongXa, duong, macDinh)
                     VALUES (:customer_id, :province, :ward, :street, :is_default)'
                );
                foreach ($addresses as $address) {
                    $addressStatement->execute([
                        'customer_id' => $customerId,
                        'province' => $address['tinhThanh'],
                        'ward' => $address['phuongXa'],
                        'street' => $address['duong'],
                        'is_default' => $address['macDinh'],
                    ]);
                }
            }

            if ($ownsTransaction) {
                $this->pdo->commit();
            }

            return $customerId;
        } catch (Throwable $exception) {
            if ($ownsTransaction && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function updateStatus(int $id, int $status): void
    {
        if (!in_array($status, [0, 1], true)) {
            throw new InvalidArgumentException('Trạng thái tài khoản không hợp lệ.');
        }

        $accountCondition = "ID_khachHang = :id AND loaiTaiKhoan = 'KHACHHANG'";
        $parameters = ['status' => $status, 'id' => $id];
        $statement = $this->pdo->prepare("UPDATE DANGNHAP SET trangThai = :status WHERE $accountCondition");
        $statement->execute($parameters);

        if ($statement->rowCount() === 0) {
            $current = $this->pdo->prepare("SELECT 1 FROM DANGNHAP WHERE $accountCondition AND trangThai = :status LIMIT 1");
            $current->execute($parameters);
            if ($current->fetchColumn() === false) {
                throw new DomainException('Không tìm thấy tài khoản khách hàng để cập nhật trạng thái.');
            }
        }
    }
}
