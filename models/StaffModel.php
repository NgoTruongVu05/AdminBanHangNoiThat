<?php

class StaffModel
{
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function getAll($search = '', $status = '')
    {
        $sql =
            "SELECT nv.CCCD, nv.hoTen, nv.sdt, nv.vaiTro,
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
            $conditions[] = '(nv.CCCD LIKE :cccd_search OR nv.hoTen LIKE :name_search)';
            $needle = '%' . $search . '%';
            $parameters['cccd_search'] = $needle;
            $parameters['name_search'] = $needle;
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
