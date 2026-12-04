<?php
$staffEscape = static function ($value) {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
};
$staff = $staff ?? [];
?>

<!-- Staff View - Nhân sự & phân quyền -->
<?php if (($staffMessage ?? '') !== ''): ?>
    <div class="backend-notice" role="status"><?= $staffEscape($staffMessage ?? '') ?></div>
<?php endif; ?>
<?php if (($staffError ?? '') !== ''): ?>
    <div class="backend-notice backend-error" role="alert"><?= $staffEscape($staffError ?? '') ?></div>
<?php endif; ?>

<div class="toolbar">
    <form class="backend-filter staff-filter" method="get" action="index.php">
        <input type="hidden" name="page" value="staff">
        <input class="search" name="search" value="<?= $staffEscape($staffSearch ?? '') ?>" placeholder="Tìm theo CCCD hoặc họ tên...">
        <select id="staff-filter" name="status" aria-label="Lọc trạng thái nhân viên">
            <option value=""<?= ($staffStatus ?? '') === '' ? ' selected' : '' ?>>Tất cả trạng thái</option>
            <option value="active"<?= ($staffStatus ?? '') === 'active' ? ' selected' : '' ?>>Đang hoạt động</option>
            <option value="locked"<?= ($staffStatus ?? '') === 'locked' ? ' selected' : '' ?>>Bị khóa</option>
        </select>
    </form>
    <div class="spacer"></div>
    <button class="btn" id="add-btn"><span class="material-symbols-outlined" aria-hidden="true">add</span><span>Thêm nhân viên</span></button>
</div>

<section class="view-card">
    <h2>Nhân sự & phân quyền</h2>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>CCCD nhân viên</th>
                    <th>Họ và tên</th>
                    <th>Chức vụ / bộ phận</th>
                    <th>Liên hệ</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody id="staff-body">
                <?php if (!$staff): ?>
                    <tr><td colspan="6" class="backend-empty">Không có nhân viên phù hợp.</td></tr>
                <?php endif; ?>
                <?php foreach ($staff as $employee): ?>
                    <?php
                    $hasAccount = (int) $employee['soTaiKhoan'] > 0;
                    $active = $hasAccount && (int) $employee['trangThai'] === 1;
                    $statusLabel = !$hasAccount ? 'Chưa có tài khoản' : ($active ? 'Đang hoạt động' : 'Bị khóa');
                    $statusClass = !$hasAccount ? 'warn' : ($active ? 'green' : 'locked');
                    $roleLabel = (int) $employee['vaiTro'] === 1 ? 'Quản trị viên' : 'Nhân viên';
                    ?>
                    <tr>
                        <td><?= $staffEscape($employee['CCCD']) ?></td>
                        <td><?= $staffEscape($employee['hoTen'] ?: '—') ?></td>
                        <td><span class="tag blue"><?= $roleLabel ?></span></td>
                        <td><?= $staffEscape($employee['sdt'] ?: '—') ?></td>
                        <td><span class="tag <?= $statusClass ?>"><?= $statusLabel ?></span></td>
                        <td class="actions">
                            <button class="icon-btn" type="button" title="Sửa nhân viên" aria-label="Sửa nhân viên">
                                <span class="material-symbols-outlined" aria-hidden="true">edit</span>
                            </button>
                            <?php if ($hasAccount): ?>
                                <form class="backend-inline-form" method="post" action="index.php?page=staff" data-confirm="<?= $active ? 'Khóa nhân viên này?' : 'Mở khóa nhân viên này?' ?>">
                                    <input type="hidden" name="csrf_token" value="<?= $staffEscape($csrfToken ?? '') ?>">
                                    <input type="hidden" name="operation" value="toggle-status">
                                    <input type="hidden" name="CCCD" value="<?= $staffEscape($employee['CCCD']) ?>">
                                    <button class="icon-btn" type="submit" title="<?= $active ? 'Khóa tài khoản' : 'Mở khóa tài khoản' ?>" aria-label="<?= $active ? 'Khóa tài khoản' : 'Mở khóa tài khoản' ?>">
                                        <span class="material-symbols-outlined" aria-hidden="true"><?= $active ? 'lock' : 'lock_open' ?></span>
                                    </button>
                                </form>
                            <?php else: ?>
                                <button class="icon-btn" type="button" disabled title="Nhân viên chưa có tài khoản đăng nhập" aria-label="Nhân viên chưa có tài khoản đăng nhập">
                                    <span class="material-symbols-outlined" aria-hidden="true">lock_open</span>
                                </button>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>