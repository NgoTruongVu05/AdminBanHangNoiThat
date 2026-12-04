<!-- Customers View - Khách hàng & địa chỉ -->
<div class="toolbar">
    <input class="search" id="search" placeholder="Tìm theo tên khách hàng...">
    <select id="customer-filter">
        <option value="">Tất cả trạng thái</option>
    </select>
    <div class="spacer"></div>
    <button class="btn" id="add-btn"><span class="material-symbols-outlined" aria-hidden="true">add</span><span>Thêm khách hàng</span></button>
</div>

<section class="view-card">
    <h2>Hồ sơ & sổ địa chỉ khách hàng</h2>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Mã khách</th>
                    <th>Tên khách hàng</th>
                    <th>Email</th>
                    <th>Số điện thoại</th>
                    <th>Địa chỉ</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody id="customers-body">
                <!-- Customers will be rendered by JavaScript -->
            </tbody>
        </table>
    </div>
</section>