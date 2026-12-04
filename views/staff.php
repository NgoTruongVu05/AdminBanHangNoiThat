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
<?php if (($staffError ?? '') !== '' && empty($showStaffForm) && empty($showEditStaffForm)): ?>
    <div class="backend-notice backend-error" role="alert"><?= $staffEscape($staffError ?? '') ?></div>
<?php endif; ?>

<div class="toolbar">
    <form class="backend-filter staff-filter" method="get" action="index.php">
        <input type="hidden" name="page" value="staff">
        <input class="search" name="search" value="<?= $staffEscape($staffSearch ?? '') ?>" placeholder="Nhập nội dung tìm kiếm...">
        <select name="search_by" aria-label="Phạm vi tìm nhân viên">
            <option value="identity"<?= ($staffSearchBy ?? 'identity') === 'identity' ? ' selected' : '' ?>>CCCD và họ tên</option>
            <option value="contact"<?= ($staffSearchBy ?? 'identity') === 'contact' ? ' selected' : '' ?>>Số điện thoại và email</option>
            <option value="all"<?= ($staffSearchBy ?? 'identity') === 'all' ? ' selected' : '' ?>>Tất cả thông tin</option>
        </select>
        <select name="role" aria-label="Lọc chức vụ nhân viên">
            <option value=""<?= ($staffRole ?? '') === '' ? ' selected' : '' ?>>Tất cả chức vụ</option>
            <option value="1"<?= ($staffRole ?? '') === '1' ? ' selected' : '' ?>>Quản trị viên</option>
            <option value="0"<?= ($staffRole ?? '') === '0' ? ' selected' : '' ?>>Nhân viên</option>
        </select>
        <select id="staff-filter" name="status" aria-label="Lọc trạng thái nhân viên">
            <option value=""<?= ($staffStatus ?? '') === '' ? ' selected' : '' ?>>Tất cả trạng thái</option>
            <option value="active"<?= ($staffStatus ?? '') === 'active' ? ' selected' : '' ?>>Đang hoạt động</option>
            <option value="locked"<?= ($staffStatus ?? '') === 'locked' ? ' selected' : '' ?>>Bị khóa</option>
            <option value="none"<?= ($staffStatus ?? '') === 'none' ? ' selected' : '' ?>>Chưa có tài khoản</option>
        </select>
    </form>
    <div class="spacer"></div>
    <button class="btn" id="add-btn" type="button"><span class="material-symbols-outlined" aria-hidden="true">add</span><span>Thêm nhân viên</span></button>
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
                    <th>Email</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody id="staff-body">
                <?php if (!$staff): ?>
                    <tr>                    <td colspan="7" class="backend-empty">Không có nhân viên phù hợp.</td></tr>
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
                        <td><?= $staffEscape($employee['email'] ?? '') ?></td>
                        <td><span class="tag <?= $statusClass ?>"><?= $statusLabel ?></span></td>
                        <td class="actions">
                            <button
                                class="icon-btn"
                                type="button"
                                title="Sửa nhân viên"
                                aria-label="Sửa nhân viên <?= $staffEscape($employee['hoTen']) ?>"
                                data-staff-edit
                                data-cccd="<?= $staffEscape($employee['CCCD']) ?>"
                                data-full-name="<?= $staffEscape($employee['hoTen']) ?>"
                                data-phone="<?= $staffEscape($employee['sdt'] ?? '') ?>"
                                data-email="<?= $staffEscape($employee['email'] ?? '') ?>"
                                data-role="<?= (int) $employee['vaiTro'] ?>"
                            >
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

<div class="modal-backdrop backend-modal-backdrop staff-modal-backdrop" id="staff-add-modal"<?= empty($showStaffForm) ? ' hidden' : '' ?>>
    <section class="modal backend-modal staff-modal" role="dialog" aria-modal="true" aria-labelledby="staff-modal-title">
        <h2 id="staff-modal-title">Thêm nhân viên</h2>
        <?php if (($staffError ?? '') !== ''): ?>
            <div class="backend-notice backend-error" role="alert"><?= $staffEscape($staffError ?? '') ?></div>
        <?php endif; ?>
        <form method="post" action="index.php?page=staff" class="backend-form" id="staff-add-form" novalidate>
            <input type="hidden" name="csrf_token" value="<?= $staffEscape($csrfToken ?? '') ?>">
            <input type="hidden" name="operation" value="create">
            <div class="backend-fields staff-fields">
                <label class="backend-field-wide">Tên đăng nhập
                    <input type="text" name="tenDangNhap" maxlength="100" required autocomplete="username" data-error-id="staff-username-error" aria-describedby="staff-username-error" aria-invalid="false" value="<?= $staffEscape($staffForm['tenDangNhap'] ?? '') ?>">
                    <small class="staff-field-error" id="staff-username-error" aria-live="polite" hidden></small>
                </label>
                <label class="backend-field-wide">Mật khẩu
                    <input type="password" name="matKhau" minlength="6" maxlength="255" required autocomplete="new-password" data-error-id="staff-password-error" aria-describedby="staff-password-error" aria-invalid="false">
                    <small class="staff-field-error" id="staff-password-error" aria-live="polite" hidden></small>
                </label>
                <label class="backend-field-wide">CCCD nhân viên
                    <input type="text" name="CCCD" minlength="12" maxlength="12" pattern="[0-9]{12}" inputmode="numeric" required data-error-id="staff-cccd-error" aria-describedby="staff-cccd-error" aria-invalid="false" value="<?= $staffEscape($staffForm['CCCD'] ?? '') ?>">
                    <small class="staff-field-error" id="staff-cccd-error" aria-live="polite" hidden></small>
                </label>
                <label class="backend-field-wide">Họ và tên
                    <input type="text" name="hoTen" maxlength="255" required autocomplete="name" data-error-id="staff-name-error" aria-describedby="staff-name-error" aria-invalid="false" value="<?= $staffEscape($staffForm['hoTen'] ?? '') ?>">
                    <small class="staff-field-error" id="staff-name-error" aria-live="polite" hidden></small>
                </label>
                <label class="backend-field-wide">Số điện thoại
                    <input type="tel" name="sdt" minlength="10" maxlength="11" pattern="[0-9]{10,11}" inputmode="numeric" autocomplete="tel" data-error-id="staff-phone-error" aria-describedby="staff-phone-error" aria-invalid="false" value="<?= $staffEscape($staffForm['sdt'] ?? '') ?>">
                    <small class="staff-field-error" id="staff-phone-error" aria-live="polite" hidden></small>
                </label>
                <label class="backend-field-wide">Email
                    <input type="email" name="email" maxlength="255" autocomplete="email" data-error-id="staff-email-error" aria-describedby="staff-email-error" aria-invalid="false" value="<?= $staffEscape($staffForm['email'] ?? '') ?>">
                    <small class="staff-field-error" id="staff-email-error" aria-live="polite" hidden></small>
                </label>
                <label class="backend-field-wide">Vai trò
                    <select name="vaiTro">
                        <option value="0"<?= ($staffForm['vaiTro'] ?? '0') === '0' ? ' selected' : '' ?>>Nhân viên</option>
                        <option value="1"<?= ($staffForm['vaiTro'] ?? '0') === '1' ? ' selected' : '' ?>>Quản trị viên</option>
                    </select>
                </label>
            </div>
            <div class="backend-form-actions">
                <button class="btn alt staff-modal-close" type="button">Hủy</button>
                <button class="btn" type="submit">Lưu dữ liệu</button>
            </div>
        </form>
    </section>
</div>

<div class="modal-backdrop backend-modal-backdrop staff-modal-backdrop" id="staff-edit-modal"<?= empty($showEditStaffForm) ? ' hidden' : '' ?>>
    <section class="modal backend-modal staff-modal" role="dialog" aria-modal="true" aria-labelledby="staff-edit-modal-title">
        <h2 id="staff-edit-modal-title">Cập nhật nhân viên</h2>
        <?php if (($staffError ?? '') !== ''): ?>
            <div class="backend-notice backend-error" role="alert"><?= $staffEscape($staffError ?? '') ?></div>
        <?php endif; ?>
        <form method="post" action="index.php?page=staff" class="backend-form" id="staff-edit-form" novalidate>
            <input type="hidden" name="csrf_token" value="<?= $staffEscape($csrfToken ?? '') ?>">
            <input type="hidden" name="operation" value="update">
            <input type="hidden" name="CCCD" value="<?= $staffEscape($editStaffForm['CCCD'] ?? '') ?>">
            <div class="backend-fields staff-fields">
                <label class="backend-field-wide">Họ và tên
                    <input type="text" name="hoTen" maxlength="255" required autocomplete="name" data-error-id="staff-edit-name-error" aria-describedby="staff-edit-name-error" aria-invalid="false" value="<?= $staffEscape($editStaffForm['hoTen'] ?? '') ?>">
                    <small class="staff-field-error" id="staff-edit-name-error" aria-live="polite" hidden></small>
                </label>
                <label class="backend-field-wide">Số điện thoại
                    <input type="tel" name="sdt" minlength="10" maxlength="11" pattern="[0-9]{10,11}" inputmode="numeric" autocomplete="tel" data-error-id="staff-edit-phone-error" aria-describedby="staff-edit-phone-error" aria-invalid="false" value="<?= $staffEscape($editStaffForm['sdt'] ?? '') ?>">
                    <small class="staff-field-error" id="staff-edit-phone-error" aria-live="polite" hidden></small>
                </label>
                <label class="backend-field-wide">Email
                    <input type="email" name="email" maxlength="255" autocomplete="email" data-error-id="staff-edit-email-error" aria-describedby="staff-edit-email-error" aria-invalid="false" value="<?= $staffEscape($editStaffForm['email'] ?? '') ?>">
                    <small class="staff-field-error" id="staff-edit-email-error" aria-live="polite" hidden></small>
                </label>
                <label class="backend-field-wide">Vai trò
                    <select name="vaiTro">
                        <option value="0"<?= ($editStaffForm['vaiTro'] ?? '0') === '0' ? ' selected' : '' ?>>Nhân viên</option>
                        <option value="1"<?= ($editStaffForm['vaiTro'] ?? '0') === '1' ? ' selected' : '' ?>>Quản trị viên</option>
                    </select>
                </label>
            </div>
            <div class="backend-form-actions">
                <button class="btn alt staff-modal-close" type="button">Hủy</button>
                <button class="btn" type="submit">Lưu dữ liệu</button>
            </div>
        </form>
    </section>
</div>