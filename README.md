# Nông Sản Xanh — Đồ án Laravel

Ứng dụng web quản lí sản phẩm nông sản, nhà cung cấp, hóa đơn nhập hàng và truy xuất nguồn gốc theo từng lô. Đây là mã nguồn đồ án theo kiến trúc MVC của Laravel 12, sử dụng PHP 8.2+, Eloquent ORM, Blade, SQLite mặc định và có thể cấu hình MySQL.

**Phạm vi đồ án:** đây là prototype phục vụ phân tích, thiết kế, hiện thực và kiểm thử một quy trình truy xuất lô; không phải dịch vụ thương mại đã được chứng nhận hoặc xác minh nguồn gốc độc lập. Hãy xem `docs/BAO_CAO_DO_AN.md` để biết mục tiêu, phương pháp đánh giá và giới hạn.

## Chức năng

- Tách khu vực khách hàng và khu quản trị; ba vai trò khách hàng, nhân viên và quản trị viên có quyền khác nhau.
- Khách tự đăng ký/đăng nhập, đặt hàng và chỉ xem lịch sử đơn gắn với tài khoản của mình; quản trị viên có thể tra cứu và khóa/mở tài khoản khách.
- Quản lí danh mục sản phẩm riêng, SKU, nhóm hàng và trạng thái kinh doanh; danh mục chỉ xóa được khi không còn sản phẩm sử dụng.
- Quản lí danh bạ nhà cung cấp (chỉ quản trị viên được thêm/sửa).
- Seeder có một số hồ sơ tham khảo công khai từ website đơn vị; nguồn và phạm vi thông tin được lưu trong ghi chú. Các hồ sơ này được tách khỏi nhà cung cấp vận hành và không thể gắn vào hóa đơn nhập; cần liên hệ, xác minh và tạo hồ sơ vận hành trước khi ghi nhận giao dịch.
- Các sản phẩm mẫu NSX-001 đến NSX-014 có tồn bán thử nghiệm để kiểm tra giỏ hàng/đặt đơn; đây là dữ liệu mô phỏng, không phải hàng tồn hoặc bằng chứng nguồn gốc thực tế. Các lô truy xuất `DEMO-NSX-*` và hóa đơn tham khảo vẫn được giữ riêng, tồn bằng 0.
- Seeder bổ sung năm hóa đơn nhập minh họa HD-DEMO-NHAP-001 đến HD-DEMO-NHAP-005, mỗi hóa đơn hiển thị tên một hồ sơ nhà cung cấp tham khảo công khai. Đây không phải giao dịch/chứng từ thật hoặc bằng chứng các doanh nghiệp đã cung cấp hàng cho cửa hàng; trạng thái là chờ thanh toán và tồn khả dụng bằng 0.
- Hồ sơ nhà cung cấp và lô demo được gắn nhãn riêng trên danh bạ/trang truy xuất; không biến thông tin công khai của doanh nghiệp thành bằng chứng họ cung cấp lô hàng trong cửa hàng.
- Quản lí giá bán theo sản phẩm; giá 0 đồng nghĩa sản phẩm chưa mở bán trực tuyến.
- Danh mục công khai cho khách tìm kiếm/lọc, xem giá và thêm sản phẩm vào giỏ; cần đăng nhập hoặc tạo tài khoản khách hàng trước khi đặt hàng.
- Lập hóa đơn nhập nhiều mặt hàng; hệ thống tính tổng tiền trên máy chủ, tạo mã lô và mã QR ngẫu nhiên riêng cho từng dòng hàng trong cùng transaction.
- Xem tồn kho theo sản phẩm/lô; điều chỉnh tăng giảm tồn với lý do và nhật ký người thao tác.
- Chỉnh số lượng/đơn giá trên các dòng hóa đơn hiện có; hệ thống đồng bộ tồn lô, tính lại tổng tiền và lưu lịch sử chỉnh sửa. Không thêm/xóa dòng khi sửa hóa đơn để bảo toàn liên kết lô.
- Nhận đơn bán: máy chủ phân bổ tồn theo hạn sử dụng gần nhất trước (FEFO), tạo hóa đơn bán và liên kết từng dòng đơn với các lô nguồn. Đơn chờ xác nhận giữ hàng; hủy đơn sẽ hoàn tồn về đúng các lô.
- Quản lí trạng thái đơn bán trong khu vực nội bộ; khi hoàn tất, ghi sự kiện xuất hàng vào nhật ký lô để QR hóa đơn thể hiện nguồn gốc và hành trình.
- Xuất hóa đơn bán hàng định dạng PDF; khách tải hóa đơn của chính mình, nhân viên/quản trị viên tải từ khu quản trị.
- Báo cáo bán hàng lọc theo ngày, tổng hợp doanh thu không tính đơn hủy, trạng thái đơn và sản phẩm theo doanh thu (quản trị viên).
- Ghi nhật ký lô theo các công đoạn thu hoạch, kiểm tra, đóng gói, vận chuyển và tiếp nhận; sự kiện được nối bằng HMAC-SHA-256 để phát hiện sửa đổi trong ứng dụng.
- In QR cho sản phẩm, hóa đơn nhập, hóa đơn bán và lô; trang công khai hiển thị nhà cung cấp, vùng trồng, ngày tháng và hành trình, không đưa ra giá nhập, trạng thái thanh toán, tồn kho hay ghi chú nội bộ.
- Tra cứu công khai bằng QR riêng của hóa đơn, QR từng lô, mã hóa đơn, SKU hoặc tên sản phẩm; có giới hạn tần suất tra cứu.
- Hộp chat hỗ trợ hỏi vùng trồng, thu hoạch, hạn sử dụng, chứng nhận và hành trình bằng tên sản phẩm/SKU; đây là tra cứu cục bộ từ dữ liệu công khai, không gọi AI bên ngoài và không đọc ghi chú riêng tư.
- Trang chủ dành cho khách mở danh mục; từ chi tiết sản phẩm có thể đi tới thông tin truy xuất công khai của các lô liên quan.
- Hóa đơn bán có QR truy xuất theo đơn hàng; trang công khai chỉ hiện tên khách đã che một phần, không hiện điện thoại/địa chỉ. Đây là hóa đơn nội bộ của prototype, không phải hóa đơn điện tử thuế; không tích hợp thanh toán trực tuyến, phí giao hàng hay đối soát thanh toán.
- Dashboard tổng hợp hóa đơn, giá trị tồn kho và các lô gần hết hạn.

## Yêu cầu

- PHP 8.2 trở lên, Composer 2.
- Các PHP extension thông dụng của Laravel: `ctype`, `curl`, `fileinfo`, `mbstring`, `openssl`, `pdo`, `pdo_sqlite`, `tokenizer`, `xml`.
- SQLite (mặc định), hoặc MySQL 8+ nếu cấu hình kết nối MySQL.

## Cài đặt trên Windows

Mở PowerShell tại thư mục dự án:

```powershell
composer install
composer run setup
php artisan serve --host=0.0.0.0 --port=8000
```

Trên chính máy tính, mở `http://127.0.0.1:8000`. Để quét QR bằng điện thoại, cho điện thoại và máy tính vào cùng Wi-Fi; lấy địa chỉ IPv4 Wi-Fi của máy tính bằng `ipconfig` (ví dụ `192.168.1.218`), đặt cả `APP_URL` và `TRACEABILITY_PUBLIC_URL` trong `.env` thành `http://<IPv4>:8000`, rồi chạy `php artisan config:clear` và khởi động server như lệnh trên. Mở `http://<IPv4>:8000` trên điện thoại để kiểm tra trước khi in/quét tem. Nếu Windows Firewall hỏi, cho phép PHP trên mạng Private; không mở cổng này ra mạng công cộng. Nếu địa chỉ IPv4 thay đổi, cập nhật `.env` và in lại tem. `composer run setup` tạo `.env`, sinh khóa ứng dụng, tạo file SQLite và chạy migration cùng dữ liệu mẫu. PHP và Composer được cài theo phạm vi tài khoản Windows; hãy mở terminal mới (hoặc khởi động lại VS Code) để terminal nhận các thư mục trong `User PATH`.

Tài khoản minh họa:
- Quản trị viên: `admin@nongsan.local` / `Password123!`
- Nhân viên: `staff@nongsan.local` / `Password123!` (không có quyền quản trị nhà cung cấp)
- Khách hàng đăng ký tại `/khach-hang/dang-ky`; nhân viên/quản trị viên đăng nhập tại `/quan-tri/dang-nhap`.

Đây chỉ là tài khoản phục vụ demo cục bộ. Đổi mật khẩu và thông tin `.env` trước khi triển khai hoặc trình diễn trên môi trường dùng chung.

## Dùng MySQL

Tạo database `nong_san_xanh`, chỉnh `.env`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=nong_san_xanh
DB_USERNAME=root
DB_PASSWORD=
```

Sau đó chạy:

```powershell
php artisan migrate --seed
```

## Kiểm thử và dữ liệu mẫu

```powershell
php artisan test
```

Seeder tạo tài khoản quản trị, nhà cung cấp, sản phẩm mẫu đa dạng (rau củ và trái cây), hóa đơn `HD-MAU-001` và lô cà chua mẫu `LO-MAU-001` với nhật ký minh họa. Mỗi sản phẩm mẫu có tồn bán thử nghiệm để kiểm tra luồng đặt đơn; đây không phải hàng tồn thực tế. Trước khi kinh doanh, hãy cập nhật giá và ghi nhận lô hàng thực tế. Sau khi đăng nhập, mở sản phẩm để xem tồn kho/QR/các hóa đơn liên quan; mở hóa đơn để chỉnh sửa có lưu lịch sử, điều chỉnh tồn theo lô hoặc in tem QR. Công khai có thể tra cứu bằng QR, mã hóa đơn `HD-MAU-001`, SKU `NSX-001` hoặc tên như `Cà chua bi`; giá bán được công khai nhưng giá nhập, tồn kho và dữ liệu thanh toán chỉ xuất hiện trong khu vực nội bộ.

Khách vào `/cua-hang`, chọn sản phẩm, thêm vào giỏ; sau khi đăng nhập bằng tài khoản khách, khách gửi đơn ở `/thanh-toan` và xem lịch sử tại **Đơn hàng của tôi**. Tài khoản khách không truy cập được khu quản trị; nhân viên/quản trị viên cũng không dùng tài khoản quản trị để đặt đơn thay khách. Đơn demo tạo hóa đơn bán và trang QR ngay khi gửi; nhân viên/quản trị xử lí đơn trong **Đơn bán hàng**. Quản trị viên quản lí khách hàng/danh mục và báo cáo. Giá bán và tồn thực tế cần được cập nhật trước khi demo. Website chưa gọi cổng thanh toán; hóa đơn tạo ra không thay thế chứng từ thuế.

## Bố cục mã nguồn

```text
app/Http/Controllers/       Xử lí HTTP, xác thực, nghiệp vụ
app/Http/Middleware/        Kiểm tra vai trò
app/Models/                 Eloquent models và quan hệ dữ liệu
database/migrations/        Lược đồ cơ sở dữ liệu có phiên bản
database/seeders/           Dữ liệu demo
resources/views/            Giao diện Blade
routes/web.php              Khai báo URL và middleware
tests/Feature/              Kiểm thử luồng nghiệp vụ
docs/BAO_CAO_DO_AN.md       Bản thảo báo cáo tốt nghiệp
docs/plantuml/              Mã nguồn sơ đồ PlantUML và hướng dẫn kết xuất
```

Các sơ đồ Use Case, kiến trúc, ERD, ngữ cảnh, DFD, hoạt động và tuần tự nằm trong [`docs/plantuml/`](docs/plantuml/README.md). Cài extension PlantUML của `jebbs` trong VS Code cùng Java để xem trước/kết xuất; xem hướng dẫn chi tiết trong thư mục đó.

## Phạm vi và giới hạn

Đồ án có luồng nhập hàng, đặt đơn bán và truy xuất nguồn gốc; tồn được trừ theo lô khi đặt hàng, hoàn lại khi hủy đơn. Đây là nghiệp vụ bán hàng demo, chưa tích hợp thanh toán, giao vận, đối soát hoặc hóa đơn điện tử thuế. QR hóa đơn chỉ công khai tên khách đã che một phần; điện thoại/địa chỉ không hiển thị trên trang công khai, nhưng được đưa vào PDF hóa đơn chỉ tải được bởi chủ đơn đã đăng nhập hoặc nhân viên/quản trị viên. HMAC là cơ chế kiểm tra toàn vẹn nhật ký trong ứng dụng, không phải blockchain, chứng nhận nguồn gốc hay kiểm định độc lập; đổi `APP_KEY` sẽ làm chữ ký cũ không xác minh được. Thông tin chứng nhận và hành trình do người dùng khai báo, dữ liệu demo không thay thế chứng từ/chứng nhận thật.
