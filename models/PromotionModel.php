<?php

class PromotionModel
{
    public const TYPES = [
        'product' => ['KMTHEOSANPHAM', 'ID_sanPham', 'Theo sản phẩm'],
        'invoice' => ['KMTHEOHD', 'ID_KM_HD', 'Theo hóa đơn'],
        'voucher' => ['KMTHEOVOUCHER', 'ID_voucher', 'Theo voucher'],
    ];

    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function getPrograms(): array
    {
        return $this->pdo->query(
            'SELECT p.*, COALESCE(r.ruleCount, 0) AS ruleCount, (' . $this->programUsedCondition('p.ID_maCTKM') . ') AS hasBeenUsed
             FROM CHUONGTRINHKHUYENMAI p
             LEFT JOIN (
                 SELECT ID_maCTKM, COUNT(*) AS ruleCount FROM (
                     SELECT ID_maCTKM FROM KMTHEOSANPHAM
                     UNION ALL SELECT ID_maCTKM FROM KMTHEOHD
                     UNION ALL SELECT ID_maCTKM FROM KMTHEOVOUCHER
                 ) rules GROUP BY ID_maCTKM
             ) r ON r.ID_maCTKM = p.ID_maCTKM
             ORDER BY p.ngayBD DESC, p.ID_maCTKM DESC'
        )->fetchAll();
    }

    private function programUsedCondition(string $programId): string
    {
        return "EXISTS (SELECT 1 FROM HOADON h WHERE h.ID_maCTKM = $programId)
             OR EXISTS (SELECT 1 FROM CHITIETHOADON ct WHERE ct.ID_maCTKM = $programId)";
    }

    private function requireUnusedProgram(string $id): void
    {
        $statement = $this->pdo->prepare('SELECT ' . $this->programUsedCondition('p.ID_maCTKM')
            . ' FROM CHUONGTRINHKHUYENMAI p WHERE p.ID_maCTKM = :id');
        $statement->execute(['id' => $id]);
        if ((int) $statement->fetchColumn() === 1) {
            throw new DomainException('Chương trình đã được dùng trong hóa đơn.');
        }
    }

    public function getRules(string $type, string $programId = '', string $ruleId = ''): array
    {
        [$table, $key] = self::TYPES[$type];
        $select = match ($type) {
            'product' => 'sp.tenSanPham AS target, NULL AS minimum, NULL AS quantity, NULL AS remaining',
            'invoice' => 'NULL AS target, r.mucTienKM AS minimum, NULL AS quantity, NULL AS remaining',
            'voucher' => 'r.ID_voucher AS target, NULL AS minimum, r.soLuong AS quantity, r.soLuongHienTai AS remaining',
        };
        $join = $type === 'product' ? 'LEFT JOIN SANPHAM sp ON sp.ID_sanPham = r.ID_sanPham' : '';
        $sql = "SELECT r.$key AS ruleId, r.ID_maCTKM, r.phanTram, r.trangThai, $select,
                       p.tenCTKM, p.ngayBD, p.ngayKT, p.trangThai AS programStatus
                FROM $table r INNER JOIN CHUONGTRINHKHUYENMAI p ON p.ID_maCTKM = r.ID_maCTKM $join";
        $parameters = [];
        if ($programId !== '') {
            $sql .= ' WHERE r.ID_maCTKM = :program';
            $parameters['program'] = $programId;
            if ($ruleId !== '') {
                $sql .= " AND r.$key = :rule";
                $parameters['rule'] = $ruleId;
            }
        }
        $statement = $this->pdo->prepare($sql . " ORDER BY p.ngayBD DESC, p.ID_maCTKM, r.$key");
        $statement->execute($parameters);
        return $statement->fetchAll();
    }

    public function getProducts(): array
    {
        return $this->pdo->query(
            'SELECT ID_sanPham, tenSanPham FROM SANPHAM
             WHERE COALESCE(trangThai, 1) <> 0 AND COALESCE(isDeleted, 0) <> 1
             ORDER BY tenSanPham, ID_sanPham'
        )->fetchAll();
    }

    private function acquireActiveProgramLock(): void
    {
        $statement = $this->pdo->prepare("SELECT GET_LOCK('banhangnoithat.active_promotions', 10)");
        $statement->execute();
        if ((int) $statement->fetchColumn() !== 1) {
            throw new RuntimeException('Không thể khóa danh sách chương trình khuyến mãi. Vui lòng thử lại.');
        }
    }

    private function releaseActiveProgramLock(): void
    {
        $statement = $this->pdo->prepare("SELECT RELEASE_LOCK('banhangnoithat.active_promotions')");
        $statement->execute();
        if ((int) $statement->fetchColumn() !== 1) {
            throw new RuntimeException('Không thể giải phóng khóa chương trình khuyến mãi.');
        }
    }

    private function assertActiveProgramCapacity(string $exceptId = ''): void
    {
        $sql = 'SELECT COUNT(*) FROM CHUONGTRINHKHUYENMAI WHERE trangThai = 1';
        $parameters = [];
        if ($exceptId !== '') {
            $sql .= ' AND ID_maCTKM <> :id';
            $parameters['id'] = $exceptId;
        }
        $statement = $this->pdo->prepare($sql);
        $statement->execute($parameters);
        if ((int) $statement->fetchColumn() >= 2) {
            throw new DomainException('Tối đa 2 chương trình khuyến mãi được hoạt động cùng lúc.');
        }
    }

    public function create(array $program, array $rules): string
    {
        $isActive = (int) $program['status'] === 1;
        if ($isActive) {
            $this->acquireActiveProgramLock();
        }
        try {
            if ($isActive) {
                $this->assertActiveProgramCapacity();
            }
            $maximum = (int) $this->pdo->query(
                "SELECT MAX(CAST(SUBSTRING(ID_maCTKM, 3) AS UNSIGNED))
                 FROM CHUONGTRINHKHUYENMAI WHERE ID_maCTKM REGEXP '^KM[0-9]{1,12}$'"
            )->fetchColumn();
            for ($offset = 1; $offset <= 5; $offset++) {
                $id = 'KM' . str_pad((string) ($maximum + $offset), 2, '0', STR_PAD_LEFT);
                $this->pdo->beginTransaction();
                try {
                    $statement = $this->pdo->prepare(
                        'INSERT INTO CHUONGTRINHKHUYENMAI (ID_maCTKM, tenCTKM, ngayBD, ngayKT, ghiChu, trangThai, isDeleted)
                         VALUES (:id, :name, :starts, :ends, :note, :status, :empty)'
                    );
                    $statement->execute($program + ['id' => $id, 'empty' => (int) !$rules]);
                } catch (PDOException $exception) {
                    $this->pdo->rollBack();
                    if (($exception->errorInfo[1] ?? null) === 1062) {
                        continue;
                    }
                    throw $exception;
                }
                try {
                    $this->insertRules($id, $rules, $program['status']);
                    $this->pdo->commit();
                    return $id;
                } catch (Throwable $exception) {
                    $this->pdo->rollBack();
                    throw $exception;
                }
            }
            throw new DomainException('Mã chương trình vừa được sử dụng. Vui lòng thử lại.');
        } finally {
            if ($isActive) {
                $this->releaseActiveProgramLock();
            }
        }
    }

    public function addRules(string $id, array $rules, string $today): void
    {
        $this->pdo->beginTransaction();
        try {
            $statement = $this->pdo->prepare(
                'SELECT trangThai, ngayKT FROM CHUONGTRINHKHUYENMAI WHERE ID_maCTKM = :id FOR UPDATE'
            );
            $statement->execute(['id' => $id]);
            $program = $statement->fetch();
            if (!$program || (int) $program['trangThai'] !== 1 || $program['ngayKT'] < $today) {
                throw new DomainException('Chỉ thêm ưu đãi vào chương trình đang mở và chưa hết hạn.');
            }
            $this->insertRules($id, $rules, 1);
            $statement = $this->pdo->prepare('UPDATE CHUONGTRINHKHUYENMAI SET isDeleted = 0 WHERE ID_maCTKM = :id');
            $statement->execute(['id' => $id]);
            $this->pdo->commit();
        } catch (Throwable $exception) {
            $this->pdo->rollBack();
            throw $exception;
        }
    }

    private function insertRules(string $program, array $rules, int $status): void
    {
        foreach ($rules as $rule) {
            $parameters = ['program' => $program, 'percent' => $rule['percent'], 'status' => $status];
            switch ($rule['type']) {
                case 'product':
                    $sql = 'INSERT INTO KMTHEOSANPHAM (ID_maCTKM, ID_sanPham, phanTram, trangThai)
                            SELECT :program, ID_sanPham, :percent, :status FROM SANPHAM
                            WHERE ID_sanPham = :product AND COALESCE(trangThai, 1) <> 0 AND COALESCE(isDeleted, 0) <> 1';
                    $parameters['product'] = $rule['product'];
                    break;
                case 'invoice':
                    $sql = 'INSERT INTO KMTHEOHD (ID_maCTKM, mucTienKM, phanTram, trangThai)
                            VALUES (:program, :minimum, :percent, :status)';
                    $parameters['minimum'] = $rule['minimum'];
                    break;
                case 'voucher':
                    $sql = 'INSERT INTO KMTHEOVOUCHER (ID_maCTKM, ID_voucher, phanTram, soLuong, soLuongHienTai, trangThai)
                            VALUES (:program, :voucher, :percent, :quantity, :remaining, :status)';
                    $parameters += ['voucher' => $rule['voucher'], 'quantity' => $rule['quantity'], 'remaining' => $rule['quantity']];
                    break;
                default:
                    throw new InvalidArgumentException('Loại ưu đãi không hợp lệ.');
            }
            try {
                $statement = $this->pdo->prepare($sql);
                $statement->execute($parameters);
            } catch (PDOException $exception) {
                if (($exception->errorInfo[1] ?? null) === 1062) {
                    throw new DomainException($rule['type'] === 'product'
                        ? 'Sản phẩm đã có ưu đãi trong chương trình này.'
                        : 'Mã voucher đã tồn tại.');
                }
                throw $exception;
            }
            if ($statement->rowCount() !== 1) {
                throw new DomainException('Sản phẩm đã chọn không còn khả dụng.');
            }
        }
    }

    public function updateProgram(string $id, array $program): void
    {
        $statement = $this->pdo->prepare(
            'UPDATE CHUONGTRINHKHUYENMAI SET tenCTKM = :name, ngayBD = :starts, ngayKT = :ends, ghiChu = :note
             WHERE ID_maCTKM = :id'
        );
        $statement->execute($program + ['id' => $id]);
    }

    public function updateProgramStatus(string $id, int $status): void
    {
        if ($status === 1) {
            $this->acquireActiveProgramLock();
            try {
                $this->pdo->beginTransaction();
                $this->assertActiveProgramCapacity($id);
                $sql = 'UPDATE CHUONGTRINHKHUYENMAI SET trangThai = 1 WHERE ID_maCTKM = :id';
                $sql .= ' AND NOT (' . $this->programUsedCondition('CHUONGTRINHKHUYENMAI.ID_maCTKM') . ')';
                $statement = $this->pdo->prepare($sql);
                $statement->execute(['id' => $id]);
                if ($statement->rowCount() === 0) {
                    $this->requireUnusedProgram($id);
                }
                $this->pdo->commit();
            } catch (Throwable $exception) {
                if ($this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }
                throw $exception;
            } finally {
                $this->releaseActiveProgramLock();
            }
            return;
        }

        $sql = 'UPDATE CHUONGTRINHKHUYENMAI SET trangThai = :status WHERE ID_maCTKM = :id';
        $statement = $this->pdo->prepare($sql);
        $statement->execute(['status' => $status, 'id' => $id]);
    }

    public function deleteProgram(string $id): void
    {
        $statement = $this->pdo->prepare(
            'DELETE FROM CHUONGTRINHKHUYENMAI WHERE ID_maCTKM = :id AND isDeleted = 1
             AND NOT EXISTS (SELECT 1 FROM KMTHEOSANPHAM r WHERE r.ID_maCTKM = CHUONGTRINHKHUYENMAI.ID_maCTKM)
             AND NOT EXISTS (SELECT 1 FROM KMTHEOHD r WHERE r.ID_maCTKM = CHUONGTRINHKHUYENMAI.ID_maCTKM)
             AND NOT EXISTS (SELECT 1 FROM KMTHEOVOUCHER r WHERE r.ID_maCTKM = CHUONGTRINHKHUYENMAI.ID_maCTKM)
             AND NOT (' . $this->programUsedCondition('CHUONGTRINHKHUYENMAI.ID_maCTKM') . ')'
        );
        $statement->execute(['id' => $id]);
        if ($statement->rowCount() !== 1) {
            $this->requireUnusedProgram($id);
            throw new DomainException('Chỉ có thể xóa chương trình chưa từng được gắn ưu đãi.');
        }
    }

    public function updateRule(string $type, string $programId, string $ruleId, array $values): void
    {
        [$table, $key] = self::TYPES[$type];
        $parameters = ['program' => $programId, 'rule' => $ruleId];
        $guard = '';
        if (isset($values['status'])) {
            $set = 'trangThai = :status';
            $parameters['status'] = $values['status'];
        } else {
            $set = 'phanTram = :percent';
            $parameters['percent'] = $values['percent'];
            if ($type === 'voucher') {
                $set .= ', soLuong = :quantity, soLuongHienTai = :remaining';
                $parameters += ['quantity' => $values['quantity'], 'remaining' => $values['remaining'], 'original' => $values['original']];
                $guard = ' AND soLuongHienTai = :original';
            }
        }
        $statement = $this->pdo->prepare("UPDATE $table SET $set WHERE ID_maCTKM = :program AND $key = :rule$guard");
        $statement->execute($parameters);
        if ($guard !== '' && $statement->rowCount() === 0) {
            $current = $this->getRules($type, $programId, $ruleId)[0] ?? null;
            if (!$current || (int) $current['remaining'] !== $values['remaining']
                || (int) $current['quantity'] !== $values['quantity'] || (float) $current['phanTram'] !== (float) $values['percent']) {
                throw new DomainException('Số lượt voucher vừa thay đổi. Vui lòng mở lại biểu mẫu để cập nhật.');
            }
        }
    }
}
