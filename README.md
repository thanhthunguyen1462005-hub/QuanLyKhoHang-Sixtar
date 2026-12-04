# HỆ THỐNG QUẢN LÝ KHO NHÀ MÁY NƯỚC GIẢI KHÁT (COCA-COLA WMS)

> Ứng dụng mẫu quản lý kho nguyên liệu, bao bì và nước ngọt thành phẩm trên môi trường **XAMPP (PHP & MySQL)**.
> Hệ thống được thiết kế chuẩn hóa theo **20 Yêu cầu Chức năng (FR-01 -> FR-20)** và **12 Yêu cầu Phi chức năng (NFR-01 -> NFR-12)**.

> Dữ liệu minh họa tập trung vào quy trình sản xuất nước giải khát: đường/siro, nước cốt, CO₂ thực phẩm, bao bì chai/lon, kiểm định QA/QC và xuất thành phẩm theo FEFO. Đây là dữ liệu mẫu phục vụ học tập, không phải dữ liệu vận hành chính thức của Coca-Cola.

---

## 1. Cấu Trúc Thư Mục Dự Án (Project Structure)

```
c:\xampp\htdocs\QuanLyKhoHang\
├── assets/
│   ├── css/
│   │   └── style.css            # CSS giao diện Dashboard công nghiệp hiện đại
│   └── js/
│       └── main.js              # Xử lý sự kiện, giả lập đầu đọc máy quét Barcode, Toast
├── config/
│   ├── database.php             # Kết nối MySQL bằng PDO (Prepared Statements, Transaction)
│   └── constants.php            # Định nghĩa 9 Vai trò, 11 kho nước giải khát, Helper functions
├── database/
│   └── schema.sql               # File SQL đầy đủ các bảng và Seeder dữ liệu mẫu ban đầu
├── includes/
│   ├── header.php               # Head, Bootstrap 5.3, FontAwesome 6, Chart.js
│   ├── navbar.php               # Top Navbar, thông tin tài khoản và đăng xuất
│   ├── sidebar.php              # Menu được lọc theo quyền vai trò
│   └── footer.php               # Footer, script closing tags
├── auth/
│   ├── login.php                # Đăng nhập bằng tài khoản trong database
│   └── logout.php               # Đăng xuất qua POST có CSRF token
├── pages/
│   ├── dashboard/               # Dashboard theo vai trò
│   ├── warehouses/              # FR-02: 5 kho nguyên liệu/bao bì, 5 kho thành phẩm, 1 kho cách ly
│   ├── locations/               # FR-04: Kệ, ô chứa và sắp xếp nội bộ
│   ├── products/                # FR-03: SKU, barcode và lô hàng
│   ├── partners/                # FR-05: Nhà cung cấp và khách hàng
│   ├── po/                      # FR-06: Đơn mua hàng và yêu cầu nhận nguyên liệu
│   ├── sales_orders/            # FR-09: Đơn hàng khách hàng
│   ├── qaqc/                    # FR-06, FR-08, FR-11: Kiểm định lô hàng
│   ├── production_planning/     # Kế hoạch sản xuất và định mức BOM
│   ├── material_requests/       # Yêu cầu nguyên liệu từ kế hoạch/xưởng
│   ├── receipts/                # FR-06, FR-08: Nhập kho theo PO/yêu cầu và QC
│   ├── issues/                  # FR-07, FR-09: Xuất kho FEFO/FIFO theo chứng từ
│   ├── transfers/               # FR-10: Điều chuyển liên kho
│   ├── defective/               # FR-11: Hàng lỗi, hư hỏng và trả lại
│   ├── inventory/               # FR-12, FR-13, FR-14: Tra cứu tồn kho tức thời, cảnh báo Min/Max/Date
│   ├── audits/                  # FR-15: Kiểm kê, báo cáo, xác minh, phê duyệt và cân bằng tồn
│   ├── documents/               # FR-16, FR-19: Tra cứu chứng từ, phiếu nhập/xuất và trạng thái
│   ├── reports/                 # FR-17: Báo cáo quản trị từ số liệu database
│   ├── audit_logs/              # FR-18: Tra cứu nhật ký thao tác hệ thống
│   ├── users/                   # FR-20: Tài khoản và phân quyền
│   └── scanner/                 # NFR-10: Quét mã Barcode / QR Code bằng máy quét hoặc Camera
├── index.php                    # Trang chủ công khai; chuyển tới dashboard khi đã đăng nhập
└── README.md                    # Tài liệu hướng dẫn phân công và phát triển
```

## 2. Phạm Vi Yêu Cầu

### Yêu cầu chức năng

| Mã | Chức năng | Nội dung chính | Actor chính | Actor liên quan |
|---|---|---|---|---|
| FR-01 | Đăng nhập và phân quyền | Đăng nhập; giới hạn chức năng theo vai trò được cấp. | Người dùng được cấp tài khoản | Các actor sử dụng chức năng theo quyền |
| FR-02 | Quản lý hệ thống kho | Quản lý 5 kho nguyên liệu, 5 kho thành phẩm và kho hàng lỗi/trả về. | Quản lý kho | Ban Giám đốc xem thông tin |
| FR-03 | Quản lý hàng hóa | Quản lý SKU, Barcode/QR, tên, loại, đơn vị, lô, hạn dùng và định mức tồn. | Quản lý kho | Nhân viên kho, QA/QC, Mua hàng |
| FR-04 | Quản lý vị trí lưu trữ | Ghi nhận vị trí theo kho, khu vực, dãy, kệ, tầng/ô. | Nhân viên kho | Quản lý kho giám sát |
| FR-05 | Quản lý nhà cung cấp | Lưu thông tin nhà cung cấp và liên kết nguồn gốc với lô nguyên liệu. | Mua hàng | Quản lý kho tra cứu |
| FR-06 | Nhập nguyên liệu | Tiếp nhận PO, liên kết QC/QA; Thủ kho lập phiếu nhập theo yêu cầu đã được chỉ định kho và QC đạt; Quản lý kho duyệt trước khi cập nhật tồn. | Quản lý kho, Nhân viên kho | Mua hàng cung cấp PO; QA/QC kiểm định |
| FR-07 | Xuất nguyên liệu | Căn cứ kế hoạch sản xuất/yêu cầu xưởng; gợi ý FEFO/FIFO và lập phiếu xuất. | Quản lý kho, Nhân viên kho | Lập kế hoạch; Xưởng |
| FR-08 | Nhập thành phẩm | Nhận yêu cầu từ Xưởng; chỉ điều phối sau khi QA/QC xác nhận đạt. | Quản lý kho, Nhân viên kho | Xưởng; QA/QC |
| FR-09 | Xuất thành phẩm | Tiếp nhận đơn hàng, điều phối và lập phiếu giao khách hàng. | Quản lý kho, Nhân viên kho | Ban Giám đốc theo dõi |
| FR-10 | Điều chuyển kho | Lập phiếu và theo dõi điều chuyển nguyên liệu/thành phẩm nội bộ. | Quản lý kho, Nhân viên kho | — |
| FR-11 | Hàng lỗi và hàng trả về | Ghi nhận hàng lỗi/trả về; QA/QC xác nhận trước khi xử lý, tái đóng gói hoặc trả NCC. | Quản lý kho, Nhân viên kho, QA/QC | Xưởng; Mua hàng |
| FR-12 | Quản lý tồn kho | Chỉ cập nhật tồn sau khi phiếu hợp lệ được duyệt, chỉ định kho và đạt QC khi cần; không xuất quá tồn khả dụng hoặc ghi nhận trùng biến động. | Quản lý kho, Nhân viên kho | Ban Giám đốc, Lập kế hoạch |
| FR-13 | Cảnh báo tồn kho và hạn dùng | Cảnh báo tồn min/max, kho đầy và lô cận hạn. | Quản lý kho, Nhân viên kho | Ban Giám đốc, Mua hàng, Lập kế hoạch |
| FR-14 | Tìm kiếm hàng hóa | Tra cứu SKU, tên, lô, hạn dùng, kho, vị trí và nhà cung cấp theo phạm vi quyền. | Actor có quyền tra cứu | Người dùng được phân quyền |
| FR-15 | Kiểm kê và cân bằng | Ban Giám đốc tạo đợt và phê duyệt kết quả; hệ thống tự bắt đầu theo lịch; Quản lý kho lập biên bản, nhân viên kho/Thủ kho (Ban kiểm kê) nhập số đếm, rồi Quản lý kho xác minh. | Ban Giám đốc, Nhân viên kho/Thủ kho | Quản lý kho |
| FR-16 | Quản lý chứng từ | Lưu trữ và truy xuất phiếu nhập/xuất, yêu cầu, QA/QC và biên bản kiểm kê theo quyền. | Actor được cấp quyền | Người dùng truy xuất chứng từ liên quan |
| FR-17 | Báo cáo và thống kê | Dashboard Nhập–Xuất–Tồn, hiệu suất kho và hàng lỗi theo khoảng thời gian. | Ban Giám đốc | Quản lý kho |
| FR-18 | Lịch sử thao tác | Ghi người thực hiện, thời điểm và nội dung của thao tác quan trọng. | Ban Giám đốc, Quản lý kho | Hệ thống ghi nhận thao tác người dùng |
| FR-19 | Trạng thái xử lý | Theo dõi chờ duyệt, đã điều phối, đã nhập/xuất hoặc từ chối. | Quản lý kho, Nhân viên kho, QA/QC | Ban Giám đốc, Mua hàng, Lập kế hoạch, Xưởng |
| FR-20 | Quản lý tài khoản | Quản trị tạo, cập nhật, khóa tài khoản và thiết lập quyền truy cập. | Quản trị hệ thống | Nhân sự được cấp tài khoản |

Đợt kiểm kê mới ở trạng thái **Chờ bắt đầu**; Ban Giám đốc chỉ bắt đầu được khi tới ngày thực hiện. Quản lý kho chỉ lập biên bản thuộc đợt đang thực hiện. Tạo biên bản sẽ chụp tồn và khóa giao dịch ngay, vì vậy ngày kiểm kê không được ở tương lai.

### Yêu cầu phi chức năng

| Mã | Yêu cầu | Tiêu chí |
|---|---|---|
| NFR-01 | Dễ sử dụng | Giao diện rõ ràng; tự điền dữ liệu từ chứng từ liên quan để giảm nhập liệu thủ công. |
| NFR-02 | Hiệu năng | Tra cứu, lập phiếu và duyệt điều phối phản hồi trong khoảng 2–3 giây. |
| NFR-03 | Đồng thời | Hỗ trợ nhiều vai trò thao tác mà không nghẽn hoặc mất nhất quán dữ liệu. |
| NFR-04 | Chính xác | Tồn kho nhất quán sau giao dịch hợp lệ; không ghi nhận trùng biến động. |
| NFR-05 | Toàn vẹn | Không xuất vượt tồn khả dụng; phiếu phải có chứng từ căn cứ. |
| NFR-06 | Bảo mật | Băm mật khẩu an toàn, phân quyền theo vai trò; chỉ Quản trị được quản lý tài khoản/quyền. |
| NFR-07 | Ổn định | Mục tiêu uptime ít nhất 99,8% trong thời gian vận hành nhà máy. |
| NFR-08 | Sao lưu và phục hồi | Sao lưu tự động hàng ngày; có khả năng phục hồi dữ liệu khi sự cố. |
| NFR-09 | Mở rộng | Có thể bổ sung xưởng, kho, nhóm hàng và tài khoản. |
| NFR-10 | Tương thích | Hỗ trợ Chrome, Edge, Firefox và máy quét Barcode/QR. |
| NFR-11 | Bảo trì | Kiến trúc mô-đun, thuận tiện nâng cấp và sửa lỗi. |
| NFR-12 | Theo dõi | Lưu lịch sử thao tác quan trọng phục vụ đối soát và kiểm toán. |

### Trạng thái phiên bản hiện tại

Đây là **prototype phục vụ học tập** trên PHP/PDO và MariaDB. Hệ thống có các phân hệ danh mục, vị trí, lô hàng, QA/QC, kế hoạch sản xuất, yêu cầu nguyên liệu, phiếu nhập/xuất, điều chuyển, kiểm kê, báo cáo, nhật ký và tài khoản. Các giao dịch tồn kho cần chạy qua luồng chứng từ hợp lệ; không sử dụng dữ liệu mẫu cho vận hành thực tế. Trước khi triển khai thật cần rà soát bảo mật, sao lưu/khôi phục, cấu hình quyền database, kiểm thử tải và xác nhận quy trình với nghiệp vụ nhà máy.

Đơn bán được duyệt sẽ giữ lượng thành phẩm đạt QA/QC hiện có trong kho đã chọn. Phần thiếu có thể gắn vào kế hoạch sản xuất; thành phẩm chỉ được giữ cho đúng SO sau khi QC đạt và phiếu nhập được duyệt. Phiếu xuất SO chỉ lấy từ lượng đã giữ cho đơn đó; các kho KTP-01 đến KTP-05 vẫn là kho vật lý dùng chung, không gắn riêng với từng đơn.

Nhân viên kho có thể mở **Kho chứng từ & Tiến độ → Tra cứu phiếu nhập xuất** để lọc phiếu theo loại, mã/chứng từ căn cứ/kho, trạng thái và khoảng ngày; chọn **Chi tiết** để xem các dòng hàng. Chức năng chỉ đọc, không tạo phiếu, duyệt phiếu hoặc cập nhật tồn kho; không cần migration database.

Quản lý kho mở **Kiểm kê & Cân bằng → Báo cáo kiểm kê** để tổng hợp biên bản theo khoảng ngày, kho và trạng thái, xem số dòng đã đếm/chưa đếm và chênh lệch thừa/thiếu. Báo cáo được tính trực tiếp từ biên bản kiểm kê, chỉ đọc và không cập nhật tồn kho.

---

## 3. Hướng Dẫn Cài Đặt Nhanh Trên XAMPP

1. Khởi động **Apache** và **MySQL** trên **XAMPP Control Panel**.
2. Mở trình duyệt truy cập: `http://localhost/phpmyadmin/`.
3. Với cài đặt mới, chọn **Import** và chạy `database/schema.sql`. File tạo database `quanlykhohang_db`, các bảng nghiệp vụ và dữ liệu demo.
   * **Cảnh báo:** `schema.sql` xóa và tạo lại các bảng. Chỉ chạy trên database mới hoặc sau khi đã sao lưu và xác nhận có thể thay dữ liệu.
   * Với database đã có dữ liệu, sao lưu trước và dùng migration phù hợp; không import `schema.sql` lên database đang vận hành.
   * `database/migrations/20261202_full_wms_upgrade.sql` bổ sung cấu trúc WMS cho database nền tương thích. Kiểm tra schema nguồn và chạy trên bản sao/staging trước; không chạy trên database chưa được xác nhận cấu trúc hoặc chưa có bản sao lưu.
   * Sau khi database có các bảng đơn bán, kế hoạch sản xuất và phiếu xuất, chạy `database/migrations/20261202_sales_order_production_flow.sql`. Migration bổ sung liên kết kế hoạch với SO và bảng giữ chỗ tồn kho theo dòng SO; đơn đã duyệt từ trước sẽ được giữ bổ sung hàng khả dụng khi tạo kế hoạch hoặc lập phiếu xuất.
   * Với database đã cài trước đó, chạy `database/migrations/20261202_rename_finished_goods_reserve_warehouse.sql` để chuẩn hóa tên KTP-01 đến KTP-05 theo mã kho; migration không thay đổi số lượng tồn kho.
   * Các migration có ngày `20261101`/`20261102` dành cho các phiên bản cũ hơn hoặc bổ sung dữ liệu demo; không chạy tuần tự tất cả migration nếu chưa đối chiếu phiên bản database.
4. Mở trình duyệt truy cập website:
   ```
   http://localhost/QuanLyKhoHang/
   ```

---

## 4. Đăng Nhập Và Phân Quyền
Trang chủ công khai tại `http://localhost/QuanLyKhoHang/` cho phép khách chưa đăng nhập xem giới thiệu hệ thống. Sau khi đăng nhập, dashboard và menu được hiển thị theo vai trò; các trang nghiệp vụ cũng kiểm tra quyền ở phía máy chủ. Đăng xuất sử dụng POST kèm CSRF token.

Sau khi import `database/schema.sql`, có thể dùng các tài khoản demo sau (tất cả dùng mật khẩu `123456`):

| Tên đăng nhập | Vai trò |
|---|---|
| `admin` | Quản trị hệ thống |
| `giamdoc` | Ban Giám đốc |
| `quanlykho` | Quản lý kho |
| `thukho` | Nhân viên kho |
| `qaqc` | QA/QC Chất lượng |
| `muahang` | Bộ phận Mua hàng |
| `xuong1` | Xưởng sản xuất |
| `kehoach` | Lập kế hoạch |
| `banhang` | Bộ phận Bán hàng |

Mật khẩu được xác thực bằng `password_verify`; tài khoản bị khóa không thể đăng nhập. Tài khoản và mật khẩu mẫu chỉ dành cho dữ liệu demo, cần thay đổi trước khi triển khai thật.

### Nhập nguyên liệu theo PO (FR-06)

Quy trình kiểm thử theo thứ tự:
1. Bộ phận Mua hàng tạo PO cho nhà cung cấp và nguyên liệu.
2. Khi hàng đến, Quản lý kho mở PO đang chờ, nhập mã lô, ngày sản xuất, hạn dùng và số lượng giao cho từng dòng PO, rồi tạo yêu cầu QC.
3. QA/QC mở yêu cầu theo mã PO, đánh giá các tiêu chí, xem trước và xác nhận biên bản.
4. Với các lô QC đạt, Quản lý kho chọn các biên bản của PO, chỉ định kho nguyên liệu và tạo yêu cầu nhập.
5. Thủ kho lập phiếu nhập từ yêu cầu đã chỉ định kho; Quản lý kho duyệt phiếu. Tồn kho chỉ thay đổi ở bước duyệt cuối.

Luồng hiện yêu cầu lượng giao cho mỗi dòng PO bằng toàn bộ số lượng còn phải nhận; chưa hỗ trợ chia một dòng PO thành nhiều đợt giao. Cài mới từ `database/schema.sql` đã dùng số lượng thập phân cho yêu cầu QC. Nếu database cũ đang lưu `qc_requests.expected_quantity` dưới dạng số nguyên, sao lưu trước rồi chạy `database/migrations/20261202_po_incoming_qc_workflow.sql` trong phpMyAdmin; không cần chạy riêng migration này nếu đã chạy `20261202_full_wms_upgrade.sql`.

Nếu danh sách tiêu chí QA/QC bị lỗi mã hóa trên database cũ, chạy `database/migrations/20261202_fix_raw_material_qc_criteria_encoding.sql`; migration chỉ xóa các tiêu chí lỗi chưa được dùng trong biên bản QC.

Nếu tiêu chí QA/QC thành phẩm hiển thị sai mã hóa, chạy `database/migrations/20261203_fix_finished_goods_qc_criteria_encoding.sql`. Migration chuyển các tiêu chí lỗi sang không hoạt động để giữ nguyên lịch sử QC, rồi thêm lại nhãn tiếng Việt đúng cho thành phẩm.

### Tra cứu biên bản QA/QC

Đăng nhập bằng tài khoản `qaqc`, mở **Kiểm định QA/QC** rồi chọn **Tra cứu biên bản**. Có thể lọc theo mã, loại biên bản, mã/tên hàng, mã lô và kết quả; chọn **Xem chi tiết** để xem thông tin biên bản, số lượng đạt/không đạt và kết quả từng tiêu chí. Đây là chức năng chỉ đọc, không thay đổi kết quả QC hoặc tồn kho.

### Kế hoạch sản xuất

Đăng nhập bằng tài khoản `kehoach` để lập kế hoạch; định mức BOM và tồn kho khả dụng được dùng để hỗ trợ tính nguyên liệu. Với database cũ, chỉ chạy migration kế hoạch sau khi đã xác minh phiên bản schema và sao lưu.

### Theo dõi trạng thái yêu cầu nguyên liệu

Đăng nhập bằng tài khoản `kehoach`, mở **Yêu cầu nhận NVL**, rồi chọn **Chi tiết** ở dòng phiếu cần theo dõi. Màn hình hiển thị trạng thái hiện tại, thông tin kế hoạch, các nguyên liệu được yêu cầu và lịch sử chuyển trạng thái đã ghi nhận. Chức năng này chỉ đọc dữ liệu, không làm thay đổi trạng thái phiếu hoặc tồn kho. Lịch sử không được tạo ngược cho các thao tác trước đây chưa được ghi nhận.

### Tìm kiếm hàng hóa cho Bộ phận xưởng

Đăng nhập bằng `xuong1`, mở **Tra cứu tồn kho** để tìm theo SKU, barcode, tên hàng, lô, vị trí hoặc nhà cung cấp; có thể kết hợp bộ lọc kho, hạn sử dụng và trạng thái QA/QC. Kết quả hiển thị lượng tại vị trí, lượng khả dụng của lô/SKU, trạng thái QC và cảnh báo kho đang khóa kiểm kê. Lô hết hạn, chưa đạt QC hoặc thuộc kho khóa kiểm kê không được tính vào lượng khả dụng của màn tra cứu. Trang quét barcode/QR giữ các mã mẫu; có thể mở mã vừa quét trực tiếp trong kết quả tra cứu tồn kho.

### Kiểm thử ba nhánh đơn hàng bán

Để tránh xung đột phiếu, mỗi lần kiểm thử nên sử dụng một SO mới hoàn toàn, không dùng lại SO
đang ở trạng thái `PENDING`, `APPROVED` hoặc đang có phiếu xuất chờ duyệt của lần trước.

1. **Nhánh đủ hàng**
   - Bán hàng tạo SO với lượng không vượt tồn khả dụng.
   - Quản lý kho duyệt SO và kho thành phẩm.
   - Tạo phiếu xuất thành phẩm, Quản lý kho duyệt và giao hàng.
   - Kỳ vọng: SO chuyển sang `SHIPPED`, lượng tồn giảm đúng, không tạo kế hoạch sản xuất.

2. **Nhánh thiếu hàng**
   - Tạo SO có lượng lớn hơn tồn khả dụng.
   - Quản lý kho duyệt SO; hệ thống giữ phần có sẵn và báo phần còn thiếu.
   - Lập kế hoạch gắn SO cho toàn bộ phần thiếu.
   - Lập kế hoạch hoặc Xưởng gửi yêu cầu nguyên liệu; Quản lý kho duyệt/cấp phát. Xưởng báo cáo lô thành phẩm, QA/QC kiểm định đầu ra.
   - Quản lý kho chỉ định kho thành phẩm, thủ kho lập phiếu nhập và Quản lý kho duyệt phiếu.
   - Tạo phiếu xuất thành phẩm cho SO và Quản lý kho duyệt; SO chuyển `SHIPPED`.

3. **Nhánh đủ một phần**
   - Tạo SO mà một phần được giữ từ tồn có sẵn và phần còn lại cần sản xuất.
   - Sau duyệt SO, hệ thống hiển thị phần còn thiếu để lập kế hoạch.
   - Chạy cùng quy trình nhập thành phẩm như nhánh thiếu hàng, sau đó xuất đủ tổng lượng SO.

Trạng thái đã hoàn tất sẽ không được dùng lại làm công việc đang chờ. Chỉ SO ở trạng thái
`APPROVED` mới có thể tạo phiếu xuất; chỉ phiếu nhập thành phẩm ở trạng thái `PENDING` mới
được Quản lý kho duyệt ghi tồn. Thành phẩm vừa nhập được giữ cho SO gắn với kế hoạch sản xuất
trước khi tạo phiếu xuất.

### Phê duyệt biên bản kiểm kê

Ban Giám đốc tạo đợt và chọn thời gian thực hiện. Từ ngày bắt đầu, khi trang kiểm kê được mở, hệ thống tự chuyển đợt sang **Đang thực hiện** và ghi lịch sử với tác nhân hệ thống; không cần nhấn nút **Bắt đầu**. Quản lý kho chỉ lập biên bản trong thời gian đợt.

Đăng nhập bằng tài khoản `giamdoc` (hoặc `admin`) và mở **Phê duyệt biên bản kiểm kê** để xem các biên bản đã được Quản lý kho xác minh. Dữ liệu mẫu có trường hợp chênh lệch giảm, chênh lệch tăng và không chênh lệch. Khi phê duyệt, hệ thống khóa biên bản và các dòng tồn liên quan trong transaction, kiểm tra tồn sổ sách có thay đổi không rồi mới cập nhật tồn theo số thực đếm; lỗi sẽ rollback toàn bộ giao dịch. Khi từ chối, cần nhập lý do; hệ thống lưu thông báo trong ứng dụng và gửi email đến người lập biên bản nếu tài khoản có email hợp lệ.

Email phụ thuộc cấu hình SMTP của PHP/XAMPP. Nếu chưa cấu hình máy chủ SMTP, thao tác từ chối vẫn được lưu cùng thông báo trong ứng dụng và màn hình sẽ báo email chưa gửi được.

Nếu database đã có hai biên bản mẫu giao diện, chạy `database/migrations/20261102_rename_audit_sample_titles.sql` trong phpMyAdmin để đổi tiêu đề thành tên kiểm kê dễ hiểu hơn.

Để thêm 5 biên bản kiểm kê đang chờ Ban Giám đốc phê duyệt, chạy `database/migrations/20261102_add_five_inventory_audit_approvals.sql` trong phpMyAdmin. Các phiếu dùng các lô hàng đang có trong kho; số lượng tồn chỉ được cập nhật sau khi phê duyệt.

### Báo cáo quản trị và nhật ký hệ thống

Đăng nhập `giamdoc` hoặc `admin`. Dashboard Ban Giám đốc hiển thị KPI truy vấn trực tiếp từ database; biểu đồ và giao dịch minh họa cũ không hiển thị trong dashboard này. Trang **Hệ thống kho** và **Tra cứu tồn kho** đọc danh mục, vị trí, lô, số lượng, định mức và cảnh báo trực tiếp từ database; không dùng số liệu dựng sẵn. Quản lý kho có thể thêm/cập nhật danh mục kho; các vai trò được cấp quyền còn lại chỉ tra cứu. Tra cứu tồn kho lọc phía máy chủ theo từ khóa, kho, loại hàng và cảnh báo, có phân trang và xuất CSV theo bộ lọc hiện tại.

- **Báo cáo quản trị (FR-17):** chọn khoảng thời gian tối đa 366 ngày để thống kê phiếu nhập/xuất/điều chuyển và quyết định kiểm kê đã hoàn tất; có lượng nhập/xuất theo SKU, giá trị nhập theo đơn giá phiếu và chi phí xuất ước tính theo giá vốn hiện tại. Các thẻ tồn kho, giá trị theo giá vốn, SKU dưới định mức, lô cận hạn và lô quá hạn còn tồn là ảnh chụp hiện tại. Biểu đồ đếm chứng từ; không cộng gộp lượng của các đơn vị hàng hóa khác nhau.
- **Nhật ký hệ thống (FR-18):** lọc theo từ khóa, thao tác, phân hệ, người thực hiện và ngày; có phân trang. Các thao tác nghiệp vụ cần được ghi nhận cùng transaction của chứng từ tương ứng.
- Các chức năng báo cáo và nhật ký chỉ cấp cho Ban Giám đốc và Quản trị hệ thống. Nhật ký hiện có từ trước khi cập nhật không được tự tạo lại; dữ liệu mẫu `INITIALIZE` và các quyết định kiểm kê đã ghi được hiển thị nếu có.

### Hàng lỗi và hàng trả về

Sau khi QA/QC ghi kết quả, Nhân viên kho hoặc Quản lý kho có thể chia hồ sơ qua nhiều phương án xử lý. Hàng khách trả đạt QC có thể lập phiếu tái nhập thành phẩm; hàng cần trả NCC, bàn giao xưởng hoặc hủy có thể lập phiếu xuất; hàng chuyển cách ly đi qua quy trình điều chuyển. Các chứng từ được duyệt mới cập nhật tồn và tự liên kết với hồ sơ. Có thể liên kết thêm chứng từ kho đã hoàn tất theo mã hàng/lô. Hệ thống kiểm tra trạng thái và số lượng, không cho phân bổ vượt lượng trên chứng từ hoặc lượng hồ sơ. Chỉ đóng hồ sơ khi tổng lượng chứng từ đã hoàn tất khớp toàn bộ lượng ghi nhận.

Việc liên kết là bước đối soát sau khi phiếu kho đã được duyệt và ghi sổ; không tự tạo thêm giao dịch tồn kho, tránh ghi nhận hai lần. Lô chưa xác định không thể gắn với chứng từ biến động tồn cho đến khi được xác minh.

---

## 5. Bảng Phân Chia Công Việc Cho Các Thành Viên Nhóm

Mỗi bạn trong nhóm có thể phụ trách một nhóm FR độc lập:

| Thành Viên Phụ Trách | Nhóm Chức Năng | Các FR Cần Làm | Thư Mục Triển Khai |
| :--- | :--- | :--- | :--- |
| **Thành viên 1** | Quản trị & Phân quyền | FR-01, FR-18, FR-20, NFR-06 | `pages/users/`, `pages/audit_logs/`, `config/` |
| **Thành viên 2** | Quản lý Kho, Vị trí & Hàng hóa | FR-02, FR-03, FR-04, FR-05 | `pages/warehouses/`, `pages/locations/`, `pages/products/` |
| **Thành viên 3** | Nghiệp vụ Nhập kho & QA/QC | FR-06, FR-08, FR-11 | `pages/po/`, `pages/receipts/`, `pages/qc/` |
| **Thành viên 4** | Nghiệp vụ Xuất kho (FEFO/FIFO) | FR-07, FR-09, FR-10 | `pages/issues/`, `pages/transfers/` |
| **Thành viên 5** | Tồn kho, Cảnh báo & Kiểm kê | FR-12, FR-13, FR-14, FR-15, FR-17 | `pages/inventory/`, `pages/audits/`, `pages/reports/` |

---

## 6. Quy Ước Lập Trình Cho Nhóm
* **Nguyên tắc FEFO / FIFO (FR-07):** Khi xuất kho, luôn thực hiện query `ORDER BY expiry_date ASC, created_at ASC` để ưu tiên lô hàng cận hạn nhất.
* **Chống xuất âm (NFR-05):** Luôn dùng Transaction `BEGIN TRANSACTION` $\to$ `SELECT quantity FOR UPDATE` $\to$ kiểm tra nếu `quantity >= requested_qty` thì mới cho trừ kho $\to$ `COMMIT`.
* **Ghi nhật ký hệ thống (FR-18):** Với nghiệp vụ đã triển khai, ghi log cùng transaction cho thay đổi dữ liệu để tránh bản ghi bị thiếu hoặc không khớp. Các luồng demo chưa lưu dữ liệu chưa phát sinh log giao dịch.
