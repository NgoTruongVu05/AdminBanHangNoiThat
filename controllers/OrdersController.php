<?php

require_once __DIR__ . '/ControllerHelpers.php';
require_once __DIR__ . '/../models/OrderModel.php';

function handleOrdersPage(PDO $pdo, array $account)
{
    $model = new OrderModel($pdo);
    $read = static function ($value) {
        return is_scalar($value) ? trim((string) $value) : '';
    };
    $filters = [
        'search' => $read($_GET['search'] ?? ''),
        'searchBy' => $read($_GET['search_by'] ?? 'id'),
        'status' => $read($_GET['status'] ?? ''),
        'customer' => $read($_GET['customer'] ?? ''),
        'employee' => $read($_GET['employee'] ?? ''),
        'dateFrom' => $read($_GET['date_from'] ?? ''),
        'dateTo' => $read($_GET['date_to'] ?? ''),
        'amountMin' => $read($_GET['amount_min'] ?? ''),
        'amountMax' => $read($_GET['amount_max'] ?? ''),
        'promotion' => $read($_GET['promotion'] ?? ''),
    ];
    if (!in_array($filters['searchBy'], ['code_customer', 'id', 'customer', 'date', 'amount', 'all'], true)) {
        $filters['searchBy'] = 'id';
    }
    if (!in_array($filters['status'], ['', '0', '1', '2', '3'], true)) {
        $filters['status'] = '';
    }
    if (!in_array($filters['promotion'], ['', 'with', 'without'], true)) {
        $filters['promotion'] = '';
    }

    $error = '';
    $operation = '';
    $showOrderCreate = $read($_GET['action'] ?? '') === 'create';
    $employee = $model->findEmployee($account['username'] ?? '');
    $canAssignEmployee = $employee === '' && ($account['role'] ?? '') === 'QUANTRIVIEN';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        try {
            appVerifyCsrfToken($_POST['csrf_token'] ?? null);
            $operation = $read($_POST['operation'] ?? '');
            $actingEmployee = $canAssignEmployee ? $read($_POST['employee'] ?? '') : $employee;
            if ($operation === 'create') {
                $showOrderCreate = true;
                $customerId = appPositiveId($_POST['customer'] ?? null, 'Khách hàng');
                $products = $_POST['product'] ?? [];
                $quantities = $_POST['quantity'] ?? [];
                if (!is_array($products) || !is_array($quantities) || array_keys($products) !== array_keys($quantities)) {
                    throw new InvalidArgumentException('Danh sách sản phẩm không hợp lệ.');
                }
                $items = [];
                foreach ($products as $index => $product) {
                    $productId = appPositiveId($product, 'Sản phẩm');
                    $quantity = appPositiveId($quantities[$index], 'Số lượng');
                    if ($quantity > 2147483647 - ($items[$productId] ?? 0)) {
                        throw new InvalidArgumentException('Số lượng vượt giới hạn cho phép.');
                    }
                    $items[$productId] = ($items[$productId] ?? 0) + $quantity;
                }
                $promotionValue = $read($_POST['order_promotion'] ?? '');
                $promotion = $promotionValue === '' ? null : json_decode($promotionValue, true);
                if ($promotionValue !== '' && (!is_array($promotion) || array_keys($promotion) !== [0, 1]
                    || !is_string($promotion[0]) || ($promotion[1] !== null && !is_string($promotion[1])))) {
                    throw new InvalidArgumentException('Khuyến mãi đã chọn không hợp lệ.');
                }
                $id = $model->create($customerId, $actingEmployee, $items, $promotion);
                appRedirectWithFlash('orders', 'Đã tạo hóa đơn thành công.', ['selected' => $id]);
            }
            $id = appPositiveId($_POST['id'] ?? null, 'Mã hóa đơn');
            if ($operation === 'approve') {
                $model->transitionStatus($id, 2, ['employee' => $actingEmployee]);
                appRedirectWithFlash('orders', 'Đã duyệt hóa đơn.', ['selected' => $id]);
            }
            if ($operation === 'cancel') {
                $model->transitionStatus($id, 0);
                appRedirectWithFlash('orders', 'Đã hủy hóa đơn và hoàn tồn kho.', ['selected' => $id]);
            }
            if ($operation === 'deliver') {
                $model->transitionStatus($id, 3, ['deliveryDate' => $read($_POST['delivery_date'] ?? '')]);
                appRedirectWithFlash('orders', 'Đã lưu ngày giao và hoàn thành hóa đơn.', ['selected' => $id]);
            }
            throw new InvalidArgumentException('Thao tác hóa đơn không hợp lệ.');
        } catch (InvalidArgumentException | DomainException $exception) {
            $error = $exception->getMessage();
        } catch (PDOException $exception) {
            error_log('Order write failed: ' . $exception->getMessage());
            $error = 'Không thể cập nhật hóa đơn do lỗi cơ sở dữ liệu.';
        } catch (RuntimeException $exception) {
            $error = $exception->getMessage();
        }
    }

    try {
        $orders = $model->getAll($filters);
        $activeFilters = array_filter(array_diff_key($filters, ['searchBy' => true]), static fn ($value) => $value !== '');
        $orderTotal = $activeFilters ? $model->countAll() : count($orders);
        $hasRequestedSelection = array_key_exists('selected', $_GET);
        $requestedId = $hasRequestedSelection
            ? filter_var($_GET['selected'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
            : null;
        $selectedId = $requestedId === false ? null : $requestedId;
        $selectedOrder = null;
        if ($hasRequestedSelection && $requestedId === false) {
            $error = $error ?: 'Mã hóa đơn không hợp lệ.';
        }
        if ($selectedId !== null) {
            $selectedOrder = $model->getById($selectedId);
            if (!$selectedOrder) {
                $error = $error ?: 'Không tìm thấy hóa đơn.';
            } elseif (!in_array((int) $selectedOrder['ID_hoaDon'], array_map(
                    'intval',
                    array_column($orders, 'ID_hoaDon')
                ), true)) {
                $selectedOrder = null;
                $error = $error ?: 'Hóa đơn không nằm trong kết quả lọc hiện tại.';
            }
        }
    } catch (PDOException $exception) {
        error_log('Order list failed: ' . $exception->getMessage());
        throw $exception;
    }

    return [
        'orders' => $orders,
        'orderTotal' => $orderTotal,
        'selectedOrder' => $selectedOrder,
        'selectedOrderId' => $selectedId,
        'orderFilters' => $filters,
        'orderError' => $error,
        'orderMessage' => appConsumeFlash(),
        'csrfToken' => appCsrfToken(),
        'orderToday' => $model->today(),
        'orderEmployee' => $employee,
        'orderEmployees' => $canAssignEmployee ? $model->getEmployees() : [],
        'showOrderCreate' => $showOrderCreate,
        'orderCustomers' => $showOrderCreate ? $model->getCustomers() : [],
        'orderProducts' => $showOrderCreate ? $model->getAvailableProducts() : [],
        'orderPromotions' => $showOrderCreate ? $model->getPromotionOptions() : [],
    ];
}
