<?php
require_once __DIR__ . '/../controllers/CatalogRequestHelpers.php';
$csrfToken = catalogCsrfToken();
$styles = $GLOBALS['styles'] ?? [];
$styleCategories = $GLOBALS['styleCategories'] ?? [];
$escapeHtml = static function ($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
};
?>
<!-- Styles View - Kiểu dáng nội thất -->
<div class="toolbar">
    <input class="search" id="search" data-catalog-search placeholder="Tìm kiếm..." aria-label="Nhập nội dung tìm kiếm">
    <select data-search-field aria-label="Trường tìm kiếm">
        <option value="code">Mã kiểu</option>
        <option value="name">Tên kiểu dáng</option>
        <option value="category">Loại sản phẩm</option>
    </select>
    <select id="style-filter" data-status-filter aria-label="Lọc theo trạng thái">
        <option value="">Tất cả trạng thái</option>
        <option value="1">Đang hoạt động</option>
        <option value="0">Bị khóa</option>
    </select>
    <div class="spacer"></div>
    <button class="btn" id="add-btn" data-catalog-action="add"><span class="material-symbols-outlined" aria-hidden="true">add</span><span>Thêm kiểu dáng</span></button>
</div>

<section class="view-card">
    <h2>Kiểu dáng nội thất</h2>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Mã kiểu</th>
                    <th>Tên kiểu dáng nội thất</th>
                    <th>Thuộc loại sản phẩm</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody id="styles-body">
                <?php if (!$styles): ?>
                    <tr><td colspan="5">Chưa có kiểu dáng.</td></tr>
                <?php else: ?>
                    <?php foreach ($styles as $style): ?>
                        <?php $isActive = (int)$style['trangThai'] === 1; ?>
                        <?php $canDelete = (int)$style['isDeleted'] === 1; ?>
                        <tr data-record-id="<?= (int)$style['ID_kieuDang'] ?>" data-search-code="<?= $escapeHtml($style['ID_kieuDang']) ?>" data-search-name="<?= $escapeHtml($style['tenKieuDang']) ?>" data-search-category="<?= $escapeHtml($style['tenLoai']) ?>" data-edit-name="<?= $escapeHtml($style['tenKieuDang']) ?>" data-edit-category-id="<?= $escapeHtml($style['ID_loaiSP']) ?>" data-can-delete="<?= (int)$style['isDeleted'] ?>" data-locked="<?= $isActive ? '0' : '1' ?>">
                            <td><?= $escapeHtml($style['ID_kieuDang']) ?></td>
                            <td><?= $escapeHtml($style['tenKieuDang']) ?></td>
                            <td><?= $escapeHtml($style['tenLoai']) ?></td>
                            <td><span class="tag <?= $isActive ? 'green' : 'locked' ?>"><?= $isActive ? 'Đang hoạt động' : 'Bị khóa' ?></span></td>
                            <td class="actions">
                                <button type="button" class="icon-btn" data-catalog-action="edit" title="Sửa" aria-label="Sửa"><span class="material-symbols-outlined">edit</span></button>
                                <button type="button" class="icon-btn" data-catalog-action="lock" title="<?= $isActive ? 'Khóa' : 'Mở khóa' ?>" aria-label="<?= $isActive ? 'Khóa' : 'Mở khóa' ?>"><span class="material-symbols-outlined"><?= $isActive ? 'lock' : 'lock_open' ?></span></button>
                                <button type="button" class="icon-btn danger" data-catalog-action="delete" title="<?= $canDelete ? 'Xóa' : 'Không thể xóa' ?>" aria-label="<?= $canDelete ? 'Xóa' : 'Không thể xóa' ?>" <?= $canDelete ? '' : 'disabled' ?>><span class="material-symbols-outlined">delete</span></button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                <tr data-filter-empty hidden><td colspan="5">Không tìm thấy kiểu dáng phù hợp.</td></tr>
            </tbody>
        </table>
    </div>
</section>

<div class="modal-backdrop" data-form-backdrop data-entity-label="kiểu dáng nội thất" data-add-title="Thêm kiểu dáng nội thất" data-edit-title="Cập nhật kiểu dáng nội thất" hidden>
    <form class="modal" data-catalog-form method="post" action="index.php?page=styles">
        <h2 data-form-title>Thêm kiểu dáng nội thất</h2>
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="action" value="create" data-form-action>
        <input type="hidden" name="id" value="" data-form-id>
        <div class="form-row">
            <label for="style-name">Tên kiểu dáng</label>
            <input id="style-name" name="tenKieuDang" type="text" data-edit-field="editName" required>
        </div>
        <div class="form-row">
            <label for="style-category">Loại sản phẩm</label>
            <select id="style-category" name="ID_loaiSP" data-edit-field="editCategoryId" required>
                <option value="">Chọn loại sản phẩm</option>
                <?php foreach ($styleCategories as $category): ?>
                    <option value="<?= (int)$category['ID_loaiSP'] ?>" data-status="<?= (int)$category['trangThai'] ?>"><?= $escapeHtml($category['tenLoai']) ?><?= (int)$category['trangThai'] === 1 ? '' : ' (đã khóa)' ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="modal-actions">
            <button type="button" class="btn alt" data-form-cancel>Hủy</button>
            <button type="submit" class="btn">Lưu dữ liệu</button>
        </div>
    </form>
</div>
<form method="post" action="index.php?page=styles" data-confirmed-action-form hidden>
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="action" value="" data-action-value>
    <input type="hidden" name="id" value="" data-action-id>
    <input type="hidden" name="status" value="" data-action-status>
</form>
<div class="alert-backdrop" data-confirm-backdrop hidden>
    <section class="alert-modal alert-info" role="alertdialog" aria-modal="true" aria-labelledby="style-confirm-message">
        <div class="alert-modal-icon"><span class="material-symbols-outlined">help</span></div>
        <p id="style-confirm-message" data-confirm-message></p>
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