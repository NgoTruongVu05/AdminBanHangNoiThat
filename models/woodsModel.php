<?php
require_once __DIR__ . '/../config/config.php';

function getAllWoods() {
    global $pdo;

    $sql = "
        SELECT
            lg.ID_maGo,
            lg.tenGo,
            lg.trangThai,
            lg.isDeleted,
            COUNT(sp.ID_sanPham) AS soLuongSanPham
        FROM loaigo AS lg
        LEFT JOIN sanpham AS sp
            ON sp.ID_maGo = lg.ID_maGo
        GROUP BY lg.ID_maGo, lg.tenGo, lg.trangThai, lg.isDeleted
        ORDER BY lg.ID_maGo DESC
    ";

    return $pdo->query($sql)->fetchAll();
}

function getWoodById($id) {
    global $pdo;

    $statement = $pdo->prepare('SELECT * FROM loaigo WHERE ID_maGo = :id');
    $statement->execute(['id' => $id]);
    $wood = $statement->fetch();

    return $wood ?: null;
}

function validateWoodName($name) {
    $name = trim((string)$name);
    if (preg_match('/^.{1,255}$/us', $name) !== 1) {
        throw new InvalidArgumentException('Tên loại gỗ không hợp lệ.');
    }

    return $name;
}

function createWood($name) {
    global $pdo;
    $name = validateWoodName($name);

    $statement = $pdo->prepare('INSERT INTO loaigo (tenGo, isDeleted, trangThai) VALUES (:name, 1, 1)');
    $statement->execute(['name' => $name]);

    return (int)$pdo->lastInsertId();
}

function updateWood($id, $name) {
    global $pdo;
    if (!getWoodById($id)) {
        throw new InvalidArgumentException('Không tìm thấy loại gỗ.');
    }
    $name = validateWoodName($name);

    $statement = $pdo->prepare('UPDATE loaigo SET tenGo = :name WHERE ID_maGo = :id');
    $statement->execute(['name' => $name, 'id' => $id]);
}

function updateWoodStatus($id, $status) {
    global $pdo;
    if (!in_array($status, [0, 1, '0', '1'], true)) {
        throw new InvalidArgumentException('Trạng thái loại gỗ không hợp lệ.');
    }
    $status = (int)$status;
    if (!getWoodById($id)) {
        throw new InvalidArgumentException('Không tìm thấy loại gỗ.');
    }

    $statement = $pdo->prepare('UPDATE loaigo SET trangThai = :status WHERE ID_maGo = :id');
    $statement->execute(['status' => $status, 'id' => $id]);
}

function deleteWood($id) {
    global $pdo;
    $pdo->beginTransaction();
    try {
        $statement = $pdo->prepare('SELECT isDeleted FROM loaigo WHERE ID_maGo = :id FOR UPDATE');
        $statement->execute(['id' => $id]);
        $wood = $statement->fetch();
        if (!$wood) {
            throw new InvalidArgumentException('Không tìm thấy loại gỗ.');
        }
        if ((int)$wood['isDeleted'] !== 1) {
            throw new DomainException('Không thể xóa loại gỗ này.');
        }

        $usage = $pdo->prepare('SELECT COUNT(*) FROM sanpham WHERE ID_maGo = :id');
        $usage->execute(['id' => $id]);
        if ((int)$usage->fetchColumn() > 0) {
            throw new DomainException('Không thể xóa loại gỗ đang được sản phẩm sử dụng.');
        }

        $delete = $pdo->prepare('DELETE FROM loaigo WHERE ID_maGo = :id AND isDeleted = 1');
        $delete->execute(['id' => $id]);
        if ($delete->rowCount() !== 1) {
            throw new DomainException('Không thể xóa loại gỗ này.');
        }
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}
