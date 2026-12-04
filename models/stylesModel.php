<?php
require_once __DIR__ . '/../config/config.php';

function getAllStyles() {
    global $pdo;

    $sql = "
        SELECT
            kd.ID_kieuDang,
            kd.ID_loaiSP,
            kd.tenKieuDang,
            kd.trangThai,
            kd.isDeleted,
            lsp.tenLoai,
            COUNT(sp.ID_sanPham) AS soLuongSanPham
        FROM kieudang AS kd
        INNER JOIN loaisp AS lsp
            ON lsp.ID_loaiSP = kd.ID_loaiSP
        LEFT JOIN sanpham AS sp
            ON sp.ID_kieuDang = kd.ID_kieuDang
        GROUP BY
            kd.ID_kieuDang,
            kd.ID_loaiSP,
            kd.tenKieuDang,
            kd.trangThai,
            kd.isDeleted,
            lsp.tenLoai
        ORDER BY kd.ID_kieuDang DESC
    ";

    return $pdo->query($sql)->fetchAll();
}

function getStyleById($id) {
    global $pdo;

    $statement = $pdo->prepare('SELECT * FROM kieudang WHERE ID_kieuDang = :id');
    $statement->execute(['id' => $id]);
    $style = $statement->fetch();

    return $style ?: null;
}

function getStyleCategoryOptions() {
    global $pdo;

    return $pdo->query("
        SELECT ID_loaiSP, tenLoai, trangThai
        FROM loaisp
        ORDER BY tenLoai
    ")->fetchAll();
}

function validateStyleData($name, $categoryId, $styleId = null) {
    global $pdo;
    $name = trim((string)$name);
    $categoryId = filter_var($categoryId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

    if (preg_match('/^.{1,255}$/us', $name) !== 1) {
        throw new InvalidArgumentException('Tên kiểu dáng không hợp lệ.');
    }
    if ($categoryId === false) {
        throw new InvalidArgumentException('Hãy chọn loại sản phẩm hợp lệ.');
    }

    $categoryCheck = $pdo->prepare('SELECT ID_loaiSP, trangThai FROM loaisp WHERE ID_loaiSP = :id');
    $categoryCheck->execute(['id' => $categoryId]);
    $category = $categoryCheck->fetch();
    $existingStyle = $styleId ? getStyleById($styleId) : null;
    $canKeepLockedCategory = $existingStyle && (int)$existingStyle['ID_loaiSP'] === $categoryId;
    if (!$category || ((int)$category['trangThai'] !== 1 && !$canKeepLockedCategory)) {
        throw new InvalidArgumentException('Loại sản phẩm không tồn tại hoặc đang bị khóa.');
    }

    return ['name' => $name, 'categoryId' => $categoryId];
}

function createStyle($name, $categoryId) {
    global $pdo;
    $values = validateStyleData($name, $categoryId);

    $statement = $pdo->prepare('INSERT INTO kieudang (ID_loaiSP, tenKieuDang, isDeleted, trangThai) VALUES (:category_id, :name, 1, 1)');
    $statement->execute(['category_id' => $values['categoryId'], 'name' => $values['name']]);

    return (int)$pdo->lastInsertId();
}

function updateStyle($id, $name, $categoryId) {
    global $pdo;
    if (!getStyleById($id)) {
        throw new InvalidArgumentException('Không tìm thấy kiểu dáng.');
    }
    $values = validateStyleData($name, $categoryId, $id);

    $statement = $pdo->prepare('UPDATE kieudang SET ID_loaiSP = :category_id, tenKieuDang = :name WHERE ID_kieuDang = :id');
    $statement->execute(['category_id' => $values['categoryId'], 'name' => $values['name'], 'id' => $id]);
}

function updateStyleStatus($id, $status) {
    global $pdo;
    if (!in_array($status, [0, 1, '0', '1'], true)) {
        throw new InvalidArgumentException('Trạng thái kiểu dáng không hợp lệ.');
    }
    $status = (int)$status;
    if (!getStyleById($id)) {
        throw new InvalidArgumentException('Không tìm thấy kiểu dáng.');
    }

    $statement = $pdo->prepare('UPDATE kieudang SET trangThai = :status WHERE ID_kieuDang = :id');
    $statement->execute(['status' => $status, 'id' => $id]);
}

function deleteStyle($id) {
    global $pdo;
    $pdo->beginTransaction();
    try {
        $statement = $pdo->prepare('SELECT isDeleted FROM kieudang WHERE ID_kieuDang = :id FOR UPDATE');
        $statement->execute(['id' => $id]);
        $style = $statement->fetch();
        if (!$style) {
            throw new InvalidArgumentException('Không tìm thấy kiểu dáng.');
        }
        if ((int)$style['isDeleted'] !== 1) {
            throw new DomainException('Không thể xóa kiểu dáng này.');
        }

        $usage = $pdo->prepare('SELECT COUNT(*) FROM sanpham WHERE ID_kieuDang = :id');
        $usage->execute(['id' => $id]);
        if ((int)$usage->fetchColumn() > 0) {
            throw new DomainException('Không thể xóa kiểu dáng đang được sản phẩm sử dụng.');
        }

        $delete = $pdo->prepare('DELETE FROM kieudang WHERE ID_kieuDang = :id AND isDeleted = 1');
        $delete->execute(['id' => $id]);
        if ($delete->rowCount() !== 1) {
            throw new DomainException('Không thể xóa kiểu dáng này.');
        }
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}
