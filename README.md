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

- Tải mẫu `.xlsx` ngay trên trang Nhập kho; workbook có hai sheet dữ liệu `PHIEUNHAP`, `CHITIETPHIEUNHAP` theo CSDL và một sheet `HUONGDAN`. Hai sheet dữ liệu có đủ cột theo bảng cùng tên nhà cung cấp/sản phẩm để đối chiếu ID.
- `ID_phieuNhap` trên sheet chi tiết liên kết đến sheet phiếu; khi nhập, ID trong file được ánh xạ sang ID tự tăng mới trong CSDL. Mỗi phiếu cần có chi tiết; `tongTien` phải bằng tổng `thanhTien`, và `thanhTien` phải bằng `soLuong * donGia`.
- Tên nhà cung cấp và tên sản phẩm trong file phải khớp ID tương ứng. Chỉ nhập phiếu có `trangThai = 0` (Đang nhập). Ngày nhập phải từ năm 2000 trở đi; phiếu cần được duyệt riêng trên web để cập nhật tồn kho.
- Xuất Excel dùng cùng bộ lọc đang chọn trên trang và xuất ra hai sheet theo cấu trúc CSDL.
- PHP cần bật `zip` và `SimpleXML`. Trên XAMPP, mở `php.ini`, bỏ dấu `;` trước `extension=zip`, đảm bảo `extension=simplexml` được bật, rồi khởi động lại Apache.
