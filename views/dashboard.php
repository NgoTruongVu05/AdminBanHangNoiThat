<?php
$dashboard = $dashboard ?? [
    'revenue' => 0,
    'profit' => 0,
    'invoiceYears' => [],
    'importCost' => 0,
    'completedOrders' => 0,
    'completedImports' => 0,
    'stock' => 0,
    'productCount' => 0,
    'customerCount' => 0,
    'productYears' => [],
    'years' => [(int) date('Y')],
    'year' => (int) date('Y'),
    'products' => [],
    'topProducts' => [],
    'topLimit' => 5,
];
$financialPeriod = $financialPeriod ?? 'range';
$financialFrom = $financialFrom ?? date('Y-m-d');
$financialTo = $financialTo ?? date('Y-m-d');
$financialMonth = $financialMonth ?? date('Y-m');
$financialYear = isset($financialYear) ? (int) $financialYear : (int) date('Y');
$financialQuarter = isset($financialQuarter) ? (int) $financialQuarter : 1;
$financialRows = $financialRows ?? [];
$financialTotal = $financialTotal ?? ['revenue' => 0, 'cost' => 0, 'profit' => 0];
$financialError = $financialError ?? '';
$employeePeriod = $employeePeriod ?? 'quarter';
$employeeYear = isset($employeeYear) ? (int) $employeeYear : (int) date('Y');
$employeeQuarter = isset($employeeQuarter) ? (int) $employeeQuarter : 1;
$employeeRows = $employeeRows ?? [];
$customerRows = $customerRows ?? [];
$preserveDashboardFilters = static function (array $excluded) {
    $filterNames = [
        'product_year', 'top_limit', 'revenue_quarter', 'product_id',
        'financial_period', 'financial_from', 'financial_to', 'financial_month',
        'financial_year', 'financial_quarter', 'employee_period', 'employee_year',
        'employee_quarter',
    ];
    foreach ($filterNames as $name) {
        $value = $_GET[$name] ?? null;
        if (in_array($name, $excluded, true) || !is_scalar($value)) {
            continue;
        }
        echo '<input type="hidden" name="' . appEscape($name) . '" value="' . appEscape((string) $value) . '">';
    }
};
$dashboardMoney = static function ($amount) {
    return number_format((float) $amount, 0, ',', '.') . ' ₫';
};
$profitMargin = $dashboard['revenue'] > 0
    ? ($dashboard['profit'] / $dashboard['revenue']) * 100
    : 0;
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
$quarterChartProducts = [];
$quarterChartMaximum = 0;
for ($quarter = 1; $quarter <= 4; $quarter++) {
    $quarterProducts = array_values(array_filter($dashboard['products'], static function ($product) use ($quarter) {
        return (float) $product['quarter' . $quarter] > 0;
    }));
    usort($quarterProducts, static function ($left, $right) use ($quarter) {
        $revenueOrder = (float) $right['quarter' . $quarter] <=> (float) $left['quarter' . $quarter];
        return $revenueOrder !== 0 ? $revenueOrder : strcmp($left['tenSanPham'], $right['tenSanPham']);
    });
    $quarterChartProducts[$quarter] = array_slice($quarterProducts, 0, 5);
    foreach ($quarterChartProducts[$quarter] as $product) {
        $quarterChartMaximum = max($quarterChartMaximum, (float) $product['quarter' . $quarter]);
    }
}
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

<section class="card statistics-card product-revenue-card">
    <div class="statistics-heading">
        <div>
            <h2>Doanh thu sản phẩm theo quý</h2>
            <p>Top sản phẩm theo doanh thu năm <?= (int) $dashboard['year'] ?> · Hóa đơn đã hoàn thành</p>
        </div>
        <form class="financial-filters product-revenue-filters" method="get" action="index.php">
            <input type="hidden" name="page" value="dashboard">
            <?php $preserveDashboardFilters(['product_year', 'top_limit']); ?>
            <label>Năm
                <select name="product_year">
                    <?php foreach (($dashboard['productYears'] ?: $dashboard['years']) as $year): ?>
                        <option value="<?= (int) $year ?>"<?= $dashboard['year'] === (int) $year ? ' selected' : '' ?>><?= (int) $year ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Hiển thị
                <select name="top_limit">
                    <option value="5"<?= $dashboard['topLimit'] === 5 ? ' selected' : '' ?>>Top 5</option>
                    <option value="10"<?= $dashboard['topLimit'] === 10 ? ' selected' : '' ?>>Top 10</option>
                </select>
            </label>
        </form>
        <button class="btn dashboard-pdf-export" id="dashboard-pdf-export" type="button" title="Mở hộp thoại in, sau đó chọn Lưu dưới dạng PDF">
            <span class="material-symbols-outlined" aria-hidden="true">picture_as_pdf</span>
            <span>Xuất PDF</span>
        </button>
    </div>
    <div class="dashboard-print-meta">
        <strong>BÁO CÁO &amp; THỐNG KÊ WOODCRAFT</strong>
        <span>Ngày xuất: <?= date('d/m/Y H:i') ?></span>
    </div>
    <div class="product-revenue-layout">
        <section class="product-revenue-table-panel">
            <h3>Top <?= (int) $dashboard['topLimit'] ?> sản phẩm theo doanh thu</h3>
            <p class="product-revenue-caption">Doanh thu theo quý · Đơn vị: VND</p>
            <div class="table-wrap">
                <table class="data-table financial-table product-revenue-table">
                    <thead><tr><th>Sản phẩm</th><th>Quý 1</th><th>Quý 2</th><th>Quý 3</th><th>Quý 4</th><th>Tổng cộng</th></tr></thead>
                    <tbody>
                        <?php if (!$dashboard['topProducts']): ?>
                            <tr><td colspan="6" class="backend-empty">Chưa có doanh thu sản phẩm trong năm này.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($dashboard['topProducts'] as $product): ?>
                            <tr>
                                <td><?= appEscape($product['tenSanPham']) ?></td>
                                <?php for ($quarter = 1; $quarter <= 4; $quarter++): ?>
                                    <td class="money"><?= $dashboardMoney($product['quarter' . $quarter]) ?></td>
                                <?php endfor; ?>
                                <td class="money"><b><?= $dashboardMoney($product['revenue']) ?></b></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <?php if ($dashboard['topProducts']): ?>
                        <tfoot>
                            <tr>
                                <th>Tổng top <?= (int) $dashboard['topLimit'] ?></th>
                                <?php for ($quarter = 1; $quarter <= 4; $quarter++): ?>
                                    <th class="money"><?= $dashboardMoney(array_sum(array_column($dashboard['topProducts'], 'quarter' . $quarter))) ?></th>
                                <?php endfor; ?>
                                <th class="money"><?= $dashboardMoney(array_sum(array_column($dashboard['topProducts'], 'revenue'))) ?></th>
                            </tr>
                        </tfoot>
                    <?php endif; ?>
                </table>
            </div>
        </section>
        <section class="product-revenue-chart-panel">
            <h3>Top 5 sản phẩm theo từng quý</h3>
            <p class="product-revenue-caption">Mỗi quý hiển thị tối đa 5 sản phẩm · Đơn vị: VND</p>
            <div class="product-quarter-chart">
                <?php for ($quarter = 1; $quarter <= 4; $quarter++): ?>
                    <div class="product-quarter-group">
                        <div class="product-quarter-bars" role="group" aria-label="Doanh thu sản phẩm quý <?= $quarter ?>">
                            <?php foreach ($quarterChartProducts[$quarter] as $product): ?>
                                <?php
                                $quarterRevenue = (float) $product['quarter' . $quarter];
                                $barHeight = $quarterChartMaximum > 0 ? ($quarterRevenue / $quarterChartMaximum) * 100 : 0;
                                ?>
                                <span
                                    class="product-quarter-bar"
                                    role="img"
                                    style="--bar-height: <?= number_format($barHeight, 2, '.', '') ?>%"
                                    title="<?= appEscape($product['tenSanPham'] . ': ' . $dashboardMoney($quarterRevenue)) ?>"
                                    aria-label="<?= appEscape($product['tenSanPham'] . ': ' . $dashboardMoney($quarterRevenue)) ?>"
                                ></span>
                            <?php endforeach; ?>
                        </div>
                        <strong class="product-quarter-label">Quý <?= $quarter ?></strong>
                        <ul class="product-quarter-legend">
                            <?php if (!$quarterChartProducts[$quarter]): ?>
                                <li class="product-quarter-legend-empty">Chưa có doanh thu</li>
                            <?php endif; ?>
                            <?php foreach ($quarterChartProducts[$quarter] as $product): ?>
                                <li title="<?= appEscape($product['tenSanPham'] . ': ' . $dashboardMoney($product['quarter' . $quarter])) ?>">
                                    <?= appEscape($product['tenSanPham']) ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endfor; ?>
            </div>
        </section>
    </div>
</section>

<div class="dashboard-grid backend-dashboard-grid">
    <section class="card">
        <div class="card-head">
            <div>
                <h2>Kết quả truy vấn doanh thu theo tháng trong quý</h2>
                <p>Đơn vị tính: VNĐ · Chỉ tính hóa đơn đã hoàn thành</p>
            </div>
        </div>
        <form class="financial-filters backend-year-filter" method="get" action="index.php">
            <input type="hidden" name="page" value="dashboard">
            <?php $preserveDashboardFilters(['product_year', 'revenue_quarter', 'product_id']); ?>
            <label>Năm
                <select name="product_year">
                    <?php foreach (($dashboard['productYears'] ?: $dashboard['years']) as $year): ?>
                        <option value="<?= (int) $year ?>"<?= $dashboard['year'] === (int) $year ? ' selected' : '' ?>><?= (int) $year ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Quý xem chi tiết
                <select name="revenue_quarter">
                    <?php for ($quarter = 1; $quarter <= 4; $quarter++): ?>
                        <option value="<?= $quarter ?>"<?= $revenueQuarter === $quarter ? ' selected' : '' ?>>Quý <?= $quarter ?></option>
                    <?php endfor; ?>
                </select>
            </label>
            <label>Sản phẩm
                <select name="product_id">
                    <option value="">Tất cả sản phẩm</option>
                    <?php foreach ($productOptions as $productId => $productName): ?>
                        <option value="<?= (int) $productId ?>"<?= $selectedProduct === (int) $productId ? ' selected' : '' ?>><?= appEscape($productName) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        </form>
        <?php
        $quarterRevenueTotal = array_sum(array_column($quarterMonthlyRows, 'revenue'));
        $quarterOrderTotal = array_sum(array_column($quarterMonthlyRows, 'orderCount'));
        ?>
        <h3>Doanh thu theo tháng - Quý <?= $revenueQuarter ?>/<?= (int) $dashboard['year'] ?></h3>
        <div class="table-wrap">
            <table class="data-table financial-table">
                <thead>
                    <tr><th>Tháng</th><th>Số đơn</th><th class="money">Doanh thu</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($quarterMonthlyRows as $row): ?>
                        <tr>
                            <td><?= appEscape($row['label']) ?></td>
                            <td><?= number_format($row['orderCount']) ?></td>
                            <td class="money"><?= $dashboardMoney($row['revenue']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th>Tổng quý</th>
                        <th><?= number_format($quarterOrderTotal) ?></th>
                        <th class="money"><?= $dashboardMoney($quarterRevenueTotal) ?></th>
                    </tr>
                </tfoot>
            </table>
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
            <?php $preserveDashboardFilters(['financial_period', 'financial_from', 'financial_to', 'financial_month', 'financial_year', 'financial_quarter']); ?>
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
            <?php $preserveDashboardFilters(['employee_period', 'employee_year', 'employee_quarter']); ?>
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
