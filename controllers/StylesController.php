<?php
require_once __DIR__ . '/CatalogRequestHelpers.php';
require_once __DIR__ . '/../models/stylesModel.php';

function handleStylesPostRequest() {
    try {
        catalogVerifyCsrfToken($_POST['csrf_token'] ?? null);
        $action = (string)($_POST['action'] ?? '');

        switch ($action) {
            case 'create':
                createStyle($_POST['tenKieuDang'] ?? '', $_POST['ID_loaiSP'] ?? null);
                $message = 'Đã thêm kiểu dáng.';
                break;
            case 'update':
                updateStyle(
                    catalogPositiveId($_POST['id'] ?? null),
                    $_POST['tenKieuDang'] ?? '',
                    $_POST['ID_loaiSP'] ?? null
                );
                $message = 'Đã cập nhật kiểu dáng.';
                break;
            case 'toggle':
                $status = filter_var($_POST['status'] ?? null, FILTER_VALIDATE_INT);
                updateStyleStatus(catalogPositiveId($_POST['id'] ?? null), $status);
                $message = $status === 1 ? 'Đã mở khóa kiểu dáng.' : 'Đã khóa kiểu dáng.';
                break;
            case 'delete':
                deleteStyle(catalogPositiveId($_POST['id'] ?? null));
                $message = 'Đã xóa kiểu dáng.';
                break;
            default:
                throw new InvalidArgumentException('Thao tác không hợp lệ.');
        }

        catalogRedirectWithFlash('styles', 'success', $message);
    } catch (InvalidArgumentException | DomainException $error) {
        catalogRedirectWithFlash('styles', 'error', $error->getMessage());
    } catch (PDOException $error) {
        error_log('Style operation failed: ' . $error->getMessage());
        catalogRedirectWithFlash('styles', 'error', 'Không thể lưu thay đổi kiểu dáng do lỗi cơ sở dữ liệu.');
    }
}

$catalogFlash = catalogConsumeFlash('styles');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    handleStylesPostRequest();
}

$styles = getAllStyles();
$styleCategories = getStyleCategoryOptions();
