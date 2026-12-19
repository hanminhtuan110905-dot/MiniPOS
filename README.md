# MiniPOS

Ứng dụng bán lẻ cho shop thời trang dùng chung kho giữa quầy và đơn giao hàng. Giao diện tiếng Việt, tiền tệ VND. Mỗi shop làm việc với một điểm bán và một kho chính.

## Xem nhanh

Các màn hình quản lý dùng menu ngang. Bộ lọc nằm ở đầu danh sách, các thao tác thêm, nhập và in ở ngay dưới. Nút bảng bên phải cho phép chọn cột. Trên điện thoại, vuốt ngang để xem thêm cột. Ảnh bên dưới dùng dữ liệu mẫu.

**Đơn hàng** lọc theo ngày lập (giờ Việt Nam), kênh bán và thanh toán. Dòng tổng trang bỏ qua đơn đã hủy. Khi mở từ Tổng quan, danh sách giữ khoảng ngày đang xem.

![Danh sách đơn hàng và các trạng thái xử lý](docs/screenshots/orders.png)

**Kho hàng** hiển thị tổng tồn thực tế, số đã giữ và số có thể bán trên tất cả các trang khớp bộ lọc. Chọn mã SKU để xem thẻ kho.

![Tra tồn theo mã, nhóm hàng, màu và kích cỡ](docs/screenshots/inventory.png)

**Báo cáo → Doanh thu theo nhân viên** cho chủ cửa hàng và quản lý. Chọn khoảng ngày, kênh bán và nhân viên, sau đó bấm **Lọc**. Có thể sắp xếp, ẩn cột, in và xuất CSV.

![Báo cáo theo nhân viên, doanh thu sau trả và các phương thức thanh toán](docs/screenshots/staff.png)

- **Người lập đơn** tính theo ngày tạo đơn, chỉ gồm đơn hoàn thành hoặc đã trả hàng. Tổng bán là giá trị trước chiết khấu. Doanh thu sau trả đã trừ chiết khấu và giá trị trả hàng. Thực thu cộng các khoản đã ghi nhận của những đơn này, kể cả thu hoặc hoàn sau kỳ.
- **Thu ngân** tính theo ngày giao dịch và người thực thu hoặc hoàn tiền. Ví dụ, một đơn COD lập hôm qua được thu hôm nay sẽ xuất hiện trong báo cáo thu ngân hôm nay.
- **Kiểm kê tiền** đối chiếu số tiền nhập với tiền mặt của bộ lọc đang áp dụng. Công cụ này không ghi phiếu chốt ca. Khi đối chiếu tiền theo ca, chọn thu ngân, tính riêng tiền đầu ca và thu chi ngoài bán hàng.

Tại quầy, nhân viên có thể tìm mã theo màu và kích cỡ, treo hóa đơn rồi mở lại, áp dụng giảm giá và thanh toán. Khi có đơn giao hàng, chọn **Đơn hàng → Chờ xuất kho** để kiểm tra các đơn đã giữ hàng.

![Quầy bán hàng với giỏ hàng, chọn nhanh theo màu và size, tính tiền thừa](docs/screenshots/pos.png)

**Tổng quan** tách tiền thu tại quầy và giao hàng, hiển thị đơn cần xử lý, các mã sắp hết và hàng bán chạy. Ảnh chụp sử dụng dữ liệu mẫu.

![Tổng quan thu tiền, tình trạng đơn hàng và kho hàng](docs/screenshots/dashboard.png)

## Chạy trên Laravel Herd

Dự án dùng Laravel 12, Blade và JavaScript thuần. Dùng PHP 8.4 hoặc 8.5 với Composer và driver PDO tương ứng. Giao diện trong `public/retail` chạy trực tiếp, không cần mở Vite.

### Nâng cấp từ phiên bản cũ

Sao lưu cơ sở dữ liệu trước khi chạy migration. Giữ nguyên `.env` và `APP_KEY` của ứng dụng. Hãy kiểm tra đúng tên database trước khi cập nhật.

```powershell
Set-Location "$env:USERPROFILE\Herd\MiniPOS"
git status --short
git fetch origin
git switch feature/retail-pos
composer install
php artisan config:clear
php artisan migrate
php artisan view:clear
```

Nếu có thay đổi cục bộ, lưu chúng vào commit riêng trước khi đổi nhánh. Không chạy `migrate:fresh` trên dữ liệu của shop.

Mở [minipos.test](http://minipos.test) trong Herd. Mỗi shop cũ được gán điểm bán và kho mặc định. Các đơn và số dư tồn cũ được giữ nguyên. Giao dịch trước ngày nâng cấp chưa có sổ thanh toán chi tiết nên sẽ không được cộng vào biểu đồ thực thu mới.

### Cài mới để thử bằng SQLite trên Windows

Từ thư mục dự án vừa tải về, chạy các lệnh sau.

```powershell
composer install
Copy-Item .env.example .env
New-Item -ItemType File database/database.sqlite
php artisan key:generate
php artisan migrate
```

Với MySQL hoặc MariaDB, tạo database riêng, đặt `DB_CONNECTION=mysql` và cấu hình thông tin kết nối trong `.env` trước khi migrate. Thư mục web của máy chủ phải trỏ tới `public`.

## Thử một ca bán hàng

1. Đăng ký chủ cửa hàng. Trong **Cài đặt**, cập nhật thông tin in trên hóa đơn và tạo mã mời cho từng nhân viên. Mã dùng một lần, còn hiệu lực 24 giờ.
2. Vào **Sản phẩm**, thêm các mã áo theo màu và size. Có thể tải mẫu CSV, nhập tối đa 1.000 dòng mỗi đợt và kiểm tra 20 dòng hợp lệ đầu tiên trước khi xác nhận. Dòng lỗi và mã trùng được báo riêng.
3. Mở **Kênh bán → Bán tại quầy**, quét SKU hoặc tìm theo tên. F2 tìm hàng, F4 tìm khách, F9 thanh toán, F10 treo đơn. Giỏ tạm được lưu trong phiên của tab trình duyệt, chưa giữ hàng.
4. Thử bán 2 áo giá 350.000 đ bằng 300.000 đ tiền mặt và 400.000 đ chuyển khoản. Giao dịch ngoài tiền mặt cần nhân viên kiểm tra và xác nhận. Có thể ghi nợ phần thiếu cho khách có số điện thoại.
5. Tạo đơn COD, xác nhận và mở **Kho hàng**. Bấm số đang giữ để xem đơn liên quan. Hủy trước khi xuất sẽ trả lại số có thể bán. Chỉ khi xác nhận đã thu COD thì hệ thống mới ghi nhận tiền.
6. Mở **Đơn hàng** để in hóa đơn bán lẻ, thu nợ hoặc ghi nhận trả hàng. Quyền quản lý cho phép trả hàng theo dòng và hủy toàn bộ hóa đơn trong ngày khi chưa trả một phần.

## Quyền mặc định

| Vai trò | Quyền chính | Giảm giá tối đa |
| --- | --- | --- |
| Chủ cửa hàng | Quản lý nhân viên, cửa hàng và toàn bộ nghiệp vụ | 100%* |
| Quản lý | Quản lý giá, kho, khách và đơn, trả hàng, xem tổng quan | 30% |
| Thu ngân | Bán hàng, khách hàng, xác nhận COD, thu tiền | 5% |
| Thủ kho | Xem danh mục, nhập hàng, xem đơn và xuất kho | Không giảm giá |

\* Số tiền cần trả vẫn phải lớn hơn 0 đồng. Quyền và giá bán được kiểm tra trên máy chủ.

## Kiểm tra

```powershell
php artisan test
```

Cấu hình PHPUnit mặc định dùng SQLite trong bộ nhớ. Nếu đặt biến môi trường database cho kiểm thử, chỉ dùng database thử nghiệm riêng vì bộ test tạo lại bảng.

- `app/Retail/Store.php` xác định thành viên, quyền và phạm vi dữ liệu.
- `app/Retail/Sales.php` xử lý đơn, thanh toán, giữ tồn và hoàn trả trong giao dịch.
- `app/Retail/Inventory.php` ghi biến động thực tế, giữ chỗ và giá vốn bình quân.
- `tests/Feature/RetailTest.php` kiểm tra quyền, đơn nhiều mã, thanh toán, trả hàng, CSV và công nợ.

Bản này chưa hỗ trợ quản lý ca, chuyển kho giữa chi nhánh, thanh toán ngân hàng tự động, hóa đơn điện tử hoặc thu phí thuê bao. Hãy thử trên dữ liệu mẫu trước khi vận hành.
