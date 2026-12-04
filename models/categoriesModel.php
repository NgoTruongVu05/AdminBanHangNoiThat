<?php
require_once __DIR__ . '/../config/config.php';

function getAllCategories() {
    global $pdo;

    $sql = "
        SELECT
            lsp.ID_loaiSP,
            lsp.tenLoai,
            lsp.trangThai,
            lsp.isDeleted,
            COUNT(DISTINCT kd.ID_kieuDang) AS soLuongKieuDang,
            COUNT(DISTINCT sp.ID_sanPham) AS soLuongSanPham
        FROM loaisp AS lsp
        LEFT JOIN kieudang AS kd
            ON kd.ID_loaiSP = lsp.ID_loaiSP
        LEFT JOIN sanpham AS sp
            ON sp.ID_kieuDang = kd.ID_kieuDang
        GROUP BY lsp.ID_loaiSP, lsp.tenLoai, lsp.trangThai, lsp.isDeleted
        ORDER BY lsp.ID_loaiSP DESC
    ";

    return $pdo->query($sql)->fetchAll();
}

function getCategoryById($id) {
    global $pdo;

    $statement = $pdo->prepare('SELECT * FROM loaisp WHERE ID_loaiSP = :id');
    $statement->execute(['id' => $id]);
    $category = $statement->fetch();

    return $category ?: null;
}

function getCategoryOptions() {
    global $pdo;

    return $pdo->query("
        SELECT ID_loaiSP, tenLoai
        FROM loaisp
        WHERE COALESCE(trangThai, 1) = 1
        ORDER BY tenLoai
    ")->fetchAll();
}

function validateCategoryName($name) {
    $name = trim((string)$name);
    if (preg_match('/^.{1,255}$/us', $name) !== 1) {
        throw new InvalidArgumentException('Tên loại sản phẩm không hợp lệ.');
    }

    return $name;
}

function createCategory($name) {
    global $pdo;
    $name = validateCategoryName($name);

    $statement = $pdo->prepare('INSERT INTO loaisp (tenLoai, isDeleted, trangThai) VALUES (:name, 1, 1)');
    $statement->execute(['name' => $name]);

    return (int)$pdo->lastInsertId();
}

function updateCategory($id, $name) {
    global $pdo;
    if (!getCategoryById($id)) {
        throw new InvalidArgumentException('Không tìm thấy loại sản phẩm.');
    }
    $name = validateCategoryName($name);

    $statement = $pdo->prepare('UPDATE loaisp SET tenLoai = :name WHERE ID_loaiSP = :id');
    $statement->execute(['name' => $name, 'id' => $id]);
}

function updateCategoryStatus($id, $status) {
    global $pdo;
    if (!in_array($status, [0, 1, '0', '1'], true)) {
        throw new InvalidArgumentException('Trạng thái loại sản phẩm không hợp lệ.');
    }
    $status = (int)$status;
    if (!getCategoryById($id)) {
        throw new InvalidArgumentException('Không tìm thấy loại sản phẩm.');
    }

    $statement = $pdo->prepare('UPDATE loaisp SET trangThai = :status WHERE ID_loaiSP = :id');
    $statement->execute(['status' => $status, 'id' => $id]);
}

function deleteCategory($id) {
    global $pdo;
    $pdo->beginTransaction();
    try {
        $statement = $pdo->prepare('SELECT isDeleted FROM loaisp WHERE ID_loaiSP = :id FOR UPDATE');
        $statement->execute(['id' => $id]);
        $category = $statement->fetch();
        if (!$category) {
            throw new InvalidArgumentException('Không tìm thấy loại sản phẩm.');
        }
        if ((int)$category['isDeleted'] !== 1) {
            throw new DomainException('Không thể xóa loại sản phẩm này.');
        }

        $usage = $pdo->prepare('SELECT COUNT(*) FROM kieudang WHERE ID_loaiSP = :id');
        $usage->execute(['id' => $id]);
        if ((int)$usage->fetchColumn() > 0) {
            throw new DomainException('Không thể xóa loại sản phẩm đang được kiểu dáng sử dụng.');
        }

        $delete = $pdo->prepare('DELETE FROM loaisp WHERE ID_loaiSP = :id AND isDeleted = 1');
        $delete->execute(['id' => $id]);
        if ($delete->rowCount() !== 1) {
            throw new DomainException('Không thể xóa loại sản phẩm này.');
        }
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}
