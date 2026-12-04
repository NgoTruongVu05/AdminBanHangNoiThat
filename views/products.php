<!-- Products View - Quản lý sản phẩm nội thất -->
<div class="toolbar">
    <input class="search" id="search" placeholder="Tìm theo mã hoặc tên sản phẩm...">
    <select id="product-filter">
        <option value="">Tất cả trạng thái</option>
    </select>
    <div class="spacer"></div>
    <button class="btn" id="add-btn"><span class="material-symbols-outlined" aria-hidden="true">add</span><span>Thêm sản phẩm</span></button>
</div>

<section class="view-card">
    <h2>Quản lý sản phẩm nội thất</h2>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Mã sản phẩm</th>
                    <th>Tên sản phẩm</th>
                    <th>Loại sản phẩm</th>
                    <th>Kiểu dáng</th>
                    <th>Số lượng</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody id="products-body">
                <!-- Products will be rendered by JavaScript -->
            </tbody>
        </table>
    </div>
</section>