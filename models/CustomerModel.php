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
                    GROUP BY ID_khachHang
                ) hd ON hd.ID_khachHang = kh.ID_khachHang
                WHERE 1 = 1';
        $params = [];

        if ($search !== '') {
            $needle = '%' . $search . '%';
            if ($searchBy === 'phone') {
                $sql .= ' AND kh.SDT LIKE :phone_search';
                $params['phone_search'] = $needle;
            } elseif ($searchBy === 'email') {
                $sql .= ' AND kh.email LIKE :email_search';
                $params['email_search'] = $needle;
            } else {
                $sql .= ' AND (CAST(kh.ID_khachHang AS CHAR) LIKE :id_search
                          OR kh.hoTen LIKE :name_search)';
                $params['id_search'] = $needle;
                $params['name_search'] = $needle;
            }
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

    public function validate(array $data, $creating)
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
                'ID_diaChi' => isset($address['ID_diaChi']) && $address['ID_diaChi'] !== ''
                    ? filter_var($address['ID_diaChi'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
                    : null,
                'tinhThanh' => $province,
                'phuongXa' => $ward,
                'duong' => $street,
                'macDinh' => !empty($address['macDinh']) ? 1 : 0,
            ];
            if ($customer['addresses'][count($customer['addresses']) - 1]['ID_diaChi'] === false) {
                throw new InvalidArgumentException('Mã địa chỉ không hợp lệ.');
            }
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

        if ($creating) {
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
        }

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

    public function update($id, $customer, $accountStatus)
    {
        $ownsTransaction = !$this->pdo->inTransaction();
        if ($ownsTransaction) {
            $this->pdo->beginTransaction();
        }
        try {
            $existingAddressStatement = $this->pdo->prepare(
                'SELECT ID_diaChi FROM DIACHIGIAOHANG WHERE ID_khachHang = :id'
            );
            $existingAddressStatement->execute(['id' => $id]);
            $existingAddressIds = array_map('intval', $existingAddressStatement->fetchAll(PDO::FETCH_COLUMN));
            $submittedAddressIds = [];
            foreach ($customer['addresses'] as $address) {
                if ($address['ID_diaChi'] !== null) {
                    if (!in_array((int) $address['ID_diaChi'], $existingAddressIds, true)) {
                        throw new InvalidArgumentException('Địa chỉ không thuộc hồ sơ khách hàng này.');
                    }
                    $submittedAddressIds[] = (int) $address['ID_diaChi'];
                }
            }

            $statement = $this->pdo->prepare(
                'UPDATE KHACHHANG
                 SET hoTen = :name, SDT = :phone, email = :email
                 WHERE ID_khachHang = :id'
            );
            $statement->execute([
                'name' => $customer['hoTen'],
                'phone' => $customer['SDT'],
                'email' => $customer['email'],
                'id' => $id,
            ]);

            if ($accountStatus !== null) {
                $statusStatement = $this->pdo->prepare(
                    'UPDATE DANGNHAP
                     SET trangThai = :status
                     WHERE ID_khachHang = :id AND loaiTaiKhoan = \'KHACHHANG\''
                );
                $statusStatement->execute(['status' => $accountStatus, 'id' => $id]);
            }

            $updateAddressStatement = $this->pdo->prepare(
                'UPDATE DIACHIGIAOHANG
                 SET tinhThanh = :province, phuongXa = :ward, duong = :street, macDinh = :is_default
                 WHERE ID_diaChi = :address_id AND ID_khachHang = :customer_id'
            );
            $insertAddressStatement = $this->pdo->prepare(
                'INSERT INTO DIACHIGIAOHANG
                    (ID_khachHang, tinhThanh, phuongXa, duong, macDinh)
                 VALUES (:customer_id, :province, :ward, :street, :is_default)'
            );
            foreach ($customer['addresses'] as $address) {
                $values = [
                    'province' => $address['tinhThanh'],
                    'ward' => $address['phuongXa'],
                    'street' => $address['duong'],
                    'is_default' => $address['macDinh'],
                ];
                if ($address['ID_diaChi'] === null) {
                    $insertAddressStatement->execute($values + ['customer_id' => $id]);
                } else {
                    $updateAddressStatement->execute($values + [
                        'address_id' => $address['ID_diaChi'],
                        'customer_id' => $id,
                    ]);
                }
            }

            $removedAddressIds = array_diff($existingAddressIds, $submittedAddressIds);
            if ($removedAddressIds) {
                $usageStatement = $this->pdo->prepare(
                    'SELECT COUNT(*) FROM HOADON WHERE ID_diaChiGiaoHang = :address_id'
                );
                $deleteAddressStatement = $this->pdo->prepare(
                    'DELETE FROM DIACHIGIAOHANG
                     WHERE ID_diaChi = :address_id AND ID_khachHang = :customer_id'
                );
                foreach ($removedAddressIds as $addressId) {
                    $usageStatement->execute(['address_id' => $addressId]);
                    if ((int) $usageStatement->fetchColumn() > 0) {
                        throw new DomainException('Không thể xóa địa chỉ đã được dùng trong hóa đơn.');
                    }
                    $deleteAddressStatement->execute(['address_id' => $addressId, 'customer_id' => $id]);
                }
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
}
