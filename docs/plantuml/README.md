# Bộ sơ đồ PlantUML

Các tệp `.puml` trong thư mục này là mã nguồn sơ đồ của đồ án. Mỗi tệp chạy độc lập, có thể mở, chỉnh sửa và kết xuất thành PNG/SVG để chèn vào báo cáo.

Trong ERD PlantUML, dấu `*` trước thuộc tính dùng để đánh dấu khóa chính. Khóa ngoại được thể hiện bằng các đường quan hệ và tên trường `_id`; các ràng buộc UNIQUE/nullable chi tiết được ghi trong từ điển dữ liệu và migration Laravel.

## Danh sách sơ đồ

| Tệp | Nội dung |
|---|---|
| [01-use-case.puml](01-use-case.puml) | Use Case theo khách hàng, nhân viên và quản trị viên |
| [02-architecture.puml](02-architecture.puml) | Kiến trúc Laravel MVC và nơi lưu dữ liệu |
| [03-erd.puml](03-erd.puml) | ERD hóa đơn nhập, đơn bán, lô và nhật ký |
| [04-context.puml](04-context.puml) | Sơ đồ ngữ cảnh hệ thống và tác nhân bên ngoài |
| [05-dfd-level-0.puml](05-dfd-level-0.puml) | DFD mức 0: các tiến trình và kho dữ liệu chính |
| [06-dfd-level-1-order-trace.puml](06-dfd-level-1-order-trace.puml) | DFD mức 1: phân rã đặt hàng và truy xuất hóa đơn |
| [07-activity-customer-order.puml](07-activity-customer-order.puml) | Hoạt động khách đặt hàng đến khi nhận QR |
| [08-sequence-invoice-trace.puml](08-sequence-invoice-trace.puml) | Tuần tự quét QR hóa đơn bán |
| [09-activity-fefo-inventory.puml](09-activity-fefo-inventory.puml) | Phân bổ tồn FEFO, rollback khi thiếu hàng, hoàn tồn khi hủy |
| [10-order-status-state.puml](10-order-status-state.puml) | Vòng đời trạng thái đơn bán: chờ xác nhận, xác nhận, hoàn tất, hủy |
| [11-sequence-purchase-invoice-edit.puml](11-sequence-purchase-invoice-edit.puml) | Tuần tự lập và chỉnh sửa hóa đơn nhập, đồng bộ lô và tồn |
| [12-activity-inventory-adjustment.puml](12-activity-inventory-adjustment.puml) | Hoạt động điều chỉnh tăng/giảm tồn theo lô |
| [13-sequence-traceability-chatbot.puml](13-sequence-traceability-chatbot.puml) | Tuần tự xử lí câu hỏi chatbot truy xuất |
| [14-deployment.puml](14-deployment.puml) | Sơ đồ triển khai trình duyệt, máy chủ Laravel và CSDL |

DFD được giản lược theo phạm vi prototype. Cơ sở dữ liệu là một kho dữ liệu logic; SQLite/MySQL là cấu hình triển khai thay thế nhau. Giỏ hàng được lưu tạm trong session. Đơn bán mới gắn với tài khoản khách; các đơn cũ có thể không có `customer_id`. PDF hóa đơn là tài liệu nội bộ cho chủ đơn hoặc nhân viên/quản trị viên, khác với trang QR công khai đã ẩn thông tin liên hệ. Trạng thái đơn “đã hoàn tất” không chứng minh giao dịch đã thanh toán.

## Mở và kết xuất bằng Visual Studio Code

1. Cài extension **PlantUML** của `jebbs` trong VS Code.
2. Cài Java Runtime (khuyến nghị Java 17 trở lên). Nếu extension báo thiếu Graphviz khi kết xuất sơ đồ, cài Graphviz và để lệnh `dot` trong `PATH`.
3. Mở một tệp `.puml` trong thư mục này.
4. Chọn **PlantUML: Preview Current Diagram** hoặc nhấn `Alt+D` để xem trước.
5. Dùng **PlantUML: Export Current Diagram** để xuất SVG (khuyến nghị cho báo cáo in) hoặc PNG. Đặt ảnh xuất trong thư mục hình của báo cáo và ghi chú thích/hình số.

Có thể kiểm tra công cụ trong PowerShell:

```powershell
java -version
dot -V
```

Chỉ cần kết xuất hình khi chuẩn bị báo cáo; mã `.puml` mới là nguồn để chỉnh sửa. Không cần gửi mã nguồn lên renderer bên ngoài.

## Gợi ý bố trí trong báo cáo

- Chương phân tích yêu cầu: Use Case và sơ đồ ngữ cảnh.
- Chương phân tích luồng dữ liệu: DFD mức 0 và DFD mức 1.
- Chương thiết kế: kiến trúc và ERD.
- Chương thiết kế/hiện thực nghiệp vụ: hoạt động đặt hàng, hoạt động phân bổ tồn FEFO và tuần tự truy xuất QR.

Sau khi xuất ảnh, đánh số theo thứ tự xuất hiện (ví dụ Hình 2.1, Hình 3.1); dưới hình mô tả ngắn luồng và các giới hạn của prototype. Không ghi các tích hợp thanh toán, vận chuyển hay hóa đơn điện tử thuế là chức năng đã triển khai.
