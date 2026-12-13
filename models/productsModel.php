<?php
require_once __DIR__ . '/../config/config.php';

function getAllProducts() {
    global $pdo;

    $sql = "
        SELECT
            sp.*,
            kd.ID_loaiSP,
            kd.tenKieuDang,
            lsp.tenLoai,
            lg.tenGo,
            ncc.tenNhaCungCap
        FROM sanpham AS sp
        JOIN kieudang AS kd
            ON kd.ID_kieuDang = sp.ID_kieuDang
        JOIN loaisp AS lsp
            ON lsp.ID_loaiSP = kd.ID_loaiSP
        JOIN loaigo AS lg
            ON lg.ID_maGo = sp.ID_maGo
        JOIN nhacungcap AS ncc
            ON ncc.ID_nhaCungCap = sp.ID_nhaCungCap
        ORDER BY sp.ID_sanPham ASC
    ";

    return $pdo->query($sql)->fetchAll();
}

function getProductById($id) {
    global $pdo;

    $statement = $pdo->prepare("
        SELECT sp.*, kd.ID_loaiSP, kd.tenKieuDang, lsp.tenLoai, lg.tenGo, ncc.tenNhaCungCap
        FROM sanpham AS sp
        LEFT JOIN kieudang AS kd ON kd.ID_kieuDang = sp.ID_kieuDang
        LEFT JOIN loaisp AS lsp ON lsp.ID_loaiSP = kd.ID_loaiSP
        LEFT JOIN loaigo AS lg ON lg.ID_maGo = sp.ID_maGo
        LEFT JOIN nhacungcap AS ncc ON ncc.ID_nhaCungCap = sp.ID_nhaCungCap
        WHERE sp.ID_sanPham = :id
    ");
    $statement->execute(['id' => $id]);
    $product = $statement->fetch();

    return $product ?: null;
}

function getProductCategoryOptions() {
    global $pdo;

    return $pdo->query("
        SELECT ID_loaiSP, tenLoai, trangThai
        FROM loaisp
        ORDER BY tenLoai
    ")->fetchAll();
}

function getProductWoodOptions() {
    global $pdo;

    return $pdo->query("
        SELECT ID_maGo, tenGo, trangThai
        FROM loaigo
        ORDER BY tenGo
    ")->fetchAll();
}

function getProductStyleOptions() {
    global $pdo;

    return $pdo->query("
        SELECT ID_kieuDang, ID_loaiSP, tenKieuDang, trangThai
        FROM kieudang
        ORDER BY tenKieuDang
    ")->fetchAll();
}

function getProductSupplierOptions() {
    global $pdo;

    return $pdo->query("
        SELECT ID_nhaCungCap, tenNhaCungCap, trangThai
        FROM nhacungcap
        ORDER BY tenNhaCungCap
    ")->fetchAll();
}

function validateProductData($data, $productId = null) {
    global $pdo;

    $name = trim((string)($data['tenSanPham'] ?? ''));
    $categoryId = filter_var($data['ID_loaiSP'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $styleId = filter_var($data['ID_kieuDang'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $woodId = filter_var($data['ID_maGo'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $supplierId = filter_var($data['ID_nhaCungCap'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $price = filter_var($data['donGia'] ?? null, FILTER_VALIDATE_INT, [
        'options' => [
            'min_range' => 1,
            'max_range' => 9999999999999,
        ],
    ]);
    $quantity = filter_var($data['soLuong'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
    $description = trim((string)($data['moTa'] ?? ''));
    $image = trim((string)($data['hinhAnh'] ?? ''));

    if (preg_match('/^.{1,255}$/us', $name) !== 1) {
        throw new InvalidArgumentException('Tên sản phẩm không hợp lệ.');
    }
    if ($categoryId === false || $styleId === false || $woodId === false || $supplierId === false) {
        throw new InvalidArgumentException('Hãy chọn nhà cung cấp, loại sản phẩm, kiểu dáng và loại gỗ hợp lệ.');
    }
    if ($price === false) {
        throw new InvalidArgumentException('Đơn giá phải là số nguyên lớn hơn 0.');
    }
    if ($quantity === false) {
        throw new InvalidArgumentException('Số lượng phải là số nguyên không âm.');
    }
    if (strlen($description) > 65535) {
        throw new InvalidArgumentException('Mô tả sản phẩm quá dài.');
    }
    if (strlen($image) > 2048) {
        throw new InvalidArgumentException('Đường dẫn hình ảnh quá dài.');
    }

    $styleCheck = $pdo->prepare("
        SELECT kd.ID_kieuDang, kd.ID_loaiSP, kd.trangThai AS styleStatus, lsp.trangThai AS categoryStatus
        FROM kieudang AS kd
        INNER JOIN loaisp AS lsp ON lsp.ID_loaiSP = kd.ID_loaiSP
        WHERE kd.ID_kieuDang = :style_id
            AND kd.ID_loaiSP = :category_id
    ");
    $styleCheck->execute(['style_id' => $styleId, 'category_id' => $categoryId]);
    $style = $styleCheck->fetch();
    $existingProduct = $productId ? getProductById($productId) : null;
    $supplierCheck = $pdo->prepare('SELECT trangThai FROM nhacungcap WHERE ID_nhaCungCap = :id');
    $supplierCheck->execute(['id' => $supplierId]);
    $supplierStatus = $supplierCheck->fetchColumn();
    $canKeepLockedSupplier = $existingProduct
        && (int)$existingProduct['ID_nhaCungCap'] === $supplierId;
    if ($supplierStatus === false || ((int)$supplierStatus !== 1 && !$canKeepLockedSupplier)) {
        throw new InvalidArgumentException('Nhà cung cấp không tồn tại hoặc đang bị khóa.');
    }

    $canKeepLockedStyle = $existingProduct
        && (int)$existingProduct['ID_kieuDang'] === $styleId
        && (int)$existingProduct['ID_loaiSP'] === $categoryId;
    if (!$style || (
        ((int)$style['styleStatus'] !== 1 || (int)$style['categoryStatus'] !== 1)
        && !$canKeepLockedStyle
    )) {
        throw new InvalidArgumentException('Kiểu dáng không thuộc loại sản phẩm đã chọn hoặc đang bị khóa.');
    }

    $woodCheck = $pdo->prepare("
        SELECT ID_maGo, trangThai FROM loaigo
        WHERE ID_maGo = :id
    ");
    $woodCheck->execute(['id' => $woodId]);
    $wood = $woodCheck->fetch();
    $canKeepLockedWood = $existingProduct && (int)$existingProduct['ID_maGo'] === $woodId;
    if (!$wood || ((int)$wood['trangThai'] !== 1 && !$canKeepLockedWood)) {
        throw new InvalidArgumentException('Loại gỗ không tồn tại hoặc đang bị khóa.');
    }

    return [
        'tenSanPham' => $name,
        'donGia' => $price,
        'soLuong' => $quantity,
        'ID_nhaCungCap' => $supplierId,
        'ID_kieuDang' => $styleId,
        'ID_maGo' => $woodId,
        'hinhAnh' => $image !== '' ? $image : null,
        'moTa' => $description !== '' ? $description : null,
    ];
}

function createProduct($data) {
    global $pdo;
    $values = validateProductData($data);

    $statement = $pdo->prepare("
        INSERT INTO sanpham (tenSanPham, donGia, soLuong, ID_nhaCungCap, ID_kieuDang, ID_maGo, hinhAnh, moTa, isDeleted, trangThai)
        VALUES (:tenSanPham, :donGia, :soLuong, :ID_nhaCungCap, :ID_kieuDang, :ID_maGo, :hinhAnh, :moTa, 1, 1)
    ");
    $statement->execute($values);

    return (int)$pdo->lastInsertId();
}

function updateProduct($id, $data) {
    global $pdo;
    if (!getProductById($id)) {
        throw new InvalidArgumentException('Không tìm thấy sản phẩm.');
    }
    $values = validateProductData($data, $id);
    $values['id'] = $id;

    $statement = $pdo->prepare("
        UPDATE sanpham
        SET tenSanPham = :tenSanPham,
            donGia = :donGia,
            soLuong = :soLuong,
            ID_nhaCungCap = :ID_nhaCungCap,
            ID_kieuDang = :ID_kieuDang,
            ID_maGo = :ID_maGo,
            hinhAnh = :hinhAnh,
            moTa = :moTa
        WHERE ID_sanPham = :id
    ");
    $statement->execute($values);
}

function updateProductStatus($id, $status) {
    global $pdo;
    if (!in_array($status, [0, 1, '0', '1'], true)) {
        throw new InvalidArgumentException('Trạng thái sản phẩm không hợp lệ.');
    }
    $status = (int)$status;
    if (!getProductById($id)) {
        throw new InvalidArgumentException('Không tìm thấy sản phẩm.');
    }

    $statement = $pdo->prepare('UPDATE sanpham SET trangThai = :status WHERE ID_sanPham = :id');
    $statement->execute(['status' => $status, 'id' => $id]);
}

function deleteProduct($id) {
    global $pdo;
    $pdo->beginTransaction();
    try {
        $statement = $pdo->prepare('SELECT isDeleted FROM sanpham WHERE ID_sanPham = :id FOR UPDATE');
        $statement->execute(['id' => $id]);
        $product = $statement->fetch();
        if (!$product) {
            throw new InvalidArgumentException('Không tìm thấy sản phẩm.');
        }
        if ((int)$product['isDeleted'] !== 1) {
            throw new DomainException('Không thể xóa sản phẩm này.');
        }

        $usage = $pdo->prepare("
            SELECT
                (SELECT COUNT(*) FROM chitiethoadon WHERE ID_sanPham = :order_id) +
                (SELECT COUNT(*) FROM chitietphieunhap WHERE ID_sanPham = :import_id) +
                (SELECT COUNT(*) FROM kmtheosanpham WHERE ID_sanPham = :promotion_id)
        ");
        $usage->execute(['order_id' => $id, 'import_id' => $id, 'promotion_id' => $id]);
        if ((int)$usage->fetchColumn() > 0) {
            throw new DomainException('Không thể xóa sản phẩm đã phát sinh hóa đơn, phiếu nhập hoặc khuyến mãi.');
        }

        $delete = $pdo->prepare('DELETE FROM sanpham WHERE ID_sanPham = :id AND isDeleted = 1');
        $delete->execute(['id' => $id]);
        if ($delete->rowCount() !== 1) {
            throw new DomainException('Không thể xóa sản phẩm này.');
        }

        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}
