<?php
require_once __DIR__ . '/../models/stylesModel.php';
$styles = getAllStyles();
$escapeHtml = static function ($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
};
?>
<!-- Styles View - Kiểu dáng nội thất -->
<div class="toolbar">
    <input class="search" id="search" placeholder="Tìm theo mã hoặc tên kiểu dáng...">
    <select id="style-filter">
        <option value="">Tất cả trạng thái</option>
    </select>
    <div class="spacer"></div>
    <button class="btn" id="add-btn"><span class="material-symbols-outlined" aria-hidden="true">add</span><span>Thêm kiểu dáng</span></button>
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
                        <tr>
                            <td><?= $escapeHtml($style['ID_kieuDang']) ?></td>
                            <td><?= $escapeHtml($style['tenKieuDang']) ?></td>
                            <td><?= $escapeHtml($style['tenLoai']) ?></td>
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