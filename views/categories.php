<?php
require_once __DIR__ . '/../models/categoriesModel.php';
$categories = getAllCategories();
$escapeHtml = static function ($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
};
?>
<!-- Categories View - Danh mục loại sản phẩm -->
<div class="toolbar">
    <input class="search" id="search" placeholder="Tìm theo mã hoặc tên loại sản phẩm...">
    <select id="category-filter">
        <option value="">Tất cả trạng thái</option>
    </select>
    <div class="spacer"></div>
    <button class="btn" id="add-btn"><span class="material-symbols-outlined" aria-hidden="true">add</span><span>Thêm loại sản phẩm</span></button>
</div>

<section class="view-card">
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Mã loại</th>
                    <th>Tên loại sản phẩm</th>
                    <th>Số sản phẩm</th>
                    <th>Kiểu dáng liên kết</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody id="categories-body">
                <?php if (!$categories): ?>
                    <tr><td colspan="6">Chưa có loại sản phẩm.</td></tr>
                <?php else: ?>
                    <?php foreach ($categories as $category): ?>
                        <?php $isActive = (int)$category['trangThai'] === 1; ?>
                        <?php $canDelete = (int)$category['isDeleted'] === 1; ?>
                        <tr>
                            <td><?= $escapeHtml($category['ID_loaiSP']) ?></td>
                            <td><?= $escapeHtml($category['tenLoai']) ?></td>
                            <td><?= number_format((int)$category['soLuongSanPham'], 0, ',', '.') ?></td>
                            <td><?= number_format((int)$category['soLuongKieuDang'], 0, ',', '.') ?></td>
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