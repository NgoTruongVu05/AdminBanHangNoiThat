<?php
$customers = $customersPageData['customers'];
$filters = $customersPageData['filters'];
$formMode = $customersPageData['formMode'];
$formCustomer = $customersPageData['formCustomer'];
$escapeHtml = static function ($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
};
$returnParams = ['page' => 'customers'];
if ($filters['search'] !== '') {
    $returnParams['search'] = $filters['search'];
}
if ($filters['searchBy'] !== 'id_name') {
    $returnParams['search_by'] = $filters['searchBy'];
}
if ($filters['status'] !== '') {
    $returnParams['status'] = $filters['status'];
}
$returnUrl = 'index.php?' . http_build_query($returnParams);
?>
<!-- Customers View - Khách hàng & địa chỉ -->
<div class="toolbar customer-toolbar">
    <form class="customer-search-form" method="get" action="index.php" role="search">
        <input type="hidden" name="page" value="customers">
        <input
            class="search customer-search"
            id="search"
            name="search"
            type="search"
            value="<?= $escapeHtml($filters['search']) ?>"
            placeholder="Tìm theo id hoặc họ tên..."
            aria-label="Tìm khách hàng"
        >
        <select id="customer-search-mode" name="search_by" aria-label="Tìm theo">
            <option value="id_name" <?= $filters['searchBy'] === 'id_name' ? 'selected' : '' ?>>Mã và tên</option>
            <option value="phone" <?= $filters['searchBy'] === 'phone' ? 'selected' : '' ?>>Số điện thoại</option>
            <option value="email" <?= $filters['searchBy'] === 'email' ? 'selected' : '' ?>>Email</option>
        </select>
        <select id="customer-filter" name="status" aria-label="Lọc theo trạng thái">
            <option value="" <?= $filters['status'] === '' ? 'selected' : '' ?>>Tất cả trạng thái</option>
            <option value="active" <?= $filters['status'] === 'active' ? 'selected' : '' ?>>Đang hoạt động</option>
            <option value="inactive" <?= $filters['status'] === 'inactive' ? 'selected' : '' ?>>Ngừng hoạt động</option>
            <option value="no-account" <?= $filters['status'] === 'no-account' ? 'selected' : '' ?>>Chưa có tài khoản</option>
        </select>
        <button class="btn alt customer-filter-button" type="submit" aria-label="Áp dụng tìm kiếm và bộ lọc" title="Áp dụng">
            <span class="material-symbols-outlined" aria-hidden="true">search</span>
        </button>
    </form>
    <div class="spacer"></div>
    <a class="btn customer-add-button" id="add-btn" href="<?= $escapeHtml('index.php?' . http_build_query($returnParams + ['form' => 'add'])) ?>">
        <span class="material-symbols-outlined" aria-hidden="true">add</span>
        <span>Thêm khách hàng</span>
    </a>
</div>

<?php if ($customersPageData['flashMessage']): ?>
    <div class="customer-notice" role="status"><?= $escapeHtml($customersPageData['flashMessage']) ?></div>
<?php endif; ?>
<?php if ($customersPageData['formError'] && $formMode === ''): ?>
    <div class="customer-notice error" role="alert"><?= $escapeHtml($customersPageData['formError']) ?></div>
<?php endif; ?>

<section class="view-card customer-directory">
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
                    <th scope="col">ID khách hàng</th>
                    <th scope="col">Họ và tên</th>
                    <th scope="col">Số điện thoại</th>
                    <th scope="col">Email</th>
                    <th scope="col">Đơn hàng</th>
                    <th scope="col">Trạng thái</th>
                    <th scope="col">Thao tác</th>
                </tr>
            </thead>
            <tbody id="customers-body">
                <?php if (!$customers): ?>
                    <tr class="customer-empty-state">
                        <td colspan="7">
                            <span class="material-symbols-outlined" aria-hidden="true">groups</span>
                            <span>Không tìm thấy hồ sơ khách hàng phù hợp</span>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($customers as $customer): ?>
                        <?php
                        $hasAccount = (int)$customer['soTaiKhoan'] > 0;
                        $isActive = $hasAccount && (int)($customer['trangThai'] ?? 0) === 1;
                        $editUrl = 'index.php?' . http_build_query($returnParams + [
                            'form' => 'edit',
                            'id' => $customer['ID_khachHang'],
                        ]);
                        ?>
                        <tr>
                            <td><?= $escapeHtml($customer['ID_khachHang']) ?></td>
                            <td><?= $escapeHtml($customer['hoTen'] ?? '—') ?></td>
                            <td><?= $escapeHtml($customer['SDT'] ?? '—') ?></td>
                            <td><?= $escapeHtml($customer['email'] ?? '—') ?></td>
                            <td><span class="tag"><?= number_format((int)$customer['soDonHang'], 0, ',', '.') ?> đơn</span></td>
                            <td>
                                <span class="tag <?= $isActive ? 'green' : 'warn' ?>">
                                    <?= !$hasAccount ? 'Chưa có tài khoản' : ($isActive ? 'Đang hoạt động' : 'Ngừng hoạt động') ?>
                                </span>
                            </td>
                            <td class="actions">
                                <a class="icon-btn" href="<?= $escapeHtml($editUrl) ?>" title="Sửa hồ sơ" aria-label="Sửa hồ sơ khách hàng <?= $escapeHtml($customer['ID_khachHang']) ?>">
                                    <span class="material-symbols-outlined" aria-hidden="true">edit</span>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php if ($formMode !== ''): ?>
    <div class="modal-backdrop customer-modal-backdrop">
        <section class="modal customer-modal" role="dialog" aria-modal="true" aria-labelledby="customer-modal-title">
            <div class="customer-modal-heading">
                <div>
                    <span class="eyebrow"><?= $formMode === 'add' ? 'HỒ SƠ KHÁCH HÀNG' : 'CẬP NHẬT THÔNG TIN' ?></span>
                    <h2 id="customer-modal-title"><?= $formMode === 'add' ? 'Thêm khách hàng' : 'Chỉnh sửa hồ sơ' ?></h2>
                </div>
                <a class="icon-btn" href="<?= $escapeHtml($returnUrl) ?>" aria-label="Đóng">
                    <span class="material-symbols-outlined" aria-hidden="true">close</span>
                </a>
            </div>
            <?php if ($customersPageData['formError']): ?>
                <div class="customer-notice error" role="alert"><?= $escapeHtml($customersPageData['formError']) ?></div>
            <?php endif; ?>
            <form method="post" action="index.php?page=customers" class="customer-form">
                <input type="hidden" name="csrf_token" value="<?= $escapeHtml($customersPageData['csrfToken']) ?>">
                <input type="hidden" name="customer_action" value="<?= $formMode === 'add' ? 'create' : 'update' ?>">
                <?php if ($formMode === 'edit'): ?>
                    <input type="hidden" name="customer_id" value="<?= $escapeHtml($formCustomer['ID_khachHang'] ?? '') ?>">
                <?php endif; ?>
                <div class="customer-form-grid">
                    <?php if ($formMode === 'add'): ?>
                        <label class="customer-form-field customer-form-field-wide" for="customer-username">
                            <span>Tên đăng nhập <b aria-hidden="true">*</b></span>
                            <input id="customer-username" name="tenDangNhap" type="text" maxlength="100" required value="<?= $escapeHtml($formCustomer['tenDangNhap'] ?? '') ?>" autocomplete="username">
                        </label>
                        <label class="customer-form-field customer-form-field-wide" for="customer-password">
                            <span>Mật khẩu <b aria-hidden="true">*</b></span>
                            <input id="customer-password" name="matKhau" type="password" minlength="8" maxlength="255" required autocomplete="new-password">
                            <small>Tối thiểu 8 ký tự.</small>
                        </label>
                    <?php endif; ?>
                    <label class="customer-form-field customer-form-field-wide" for="customer-name">
                        <span>Họ và tên <b aria-hidden="true">*</b></span>
                        <input id="customer-name" name="hoTen" type="text" maxlength="255" required value="<?= $escapeHtml($formCustomer['hoTen'] ?? '') ?>" autocomplete="name">
                    </label>
                    <label class="customer-form-field" for="customer-phone">
                        <span>Số điện thoại</span>
                        <input id="customer-phone" name="SDT" type="tel" maxlength="20" value="<?= $escapeHtml($formCustomer['SDT'] ?? '') ?>" autocomplete="tel">
                    </label>
                    <label class="customer-form-field" for="customer-email">
                        <span>Email</span>
                        <input id="customer-email" name="email" type="email" maxlength="255" value="<?= $escapeHtml($formCustomer['email'] ?? '') ?>" autocomplete="email">
                    </label>
                </div>

                <?php if ($formMode === 'add'): ?>
                    <section class="customer-address-section" aria-labelledby="customer-address-title">
                        <div class="customer-address-heading">
                            <h3 id="customer-address-title">Địa chỉ</h3>
                            <button class="btn alt" id="add-customer-address" type="button">
                                <span class="material-symbols-outlined" aria-hidden="true">add</span>
                                <span>Thêm địa chỉ</span>
                            </button>
                        </div>
                        <p class="customer-address-help">Nhập mã tỉnh/thành và mã phường/xã theo hệ thống địa chỉ đang sử dụng.</p>
                        <div id="customer-address-list" data-next-index="<?= count($formCustomer['addresses'] ?? []) ?>">
                            <?php foreach (($formCustomer['addresses'] ?? []) as $addressIndex => $address): ?>
                                <fieldset class="customer-address-row" data-address-row>
                                    <legend>Địa chỉ <?= $addressIndex + 1 ?></legend>
                                    <div class="customer-address-fields">
                                        <label class="customer-form-field" for="customer-address-province-<?= $addressIndex ?>">
                                            <span>Mã tỉnh/thành</span>
                                            <input id="customer-address-province-<?= $addressIndex ?>" name="addresses[<?= $addressIndex ?>][tinhThanh]" type="number" min="1" max="2147483647" step="1" required value="<?= $escapeHtml($address['tinhThanh'] ?? '') ?>">
                                        </label>
                                        <label class="customer-form-field" for="customer-address-ward-<?= $addressIndex ?>">
                                            <span>Mã phường/xã</span>
                                            <input id="customer-address-ward-<?= $addressIndex ?>" name="addresses[<?= $addressIndex ?>][phuongXa]" type="number" min="1" max="2147483647" step="1" required value="<?= $escapeHtml($address['phuongXa'] ?? '') ?>">
                                        </label>
                                        <label class="customer-form-field customer-form-field-wide" for="customer-address-street-<?= $addressIndex ?>">
                                            <span>Đường, số nhà</span>
                                            <input id="customer-address-street-<?= $addressIndex ?>" name="addresses[<?= $addressIndex ?>][duong]" type="text" maxlength="255" required value="<?= $escapeHtml($address['duong'] ?? '') ?>">
                                        </label>
                                        <label class="customer-default-address">
                                            <input data-address-field="macDinh" name="addresses[<?= $addressIndex ?>][macDinh]" type="checkbox" value="1" <?= (int)($address['macDinh'] ?? 0) === 1 ? 'checked' : '' ?>>
                                            <span>Địa chỉ mặc định</span>
                                        </label>
                                        <button class="btn alt customer-remove-address" type="button" data-remove-address>
                                            <span class="material-symbols-outlined" aria-hidden="true">delete</span>
                                            <span>Xóa địa chỉ</span>
                                        </button>
                                    </div>
                                </fieldset>
                            <?php endforeach; ?>
                        </div>
                        <template id="customer-address-template">
                            <fieldset class="customer-address-row" data-address-row>
                                <legend>Địa chỉ</legend>
                                <div class="customer-address-fields">
                                    <label class="customer-form-field">
                                        <span>Mã tỉnh/thành</span>
                                        <input data-address-field="tinhThanh" type="number" min="1" max="2147483647" step="1" required>
                                    </label>
                                    <label class="customer-form-field">
                                        <span>Mã phường/xã</span>
                                        <input data-address-field="phuongXa" type="number" min="1" max="2147483647" step="1" required>
                                    </label>
                                    <label class="customer-form-field customer-form-field-wide">
                                        <span>Đường, số nhà</span>
                                        <input data-address-field="duong" type="text" maxlength="255" required>
                                    </label>
                                    <label class="customer-default-address">
                                        <input data-address-field="macDinh" type="checkbox" value="1">
                                        <span>Địa chỉ mặc định</span>
                                    </label>
                                    <button class="btn alt customer-remove-address" type="button" data-remove-address>
                                        <span class="material-symbols-outlined" aria-hidden="true">delete</span>
                                        <span>Xóa địa chỉ</span>
                                    </button>
                                </div>
                            </fieldset>
                        </template>
                    </section>
                <?php endif; ?>

                <?php if ($formMode === 'edit' && (int)($formCustomer['soTaiKhoan'] ?? 0) > 0): ?>
                    <label class="customer-form-field customer-status-field" for="customer-status">
                        <span>Trạng thái tài khoản</span>
                        <select id="customer-status" name="trangThai">
                            <option value="1" <?= (string)($formCustomer['trangThai'] ?? '') === '1' ? 'selected' : '' ?>>Đang hoạt động</option>
                            <option value="0" <?= (string)($formCustomer['trangThai'] ?? '') === '0' ? 'selected' : '' ?>>Ngừng hoạt động</option>
                        </select>
                    </label>
                <?php elseif ($formMode === 'edit'): ?>
                    <p class="customer-account-note">Khách hàng này chưa có tài khoản đăng nhập. Trạng thái sẽ được lấy từ bảng dangnhap khi có tài khoản.</p>
                <?php endif; ?>

                <div class="customer-form-actions">
                    <a class="btn alt" href="<?= $escapeHtml($returnUrl) ?>">Hủy</a>
                    <button class="btn" type="submit">
                        <span class="material-symbols-outlined" aria-hidden="true">save</span>
                        <span><?= $formMode === 'add' ? 'Lưu dữ liệu' : 'Lưu thay đổi' ?></span>
                    </button>
                </div>
            </form>
        </section>
    </div>
<?php endif; ?>
