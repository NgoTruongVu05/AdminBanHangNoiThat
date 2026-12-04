<?php
require_once __DIR__ . '/../models/productsModel.php';
$products = getAllProducts();
$escapeHtml = static function ($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
};
?>
<!-- Products View - Quản lý sản phẩm nội thất -->
<div class="toolbar">
    <input class="search" id="search" placeholder="Tìm theo mã hoặc tên sản phẩm...">
    <select id="product-filter">
        <option value="">Tất cả trạng thái</option>
    </select>
    <div class="spacer"></div>
    <button class="btn" id="add-btn"><span class="material-symbols-outlined" aria-hidden="true">add</span><span>Thêm sản phẩm</span></button>
</div>

<section class="view-card">
    <h2>Quản lý sản phẩm nội thất</h2>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Mã sản phẩm</th>
                    <th>Tên sản phẩm</th>
                    <th>Loại sản phẩm</th>
                    <th>Kiểu dáng</th>
                    <th>Số lượng</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody id="products-body">
                <?php if (!$products): ?>
                    <tr><td colspan="7">Chưa có sản phẩm.</td></tr>
                <?php else: ?>
                    <?php foreach ($products as $product): ?>
                        <?php $isActive = (int)$product['trangThai'] === 1; ?>
                        <?php $canDelete = (int)$product['isDeleted'] === 1; ?>
                        <tr>
                            <td><?= $escapeHtml($product['ID_sanPham']) ?></td>
                            <td><?= $escapeHtml($product['tenSanPham']) ?></td>
                            <td><?= $escapeHtml($product['tenLoai'] ?? '—') ?></td>
                            <td><?= $escapeHtml($product['tenKieuDang'] ?? '—') ?></td>
                            <td><?= number_format((int)$product['soLuong'], 0, ',', '.') ?></td>
                            <td><span class="tag <?= $isActive ? 'green' : 'warn' ?>"><?= $isActive ? 'Hoạt động' : 'Ngừng hoạt động' ?></span></td>
                            <td class="actions">
                                <button type="button" class="icon-btn" title="Sửa" aria-label="Sửa"><span class="material-symbols-outlined">edit</span></button>
                                <button type="button" class="icon-btn" title="<?= $isActive ? 'Khóa' : 'Mở khóa' ?>" aria-label="<?= $isActive ? 'Khóa' : 'Mở khóa' ?>"><span class="material-symbols-outlined"><?= $isActive ? 'lock' : 'lock_open' ?></span></button>
                                <button type="button" class="icon-btn danger" title="<?= $canDelete ? 'Xóa' : 'Không thể xóa' ?>" aria-label="<?= $canDelete ? 'Xóa' : 'Không thể xóa' ?>" <?= $canDelete ? '' : 'disabled' ?>><span class="material-symbols-outlined">delete</span></button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>