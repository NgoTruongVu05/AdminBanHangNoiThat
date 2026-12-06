<?php
/**
 * @var array<int, array<string, mixed>> $suppliers
 * @var string $supplierSearch
 * @var string $supplierSearchBy
 * @var string $supplierStatus
 * @var string $supplierAction
 * @var array<string, mixed>|null $supplierForm
 * @var string $supplierError
 * @var string $supplierMessage
 * @var string $csrfToken
 */
$supplierAddress = static function ($supplier) {
    return implode(', ', array_filter([
        trim((string) ($supplier['duong'] ?? '')),
        !empty($supplier['phuongXa']) ? 'Phường/Xã ' . $supplier['phuongXa'] : '',
        !empty($supplier['tinhThanh']) ? 'Tỉnh/Thành ' . $supplier['tinhThanh'] : '',
    ]));
};
?>
<?php if ($supplierMessage !== ''): ?>
    <div class="backend-notice" role="status"><?= appEscape($supplierMessage) ?></div>
<?php endif; ?>
<?php if ($supplierError !== ''): ?>
    <div class="backend-notice backend-error" role="alert"><?= appEscape($supplierError) ?></div>
<?php endif; ?>

<div class="toolbar">
    <form class="backend-filter supplier-filter" method="get" action="index.php">
        <input type="hidden" name="page" value="suppliers">
        <input class="search" name="search" value="<?= appEscape($supplierSearch) ?>" placeholder="Tìm theo mã, tên nhà cung cấp hoặc liên hệ...">
        <select name="search_by" aria-label="Phạm vi tìm nhà cung cấp">
            <option value="identity"<?= $supplierSearchBy === 'identity' ? ' selected' : '' ?>>Mã và tên</option>
            <option value="contact"<?= $supplierSearchBy === 'contact' ? ' selected' : '' ?>>Liên hệ</option>
            <option value="all"<?= $supplierSearchBy === 'all' ? ' selected' : '' ?>>Tất cả</option>
        </select>
        <select name="status" aria-label="Lọc trạng thái nhà cung cấp">
            <option value="">Tất cả trạng thái</option>
            <option value="1"<?= $supplierStatus === '1' ? ' selected' : '' ?>>Đang hợp tác</option>
            <option value="0"<?= $supplierStatus === '0' ? ' selected' : '' ?>>Đã khóa</option>
        </select>
    </form>
    <div class="spacer"></div>
    <a class="btn" href="index.php?page=suppliers&amp;action=add"><span class="material-symbols-outlined" aria-hidden="true">add</span><span>Thêm nhà cung cấp</span></a>
</div>

<div class="backend-notice backend-error" id="supplier-address-list-status" role="status" hidden></div>

<?php if (in_array($supplierAction, ['add', 'edit'], true) && $supplierForm !== null): ?>
    <div class="modal-backdrop backend-modal-backdrop">
      <section class="modal backend-modal backend-supplier-modal" role="dialog" aria-modal="true" aria-labelledby="supplier-modal-title">
        <div class="backend-modal-heading">
            <h2 id="supplier-modal-title"><?= !empty($supplierForm['ID_nhaCungCap']) ? 'Cập nhật nhà cung cấp' : 'Thêm nhà cung cấp' ?></h2>
            <a class="backend-modal-close material-symbols-outlined" href="index.php?page=suppliers" aria-label="Đóng">close</a>
        </div>
        <form method="post" action="index.php?page=suppliers" class="backend-form">
            <input type="hidden" name="csrf_token" value="<?= appEscape($csrfToken) ?>">
            <input type="hidden" name="operation" value="save">
            <input type="hidden" name="id" value="<?= appEscape($supplierForm['ID_nhaCungCap'] ?? '') ?>">
            <div class="backend-fields">
                <label>Tên nhà cung cấp
                    <input type="text" name="tenNhaCungCap" maxlength="255" required value="<?= appEscape($supplierForm['tenNhaCungCap'] ?? '') ?>">
                </label>
                <label>Số điện thoại
                    <input type="tel" name="sdt" maxlength="20" value="<?= appEscape($supplierForm['sdt'] ?? '') ?>">
                </label>
                <label>Tỉnh/Thành phố
                    <select id="supplier-province" name="tinhThanh" required data-selected="<?= appEscape($supplierForm['tinhThanh'] ?? '') ?>" disabled>
                        <option value="">Đang tải tỉnh/thành phố...</option>
                    </select>
                </label>
                <label>Phường/Xã
                    <select id="supplier-ward" name="phuongXa" required data-selected="<?= appEscape($supplierForm['phuongXa'] ?? '') ?>" disabled>
                        <option value="">Chọn tỉnh/thành phố trước</option>
                    </select>
                </label>
                <p class="backend-address-status backend-field-wide" id="supplier-address-status" role="status" hidden></p>
                <label class="backend-field-wide">Số nhà, tên đường
                    <input type="text" name="duong" maxlength="255" required value="<?= appEscape($supplierForm['duong'] ?? '') ?>">
                </label>
            </div>
            <div class="backend-form-actions">
                <a class="btn alt" href="index.php?page=suppliers">Hủy</a>
                <button class="btn" type="submit">Lưu nhà cung cấp</button>
            </div>
        </form>
      </section>
    </div>
<?php endif; ?>

<section class="view-card backend-panel">
    <h2>Danh sách nhà cung cấp</h2>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Mã NCC</th>
                    <th>Tên nhà cung cấp</th>
                    <th>Địa chỉ</th>
                    <th>Điện thoại</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody id="suppliers-body">
                <?php if (!$suppliers): ?>
                    <tr><td colspan="6" class="backend-empty">Không có nhà cung cấp phù hợp.</td></tr>
                <?php endif; ?>
                <?php foreach ($suppliers as $supplier): ?>
                    <?php $active = (int) $supplier['trangThai'] === 1; ?>
                    <tr>
                        <td><span class="code">NCC<?= (int) $supplier['ID_nhaCungCap'] ?></span></td>
                        <td><?= appEscape($supplier['tenNhaCungCap']) ?></td>
                        <td>
                            <span class="supplier-address"
                                data-province-code="<?= appEscape($supplier['tinhThanh']) ?>"
                                data-ward-code="<?= appEscape($supplier['phuongXa']) ?>"
                                data-street="<?= appEscape($supplier['duong']) ?>"><?= appEscape($supplierAddress($supplier)) ?></span>
                        </td>
                        <td><?= appEscape($supplier['sdt'] ?: '—') ?></td>
                        <td><span class="tag <?= $active ? 'green' : 'locked' ?>"><?= $active ? 'Đang hợp tác' : 'Đã khóa' ?></span></td>
                        <td class="actions">
                            <a class="icon-btn" href="index.php?page=suppliers&amp;action=edit&amp;id=<?= (int) $supplier['ID_nhaCungCap'] ?>" aria-label="Sửa nhà cung cấp">
                                <span class="material-symbols-outlined" aria-hidden="true">edit</span>
                            </a>
                            <form class="backend-inline-form" method="post" action="index.php?page=suppliers" data-confirm="<?= $active ? 'Khóa nhà cung cấp này?' : 'Mở khóa nhà cung cấp này?' ?>">
                                <input type="hidden" name="csrf_token" value="<?= appEscape($csrfToken) ?>">
                                <input type="hidden" name="operation" value="toggle-status">
                                <input type="hidden" name="id" value="<?= (int) $supplier['ID_nhaCungCap'] ?>">
                                <button class="icon-btn" type="submit" aria-label="<?= $active ? 'Khóa nhà cung cấp' : 'Mở khóa nhà cung cấp' ?>">
                                    <span class="material-symbols-outlined" aria-hidden="true"><?= $active ? 'lock' : 'lock_open' ?></span>
                                </button>
                            </form>
                            <form class="backend-inline-form" method="post" action="index.php?page=suppliers" data-confirm="Xóa nhà cung cấp này?">
                                <input type="hidden" name="csrf_token" value="<?= appEscape($csrfToken) ?>">
                                <input type="hidden" name="operation" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $supplier['ID_nhaCungCap'] ?>">
                                <button class="icon-btn danger" type="submit" aria-label="Xóa nhà cung cấp">
                                    <span class="material-symbols-outlined" aria-hidden="true">delete</span>
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
