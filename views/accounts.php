<!-- Accounts View - Quản lý tài khoản -->
<?php if (($accountMessage ?? '') !== ''): ?>
    <div class="backend-notice" role="status"><?= appEscape($accountMessage ?? '') ?></div>
<?php endif; ?>
<?php if (($accountError ?? '') !== '' && empty($showAccountForm)): ?>
    <div class="backend-notice backend-error" role="alert"><?= appEscape($accountError ?? '') ?></div>
<?php endif; ?>

<div class="toolbar">
    <form class="backend-filter accounts-filter" id="accounts-filter" method="get" action="index.php">
        <input type="hidden" name="page" value="accounts">
        <input class="search" name="search" value="<?= appEscape($accountSearch ?? '') ?>" placeholder="Tìm theo tên đăng nhập, họ tên hoặc email...">
        <select name="account_type" aria-label="Lọc loại tài khoản">
            <option value=""<?= ($accountType ?? '') === '' ? ' selected' : '' ?>>Tất cả loại tài khoản</option>
            <option value="KHACHHANG"<?= ($accountType ?? '') === 'KHACHHANG' ? ' selected' : '' ?>>Tài khoản khách hàng</option>
            <option value="NHANVIEN"<?= ($accountType ?? '') === 'NHANVIEN' ? ' selected' : '' ?>>Tài khoản nhân viên</option>
        </select>
        <select name="status" aria-label="Lọc trạng thái tài khoản">
            <option value=""<?= ($accountStatus ?? '') === '' ? ' selected' : '' ?>>Tất cả trạng thái</option>
            <option value="active"<?= ($accountStatus ?? '') === 'active' ? ' selected' : '' ?>>Đang hoạt động</option>
            <option value="locked"<?= ($accountStatus ?? '') === 'locked' ? ' selected' : '' ?>>Bị khóa</option>
        </select>
    </form>
</div>

<section class="view-card">
    <h2>Quản lý tài khoản</h2>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Tên đăng nhập</th>
                    <th>Họ tên &amp; Email</th>
                    <th>Vai trò phân quyền</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody id="accounts-body">
                <?php if (empty($accounts)): ?>
                    <tr><td colspan="5" class="backend-empty">Không có tài khoản phù hợp.</td></tr>
                <?php endif; ?>
                <?php foreach (($accounts ?? []) as $accountRow): ?>
                    <?php $active = (int) $accountRow['trangThai'] === 1; ?>
                    <tr>
                        <td><strong><?= appEscape($accountRow['tenDangNhap']) ?></strong></td>
                        <td>
                            <div class="account-identity">
                                <span><?= appEscape($accountRow['hoTen'] ?? '') ?></span>
                                <small><?= appEscape($accountRow['email'] ?? '') ?></small>
                            </div>
                        </td>
                        <td><span class="tag"><?= appEscape($accountRow['loaiTaiKhoan']) ?></span></td>
                        <td><span class="tag <?= $active ? 'green' : 'locked' ?>"><?= $active ? 'Đang hoạt động' : 'Bị khóa' ?></span></td>
                        <td class="actions">
                            <form class="backend-inline-form" method="post" action="index.php?page=accounts" data-confirm="<?= $active ? 'Khóa tài khoản này?' : 'Mở khóa tài khoản này?' ?>">
                                <input type="hidden" name="csrf_token" value="<?= appEscape($csrfToken ?? '') ?>">
                                <input type="hidden" name="operation" value="toggle-status">
                                <input type="hidden" name="tenDangNhap" value="<?= appEscape($accountRow['tenDangNhap']) ?>">
                                <input type="hidden" name="loaiTaiKhoan" value="<?= appEscape($accountRow['loaiTaiKhoan']) ?>">
                                <button class="icon-btn" type="submit" title="<?= $active ? 'Khóa tài khoản' : 'Mở khóa tài khoản' ?>" aria-label="<?= $active ? 'Khóa tài khoản' : 'Mở khóa tài khoản' ?> <?= appEscape($accountRow['tenDangNhap']) ?>">
                                    <span class="material-symbols-outlined" aria-hidden="true"><?= $active ? 'lock' : 'lock_open' ?></span>
                                </button>
                            </form>
                            <button
                                class="icon-btn"
                                type="button"
                                title="Sửa tài khoản"
                                aria-label="Sửa tài khoản <?= appEscape($accountRow['tenDangNhap']) ?>"
                                data-account-edit
                                data-username="<?= appEscape($accountRow['tenDangNhap']) ?>"
                                data-account-type="<?= appEscape($accountRow['loaiTaiKhoan']) ?>"
                            >
                                <span class="material-symbols-outlined" aria-hidden="true">edit</span>
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<div class="modal-backdrop backend-modal-backdrop account-modal-backdrop" id="account-edit-modal"<?= empty($showAccountForm) ? ' hidden' : '' ?>>
    <section class="modal backend-modal account-modal" role="dialog" aria-modal="true" aria-labelledby="account-edit-title">
        <h2 id="account-edit-title">Cập nhật tài khoản</h2>
        <?php if (($accountError ?? '') !== ''): ?>
            <div class="backend-notice backend-error" role="alert"><?= appEscape($accountError ?? '') ?></div>
        <?php endif; ?>
        <?php
        $formAccountType = $accountForm['loaiTaiKhoan'] ?? 'NHANVIEN';
        $minimumPasswordLength = $formAccountType === 'KHACHHANG' ? 8 : 6;
        ?>
        <form method="post" action="index.php?page=accounts" class="backend-form account-form" id="account-edit-form" novalidate>
            <input type="hidden" name="csrf_token" value="<?= appEscape($csrfToken ?? '') ?>">
            <input type="hidden" name="operation" value="update">
            <input type="hidden" name="oldUsername" value="<?= appEscape($accountForm['oldUsername'] ?? '') ?>">
            <input type="hidden" name="loaiTaiKhoan" value="<?= appEscape($formAccountType) ?>">
            <div class="backend-fields account-fields">
                <label class="backend-field-wide">Tên đăng nhập
                    <input type="text" name="tenDangNhap" maxlength="100" required autocomplete="username" data-error-id="account-username-error" aria-describedby="account-username-error" aria-invalid="false" value="<?= appEscape($accountForm['tenDangNhap'] ?? '') ?>">
                    <small class="account-field-error" id="account-username-error" aria-live="polite" hidden></small>
                </label>
                <label class="backend-field-wide">Mật khẩu mới (để trống nếu không đổi)
                    <input type="password" name="matKhau" minlength="<?= $minimumPasswordLength ?>" maxlength="255" autocomplete="new-password" data-min-length="<?= $minimumPasswordLength ?>" data-error-id="account-password-error" aria-describedby="account-password-help account-password-error" aria-invalid="false">
                    <small class="account-password-help" id="account-password-help">Mật khẩu mới phải có ít nhất <?= $minimumPasswordLength ?> ký tự.</small>
                    <small class="account-field-error" id="account-password-error" aria-live="polite" hidden></small>
                </label>
            </div>
            <div class="backend-form-actions">
                <button class="btn alt account-modal-close" type="button">Hủy</button>
                <button class="btn" type="submit">Lưu dữ liệu</button>
            </div>
        </form>
    </section>
</div>
