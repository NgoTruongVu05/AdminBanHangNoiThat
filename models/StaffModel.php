<?php

class StaffModel
{
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function getAll($search = '', $status = '', $searchBy = 'identity', $role = '')
    {
        $sql =
            "SELECT nv.CCCD, nv.hoTen, nv.sdt, nv.email, nv.vaiTro,
                    accounts.trangThai, COALESCE(accounts.soTaiKhoan, 0) AS soTaiKhoan
             FROM NHANVIEN nv
             LEFT JOIN (
                 SELECT CCCD_nhanVien, MAX(trangThai) AS trangThai, COUNT(*) AS soTaiKhoan
                 FROM DANGNHAP
                 WHERE loaiTaiKhoan = 'NHANVIEN'
                 GROUP BY CCCD_nhanVien
             ) accounts ON accounts.CCCD_nhanVien = nv.CCCD";
        $conditions = [];
        $parameters = [];

        if ($search !== '') {
            $needle = '%' . $search . '%';
            if ($searchBy === 'contact') {
                $conditions[] = '(nv.sdt LIKE :phone_search OR nv.email LIKE :email_search)';
                $parameters['phone_search'] = $needle;
                $parameters['email_search'] = $needle;
            } elseif ($searchBy === 'all') {
                $conditions[] = '(nv.CCCD LIKE :cccd_search OR nv.hoTen LIKE :name_search
                                  OR nv.sdt LIKE :phone_search OR nv.email LIKE :email_search)';
                $parameters['cccd_search'] = $needle;
                $parameters['name_search'] = $needle;
                $parameters['phone_search'] = $needle;
                $parameters['email_search'] = $needle;
            } else {
                $conditions[] = '(nv.CCCD LIKE :cccd_search OR nv.hoTen LIKE :name_search)';
                $parameters['cccd_search'] = $needle;
                $parameters['name_search'] = $needle;
            }
        }

        if ($role !== '') {
            $conditions[] = 'nv.vaiTro = :role';
            $parameters['role'] = $role;
        }

        if ($status === 'active') {
            $conditions[] = 'accounts.soTaiKhoan > 0 AND accounts.trangThai = 1';
        } elseif ($status === 'locked') {
            $conditions[] = 'accounts.soTaiKhoan > 0 AND (accounts.trangThai IS NULL OR accounts.trangThai <> 1)';
        } elseif ($status === 'none') {
            $conditions[] = 'accounts.soTaiKhoan IS NULL';
        }

        if ($conditions) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $sql .= ' ORDER BY nv.vaiTro DESC, nv.hoTen ASC, nv.CCCD ASC';

        $statement = $this->pdo->prepare($sql);
        $statement->execute($parameters);

        return $statement->fetchAll();
    }

    public function validateNewStaff(array $data)
    {
        $read = static function ($value) {
            return is_scalar($value) ? trim((string) $value) : '';
        };
        $username = $read($data['tenDangNhap'] ?? '');
        $password = is_scalar($data['matKhau'] ?? null) ? (string) $data['matKhau'] : '';
        $cccd = $read($data['CCCD'] ?? '');

        if ($username === '' || mb_strlen($username, 'UTF-8') > 100) {
            throw new InvalidArgumentException('Tên đăng nhập là bắt buộc và tối đa 100 ký tự.');
        }
        if (mb_strlen($password, 'UTF-8') < 6 || mb_strlen($password, 'UTF-8') > 255) {
            throw new InvalidArgumentException('Mật khẩu phải có từ 6 đến 255 ký tự.');
        }
        if (!preg_match('/^[0-9]{12}$/D', $cccd)) {
            throw new InvalidArgumentException('CCCD nhân viên phải gồm đúng 12 chữ số.');
        }

        return array_merge([
            'tenDangNhap' => $username,
            'matKhau' => $password,
            'CCCD' => $cccd,
        ], $this->validateStaffDetails($data));
    }

    public function validateStaffDetails(array $data)
    {
        $read = static function ($value) {
            return is_scalar($value) ? trim((string) $value) : '';
        };
        $name = $read($data['hoTen'] ?? '');
        $phone = $read($data['sdt'] ?? '');
        $email = $read($data['email'] ?? '');
        $role = $read($data['vaiTro'] ?? '0');

        if ($name === '' || mb_strlen($name, 'UTF-8') > 255) {
            throw new InvalidArgumentException('Họ và tên là bắt buộc và tối đa 255 ký tự.');
        }
        if ($phone !== '' && !preg_match('/^[0-9]{10,11}$/D', $phone)) {
            throw new InvalidArgumentException('Số điện thoại phải gồm 10 đến 11 chữ số.');
        }
        if (mb_strlen($email, 'UTF-8') > 255 || ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL))) {
            throw new InvalidArgumentException('Địa chỉ email không hợp lệ.');
        }
        if (!in_array($role, ['0', '1'], true)) {
            throw new InvalidArgumentException('Vai trò nhân viên không hợp lệ.');
        }

        return [
            'hoTen' => $name,
            'sdt' => $phone !== '' ? $phone : null,
            'email' => $email !== '' ? $email : null,
            'vaiTro' => (int) $role,
        ];
    }

    public function usernameExists($username)
    {
        $statement = $this->pdo->prepare(
            "SELECT 1 FROM DANGNHAP
             WHERE tenDangNhap = :username AND loaiTaiKhoan = 'NHANVIEN'
             LIMIT 1"
        );
        $statement->execute(['username' => $username]);

        return $statement->fetchColumn() !== false;
    }

    public function create(array $staff, $passwordHash)
    {
        $ownsTransaction = !$this->pdo->inTransaction();
        if ($ownsTransaction) {
            $this->pdo->beginTransaction();
        }

        try {
            $staffStatement = $this->pdo->prepare(
                'INSERT INTO NHANVIEN (CCCD, hoTen, sdt, email, vaiTro)
                 VALUES (:cccd, :name, :phone, :email, :role)'
            );
            $staffStatement->execute([
                'cccd' => $staff['CCCD'],
                'name' => $staff['hoTen'],
                'phone' => $staff['sdt'],
                'email' => $staff['email'],
                'role' => $staff['vaiTro'],
            ]);

            $accountStatement = $this->pdo->prepare(
                "INSERT INTO DANGNHAP
                    (tenDangNhap, loaiTaiKhoan, matKhau, ID_khachHang, CCCD_nhanVien, trangThai)
                 VALUES (:username, 'NHANVIEN', :password, NULL, :cccd, 1)"
            );
            $accountStatement->execute([
                'username' => $staff['tenDangNhap'],
                'password' => $passwordHash,
                'cccd' => $staff['CCCD'],
            ]);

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

    public function updateInfo($cccd, array $staff)
    {
        $statement = $this->pdo->prepare(
            'UPDATE NHANVIEN
             SET hoTen = :name, sdt = :phone, email = :email, vaiTro = :role
             WHERE CCCD = :cccd'
        );
        $statement->execute([
            'name' => $staff['hoTen'],
            'phone' => $staff['sdt'],
            'email' => $staff['email'],
            'role' => $staff['vaiTro'],
            'cccd' => $cccd,
        ]);

        if ($statement->rowCount() === 0) {
            $exists = $this->pdo->prepare('SELECT 1 FROM NHANVIEN WHERE CCCD = :cccd LIMIT 1');
            $exists->execute(['cccd' => $cccd]);
            if ($exists->fetchColumn() === false) {
                throw new InvalidArgumentException('Không tìm thấy nhân viên cần cập nhật.');
            }
        }
    }

    public function toggleStatus($cccd)
    {
        $this->pdo->beginTransaction();
        try {
            $statement = $this->pdo->prepare(
                "SELECT trangThai FROM DANGNHAP
                 WHERE CCCD_nhanVien = :cccd AND loaiTaiKhoan = 'NHANVIEN'
                 FOR UPDATE"
            );
            $statement->execute(['cccd' => $cccd]);
            $statuses = $statement->fetchAll(PDO::FETCH_COLUMN);
            if (!$statuses) {
                throw new InvalidArgumentException('Nhân viên chưa có tài khoản đăng nhập để đổi trạng thái.');
            }

            $hasActiveAccount = in_array(1, array_map('intval', $statuses), true);
            $newStatus = $hasActiveAccount ? 0 : 1;
            $update = $this->pdo->prepare(
                "UPDATE DANGNHAP SET trangThai = :status
                 WHERE CCCD_nhanVien = :cccd AND loaiTaiKhoan = 'NHANVIEN'"
            );
            $update->execute(['status' => $newStatus, 'cccd' => $cccd]);
            $this->pdo->commit();

            return $newStatus;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }
}
