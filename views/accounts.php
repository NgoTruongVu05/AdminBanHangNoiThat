<!-- Accounts View - Quản lý tài khoản -->
<div class="toolbar">
    <input class="search" id="search" placeholder="Tìm theo tên đăng nhập...">
    <select id="account-filter">
        <option value="">Tất cả trạng thái</option>
    </select>
    <div class="spacer"></div>
    <button class="btn" id="add-btn"><span class="material-symbols-outlined" aria-hidden="true">add</span><span>Thêm tài khoản</span></button>
</div>

<section class="view-card">
    <h2>Quản lý tài khoản quản trị hệ thống</h2>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Tên đăng nhập</th>
                    <th>Vai trò</th>
                    <th>Họ và tên</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody id="accounts-body">
                <!-- Accounts will be rendered by JavaScript -->
                <!-- Sample data row for demonstration -->
                <tr>
                    <td>1</td>
                    <td>admin</td>
                    <td>Quản trị viên</td>
                    <td>Administrator</td>
                    <td><span class="tag green">Hoạt động</span></td>
                    <td>
                        <button class="icon-btn" title="Sửa">✎</button>
                        <button class="icon-btn danger" title="Xóa">🗑</button>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</section>