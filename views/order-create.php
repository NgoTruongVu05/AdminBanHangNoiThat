<?php
/**
 * @var string $csrfToken
 * @var string $orderError
 * @var string $orderToday
 * @var string $orderEmployee
 * @var array<int, array<string, mixed>> $orderEmployees
 * @var array<int, array<string, mixed>> $orderCustomers
 * @var array<int, array<string, mixed>> $orderProducts
 * @var array<int, array<string, mixed>> $orderPromotions
 * @var array<string, string> $orderFilterQuery
 * @var Closure $formatOrderDate
 * @var Closure $formatOrderMoney
 */
$postedValue = static function ($value): string {
    return is_scalar($value) ? (string) $value : '';
};
$postedProducts = is_array($_POST['product'] ?? null) ? $_POST['product'] : [''];
$postedQuantities = is_array($_POST['quantity'] ?? null) ? $_POST['quantity'] : [1];
$postedPromotion = $postedValue($_POST['order_promotion'] ?? '');
$hasPostedPromotion = in_array($postedPromotion, array_column($orderPromotions, 'value'), true);
$closeOrderCreate = 'index.php?' . http_build_query(
    ['page' => 'orders'] + array_filter($orderFilterQuery, static fn ($value) => $value !== '')
);
$renderOrderItem = static function ($selectedProduct, $quantity) use ($orderProducts, $formatOrderMoney): void {
    ?>
    <div class="order-item-row" data-order-item>
        <select name="product[]" aria-label="Sản phẩm" required>
            <option value="">Chọn sản phẩm</option>
            <?php foreach ($orderProducts as $product): ?>
                <option value="<?= (int) $product['ID_sanPham'] ?>"
                        data-price="<?= appEscape($product['giaBan']) ?>" data-stock="<?= (int) $product['soLuong'] ?>"
                        data-discount="<?= (float) $product['phanTram'] ?>"
                        <?= (string) $product['ID_sanPham'] === $selectedProduct ? 'selected' : '' ?>>
                    <?= appEscape($product['tenSanPham']) ?> (tồn <?= (int) $product['soLuong'] ?>)
                </option>
            <?php endforeach; ?>
        </select>
        <input name="quantity[]" type="number" min="1" step="1" value="<?= appEscape($quantity) ?>" aria-label="Số lượng" required>
        <output data-unit-price aria-label="Đơn giá"><?= appEscape($formatOrderMoney(0)) ?></output>
        <button type="button" class="btn alt" data-remove-item aria-label="Xóa sản phẩm">×</button>
    </div>
    <?php
};
?>
<div class="modal-backdrop order-create-backdrop">
    <form class="modal order-create-form" id="order-create-form" method="post" role="dialog" aria-modal="true" aria-labelledby="order-create-title">
        <input type="hidden" name="csrf_token" value="<?= appEscape($csrfToken) ?>">
        <input type="hidden" name="operation" value="create">
        <h2 id="order-create-title">Tạo hóa đơn cho khách</h2>
        <?php if ($orderError !== ''): ?>
            <p class="form-message error" role="alert"><?= appEscape($orderError) ?></p>
        <?php endif; ?>
        <?php if (!$orderCustomers || !$orderProducts || ($orderEmployee === '' && !$orderEmployees)): ?>
            <p class="form-message error">Cần có khách hàng đang hoạt động, nhân viên và sản phẩm còn hàng để lập hóa đơn.</p>
        <?php endif; ?>
        <div class="form-row">
            <label for="order-create-customer">Khách hàng</label>
            <select id="order-create-customer" name="customer" required autofocus>
                <option value="">Chọn khách hàng</option>
                <?php foreach ($orderCustomers as $customer): ?>
                    <option value="<?= (int) $customer['ID_khachHang'] ?>"<?= (string) $customer['ID_khachHang'] === $postedValue($_POST['customer'] ?? '') ? ' selected' : '' ?>>
                        <?= appEscape($customer['hoTen'] ?: 'Khách hàng #' . $customer['ID_khachHang']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php if ($orderEmployees): ?>
            <div class="form-row">
                <label for="order-create-employee">Nhân viên lập</label>
                <select id="order-create-employee" name="employee" required>
                    <option value="">Chọn nhân viên</option>
                    <?php foreach ($orderEmployees as $employeeOption): ?>
                        <option value="<?= appEscape($employeeOption['CCCD']) ?>"<?= (string) $employeeOption['CCCD'] === $postedValue($_POST['employee'] ?? '') ? ' selected' : '' ?>>
                            <?= appEscape($employeeOption['hoTen']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php endif; ?>
        <div class="form-row">
            <label>Ngày đặt</label>
            <time datetime="<?= $orderToday ?>"><?= appEscape($formatOrderDate($orderToday)) ?></time>
        </div>
        <fieldset class="order-item-fields">
            <legend>Sản phẩm</legend>
            <div class="order-item-row order-item-heading" aria-hidden="true"><span>Sản phẩm</span><span>Số lượng</span><span>Đơn giá</span></div>
            <div id="order-create-items">
                <?php foreach ($postedProducts ?: [''] as $index => $productId): ?>
                    <?php $renderOrderItem($postedValue($productId), $postedValue($postedQuantities[$index] ?? 1)); ?>
                <?php endforeach; ?>
            </div>
            <template id="order-item-template"><?php $renderOrderItem('', 1); ?></template>
            <button class="btn alt" type="button" id="add-order-item">Thêm sản phẩm</button>
        </fieldset>
        <fieldset class="order-promotion-fields">
            <legend>Khuyến mãi hóa đơn / voucher</legend>
            <div class="order-promotion-none">
                <label class="order-promotion-card" for="order-create-no-promotion">
                    <input id="order-create-no-promotion" type="radio" name="order_promotion" value=""
                           <?= !$hasPostedPromotion ? 'checked' : '' ?>>
                    <span>Không áp dụng khuyến mãi</span>
                </label>
            </div>
            <div class="order-promotion-options" id="order-create-promotion-options">
                <?php $matchedPostedPromotion = false; ?>
                <?php foreach ($orderPromotions as $promotionOption): ?>
                    <?php
                    $promotionValue = $promotionOption['value'];
                    $isPostedSelection = $promotionValue === $postedPromotion && !$matchedPostedPromotion;
                    if ($isPostedSelection) {
                        $matchedPostedPromotion = true;
                    }
                    ?>
                    <label class="order-promotion-card" data-promotion-card>
                        <input type="radio" name="order_promotion" value="<?= appEscape($promotionValue) ?>"
                               data-promotion-choice data-rules="<?= appEscape(json_encode($promotionOption['rules'])) ?>"
                               data-promotion-type="<?= appEscape($promotionOption['type']) ?>"
                               data-promotion-program="<?= appEscape($promotionOption['programId']) ?>"
                               data-promotion-rule="<?= (int) $promotionOption['ruleId'] ?>"
                               <?= $isPostedSelection ? 'checked' : '' ?>>
                        <span class="order-promotion-card-content">
                            <span class="order-promotion-card-heading">
                                <strong><?= appEscape($promotionOption['label']) ?></strong>
                                <span class="order-promotion-best" data-promotion-best hidden>Tốt nhất</span>
                            </span>
                            <span class="order-promotion-minimum" data-promotion-minimum></span>
                            <span class="order-promotion-tiers" data-promotion-tiers></span>
                            <span class="order-promotion-saving" data-promotion-saving></span>
                            <span class="order-promotion-status" data-promotion-status></span>
                        </span>
                    </label>
                <?php endforeach; ?>
            </div>
            <p class="order-promotion-empty" id="order-create-promotion-empty" aria-live="polite"></p>
        </fieldset>
        <div class="order-create-summary" aria-live="polite">
            <div><span>Tạm tính</span><strong id="order-create-subtotal">0 ₫</strong></div>
            <div><span>Giảm thêm</span><strong id="order-create-discount">0 ₫</strong></div>
            <div class="order-create-total"><span>Thành tiền</span><strong id="order-create-total">0 ₫</strong></div>
        </div>
        <div class="modal-actions">
            <a class="btn alt" id="close-order-create" href="<?= appEscape($closeOrderCreate) ?>">Hủy</a>
            <button class="btn" type="submit" <?= !$orderCustomers || !$orderProducts || ($orderEmployee === '' && !$orderEmployees) ? 'disabled' : '' ?>>Lưu hóa đơn</button>
        </div>
    </form>
</div>
