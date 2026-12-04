<?php
$dashboardMoney = static function ($amount) {
    return number_format((float) $amount, 0, ',', '.') . ' ₫';
};
$profitMargin = $dashboard['revenue'] > 0
    ? ($dashboard['profit'] / $dashboard['revenue']) * 100
    : 0;
$maxChartRevenue = 1;
foreach ($chartPeriods as $period) {
    $maxChartRevenue = max($maxChartRevenue, (float) $period['revenue']);
}
$displayYears = array_reverse($dashboard['invoiceYears']);
$employeeQuarterTotals = [0, 0, 0, 0];
$employeeInvoiceCount = 0;
$employeeRevenue = 0;
foreach ($employeeRows as $employee) {
    $employeeInvoiceCount += $employee['count'];
    $employeeRevenue += $employee['total'];
    foreach ($employee['quarters'] as $index => $amount) {
        $employeeQuarterTotals[$index] += $amount;
    }
}
$customerYearTotals = array_fill_keys($displayYears, 0);
$customerRevenue = 0;
foreach ($customerRows as $customer) {
    $customerRevenue += $customer['total'];
    foreach ($customer['amounts'] as $year => $amount) {
        if (isset($customerYearTotals[$year])) {
            $customerYearTotals[$year] += $amount;
        }
    }
}
$employeeHeading = $employeePeriod === 'quarter'
    ? 'Quý ' . $employeeQuarter . '/' . $employeeYear
    : 'Năm ' . $employeeYear;
?>
<div class="dashboard">
    <div class="stats">
        <div class="stat">
            <span class="stat-icon material-symbols-outlined revenue-icon" aria-hidden="true">trending_up</span>
            <div class="stat-label">TỔNG DOANH THU ĐƠN HÀNG</div>
            <strong><?= $dashboardMoney($dashboard['revenue']) ?></strong>
            <p>Đã hoàn thành <b><?= number_format($dashboard['completedOrders']) ?> đơn</b></p>
        </div>
        <div class="stat">
            <span class="stat-icon material-symbols-outlined cost-icon" aria-hidden="true">receipt_long</span>
            <div class="stat-label">CHI PHÍ NHẬP XƯỞNG</div>
            <strong><?= $dashboardMoney($dashboard['importCost']) ?></strong>
            <p>Phiếu đã hoàn tất <b><?= number_format($dashboard['completedImports']) ?> đợt</b></p>
        </div>
        <div class="stat">
            <span class="stat-icon material-symbols-outlined profit-icon" aria-hidden="true">monitoring</span>
            <div class="stat-label">LỢI NHUẬN RÒNG</div>
            <strong class="<?= $dashboard['profit'] < 0 ? 'negative' : 'positive' ?>"><?= $dashboardMoney($dashboard['profit']) ?></strong>
            <p>Biên lợi nhuận <b><?= number_format($profitMargin, 1, ',', '.') ?>%</b></p>
        </div>
        <div class="stat">
            <span class="stat-icon material-symbols-outlined stock-icon" aria-hidden="true">inventory_2</span>
            <div class="stat-label">TỒN KHO NỘI THẤT</div>
            <strong><?= number_format($dashboard['stock']) ?> sản phẩm</strong>
            <p>Sản phẩm đang sử dụng <b><?= number_format($dashboard['productCount']) ?> mẫu</b></p>
        </div>
        <div class="stat">
            <span class="stat-icon material-symbols-outlined customer-icon" aria-hidden="true">groups</span>
            <div class="stat-label">HỒ SƠ KHÁCH HÀNG</div>
            <strong><?= number_format($dashboard['customerCount']) ?> hồ sơ</strong>
            <p>Tổng hồ sơ khách hàng <b><?= number_format($dashboard['customerCount']) ?> hồ sơ</b></p>
        </div>
    </div>
</div>

<div class="dashboard-grid backend-dashboard-grid">
    <section class="card product-financial-card">
        <div class="card-head">
            <div>
                <h2>Thống kê tiền hóa đơn theo sản phẩm</h2>
                <p>Tổng tiền hàng trong các hóa đơn đã hoàn thành</p>
            </div>
        </div>
        <form class="financial-filters backend-year-filter" method="get" action="index.php">
            <input type="hidden" name="page" value="dashboard">
            <input type="hidden" name="chart_mode" value="<?= appEscape($chartMode) ?>">
            <input type="hidden" name="month_range" value="<?= appEscape($monthRange) ?>">
            <input type="hidden" name="custom_months" value="<?= (int) $customMonths ?>">
            <?php if ($selectedProduct !== null): ?>
                <input type="hidden" name="product_id" value="<?= (int) $selectedProduct ?>">
            <?php endif; ?>
            <label>Năm
                <select name="product_year">
                    <?php foreach (($dashboard['productYears'] ?: $dashboard['years']) as $year): ?>
                        <option value="<?= (int) $year ?>"<?= $dashboard['year'] === (int) $year ? ' selected' : '' ?>><?= (int) $year ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <button class="btn" type="submit">Xem thống kê</button>
        </form>
        <div class="table-wrap">
            <table class="data-table financial-table product-financial-table">
                <thead><tr><th>Sản phẩm</th><th>Tổng doanh thu</th></tr></thead>
                <tbody>
                    <?php if (!$dashboard['products']): ?>
                        <tr><td colspan="2" class="backend-empty">Chưa có dữ liệu hóa đơn theo sản phẩm trong năm này.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($dashboard['products'] as $product): ?>
                        <tr>
                            <td><?= appEscape($product['tenSanPham']) ?></td>
                            <td class="money"><?= $dashboardMoney($product['revenue']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <?php if ($dashboard['products']): ?>
                    <tfoot>
                        <tr>
                            <th>TỔNG CỘNG</th>
                            <th class="money"><?= $dashboardMoney(array_sum(array_column($dashboard['products'], 'revenue'))) ?></th>
                        </tr>
                    </tfoot>
                <?php endif; ?>
            </table>
        </div>
    </section>

    <section class="card">
        <div class="card-head">
            <div>
                <h2 id="revenue-chart-title">Diễn biến doanh thu đơn hàng</h2>
                <p>Đơn vị tính: VNĐ · Doanh thu sản phẩm trong đơn hàng đã hoàn thành</p>
            </div>
        </div>
        <form class="chart-controls backend-chart-controls" method="get" action="index.php">
            <input type="hidden" name="page" value="dashboard">
            <label>Năm
                <select name="product_year">
                    <?php foreach (($dashboard['productYears'] ?: $dashboard['years']) as $year): ?>
                        <option value="<?= (int) $year ?>"<?= $dashboard['year'] === (int) $year ? ' selected' : '' ?>><?= (int) $year ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Kiểu biểu đồ
                <select id="chart-period-mode" name="chart_mode">
                    <option value="quarter"<?= $chartMode === 'quarter' ? ' selected' : '' ?>>Theo quý</option>
                    <option value="month"<?= $chartMode === 'month' ? ' selected' : '' ?>>Theo tháng</option>
                </select>
            </label>
            <label id="chart-month-controls"<?= $chartMode !== 'month' ? ' hidden' : '' ?>>Khoảng tháng
                <select id="chart-month-range" name="month_range">
                    <?php foreach (['3', '6', '9', '12', 'custom'] as $range): ?>
                        <?php $rangeLabel = $range === 'custom' ? 'Tùy chỉnh' : $range . ' tháng gần nhất'; ?>
                        <option value="<?= $range ?>"<?= $monthRange === $range ? ' selected' : '' ?>><?= $rangeLabel ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label id="chart-custom-months-field"<?= $chartMode !== 'month' || $monthRange !== 'custom' ? ' hidden' : '' ?>>Số tháng (1–120)
                <input id="chart-custom-months" name="custom_months" type="number" min="1" max="120" step="1" value="<?= (int) $customMonths ?>">
            </label>
            <label>Sản phẩm
                <select name="product_id">
                    <option value="">Tất cả sản phẩm</option>
                    <?php foreach ($productOptions as $productId => $productName): ?>
                        <option value="<?= (int) $productId ?>"<?= $selectedProduct === (int) $productId ? ' selected' : '' ?>><?= appEscape($productName) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <button class="btn" type="submit">Xem thống kê</button>
        </form>
        <?php if ($chartError !== ''): ?>
            <div class="backend-notice backend-error" role="alert"><?= appEscape($chartError) ?></div>
        <?php endif; ?>
        <div class="chart-summary">
            <span><?= appEscape($chartSummary['label']) ?></span>
            <strong>Doanh thu: <?= $dashboardMoney($chartSummary['revenue']) ?></strong>
            <span>Số đơn: <b><?= number_format($chartSummary['orderCount']) ?> đơn</b></span>
        </div>
        <div class="chart backend-quarter-chart<?= $chartMode === 'month' ? ' backend-month-chart' : '' ?>" role="img" aria-label="Biểu đồ doanh thu theo <?= $chartMode === 'month' ? 'tháng' : 'quý' ?>">
            <?php foreach ($chartPeriods as $period): ?>
                <?php $barHeight = $period['revenue'] > 0 ? max(4, ($period['revenue'] / $maxChartRevenue) * 100) : 0; ?>
                <div class="bar-wrap">
                    <span class="backend-bar-value"><?= $dashboardMoney($period['revenue']) ?></span>
                    <div class="bar" style="height: <?= number_format($barHeight, 2, '.', '') ?>%" title="<?= appEscape($dashboardMoney($period['revenue'])) ?> · <?= (int) $period['orderCount'] ?> đơn"></div>
                    <span class="bar-label"><?= appEscape($period['label']) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
</div>

<section class="card statistics-card">
    <div class="statistics-heading">
        <h2>Sổ sách thống kê chi tiết</h2>
        <p>Các mục thống kê được tách riêng, mỗi mục có bộ lọc và bảng riêng.</p>
    </div>

    <section class="statistics-panel financial-card">
        <div class="card-head">
            <div>
                <h2>Thống kê tiền hóa đơn</h2>
                <p>Tổng thu, tổng chi và lợi nhuận từ các giao dịch đã hoàn thành</p>
            </div>
        </div>
        <form class="financial-filters" method="get" action="index.php">
            <input type="hidden" name="page" value="dashboard">
            <label>Kiểu thống kê
                <select id="financial-period" name="financial_period">
                    <option value="range"<?= $financialPeriod === 'range' ? ' selected' : '' ?>>Từ ngày đến ngày</option>
                    <option value="month"<?= $financialPeriod === 'month' ? ' selected' : '' ?>>Theo tháng</option>
                    <option value="quarter"<?= $financialPeriod === 'quarter' ? ' selected' : '' ?>>Theo quý</option>
                    <option value="year"<?= $financialPeriod === 'year' ? ' selected' : '' ?>>Theo năm</option>
                    <option value="all-years"<?= $financialPeriod === 'all-years' ? ' selected' : '' ?>>Các năm</option>
                </select>
            </label>
            <label class="financial-range" data-financial-field="range"<?= $financialPeriod !== 'range' ? ' hidden' : '' ?>>Từ ngày
                <input type="date" name="financial_from" value="<?= appEscape($financialFrom) ?>">
            </label>
            <label class="financial-range" data-financial-field="range"<?= $financialPeriod !== 'range' ? ' hidden' : '' ?>>Đến ngày
                <input type="date" name="financial_to" value="<?= appEscape($financialTo) ?>">
            </label>
            <label data-financial-field="month"<?= $financialPeriod !== 'month' ? ' hidden' : '' ?>>Tháng
                <input type="month" name="financial_month" value="<?= appEscape($financialMonth) ?>">
            </label>
            <label data-financial-field="quarter year"<?= !in_array($financialPeriod, ['quarter', 'year'], true) ? ' hidden' : '' ?>>Năm
                <select name="financial_year">
                    <?php foreach ($dashboard['years'] as $year): ?>
                        <option value="<?= (int) $year ?>"<?= $financialYear === (int) $year ? ' selected' : '' ?>><?= (int) $year ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label data-financial-field="quarter"<?= $financialPeriod !== 'quarter' ? ' hidden' : '' ?>>Quý
                <select name="financial_quarter">
                    <?php for ($quarter = 1; $quarter <= 4; $quarter++): ?>
                        <option value="<?= $quarter ?>"<?= $financialQuarter === $quarter ? ' selected' : '' ?>>Quý <?= $quarter ?></option>
                    <?php endfor; ?>
                </select>
            </label>
            <button class="btn" type="submit">Xem thống kê</button>
        </form>
        <?php if ($financialError !== ''): ?>
            <div class="backend-notice backend-error" role="alert"><?= appEscape($financialError) ?></div>
        <?php endif; ?>
        <div class="table-wrap">
            <table class="data-table financial-table">
                <thead><tr><th>Thời gian</th><th>Tổng thu</th><th>Tổng chi</th><th>Lợi nhuận</th></tr></thead>
                <tbody>
                    <?php if (!$financialRows): ?>
                        <tr><td colspan="4" class="backend-empty">Chưa có dữ liệu trong khoảng thời gian này.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($financialRows as $row): ?>
                        <tr>
                            <td><b><?= appEscape($row['label']) ?></b></td>
                            <td class="money"><?= $dashboardMoney($row['revenue']) ?></td>
                            <td class="money"><?= $dashboardMoney($row['cost']) ?></td>
                            <td class="money <?= $row['profit'] < 0 ? 'negative' : 'positive' ?>"><?= $dashboardMoney($row['profit']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <?php if ($financialRows): ?>
                    <tfoot>
                        <tr>
                            <th>TỔNG CỘNG</th>
                            <th class="money"><?= $dashboardMoney($financialTotal['revenue']) ?></th>
                            <th class="money"><?= $dashboardMoney($financialTotal['cost']) ?></th>
                            <th class="money <?= $financialTotal['profit'] < 0 ? 'negative' : 'positive' ?>"><?= $dashboardMoney($financialTotal['profit']) ?></th>
                        </tr>
                    </tfoot>
                <?php endif; ?>
            </table>
        </div>
    </section>

    <section class="statistics-panel employee-financial-card">
        <div class="card-head">
            <div>
                <h2>Thống kê tiền hóa đơn theo nhân viên</h2>
                <p><?= appEscape($employeeHeading) ?></p>
            </div>
        </div>
        <form class="financial-filters" method="get" action="index.php">
            <input type="hidden" name="page" value="dashboard">
            <label>Kiểu thống kê
                <select id="employee-period" name="employee_period">
                    <option value="quarter"<?= $employeePeriod === 'quarter' ? ' selected' : '' ?>>Theo quý</option>
                    <option value="year"<?= $employeePeriod === 'year' ? ' selected' : '' ?>>Theo năm</option>
                </select>
            </label>
            <label>Năm
                <select name="employee_year">
                    <?php foreach ($dashboard['years'] as $year): ?>
                        <option value="<?= (int) $year ?>"<?= $employeeYear === (int) $year ? ' selected' : '' ?>><?= (int) $year ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="employee-quarter" data-employee-quarter<?= $employeePeriod !== 'quarter' ? ' hidden' : '' ?>>Quý
                <select name="employee_quarter">
                    <?php for ($quarter = 1; $quarter <= 4; $quarter++): ?>
                        <option value="<?= $quarter ?>"<?= $employeeQuarter === $quarter ? ' selected' : '' ?>>Quý <?= $quarter ?></option>
                    <?php endfor; ?>
                </select>
            </label>
            <button class="btn" type="submit">Xem thống kê</button>
        </form>
        <div class="table-wrap">
            <table class="data-table financial-table">
                <?php if ($employeePeriod === 'year'): ?>
                    <thead><tr><th>Nhân viên</th><th>Quý 1</th><th>Quý 2</th><th>Quý 3</th><th>Quý 4</th><th>Tổng cộng</th></tr></thead>
                    <tbody>
                        <?php if (!$employeeRows): ?><tr><td colspan="6" class="backend-empty">Chưa có hóa đơn hoàn thành trong năm này.</td></tr><?php endif; ?>
                        <?php foreach ($employeeRows as $employee): ?>
                            <tr>
                                <td><b><?= appEscape($employee['name']) ?></b></td>
                                <?php foreach ($employee['quarters'] as $amount): ?><td class="money"><?= $dashboardMoney($amount) ?></td><?php endforeach; ?>
                                <td class="money"><b><?= $dashboardMoney($employee['total']) ?></b></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <?php if ($employeeRows): ?>
                        <tfoot><tr><th>TỔNG CỘNG</th><?php foreach ($employeeQuarterTotals as $amount): ?><th class="money"><?= $dashboardMoney($amount) ?></th><?php endforeach; ?><th class="money"><?= $dashboardMoney($employeeRevenue) ?></th></tr></tfoot>
                    <?php endif; ?>
                <?php else: ?>
                    <thead><tr><th>Nhân viên</th><th>Số hóa đơn</th><th>Tổng tiền hóa đơn</th></tr></thead>
                    <tbody>
                        <?php if (!$employeeRows): ?><tr><td colspan="3" class="backend-empty">Chưa có hóa đơn hoàn thành trong kỳ này.</td></tr><?php endif; ?>
                        <?php foreach ($employeeRows as $employee): ?>
                            <tr><td><b><?= appEscape($employee['name']) ?></b></td><td><?= number_format($employee['count']) ?></td><td class="money"><?= $dashboardMoney($employee['total']) ?></td></tr>
                        <?php endforeach; ?>
                    </tbody>
                    <?php if ($employeeRows): ?><tfoot><tr><th>TỔNG CỘNG</th><th><?= number_format($employeeInvoiceCount) ?></th><th class="money"><?= $dashboardMoney($employeeRevenue) ?></th></tr></tfoot><?php endif; ?>
                <?php endif; ?>
            </table>
        </div>
    </section>

    <section class="statistics-panel customer-financial-card">
        <div class="card-head">
            <div>
                <h2>Thống kê tiền hóa đơn theo khách hàng</h2>
                <p>Hóa đơn đã hoàn thành qua tất cả các năm</p>
            </div>
        </div>
        <div class="table-wrap">
            <table class="data-table financial-table">
                <thead><tr><th>Khách hàng</th><?php foreach ($displayYears as $year): ?><th><?= (int) $year ?></th><?php endforeach; ?><th>Tổng cộng</th></tr></thead>
                <tbody>
                    <?php if (!$customerRows): ?><tr><td colspan="<?= count($displayYears) + 2 ?>" class="backend-empty">Chưa có hóa đơn hoàn thành.</td></tr><?php endif; ?>
                    <?php foreach ($customerRows as $customer): ?>
                        <tr>
                            <td><b><?= appEscape($customer['name']) ?></b></td>
                            <?php foreach ($displayYears as $year): ?><td class="money"><?= $dashboardMoney($customer['amounts'][$year] ?? 0) ?></td><?php endforeach; ?>
                            <td class="money"><b><?= $dashboardMoney($customer['total']) ?></b></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <?php if ($customerRows): ?>
                    <tfoot><tr><th>TỔNG CỘNG</th><?php foreach ($displayYears as $year): ?><th class="money"><?= $dashboardMoney($customerYearTotals[$year]) ?></th><?php endforeach; ?><th class="money"><?= $dashboardMoney($customerRevenue) ?></th></tr></tfoot>
                <?php endif; ?>
            </table>
        </div>
    </section>
</section>
