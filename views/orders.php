<?php
/**
 * @var array<int, array<string, mixed>> $orders
 * @var int $orderTotal
 * @var array<string, mixed>|null $selectedOrder
 * @var int|null $selectedOrderId
 * @var array<string, string> $orderFilters
 * @var string $orderError
 * @var string $orderMessage
 * @var string $csrfToken
 * @var string $orderToday
 * @var string $orderEmployee
 * @var array<int, array<string, mixed>> $orderEmployees
 */
/** @var bool $showOrderCreate */
$showOrderCreate = isset($showOrderCreate) ? (bool) $showOrderCreate : false;
$orderStatusLabels = [
    1 => ['Chờ duyệt', 'warn'],
    2 => ['Đã duyệt', 'blue'],
    3 => ['Hoàn thành', 'green'],
    0 => ['Đã hủy', 'locked'],
];
$formatOrderMoney = static function ($amount) {
    $amount = round((float) $amount, 2);
    $decimals = $amount === round($amount) ? 0 : 2;
    return number_format($amount, $decimals, ',', '.') . ' ₫';
};
$formatOrderDate = static function ($date) {
    return $date ? date('d/m/Y', strtotime($date)) : '—';
};
$orderFilterQuery = [
    'search' => $orderFilters['search'],
    'search_by' => $orderFilters['searchBy'],
    'status' => $orderFilters['status'],
    'customer' => $orderFilters['customer'],
    'employee' => $orderFilters['employee'],
    'date_from' => $orderFilters['dateFrom'],
    'date_to' => $orderFilters['dateTo'],
    'amount_min' => $orderFilters['amountMin'],
    'amount_max' => $orderFilters['amountMax'],
    'promotion' => $orderFilters['promotion'],
];
?>
<form class="toolbar order-toolbar" id="orders-filter-form" method="get" action="index.php" data-sales-filter>
    <input type="hidden" name="page" value="orders">
    <input class="search" id="search" name="search" value="<?= appEscape($orderFilters['search']) ?>" placeholder="Tìm hóa đơn..." aria-label="Tìm hóa đơn">
    <select name="search_by" id="order-search-by" aria-label="Tìm theo">
        <option value="id"<?= $orderFilters['searchBy'] === 'id' ? ' selected' : '' ?>>Mã hóa đơn</option>
        <option value="customer"<?= $orderFilters['searchBy'] === 'customer' ? ' selected' : '' ?>>Khách hàng</option>
        <option value="date"<?= $orderFilters['searchBy'] === 'date' ? ' selected' : '' ?>>Ngày đặt</option>
        <option value="amount"<?= $orderFilters['searchBy'] === 'amount' ? ' selected' : '' ?>>Tổng tiền</option>
        <option value="all"<?= $orderFilters['searchBy'] === 'all' ? ' selected' : '' ?>>Tất cả thông tin</option>
    </select>
    <select name="status" id="order-filter" aria-label="Lọc trạng thái">
        <option value="">Tất cả trạng thái</option>
        <?php foreach ($orderStatusLabels as $statusValue => [$statusLabel]): ?>
            <option value="<?= $statusValue ?>"<?= $orderFilters['status'] === (string) $statusValue ? ' selected' : '' ?>><?= appEscape($statusLabel) ?></option>
        <?php endforeach; ?>
    </select>
    <div class="spacer"></div>
    <a class="btn" id="add-btn" data-sales-filter-context href="<?= appEscape('index.php?' . http_build_query(['page' => 'orders', 'action' => 'create'] + array_filter($orderFilterQuery, static fn ($value) => $value !== ''))) ?>">
        <span class="material-symbols-outlined" aria-hidden="true">add</span><span>Tạo hóa đơn</span>
    </a>
    <details class="order-advanced-search">
        <summary class="btn alt"><span class="material-symbols-outlined" aria-hidden="true">tune</span>Tìm kiếm nâng cao</summary>
        <div class="order-advanced-panel">
            <div class="order-advanced-grid">
                <label class="order-advanced-field" for="order-customer-search">
                    <span>Khách hàng</span>
                    <input id="order-customer-search" name="customer" type="search" value="<?= appEscape($orderFilters['customer']) ?>" placeholder="Tên khách hàng">
                </label>
                <label class="order-advanced-field" for="order-employee-search">
                    <span>Nhân viên duyệt</span>
                    <input id="order-employee-search" name="employee" type="search" value="<?= appEscape($orderFilters['employee']) ?>" placeholder="Tên nhân viên">
                </label>
                <label class="order-advanced-field" for="order-date-from">
                    <span>Ngày đặt từ</span>
                    <input id="order-date-from" name="date_from" type="date" value="<?= appEscape($orderFilters['dateFrom']) ?>">
                </label>
                <label class="order-advanced-field" for="order-date-to">
                    <span>Ngày đặt đến</span>
                    <input id="order-date-to" name="date_to" type="date" value="<?= appEscape($orderFilters['dateTo']) ?>">
                </label>
                <label class="order-advanced-field" for="order-amount-min">
                    <span>Tổng tiền từ (₫)</span>
                    <input id="order-amount-min" name="amount_min" type="number" min="0" value="<?= appEscape($orderFilters['amountMin']) ?>" placeholder="Không giới hạn">
                </label>
                <label class="order-advanced-field" for="order-amount-max">
                    <span>Tổng tiền đến (₫)</span>
                    <input id="order-amount-max" name="amount_max" type="number" min="0" value="<?= appEscape($orderFilters['amountMax']) ?>" placeholder="Không giới hạn">
                </label>
                <label class="order-advanced-field" for="order-promotion-filter">
                    <span>Khuyến mãi</span>
                    <select id="order-promotion-filter" name="promotion">
                        <option value=""<?= $orderFilters['promotion'] === '' ? ' selected' : '' ?>>Tất cả hóa đơn</option>
                        <option value="with"<?= $orderFilters['promotion'] === 'with' ? ' selected' : '' ?>>Có khuyến mãi</option>
                        <option value="without"<?= $orderFilters['promotion'] === 'without' ? ' selected' : '' ?>>Không có khuyến mãi</option>
                    </select>
                </label>
            </div>
            <div class="order-advanced-actions">
                <button type="button" class="btn alt" id="clear-order-advanced">Xóa bộ lọc nâng cao</button>
                <button type="submit" class="btn">Áp dụng</button>
            </div>
        </div>
    </details>
</form>

<?php if ($orderError !== '' && !$showOrderCreate): ?>
    <div class="form-message error" role="alert"><?= appEscape($orderError) ?></div>
<?php endif; ?>
<?php if ($orderMessage !== ''): ?>
    <div class="form-message success" role="status"><?= appEscape($orderMessage) ?></div>
<?php endif; ?>

<section class="master-detail orders-layout" data-sales-results>
    <div class="master-list view-card">
        <div class="list-heading"><h2>Danh sách hóa đơn bán hàng</h2><span aria-live="polite"><?= count($orders) === $orderTotal ? $orderTotal : count($orders) . ' / ' . $orderTotal ?> hóa đơn</span></div>
        <div class="table-wrap master-table-wrap" data-master-list="orders">
            <table class="data-table master-table">
                <thead>
                    <tr><th>Mã HĐ</th><th>Ngày đặt</th><th>Ngày giao</th><th>Tổng tiền</th><th>Thành tiền</th><th>Trạng thái</th><th>Thao tác</th></tr>
                </thead>
                <tbody id="orders-body">
                    <?php if (!$orders): ?>
                        <tr><td class="empty-state" colspan="7">Không tìm thấy hóa đơn phù hợp.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($orders as $order): ?>
                        <?php
                        $orderId = (int) $order['ID_hoaDon'];
                        $statusInfo = $orderStatusLabels[(int) $order['trangThai']] ?? ['Không xác định', 'locked'];
                        $orderUrl = 'index.php?' . http_build_query(array_merge(
                            ['page' => 'orders'],
                            array_filter($orderFilterQuery, static function ($value) {
                                return $value !== '';
                            }),
                            ['selected' => $orderId]
                        ));
                        ?>
                        <tr class="<?= $selectedOrderId === $orderId ? 'selected-order-row' : '' ?>">
                            <td><a class="order-select-link" data-master-list-select href="<?= appEscape($orderUrl . '#order-detail-panel') ?>"<?= $selectedOrderId === $orderId ? ' aria-current="true"' : '' ?>><?= $orderId ?></a></td>
                            <td><?= appEscape($formatOrderDate($order['ngayDat'])) ?></td>
                            <td><?= appEscape($formatOrderDate($order['ngayGiao'])) ?></td>
                            <td class="money"><?= appEscape($formatOrderMoney($order['tongTien'])) ?></td>
                            <td class="money"><?= appEscape($formatOrderMoney($order['thanhTien'])) ?></td>
                            <td><span class="tag <?= appEscape($statusInfo[1]) ?>"><?= appEscape($statusInfo[0]) ?></span></td>
                            <td class="actions">
                                <?php if ((int) $order['trangThai'] === 1 && $orderEmployee !== ''): ?>
                                    <form class="backend-inline-form" method="post" action="<?= appEscape($orderUrl) ?>" data-confirm="Duyệt hóa đơn <?= $orderId ?>?">
                                        <input type="hidden" name="csrf_token" value="<?= appEscape($csrfToken) ?>">
                                        <input type="hidden" name="operation" value="approve">
                                        <input type="hidden" name="id" value="<?= $orderId ?>">
                                        <button class="icon-action approve-order" type="submit" title="Duyệt hóa đơn <?= $orderId ?>" aria-label="Duyệt hóa đơn <?= $orderId ?>"><span class="material-symbols-outlined" aria-hidden="true">check_circle</span></button>
                                    </form>
                                <?php elseif ((int) $order['trangThai'] === 1 && $orderEmployees): ?>
                                    <a class="icon-action approve-order" href="<?= appEscape($orderUrl . '#order-approve-employee') ?>" title="Chọn nhân viên duyệt" aria-label="Chọn nhân viên duyệt hóa đơn <?= $orderId ?>"><span class="material-symbols-outlined" aria-hidden="true">check_circle</span></a>
                                <?php endif; ?>
                                <?php if (in_array((int) $order['trangThai'], [1, 2], true)): ?>
                                    <form class="backend-inline-form" method="post" action="<?= appEscape($orderUrl) ?>" data-confirm="Hủy hóa đơn <?= $orderId ?> và hoàn tồn kho?">
                                        <input type="hidden" name="csrf_token" value="<?= appEscape($csrfToken) ?>">
                                        <input type="hidden" name="operation" value="cancel">
                                        <input type="hidden" name="id" value="<?= $orderId ?>">
                                        <button class="icon-action cancel-order" type="submit" title="Hủy hóa đơn <?= $orderId ?>" aria-label="Hủy hóa đơn <?= $orderId ?>"><span class="material-symbols-outlined" aria-hidden="true">cancel</span></button>
                                    </form>
                                <?php else: ?>
                                    <span class="muted">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <section class="detail-panel view-card" id="order-detail-panel" aria-label="Chi tiết hóa đơn">
        <?php if (!$selectedOrder): ?>
            <div class="detail-placeholder">
                <span class="material-symbols-outlined" aria-hidden="true">receipt_long</span>
                <h2>Chưa có hóa đơn</h2>
                <p>Thay đổi bộ lọc để xem hóa đơn phù hợp.</p>
            </div>
        <?php else: ?>
            <?php
            $selectedStatus = $orderStatusLabels[(int) $selectedOrder['trangThai']] ?? ['Không xác định', 'locked'];
            $grossTotal = (float) $selectedOrder['tongTien'];
            $netTotal = (float) $selectedOrder['thanhTien'];
            $discount = max(0, round($grossTotal - $netTotal, 2));
            $promotionLabels = [];
            if (!empty($selectedOrder['ID_voucher'])) {
                $voucherLabel = 'Voucher: ' . $selectedOrder['ID_voucher'];
                if ($selectedOrder['voucherPhanTram'] !== null) {
                    $voucherLabel .= ' (-' . rtrim(rtrim(number_format((float) $selectedOrder['voucherPhanTram'], 2), '0'), '.') . '%)';
                }
                $promotionLabels[] = $voucherLabel;
            } elseif (!empty($selectedOrder['ID_maCTKM'])) {
                $label = $selectedOrder['tenCTKM'] ?: $selectedOrder['ID_maCTKM'];
                if ($selectedOrder['hoaDonPhanTram'] !== null) {
                    $label .= ' (-' . (float) $selectedOrder['hoaDonPhanTram'] . '%)';
                }
                $promotionLabels[] = $label;
            }
            ?>
            <div class="order-detail-scroll">
                <div class="detail-table-wrap order-product-table-wrap">
                    <table class="data-table detail-table">
                        <thead><tr><th>Sản phẩm</th><th>Số lượng</th><th>Đơn giá</th><th>Thành tiền</th></tr></thead>
                        <tbody>
                            <?php if (!$selectedOrder['items']): ?>
                                <tr><td colspan="4" class="empty-state">Hóa đơn chưa có sản phẩm.</td></tr>
                            <?php endif; ?>
                            <?php foreach ($selectedOrder['items'] as $item): ?>
                                <tr>
                                    <td>
                                        <span class="order-product-cell">
                                            <span class="order-product-icon material-symbols-outlined" aria-hidden="true">deployed_code</span>
                                            <span class="order-product-name"><?= appEscape($item['tenSanPham'] ?: 'Sản phẩm #' . $item['ID_sanPham']) ?></span>
                                        </span>
                                    </td>
                                    <td><span class="order-product-quantity"><?= (int) $item['soLuong'] ?></span></td>
                                    <td class="money"><?= appEscape($formatOrderMoney($item['donGia'])) ?></td>
                                    <td class="money order-product-total"><?= appEscape($formatOrderMoney($item['thanhTien'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="order-detail-heading">
                    <div>
                        <h2>Mã: <?= (int) $selectedOrder['ID_hoaDon'] ?></h2>
                        <span class="tag <?= appEscape($selectedStatus[1]) ?>"><?= appEscape($selectedStatus[0]) ?></span>
                    </div>
                    <p>
                        Khách hàng: <strong><?= appEscape($selectedOrder['tenKhachHang'] ?: 'Chưa có thông tin') ?></strong><br>
                        Nhân viên duyệt: <strong><?= appEscape($selectedOrder['tenNhanVien'] ?: 'Chưa phân công') ?></strong><br>
                        Ngày đặt: <strong><?= appEscape($selectedOrder['ngayDat'] ?: '—') ?></strong>
                        <span class="order-date-separator">·</span>
                        Ngày giao: <strong><?= appEscape($selectedOrder['ngayGiao'] ?: '—') ?></strong>
                        <?php if ($selectedOrder['duong']): ?>
                            <br>Địa chỉ giao: <strong><?= appEscape($selectedOrder['duong']) ?></strong>
                        <?php endif; ?>
                    </p>
                </div>
                <div class="detail-promotions">
                    <span>Khuyến mãi áp dụng</span>
                    <div>
                        <?php if (!$promotionLabels): ?>
                            <span class="promotion-chip promotion-none">Không áp dụng</span>
                        <?php else: ?>
                            <?php foreach ($promotionLabels as $promotionLabel): ?>
                                <span class="promotion-chip"><?= appEscape($promotionLabel) ?></span>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="detail-total order-financial-summary">
                    <div><span>Tổng tiền hàng</span><strong><?= appEscape($formatOrderMoney($grossTotal)) ?></strong></div>
                    <div class="discount"><span>Tiền khuyến mãi</span><strong><?= appEscape($formatOrderMoney($discount)) ?></strong></div>
                    <div class="order-net-total"><span>Thành tiền (sau CTKM)</span><strong><?= appEscape($formatOrderMoney($netTotal)) ?></strong></div>
                </div>
                <?php if ((int) $selectedOrder['trangThai'] === 2): ?>
                    <form class="order-delivery-form" method="post" data-confirm="Lưu ngày giao và hoàn thành hóa đơn?">
                        <input type="hidden" name="csrf_token" value="<?= appEscape($csrfToken) ?>">
                        <input type="hidden" name="operation" value="deliver">
                        <input type="hidden" name="id" value="<?= (int) $selectedOrder['ID_hoaDon'] ?>">
                        <label for="order-delivery-date">Ngày giao</label>
                        <input id="order-delivery-date" name="delivery_date" type="date" min="<?= $orderToday ?>" value="<?= appEscape($selectedOrder['ngayGiao']) ?>" required>
                        <button class="btn" type="submit">Lưu ngày giao &amp; hoàn thành</button>
                        <small>Ngày giao phải từ hôm nay trở đi.</small>
                    </form>
                <?php elseif ((int) $selectedOrder['trangThai'] === 1 && $orderEmployees): ?>
                    <form class="order-delivery-form" method="post" data-confirm="Duyệt hóa đơn?">
                        <input type="hidden" name="csrf_token" value="<?= appEscape($csrfToken) ?>">
                        <input type="hidden" name="operation" value="approve">
                        <input type="hidden" name="id" value="<?= (int) $selectedOrder['ID_hoaDon'] ?>">
                        <label for="order-approve-employee">Nhân viên duyệt</label>
                        <select id="order-approve-employee" name="employee" required>
                            <option value="">Chọn nhân viên</option>
                            <?php foreach ($orderEmployees as $employeeOption): ?>
                                <option value="<?= appEscape($employeeOption['CCCD']) ?>"><?= appEscape($employeeOption['hoTen']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button class="btn" type="submit">Duyệt hóa đơn</button>
                    </form>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </section>
</section>
<?php if ($showOrderCreate): ?>
    <?php require __DIR__ . '/order-create.php'; ?>
<?php endif; ?>
