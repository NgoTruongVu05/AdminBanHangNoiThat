<?php
require_once __DIR__ . '/../controllers/CatalogRequestHelpers.php';
$csrfToken = catalogCsrfToken();
$products = $GLOBALS['products'] ?? [];
$productCategories = $GLOBALS['productCategories'] ?? [];
$productWoods = $GLOBALS['productWoods'] ?? [];
$productStyles = $GLOBALS['productStyles'] ?? [];
$productSuppliers = $GLOBALS['productSuppliers'] ?? [];
$escapeHtml = static function ($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
};
$productImageUrl = static function ($imagePath) {
    $placeholder = 'assets/images/product-placeholder.svg';
    $imagePath = trim((string)($imagePath ?? ''));
    if ($imagePath === '') {
        return $placeholder;
    }

    $urlParts = parse_url($imagePath);
    if ($urlParts !== false && isset($urlParts['scheme'], $urlParts['host'])
        && in_array(strtolower($urlParts['scheme']), ['http', 'https'], true)) {
        return $imagePath;
    }

    $projectRoot = realpath(__DIR__ . '/..');
    if ($projectRoot === false) {
        return $placeholder;
    }

    $relativePath = ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $imagePath), DIRECTORY_SEPARATOR);
    $filePath = realpath($projectRoot . DIRECTORY_SEPARATOR . $relativePath);
    if ($filePath === false || !is_file($filePath)
        || strpos($filePath, $projectRoot . DIRECTORY_SEPARATOR) !== 0) {
        return $placeholder;
    }

    $webPath = substr($filePath, strlen($projectRoot) + 1);
    return implode('/', array_map('rawurlencode', explode(DIRECTORY_SEPARATOR, $webPath)));
};
?>
<!-- Products View - Quản lý sản phẩm nội thất -->
<div class="toolbar">
    <input class="search" id="search" data-catalog-search placeholder="Tìm kiếm..." aria-label="Nhập nội dung tìm kiếm">
    <select data-search-field aria-label="Trường tìm kiếm">
        <option value="code">Mã sản phẩm</option>
        <option value="name">Tên sản phẩm</option>
        <option value="category">Loại sản phẩm</option>
        <option value="style">Kiểu dáng</option>
        <option value="wood">Loại gỗ</option>
    </select>
    <select id="product-filter" data-status-filter aria-label="Lọc theo trạng thái">
        <option value="">Tất cả trạng thái</option>
        <option value="1">Đang hoạt động</option>
        <option value="0">Bị khóa</option>
    </select>
    <div class="spacer"></div>
    <button class="btn" id="add-btn" data-catalog-action="add"><span class="material-symbols-outlined" aria-hidden="true">add</span><span>Thêm sản phẩm</span></button>
</div>

<section class="view-card">
    <h2>Quản lý sản phẩm nội thất</h2>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Mã sản phẩm</th>
                    <th>Hình ảnh</th>
                    <th>Tên sản phẩm</th>
                    <th>Nhà cung cấp</th>
                    <th>Loại sản phẩm</th>
                    <th>Kiểu dáng</th>
                    <th>Loại gỗ</th>
                    <th>Đơn giá</th>
                    <th>Số lượng</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody id="products-body">
                <?php if (!$products): ?>
                    <tr><td colspan="11">Chưa có sản phẩm.</td></tr>
                <?php else: ?>
                    <?php foreach ($products as $product): ?>
                        <?php $isActive = (int)$product['trangThai'] === 1; ?>
                        <?php $canDelete = (int)$product['isDeleted'] === 1; ?>
                        <tr
                            data-record-id="<?= (int)$product['ID_sanPham'] ?>"
                            data-search-code="<?= $escapeHtml($product['ID_sanPham']) ?>"
                            data-search-name="<?= $escapeHtml($product['tenSanPham']) ?>"
                            data-search-category="<?= $escapeHtml($product['tenLoai'] ?? '') ?>"
                            data-search-style="<?= $escapeHtml($product['tenKieuDang'] ?? '') ?>"
                            data-search-wood="<?= $escapeHtml($product['tenGo'] ?? '') ?>"
                            data-edit-name="<?= $escapeHtml($product['tenSanPham']) ?>"
                            data-edit-supplier-id="<?= $escapeHtml($product['ID_nhaCungCap']) ?>"
                            data-edit-category-id="<?= $escapeHtml($product['ID_loaiSP'] ?? '') ?>"
                            data-edit-style-id="<?= $escapeHtml($product['ID_kieuDang']) ?>"
                            data-edit-wood-id="<?= $escapeHtml($product['ID_maGo']) ?>"
                            data-edit-price="<?= $escapeHtml((int)$product['donGia']) ?>"
                            data-edit-quantity="<?= $escapeHtml($product['soLuong'] ?? 0) ?>"
                            data-edit-description="<?= $escapeHtml($product['moTa'] ?? '') ?>"
                            data-can-delete="<?= (int)$product['isDeleted'] ?>"
                            data-locked="<?= $isActive ? '0' : '1' ?>"
                        >
                            <td><?= $escapeHtml($product['ID_sanPham']) ?></td>
                            <td>
                                <img
                                    class="product-image"
                                    src="<?= $escapeHtml($productImageUrl($product['hinhAnh'] ?? null)) ?>"
                                    alt="Ảnh <?= $escapeHtml($product['tenSanPham']) ?>"
                                    loading="lazy"
                                    decoding="async"
                                >
                            </td>
                            <td><?= $escapeHtml($product['tenSanPham']) ?></td>
                            <td><?= $escapeHtml($product['tenNhaCungCap'] ?? '—') ?></td>
                            <td><?= $escapeHtml($product['tenLoai'] ?? '—') ?></td>
                            <td><?= $escapeHtml($product['tenKieuDang'] ?? '—') ?></td>
                            <td><?= $escapeHtml($product['tenGo'] ?? '—') ?></td>
                            <td><?= number_format((float)$product['donGia'], 0, ',', '.') ?> ₫</td>
                            <td><?= number_format((int)$product['soLuong'], 0, ',', '.') ?></td>
                            <td><span class="tag <?= $isActive ? 'green' : 'locked' ?>"><?= $isActive ? 'Đang hoạt động' : 'Bị khóa' ?></span></td>
                            <td class="actions">
                                <button type="button" class="icon-btn" data-catalog-action="edit" title="Sửa" aria-label="Sửa"><span class="material-symbols-outlined">edit</span></button>
                                <button type="button" class="icon-btn" data-catalog-action="lock" title="<?= $isActive ? 'Khóa' : 'Mở khóa' ?>" aria-label="<?= $isActive ? 'Khóa' : 'Mở khóa' ?>"><span class="material-symbols-outlined"><?= $isActive ? 'lock' : 'lock_open' ?></span></button>
                                <button type="button" class="icon-btn danger" data-catalog-action="delete" title="<?= $canDelete ? 'Xóa' : 'Không thể xóa' ?>" aria-label="<?= $canDelete ? 'Xóa' : 'Không thể xóa' ?>" <?= $canDelete ? '' : 'disabled' ?>><span class="material-symbols-outlined">delete</span></button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                <tr data-filter-empty hidden><td colspan="11">Không tìm thấy sản phẩm phù hợp.</td></tr>
            </tbody>
        </table>
    </div>
</section>

<div class="modal-backdrop product-form-backdrop" data-form-backdrop data-entity-label="sản phẩm" data-add-title="Thêm sản phẩm nội thất" data-edit-title="Cập nhật sản phẩm nội thất" hidden>
    <form class="modal product-form-modal" data-catalog-form method="post" action="index.php?page=products" enctype="multipart/form-data">
        <h2 data-form-title>Thêm sản phẩm nội thất</h2>
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="action" value="create" data-form-action>
        <input type="hidden" name="id" value="" data-form-id>
        <div class="form-row">
            <label for="product-name">Tên sản phẩm</label>
            <input id="product-name" name="tenSanPham" type="text" data-edit-field="editName" required>
        </div>
        <div class="form-row">
            <label for="product-supplier">Nhà cung cấp</label>
            <select id="product-supplier" name="ID_nhaCungCap" data-edit-field="editSupplierId" required>
                <option value="">Chọn nhà cung cấp</option>
                <?php foreach ($productSuppliers as $supplier): ?>
                    <option value="<?= (int)$supplier['ID_nhaCungCap'] ?>" data-status="<?= (int)$supplier['trangThai'] ?>"><?= $escapeHtml($supplier['tenNhaCungCap']) ?><?= (int)$supplier['trangThai'] === 1 ? '' : ' (đã khóa)' ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-row">
            <label for="product-category">Loại sản phẩm</label>
            <select id="product-category" name="ID_loaiSP" data-edit-field="editCategoryId" required>
                <option value="">Chọn loại sản phẩm</option>
                <?php foreach ($productCategories as $category): ?>
                    <option value="<?= (int)$category['ID_loaiSP'] ?>" data-status="<?= (int)$category['trangThai'] ?>"><?= $escapeHtml($category['tenLoai']) ?><?= (int)$category['trangThai'] === 1 ? '' : ' (đã khóa)' ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-row">
            <label for="product-style">Kiểu dáng</label>
            <select id="product-style" name="ID_kieuDang" data-edit-field="editStyleId" required>
                <option value="">Chọn kiểu dáng</option>
                <?php foreach ($productStyles as $style): ?>
                    <option value="<?= (int)$style['ID_kieuDang'] ?>" data-category-id="<?= (int)$style['ID_loaiSP'] ?>" data-status="<?= (int)$style['trangThai'] ?>"><?= $escapeHtml($style['tenKieuDang']) ?><?= (int)$style['trangThai'] === 1 ? '' : ' (đã khóa)' ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-row">
            <label for="product-wood">Loại gỗ</label>
            <select id="product-wood" name="ID_maGo" data-edit-field="editWoodId" required>
                <option value="">Chọn loại gỗ</option>
                <?php foreach ($productWoods as $wood): ?>
                    <option value="<?= (int)$wood['ID_maGo'] ?>" data-status="<?= (int)$wood['trangThai'] ?>"><?= $escapeHtml($wood['tenGo']) ?><?= (int)$wood['trangThai'] === 1 ? '' : ' (đã khóa)' ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-row">
            <label for="product-price">Đơn giá</label>
            <input id="product-price" name="donGia" type="number" min="1" max="9999999999999" step="1" data-edit-field="editPrice" required>
        </div>
        <div class="form-row">
            <label for="product-quantity">Số lượng</label>
            <input id="product-quantity" name="soLuong" type="number" min="0" step="1" data-edit-field="editQuantity" required>
        </div>
        <div class="form-row">
            <label for="product-description">Mô tả</label>
            <textarea id="product-description" name="moTa" data-edit-field="editDescription"></textarea>
        </div>
        <div class="form-row">
            <label for="product-image">Hình ảnh</label>
            <input id="product-image" name="hinhAnh" type="file" accept="image/*">
        </div>
        <div class="modal-actions">
            <button type="button" class="btn alt" data-form-cancel>Hủy</button>
            <button type="submit" class="btn">Lưu dữ liệu</button>
        </div>
    </form>
</div>
<form method="post" action="index.php?page=products" data-confirmed-action-form hidden>
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="action" value="" data-action-value>
    <input type="hidden" name="id" value="" data-action-id>
    <input type="hidden" name="status" value="" data-action-status>
</form>
<div class="alert-backdrop" data-confirm-backdrop hidden>
    <section class="alert-modal alert-info" role="alertdialog" aria-modal="true" aria-labelledby="product-confirm-message">
        <div class="alert-modal-icon"><span class="material-symbols-outlined">help</span></div>
        <p id="product-confirm-message" data-confirm-message></p>
        <div style="display:flex;gap:8px;justify-content:center;">
            <button type="button" class="btn alt" data-confirm-cancel>Hủy</button>
            <button type="button" class="btn" data-confirm-ok>Xác nhận</button>
        </div>
    </section>
</div>
<div class="alert-backdrop" data-notice-backdrop hidden>
    <section class="alert-modal alert-info" data-notice-modal role="alertdialog" aria-modal="true">
        <div class="alert-modal-icon"><span class="material-symbols-outlined" data-notice-icon>info</span></div>
        <p data-notice-message></p>
        <button type="button" class="btn" data-notice-close>Đóng</button>
    </section>
</div>