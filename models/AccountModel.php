<?php

class AccountModel
{
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function getAccountList($search = '', $status = '', $accountType = '')
    {
        $sql =
            "SELECT dn.tenDangNhap, dn.loaiTaiKhoan, dn.trangThai,
                    COALESCE(nv.hoTen, kh.hoTen) AS hoTen,
                    COALESCE(nv.email, kh.email) AS email
             FROM DANGNHAP dn
             LEFT JOIN NHANVIEN nv ON nv.CCCD = dn.CCCD_nhanVien
             LEFT JOIN KHACHHANG kh ON kh.ID_khachHang = dn.ID_khachHang";
        $conditions = [];
        $parameters = [];

        if (in_array($accountType, ['KHACHHANG', 'NHANVIEN'], true)) {
            $conditions[] = 'dn.loaiTaiKhoan = :account_type';
            $parameters['account_type'] = $accountType;
        }

        if ($search !== '') {
            $conditions[] = '(dn.tenDangNhap LIKE :username_search
                              OR COALESCE(nv.hoTen, kh.hoTen) LIKE :name_search
                              OR COALESCE(nv.email, kh.email) LIKE :email_search)';
            $needle = '%' . $search . '%';
            $parameters['username_search'] = $needle;
            $parameters['name_search'] = $needle;
            $parameters['email_search'] = $needle;
        }

        if ($status === 'active') {
            $conditions[] = 'dn.trangThai = 1';
        } elseif ($status === 'locked') {
            $conditions[] = '(dn.trangThai IS NULL OR dn.trangThai <> 1)';
        }

        if ($conditions) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $sql .= ' ORDER BY dn.tenDangNhap ASC, dn.loaiTaiKhoan ASC';

        $statement = $this->pdo->prepare($sql);
        $statement->execute($parameters);

        return $statement->fetchAll();
    }

    public function getAll($search = '', $status = '', $accountType = '')
    {
        return $this->getAccountList($search, $status, $accountType);
    }

    public function toggleStatus($username, $accountType)
    {
        if (!in_array($accountType, ['KHACHHANG', 'NHANVIEN'], true) || $username === '') {
            throw new InvalidArgumentException('Tài khoản cần đổi trạng thái không hợp lệ.');
        }

        $this->pdo->beginTransaction();
        try {
            $lookup = $this->pdo->prepare(
                'SELECT trangThai FROM DANGNHAP
                 WHERE tenDangNhap = :username AND loaiTaiKhoan = :account_type
                 FOR UPDATE'
            );
            $lookup->execute(['username' => $username, 'account_type' => $accountType]);
            $status = $lookup->fetchColumn();
            if ($status === false) {
                throw new InvalidArgumentException('Không tìm thấy tài khoản cần đổi trạng thái.');
            }

            $newStatus = (int) $status === 1 ? 0 : 1;
            $update = $this->pdo->prepare(
                'UPDATE DANGNHAP SET trangThai = :status
                 WHERE tenDangNhap = :username AND loaiTaiKhoan = :account_type'
            );
            $update->execute([
                'status' => $newStatus,
                'username' => $username,
                'account_type' => $accountType,
            ]);
            $this->pdo->commit();

            return $newStatus;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function validateUpdate(array $data)
    {
        $read = static function ($value) {
            return is_scalar($value) ? trim((string) $value) : '';
        };
        $oldUsername = $read($data['oldUsername'] ?? '');
        $username = $read($data['tenDangNhap'] ?? '');
        $accountType = $read($data['loaiTaiKhoan'] ?? '');
        $password = is_scalar($data['matKhau'] ?? null) ? (string) $data['matKhau'] : '';

        if ($oldUsername === '' || mb_strlen($oldUsername, 'UTF-8') > 100) {
            throw new InvalidArgumentException('Tài khoản cần cập nhật không hợp lệ.');
        }
        if ($username === '' || mb_strlen($username, 'UTF-8') > 100) {
            throw new InvalidArgumentException('Tên đăng nhập là bắt buộc và tối đa 100 ký tự.');
        }
        if (!in_array($accountType, ['NHANVIEN', 'KHACHHANG'], true)) {
            throw new InvalidArgumentException('Loại tài khoản không hợp lệ.');
        }

        $minimumPasswordLength = $accountType === 'KHACHHANG' ? 8 : 6;
        if ($password !== '' && (
            mb_strlen($password, 'UTF-8') < $minimumPasswordLength
            || mb_strlen($password, 'UTF-8') > 255
        )) {
            throw new InvalidArgumentException(
                'Mật khẩu mới phải có từ ' . $minimumPasswordLength . ' đến 255 ký tự.'
            );
        }

        return [
            'oldUsername' => $oldUsername,
            'tenDangNhap' => $username,
            'loaiTaiKhoan' => $accountType,
            'matKhau' => $password,
        ];
    }

    public function updateAccount(array $account, $passwordHash = null)
    {
        $ownsTransaction = !$this->pdo->inTransaction();
        if ($ownsTransaction) {
            $this->pdo->beginTransaction();
        }

        try {
            $lookup = $this->pdo->prepare(
                'SELECT 1 FROM DANGNHAP
                 WHERE tenDangNhap = :username AND loaiTaiKhoan = :account_type
                 LIMIT 1'
            );
            $lookup->execute([
                'username' => $account['oldUsername'],
                'account_type' => $account['loaiTaiKhoan'],
            ]);
            if ($lookup->fetchColumn() === false) {
                throw new InvalidArgumentException('Không tìm thấy tài khoản cần cập nhật.');
            }

            if ($account['tenDangNhap'] !== $account['oldUsername']) {
                $duplicate = $this->pdo->prepare(
                    'SELECT 1 FROM DANGNHAP
                     WHERE tenDangNhap = :username AND loaiTaiKhoan = :account_type
                     LIMIT 1'
                );
                $duplicate->execute([
                    'username' => $account['tenDangNhap'],
                    'account_type' => $account['loaiTaiKhoan'],
                ]);
                if ($duplicate->fetchColumn() !== false) {
                    throw new InvalidArgumentException('Tên đăng nhập đã được sử dụng.');
                }
            }

            $accountSql = 'UPDATE DANGNHAP SET tenDangNhap = :new_username';
            $parameters = [
                'new_username' => $account['tenDangNhap'],
                'old_username' => $account['oldUsername'],
                'account_type' => $account['loaiTaiKhoan'],
            ];
            if ($passwordHash !== null) {
                $accountSql .= ', matKhau = :password';
                $parameters['password'] = $passwordHash;
            }
            $accountSql .= ' WHERE tenDangNhap = :old_username AND loaiTaiKhoan = :account_type';
            $update = $this->pdo->prepare($accountSql);
            $update->execute($parameters);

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
