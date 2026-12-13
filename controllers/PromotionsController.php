<?php

require_once __DIR__ . '/AuthController.php';
require_once __DIR__ . '/ControllerHelpers.php';
require_once __DIR__ . '/../models/PromotionModel.php';

function promotionText($value): string
{
    return is_scalar($value) ? trim((string) $value) : '';
}

function promotionStatus($value): int
{
    $status = promotionText($value);
    if (!in_array($status, ['0', '1'], true)) {
        throw new InvalidArgumentException('Trạng thái khuyến mãi không hợp lệ.');
    }
    return (int) $status;
}

function promotionProgramInput(array $data): array
{
    $program = [
        'name' => promotionText($data['name'] ?? ''),
        'starts' => promotionText($data['starts'] ?? ''),
        'ends' => promotionText($data['ends'] ?? ''),
        'note' => promotionText($data['note'] ?? ''),
    ];
    if ($program['name'] === '' || mb_strlen($program['name']) > 255 || strlen($program['note']) > 65535) {
        throw new InvalidArgumentException('Tên chương trình là bắt buộc và tối đa 255 ký tự. Ghi chú không được quá dài.');
    }
    foreach (['starts', 'ends'] as $field) {
        $date = $program[$field];
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date) || substr($date, 0, 4) < '1000'
            || !checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4))) {
            throw new InvalidArgumentException('Vui lòng nhập ngày bắt đầu và ngày kết thúc hợp lệ.');
        }
    }
    if ($program['starts'] > $program['ends']) {
        throw new InvalidArgumentException('Ngày kết thúc phải từ ngày bắt đầu trở đi.');
    }
    return $program;
}

function promotionPercent($value): string
{
    $percent = str_replace(',', '.', promotionText($value));
    if (!preg_match('/^\d{1,3}(?:\.\d{1,2})?$/D', $percent) || (float) $percent <= 0 || (float) $percent > 100) {
        throw new InvalidArgumentException('Mức giảm phải lớn hơn 0% và tối đa 100%, với không quá hai chữ số thập phân.');
    }
    return $percent;
}

function promotionQuantity($value, int $minimum = 1): int
{
    $quantity = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => $minimum, 'max_range' => 2147483647]]);
    if ($quantity === false) {
        throw new InvalidArgumentException('Số lượng voucher không hợp lệ.');
    }
    return $quantity;
}

function promotionRulesInput(array $rows, string $fixedType = ''): array
{
    $rules = [];
    foreach ($rows as $row) {
        if (!is_array($row)) {
            throw new InvalidArgumentException('Dữ liệu ưu đãi không hợp lệ.');
        }
        $type = $fixedType ?: promotionText($row['type'] ?? '');
        $rule = ['type' => $type, 'percent' => promotionPercent($row['percent'] ?? '')];
        switch ($type) {
            case 'product':
                $rule['product'] = appPositiveId($row['product'] ?? null, 'Sản phẩm');
                break;
            case 'invoice':
                $minimum = str_replace(',', '.', promotionText($row['minimum'] ?? ''));
                if (!preg_match('/^\d{1,13}(?:\.\d{1,2})?$/D', $minimum) || (float) $minimum <= 0) {
                    throw new InvalidArgumentException('Tổng hóa đơn tối thiểu phải lớn hơn 0.');
                }
                $rule['minimum'] = $minimum;
                break;
            case 'voucher':
                $voucher = promotionText($row['voucher'] ?? '');
                if ($voucher === '' || mb_strlen($voucher) > 100) {
                    throw new InvalidArgumentException('Mã voucher là bắt buộc và tối đa 100 ký tự.');
                }
                $rule['voucher'] = $voucher;
                $rule['quantity'] = promotionQuantity($row['quantity'] ?? null);
                break;
            default:
                throw new InvalidArgumentException('Loại ưu đãi không hợp lệ.');
        }
        $rules[] = $rule;
    }
    return $rules;
}

function handlePromotionsPage(PDO $pdo): array
{
    requireAuth();

    $account = getCurrentAccount() ?? [];
    $canManage = ($account['role'] ?? '') === 'QUANTRIVIEN';
    $model = new PromotionModel($pdo);
    $types = array_map(static fn ($type) => $type[2], PromotionModel::TYPES);
    $filter = promotionText($_GET['filter'] ?? $_GET['tab'] ?? '');
    $filter = isset($types[$filter]) ? $filter : '';
    $programId = promotionText($_GET['selected'] ?? $_GET['program'] ?? '');
    $action = promotionText($_GET['action'] ?? '');
    if (!in_array($action, ['create', 'edit_program', 'add_rules', 'edit_rule'], true)) {
        $action = '';
    }
    if (!$canManage) {
        $action = '';
    }
    $ruleId = promotionText($_GET['rule'] ?? '');
    $ruleType = promotionText($_GET['type'] ?? $filter);
    $today = (new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh')))->format('Y-m-d');
    $error = '';
    $programs = array_column($model->getPrograms(), null, 'ID_maCTKM');
    $activeProgramCount = count(array_filter(
        $programs,
        static fn (array $program): bool => (int) $program['trangThai'] === 1
    ));

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$canManage) {
        http_response_code(403);
        $error = 'Nhân viên chỉ có quyền xem chương trình khuyến mãi.';
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $operation = promotionText($_POST['operation'] ?? '');
        $id = promotionText($_POST['program_id'] ?? '');
        $ruleId = promotionText($_POST['rule_id'] ?? '');
        $ruleType = promotionText($_POST['rule_type'] ?? $ruleType);
        try {
            appVerifyCsrfToken($_POST['csrf_token'] ?? null);
            if ($operation !== 'create' && !isset($programs[$id])) {
                throw new InvalidArgumentException('Không tìm thấy chương trình.');
            }
            $return = ['selected' => $id] + ($filter === '' ? [] : ['filter' => $filter]);
            switch ($operation) {
                case 'create':
                case 'add_rules':
                    $rows = $_POST['rules'] ?? [];
                    if (!is_array($rows)) {
                        throw new InvalidArgumentException('Danh sách ưu đãi không hợp lệ.');
                    }
                    $rules = promotionRulesInput($rows, $operation === 'add_rules' ? $filter : '');
                    if ($operation === 'create') {
                        $program = promotionProgramInput($_POST);
                        $program['status'] = promotionStatus($_POST['status'] ?? '');
                        $id = $model->create($program, $rules);
                        appRedirectWithFlash('promotions', 'Đã thêm chương trình khuyến mãi.', ['selected' => $id]);
                    }
                    if (!$rules) {
                        throw new InvalidArgumentException('Vui lòng thêm ít nhất một ưu đãi hợp lệ.');
                    }
                    $model->addRules($id, $rules, $today);
                    appRedirectWithFlash('promotions', 'Đã thêm ưu đãi vào chương trình.', $return);
                    break;
                case 'edit_program':
                    $model->updateProgram($id, promotionProgramInput($_POST));
                    appRedirectWithFlash('promotions', 'Đã cập nhật chương trình.', $return);
                    break;
                case 'program_status':
                    $status = promotionStatus($_POST['status'] ?? '');
                    $model->updateProgramStatus($id, $status);
                    appRedirectWithFlash('promotions', $status ? 'Đã mở khóa chương trình.' : 'Đã khóa chương trình.', $return);
                    break;
                case 'delete_program':
                    $model->deleteProgram($id);
                    appRedirectWithFlash('promotions', 'Đã xóa chương trình khuyến mãi.');
                    break;
                case 'edit_rule':
                case 'rule_status':
                    if ($ruleType === 'product' || $ruleType === 'invoice') {
                        $ruleId = (string) appPositiveId($ruleId, 'Mã ưu đãi');
                    }
                    if (!isset($types[$ruleType]) || $ruleId === '' || !$model->getRules($ruleType, $id, $ruleId)) {
                        throw new InvalidArgumentException('Không tìm thấy ưu đãi.');
                    }
                    if ($operation === 'rule_status') {
                        $values = ['status' => promotionStatus($_POST['status'] ?? '')];
                    } else {
                        $values = ['percent' => promotionPercent($_POST['percent'] ?? '')];
                        if ($ruleType === 'voucher') {
                            $values['quantity'] = promotionQuantity($_POST['quantity'] ?? null);
                            $values['remaining'] = promotionQuantity($_POST['remaining'] ?? null, 0);
                            $values['original'] = promotionQuantity($_POST['original'] ?? null, 0);
                            if ($values['remaining'] > $values['quantity']) {
                                throw new InvalidArgumentException('Số lượt còn lại không được lớn hơn tổng số lượt.');
                            }
                        }
                    }
                    $model->updateRule($ruleType, $id, $ruleId, $values);
                    appRedirectWithFlash('promotions', 'Đã cập nhật ưu đãi.', $return);
                    break;
                default:
                    throw new InvalidArgumentException('Thao tác khuyến mãi không hợp lệ.');
            }
        } catch (PDOException $exception) {
            error_log('Promotion operation failed: ' . $exception->getMessage());
            $error = 'Không thể lưu thay đổi khuyến mãi.';
        } catch (InvalidArgumentException | DomainException | RuntimeException $exception) {
            $error = $exception->getMessage();
        }
    }

    $selected = $programs[$programId] ?? reset($programs);
    $canAddRules = $canManage && $selected && (int) $selected['trangThai'] === 1 && $selected['ngayKT'] >= $today;
    $rules = [];
    if ($selected) {
        foreach ($filter === '' ? array_keys($types) : [$filter] as $type) {
            $rules[$type] = $model->getRules($type, $selected['ID_maCTKM']);
        }
    }
    $formProgramId = promotionText($_GET['item'] ?? $programId);
    $editRule = $action === 'edit_rule' && isset($types[$ruleType]) && $formProgramId !== '' && $ruleId !== ''
        ? ($model->getRules($ruleType, $formProgramId, $ruleId)[0] ?? null)
        : null;
    $editProgram = $action === 'edit_program' ? ($programs[$formProgramId] ?? null) : null;
    if (($action === 'edit_rule' && !$editRule) || ($action === 'edit_program' && !$editProgram)) {
        $error = $error ?: 'Không tìm thấy mục cần cập nhật.';
        $action = '';
    }
    if ($action === 'add_rules' && !$canAddRules) {
        $error = $error ?: 'Chỉ thêm ưu đãi vào chương trình đang mở và chưa hết hạn.';
        $action = '';
    }
    $needsProducts = $action === 'create' || ($action === 'add_rules' && ($filter === '' || $filter === 'product'));

    return [
        'promoTypes' => $types, 'promoRuleType' => $ruleType, 'promoPrograms' => $programs, 'promoFilter' => $filter,
        'promoSelected' => $selected, 'promoDetails' => $rules,
        'promoAction' => $action, 'promoEditProgram' => $editProgram, 'promoEditRule' => $editRule,
        'promoCanManage' => $canManage,
        'promoCanAddRules' => $canAddRules, 'promoToday' => $today,
        'promoActiveProgramCount' => $activeProgramCount,
        'promoProducts' => $needsProducts ? $model->getProducts() : [],
        'promoError' => $error, 'promoMessage' => appConsumeFlash(), 'csrfToken' => appCsrfToken(),
    ];
}
