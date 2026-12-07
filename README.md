# AdminBanHangNoiThat

## Cấu trúc

- `api/`: endpoint JSON.
- `controllers/`: bộ điều khiển PHP.
- `config/`: cấu hình kết nối cơ sở dữ liệu.
- `models/`: truy cập và xử lý dữ liệu.
- `views/`: giao diện PHP.
- `assets/css/`, `assets/js/`: stylesheet và JavaScript phía trình duyệt.
- `index.php`: điểm vào ứng dụng và xử lý đăng nhập.
- `views/login.php`: giao diện đăng nhập.

## Nhập / xuất Excel cho phiếu nhập

- Tải mẫu `.xlsx` ngay trên trang Nhập kho; mẫu chỉ gồm các cột bắt buộc: mã nhóm phiếu, ngày nhập, mã nhà cung cấp, mã sản phẩm, số lượng và đơn giá. Ngày nhập phải từ năm 2000 trở đi.
- Các dòng có cùng mã nhóm phiếu được gom thành một phiếu mới. Phiếu nhập từ Excel luôn ở trạng thái đang nhập; cần duyệt riêng để cập nhật tồn kho.
- Xuất Excel dùng cùng bộ lọc đang chọn trên trang.
- PHP cần bật `zip` và `SimpleXML`. Trên XAMPP, mở `php.ini`, bỏ dấu `;` trước `extension=zip`, đảm bảo `extension=simplexml` được bật, rồi khởi động lại Apache.
