<?php
require_once __DIR__ . '/CatalogRequestHelpers.php';
require_once __DIR__ . '/../models/productsModel.php';

function storeCatalogProductImage($file) {
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        throw new RuntimeException('Không thể tải hình ảnh lên.');
    }
    if ($file['size'] > 5 * 1024 * 1024) {
        throw new RuntimeException('Hình ảnh phải có dung lượng tối đa 5 MB.');
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
    ];
    if (!isset($extensions[$mime])) {
        throw new RuntimeException('Chỉ chấp nhận hình ảnh JPG, PNG, GIF hoặc WEBP.');
    }

    $directory = __DIR__ . '/../uploads/products';
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        throw new RuntimeException('Không thể tạo thư mục lưu hình ảnh.');
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
    if (!move_uploaded_file($file['tmp_name'], $directory . '/' . $filename)) {
        throw new RuntimeException('Không thể lưu hình ảnh sản phẩm.');
    }

    return 'uploads/products/' . $filename;
}

function removeCatalogProductImage($path) {
    if (!is_string($path) || !preg_match('#^uploads/products/[a-f0-9]{32}\.(jpg|png|gif|webp)$#D', $path)) {
        return;
    }

    $file = __DIR__ . '/../' . $path;
    if (is_file($file) && !unlink($file)) {
        error_log('Unable to remove product image: ' . $file);
    }
}

function saveProductFromRequest($action, &$newImagePath) {
    $isUpdate = $action === 'update';
    $productId = $isUpdate ? catalogPositiveId($_POST['id'] ?? null) : null;
    $existingProduct = $productId ? getProductById($productId) : null;
    if ($isUpdate && !$existingProduct) {
        throw new InvalidArgumentException('Không tìm thấy sản phẩm.');
    }

    $previousImagePath = $existingProduct['hinhAnh'] ?? null;
    $data = $_POST;
    $data['hinhAnh'] = $previousImagePath;

    validateProductData($data, $productId);
    $newImagePath = storeCatalogProductImage($_FILES['hinhAnh'] ?? []);
    if ($newImagePath !== null) {
        $data['hinhAnh'] = $newImagePath;
    }

    if (!$isUpdate) {
        createProduct($data);
        return 'Đã thêm sản phẩm.';
    }

    updateProduct($productId, $data);
    if ($newImagePath !== null) {
        removeCatalogProductImage($previousImagePath);
    }

    return 'Đã cập nhật sản phẩm.';
}

function handleProductsPostRequest() {
    $newImagePath = null;
    try {
        catalogVerifyCsrfToken($_POST['csrf_token'] ?? null);
        $action = (string)($_POST['action'] ?? '');

        switch ($action) {
            case 'create':
            case 'update':
                $message = saveProductFromRequest($action, $newImagePath);
                break;
            case 'toggle':
                $productId = catalogPositiveId($_POST['id'] ?? null);
                $status = filter_var($_POST['status'] ?? null, FILTER_VALIDATE_INT);
                updateProductStatus($productId, $status);
                $message = $status === 1 ? 'Đã mở khóa sản phẩm.' : 'Đã khóa sản phẩm.';
                break;
            case 'delete':
                $productId = catalogPositiveId($_POST['id'] ?? null);
                $product = getProductById($productId);
                if (!$product) {
                    throw new InvalidArgumentException('Không tìm thấy sản phẩm.');
                }
                deleteProduct($productId);
                removeCatalogProductImage($product['hinhAnh'] ?? null);
                $message = 'Đã xóa sản phẩm.';
                break;
            default:
                throw new InvalidArgumentException('Thao tác không hợp lệ.');
        }

        catalogRedirectWithFlash('products', 'success', $message);
    } catch (InvalidArgumentException | DomainException | RuntimeException $error) {
        if ($newImagePath !== null) {
            removeCatalogProductImage($newImagePath);
        }
        catalogRedirectWithFlash('products', 'error', $error->getMessage());
    } catch (PDOException $error) {
        if ($newImagePath !== null) {
            removeCatalogProductImage($newImagePath);
        }
        error_log('Product operation failed: ' . $error->getMessage());
        catalogRedirectWithFlash('products', 'error', 'Không thể lưu thay đổi sản phẩm do lỗi cơ sở dữ liệu.');
    }
}

$catalogFlash = catalogConsumeFlash('products');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    handleProductsPostRequest();
}

$products = getAllProducts();
$productCategories = getProductCategoryOptions();
$productWoods = getProductWoodOptions();
$productStyles = getProductStyleOptions();
$productSuppliers = getProductSupplierOptions();
