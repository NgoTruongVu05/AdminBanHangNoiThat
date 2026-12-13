<?php
/**
 * @var array<string, string> $promoTypes
 * @var string $promoRuleType
 * @var array<string, array<string, mixed>> $promoPrograms
 * @var string $promoFilter
 * @var array<string, mixed>|null $promoSelected
 * @var array<string, array<int, array<string, mixed>>> $promoDetails
 * @var string $promoAction
 * @var array<string, mixed>|null $promoEditProgram
 * @var array<string, mixed>|null $promoEditRule
 * @var bool $promoCanManage
 * @var bool $promoCanAddRules
 * @var string $promoToday
 * @var int $promoActiveProgramCount
 * @var array<int, array<string, mixed>> $promoProducts
 * @var string $promoError
 * @var string $promoMessage
 * @var string $csrfToken
 */
$promoUrl = static function (array $query = []) use ($promoSelected, $promoFilter) {
    return 'index.php?' . http_build_query(array_filter(
        $query + ['page' => 'promotions', 'selected' => $promoSelected['ID_maCTKM'] ?? '', 'filter' => $promoFilter],
        static fn ($value) => $value !== ''
    ));
};
$display = static fn ($value) => appEscape(($value === null || $value === '') ? '—' : $value);
$money = static fn ($value) => $value === null ? '—' : number_format((float) $value, 0, ',', '.') . ' ₫';
$percent = static fn ($value) => $value === null ? '—' : rtrim(rtrim(number_format((float) $value, 2, ',', ''), '0'), ',') . '%';
$date = static fn ($value) => $value && $value !== '0000-00-00' ? appEscape(date('d/m/Y', strtotime($value))) : '—';
$programStatus = static function ($status, $starts, $ends) use ($promoToday): array {
    if ((int) ($status ?? 1) === 0) {
        return ['Bị khóa', 'locked'];
    }
    if (!$starts || !$ends || $starts === '0000-00-00' || $ends === '0000-00-00') {
        return ['Chưa đặt lịch', ''];
    }
    if ($ends < $promoToday) {
        return ['Đã hết hạn', ''];
    }
    return $starts > $promoToday ? ['Sắp bắt đầu', 'warn'] : ['Đang diễn ra', 'green'];
};
$ruleStatus = static function (array $rule, string $type) use ($programStatus): array {
    if ((int) ($rule['trangThai'] ?? 1) === 0) {
        return ['Bị khóa', 'locked'];
    }
    [$label, $color] = $programStatus($rule['programStatus'], $rule['ngayBD'], $rule['ngayKT']);
    if ($color === 'green' && $type === 'voucher' && (int) $rule['remaining'] <= 0) {
        return ['Hết lượt', ''];
    }
    return [$label, $color];
};
$showCondition = $promoFilter !== 'product';
$conditionHeading = ['invoice' => 'Đơn tối thiểu', 'voucher' => 'Lượt còn lại'][$promoFilter] ?? 'Điều kiện';
$ruleHeading = ['product' => 'Sản phẩm', 'voucher' => 'Mã voucher'][$promoFilter] ?? 'Ưu đãi';
$showForm = $promoCanManage && in_array($promoAction, ['create', 'edit_program', 'add_rules', 'edit_rule'], true);
?>
<?php if ($promoMessage !== ''): ?>
    <div class="backend-notice" role="status"><?= appEscape($promoMessage) ?></div>
<?php endif; ?>
<?php if ($promoError !== '' && !$showForm): ?>
    <div class="backend-notice backend-error" role="alert"><?= appEscape($promoError) ?></div>
<?php endif; ?>

<?php if ($promoCanManage): ?>
    <div class="toolbar">
        <a class="btn" href="<?= appEscape($promoUrl(['action' => 'create'])) ?>">
            <span class="material-symbols-outlined" aria-hidden="true">add</span> Thêm chương trình khuyến mãi
        </a>
    </div>
<?php endif; ?>

<section class="master-detail promotions-layout">
    <section class="master-list view-card" aria-labelledby="promotion-list-title">
        <div class="list-heading">
            <h2 id="promotion-list-title">Danh sách chương trình</h2>
            <span><?= count($promoPrograms) ?> chương trình</span>
        </div>
        <div class="table-wrap master-table-wrap" data-master-list="promotions">
            <table class="data-table master-table promo-program-table">
                <thead><tr><th scope="col">Chương trình</th><th scope="col">Thời gian</th><th scope="col">Trạng thái</th><?php if ($promoCanManage): ?><th scope="col">Thao tác</th><?php endif; ?></tr></thead>
                <tbody id="programs-body">
                    <?php if (!$promoPrograms): ?>
                        <tr><td colspan="<?= $promoCanManage ? 4 : 3 ?>" class="backend-empty">Chưa có chương trình khuyến mãi.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($promoPrograms as $program): ?>
                        <?php
                        $id = (string) $program['ID_maCTKM'];
                        $isSelected = $promoSelected && (string) $promoSelected['ID_maCTKM'] === $id;
                        [$statusLabel, $statusClass] = $programStatus($program['trangThai'], $program['ngayBD'], $program['ngayKT']);
                        $next = $statusClass === 'locked' ? 1 : 0;
                        $used = (bool) $program['hasBeenUsed'];
                        ?>
                        <tr class="<?= $isSelected ? 'active' : '' ?>">
                            <td>
                                <a class="promo-program-link" data-master-list-select href="<?= appEscape($promoUrl(['selected' => $id]) . '#promotion-detail') ?>"<?= $isSelected ? ' aria-current="true"' : '' ?>><?= $display($program['tenCTKM']) ?></a>
                                <div class="sub"><?= $display($id) ?> · <?= (int) $program['ruleCount'] ?> ưu đãi<?= $used ? ' · Đã sử dụng' : '' ?></div>
                            </td>
                            <td class="mono promo-period">
                                <span title="Ngày bắt đầu"><?= $date($program['ngayBD']) ?></span>
                                <span title="Ngày kết thúc"><?= $date($program['ngayKT']) ?></span>
                            </td>
                            <td><span class="tag <?= $statusClass ?>"><?= $statusLabel ?></span></td>
                            <?php if ($promoCanManage): ?>
                                <td><div class="promo-actions">
                                    <a class="icon-btn" href="<?= appEscape($promoUrl(['action' => 'edit_program', 'item' => $id, 'selected' => $id])) ?>" title="Sửa chương trình" aria-label="Sửa chương trình"><span class="material-symbols-outlined" aria-hidden="true">edit</span></a>
                                    <?php if (!$used || $next === 0): ?>
                                        <form class="backend-inline-form" method="post" action="<?= appEscape($promoUrl()) ?>" data-confirm="<?= $next ? 'Mở khóa' : 'Khóa' ?> chương trình này?">
                                            <input type="hidden" name="csrf_token" value="<?= appEscape($csrfToken) ?>">
                                            <input type="hidden" name="operation" value="program_status">
                                            <input type="hidden" name="program_id" value="<?= $display($id) ?>">
                                            <input type="hidden" name="status" value="<?= $next ?>">
                                            <button class="icon-btn" type="submit" title="<?= $next ? 'Mở khóa' : 'Khóa' ?> chương trình" aria-label="<?= $next ? 'Mở khóa' : 'Khóa' ?> chương trình"><span class="material-symbols-outlined" aria-hidden="true"><?= $next ? 'lock_open' : 'lock' ?></span></button>
                                        </form>
                                    <?php endif; ?>
                                    <?php if (!$used && (int) $program['isDeleted'] === 1 && (int) $program['ruleCount'] === 0): ?>
                                        <form class="backend-inline-form" method="post" action="<?= appEscape($promoUrl()) ?>" data-confirm="Xóa chương trình này?">
                                            <input type="hidden" name="csrf_token" value="<?= appEscape($csrfToken) ?>">
                                            <input type="hidden" name="operation" value="delete_program">
                                            <input type="hidden" name="program_id" value="<?= $display($id) ?>">
                                            <button class="icon-btn danger" type="submit" title="Xóa chương trình" aria-label="Xóa chương trình"><span class="material-symbols-outlined" aria-hidden="true">delete</span></button>
                                        </form>
                                    <?php endif; ?>
                                </div></td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
    <section class="detail-panel view-card" id="promotion-detail" aria-label="Chi tiết chương trình">
        <?php if ($promoSelected): ?>
            <?php [$selectedStatus] = $programStatus($promoSelected['trangThai'], $promoSelected['ngayBD'], $promoSelected['ngayKT']); ?>
            <div class="list-heading promo-detail-heading">
                <div>
                    <h2><?= $display($promoSelected['tenCTKM']) ?></h2>
                    <div class="sub"><?= $display($promoSelected['ID_maCTKM']) ?> · <?= $selectedStatus ?></div>
                </div>
                <?php if ($promoCanAddRules): ?>
                    <a class="btn" href="<?= appEscape($promoUrl(['action' => 'add_rules'])) ?>">
                        <span class="material-symbols-outlined" aria-hidden="true">add</span> Thêm ưu đãi
                    </a>
                <?php endif; ?>
            </div>
            <?php if ($promoSelected['ghiChu']): ?>
                <div class="detail-note"><p><?= $display($promoSelected['ghiChu']) ?></p></div>
            <?php endif; ?>
            <nav class="promo-detail-filters" aria-label="Lọc ưu đãi trong chương trình">
                <?php foreach (['' => 'Tất cả'] + $promoTypes as $type => $label): ?>
                    <a class="btn alt"
                       href="<?= appEscape($promoUrl(['filter' => $type]) . '#promotion-detail') ?>"
                       <?= $promoFilter === $type ? 'aria-current="true"' : '' ?>><?= appEscape($label) ?></a>
                <?php endforeach; ?>
            </nav>
            <div class="detail-table-wrap">
                <table class="data-table detail-table promo-rule-table<?= $showCondition ? ' has-condition' : '' ?>">
                    <thead><tr>
                        <th scope="col"><?= $ruleHeading ?></th>
                        <?php if ($showCondition): ?><th scope="col"><?= $conditionHeading ?></th><?php endif; ?>
                        <th scope="col">Mức giảm</th><th scope="col">Trạng thái</th><?php if ($promoCanManage): ?><th scope="col">Thao tác</th><?php endif; ?>
                    </tr></thead>
                    <tbody>
                        <?php if (!array_filter($promoDetails)): ?>
                            <tr><td colspan="<?= $showCondition ? ($promoCanManage ? 5 : 4) : ($promoCanManage ? 4 : 3) ?>" class="backend-empty"><?= $promoFilter === '' ? 'Chương trình chưa có ưu đãi.' : 'Chưa có ưu đãi thuộc loại này.' ?></td></tr>
                        <?php endif; ?>
                        <?php foreach ($promoDetails as $type => $rules): ?>
                            <?php foreach ($rules as $rule): ?>
                                <?php
                                [$statusLabel, $statusClass] = $ruleStatus($rule, $type);
                                $next = (int) ($rule['trangThai'] ?? 1) === 0 ? 1 : 0;
                                $toggleLabel = $next ? 'Mở khóa ưu đãi' : 'Khóa ưu đãi';
                                $condition = match ($type) {
                                    'invoice' => $money($rule['minimum']),
                                    'voucher' => (int) $rule['remaining'] . '/' . (int) $rule['quantity'] . ' lượt',
                                    default => '—',
                                };
                                if ($type === 'invoice' && $promoFilter === '' && $rule['minimum'] !== null) {
                                    $condition = 'Từ ' . $condition;
                                }
                                ?>
                                <tr>
                                    <td>
                                        <strong><?= $type === 'invoice' ? 'Giảm theo hóa đơn' : $display($rule['target']) ?></strong>
                                        <?php if ($promoFilter === '' && $type !== 'invoice'): ?><div class="sub"><?= $promoTypes[$type] ?></div><?php endif; ?>
                                    </td>
                                    <?php if ($showCondition): ?><td class="promo-condition"><?= $condition ?></td><?php endif; ?>
                                    <td class="mono"><?= $percent($rule['phanTram']) ?></td>
                                    <td><span class="tag <?= $statusClass ?>"><?= $statusLabel ?></span></td>
                                    <?php if ($promoCanManage): ?>
                                        <td><div class="promo-actions">
                                            <a class="icon-btn" title="Sửa ưu đãi" aria-label="Sửa ưu đãi" href="<?= appEscape($promoUrl([
                                                'action' => 'edit_rule', 'type' => $type, 'rule' => $rule['ruleId'],
                                            ])) ?>"><span class="material-symbols-outlined" aria-hidden="true">edit</span></a>
                                            <form class="backend-inline-form" method="post" action="<?= appEscape($promoUrl()) ?>" data-confirm="<?= $toggleLabel ?> này?">
                                                <input type="hidden" name="csrf_token" value="<?= appEscape($csrfToken) ?>">
                                                <input type="hidden" name="operation" value="rule_status">
                                                <input type="hidden" name="program_id" value="<?= $display($rule['ID_maCTKM']) ?>">
                                                <input type="hidden" name="rule_id" value="<?= $display($rule['ruleId']) ?>">
                                                <input type="hidden" name="rule_type" value="<?= $type ?>">
                                                <input type="hidden" name="status" value="<?= $next ?>">
                                                <button class="icon-btn" type="submit" title="<?= $toggleLabel ?>" aria-label="<?= $toggleLabel ?>"><span class="material-symbols-outlined" aria-hidden="true"><?= $next ? 'lock_open' : 'lock' ?></span></button>
                                            </form>
                                        </div></td>
                                    <?php endif; ?>
                                </tr>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="detail-placeholder"><h2>Chưa có chương trình để hiển thị.</h2></div>
        <?php endif; ?>
    </section>
</section>
<?php if ($showForm): ?>
    <?php require __DIR__ . '/promotion-form.php'; ?>
<?php endif; ?>
