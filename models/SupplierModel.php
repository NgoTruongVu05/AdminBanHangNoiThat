<?php

class SupplierModel
{
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function getAll($search = '', $status = '', $searchBy = 'identity')
    {
        $sql = 'SELECT ID_nhaCungCap, tenNhaCungCap, tinhThanh, phuongXa, duong, sdt, isDeleted, trangThai
                FROM NHACUNGCAP
                WHERE 1 = 1';
        $params = [];

        if ($search !== '') {
            $needle = '%' . $search . '%';
            if ($searchBy === 'contact') {
                $sql .= ' AND (sdt LIKE :phone_search OR duong LIKE :street_search)';
                $params['phone_search'] = $needle;
                $params['street_search'] = $needle;
            } elseif ($searchBy === 'all') {
                $sql .= ' AND (tenNhaCungCap LIKE :name_search OR sdt LIKE :phone_search
                          OR duong LIKE :street_search OR CAST(ID_nhaCungCap AS CHAR) LIKE :id_search
                          OR CONCAT(\'NCC\', ID_nhaCungCap) LIKE :supplier_code_search)';
                $params['name_search'] = $needle;
                $params['phone_search'] = $needle;
                $params['street_search'] = $needle;
                $params['id_search'] = $needle;
                $params['supplier_code_search'] = $needle;
            } else {
                $sql .= ' AND (tenNhaCungCap LIKE :name_search
                          OR CAST(ID_nhaCungCap AS CHAR) LIKE :id_search
                          OR CONCAT(\'NCC\', ID_nhaCungCap) LIKE :supplier_code_search)';
                $params['name_search'] = $needle;
                $params['id_search'] = $needle;
                $params['supplier_code_search'] = $needle;
            }
        }

        if ($status !== '' && in_array($status, ['0', '1'], true)) {
            $sql .= ' AND trangThai = :status';
            $params['status'] = (int) $status;
        }

        $sql .= ' ORDER BY ID_nhaCungCap DESC';
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);

        return $statement->fetchAll();
    }

    public function getById($id)
    {
        $statement = $this->pdo->prepare(
            'SELECT ID_nhaCungCap, tenNhaCungCap, tinhThanh, phuongXa, duong, sdt, isDeleted, trangThai
             FROM NHACUNGCAP WHERE ID_nhaCungCap = :id'
        );
        $statement->execute(['id' => $id]);
        $supplier = $statement->fetch();

        return $supplier ?: null;
    }

    public function getActiveOptions($includeId = null)
    {
        $sql = 'SELECT ID_nhaCungCap, tenNhaCungCap, trangThai
                FROM NHACUNGCAP WHERE trangThai = 1';
        $params = [];
        if ($includeId !== null) {
            $sql .= ' OR ID_nhaCungCap = :include_id';
            $params['include_id'] = $includeId;
        }
        $sql .= ' ORDER BY tenNhaCungCap';

        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);
        return $statement->fetchAll();
    }

    public function save($data, $id = null)
    {
        $name = trim((string) ($data['tenNhaCungCap'] ?? ''));
        $province = filter_var($data['tinhThanh'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $ward = filter_var($data['phuongXa'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $street = trim((string) ($data['duong'] ?? ''));
        $phone = trim((string) ($data['sdt'] ?? ''));

        if ($name === '' || $province === false || $ward === false || $street === '') {
            throw new InvalidArgumentException('Vui lòng nhập tên, địa chỉ và mã tỉnh/thành, phường/xã hợp lệ.');
        }
        if ($phone !== '' && !preg_match('/^[0-9+()\\-\\s]{8,20}$/', $phone)) {
            throw new InvalidArgumentException('Số điện thoại không hợp lệ.');
        }

        $values = [
            'tenNhaCungCap' => $name,
            'tinhThanh' => $province,
            'phuongXa' => $ward,
            'duong' => $street,
            'sdt' => $phone,
        ];

        if ($id === null) {
            $statement = $this->pdo->prepare(
                'INSERT INTO NHACUNGCAP (tenNhaCungCap, tinhThanh, phuongXa, duong, sdt, isDeleted, trangThai)
                 VALUES (:tenNhaCungCap, :tinhThanh, :phuongXa, :duong, :sdt, 1, 1)'
            );
            $statement->execute($values);
            return (int) $this->pdo->lastInsertId();
        }

        $values['id'] = $id;
        $statement = $this->pdo->prepare(
            'UPDATE NHACUNGCAP
             SET tenNhaCungCap = :tenNhaCungCap, tinhThanh = :tinhThanh, phuongXa = :phuongXa,
                 duong = :duong, sdt = :sdt
             WHERE ID_nhaCungCap = :id'
        );
        $statement->execute($values);

        return $id;
    }

    public function updateStatus($id, $status)
    {
        $statement = $this->pdo->prepare(
            'UPDATE NHACUNGCAP SET trangThai = :status WHERE ID_nhaCungCap = :id'
        );
        $statement->execute(['status' => $status, 'id' => $id]);
        if ($statement->rowCount() === 0 && !$this->getById($id)) {
            throw new InvalidArgumentException('Không tìm thấy nhà cung cấp.');
        }
    }

    public function deleteUnused($id)
    {
        $supplier = $this->getById($id);
        if (!$supplier) {
            throw new InvalidArgumentException('Không tìm thấy nhà cung cấp.');
        }
        if ((int) $supplier['isDeleted'] !== 1) {
            throw new DomainException('Nhà cung cấp đã được sử dụng trong phiếu nhập nên không thể xóa.');
        }

        $statement = $this->pdo->prepare(
            'DELETE FROM NHACUNGCAP WHERE ID_nhaCungCap = :id AND isDeleted = 1'
        );
        $statement->execute(['id' => $id]);
        if ($statement->rowCount() !== 1) {
            throw new DomainException('Không thể xóa nhà cung cấp đã phát sinh giao dịch.');
        }
    }
}
