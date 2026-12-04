<?php
require_once __DIR__ . '/../models/customersModel.php';

function handleCustomersPageRequest(): array {
    $readRequestString = static function (array $source, string $key): string {
        $value = $source[$key] ?? '';

        return is_scalar($value) ? (string)$value : '';
    };

    if (!isset($_SESSION['customers_csrf_token'])) {
        $_SESSION['customers_csrf_token'] = bin2hex(random_bytes(32));
    }

    $formMode = '';
    $formCustomer = [
        'tenDangNhap' => '',
        'addresses' => [],
        'hoTen' => '',
        'SDT' => '',
        'email' => '',
        'trangThai' => null,
        'soTaiKhoan' => 0,
    ];
    $formError = null;
    $flashMessage = $_SESSION['customers_flash'] ?? null;
    unset($_SESSION['customers_flash']);

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $action = $readRequestString($_POST, 'customer_action');
        $formMode = $action === 'update' ? 'edit' : 'add';
        $customerId = filter_var($_POST['customer_id'] ?? null, FILTER_VALIDATE_INT);
        $existingCustomer = $formMode === 'edit' && $customerId && $customerId > 0
            ? getCustomerById($customerId)
            : null;

        $formCustomer = [
            'tenDangNhap' => trim($readRequestString($_POST, 'tenDangNhap')),
            'addresses' => [],
            'hoTen' => trim($readRequestString($_POST, 'hoTen')),
            'SDT' => trim($readRequestString($_POST, 'SDT')),
            'email' => trim($readRequestString($_POST, 'email')),
            'trangThai' => $readRequestString($_POST, 'trangThai'),
            'soTaiKhoan' => (int)($existingCustomer['soTaiKhoan'] ?? 0),
        ];
        $password = $readRequestString($_POST, 'matKhau');

        $csrfToken = $readRequestString($_POST, 'csrf_token');
        if (!hash_equals($_SESSION['customers_csrf_token'], $csrfToken)) {
            http_response_code(403);
            $formError = 'Phiên làm việc không hợp lệ. Vui lòng tải lại trang và thử lại.';
        } elseif (!in_array($action, ['create', 'update'], true)) {
            http_response_code(400);
            $formError = 'Thao tác khách hàng không hợp lệ.';
        } elseif ($action === 'update' && (!$customerId || $customerId < 1 || !$existingCustomer)) {
            http_response_code(404);
            $formError = 'Không tìm thấy hồ sơ khách hàng cần cập nhật.';
        } else {
            if ($formCustomer['hoTen'] === '') {
                $formError = 'Vui lòng nhập họ và tên khách hàng.';
            } elseif (mb_strlen($formCustomer['hoTen'], 'UTF-8') > 255) {
                $formError = 'Họ và tên không được vượt quá 255 ký tự.';
            } elseif (mb_strlen($formCustomer['SDT'], 'UTF-8') > 20) {
                $formError = 'Số điện thoại không được vượt quá 20 ký tự.';
            } elseif (mb_strlen($formCustomer['email'], 'UTF-8') > 255) {
                $formError = 'Email không được vượt quá 255 ký tự.';
            } elseif ($formCustomer['email'] !== '' && !filter_var($formCustomer['email'], FILTER_VALIDATE_EMAIL)) {
                $formError = 'Địa chỉ email không hợp lệ.';
            }

            if ($formError === null && $action === 'create') {
                if ($formCustomer['tenDangNhap'] === '') {
                    $formError = 'Vui lòng nhập tên đăng nhập.';
                } elseif (mb_strlen($formCustomer['tenDangNhap'], 'UTF-8') > 100) {
                    $formError = 'Tên đăng nhập không được vượt quá 100 ký tự.';
                } elseif (mb_strlen($password, 'UTF-8') < 8) {
                    $formError = 'Mật khẩu phải có ít nhất 8 ký tự.';
                } elseif (mb_strlen($password, 'UTF-8') > 255) {
                    $formError = 'Mật khẩu không được vượt quá 255 ký tự.';
                }
            }

            $addressesToSave = [];
            $addressFormRows = [];
            $rawAddresses = $_POST['addresses'] ?? [];
            if ($action === 'create' && !is_array($rawAddresses)) {
                $formError = $formError ?? 'Danh sách địa chỉ không hợp lệ.';
            } elseif ($action === 'create') {
                foreach ($rawAddresses as $rawAddress) {
                    if (!is_array($rawAddress)) {
                        $formError = $formError ?? 'Thông tin địa chỉ không hợp lệ.';
                        continue;
                    }

                    $provinceInput = trim($readRequestString($rawAddress, 'tinhThanh'));
                    $wardInput = trim($readRequestString($rawAddress, 'phuongXa'));
                    $street = trim($readRequestString($rawAddress, 'duong'));
                    $isDefault = $readRequestString($rawAddress, 'macDinh') === '1';
                    $addressFormRows[] = [
                        'tinhThanh' => $provinceInput,
                        'phuongXa' => $wardInput,
                        'duong' => $street,
                        'macDinh' => $isDefault ? 1 : 0,
                    ];

                    $provinceId = filter_var($provinceInput, FILTER_VALIDATE_INT);
                    $wardId = filter_var($wardInput, FILTER_VALIDATE_INT);
                    if (!$provinceId || $provinceId < 1 || !$wardId || $wardId < 1 || $street === '') {
                        $formError = $formError ?? 'Vui lòng nhập đầy đủ mã tỉnh/thành, mã phường/xã và địa chỉ đường.';
                    } elseif (mb_strlen($street, 'UTF-8') > 255) {
                        $formError = $formError ?? 'Địa chỉ đường không được vượt quá 255 ký tự.';
                    }

                    $addressesToSave[] = [
                        'tinhThanh' => $provinceId ?: 0,
                        'phuongXa' => $wardId ?: 0,
                        'duong' => $street,
                        'macDinh' => $isDefault ? 1 : 0,
                    ];
                }
            }

            $defaultAddressIndex = null;
            foreach ($addressesToSave as $index => &$address) {
                if ($address['macDinh'] === 1) {
                    if ($defaultAddressIndex === null) {
                        $defaultAddressIndex = $index;
                    } else {
                        $address['macDinh'] = 0;
                    }
                }
            }
            unset($address);
            if ($addressesToSave && $defaultAddressIndex === null) {
                $defaultAddressIndex = 0;
                $addressesToSave[0]['macDinh'] = 1;
            }
            foreach ($addressesToSave as $index => $address) {
                if (isset($addressFormRows[$index])) {
                    $addressFormRows[$index]['macDinh'] = $address['macDinh'];
                }
            }
            $formCustomer['addresses'] = $addressFormRows;

            $accountStatus = null;
            if ($formError === null && $action === 'update' && (int)$existingCustomer['soTaiKhoan'] > 0) {
                $statusInput = (string)($formCustomer['trangThai'] ?? '');
                if (!in_array($statusInput, ['0', '1'], true)) {
                    $formError = 'Vui lòng chọn trạng thái tài khoản hợp lệ.';
                } else {
                    $accountStatus = (int)$statusInput;
                }
            }

            if ($formError === null) {
                $customer = [
                    'tenDangNhap' => $formCustomer['tenDangNhap'],
                    'hoTen' => $formCustomer['hoTen'],
                    'SDT' => $formCustomer['SDT'] !== '' ? $formCustomer['SDT'] : null,
                    'email' => $formCustomer['email'] !== '' ? $formCustomer['email'] : null,
                ];

                try {
                    if ($action === 'create') {
                        if (customerUsernameExists($formCustomer['tenDangNhap'])) {
                            $formError = 'Tên đăng nhập đã được sử dụng.';
                        } else {
                            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                            if ($passwordHash === false) {
                                $formError = 'Không thể bảo vệ mật khẩu. Vui lòng thử lại.';
                            } else {
                                createCustomer($customer, $passwordHash, $addressesToSave);
                                $_SESSION['customers_flash'] = 'Đã tạo khách hàng và tài khoản đăng nhập thành công.';
                            }
                        }
                    } else {
                        updateCustomerProfile($customerId, $customer, $accountStatus);
                        $_SESSION['customers_flash'] = 'Đã cập nhật hồ sơ khách hàng.';
                    }

                    if ($formError === null) {
                        header('Location: index.php?page=customers');
                        exit;
                    }
                } catch (PDOException $exception) {
                    error_log('Customer profile save failed: ' . $exception->getMessage());
                    $formError = $exception->getCode() === '23000'
                        ? 'Tên đăng nhập đã được sử dụng.'
                        : 'Không thể lưu hồ sơ khách hàng. Vui lòng thử lại.';
                }
            }
        }
    } else {
        $requestedForm = $_GET['form'] ?? '';
        if (in_array($requestedForm, ['add', 'edit'], true)) {
            $formMode = $requestedForm;
        }

        if ($formMode === 'edit') {
            $customerId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
            if (!$customerId || $customerId < 1 || !($customer = getCustomerById($customerId))) {
                $formMode = '';
                $formError = 'Không tìm thấy hồ sơ khách hàng cần chỉnh sửa.';
            } else {
                $formCustomer = $customer;
            }
        }
    }

    $searchModes = ['id_name', 'phone', 'email'];
    $statusFilters = ['active', 'inactive', 'no-account'];
    $requestedSearchMode = $readRequestString($_GET, 'search_by');
    $requestedStatus = $readRequestString($_GET, 'status');
    $filters = [
        'search' => trim($readRequestString($_GET, 'search')),
        'searchBy' => in_array($requestedSearchMode, $searchModes, true)
            ? $requestedSearchMode
            : 'id_name',
        'status' => in_array($requestedStatus, $statusFilters, true)
            ? $requestedStatus
            : '',
    ];

    return [
        'customers' => getCustomers($filters),
        'filters' => $filters,
        'formMode' => $formMode,
        'formCustomer' => $formCustomer,
        'formError' => $formError,
        'flashMessage' => $flashMessage,
        'csrfToken' => $_SESSION['customers_csrf_token'],
    ];
}
