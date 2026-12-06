<?php

require_once __DIR__ . '/ControllerHelpers.php';
require_once __DIR__ . '/../models/DashboardModel.php';

function dashboardValidDate($value)
{
    if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
        return false;
    }

    $date = DateTime::createFromFormat('!Y-m-d', $value);
    return $date && $date->format('Y-m-d') === $value ? $value : false;
}

function dashboardRangeTotals($orders, $imports, $from, $to)
{
    $revenue = 0;
    foreach ($orders as $order) {
        if ($order['ngayDat'] >= $from && $order['ngayDat'] <= $to) {
            $revenue += (float) $order['tongTien'];
        }
    }

    $cost = 0;
    foreach ($imports as $import) {
        if ($import['ngayNhap'] >= $from && $import['ngayNhap'] <= $to) {
            $cost += (float) $import['amount'];
        }
    }

    return ['revenue' => $revenue, 'cost' => $cost, 'profit' => $revenue - $cost];
}

function loadDashboardPage(PDO $pdo)
{
    $requestedYear = filter_var($_GET['product_year'] ?? $_GET['year'] ?? date('Y'), FILTER_VALIDATE_INT);
    if ($requestedYear === false || $requestedYear < 1900 || $requestedYear > 2200) {
        $requestedYear = (int) date('Y');
    }

    $topLimit = filter_var($_GET['top_limit'] ?? 5, FILTER_VALIDATE_INT);
    if (!in_array($topLimit, [5, 10], true)) {
        $topLimit = 5;
    }
    $topMetric = $_GET['top_metric'] ?? 'quantity';
    if (!in_array($topMetric, ['quantity', 'revenue'], true)) {
        $topMetric = 'quantity';
    }
    $topChoice = $_GET['top_months'] ?? '3';
    if (!is_scalar($topChoice) || !in_array((string) $topChoice, ['3', '6', '9', '12', 'custom'], true)) {
        $topChoice = '3';
    }
    $topCustomInput = $_GET['top_custom_months'] ?? '';
    $topCustomInput = is_scalar($topCustomInput) ? trim((string) $topCustomInput) : '';
    $topCustomMonths = filter_var($topCustomInput, FILTER_VALIDATE_INT);
    $topFilterError = '';
    if ($topChoice === 'custom') {
        if ($topCustomInput === '') {
            $topCustomMonths = 3;
        } elseif ($topCustomMonths === false || $topCustomMonths < 1 || $topCustomMonths > 120) {
            $topFilterError = 'Số tháng tùy chỉnh phải từ 1 đến 120. Tạm hiển thị 3 tháng.';
            $topCustomMonths = 3;
            $topCustomInput = '';
        }
        $topMonths = (int) $topCustomMonths;
    } else {
        $topMonths = (int) $topChoice;
    }
    $topFrom = (new DateTimeImmutable('first day of this month'))
        ->modify('-' . ($topMonths - 1) . ' months')
        ->format('Y-m-d');
    $topTo = (new DateTimeImmutable('today'))->format('Y-m-d');

    $dashboardModel = new DashboardModel($pdo);
    try {
        $dashboard = $dashboardModel->getReport((int) $requestedYear, $topLimit, $topMetric, $topFrom, $topTo);
    } catch (PDOException $exception) {
        error_log('Dashboard report failed: ' . $exception->getMessage());
        throw $exception;
    }
    $dashboard['topMonths'] = $topMonths;
    $dashboard['topChoice'] = (string) $topChoice;
    $dashboard['topCustomInput'] = $topCustomInput;
    $dashboard['topFrom'] = $topFrom;
    $dashboard['topTo'] = $topTo;
    $dashboard['topFilterError'] = $topFilterError;

    $availableYears = $dashboard['years'];
    $latestYear = $availableYears[0] ?? (int) date('Y');
    $transactionDates = [];
    foreach ($dashboard['financialOrders'] as $order) {
        $transactionDates[] = $order['ngayDat'];
    }
    foreach ($dashboard['financialImports'] as $import) {
        $transactionDates[] = $import['ngayNhap'];
    }
    sort($transactionDates);
    $latestDate = $transactionDates ? end($transactionDates) : date('Y-m-d');
    $defaultTo = date('Y') >= $latestYear ? date('Y-m-d') : $latestDate;
    $defaultFrom = sprintf('%04d-01-01', $latestYear);

    $financialPeriod = $_GET['financial_period'] ?? 'range';
    if (!in_array($financialPeriod, ['range', 'month', 'quarter', 'year', 'all-years'], true)) {
        $financialPeriod = 'range';
    }
    $financialFrom = dashboardValidDate($_GET['financial_from'] ?? '') ?: $defaultFrom;
    $financialTo = dashboardValidDate($_GET['financial_to'] ?? '') ?: $defaultTo;
    $financialMonth = $_GET['financial_month'] ?? substr($latestDate, 0, 7);
    if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $financialMonth)) {
        $financialMonth = substr($latestDate, 0, 7);
    }
    $financialYear = filter_var($_GET['financial_year'] ?? $latestYear, FILTER_VALIDATE_INT);
    if ($financialYear === false || !in_array((int) $financialYear, $availableYears, true)) {
        $financialYear = $latestYear;
    }
    $financialQuarter = filter_var($_GET['financial_quarter'] ?? 1, FILTER_VALIDATE_INT);
    if ($financialQuarter === false || $financialQuarter < 1 || $financialQuarter > 4) {
        $financialQuarter = 1;
    }

    $financialRows = [];
    $financialError = '';
    $makePeriodRow = static function ($label, $from, $to) use ($dashboard) {
        return array_merge(
            ['label' => $label],
            dashboardRangeTotals($dashboard['financialOrders'], $dashboard['financialImports'], $from, $to)
        );
    };

    if ($financialPeriod === 'range') {
        if ($financialFrom > $financialTo) {
            $financialError = 'Ngày bắt đầu phải trước hoặc bằng ngày kết thúc.';
        } else {
            $financialRows[] = $makePeriodRow(
                date('j/n/Y', strtotime($financialFrom)) . ' - ' . date('j/n/Y', strtotime($financialTo)),
                $financialFrom,
                $financialTo
            );
        }
    } elseif ($financialPeriod === 'month') {
        $monthStart = $financialMonth . '-01';
        $monthEnd = date('Y-m-t', strtotime($monthStart));
        $financialRows[] = $makePeriodRow(date('m/Y', strtotime($monthStart)), $monthStart, $monthEnd);
    } elseif ($financialPeriod === 'quarter') {
        $month = (($financialQuarter - 1) * 3) + 1;
        $quarterStart = sprintf('%04d-%02d-01', $financialYear, $month);
        $quarterEnd = date('Y-m-t', strtotime($quarterStart . ' +2 months'));
        $financialRows[] = $makePeriodRow(
            'Quý ' . $financialQuarter . '/' . $financialYear,
            $quarterStart,
            $quarterEnd
        );
    } elseif ($financialPeriod === 'year') {
        for ($quarter = 1; $quarter <= 4; $quarter++) {
            $month = (($quarter - 1) * 3) + 1;
            $quarterStart = sprintf('%04d-%02d-01', $financialYear, $month);
            $quarterEnd = date('Y-m-t', strtotime($quarterStart . ' +2 months'));
            $financialRows[] = $makePeriodRow(
                'Quý ' . $quarter . '/' . $financialYear,
                $quarterStart,
                $quarterEnd
            );
        }
    } else {
        foreach ($availableYears as $year) {
            $financialRows[] = $makePeriodRow(
                (string) $year,
                $year . '-01-01',
                $year . '-12-31'
            );
        }
    }

    $financialTotal = ['revenue' => 0, 'cost' => 0, 'profit' => 0];
    foreach ($financialRows as $row) {
        $financialTotal['revenue'] += $row['revenue'];
        $financialTotal['cost'] += $row['cost'];
        $financialTotal['profit'] += $row['profit'];
    }

    $employeePeriod = $_GET['employee_period'] ?? 'quarter';
    if (!in_array($employeePeriod, ['quarter', 'year'], true)) {
        $employeePeriod = 'quarter';
    }
    $employeeYear = filter_var($_GET['employee_year'] ?? $latestYear, FILTER_VALIDATE_INT);
    if ($employeeYear === false || !in_array((int) $employeeYear, $availableYears, true)) {
        $employeeYear = $latestYear;
    }
    $employeeQuarter = filter_var($_GET['employee_quarter'] ?? 1, FILTER_VALIDATE_INT);
    if ($employeeQuarter === false || $employeeQuarter < 1 || $employeeQuarter > 4) {
        $employeeQuarter = 1;
    }

    $employeeMap = [];
    foreach ($dashboard['employees'] as $employee) {
        $employeeMap[(string) $employee['id']] = [
            'name' => $employee['name'] ?: 'Chưa xác định',
            'count' => 0,
            'quarters' => [0, 0, 0, 0],
        ];
    }
    foreach ($dashboard['financialOrders'] as $order) {
        $date = $order['ngayDat'];
        if ((int) substr($date, 0, 4) !== (int) $employeeYear) {
            continue;
        }
        $quarter = (int) floor(((int) substr($date, 5, 2) - 1) / 3) + 1;
        if ($employeePeriod === 'quarter' && $quarter !== (int) $employeeQuarter) {
            continue;
        }

        $employeeId = (string) ($order['CCCD_nhanVien'] ?? '');
        if (!isset($employeeMap[$employeeId])) {
            $employeeMap[$employeeId] = [
                'name' => 'Chưa xác định',
                'count' => 0,
                'quarters' => [0, 0, 0, 0],
            ];
        }
        $employeeMap[$employeeId]['count']++;
        $employeeMap[$employeeId]['quarters'][$quarter - 1] += (float) $order['tongTien'];
    }

    $employeeRows = [];
    foreach ($employeeMap as $employee) {
        $employee['total'] = array_sum($employee['quarters']);
        if ($employee['total'] > 0) {
            $employeeRows[] = $employee;
        }
    }
    usort($employeeRows, static function ($left, $right) {
        return $right['total'] <=> $left['total'];
    });

    $customerMap = [];
    foreach ($dashboard['customers'] as $customer) {
        $customerMap[(string) $customer['id']] = [
            'name' => $customer['name'] ?: 'Chưa xác định',
            'amounts' => array_fill_keys($dashboard['invoiceYears'], 0),
        ];
    }
    foreach ($dashboard['financialOrders'] as $order) {
        $year = (int) substr($order['ngayDat'], 0, 4);
        $customerId = (string) ($order['ID_khachHang'] ?? '');
        if (!isset($customerMap[$customerId])) {
            $customerMap[$customerId] = [
                'name' => 'Chưa xác định',
                'amounts' => array_fill_keys($dashboard['invoiceYears'], 0),
            ];
        }
        $customerMap[$customerId]['amounts'][$year] =
            ($customerMap[$customerId]['amounts'][$year] ?? 0) + (float) $order['tongTien'];
    }
    $customerRows = [];
    foreach ($customerMap as $customer) {
        $customer['total'] = array_sum($customer['amounts']);
        if ($customer['total'] > 0) {
            $customerRows[] = $customer;
        }
    }
    usort($customerRows, static function ($left, $right) {
        return $right['total'] <=> $left['total'];
    });

    return [
        'dashboard' => $dashboard,
        'financialPeriod' => $financialPeriod,
        'financialFrom' => $financialFrom,
        'financialTo' => $financialTo,
        'financialMonth' => $financialMonth,
        'financialYear' => (int) $financialYear,
        'financialQuarter' => (int) $financialQuarter,
        'financialRows' => $financialRows,
        'financialTotal' => $financialTotal,
        'financialError' => $financialError,
        'employeePeriod' => $employeePeriod,
        'employeeYear' => (int) $employeeYear,
        'employeeQuarter' => (int) $employeeQuarter,
        'employeeRows' => $employeeRows,
        'customerRows' => $customerRows,
    ];
}
