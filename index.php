<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/controllers/AuthController.php';

if (isset($_GET['logout'])) {
    $_SESSION = [];
    session_destroy();
    header('Location: index.php?login=1');
    exit;
}

if (isset($_GET['login'])) {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        header('Content-Type: application/json; charset=utf-8');
        $authenticated = authenticateAccount(
            $_POST['username'] ?? null,
            $_POST['password'] ?? null
        );
        if (!$authenticated) {
            http_response_code(401);
        }
        echo json_encode(
            $authenticated
                ? ['success' => true]
                : ['success' => false, 'message' => 'Tên đăng nhập hoặc mật khẩu không chính xác.'],
            JSON_UNESCAPED_UNICODE
        );
        exit;
    }

    if (isLoggedIn()) {
        header('Location: index.php');
        exit;
    }

    require __DIR__ . '/views/login.php';
    exit;
}

requireAuth();

$titles = [
    'dashboard' => 'Báo cáo & Thống kê',
    'products' => 'Quản lý thông tin sản phẩm nội thất',
    'categories' => 'Danh mục loại sản phẩm nội thất',
    'woods' => 'Danh mục loại gỗ & chất liệu',
    'styles' => 'Danh mục kiểu dáng nội thất',
    'imports' => 'Quản lý nhập kho nội thất',
    'suppliers' => 'Quản lý danh sách nhà cung cấp',
    'orders' => 'Quản lý hóa đơn bán hàng & giao vận',
    'customers' => 'Quản lý hồ sơ & sổ địa chỉ khách hàng',
    'promotions' => 'Quản lý chương trình khuyến mãi',
    'staff' => 'Quản lý nhân sự & phân quyền kinh doanh',
    'accounts' => 'Quản lý tài khoản quản trị hệ thống',
];

$viewFiles = [
    'dashboard' => 'dashboard.php',
    'products' => 'products.php',
    'categories' => 'categories.php',
    'woods' => 'woods.php',
    'styles' => 'styles.php',
    'imports' => 'imports.php',
    'suppliers' => 'suppliers.php',
    'orders' => 'orders.php',
    'customers' => 'customers.php',
    'promotions' => 'promotions.php',
    'staff' => 'staff.php',
    'accounts' => 'accounts.php',
];

$navGroups = [
    ['section' => 'TỔNG QUAN', 'items' => [
        ['dashboard', 'dashboard', 'Báo cáo & Thống kê'],
    ]],
    ['section' => 'QUẢN LÝ SẢN PHẨM & DANH MỤC', 'items' => [
        ['products', 'chair', 'Sản phẩm nội thất'],
        ['categories', 'category', 'Loại sản phẩm'],
        ['woods', 'forest', 'Loại gỗ (Chất liệu)'],
        ['styles', 'auto_awesome', 'Kiểu dáng nội thất'],
    ]],
    ['section' => 'KHO & ĐỐI TÁC', 'items' => [
        ['imports', 'inventory_2', 'Nhập kho nội thất'],
        ['suppliers', 'factory', 'Nhà cung cấp'],
    ]],
    ['section' => 'BÁN HÀNG & KHÁCH HÀNG', 'items' => [
        ['orders', 'receipt_long', 'Hóa đơn bán hàng'],
        ['customers', 'groups', 'Hồ sơ khách hàng'],
        ['promotions', 'campaign', 'Chương trình khuyến mãi'],
    ]],
    ['section' => 'HỆ THỐNG & NHÂN SỰ', 'items' => [
        ['staff', 'person', 'Quản lý nhân viên'],
        ['accounts', 'admin_panel_settings', 'Quản lý tài khoản'],
    ]],
];

$account = getCurrentAccount() ?? [];
$isAdmin = ($account['role'] ?? '') === 'QUANTRIVIEN';
$page = $_GET['page'] ?? 'dashboard';
if (!isset($viewFiles[$page]) || (!$isAdmin && in_array($page, ['staff', 'accounts'], true))) {
    $page = 'dashboard';
}
$title = $titles[$page];
$username = htmlspecialchars($account['username'] ?? 'Quản trị viên', ENT_QUOTES, 'UTF-8');
$role = htmlspecialchars($account['role'] ?? 'ADMIN', ENT_QUOTES, 'UTF-8');

if ($page === 'dashboard') {
    require_once __DIR__ . '/controllers/DashboardController.php';
    extract(loadDashboardPage($pdo), EXTR_SKIP);
} elseif ($page === 'products') {
    require_once __DIR__ . '/controllers/ProductsController.php';
} elseif ($page === 'categories') {
    require_once __DIR__ . '/controllers/CategoriesController.php';
} elseif ($page === 'woods') {
    require_once __DIR__ . '/controllers/WoodsController.php';
} elseif ($page === 'styles') {
    require_once __DIR__ . '/controllers/StylesController.php';
} elseif ($page === 'imports') {
    require_once __DIR__ . '/controllers/ImportsController.php';
    extract(handleImportsPage($pdo), EXTR_SKIP);
} elseif ($page === 'suppliers') {
    require_once __DIR__ . '/controllers/SuppliersController.php';
    extract(handleSuppliersPage($pdo), EXTR_SKIP);
} elseif ($page === 'staff') {
    require_once __DIR__ . '/controllers/StaffController.php';
    extract(handleStaffPage($pdo), EXTR_SKIP);
} elseif ($page === 'accounts') {
    require_once __DIR__ . '/controllers/AccountsController.php';
    extract(handleAccountsPage($pdo), EXTR_SKIP);
} elseif ($page === 'customers') {
    require_once __DIR__ . '/controllers/CustomersController.php';
    extract(handleCustomersPage($pdo), EXTR_SKIP);
} elseif ($page === 'orders') {
    require_once __DIR__ . '/controllers/OrdersController.php';
    extract(handleOrdersPage($pdo, $account), EXTR_SKIP);
} elseif ($page === 'promotions') {
    require_once __DIR__ . '/controllers/PromotionsController.php';
    extract(handlePromotionsPage($pdo), EXTR_SKIP);
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?> - WoodCraft Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,400,0,0&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/styles.css?v=<?= filemtime(__DIR__ . '/assets/css/styles.css') ?>">
</head>
<body>
    <div class="app">
        <aside class="sidebar">
            <div class="brand">
                <div class="brand-mark">WC</div>
                <div><strong>WOODCRAFT ADMIN</strong></div>
            </div>
            <nav class="nav">
                <?php foreach ($navGroups as $group): ?>
                    <?php
                    $items = array_filter($group['items'], static function ($item) use ($isAdmin) {
                        return $isAdmin || !in_array($item[0], ['staff', 'accounts'], true);
                    });
                    if (!$items) {
                        continue;
                    }
                    ?>
                    <div class="nav-section"><?= htmlspecialchars($group['section'], ENT_QUOTES, 'UTF-8') ?></div>
                    <?php foreach ($items as [$id, $icon, $label]): ?>
                        <a class="nav-item<?= $page === $id ? ' active' : '' ?>" href="index.php?page=<?= urlencode($id) ?>"<?= $page === $id ? ' aria-current="page"' : '' ?>>
                            <span class="nav-icon material-symbols-outlined" aria-hidden="true"><?= htmlspecialchars($icon, ENT_QUOTES, 'UTF-8') ?></span>
                            <span><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></span>
                        </a>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            </nav>
        </aside>
        <main class="main<?= $page === 'imports' ? ' imports-main' : '' ?>">
            <header class="topbar">
                <div class="crumb"><span>WOODCRAFT</span><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></div>
                <div class="top-actions">
                    <div class="profile">
                        <div class="avatar">AD</div>
                        <div><b><?= $username ?></b><small><?= $role ?></small></div>
                    </div>
                    <a class="logout" href="index.php?logout=1">
                        <span class="material-symbols-outlined" aria-hidden="true">logout</span>
                        <span>Đăng xuất</span>
                    </a>
                </div>
            </header>
            <div class="content<?= $page === 'imports' ? ' imports-content' : '' ?>">
                <div class="page-title"><div><h1><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h1></div></div>
                <?php if (!empty($catalogFlash)): ?>
                    <div
                        data-catalog-flash
                        data-notice-type="<?= htmlspecialchars($catalogFlash['type'], ENT_QUOTES, 'UTF-8') ?>"
                        data-notice-message="<?= htmlspecialchars($catalogFlash['message'], ENT_QUOTES, 'UTF-8') ?>"
                        hidden
                    ></div>
                <?php endif; ?>
                <?php require __DIR__ . '/views/' . $viewFiles[$page]; ?>
            </div>
        </main>
    </div>
    <?php if ($page === 'dashboard'): ?>
        <script src="assets/js/dashboard.js?v=<?= filemtime(__DIR__ . '/assets/js/dashboard.js') ?>" defer></script>
        <script src="assets/js/backend-dialogs.js?v=<?= filemtime(__DIR__ . '/assets/js/backend-dialogs.js') ?>" defer></script>
    <?php elseif ($page === 'products'): ?>
        <script src="assets/js/catalog-filters.js?v=<?= filemtime(__DIR__ . '/assets/js/catalog-filters.js') ?>" defer></script>
        <script src="assets/js/productsController.js?v=<?= filemtime(__DIR__ . '/assets/js/productsController.js') ?>" defer></script>
    <?php elseif ($page === 'categories'): ?>
        <script src="assets/js/catalog-filters.js?v=<?= filemtime(__DIR__ . '/assets/js/catalog-filters.js') ?>" defer></script>
        <script src="assets/js/categoriesController.js?v=<?= filemtime(__DIR__ . '/assets/js/categoriesController.js') ?>" defer></script>
    <?php elseif ($page === 'woods'): ?>
        <script src="assets/js/catalog-filters.js?v=<?= filemtime(__DIR__ . '/assets/js/catalog-filters.js') ?>" defer></script>
        <script src="assets/js/woodsController.js?v=<?= filemtime(__DIR__ . '/assets/js/woodsController.js') ?>" defer></script>
    <?php elseif ($page === 'styles'): ?>
        <script src="assets/js/catalog-filters.js?v=<?= filemtime(__DIR__ . '/assets/js/catalog-filters.js') ?>" defer></script>
        <script src="assets/js/stylesController.js?v=<?= filemtime(__DIR__ . '/assets/js/stylesController.js') ?>" defer></script>
    <?php elseif ($page === 'imports'): ?>
        <script src="assets/js/imports.js?v=<?= filemtime(__DIR__ . '/assets/js/imports.js') ?>" defer></script>
        <script src="assets/js/backend-dialogs.js?v=<?= filemtime(__DIR__ . '/assets/js/backend-dialogs.js') ?>" defer></script>
    <?php elseif ($page === 'suppliers'): ?>
        <script src="assets/js/suppliers.js?v=<?= filemtime(__DIR__ . '/assets/js/suppliers.js') ?>" defer></script>
        <script src="assets/js/backend-dialogs.js?v=<?= filemtime(__DIR__ . '/assets/js/backend-dialogs.js') ?>" defer></script>
    <?php elseif ($page === 'staff'): ?>
        <script src="assets/js/staff.js?v=<?= filemtime(__DIR__ . '/assets/js/staff.js') ?>" defer></script>
        <script src="assets/js/backend-dialogs.js?v=<?= filemtime(__DIR__ . '/assets/js/backend-dialogs.js') ?>" defer></script>
    <?php elseif ($page === 'accounts'): ?>
        <script src="assets/js/accounts.js?v=<?= filemtime(__DIR__ . '/assets/js/accounts.js') ?>" defer></script>
        <script src="assets/js/backend-dialogs.js?v=<?= filemtime(__DIR__ . '/assets/js/backend-dialogs.js') ?>" defer></script>
    <?php elseif ($page === 'customers'): ?>
        <script src="assets/js/customers.js?v=<?= filemtime(__DIR__ . '/assets/js/customers.js') ?>" defer></script>
        <script src="assets/js/backend-dialogs.js?v=<?= filemtime(__DIR__ . '/assets/js/backend-dialogs.js') ?>" defer></script>
    <?php elseif ($page === 'orders'): ?>
        <script src="assets/js/orders.js?v=<?= filemtime(__DIR__ . '/assets/js/orders.js') ?>" defer></script>
        <script src="assets/js/backend-dialogs.js?v=<?= filemtime(__DIR__ . '/assets/js/backend-dialogs.js') ?>" defer></script>
    <?php elseif ($page === 'promotions'): ?>
        <script src="assets/js/promotions.js?v=<?= filemtime(__DIR__ . '/assets/js/promotions.js') ?>" defer></script>
        <script src="assets/js/backend-dialogs.js?v=<?= filemtime(__DIR__ . '/assets/js/backend-dialogs.js') ?>" defer></script>
    <?php endif; ?>
    <?php if (in_array($page, ['orders', 'promotions'], true)): ?>
        <script src="assets/js/master-list.js?v=<?= filemtime(__DIR__ . '/assets/js/master-list.js') ?>" defer></script>
    <?php endif; ?>
    <?php if (in_array($page, ['orders', 'customers'], true)): ?>
        <script src="assets/js/sales-filters.js?v=<?= filemtime(__DIR__ . '/assets/js/sales-filters.js') ?>" defer></script>
    <?php endif; ?>
</body>
</html>
