<?php
/**
 * @var array<int, array<string, mixed>> $imports
 * @var string $importSearch
 * @var string $importSearchBy
 * @var string $importStatus
 * @var string $importAction
 * @var array<string, mixed>|null $importForm
 * @var array<int, array<string, mixed>> $importFormItems
 * @var array<int, array<string, mixed>> $importProducts
 * @var array<int, array<string, mixed>> $importSuppliers
 * @var array<string, mixed>|null $selectedReceipt
 * @var string $importError
 * @var string $importMessage
 * @var string $csrfToken
 */
$formatMoney = static function ($amount) {
    return number_format((float) $amount, 0, ',', '.') . ' ₫';
};
$statusLabels = [0 => ['Đang nhập', 'warn'], 1 => ['Đã hoàn tất', 'green']];
?>
<?php if ($importMessage !== ''): ?>
    <div class="backend-notice" role="status"><?= appEscape($importMessage) ?></div>
<?php endif; ?>
<?php if ($importError !== ''): ?>
    <div class="backend-notice backend-error" role="alert"><?= appEscape($importError) ?></div>
<?php endif; ?>

<div class="toolbar">
    <form class="backend-filter inventory-filter" method="get" action="index.php">
        <input type="hidden" name="page" value="imports">
        <input class="search" name="search" value="<?= appEscape($importSearch) ?>" placeholder="Tìm theo mã phiếu hoặc nhà cung cấp...">
        <select name="search_by" aria-label="Tìm theo mã phiếu hoặc nhà cung cấp">
            <option value="all"<?= $importSearchBy === 'all' ? ' selected' : '' ?>>Mã và NCC</option>
            <option value="id"<?= $importSearchBy === 'id' ? ' selected' : '' ?>>Mã phiếu</option>
            <option value="supplier"<?= $importSearchBy === 'supplier' ? ' selected' : '' ?>>Nhà cung cấp</option>
        </select>
        <select name="status" aria-label="Lọc trạng thái phiếu nhập">
            <option value="">Tất cả trạng thái</option>
            <option value="0"<?= $importStatus === '0' ? ' selected' : '' ?>>Đang nhập</option>
            <option value="1"<?= $importStatus === '1' ? ' selected' : '' ?>>Đã hoàn tất</option>
        </select>
    </form>
    <div class="spacer"></div>
    <a class="btn" href="index.php?page=imports&amp;action=create"><span class="material-symbols-outlined" aria-hidden="true">add</span><span>Tạo phiếu nhập</span></a>
</div>

<div class="imports-excel-toolbar">
    <a class="btn alt" href="index.php?page=imports&amp;action=excel-template">
        <span class="material-symbols-outlined" aria-hidden="true">download</span>
        <span>Tải mẫu Excel</span>
    </a>
    <a class="btn alt" href="index.php?page=imports&amp;action=export-excel&amp;search=<?= rawurlencode($importSearch) ?>&amp;search_by=<?= rawurlencode($importSearchBy) ?>&amp;status=<?= rawurlencode($importStatus) ?>">
        <span class="material-symbols-outlined" aria-hidden="true">table_view</span>
        <span>Xuất Excel</span>
    </a>
    <form class="imports-excel-upload" method="post" action="index.php?page=imports" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= appEscape($csrfToken) ?>">
        <input type="hidden" name="operation" value="import-excel">
        <label class="imports-excel-file">
            <span class="material-symbols-outlined" aria-hidden="true">attach_file</span>
            <span data-excel-file-name>Chọn tệp .xlsx</span>
            <input type="file" name="excel_file" accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required>
        </label>
        <button class="btn" type="submit">
            <span class="material-symbols-outlined" aria-hidden="true">upload</span>
            <span>Nhập Excel</span>
        </button>
    </form>
    <p class="imports-excel-help">Workbook có 2 sheet dữ liệu theo CSDL và 1 sheet hướng dẫn. PHIEUNHAP chứa thông tin chung của phiếu; CHITIETPHIEUNHAP chứa từng sản phẩm, số lượng, đơn giá nhập và thành tiền. Lặp lại ID phiếu ở sheet chi tiết để thêm nhiều sản phẩm. Tên phải khớp ID; tổng tiền phải bằng tổng chi tiết. Hệ thống tự tạo ID phiếu mới; cần duyệt phiếu trên web để cập nhật tồn kho.</p>
</div>

<?php if (in_array($importAction, ['create', 'edit'], true) && $importForm !== null): ?>
    <div class="modal-backdrop backend-modal-backdrop">
      <section class="modal backend-modal backend-import-modal" role="dialog" aria-modal="true" aria-labelledby="import-modal-title">
        <div class="backend-modal-heading">
            <h2 id="import-modal-title"><?= $importForm['ID_phieuNhap'] ? 'Cập nhật phiếu nhập' : 'Tạo phiếu nhập' ?></h2>
            <a class="backend-modal-close material-symbols-outlined" href="index.php?page=imports" aria-label="Đóng">close</a>
        </div>
        <form method="post" action="index.php?page=imports" class="backend-form" id="import-form">
            <input type="hidden" name="csrf_token" value="<?= appEscape($csrfToken) ?>">
            <input type="hidden" name="operation" value="save">
            <input type="hidden" name="id" value="<?= appEscape($importForm['ID_phieuNhap'] ?? '') ?>">
            <div class="backend-fields">
                <label>Ngày nhập
                    <input type="date" name="ngayNhap" required value="<?= appEscape($importForm['ngayNhap'] ?? '') ?>">
                </label>
                <label>Nhà cung cấp
                    <select name="ID_nhaCungCap" required>
                        <option value="">Chọn nhà cung cấp</option>
                        <?php foreach ($importSuppliers as $supplier): ?>
                            <option value="<?= (int) $supplier['ID_nhaCungCap'] ?>"<?= (string) ($importForm['ID_nhaCungCap'] ?? '') === (string) $supplier['ID_nhaCungCap'] ? ' selected' : '' ?>>
                                <?= appEscape($supplier['tenNhaCungCap']) ?><?= $importAction === 'edit' && (int) $supplier['trangThai'] !== 1 ? ' (Nhà cung cấp đang bị khóa)' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
            </div>
            <h3>Sản phẩm nhập</h3>
            <div class="backend-import-rows" id="import-items">
                <?php foreach ($importFormItems as $item): ?>
                    <div class="backend-import-row">
                        <label>Sản phẩm
                            <select name="product_id[]" required<?= empty($importForm['ID_nhaCungCap']) ? ' disabled' : '' ?>>
                                <option value="">Chọn sản phẩm</option>
                                <?php foreach ($importProducts as $product): ?>
                                    <option value="<?= (int) $product['ID_sanPham'] ?>" data-supplier-id="<?= (int) $product['ID_nhaCungCap'] ?>"<?= (string) ($item['ID_sanPham'] ?? '') === (string) $product['ID_sanPham'] ? ' selected' : '' ?>>
                                        <?= appEscape($product['tenSanPham']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label>Số lượng
                            <input type="number" name="quantity[]" min="1" step="1" required value="<?= appEscape($item['soLuong'] ?? '') ?>">
                        </label>
                        <label>Đơn giá
                            <input type="number" name="unit_price[]" min="1" step="0.01" required value="<?= appEscape($item['donGia'] ?? '') ?>">
                        </label>
                        <button class="icon-btn danger" type="button" data-remove-item aria-label="Xóa sản phẩm">
                            <span class="material-symbols-outlined" aria-hidden="true">close</span>
                        </button>
                    </div>
                <?php endforeach; ?>
            </div>
            <template id="import-item-template">
                <div class="backend-import-row">
                    <label>Sản phẩm
                        <select name="product_id[]" required disabled>
                            <option value="">Chọn sản phẩm</option>
                            <?php foreach ($importProducts as $product): ?>
                                <option value="<?= (int) $product['ID_sanPham'] ?>" data-supplier-id="<?= (int) $product['ID_nhaCungCap'] ?>"><?= appEscape($product['tenSanPham']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>Số lượng
                        <input type="number" name="quantity[]" min="1" step="1" required>
                    </label>
                    <label>Đơn giá
                        <input type="number" name="unit_price[]" min="1" step="0.01" required>
                    </label>
                    <button class="icon-btn danger" type="button" data-remove-item aria-label="Xóa sản phẩm">
                        <span class="material-symbols-outlined" aria-hidden="true">close</span>
                    </button>
                </div>
            </template>
            <button class="btn alt" id="add-import-item" type="button">Thêm sản phẩm</button>
            <div class="backend-form-actions">
                <a class="btn alt" href="index.php?page=imports">Hủy</a>
                <button class="btn" type="submit">Lưu phiếu nhập</button>
            </div>
        </form>
      </section>
    </div>
<?php endif; ?>

<section class="master-detail inventory-layout imports-layout">
    <div class="master-list view-card">
        <div class="table-wrap master-table-wrap">
            <table class="data-table master-table">
                <thead>
                    <tr>
                        <th>Mã phiếu</th>
                        <th>Nhà cung cấp</th>
                        <th>Ngày nhập</th>
                        <th>Tổng tiền</th>
                        <th>Trạng thái</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody id="imports-body">
                    <?php if (!$imports): ?>
                        <tr><td colspan="6" class="backend-empty">Không có phiếu nhập phù hợp.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($imports as $receipt): ?>
                        <?php
                        $receiptId = (int) $receipt['ID_phieuNhap'];
                        $receiptStatus = (int) $receipt['trangThai'];
                        $statusInfo = $statusLabels[$receiptStatus] ?? ['Không xác định', ''];
                        ?>
                        <tr
                            class="<?= $selectedReceipt && (int) $selectedReceipt['ID_phieuNhap'] === $receiptId ? 'active' : '' ?>"
                            data-import-url="index.php?page=imports&amp;id=<?= $receiptId ?>"
                            tabindex="0"
                            title="Chọn dòng để xem chi tiết phiếu nhập <?= $receiptId ?>">
                            <td>
                                <a class="code backend-receipt-link" href="index.php?page=imports&amp;id=<?= $receiptId ?>"><?= $receiptId ?></a>
                            </td>
                            <td class="backend-supplier-cell">
                                <a class="backend-receipt-link" href="index.php?page=imports&amp;id=<?= $receiptId ?>">
                                    <strong><?= appEscape($receipt['tenNhaCungCap'] ?? '—') ?></strong>
                                </a>
                                <span><?= (int) $receipt['soMatHang'] ?> mặt hàng</span>
                            </td>
                            <td><?= appEscape($receipt['ngayNhap']) ?></td>
                            <td class="money"><?= $formatMoney($receipt['tongTienHienThi']) ?></td>
                            <td><span class="tag <?= appEscape($statusInfo[1]) ?>"><?= appEscape($statusInfo[0]) ?></span></td>
                            <td class="actions">
                                <?php if ($receiptStatus === 0): ?>
                                    <a class="icon-btn" href="index.php?page=imports&amp;action=edit&amp;id=<?= $receiptId ?>" aria-label="Sửa phiếu nhập">
                                        <span class="material-symbols-outlined" aria-hidden="true">edit</span>
                                    </a>
                                    <form class="backend-inline-form" method="post" action="index.php?page=imports" data-confirm="Duyệt phiếu nhập này? Tồn kho sẽ được cập nhật.">
                                        <input type="hidden" name="csrf_token" value="<?= appEscape($csrfToken) ?>">
                                        <input type="hidden" name="operation" value="approve">
                                        <input type="hidden" name="id" value="<?= $receiptId ?>">
                                        <button class="icon-btn" type="submit" aria-label="Duyệt phiếu nhập">
                                            <span class="material-symbols-outlined" aria-hidden="true">check_circle</span>
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="backend-no-action">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <section class="detail-panel view-card backend-receipt-panel">
        <?php if ($selectedReceipt): ?>
            <?php $selectedTotal = array_sum(array_column($selectedReceipt['items'], 'thanhTien')); ?>
            <div class="table-wrap backend-detail-table-wrap">
                <table class="data-table backend-detail-table">
                    <thead><tr><th aria-label="Loại sản phẩm"></th><th>Sản phẩm</th><th>Số lượng</th><th>Đơn giá</th><th>Thành tiền</th></tr></thead>
                    <tbody>
                        <?php foreach ($selectedReceipt['items'] as $item): ?>
                            <tr>
                                <td class="backend-product-icon"><span class="material-symbols-outlined" aria-hidden="true">deployed_code</span></td>
                                <td class="backend-product-name"><?= appEscape($item['tenSanPham']) ?></td>
                                <td><span class="backend-quantity"><?= (int) $item['soLuong'] ?></span></td>
                                <td class="money"><?= $formatMoney($item['donGia']) ?></td>
                                <td class="money"><?= $formatMoney($item['thanhTien']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$selectedReceipt['items']): ?>
                            <tr><td colspan="5" class="backend-empty">Phiếu nhập chưa có sản phẩm.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="backend-receipt-total"><strong>Tổng tiền thanh toán</strong><strong><?= $formatMoney($selectedTotal) ?></strong></div>
        <?php else: ?>
            <div class="detail-placeholder">
                <span class="material-symbols-outlined" aria-hidden="true">description</span>
                <h2>Chọn một phiếu nhập</h2>
                <p>Thông tin chi tiết sẽ hiển thị tại đây.</p>
            </div>
        <?php endif; ?>
    </section>
</section>
