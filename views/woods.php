<?php
require_once __DIR__ . '/../models/woodsModel.php';
$woods = getAllWoods();
$escapeHtml = static function ($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
};
?>
<!-- Woods View - Loại gỗ & chất liệu -->
<div class="toolbar">
    <input class="search" id="search" placeholder="Tìm theo mã hoặc tên loại gỗ...">
    <select id="wood-filter">
        <option value="">Tất cả trạng thái</option>
    </select>
    <div class="spacer"></div>
    <button class="btn" id="add-btn"><span class="material-symbols-outlined" aria-hidden="true">add</span><span>Thêm loại gỗ</span></button>
</div>

<section class="view-card">
    <h2>Loại gỗ & chất liệu</h2>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Mã gỗ</th>
                    <th>Tên loại gỗ (chất liệu)</th>
                    <th>Sản phẩm hiện có</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody id="woods-body">
                <?php if (!$woods): ?>
                    <tr><td colspan="5">Chưa có loại gỗ.</td></tr>
                <?php else: ?>
                    <?php foreach ($woods as $wood): ?>
                        <?php $isActive = (int)$wood['trangThai'] === 1; ?>
                        <?php $canDelete = (int)$wood['isDeleted'] === 1; ?>
                        <tr>
                            <td><?= $escapeHtml($wood['ID_maGo']) ?></td>
                            <td><?= $escapeHtml($wood['tenGo']) ?></td>
                            <td><?= number_format((int)$wood['soLuongSanPham'], 0, ',', '.') ?></td>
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