<?php
require_once __DIR__ . '/../controllers/CatalogRequestHelpers.php';
$csrfToken = catalogCsrfToken();
$categories = $GLOBALS['categories'] ?? [];
$escapeHtml = static function ($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
};
?>
<!-- Categories View - Danh mục loại sản phẩm -->
<div class="toolbar">
    <input class="search" id="search" data-catalog-search placeholder="Tìm kiếm..." aria-label="Nhập nội dung tìm kiếm">
    <select data-search-field aria-label="Trường tìm kiếm">
        <option value="code">Mã loại</option>
        <option value="name">Tên loại sản phẩm</option>
    </select>
    <select id="category-filter" data-status-filter aria-label="Lọc theo trạng thái">
        <option value="">Tất cả trạng thái</option>
        <option value="1">Đang hoạt động</option>
        <option value="0">Bị khóa</option>
    </select>
    <div class="spacer"></div>
    <button class="btn" id="add-btn" data-catalog-action="add"><span class="material-symbols-outlined" aria-hidden="true">add</span><span>Thêm loại sản phẩm</span></button>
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
                        <tr data-record-id="<?= (int)$category['ID_loaiSP'] ?>" data-search-code="<?= $escapeHtml($category['ID_loaiSP']) ?>" data-search-name="<?= $escapeHtml($category['tenLoai']) ?>" data-edit-name="<?= $escapeHtml($category['tenLoai']) ?>" data-can-delete="<?= (int)$category['isDeleted'] ?>" data-locked="<?= $isActive ? '0' : '1' ?>">
                            <td><?= $escapeHtml($category['ID_loaiSP']) ?></td>
                            <td><?= $escapeHtml($category['tenLoai']) ?></td>
                            <td><?= number_format((int)$category['soLuongSanPham'], 0, ',', '.') ?></td>
                            <td><?= number_format((int)$category['soLuongKieuDang'], 0, ',', '.') ?></td>
                            <td><span class="tag <?= $isActive ? 'green' : 'locked' ?>"><?= $isActive ? 'Đang hoạt động' : 'Bị khóa' ?></span></td>
                            <td class="actions">
                                <button type="button" class="icon-btn" data-catalog-action="edit" title="Sửa" aria-label="Sửa"><span class="material-symbols-outlined">edit</span></button>
                                <button type="button" class="icon-btn" data-catalog-action="lock" title="<?= $isActive ? 'Khóa' : 'Mở khóa' ?>" aria-label="<?= $isActive ? 'Khóa' : 'Mở khóa' ?>"><span class="material-symbols-outlined"><?= $isActive ? 'lock' : 'lock_open' ?></span></button>
                                <button type="button" class="icon-btn danger" data-catalog-action="delete" title="<?= $canDelete ? 'Xóa' : 'Không thể xóa' ?>" aria-label="<?= $canDelete ? 'Xóa' : 'Không thể xóa' ?>" <?= $canDelete ? '' : 'disabled' ?>><span class="material-symbols-outlined">delete</span></button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                <tr data-filter-empty hidden><td colspan="6">Không tìm thấy loại sản phẩm phù hợp.</td></tr>
            </tbody>
        </table>
    </div>
</section>

<div class="modal-backdrop" data-form-backdrop data-entity-label="loại sản phẩm" data-add-title="Thêm loại sản phẩm" data-edit-title="Cập nhật loại sản phẩm" hidden>
    <form class="modal" data-catalog-form method="post" action="index.php?page=categories">
        <h2 data-form-title>Thêm loại sản phẩm</h2>
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="action" value="create" data-form-action>
        <input type="hidden" name="id" value="" data-form-id>
        <div class="form-row">
            <label for="category-name">Tên loại sản phẩm</label>
            <input id="category-name" name="tenLoai" type="text" data-edit-field="editName" required>
        </div>
        <div class="modal-actions">
            <button type="button" class="btn alt" data-form-cancel>Hủy</button>
            <button type="submit" class="btn">Lưu dữ liệu</button>
        </div>
    </form>
</div>
<form method="post" action="index.php?page=categories" data-confirmed-action-form hidden>
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="action" value="" data-action-value>
    <input type="hidden" name="id" value="" data-action-id>
    <input type="hidden" name="status" value="" data-action-status>
</form>
<div class="alert-backdrop" data-confirm-backdrop hidden>
    <section class="alert-modal alert-info" role="alertdialog" aria-modal="true" aria-labelledby="category-confirm-message">
        <div class="alert-modal-icon"><span class="material-symbols-outlined">help</span></div>
        <p id="category-confirm-message" data-confirm-message></p>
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