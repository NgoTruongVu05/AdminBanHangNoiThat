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
$customerPeriod = $customerPeriod ?? 'year';
$customerYears = $customerYears ?? [(int) date('Y')];
$customerYear = $customerYear ?? $customerYears[0];
$customerRows = $customerRows ?? [];
$dashboardFilters = [];
foreach ([
    'top_limit', 'product_year', 'year',
    'financial_period', 'financial_from', 'financial_to', 'financial_month',
    'financial_year', 'financial_quarter', 'employee_period', 'employee_year',
    'employee_quarter', 'customer_period', 'customer_year', 'customer_page',
] as $name) {
    $value = $_GET[$name] ?? null;
    if (is_scalar($value)) {
        $dashboardFilters[$name] = $value;
    }
}
$preserveDashboardFilters = static function (array $excluded) use ($dashboardFilters) {
    foreach ($dashboardFilters as $name => $value) {
        if (in_array($name, $excluded, true)) {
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
$quarterlyTopProducts = [];
$maxQuarterlyProductRevenue = 0;
for ($quarter = 1; $quarter <= 4; $quarter++) {
    $quarterProducts = array_values(array_filter($dashboard['products'], static function ($product) use ($quarter) {
        return (float) $product['quarter' . $quarter] > 0;
    }));
    usort($quarterProducts, static function ($left, $right) use ($quarter) {
        $revenueOrder = (float) $right['quarter' . $quarter] <=> (float) $left['quarter' . $quarter];
        return $revenueOrder !== 0
            ? $revenueOrder
            : strcmp((string) $left['tenSanPham'], (string) $right['tenSanPham']);
    });
    $quarterlyTopProducts[$quarter] = array_slice($quarterProducts, 0, 5);
    foreach ($quarterlyTopProducts[$quarter] as $product) {
        $maxQuarterlyProductRevenue = max(
            $maxQuarterlyProductRevenue,
            (float) $product['quarter' . $quarter]
        );
    }
}
$employeeInvoiceCount = 0;
=======
$quarterlyTopProducts = [];
$maxQuarterlyProductRevenue = 0;
for ($quarter = 1; $quarter <= 4; $quarter++) {
    $quarterProducts = array_values(array_filter($dashboard['products'], static function ($product) use ($quarter) {
        return (float) $product['quarter' . $quarter] > 0;
    }));
    usort($quarterProducts, static function ($left, $right) use ($quarter) {
        $revenueOrder = (float) $right['quarter' . $quarter] <=> (float) $left['quarter' . $quarter];
        return $revenueOrder !== 0
            ? $revenueOrder
            : strcmp((string) $left['tenSanPham'], (string) $right['tenSanPham']);
    });
    $quarterlyTopProducts[$quarter] = array_slice($quarterProducts, 0, 5);
    foreach ($quarterlyTopProducts[$quarter] as $product) {
        $maxQuarterlyProductRevenue = max(
            $maxQuarterlyProductRevenue,
            (float) $product['quarter' . $quarter]
        );
    }
}
>>>>>>> Stashed changes
$employeeRevenue = 0;
$employeeQuarterTotals = [1 => 0, 2 => 0, 3 => 0, 4 => 0];
foreach ($employeeRows as $employee) {
    $employeeRevenue += $employee['total'];
    if ($employeePeriod === 'year') {
        for ($quarter = 1; $quarter <= 4; $quarter++) {
            $employeeQuarterTotals[$quarter] += (float) $employee['quarter' . $quarter];
        }
    }
}
$customerColumns = [];
if ($customerPeriod === 'quarter') {
    foreach (range(1, 4) as $quarter) {
        $customerColumns[$quarter] = 'Quý ' . $quarter;
    }
} else {
    foreach (array_reverse($dashboard['invoiceYears']) as $year) {
        $customerColumns[$year] = (string) $year;
    }
}
$customerPeriodTotals = array_fill_keys(array_keys($customerColumns), 0);
$customerRevenue = 0;
foreach ($customerRows as $customer) {
    $customerRevenue += $customer['total'];
    foreach ($customerColumns as $periodKey => $label) {
        $customerPeriodTotals[$periodKey] += $customer['amounts'][$periodKey] ?? 0;
    }
}
$customersPerPage = 10;
$customerCount = count($customerRows);
$customerPageCount = max(1, (int) ceil($customerCount / $customersPerPage));
$requestedCustomerPage = filter_var($_GET['customer_page'] ?? 1, FILTER_VALIDATE_INT);
$customerPage = min($customerPageCount, max(1, (int) $requestedCustomerPage));
$customerPageStart = ($customerPage - 1) * $customersPerPage;
$customerPageEnd = min($customerCount, $customerPageStart + $customersPerPage);
$customerVisibleRows = max(1, $customerPageEnd - $customerPageStart);
$customerPageUrl = static function (int $page) use ($dashboardFilters) {
    return 'index.php?' . http_build_query(array_merge(
        $dashboardFilters,
        ['page' => 'dashboard', 'customer_page' => $page]
    )) . '#customer-financial-report';
};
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

<section class="card product-revenue-report">
    <div class="product-report-heading">
        <div>
            <h2>Doanh thu sản phẩm theo năm</h2>
            <p>Top sản phẩm theo doanh thu hóa đơn hoàn thành · Năm <?= (int) $dashboard['year'] ?></p>
        </div>
        <form class="financial-filters product-report-filters" method="get" action="index.php">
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
    <div class="product-report-grid">
        <section class="product-report-table">
            <div class="card-head">
                <div>
                    <h3>Top <?= (int) $dashboard['topLimit'] ?> sản phẩm theo doanh thu</h3>
                    <p>Xếp hạng theo tổng tiền hàng · Đơn vị: VND</p>
                </div>
            </div>
            <div class="table-wrap">
                <table class="data-table financial-table product-revenue-table">
                    <thead><tr><th>Sản phẩm</th><th>Quý 1</th><th>Quý 2</th><th>Quý 3</th><th>Quý 4</th><th>Tổng cộng</th></tr></thead>
                    <tbody>
                        <?php if (!$dashboard['topProducts']): ?>
                            <tr><td colspan="6" class="backend-empty">Chưa có dữ liệu hóa đơn theo sản phẩm trong năm này.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($dashboard['topProducts'] as $product): ?>
                            <tr>
                                <td><b><?= appEscape($product['tenSanPham']) ?></b></td>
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
            <p class="product-report-note">Doanh thu sản phẩm là tổng thành tiền trên chi tiết hóa đơn; chưa phân bổ khuyến mãi cấp hóa đơn theo từng sản phẩm.</p>
        </section>
        <section class="product-report-chart">
            <div class="card-head">
                <div>
                    <h3>Doanh thu theo quý</h3>
                    <p>Tối đa 5 sản phẩm dẫn đầu mỗi quý · Đơn vị: VND</p>
                </div>
            </div>
            <div class="product-quarter-chart">
                <?php for ($quarter = 1; $quarter <= 4; $quarter++): ?>
                    <div class="product-quarter">
                        <div class="product-quarter-bars" aria-label="Doanh thu sản phẩm quý <?= $quarter ?>">
                            <?php foreach ($quarterlyTopProducts[$quarter] as $product): ?>
                                <?php $barRevenue = (float) $product['quarter' . $quarter]; ?>
                                <div
                                    class="product-quarter-bar"
                                    role="img"
                                    aria-label="<?= appEscape($product['tenSanPham'] . ': ' . $dashboardMoney($barRevenue)) ?>"
                                    title="<?= appEscape($product['tenSanPham'] . ': ' . $dashboardMoney($barRevenue)) ?>"
                                    style="--bar-height: <?= $maxQuarterlyProductRevenue > 0 ? max(2, ($barRevenue / $maxQuarterlyProductRevenue) * 100) : 0 ?>%"
                                ></div>
                            <?php endforeach; ?>
                        </div>
                        <strong class="product-quarter-label">Quý <?= $quarter ?></strong>
                        <ul class="product-quarter-legend">
                            <?php foreach ($quarterlyTopProducts[$quarter] as $product): ?>
                                <li title="<?= appEscape($product['tenSanPham']) ?>">
                                    <span class="product-legend-swatch" aria-hidden="true"></span>
                                    <span><?= appEscape($product['tenSanPham']) ?></span>
                                </li>
                            <?php endforeach; ?>
                            <?php if (!$quarterlyTopProducts[$quarter]): ?>
                                <li class="product-quarter-empty">Chưa có doanh thu</li>
                            <?php endif; ?>
                        </ul>
                    </div>
                <?php endfor; ?>
            </div>
        </section>
    </div>
</section>

<section class="card statistics-card">
    <div class="statistics-heading">
        <div>
            <h2>Sổ sách thống kê chi tiết</h2>
            <p>Các mục thống kê được tách riêng, mỗi mục có bộ lọc và bảng riêng.</p>
        </div>
    </div>
    <div class="dashboard-print-meta">
        <strong>BÁO CÁO &amp; THỐNG KÊ WOODCRAFT</strong>
        <span>Ngày xuất: <?= date('d/m/Y H:i') ?></span>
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
        <form class="financial-filters" id="employee-financial-filters" method="get" action="index.php">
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
                    <thead><tr><th>Nhân viên</th><th>Quý 1</th><th>Quý 2</th><th>Quý 3</th><th>Quý 4</th><th>Tổng tiền</th></tr></thead>
                    <tbody>
                        <?php if (!$employeeRows): ?><tr><td colspan="6" class="backend-empty">Chưa có hóa đơn hoàn thành trong năm này.</td></tr><?php endif; ?>
                        <?php foreach ($employeeRows as $employee): ?>
                            <tr>
                                <td><b><?= appEscape($employee['name']) ?></b></td>
                                <?php for ($quarter = 1; $quarter <= 4; $quarter++): ?>
                                    <td class="money"><?= $dashboardMoney($employee['quarter' . $quarter]) ?></td>
                                <?php endfor; ?>
                                <td class="money"><b><?= $dashboardMoney($employee['total']) ?></b></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <?php if ($employeeRows): ?>
                        <tfoot><tr><th>TỔNG CỘNG</th>
                            <?php for ($quarter = 1; $quarter <= 4; $quarter++): ?>
                                <th class="money"><?= $dashboardMoney($employeeQuarterTotals[$quarter]) ?></th>
                            <?php endfor; ?>
                            <th class="money"><?= $dashboardMoney($employeeRevenue) ?></th>
                        </tr></tfoot>
                    <?php endif; ?>
                <?php else: ?>
                    <thead><tr><th>Nhân viên</th><th>Tổng tiền hóa đơn</th></tr></thead>
                    <tbody>
                        <?php if (!$employeeRows): ?><tr><td colspan="2" class="backend-empty">Chưa có hóa đơn hoàn thành trong kỳ này.</td></tr><?php endif; ?>
                        <?php foreach ($employeeRows as $employee): ?>
                            <tr><td><b><?= appEscape($employee['name']) ?></b></td><td class="money"><?= $dashboardMoney($employee['total']) ?></td></tr>
                        <?php endforeach; ?>
                    </tbody>
                    <?php if ($employeeRows): ?><tfoot><tr><th>TỔNG CỘNG</th><th class="money"><?= $dashboardMoney($employeeRevenue) ?></th></tr></tfoot><?php endif; ?>
                <?php endif; ?>
            </table>
        </div>
    </section>

    <section class="statistics-panel customer-financial-card" id="customer-financial-report">
        <div class="card-head">
            <div>
                <h2>Thống kê tiền hóa đơn theo khách hàng</h2>
                <p><?= $customerPeriod === 'quarter'
                    ? 'Hóa đơn đã hoàn thành trong năm ' . (int) $customerYear
                    : 'Hóa đơn đã hoàn thành qua tất cả các năm' ?></p>
            </div>
        </div>
        <form class="financial-filters" method="get" action="index.php">
            <input type="hidden" name="page" value="dashboard">
            <?php $preserveDashboardFilters(['customer_period', 'customer_year', 'customer_page']); ?>
            <label>Kiểu thống kê
                <select name="customer_period">
                    <option value="year"<?= $customerPeriod === 'year' ? ' selected' : '' ?>>Theo năm</option>
                    <option value="quarter"<?= $customerPeriod === 'quarter' ? ' selected' : '' ?>>Theo quý</option>
                </select>
            </label>
            <?php if ($customerPeriod === 'quarter'): ?>
                <label>Năm
                    <select name="customer_year">
                        <?php foreach ($customerYears as $year): ?>
                            <option value="<?= (int) $year ?>"<?= $customerYear === (int) $year ? ' selected' : '' ?>><?= (int) $year ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            <?php else: ?>
                <input type="hidden" name="customer_year" value="<?= (int) $customerYear ?>">
            <?php endif; ?>
            <noscript><button type="submit" class="btn">Áp dụng</button></noscript>
        </form>
        <div class="table-wrap">
            <table class="data-table financial-table">
                <thead>
                    <tr>
                        <th>Khách hàng</th>
                        <?php foreach ($customerColumns as $label): ?>
                            <th><?= appEscape($label) ?></th>
                        <?php endforeach; ?>
                        <th>Tổng cộng</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$customerRows): ?>
                        <tr><td colspan="<?= count($customerColumns) + 2 ?>" class="backend-empty">Chưa có hóa đơn hoàn thành<?= $customerPeriod === 'quarter' ? ' trong năm này' : '' ?>.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($customerRows as $index => $customer): ?>
                        <tr<?= $index < $customerPageStart || $index >= $customerPageEnd ? ' class="customer-print-row"' : '' ?>>
                            <td><b><?= appEscape($customer['name']) ?></b></td>
                            <?php foreach ($customerColumns as $periodKey => $label): ?>
                                <td class="money"><?= $dashboardMoney($customer['amounts'][$periodKey] ?? 0) ?></td>
                            <?php endforeach; ?>
                            <td class="money"><b><?= $dashboardMoney($customer['total']) ?></b></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php for ($row = $customerVisibleRows; $row < $customersPerPage; $row++): ?>
                        <tr class="customer-placeholder-row" aria-hidden="true">
                            <td colspan="<?= count($customerColumns) + 2 ?>"></td>
                        </tr>
                    <?php endfor; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th>TỔNG CỘNG</th>
                        <?php foreach ($customerPeriodTotals as $amount): ?>
                            <th class="money"><?= $dashboardMoney($amount) ?></th>
                        <?php endforeach; ?>
                        <th class="money"><?= $dashboardMoney($customerRevenue) ?></th>
                    </tr>
                </tfoot>
            </table>
        </div>
        <?php if ($customerPageCount > 1): ?>
            <nav class="customer-pagination" aria-label="Phân trang thống kê khách hàng">
                <?php if ($customerPage > 1): ?>
                    <a class="btn alt" href="<?= appEscape($customerPageUrl($customerPage - 1)) ?>">Trang trước</a>
                <?php else: ?>
                    <button class="btn alt" type="button" disabled>Trang trước</button>
                <?php endif; ?>
                <span>Trang <?= $customerPage ?> / <?= $customerPageCount ?></span>
                <?php if ($customerPage < $customerPageCount): ?>
                    <a class="btn alt" href="<?= appEscape($customerPageUrl($customerPage + 1)) ?>">Trang sau</a>
                <?php else: ?>
                    <button class="btn alt" type="button" disabled>Trang sau</button>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    </section>
</section>
