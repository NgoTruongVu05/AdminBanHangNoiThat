<?php
require_once __DIR__ . '/CatalogRequestHelpers.php';
require_once __DIR__ . '/../models/woodsModel.php';

function handleWoodsPostRequest() {
    try {
        catalogVerifyCsrfToken($_POST['csrf_token'] ?? null);
        $action = (string)($_POST['action'] ?? '');

        switch ($action) {
            case 'create':
                createWood($_POST['tenGo'] ?? '');
                $message = 'Đã thêm loại gỗ.';
                break;
            case 'update':
                updateWood(
                    catalogPositiveId($_POST['id'] ?? null),
                    $_POST['tenGo'] ?? ''
                );
                $message = 'Đã cập nhật loại gỗ.';
                break;
            case 'toggle':
                $status = filter_var($_POST['status'] ?? null, FILTER_VALIDATE_INT);
                updateWoodStatus(catalogPositiveId($_POST['id'] ?? null), $status);
                $message = $status === 1 ? 'Đã mở khóa loại gỗ.' : 'Đã khóa loại gỗ.';
                break;
            case 'delete':
                deleteWood(catalogPositiveId($_POST['id'] ?? null));
                $message = 'Đã xóa loại gỗ.';
                break;
            default:
                throw new InvalidArgumentException('Thao tác không hợp lệ.');
        }

        catalogRedirectWithFlash('woods', 'success', $message);
    } catch (InvalidArgumentException | DomainException $error) {
        catalogRedirectWithFlash('woods', 'error', $error->getMessage());
    } catch (PDOException $error) {
        error_log('Wood operation failed: ' . $error->getMessage());
        catalogRedirectWithFlash('woods', 'error', 'Không thể lưu thay đổi loại gỗ do lỗi cơ sở dữ liệu.');
    }
}

$catalogFlash = catalogConsumeFlash('woods');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    handleWoodsPostRequest();
}

$woods = getAllWoods();
