<?php
$returnParams = ['page' => 'customers'];
if ($customerSearch !== '') {
    $returnParams['search'] = $customerSearch;
}
if ($customerSearchBy !== 'identity') {
    $returnParams['search_by'] = $customerSearchBy;
}
if ($customerStatus !== '') {
    $returnParams['status'] = $customerStatus;
}
$returnUrl = 'index.php?' . http_build_query($returnParams);
$addresses = is_array($customerForm['addresses'] ?? null) ? $customerForm['addresses'] : [];
?>
<?php if ($customerMessage !== ''): ?>
    <div class="backend-notice" role="status"><?= appEscape($customerMessage) ?></div>
<?php endif; ?>
<?php if ($customerError !== ''): ?>
    <div class="backend-notice backend-error" role="alert"><?= appEscape($customerError) ?></div>
<?php endif; ?>

<div class="toolbar customer-toolbar">
    <form class="backend-filter customer-filter" method="get" action="index.php">
        <input type="hidden" name="page" value="customers">
        <input class="search" name="search" value="<?= appEscape($customerSearch) ?>" placeholder="Tìm theo ID hoặc họ tên...">
        <select name="search_by" aria-label="Phạm vi tìm khách hàng">
            <option value="identity"<?= $customerSearchBy === 'identity' ? ' selected' : '' ?>>Mã và tên</option>
            <option value="phone"<?= $customerSearchBy === 'phone' ? ' selected' : '' ?>>Số điện thoại</option>
            <option value="email"<?= $customerSearchBy === 'email' ? ' selected' : '' ?>>Email</option>
        </select>
        <select name="status" aria-label="Lọc trạng thái khách hàng">
            <option value="">Tất cả trạng thái</option>
            <option value="1"<?= $customerStatus === '1' ? ' selected' : '' ?>>Đang hoạt động</option>
            <option value="0"<?= $customerStatus === '0' ? ' selected' : '' ?>>Ngừng hoạt động</option>
            <option value="none"<?= $customerStatus === 'none' ? ' selected' : '' ?>>Chưa có tài khoản</option>
        </select>
        <button class="btn alt customer-search-submit" type="submit" aria-label="Tìm khách hàng">
            <span class="material-symbols-outlined" aria-hidden="true">search</span>
        </button>
    </form>
    <div class="spacer"></div>
    <a class="btn customer-add-button" id="add-btn" href="index.php?page=customers&amp;action=add">
        <span class="material-symbols-outlined" aria-hidden="true">add</span>
        <span>Thêm khách hàng</span>
    </a>
</div>

<section class="view-card customer-panel">
    <h2>Hồ sơ & sổ địa chỉ khách hàng</h2>
    <div class="table-wrap">
        <table class="data-table customer-table">
            <colgroup>
                <col class="customer-col-id">
                <col class="customer-col-name">
                <col class="customer-col-phone">
                <col class="customer-col-email">
                <col class="customer-col-orders">
                <col class="customer-col-status">
                <col class="customer-col-actions">
            </colgroup>
            <thead>
                <tr>
                    <th>ID khách hàng</th>
                    <th>Họ và tên</th>
                    <th>Số điện thoại</th>
                    <th>Email</th>
                    <th>Đơn hàng</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody id="customers-body">
                <?php if (!$customers): ?>
                    <tr><td class="backend-empty" colspan="7">Không tìm thấy khách hàng phù hợp.</td></tr>
                <?php endif; ?>
                <?php foreach ($customers as $customer): ?>
                    <?php
                    $hasAccount = (int) $customer['soTaiKhoan'] > 0;
                    $active = $hasAccount && (int) ($customer['trangThai'] ?? 0) === 1;
                    ?>
                    <tr>
                        <td><span class="code"><?= appEscape($customer['ID_khachHang']) ?></span></td>
                        <td><strong><?= appEscape($customer['hoTen'] ?: '—') ?></strong></td>
                        <td><?= appEscape($customer['SDT'] ?: '—') ?></td>
                        <td><?= appEscape($customer['email'] ?: '—') ?></td>
                        <td><span class="tag"><?= number_format((int) $customer['soDonHang'], 0, ',', '.') ?> đơn</span></td>
                        <td><span class="tag <?= $active ? 'green' : 'warn' ?>"><?= !$hasAccount ? 'Chưa có tài khoản' : ($active ? 'Đang hoạt động' : 'Ngừng hoạt động') ?></span></td>
                        <td class="actions">
                            <a class="icon-btn" href="index.php?page=customers&amp;action=edit&amp;id=<?= (int) $customer['ID_khachHang'] ?>" aria-label="Sửa hồ sơ khách hàng <?= (int) $customer['ID_khachHang'] ?>" title="Sửa hồ sơ">
                                <span class="material-symbols-outlined" aria-hidden="true">edit</span>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php if (in_array($customerAction, ['add', 'edit'], true) && $customerForm !== null): ?>
    <?php $editingCustomer = !empty($customerForm['ID_khachHang']); ?>
    <div class="modal-backdrop backend-modal-backdrop customer-modal-backdrop">
        <section class="modal backend-modal customer-modal" role="dialog" aria-modal="true" aria-labelledby="customer-modal-title">
            <div class="backend-modal-heading">
                <h2 id="customer-modal-title"><?= $editingCustomer ? 'Chỉnh sửa hồ sơ khách hàng' : 'Thêm khách hàng' ?></h2>
                <a class="backend-modal-close material-symbols-outlined" href="<?= appEscape($returnUrl) ?>" aria-label="Đóng">close</a>
            </div>
            <form method="post" action="index.php?page=customers" class="backend-form customer-form" id="customer-form">
                <input type="hidden" name="csrf_token" value="<?= appEscape($csrfToken) ?>">
                <input type="hidden" name="operation" value="save">
                <input type="hidden" name="id" value="<?= appEscape($customerForm['ID_khachHang'] ?? '') ?>">
                <div class="backend-fields customer-fields">
                    <?php if (!$editingCustomer): ?>
                        <label class="backend-field-wide">Tên đăng nhập
                            <input type="text" name="tenDangNhap" maxlength="100" required autocomplete="username" value="<?= appEscape($customerForm['tenDangNhap'] ?? '') ?>">
                        </label>
                        <label class="backend-field-wide">Mật khẩu
                            <input type="password" name="matKhau" minlength="8" maxlength="255" required autocomplete="new-password">
                            <small>Tối thiểu 8 ký tự.</small>
                        </label>
                    <?php else: ?>
                        <label class="backend-field-wide">Tên đăng nhập
                            <input type="text" value="<?= appEscape($customerForm['tenDangNhap'] ?? 'Chưa có tài khoản') ?>" readonly>
                        </label>
                    <?php endif; ?>
                    <label class="backend-field-wide">Họ và tên
                        <input type="text" name="hoTen" maxlength="255" required autocomplete="name" value="<?= appEscape($customerForm['hoTen'] ?? '') ?>">
                    </label>
                    <label>Số điện thoại
                        <input type="tel" name="SDT" maxlength="20" autocomplete="tel" value="<?= appEscape($customerForm['SDT'] ?? '') ?>">
                    </label>
                    <label>Email
                        <input type="email" name="email" maxlength="255" autocomplete="email" value="<?= appEscape($customerForm['email'] ?? '') ?>">
                    </label>
                </div>

                <?php if ($editingCustomer && (int) ($customerForm['soTaiKhoan'] ?? 0) > 0): ?>
                    <label class="customer-account-status">Trạng thái tài khoản
                        <select name="trangThai">
                            <option value="1"<?= (string) ($customerForm['trangThai'] ?? '') === '1' ? ' selected' : '' ?>>Đang hoạt động</option>
                            <option value="0"<?= (string) ($customerForm['trangThai'] ?? '') === '0' ? ' selected' : '' ?>>Ngừng hoạt động</option>
                        </select>
                    </label>
                <?php endif; ?>

                <section class="customer-address-section" aria-labelledby="customer-address-title">
                    <div class="customer-address-heading">
                        <h3 id="customer-address-title">Địa chỉ</h3>
                        <button class="btn alt" id="add-customer-address" type="button">
                            <span class="material-symbols-outlined" aria-hidden="true">add</span>
                            <span>Thêm địa chỉ</span>
                        </button>
                    </div>
                    <p class="customer-address-message" id="customer-address-message" role="status" hidden></p>
                    <div class="customer-address-list" id="customer-address-list">
                        <?php foreach ($addresses as $index => $address): ?>
                            <fieldset class="customer-address-row" data-address-row>
                                <legend>Địa chỉ <?= $index + 1 ?></legend>
                                <input type="hidden" name="addresses[<?= $index ?>][ID_diaChi]" value="<?= appEscape($address['ID_diaChi'] ?? '') ?>">
                                <div class="customer-address-fields">
                                    <label>Tỉnh/Thành phố
                                        <select name="addresses[<?= $index ?>][tinhThanh]" data-address-province data-selected="<?= appEscape($address['tinhThanh'] ?? '') ?>" required disabled>
                                            <option value="">Đang tải tỉnh/thành phố...</option>
                                        </select>
                                    </label>
                                    <label>Phường/Xã
                                        <select name="addresses[<?= $index ?>][phuongXa]" data-address-ward data-selected="<?= appEscape($address['phuongXa'] ?? '') ?>" required disabled>
                                            <option value="">Chọn tỉnh/thành phố trước</option>
                                        </select>
                                    </label>
                                    <label class="backend-field-wide">Số nhà, tên đường
                                        <input type="text" name="addresses[<?= $index ?>][duong]" maxlength="255" required value="<?= appEscape($address['duong'] ?? '') ?>">
                                    </label>
                                    <label class="customer-default-address">
                                        <input type="checkbox" name="addresses[<?= $index ?>][macDinh]" value="1" data-address-default<?= !empty($address['macDinh']) ? ' checked' : '' ?>>
                                        <span>Địa chỉ mặc định</span>
                                    </label>
                                    <button class="icon-btn danger customer-remove-address" type="button" data-remove-address aria-label="Xóa địa chỉ">
                                        <span class="material-symbols-outlined" aria-hidden="true">delete</span>
                                    </button>
                                </div>
                            </fieldset>
                        <?php endforeach; ?>
                    </div>
                    <template id="customer-address-template">
                        <fieldset class="customer-address-row" data-address-row>
                            <legend>Địa chỉ</legend>
                            <input type="hidden" data-address-id>
                            <div class="customer-address-fields">
                                <label>Tỉnh/Thành phố
                                    <select data-address-province required disabled>
                                        <option value="">Đang tải tỉnh/thành phố...</option>
                                    </select>
                                </label>
                                <label>Phường/Xã
                                    <select data-address-ward required disabled>
                                        <option value="">Chọn tỉnh/thành phố trước</option>
                                    </select>
                                </label>
                                <label class="backend-field-wide">Số nhà, tên đường
                                    <input type="text" data-address-street maxlength="255" required>
                                </label>
                                <label class="customer-default-address">
                                    <input type="checkbox" data-address-default value="1">
                                    <span>Địa chỉ mặc định</span>
                                </label>
                                <button class="icon-btn danger customer-remove-address" type="button" data-remove-address aria-label="Xóa địa chỉ">
                                    <span class="material-symbols-outlined" aria-hidden="true">delete</span>
                                </button>
                            </div>
                        </fieldset>
                    </template>
                </section>

                <div class="backend-form-actions">
                    <a class="btn alt" href="<?= appEscape($returnUrl) ?>">Hủy</a>
                    <button class="btn" type="submit">Lưu dữ liệu</button>
                </div>
            </form>
        </section>
    </div>
<?php endif; ?>
