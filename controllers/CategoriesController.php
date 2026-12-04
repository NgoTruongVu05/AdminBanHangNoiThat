<?php
require_once __DIR__ . '/CatalogRequestHelpers.php';
require_once __DIR__ . '/../models/categoriesModel.php';

function handleCategoriesPostRequest() {
    try {
        catalogVerifyCsrfToken($_POST['csrf_token'] ?? null);
        $action = (string)($_POST['action'] ?? '');

        switch ($action) {
            case 'create':
                createCategory($_POST['tenLoai'] ?? '');
                $message = 'Đã thêm loại sản phẩm.';
                break;
            case 'update':
                updateCategory(
                    catalogPositiveId($_POST['id'] ?? null),
                    $_POST['tenLoai'] ?? ''
                );
                $message = 'Đã cập nhật loại sản phẩm.';
                break;
            case 'toggle':
                $status = filter_var($_POST['status'] ?? null, FILTER_VALIDATE_INT);
                updateCategoryStatus(catalogPositiveId($_POST['id'] ?? null), $status);
                $message = $status === 1 ? 'Đã mở khóa loại sản phẩm.' : 'Đã khóa loại sản phẩm.';
                break;
            case 'delete':
                deleteCategory(catalogPositiveId($_POST['id'] ?? null));
                $message = 'Đã xóa loại sản phẩm.';
                break;
            default:
                throw new InvalidArgumentException('Thao tác không hợp lệ.');
        }

        catalogRedirectWithFlash('categories', 'success', $message);
    } catch (InvalidArgumentException | DomainException $error) {
        catalogRedirectWithFlash('categories', 'error', $error->getMessage());
    } catch (PDOException $error) {
        error_log('Category operation failed: ' . $error->getMessage());
        catalogRedirectWithFlash('categories', 'error', 'Không thể lưu thay đổi loại sản phẩm do lỗi cơ sở dữ liệu.');
    }
}

$catalogFlash = catalogConsumeFlash('categories');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    handleCategoriesPostRequest();
}

$categories = getAllCategories();
