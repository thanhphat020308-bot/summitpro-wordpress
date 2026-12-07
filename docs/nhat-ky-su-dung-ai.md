# Nhật Ký Sử Dụng AI Có Trách Nhiệm — Đồ Án SummitPro (Tiêu Chí C10 — 0,5đ)

> **Nguyên tắc học thuật của nhóm:**
> - AI chỉ đóng vai trò hỗ trợ gợi ý kiến trúc, viết khung mã nguồn ban đầu và rà soát lỗi.
> - **Mọi đoạn code, cấu hình bảo mật, hình ảnh và thông số kỹ thuật an toàn leo núi (UIAA / CE EN)** đều được thành viên trong nhóm kiểm chứng trực tiếp trên môi trường `http://localhost:8080`, đối chiếu tài liệu chính hãng và tự chỉnh sửa trước khi nộp.

---

## Bảng Tổng Hợp Các Lần Sử Dụng AI Thực Tế Trong Dự Án

### Lần 1: Rà soát Child Theme `storefront-mountain` và phát hiện lỗi link danh mục 404 + mâu thuẫn bảo hành

| Mục | Nội dung ghi nhận |
| :--- | :--- |
| **Thời điểm & Thành viên** | *[Điền ngày & họ tên thành viên kiểm tra]* |
| **Đã hỏi AI điều gì?** | Yêu cầu AI kiểm tra 3 file `functions.php`, `style.css`, `template-homepage.php` và đề xuất cách chuẩn hóa thành Child Theme + Plugin tùy biến cho website bán đồ leo núi SummitPro. |
| **AI / code cũ sai hoặc thiếu ở điểm nào?** | 1. Code trang chủ trước đó hardcode đường dẫn `/danh-muc-san-pham/...` trong khi permalink thực tế của WooCommerce trên hệ thống là `/product-category/...` → bấm vào cả 9 danh mục đều bị lỗi **404 Not Found**.<br>2. Thông tin bảo hành bị mâu thuẫn giữa các trang: Hero ghi **"Bảo hành 3 Năm"** còn trang sản phẩm ghi **"Bảo hành 24 tháng"**.<br>3. File `functions.php` gọi `wc_get_page_permalink()` không kiểm tra `function_exists()`, thiếu `if (!defined('ABSPATH')) exit;` và lọc `gettext` trên toàn bộ cả trang quản trị. |
| **Nhóm đã kiểm tra & sửa lại ra sao?** | - Kiểm tra trực tiếp cấu hình permalink và slug `product_cat` trong WordPress bằng WP-CLI và trình duyệt tại `http://localhost:8080`.<br>- Thay toàn bộ link cứng bằng hàm chuẩn `get_term_link()` của WordPress.<br>- Thống nhất toàn bộ website về **24 tháng bảo hành**, bọc an toàn `summit_get_shop_url()`, tách chức năng nghiệp vụ sang plugin riêng `summitpro-core` và kiểm thử lại HTTP 200 trên tất cả các trang. |

---

### Lần 2: Xử lý hình ảnh danh mục dụng cụ leo núi và bảo mật mật khẩu Docker

| Mục | Nội dung ghi nhận |
| :--- | :--- |
| **Thời điểm & Thành viên** | *[Điền ngày & họ tên thành viên kiểm tra]* |
| **Đã hỏi AI điều gì?** | Yêu cầu AI thay thế các ảnh danh mục bị sai chủ đề (trước đó hiển thị ảnh phong cảnh núi và bầu trời sao cho Mũ bảo hiểm, Carabiner, Giày đinh) và rà soát bảo mật trước khi đưa mã nguồn lên GitHub. |
| **AI sai hoặc thiếu ở điểm nào?** | 1. Khi tìm ảnh mũ bảo hiểm leo núi từ kho Wikimedia Commons, ảnh tự động chọn ban đầu (`Climbing helmet Petzl Meteor - 2.jpg`) là **ảnh chụp mặt trong (lớp xốp úp ngược)** của chiếc mũ, không phù hợp làm ảnh đại diện danh mục.<br>2. File `docker-compose.yml` ban đầu chứa mật khẩu database viết trực tiếp (`DoiMatKhauNayNhe123!`), có nguy cơ lộ thông tin nhạy cảm nếu đẩy lên GitHub. |
| **Nhóm đã kiểm tra & sửa lại ra sao?** | - Mở kiểm tra trực quan từng file ảnh trong `storefront-mountain/assets/images/`, phát hiện lỗi ảnh mũ lật ngược và thay bằng ảnh chụp mặt ngoài chuẩn (`Climbing_helmet.jpg`, giấy phép CC BY-SA 3.0), đồng thời nén toàn bộ 9 ảnh xuống `64–130 KB` và lưu đầy đủ nguồn + giấy phép cho bảng ghi nguồn.<br>- Tách toàn bộ mật khẩu database sang file `.env` (không đẩy lên Git) và tạo file mẫu `.env.example` chỉ chứa giá trị giả. |

---

### Lần 3: Sửa lỗi hiển thị danh mục con & trải nghiệm đặt mua Combo WooCommerce

| Mục | Nội dung ghi nhận |
| :--- | :--- |
| **Thời điểm & Thành viên** | *[Điền ngày & họ tên thành viên kiểm tra]* |
| **Đã hỏi AI điều gì?** | Yêu cầu tạo các danh mục con (Subcategories) bên trong 9 danh mục lớn và biến 3 Gói Combo từ chữ tĩnh thành danh sách sản phẩm thật có thể xem và chọn mua. |
| **AI sai hoặc thiếu ở điểm nào?** | 1. Sau khi tạo 18 danh mục con, giao diện thực tế tại `/product-category/riu-bang-gay-leo-nui/` bị **thiếu ảnh đại diện (hiện khung ảnh xám placeholder)** và **vỡ/lệch hàng** do CSS `float` cũ của Storefront xung đột với Flexbox.<br>2. Trang sản phẩm Combo dạng Nhóm (`WC_Product_Grouped`) để trống ô số lượng (`0`), khiến khách bấm nút "Thêm vào giỏ hàng" ngay sẽ bị WooCommerce báo lỗi chưa chọn số lượng.<br>3. Trên trang chủ, khi mở danh sách Combo ở 1 thẻ thì 2 thẻ bên cạnh bị kéo giãn khoảng trắng. |
| **Nhóm đã kiểm tra & sửa lại ra sao?** | - Mở trực tiếp trình duyệt kiểm tra, chụp ảnh lỗi để đối chiếu.<br>- Gán ảnh sản phẩm thật làm `thumbnail_id` cho toàn bộ 18 danh mục con.<br>- Chuyển `ul.products` sang CSS Grid chuẩn (`repeat(3, minmax(0, 1fr))`), đặt `align-items: start` cho `.summit-combos-grid`, và viết hook `woocommerce_quantity_input_args` đặt mặc định số lượng `1` trên trang Combo để mua trọn bộ thuận tiện. |

---

### Lần 4: Kiểm chứng nội dung kỹ thuật an toàn UIAA & CE cho 20 bài viết SEO

| Mục | Nội dung ghi nhận |
| :--- | :--- |
| **Thời điểm & Thành viên** | *[Điền ngày & họ tên thành viên kiểm tra]* |
| **Đã hỏi AI điều gì?** | Yêu cầu AI lập dàn ý và khung bản nháp cho 20 bài viết chuẩn SEO về thiết bị leo núi, tiêu chuẩn an toàn UIAA/CE và kỹ năng sinh tồn. |
| **AI có nguy cơ sai hoặc thiếu ở điểm nào?** | - AI thường có xu hướng **bịa hoặc nhầm lẫn thông số kỹ thuật an toàn** (ví dụ gọi thiết bị hãm Petzl GriGri+ là *"khóa tự động hoàn toàn"* thay vì thuật ngữ đúng **"hãm có trợ lực — assisted braking"**, hoặc gộp nhầm mã chuẩn EN/UIAA giữa dây động EN 892 và dây bán tĩnh EN 1891).<br>- Số liệu tiếp thị mẫu (ví dụ *"20.000+ Climber tin dùng"*) dễ bị hiểu lầm là số liệu có thật nếu không ghi rõ là dữ liệu minh họa đồ án. |
| **Nhóm đã kiểm tra & sửa lại ra sao?** | - Cố tình giữ toàn bộ 17 bài mới ở trạng thái **Bản nháp (`Draft`)** kèm hộp cảnh báo `[CẦN KIỂM CHỨNG]` thay vì để AI tự xuất bản hàng loạt.<br>- Phân công thành viên tự đối chiếu từng mã tiêu chuẩn từ nguồn chính thức (`theuiaa.org`, `petzl.com`, `gore-tex.com`, `mountaineers.org`), tự bổ sung nguồn ảnh hợp lệ rồi mới nhấn Đăng (Publish). |

---

## Mẫu Ghi Chép Bổ Sung Cho Từng Thành Viên (Điền Thêm Khi Làm Bài)

| STT | Ngày | Thành viên | Câu hỏi / Prompt đã dùng | Điểm AI sai / thiếu / cần kiểm chứng | Cách thành viên kiểm tra & sửa lại |
| :-: | :--- | :--- | :--- | :--- | :--- |
| 5 | `.../.../2026` | *[Tên TV]* | *[Ví dụ: Hỏi cách cấu hình SSL trên hosting TenTen]* | *[Ghi điểm AI hướng dẫn khác với giao diện thực tế]* | *[Ghi bước đã tự làm và kiểm tra thành công]* |
| 6 | `.../.../2026` | *[Tên TV]* | *[Ví dụ: Hỏi tối ưu điểm PageSpeed Mobile]* | *[Ghi plugin/cấu hình AI gợi ý làm vỡ JS/CSS]* | *[Ghi cách tự tắt từng tùy chọn minify và đo lại điểm]* |
