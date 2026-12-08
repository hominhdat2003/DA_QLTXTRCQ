# BÁO CÁO ĐỒ ÁN TỐT NGHIỆP

## Xây dựng website quản lí thông tin sản phẩm và truy xuất hóa đơn rau củ quả

> **Bản thảo báo cáo cho một đồ án xây dựng và đánh giá prototype học thuật.** Phạm vi là chứng minh quy trình quản lí lô và tra cứu bằng QR trên bộ dữ liệu thử nghiệm; không đặt mục tiêu sao chép độ đầy đủ, tích hợp hoặc độ tin cậy vận hành của nền tảng thương mại. Sinh viên cần thay các trường trong ngoặc vuông, bổ sung minh chứng thực tế và biên tập theo mẫu chính thức của khoa trước khi nộp.

| Thông tin | Nội dung |
|---|---|
| Trường / Khoa | [Tên trường] / [Tên khoa] |
| Sinh viên thực hiện | [Họ và tên] |
| Mã sinh viên / Lớp | [Mã sinh viên] / [Lớp] |
| Giảng viên hướng dẫn | [Họ và tên giảng viên] |
| Địa điểm, năm | [Địa điểm], 2026 |

## Tóm tắt

Đồ án phân tích, thiết kế và xây dựng một prototype web quản lí sản phẩm, hóa đơn nhập và truy xuất lô rau củ quả. Mỗi dòng hàng tạo một lô có mã QR; khách đăng nhập để đặt hàng và theo dõi đơn của mình, còn quản trị viên quản lí khách/danh mục và báo cáo. Người dùng có thể ghi nhận sự kiện hành trình và tra cứu thông tin công khai. Đồ án sử dụng Laravel 12, PHP 8.2+, Eloquent ORM, Blade và SQLite/MySQL, sau đó đánh giá prototype bằng kiểm thử chức năng theo các kịch bản xác định.

Kết quả là một mô hình thực nghiệm có xác thực, phân quyền, quản lí hóa đơn và lô, tạo/in QR, ghi nhật ký nối chuỗi HMAC và trang tra cứu tách khỏi hồ sơ hóa đơn nội bộ. Dữ liệu là dữ liệu demo do người dùng nhập; HMAC chỉ hỗ trợ phát hiện thay đổi dữ liệu trong ứng dụng, không xác minh sự kiện thực tế hay chứng nhận của cơ quan độc lập. Đồ án không tuyên bố hệ thống tương đương hoặc sẵn sàng thay thế một dịch vụ truy xuất thương mại.

**Từ khóa:** Laravel, PHP, nông sản, tài khoản khách hàng, hóa đơn bán PDF, quản lí lô hàng, truy xuất nguồn gốc.

## Mở đầu

### 1. Lý do chọn đề tài

Rau củ quả có thời gian bảo quản ngắn, nguồn cung đến từ nhiều vùng trồng và thường được luân chuyển qua nhà cung cấp, hợp tác xã hoặc nông trại. Nếu hồ sơ sản phẩm và phiếu nhập được quản lí rời rạc, cửa hàng khó xác định một mặt hàng đến từ đâu, thuộc đợt nhập nào và thông tin nào đã được ghi nhận. Một ứng dụng tập trung hóa danh mục, hóa đơn và lô hàng giúp chuẩn hóa nghiệp vụ, giảm thời gian tra cứu và tăng khả năng cung cấp thông tin minh bạch cho khách hàng.

### 2. Mục tiêu

- Phân tích nghiệp vụ nhập và quản lí rau củ quả tại cửa hàng.
- Thiết kế cơ sở dữ liệu quan hệ thể hiện được liên kết nhà cung cấp — hóa đơn — dòng hàng — lô.
- Xây dựng ứng dụng Laravel có xác thực, phân quyền và giao diện tiếng Việt.
- Bảo đảm tạo hóa đơn, chi tiết hóa đơn và lô hàng được ghi nhận đồng bộ.
- Xây dựng quy trình tạo QR, ghi nhận hành trình và tra cứu công khai ở mức prototype.
- Kiểm thử các yêu cầu chức năng cốt lõi, đánh giá kết quả theo tiêu chí xác định và nêu giới hạn nghiên cứu.

### 3. Đối tượng, phạm vi và phương pháp

**Đối tượng:** nhân viên cửa hàng, quản trị viên, dữ liệu danh mục sản phẩm, nhà cung cấp, hóa đơn nhập và lô nông sản.

**Phạm vi prototype:** quản lí danh mục sản phẩm và nhà cung cấp; danh mục công khai và tài khoản khách; khách đăng nhập để đặt đơn và xem lịch sử đơn của chính mình; hệ thống tạo hóa đơn bán nội bộ, phân bổ tồn theo lô FEFO và cho nhân viên xác nhận/hoàn tất/hủy đơn; truy xuất hóa đơn bán và nguồn gốc các lô. Quản trị viên quản lí danh mục, tài khoản khách, nhà cung cấp và báo cáo; nhân viên xử lí nghiệp vụ kho/đơn nhưng không có các quyền quản trị này. Hệ thống đồng thời tạo/xem/chỉnh sửa hóa đơn nhập, điều chỉnh tồn theo lô có lý do và liên kết sản phẩm — lô — hóa đơn nhập. Trang QR bán hàng chỉ hiển thị tên khách đã che một phần, không hiện số điện thoại/địa chỉ; PDF có thông tin nhận hàng chỉ tải được trong khu vực đã xác thực và giới hạn theo chủ đơn/quyền nhân viên. Hóa đơn bán chỉ là chứng từ nội bộ của prototype, không phải hóa đơn điện tử thuế; chưa có cổng thanh toán, xác nhận thanh toán, phí giao hàng hoặc tích hợp hãng vận chuyển. Đây là mô hình cho một cửa hàng và cơ sở dữ liệu demo; chưa có GPS, xác thực chứng nhận bên thứ ba, nhiều chi nhánh, vận hành tải cao hay quản trị khóa cấp sản xuất.

**Phương pháp thực hiện:** xác định bài toán và tác nhân; đặc tả use case trong phạm vi; thiết kế mô hình dữ liệu và luồng xử lí; triển khai prototype theo MVC; kiểm thử chức năng ở cấp HTTP/cơ sở dữ liệu; đối chiếu kết quả với tiêu chí chấp nhận. Chỉ mô tả phỏng vấn, khảo sát người dùng hoặc đánh giá thực địa nếu các hoạt động đó thực sự được tiến hành và có minh chứng; nếu chưa, ghi rõ đây là giới hạn của đồ án.

**Câu hỏi đánh giá:** prototype có liên kết được hóa đơn nhập — lô — đơn bán; tồn có được phân bổ/hoàn lại chính xác; người mua có tra được nguồn gốc từ QR hóa đơn; và dữ liệu cá nhân có được bảo vệ trên trang công khai hay không?

**Đóng góp trong phạm vi đồ án:** mô hình hóa liên kết hóa đơn — dòng hàng — lô; hiện thực một luồng QR và nhật ký sự kiện có kiểm tra toàn vẹn; tách khu khách hàng và khu quản trị với ba vai trò; xây dựng bộ kiểm thử để minh họa các yêu cầu và giới hạn. Đây là đóng góp triển khai/kỹ thuật ở quy mô học tập, không phải thuật toán truy xuất mới hoặc chứng nhận nguồn gốc.

## Chương 1 — Cơ sở lý thuyết và công nghệ

### 1.1. Mô hình MVC

- **Model:** các lớp Eloquent cho sản phẩm, hóa đơn nhập, lô, đơn bán, hóa đơn bán, phân bổ tồn, nhà cung cấp và người dùng; khai báo quan hệ và ép kiểu dữ liệu.
- **View:** giao diện Blade ở `resources/views`, escape dữ liệu theo mặc định và hiển thị lỗi validation.
- **Controller:** nhận request, kiểm tra dữ liệu, điều phối truy vấn và trả view/redirect.
- **Dịch vụ nghiệp vụ:** `BatchEventIntegrityService` ghi nhật ký theo transaction và xác minh chuỗi HMAC của sự kiện.
- **Dịch vụ QR/PDF:** `TraceabilityQrCodeService` tạo QR thống nhất cho trang công khai và PDF; `SalesInvoicePdfController` giới hạn quyền tải theo vai trò/chủ đơn.
- **Middleware:** xác thực phiên đăng nhập và kiểm tra vai trò trước khi truy cập các chức năng quản trị.

### 1.2. Nền tảng

| Thành phần | Vai trò trong hệ thống |
|---|---|
| PHP 8.2+ | Ngôn ngữ phía máy chủ |
| Laravel 12 | Routing, middleware, validation, session, CSRF, Eloquent và Blade |
| SQLite / MySQL | Lưu dữ liệu quan hệ, khóa ngoại và chỉ mục |
| Blade, HTML, CSS, JavaScript | Giao diện máy chủ-render, thích ứng màn hình, thêm dòng hóa đơn |
| barryvdh/laravel-dompdf | Kết xuất PDF hóa đơn bán; QR được tạo từ dịch vụ truy xuất dùng chung |
| PHPUnit | Kiểm thử feature trên HTTP và cơ sở dữ liệu |

## Chương 2 — Phân tích yêu cầu

### 2.1. Tác nhân

| Tác nhân | Quyền và trách nhiệm |
|---|---|
| Khách hàng | Đăng ký/đăng nhập; xem giá, tìm/lọc sản phẩm; đặt hàng và xem lịch sử đơn thuộc tài khoản; tải PDF hóa đơn của chính mình; tra cứu QR công khai, không xem tồn chính xác hoặc thông tin cá nhân trên trang QR |
| Nhân viên | Đăng nhập khu quản trị; xem hồ sơ sản phẩm/tồn theo lô; lập/chỉnh sửa hóa đơn; điều chỉnh tồn có lý do; xử lí đơn, tải PDF hóa đơn, in tem và ghi nhật ký sự kiện |
| Quản trị viên | Có quyền nhân viên; thêm/sửa nhà cung cấp, quản lí danh mục và tài khoản khách, xem báo cáo, xóa sản phẩm chưa phát sinh giao dịch và quyết định sự kiện nào được công khai |

### 2.2. Yêu cầu chức năng

1. Đăng nhập và đăng xuất an toàn bằng session; giới hạn số lần thử đăng nhập.
2. Thêm, xem, tìm kiếm, lọc và cập nhật sản phẩm/giá bán; SKU không trùng; giá 0 không mở đặt hàng.
3. Quản trị viên thêm/sửa thông tin nhà cung cấp.
4. Lập hóa đơn với một hoặc nhiều mặt hàng, nhà cung cấp, ngày nhập và trạng thái thanh toán.
5. Với mỗi dòng hóa đơn, ghi nhận số lượng, giá nhập, nguồn gốc, ngày thu hoạch, hạn sử dụng và chứng nhận tùy chọn.
6. Máy chủ tính tổng tiền, sinh mã hóa đơn/mã lô/token QR và ghi hóa đơn, dòng hàng, lô cùng các mốc thu hoạch/tiếp nhận ban đầu trong một transaction.
7. Tồn kho của sản phẩm bằng tổng số lượng còn lại trên các lô liên quan.
8. Hiển thị chi tiết hóa đơn và liên kết tới mã truy xuất từng lô.
9. Tra cứu công khai theo token QR hóa đơn nhập/bán/lô, mã hóa đơn, SKU hoặc tên sản phẩm; mã/tên không tồn tại phải có thông báo rõ ràng.
10. Dashboard hiển thị số sản phẩm/nhà cung cấp, hóa đơn trong tháng, giá trị tồn kho và lô sắp hết hạn.
11. Mỗi lô có token QR khó đoán; trang công khai chỉ trả dữ liệu nguồn gốc cần thiết, tách khỏi hồ sơ hóa đơn nội bộ.
12. Ghi các mốc hành trình bất biến theo ứng dụng; kiểm tra liên kết HMAC khi hiển thị và cảnh báo nếu phát hiện sửa đổi.
13. Khu vực nội bộ xem tồn theo sản phẩm/lô và tạo điều chỉnh tăng/giảm có lý do, người thực hiện; không cho tồn âm.
14. Cho phép cập nhật số lượng/đơn giá trên các dòng hóa đơn hiện có; đồng bộ số lượng lô, tổng hóa đơn và lưu lịch sử thay đổi.
15. Từ hồ sơ sản phẩm mở được các lô và hóa đơn liên quan; có QR sản phẩm dẫn tới kết quả truy xuất công khai.
16. Khách có thể xem danh mục sản phẩm đang kinh doanh, tìm kiếm/lọc sản phẩm và mở trang thông tin/truy xuất; sản phẩm ngừng kinh doanh không hiển thị công khai.
17. Khách thêm sản phẩm có giá và tồn khả dụng vào giỏ; khi gửi đơn, máy chủ xác nhận lại tồn, khóa hàng theo hạn sử dụng gần nhất trước (FEFO), tạo đơn/hóa đơn bán và trừ tồn các lô trong một transaction.
18. Nhân viên/quản trị xác nhận, hoàn tất hoặc hủy đơn theo luồng hợp lệ; hủy hoàn số lượng về đúng lô, hoàn tất ghi sự kiện xuất hàng vào nhật ký truy xuất.
19. QR hóa đơn bán hiển thị mặt hàng, số tiền đơn và nguồn gốc các lô; tên người mua được che một phần, không công khai điện thoại/địa chỉ.
20. Khách có thể đăng ký/đăng nhập; tài khoản khách bị khóa không thể tiếp tục sử dụng khu vực khách hàng.
21. Chỉ khách đã đăng nhập mới được đặt hàng; mỗi đơn mới lưu liên kết tài khoản và chỉ chủ đơn được xem lịch sử/chi tiết hoặc tải PDF của mình.
22. Quản trị viên quản lí danh mục, khách hàng (xem hồ sơ, khóa/mở tài khoản) và báo cáo bán hàng có lọc thời gian.
23. Nhân viên và quản trị viên được tải PDF hóa đơn bán; PDF có QR truy xuất, còn thông tin người nhận không xuất hiện trên trang QR công khai.
24. Phân quyền tách rõ khách, nhân viên và quản trị viên; khách không truy cập dashboard/nghiệp vụ nội bộ, nhân viên không dùng các chức năng chỉ dành cho quản trị viên.

### 2.3. Yêu cầu phi chức năng

- **An toàn:** CSRF cho form, xác thực server-side, hash mật khẩu, escape Blade, phân quyền ở route/controller, khách chỉ xem đơn của mình, kiểm tra trạng thái tài khoản, không xóa sản phẩm đã có giao dịch và không công khai điện thoại/địa chỉ khách mua.
- **Toàn vẹn:** khóa ngoại, SKU/mã hóa đơn/mã lô/token truy xuất duy nhất; transaction khi lập hóa đơn; HMAC phát hiện thay đổi nhật ký.
- **Dễ sử dụng:** giao diện tiếng Việt, form có lỗi validation, trang truy xuất sử dụng được không cần tài khoản.
- **Khả chuyển:** SQLite dùng cho học tập/demo; có cấu hình kết nối MySQL.
- **Bảo trì:** tách route, model, controller, view, migration và feature test.

### 2.4. Use case tổng quát

```mermaid
flowchart LR
    Visitor[Khách tra cứu] --> U1((Quét QR / tra cứu SKU / hóa đơn / tên))
    Visitor --> U13((Xem và tìm sản phẩm công khai))
    Visitor --> U14((Đăng ký / đăng nhập tài khoản khách))
    Visitor --> U15((Đặt hàng và xem đơn của tôi))
    Visitor --> U16((Tải PDF hóa đơn của mình))
    Staff[Nhân viên] --> U2((Đăng nhập))
    Staff --> U3((Quản lí sản phẩm))
    Staff --> U4((Lập hóa đơn nhập))
    Staff --> U5((Xem hóa đơn và lô hàng))
    Admin[Quản trị viên] --> U2
    Admin --> U6((Quản lí nhà cung cấp))
    Admin --> U7((Xóa sản phẩm chưa giao dịch))
    Admin --> U17((Quản lí danh mục và khách hàng))
    Admin --> U18((Xem báo cáo bán hàng))
    Staff --> U9((Ghi nhật ký lô))
    Staff --> U10((In tem QR))
    Staff --> U11((Xem và điều chỉnh tồn theo lô))
    Staff --> U12((Chỉnh sửa hóa đơn có lưu lịch sử))
    Staff --> U19((Xử lí đơn bán và trạng thái))
    Staff --> U16
    Admin --> U9
    Admin --> U10
    Admin --> U11
    Admin --> U12
    Admin --> U19
    U4 --> U8((Sinh lô và cập nhật tồn kho))
    U1 --> U5
```

### 2.5. Luồng nghiệp vụ lập hóa đơn

1. Nhân viên chọn nhà cung cấp, ngày nhập, địa điểm tiếp nhận và trạng thái thanh toán.
2. Nhân viên nhập các dòng sản phẩm; mỗi dòng xác định sản phẩm, số lượng, đơn giá và dữ liệu nguồn gốc.
3. Trình duyệt hỗ trợ thêm/xóa dòng và hiển thị tổng tạm tính; đây chỉ là hỗ trợ giao diện.
4. Máy chủ kiểm tra khóa ngoại, số lượng, giá, dữ liệu nguồn gốc và mốc ngày.
5. Trong transaction, hệ thống sinh mã hóa đơn, lưu hóa đơn và từng dòng, sinh mã lô/token QR, ghi sự kiện thu hoạch (nếu có) và tiếp nhận, đặt tồn còn lại bằng số lượng nhập và tính lại tổng tiền.
6. Nếu một bước lưu lỗi, transaction rollback để không tồn tại hóa đơn thiếu dòng hoặc lô.
7. Hệ thống chuyển tới trang chi tiết; người dùng có thể xem nhật ký, in tem QR cho từng lô và bổ sung công đoạn tiếp theo.

### 2.6. Luồng đặt hàng và truy xuất hóa đơn bán

1. Quản trị viên cập nhật giá bán; sản phẩm có giá lớn hơn 0 và còn lô khả dụng mới được đặt hàng. Trang công khai không hiện số tồn.
2. Khách đăng ký/đăng nhập tài khoản; thêm sản phẩm vào giỏ và xác nhận tên, số điện thoại, địa chỉ nhận hàng. Máy chủ kiểm tra tài khoản còn hoạt động, sản phẩm/giá và khóa các lô còn hạn theo FEFO.
3. Trong transaction, hệ thống phân bổ số lượng từ một hay nhiều lô, giảm tồn, lưu đơn bán có `customer_id` cùng dòng hàng/giá tại thời điểm đặt, tạo hóa đơn bán với token QR và ghi trạng thái ban đầu.
4. Nếu tồn không đủ hoặc phát sinh lỗi, transaction rollback và không tạo hóa đơn/đơn bán dở dang.
5. Nhân viên đăng nhập để xác nhận đơn, đánh dấu hoàn tất hoặc hủy. Hủy trước khi hoàn tất trả số lượng về đúng lô; hoàn tất ghi sự kiện xuất hàng vào chuỗi nhật ký lô.
6. Trang QR hóa đơn bán hiển thị mặt hàng, tổng tiền và nguồn gốc lô. Tên khách chỉ hiển thị dạng che một phần; điện thoại, địa chỉ và ghi chú xử lí không có trên trang công khai.
7. Khách xem danh sách/chi tiết đơn trong khu vực tài khoản; quyền truy vấn được giới hạn theo `customer_id`. Khách tải PDF hóa đơn của chính mình; nhân viên/quản trị viên tải từ khu quản trị. PDF có QR truy xuất và thông tin nhận hàng.

**Giới hạn nghiệp vụ:** trạng thái chờ/xác nhận/hoàn tất không phải bằng chứng đã thanh toán; không có tích hợp ngân hàng, cổng thanh toán, hãng vận chuyển hoặc hóa đơn điện tử có mã cơ quan thuế.

## Chương 3 — Phân tích và thiết kế hệ thống

### 3.1. Kiến trúc triển khai

```mermaid
flowchart TD
    Browser[Trình duyệt] -->|HTTP/HTTPS| Routes[Laravel Web Routes]
    Routes --> Middleware[Session Auth / Role / CSRF]
    Middleware --> Controllers[Controllers + Validation]
    Controllers --> Models[Eloquent Models]
    Models --> Database[(SQLite / MySQL)]
    Controllers --> Blade[Blade Views]
    Blade --> Browser
    Browser -->|GET public trace| Trace[TraceabilityController]
    Trace --> Models
```

### 3.2. Mô hình dữ liệu

```mermaid
erDiagram
    USERS ||--o{ INVOICES : creates
    PRODUCT_CATEGORIES ||--o{ PRODUCTS : categorizes
    SUPPLIERS ||--o{ INVOICES : supplies
    INVOICES ||--|{ INVOICE_ITEMS : contains
    PRODUCTS ||--o{ INVOICE_ITEMS : purchased
    PRODUCTS ||--o{ BATCHES : has
    INVOICE_ITEMS ||--o| BATCHES : records
    BATCHES ||--o{ BATCH_EVENTS : tracks
    USERS ||--o{ BATCH_EVENTS : records
    BATCHES ||--o{ BATCH_INVENTORY_ADJUSTMENTS : adjusted
    USERS ||--o{ BATCH_INVENTORY_ADJUSTMENTS : records
    INVOICES ||--o{ INVOICE_EDITS : revised
    USERS ||--o{ INVOICE_EDITS : records
    PRODUCTS ||--o{ SALES_ORDER_ITEMS : sold
    SALES_ORDERS ||--|{ SALES_ORDER_ITEMS : contains
    USERS o|--o{ SALES_ORDERS : customer_account
    SALES_ORDERS ||--|| SALES_INVOICES : invoiced
    SALES_ORDER_ITEMS ||--o{ SALES_ORDER_BATCH_ALLOCATIONS : allocated
    BATCHES ||--o{ SALES_ORDER_BATCH_ALLOCATIONS : fulfills
    SALES_ORDERS ||--o{ SALES_ORDER_STATUS_HISTORIES : logs
    USERS o|--o{ SALES_ORDER_STATUS_HISTORIES : updates

    USERS {
        bigint id PK
        string name
        string email UK
        string password
        string role
        string phone nullable
        text delivery_address nullable
        boolean is_active
    }
    PRODUCT_CATEGORIES {
        bigint id PK
        string name UK
        text description
    }
    SUPPLIERS {
        bigint id PK
        string name
        string phone
        string email
        string address
    }
    PRODUCTS {
        bigint id PK
        string sku UK
        string name
        string category
        string unit
        decimal sale_price
        boolean is_active
    }
    INVOICES {
        bigint id PK
        string code UK
        string trace_code UK
        bigint supplier_id FK
        bigint user_id FK
        date issued_at
        string receiving_location
        string status
        decimal total_amount
    }
    INVOICE_ITEMS {
        bigint id PK
        bigint invoice_id FK
        bigint product_id FK
        decimal quantity
        decimal unit_price
        decimal line_total
    }
    BATCHES {
        bigint id PK
        string code UK
        string trace_code UK
        string event_chain_head
        bigint product_id FK
        bigint invoice_item_id FK
        string origin
        date harvested_at
        date expires_at
        string certification
        decimal quantity
        decimal remaining_quantity
    }
    BATCH_EVENTS {
        bigint id PK
        bigint batch_id FK
        bigint user_id FK
        string event_type
        datetime event_at
        string location
        text details
        string reference_code
        boolean is_public
        string previous_hash
        string event_hash
    }
    BATCH_INVENTORY_ADJUSTMENTS {
        bigint id PK
        bigint batch_id FK
        bigint user_id FK
        decimal quantity_delta
        text reason
        datetime created_at
    }
    INVOICE_EDITS {
        bigint id PK
        bigint invoice_id FK
        bigint user_id FK
        text reason
        json changes
        datetime created_at
    }
    SALES_ORDERS {
        bigint id PK
        string order_number UK
        string trace_code UK
        bigint customer_id FK nullable
        string customer_name
        string customer_phone
        text delivery_address
        string status
        decimal total_amount
        datetime placed_at
    }
    SALES_ORDER_ITEMS {
        bigint id PK
        bigint sales_order_id FK
        bigint product_id FK
        decimal quantity
        decimal unit_price
        decimal line_total
    }
    SALES_ORDER_BATCH_ALLOCATIONS {
        bigint id PK
        bigint sales_order_item_id FK
        bigint batch_id FK
        decimal quantity
    }
    SALES_INVOICES {
        bigint id PK
        bigint sales_order_id FK
        string invoice_number UK
        string trace_code UK
        decimal total_amount
        datetime issued_at
    }
    SALES_ORDER_STATUS_HISTORIES {
        bigint id PK
        bigint sales_order_id FK
        bigint user_id FK
        string from_status
        string to_status
        text reason
        datetime created_at
    }
```

### 3.3. Từ điển dữ liệu

| Bảng | Ý nghĩa | Ràng buộc chính |
|---|---|---|
| `users` | Tài khoản nhân viên, quản trị viên và khách hàng | `email` duy nhất; role `admin`/`staff`/`customer`; khách có thể bị khóa |
| `product_categories` | Danh mục sản phẩm do quản trị viên quản lí | Tên duy nhất; khi đổi tên, các sản phẩm cùng tên danh mục được cập nhật |
| `suppliers` | Hợp tác xã, nông trại, nhà cung cấp | Tên bắt buộc; thông tin liên lạc có thể trống |
| `products` | Danh mục sản phẩm và giá bán; không chứa số tồn trực tiếp | `sku` duy nhất; giá 0 nghĩa là chưa mở bán |
| `invoices` | Chứng từ nhập hàng | Mã hóa đơn và token truy xuất công khai duy nhất; khóa ngoại tới nhà cung cấp và người lập |
| `invoice_items` | Sản phẩm, số lượng, đơn giá trong hóa đơn | Khóa ngoại hóa đơn/sản phẩm; lưu thành tiền |
| `batches` | Hồ sơ nguồn gốc, tồn và token QR của một lô | Mã và token duy nhất; mỗi dòng hóa đơn tạo tối đa một lô |
| `batch_events` | Nhật ký công đoạn và chuỗi dấu kiểm tra | Khóa ngoại lô/người ghi; nối `previous_hash` và HMAC; sự kiện cũ không có chức năng sửa/xóa |
| `batch_inventory_adjustments` | Nhật ký thay đổi tồn theo lô | Ghi delta có dấu, lý do, người thao tác; không cho tồn âm |
| `invoice_edits` | Lịch sử cập nhật hóa đơn | Ghi lý do và JSON các giá trị trước/sau; không xóa dòng hóa đơn |
| `sales_orders` | Đơn khách đặt từ danh mục công khai | Mã đơn và token truy xuất duy nhất; `customer_id` nullable để giữ các đơn cũ; thông tin nhận hàng không hiển thị công khai |
| `sales_order_items` | Danh sách sản phẩm, lượng và giá chốt theo đơn | Lưu snapshot giá bán tại lúc đặt |
| `sales_order_batch_allocations` | Lượng hàng của mỗi dòng đơn lấy từ từng lô | Khóa ngoại lô và dòng đơn; làm căn cứ truy xuất/hoàn tồn |
| `sales_invoices` | Hóa đơn bán nội bộ sinh tự động từ đơn | Một hóa đơn cho một đơn; token QR ngẫu nhiên; không phải hóa đơn điện tử thuế |
| `sales_order_status_histories` | Nhật ký chuyển trạng thái đơn | Lưu trạng thái trước/sau, lý do và nhân viên xử lí |
| `sessions` | Phiên đăng nhập Laravel | ID phiên là khóa chính; dữ liệu phiên phía máy chủ |

`products.category` lưu tên danh mục và được đối chiếu với `product_categories.name` qua validation; đây là liên kết logic được cập nhật khi đổi tên danh mục, chưa phải khóa ngoại SQL.

**Quy tắc tồn kho prototype:** `tồn sản phẩm = SUM(batches.remaining_quantity)`. Khi lập hóa đơn nhập, `quantity` và `remaining_quantity` khởi tạo bằng lượng nhập. Đơn bán phân bổ từ lô còn hạn theo FEFO (hạn gần nhất trước), ghi rõ lượng từng lô và giảm tồn trong cùng transaction; hủy đơn trước khi hoàn tất trả đúng lượng về các lô. Điều chỉnh kiểm kê ghi delta có dấu; sửa lượng nhập dịch chuyển tồn theo chênh lệch để bảo toàn điều chỉnh trước đó. Hệ thống từ chối nếu không đủ hàng hoặc tồn âm. Đặt hàng không thu tiền trực tuyến và không tự xác nhận thanh toán.

### 3.4. Thiết kế URL chính

| Phương thức | URL | Vai trò |
|---|---|---|
| GET/POST | `/khach-hang/dang-ky`, `/khach-hang/dang-nhap` | Đăng ký/đăng nhập khu khách hàng |
| POST | `/khach-hang/dang-xuat` | Đăng xuất tài khoản khách |
| GET/POST | `/quan-tri/dang-nhap` | Đăng nhập nhân viên/quản trị viên, throttle |
| POST | `/quan-tri/dang-xuat` | Đăng xuất khu quản trị |
| GET | `/tong-quan` | Dashboard, chỉ nhân viên/quản trị viên |
| GET/POST | `/san-pham`, `/san-pham/tao-moi` | Danh sách và thêm sản phẩm |
| GET | `/san-pham/{product}` | Hồ sơ nội bộ: tồn theo lô, QR và hóa đơn liên quan |
| GET/PUT | `/san-pham/{product}/chinh-sua` / `/san-pham/{product}` | Sửa thông tin sản phẩm |
| POST | `/san-pham/{product}/lo-hang/{batch}/dieu-chinh-ton` | Điều chỉnh tồn lô có lý do, yêu cầu đăng nhập |
| GET | `/tem-san-pham/{sku}/qr.svg` | Trả QR sản phẩm tới tra cứu SKU công khai |
| GET | `/nha-cung-cap` | Danh sách nhà cung cấp |
| GET/POST/PUT | `/nha-cung-cap/...` | Quản trị nhà cung cấp, chỉ admin |
| GET/POST/PUT/DELETE | `/quan-ly-danh-muc` và `/quan-ly-danh-muc/{category}` | Quản lí danh mục, chỉ admin |
| GET | `/quan-ly-khach-hang` và `/quan-ly-khach-hang/{customer}` | Tìm khách, xem hồ sơ/lịch sử đơn, chỉ admin |
| PATCH | `/quan-ly-khach-hang/{customer}/trang-thai` | Khóa/mở tài khoản khách, chỉ admin |
| GET | `/bao-cao-ban-hang` | Thống kê theo khoảng ngày, chỉ admin |
| GET/POST | `/hoa-don`, `/hoa-don/tao-moi` | Danh sách và lập hóa đơn |
| GET | `/hoa-don/{invoice}` | Chi tiết hóa đơn và mã lô |
| GET/PUT | `/hoa-don/{invoice}/chinh-sua` / `/hoa-don/{invoice}` | Sửa trạng thái, ghi chú, số lượng/đơn giá các dòng; lưu lịch sử |
| GET | `/hoa-don/{invoice}/tem-lo` | In tem QR theo lô, yêu cầu đăng nhập |
| GET | `/tem-truy-xuat/{traceCode}/qr.svg` | Trả ảnh QR cho một token lô |
| GET | `/tem-hoa-don/{traceCode}/qr.svg` | Trả ảnh QR cho token hóa đơn, dẫn tới trang công khai đã lọc |
| POST | `/lo-hang/{batch}/nhat-ky` | Ghi nối tiếp một sự kiện hành trình, yêu cầu đăng nhập |
| GET | `/truy-xuat/{code?}` | Tra cứu công khai theo token QR/SKU/mã hóa đơn hoặc tên sản phẩm |
| GET | `/` và `/cua-hang` | Danh mục công khai; tìm theo tên/SKU và lọc nhóm hàng |
| GET | `/cua-hang/{sku}` | Chi tiết sản phẩm đang kinh doanh và liên kết truy xuất lô |
| GET/POST/PUT/DELETE | `/gio-hang` và `/gio-hang/{product}` | Quản lí giỏ hàng tạm của khách |
| GET/POST | `/thanh-toan` | Đặt hàng bằng tài khoản khách đã đăng nhập |
| GET | `/tai-khoan/don-hang` | Lịch sử đơn của khách đang đăng nhập |
| GET | `/tai-khoan/don-hang/{salesOrder}` | Chi tiết đơn của chính khách sở hữu |
| GET | `/tai-khoan/don-hang/{salesOrder}/hoa-don.pdf` | Tải PDF hóa đơn của chính chủ đơn |
| GET | `/don-hang/{traceCode}` | Tra cứu công khai hóa đơn bán và các lô được phân bổ |
| GET | `/tem-hoa-don-ban/{traceCode}/qr.svg` | Ảnh QR dẫn đến tra cứu hóa đơn bán |
| GET/PUT | `/quan-ly-don-hang/{salesOrder}` | Nhân viên/quản trị viên xem và xử lí đơn |
| GET | `/quan-ly-don-hang/{salesOrder}/hoa-don.pdf` | Nhân viên/quản trị viên tải PDF hóa đơn |

### 3.5. Mã nguồn sơ đồ PlantUML

Các sơ đồ được lưu dưới dạng mã nguồn `.puml` để có thể chỉnh sửa và kết xuất hình độc lập. Danh mục và hướng dẫn cài PlantUML trong VS Code xem tại [docs/plantuml/README.md](plantuml/README.md).

| Sơ đồ | Mã nguồn |
|---|---|
| Use Case | [01-use-case.puml](plantuml/01-use-case.puml) |
| Kiến trúc Laravel MVC | [02-architecture.puml](plantuml/02-architecture.puml) |
| ERD dữ liệu | [03-erd.puml](plantuml/03-erd.puml) |
| Ngữ cảnh hệ thống | [04-context.puml](plantuml/04-context.puml) |
| DFD mức 0 | [05-dfd-level-0.puml](plantuml/05-dfd-level-0.puml) |
| DFD mức 1: đặt hàng và truy xuất | [06-dfd-level-1-order-trace.puml](plantuml/06-dfd-level-1-order-trace.puml) |
| Hoạt động khách đặt hàng | [07-activity-customer-order.puml](plantuml/07-activity-customer-order.puml) |
| Tuần tự tra cứu hóa đơn bằng QR | [08-sequence-invoice-trace.puml](plantuml/08-sequence-invoice-trace.puml) |
| Hoạt động phân bổ tồn FEFO | [09-activity-fefo-inventory.puml](plantuml/09-activity-fefo-inventory.puml) |
| Vòng đời trạng thái đơn bán | [10-order-status-state.puml](plantuml/10-order-status-state.puml) |
| Tuần tự lập/chỉnh sửa hóa đơn nhập | [11-sequence-purchase-invoice-edit.puml](plantuml/11-sequence-purchase-invoice-edit.puml) |
| Hoạt động điều chỉnh tồn theo lô | [12-activity-inventory-adjustment.puml](plantuml/12-activity-inventory-adjustment.puml) |
| Tuần tự chatbot truy xuất | [13-sequence-traceability-chatbot.puml](plantuml/13-sequence-traceability-chatbot.puml) |
| Sơ đồ triển khai hệ thống | [14-deployment.puml](plantuml/14-deployment.puml) |

Để kết xuất: cài extension PlantUML của `jebbs` và Java trên máy, mở tệp `.puml` trong VS Code, dùng lệnh **PlantUML: Preview Current Diagram** (Alt+D), sau đó **PlantUML: Export Current Diagram** thành SVG hoặc PNG. Nếu trình kết xuất yêu cầu, cài Graphviz và bảo đảm lệnh `dot` có trong `PATH`. Dùng ảnh SVG/PNG đã xuất làm hình minh họa trong báo cáo; mã `.puml` là nguồn chỉnh sửa.

## Chương 4 — Cài đặt và hướng dẫn sử dụng

### 4.1. Môi trường và cài đặt

1. Cài PHP 8.2+, Composer 2 và bật extension `pdo_sqlite` hoặc `pdo_mysql`.
2. Mở PowerShell tại thư mục mã nguồn, chạy `composer install`.
3. Chạy `composer run setup` để tạo `.env`, khóa ứng dụng, SQLite và chạy migration/seeder.
4. Chạy `php artisan serve --host=0.0.0.0 --port=8000`, mở `http://127.0.0.1:8000` trên máy chủ.
5. Đăng nhập tài khoản demo ở README; thay mật khẩu trước khi sử dụng trên môi trường dùng chung.

**Quét QR trên điện thoại trong mạng nội bộ:** điện thoại và máy chủ cần cùng Wi-Fi. Đặt `APP_URL` và `TRACEABILITY_PUBLIC_URL` trong `.env` thành `http://<IPv4-máy-chủ>:8000` (xem IPv4 bằng `ipconfig`), chạy `php artisan config:clear`, sau đó truy cập địa chỉ IPv4 đó từ điện thoại. Tường lửa Windows phải cho phép PHP trên mạng Private. Không dùng `127.0.0.1` hoặc `localhost` trong URL QR vì các địa chỉ này trỏ về chính điện thoại khi được quét.

### 4.2. Kịch bản demo đề xuất

1. Đăng nhập quản trị viên và mở danh sách sản phẩm.
2. Tạo một sản phẩm mới có SKU duy nhất.
3. Tạo hoặc cập nhật nhà cung cấp.
4. Tạo hóa đơn nhập có từ hai dòng hàng; nhập vùng trồng, ngày thu hoạch, hạn sử dụng và chứng nhận.
5. Kiểm tra tổng hóa đơn, trạng thái, tồn kho và nhật ký từng lô trên trang chi tiết.
6. Mở hồ sơ sản phẩm để kiểm tra tổng tồn, điều chỉnh một lô kèm lý do và xem hóa đơn liên quan.
7. Sửa số lượng hóa đơn, xác nhận tồn lô/tổng tiền được cập nhật và lịch sử chỉnh sửa được lưu; thử giảm dưới mức tồn để xác nhận hệ thống từ chối.
8. Đăng ký tài khoản khách, đăng xuất rồi đăng nhập lại tại `/khach-hang/dang-nhap`; xác nhận khách không mở được dashboard quản trị.
9. Từ tài khoản khách, chọn hàng và đặt đơn; mở lịch sử đơn, chi tiết, tải PDF hóa đơn và quét QR để xem các lô liên quan.
10. Mở lại cửa hàng ở chế độ khách chưa đăng nhập; tìm/lọc sản phẩm, thêm vào giỏ và xác nhận checkout yêu cầu đăng nhập.
11. Đăng nhập nhân viên, xác nhận có thể xử lí đơn và tải PDF nhưng không mở được quản lí khách hàng/danh mục/báo cáo hoặc form thêm/sửa nhà cung cấp.
12. Đăng nhập quản trị viên; quản lí danh mục, xem lịch sử đơn theo khách, khóa/mở tài khoản và lọc báo cáo theo ngày.
13. Tra cứu một mã không tồn tại và kiểm tra thông báo lỗi phù hợp.

### 4.3. Danh mục ảnh cần bổ sung vào bản nộp

- Hình 4.1. Trang đăng nhập khách hàng và trang đăng nhập nhân viên/quản trị viên.
- Hình 4.2. Dashboard sau khi seed dữ liệu mẫu.
- Hình 4.3. Danh sách và form sản phẩm.
- Hình 4.4. Danh sách nhà cung cấp theo vai trò.
- Hình 4.5. Form lập hóa đơn nhiều dòng.
- Hình 4.6. Trang chi tiết hóa đơn và liên kết lô.
- Hình 4.7. Kết quả tra cứu mã lô công khai.
- Hình 4.8. Kết quả validation dữ liệu ngày không hợp lệ.
- Hình 4.9. Bản in tem QR và timeline sự kiện trên điện thoại.
- Hình 4.10. Hồ sơ sản phẩm: tồn kho theo lô và hóa đơn liên quan.
- Hình 4.11. Lịch sử chỉnh sửa hóa đơn và phiếu điều chỉnh tồn.
- Hình 4.12. Danh mục công khai, giỏ hàng và form đặt mua.
- Hình 4.13. Đơn bán trong khu vực nội bộ và QR hóa đơn truy xuất.
- Hình 4.14. Đăng ký/đăng nhập và lịch sử đơn của khách hàng.
- Hình 4.15. Quản lí khách hàng, trạng thái tài khoản và danh mục trong khu quản trị.
- Hình 4.16. Báo cáo bán hàng theo thời gian và hóa đơn PDF có mã QR.

## Chương 5 — Kiểm thử và đánh giá

### 5.1. Kế hoạch kiểm thử

Chạy các feature test tự động bằng `php artisan test`. Khi hoàn thiện báo cáo, ghi lại ngày chạy, phiên bản PHP, cơ sở dữ liệu, số kiểm thử thành công/thất bại và ảnh terminal thực tế; không điền kết quả chưa chạy.

| Mã | Tình huống | Kết quả mong đợi |
|---|---|---|
| TC-01 | Khách mở dashboard quản trị | Chuyển tới trang đăng nhập; danh mục công khai vẫn truy cập được |
| TC-02 | Đăng nhập đúng tài khoản | Tạo session và chuyển dashboard |
| TC-03 | Đăng nhập sai hoặc thử quá giới hạn | Không đăng nhập; lỗi/giới hạn request được thông báo |
| TC-04 | Nhân viên mở trang quản trị nhà cung cấp | HTTP 403 |
| TC-05 | Tạo hóa đơn một dòng hợp lệ | Có hóa đơn, dòng hàng, lô; tổng và tồn đúng |
| TC-06 | Hóa đơn nhiều dòng hợp lệ | Mỗi dòng có mã lô, tổng hóa đơn bằng tổng thành tiền |
| TC-07 | Hạn sử dụng trước ngày thu hoạch | Validation lỗi; không có hóa đơn/lô được lưu |
| TC-08 | Tra cứu đúng mã lô hoặc mã hóa đơn | Hiển thị sản phẩm, nguồn gốc, ngày, chứng nhận và các lô thuộc hóa đơn |
| TC-09 | Tra cứu mã không tồn tại | Hiển thị thông báo không tìm thấy |
| TC-10 | Xóa sản phẩm đã có hóa đơn/lô | Từ chối xóa, giữ nguyên lịch sử |
| TC-11 | Sửa dữ liệu sự kiện sau khi ghi | Kiểm tra HMAC không hợp lệ và trang công khai hiện cảnh báo |
| TC-12 | Nhân viên gửi yêu cầu ẩn sự kiện | Máy chủ vẫn lưu sự kiện công khai; chỉ admin được chọn phạm vi hiển thị |
| TC-13 | Tra cứu bằng QR lô hoặc mã hóa đơn | Hiển thị lô/hành trình nhưng không hiển thị giá, thanh toán, tồn kho hay ghi chú nội bộ |
| TC-14 | Quét QR riêng của hóa đơn | Tìm đúng hóa đơn và các lô liên quan; không lộ trường tài chính/nội bộ |
| TC-15 | Tìm theo một phần tên sản phẩm | Trả về sản phẩm và các lô phù hợp với tên tìm kiếm |
| TC-16 | Điều chỉnh tồn một lô tăng/giảm | Cập nhật tồn; lưu delta, lý do và người thao tác |
| TC-17 | Giảm tồn hoặc sửa lượng nhập thấp hơn tồn đã điều chỉnh | Từ chối thao tác; dữ liệu trước đó không đổi |
| TC-18 | Sửa số lượng/đơn giá hóa đơn | Cập nhật lô và tổng tiền; ghi nhật ký chỉnh sửa |
| TC-19 | Mở hồ sơ sản phẩm nội bộ | Xem tổng tồn, các lô, QR sản phẩm và hóa đơn liên quan |
| TC-20 | Khách tìm và xem sản phẩm trong danh mục công khai | Chỉ hiển thị sản phẩm đang kinh doanh; tìm/lọc hoạt động; không lộ tồn và liên kết truy xuất mở được |
| TC-21 | Khách đặt sản phẩm có giá và tồn | Tạo đơn/hóa đơn bán; phân bổ FEFO; giảm tồn đúng lô |
| TC-22 | Khách đặt số lượng vượt tồn hoặc lô đã hết hạn | Validation; transaction rollback; không sinh đơn/hóa đơn |
| TC-23 | Nhân viên hủy đơn trước hoàn tất | Khôi phục tồn về các lô đã phân bổ và lưu lịch sử trạng thái |
| TC-24 | Mở QR hóa đơn bán công khai | Hiển thị lô nguồn và tên khách che một phần; không lộ điện thoại/địa chỉ |
| TC-25 | Hoàn tất đơn bán | Ghi sự kiện xuất hàng công khai vào nhật ký HMAC của lô |
| TC-26 | Khách đăng ký/đăng nhập và mở dashboard | Vai trò khách được tạo đúng; truy cập trang nội bộ bị từ chối |
| TC-27 | Khách mở lịch sử/chi tiết đơn của tài khoản khác | Chỉ hiện đơn của chính chủ; đơn tài khoản khác trả về không tìm thấy |
| TC-28 | Nhân viên mở chức năng chỉ dành cho quản trị viên | Bị từ chối truy cập quản lí khách/danh mục/báo cáo |
| TC-29 | Chủ đơn/nhân viên tải hóa đơn PDF | Tạo PDF có QR; khách khác không tải được hóa đơn |
| TC-30 | Lọc báo cáo bán hàng theo khoảng ngày | Tổng hợp đúng đơn trong kỳ và loại đơn hủy khỏi doanh thu |

### 5.2. Tiêu chí và kết quả đánh giá

Đánh giá trong phiên bản này tập trung vào tính đúng đắn của các luồng chức năng và một số thuộc tính bảo vệ dữ liệu; không đo độ chính xác nguồn gốc ngoài đời, hiệu năng tải lớn hay mức độ tương đương với sản phẩm thương mại.

| Tiêu chí | Minh chứng / cách đánh giá | Kết quả hiện tại |
|---|---|---|
| Tính nhất quán khi lập hóa đơn | Feature test kiểm tra hóa đơn, dòng hàng, lô, sự kiện, tổng tiền và tồn kho | Đạt trong kịch bản kiểm thử tự động |
| Điều chỉnh tồn và sửa hóa đơn | Feature test kiểm tra tồn sau điều chỉnh/sửa lượng, nhật ký người dùng và lý do, trường hợp không cho tồn âm | Đạt trong các kịch bản kiểm thử tự động |
| Đặt hàng và phân bổ lô | Feature test kiểm tra hóa đơn bán, FEFO, tồn sau mua, rollback khi thiếu hàng và hoàn tồn khi hủy | Đạt trong các kịch bản kiểm thử tự động |
| Bảo vệ thông tin người mua | Assertion trang QR chỉ che tên; lịch sử và PDF được giới hạn theo chủ đơn/quyền nhân viên | Đạt trong các kịch bản kiểm thử tự động |
| Phân quyền ba vai trò | Kiểm thử đăng nhập khách/nhân viên/quản trị và các route theo quyền | Đạt trong các kịch bản kiểm thử tự động |
| Báo cáo và xuất PDF | Kiểm thử bộ lọc thời gian, loại trừ đơn hủy và header PDF | Đạt trong các kịch bản kiểm thử tự động |
| Tra cứu theo mã lô/QR/SKU/hóa đơn | Feature test và thao tác thử trên ứng dụng | Tra được lô và sự kiện; trang hóa đơn công khai không trả chi tiết giá/thanh toán |
| Phân tách dữ liệu công khai/nội bộ | Assertion không xuất hiện tổng tiền, thanh toán, tồn kho và ghi chú nội bộ | Đạt trong kịch bản kiểm thử hiện có |
| Phát hiện sửa đổi nhật ký | Thay đổi dữ liệu sự kiện trong test rồi xác minh HMAC | Phát hiện sai lệch trong kịch bản kiểm thử |
| Quyền ghi nhận sự kiện | Kiểm tra nhân viên không thể đặt sự kiện thành nội bộ | Đạt trong kịch bản kiểm thử hiện có |
| Khả năng vận hành demo qua Wi-Fi | Mở trang bằng IPv4 LAN, tải ảnh QR và truy cập trang kết quả | Đã thử trên mạng nội bộ; không đại diện triển khai Internet |

**Kết quả chạy tự động gần nhất:** PHP 8.4.27; Laravel 12.70.2; SQLite in-memory cho test; 30 test feature, 271 assertions, tất cả đạt. Đây là kiểm thử phần mềm, không phải thử nghiệm người dùng hoặc chứng minh chất lượng dữ liệu nhà cung cấp. Trước khi nộp, chạy lại trên phiên bản cuối và lưu ảnh/log kiểm thử thực tế làm minh chứng.

## Kết luận và hướng phát triển

Đồ án đã phân tích, thiết kế và hiện thực một prototype Laravel kết nối danh mục công khai, giỏ hàng/đơn bán, hóa đơn bán, phân bổ tồn theo lô, hóa đơn nhập và truy xuất hai chiều. Kết quả kiểm thử chứng minh các luồng trong phạm vi demo và các ranh giới riêng tư đã chọn; không chứng minh nguồn gốc thực tế, giao dịch thanh toán, tư cách hóa đơn thuế, mức độ phù hợp với mọi cửa hàng hoặc khả năng vận hành như một nền tảng thương mại.

Hướng phát triển tiếp theo, nếu được yêu cầu trong đề cương, gồm: kết nối cổng thanh toán và đối soát; phát hành hóa đơn điện tử hợp pháp qua nhà cung cấp được cấp phép; tích hợp giao vận/trạng thái giao hàng; thử nghiệm có người dùng; xác thực chứng từ/chứng nhận từ đơn vị phát hành; thử tải và triển khai HTTPS. Các hạng mục này là đề xuất tương lai, không thuộc kết quả đã hoàn thành.

## Tài liệu tham khảo

1. Laravel Documentation, Laravel 12.x, <https://laravel.com/docs/12.x>.
2. PHP Manual, <https://www.php.net/manual/>.
3. SQLite Documentation, <https://www.sqlite.org/docs.html>.
4. MySQL Reference Manual, <https://dev.mysql.com/doc/refman/8.0/en/>.

> Bổ sung giáo trình, tiêu chuẩn truy xuất nguồn gốc và tài liệu nghiệp vụ theo yêu cầu của giảng viên; chuẩn hóa trích dẫn theo quy định của cơ sở đào tạo.
