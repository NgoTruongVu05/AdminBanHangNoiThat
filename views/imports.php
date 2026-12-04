<!-- Imports View - Nhập kho nội thất -->
<div class="toolbar">
    <input class="search" id="search" placeholder="Tìm phiếu nhập...">
    <select id="import-filter">
        <option value="">Tất cả trạng thái</option>
    </select>
    <div class="spacer"></div>
    <button class="btn" id="add-btn"><span class="material-symbols-outlined" aria-hidden="true">add</span><span>Phiếu nhập mới</span></button>
</div>

<section class="view-card">
    <h2>Phiếu nhập kho nội thất</h2>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Mã phiếu</th>
                    <th>Ngày nhập</th>
                    <th>Nhà cung cấp</th>
                    <th>Tổng tiền</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody id="imports-body">
                <!-- Imports will be rendered by JavaScript -->
            </tbody>
        </table>
    </div>
</section>