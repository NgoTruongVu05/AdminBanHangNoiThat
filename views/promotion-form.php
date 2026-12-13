<?php
/**
 * @var array<string, string> $promoTypes
 * @var string $promoRuleType
 * @var string $promoFilter
 * @var string $promoAction
 * @var array<string, mixed>|null $promoSelected
 * @var array<string, mixed>|null $promoEditProgram
 * @var array<string, mixed>|null $promoEditRule
 * @var array<int, array<string, mixed>> $promoProducts
 * @var string $promoError
 * @var int $promoActiveProgramCount
 * @var string $csrfToken
 * @var Closure $promoUrl
 */
$creating = $promoAction === 'create';
$addingRules = $promoAction === 'add_rules';
$fixedType = $addingRules ? $promoFilter : '';
$editingProgram = $promoAction === 'edit_program';
$hasRuleRows = $creating || $addingRules;
$posted = $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['operation'] ?? null) === $promoAction ? $_POST : [];
$title = match ($promoAction) {
    'create' => 'Thêm chương trình khuyến mãi',
    'edit_program' => 'Cập nhật chương trình khuyến mãi',
    'add_rules' => $fixedType === '' ? 'Thêm ưu đãi' : 'Thêm CTKM ' . mb_strtolower($promoTypes[$fixedType]),
    'edit_rule' => 'Cập nhật CTKM ' . mb_strtolower($promoTypes[$promoRuleType]),
};
$formValue = static fn (string $key, $default = '') => appEscape(promotionText($posted[$key] ?? $default));
$renderRule = static function ($index, array $row) use ($promoTypes, $promoProducts, $fixedType): void {
    $type = $fixedType ?: promotionText($row['type'] ?? 'product');
    $type = isset($promoTypes[$type]) ? $type : 'product';
    $field = static fn (string $key) => appEscape(promotionText($row[$key] ?? ''));
    $name = 'rules[' . $index . ']';
    ?>
    <fieldset class="backend-fields promo-form-rule" data-promotion-rule>
        <legend>Ưu đãi</legend>
        <?php if ($fixedType === ''): ?>
            <label>Loại ưu đãi
                <select name="<?= $name ?>[type]" data-promo-rule-type>
                    <?php foreach ($promoTypes as $key => $label): ?>
                        <option value="<?= $key ?>"<?= $type === $key ? ' selected' : '' ?>><?= $label ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        <?php endif; ?>
        <?php if ($fixedType === '' || $type === 'product'): ?>
            <label data-promo-rule-field="product"<?= $type !== 'product' ? ' hidden' : '' ?>>Sản phẩm
                <select name="<?= $name ?>[product]" required<?= $type !== 'product' ? ' disabled' : '' ?>>
                    <option value="">Chọn sản phẩm</option>
                    <?php foreach ($promoProducts as $product): ?>
                        <option value="<?= (int) $product['ID_sanPham'] ?>"<?= (string) $product['ID_sanPham'] === $field('product') ? ' selected' : '' ?>><?= appEscape($product['tenSanPham']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        <?php endif; ?>
        <?php if ($fixedType === '' || $type === 'invoice'): ?>
            <label data-promo-rule-field="invoice"<?= $type !== 'invoice' ? ' hidden' : '' ?>>Tổng hóa đơn tối thiểu (₫)
                <input name="<?= $name ?>[minimum]" type="number" min="0.01" step="0.01" value="<?= $field('minimum') ?>" required<?= $type !== 'invoice' ? ' disabled' : '' ?>>
            </label>
        <?php endif; ?>
        <?php if ($fixedType === '' || $type === 'voucher'): ?>
            <label data-promo-rule-field="voucher"<?= $type !== 'voucher' ? ' hidden' : '' ?>>Mã voucher
                <input name="<?= $name ?>[voucher]" maxlength="100" value="<?= $field('voucher') ?>" required<?= $type !== 'voucher' ? ' disabled' : '' ?>>
            </label>
            <label data-promo-rule-field="voucher"<?= $type !== 'voucher' ? ' hidden' : '' ?>>Số lượt
                <input name="<?= $name ?>[quantity]" type="number" min="1" step="1" value="<?= $field('quantity') ?>" required<?= $type !== 'voucher' ? ' disabled' : '' ?>>
            </label>
        <?php endif; ?>
        <label>Mức giảm (%)
            <input name="<?= $name ?>[percent]" type="number" min="0.01" max="100" step="0.01" value="<?= $field('percent') ?>" required>
        </label>
        <button class="icon-btn danger promo-remove-rule" type="button" data-remove-promo-rule aria-label="Bỏ ưu đãi"><span class="material-symbols-outlined" aria-hidden="true">delete</span></button>
    </fieldset>
    <?php
};
$formRows = $hasRuleRows && is_array($posted['rules'] ?? null) ? array_values(array_filter($posted['rules'], 'is_array')) : [];
if ($addingRules && !$formRows) {
    $formRows[] = [];
}
?>
<div class="modal-backdrop backend-modal-backdrop">
    <section class="modal backend-modal promo-form-modal" role="dialog" aria-modal="true" aria-labelledby="promo-form-title">
        <div class="backend-modal-heading">
            <h2 id="promo-form-title"><?= appEscape($title) ?></h2>
            <a class="backend-modal-close material-symbols-outlined" href="<?= appEscape($promoUrl()) ?>" aria-label="Đóng">close</a>
        </div>
        <?php if ($promoError !== ''): ?>
            <p class="form-message error" role="alert"><?= appEscape($promoError) ?></p>
        <?php elseif ($creating && $promoActiveProgramCount >= 2): ?>
            <p class="form-message error" role="alert">Đã có 2 chương trình khuyến mãi đang hoạt động. Không thể thêm chương trình mới ở trạng thái hoạt động; hãy khóa một chương trình trước.</p>
        <?php endif; ?>
        <form class="backend-form" id="promotion-form" method="post">
            <input type="hidden" name="csrf_token" value="<?= appEscape($csrfToken) ?>">
            <input type="hidden" name="operation" value="<?= $promoAction ?>">
            <?php if ($editingProgram || $promoEditRule): ?>
                <input type="hidden" name="program_id" value="<?= appEscape(($promoEditProgram ?? $promoEditRule)['ID_maCTKM']) ?>">
            <?php endif; ?>
            <?php if ($creating || $editingProgram): ?>
                <div class="backend-fields">
                    <label class="backend-field-wide">Tên chương trình
                        <input name="name" maxlength="255" value="<?= $formValue('name', $promoEditProgram['tenCTKM'] ?? '') ?>" required>
                    </label>
                    <label>Ngày bắt đầu
                        <input name="starts" type="date" value="<?= $formValue('starts', $promoEditProgram['ngayBD'] ?? '') ?>" required>
                    </label>
                    <label>Ngày kết thúc
                        <input name="ends" type="date" value="<?= $formValue('ends', $promoEditProgram['ngayKT'] ?? '') ?>" required>
                    </label>
                    <?php if ($creating): ?>
                        <label>Trạng thái
                            <select name="status">
                                <option value="1">Đang hoạt động</option>
                                <option value="0"<?= $formValue('status') === '0' ? ' selected' : '' ?>>Bị khóa</option>
                            </select>
                        </label>
                    <?php endif; ?>
                    <label class="backend-field-wide">Ghi chú
                        <textarea name="note" rows="2"><?= $formValue('note', $promoEditProgram['ghiChu'] ?? '') ?></textarea>
                    </label>
                </div>
            <?php elseif ($addingRules): ?>
                <input type="hidden" name="program_id" value="<?= appEscape($promoSelected['ID_maCTKM']) ?>">
                <p>Chương trình <strong><?= appEscape($promoSelected['tenCTKM']) ?></strong></p>
            <?php elseif ($promoEditRule): ?>
                <input type="hidden" name="rule_id" value="<?= appEscape($promoEditRule['ruleId']) ?>">
                <input type="hidden" name="rule_type" value="<?= $promoRuleType ?>">
                <div class="backend-fields">
                    <label>Mức giảm (%)
                        <input name="percent" type="number" min="0.01" max="100" step="0.01" value="<?= $formValue('percent', $promoEditRule['phanTram']) ?>" required>
                    </label>
                    <?php if ($promoRuleType === 'voucher'): ?>
                        <input type="hidden" name="original" value="<?= $formValue('original', $promoEditRule['remaining']) ?>">
                        <label>Số lượt
                            <input name="quantity" type="number" min="1" step="1" value="<?= $formValue('quantity', $promoEditRule['quantity']) ?>" required>
                        </label>
                        <label>Số lượt còn lại
                            <input name="remaining" type="number" min="0" step="1" value="<?= $formValue('remaining', $promoEditRule['remaining']) ?>" required>
                        </label>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            <?php if ($hasRuleRows): ?>
                <div class="promo-form-rules">
                    <div id="promotion-rule-list">
                        <?php foreach ($formRows as $index => $row): ?>
                            <?php $renderRule($index, $row); ?>
                        <?php endforeach; ?>
                    </div>
                    <template id="promotion-rule-template"><?php $renderRule('NEW_RULE', []); ?></template>
                    <button type="button" class="btn alt" id="add-promotion-rule"><span class="material-symbols-outlined" aria-hidden="true">add</span> Thêm ưu đãi</button>
                </div>
            <?php endif; ?>
            <div class="backend-form-actions">
                <a class="btn alt" href="<?= appEscape($promoUrl()) ?>">Hủy</a>
                <button type="submit" class="btn">Lưu</button>
            </div>
        </form>
    </section>
</div>
