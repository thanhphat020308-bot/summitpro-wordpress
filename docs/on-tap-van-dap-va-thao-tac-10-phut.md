# Tài Liệu Ôn Tập Vấn Đáp & Bài Tập Thao Tác 10 Phút — SummitPro (Tiêu Chí C11 — 3,0đ)

Tài liệu này giúp **từng thành viên trong nhóm** nắm chắc kiến thức cốt lõi, trả lời tự tin mọi câu hỏi vấn đáp và thực hành thành thạo các yêu cầu sửa trực tiếp tại chỗ trong ~10 phút.

---

## PHẦN 1: KIẾN THỨC CỐT LÕI CẦN NẮM CHẮC

### 1. Giấy phép Phần mềm Mã nguồn mở (Open Source Licenses)
- **Copyleft mạnh (GPLv2 / GPLv3 — GNU General Public License):**
  - Cho phép tự do sử dụng, đọc mã nguồn, sửa đổi và phân phối lại.
  - **Điều kiện ràng buộc:** Nếu bạn phân phối sản phẩm phái sinh từ mã nguồn GPL, bạn **bắt buộc** phải phát hành mã nguồn phái sinh dưới giấy phép tương thích GPL và giữ nguyên thông báo bản quyền.
  - **Liên hệ dự án SummitPro:** WordPress, WooCommerce, theme cha `Storefront` đều dùng `GPLv2 or later`. Do đó, Child Theme `storefront-mountain` và Plugin `summitpro-core` cũng khai báo `License: GPL-2.0-or-later` để tuân thủ 100% giấy phép.
- **Permissive (MIT, Apache 2.0, BSD):**
  - Thoáng hơn GPL: cho phép dùng lại kể cả trong phần mềm đóng, chỉ cần giữ thông báo bản quyền và điều khoản miễn trừ trách nhiệm (Apache 2.0 thêm điều khoản cấp quyền bằng sáng chế).
- **Giấy phép nội dung & hình ảnh (Creative Commons / Unsplash):**
  - `CC0` / `Public Domain`: dùng tự do, không bắt buộc ghi công (nhưng nhóm vẫn nên ghi nguồn rõ ràng).
  - `CC BY 4.0`: dùng tự do, **bắt buộc ghi tên tác giả + liên kết giấy phép**.
  - `CC BY-SA 3.0 / 4.0`: giống `CC BY` + nếu chỉnh sửa phân phối lại phải giữ giấy phép tương tự (ShareAlike).
- **Tại sao TUYỆT ĐỐI không dùng bản bẻ khóa (Nulled)?**
  - Vi phạm bản quyền, mất quyền cập nhật bảo mật, và nguy cơ cực cao bị chèn mã độc (backdoor, chuyển hướng spam, đánh cắp dữ liệu khách hàng).

### 2. Git & GitHub (Làm việc nhóm)
- **Luồng nhánh chuẩn (Branching):**
  - `main`: Nhánh ổn định, chỉ chứa code đã kiểm thử.
  - `feature/<ten-tinh-nang>` (ví dụ `feature/contact-form`, `feature/seo-docs`): Mỗi thành viên tạo nhánh riêng, commit đều theo tuần, sau đó tạo **Pull Request (PR)** để thành viên khác review trước khi gộp vào `main`.
- **Vai trò `.gitignore`:** Ngăn không cho Git theo dõi các file nhạy cảm hoặc file tạm nặng máy: `.env`, `wp-config.php`, `*.sql` (bản sao lưu DB chứa thông tin user), `wp-content/cache/`, `wp-content/uploads/`, `*.log`.
- **Nếu lỡ commit mật khẩu lên GitHub thì làm gì?**
  1. **Đổi mật khẩu / thu hồi API key ngay lập tức** (quan trọng nhất, vì lịch sử Git đã có thể bị bot quét).
  2. Xóa file khỏi theo dõi Git (`git rm --cached .env`), bổ sung vào `.gitignore`, và dùng `git filter-repo` (hoặc tạo repo sạch) nếu cần xóa khỏi lịch sử cũ.

### 3. Tên miền, DNS & HTTPS
- **DNS (`thanhphat020308.id.vn` trên TenTen):**
  - Bản ghi **`A`**: Trỏ tên miền gốc (`@`) về địa chỉ **IPv4** của hosting/VPS.
  - Bản ghi **`CNAME`**: Trỏ `www` về `thanhphat020308.id.vn` (hoặc tên miền đích).
- **HTTPS & Chứng chỉ SSL/TLS (ví dụ Let's Encrypt miễn phí):**
  - Mã hóa dữ liệu truyền giữa trình duyệt và máy chủ (bảo vệ mật khẩu đăng nhập, thông tin đơn hàng, form liên hệ), đồng thời là yếu tố xếp hạng SEO của Google.
- **2 lỗi kinh điển khi bật HTTPS cho WordPress & cách xử lý:**
  1. **Mixed Content** *(trang tải qua `https://` nhưng ảnh/CSS bên trong vẫn gọi `http://localhost:8080` hoặc `http://thanhphat020308.id.vn`)* → Dùng WP-CLI `wp search-replace 'http://localhost:8080' 'https://thanhphat020308.id.vn'` và cập nhật `WordPress Address (URL)` + `Site Address (URL)` sang `https://`.
  2. **Redirect Loop (ERR_TOO_MANY_REDIRECTS)** *(thường xảy ra khi chạy sau proxy/Cloudflare chế độ Flexible SSL)* → Đặt chế độ SSL của Cloudflare sang **Full (strict)** (nếu dùng Cloudflare) hoặc bổ sung đoạn kiểm tra `HTTP_X_FORWARDED_PROTO === 'https'` trong `wp-config.php`.

### 4. Kiến trúc WordPress: Parent Theme vs Child Theme vs Plugin
- **Parent Theme (`storefront`):** Giao diện gốc do WooCommerce phát triển. **Không sửa trực tiếp file trong đây** vì mỗi lần bấm Cập nhật theme, toàn bộ sửa đổi sẽ bị xóa trắng.
- **Child Theme (`storefront-mountain`):** Kế thừa `storefront` qua dòng `Template: storefront` trong `style.css`. Chỉ chứa phần **Giao diện (Presentation)**: CSS màu sắc/responsive (`style.css`), bố cục Topbar/Footer (`functions.php`), mẫu Trang chủ (`template-homepage.php`).
- **Plugin tùy biến (`summitpro-core`):** Chứa phần **Chức năng nghiệp vụ độc lập với giao diện (Functionality)**: trang cài đặt `Cài đặt → SummitPro`, nút nổi Zalo/Facebook, shortcode Form liên hệ `[summitpro_contact_form]`, mã GA4/GSC, khung chứng nhận an toàn UIAA & CE. **Lợi ích:** Nếu sau này đổi sang giao diện khác, toàn bộ chức năng này vẫn sống nguyên vẹn.
- **Phân biệt `Action Hook` và `Filter Hook` (kèm ví dụ thật trong SummitPro):**
  - **`add_action`** — Chèn thêm hành động/HTML tại một thời điểm cố định (không cần `return`):
    - `wp_enqueue_scripts`: Nạp file CSS.
    - `storefront_before_header`: Chèn Topbar.
    - `woocommerce_single_product_summary`: Chèn khung Chứng nhận UIAA & CE ở trang sản phẩm.
    - `wp_head`: Chèn mã Google Analytics 4 và thẻ xác minh Search Console.
    - `wp_footer`: Chèn nút nổi Zalo / Facebook / Hotline.
  - **`add_filter`** — Nhận dữ liệu đầu vào, chỉnh sửa rồi bắt buộc **`return`** giá trị mới:
    - `woocommerce_product_add_to_cart_text`: Đổi chữ nút thành `"Thêm vào giỏ ➔"`.
    - `woocommerce_quantity_input_args`: Tự đặt số lượng mặc định = `1` trên trang Combo.
    - `gettext`: Việt hóa các chuỗi giao diện WooCommerce/Storefront ở Frontend.

---

## PHẦN 2: 12 CÂU HỎI VẤN ĐÁP HAY GẶP & CÁCH TRẢ LỜI NHANH

1. **Tại sao nhóm không viết hết code vào `functions.php` mà lại tách thêm plugin `summitpro-core`?**
   → Theo nguyên tắc tách biệt giao diện và chức năng (*Separation of Concerns*). Child theme chỉ lo phần hiển thị; còn Zalo/FB, form liên hệ, mã GA4/GSC thuộc nghiệp vụ nên đặt ở plugin để khi đổi theme không bị mất tính năng và dữ liệu cài đặt.
2. **Trong `summitpro-core.php`, nhóm bảo vệ Form liên hệ `[summitpro_contact_form]` chống tấn công như thế nào?**
   → Dùng 4 lớp: `wp_nonce_field()` / `wp_verify_nonce()` chống CSRF; trường ẩn *Honeypot* (`summit_website`) bẫy bot tự điền; giới hạn tần suất gửi 30 giây/IP bằng `Transient API`; và làm sạch đầu vào (`sanitize_text_field`, `sanitize_email`, `sanitize_textarea_field`) + escape đầu ra (`esc_html`, `esc_attr`, `esc_url`) chống XSS.
3. **Tại sao gọi `filemtime()` khi nạp `style.css` trong `functions.php`?**
   → Làm *cache-busting*: mỗi khi sửa file `style.css`, dấu thời gian sửa đổi thay đổi → URL CSS đổi tham số `?ver=...` → trình duyệt buộc tải CSS mới ngay thay vì giữ cache cũ.
4. **Hàm `if ( ! defined( 'ABSPATH' ) ) exit;` ở đầu mỗi file PHP dùng để làm gì?**
   → Chặn kẻ xấu gõ trực tiếp URL tới file `.php` trong thư mục theme/plugin để thực thi ngoài ngữ cảnh WordPress (tránh lộ đường dẫn máy chủ hoặc lỗi PHP).
5. **Tại sao trang chủ dùng `WP_Query` cho mục Cẩm nang thay vì viết HTML tĩnh?**
   → Để tự động truy vấn 3 bài viết mới nhất từ cơ sở dữ liệu WordPress; khi nhóm xuất bản 20 bài SEO, trang chủ tự cập nhật mà không cần sửa code.
6. **Tại sao trong `template-homepage.php` lại dùng `get_term_link()` thay vì ghi cứng `/danh-muc-san-pham/...`?**
   → Vì đường dẫn danh mục phụ thuộc vào cấu hình Permalink của WooCommerce (`/product-category/`). Dùng `get_term_link()` giúp không bao giờ bị lỗi 404 kể cả khi đổi cấu trúc đường dẫn sau này.
7. **Sản phẩm Combo của nhóm hoạt động bằng cơ chế gì trong WooCommerce?**
   → Dùng loại sản phẩm **Nhóm (`WC_Product_Grouped`)** liên kết 5 sản phẩm thật vào từng Combo, kết hợp filter `woocommerce_quantity_input_args` đặt sẵn số lượng `1` để khách mua cả bộ chỉ với 1 cú nhấp.
8. **Sự khác nhau giữa `robots.txt` và `sitemap.xml`?**
   → `robots.txt` là *quy tắc chỉ dẫn* cho bot tìm kiếm biết khu vực nào được phép hoặc không nên thu thập (ví dụ chặn `/wp-admin/`). `sitemap.xml` là *bản đồ liệt kê* danh sách các URL quan trọng (sản phẩm, 20 bài viết) để Google khám phá và lập chỉ mục nhanh hơn.
9. **Làm sao biết 20 bài viết đã được Google index thật sự hay chưa?**
   → Kiểm tra trong **Google Search Console** (mục *Trang / Kiểm tra URL*) và gõ trực tiếp cú pháp `site:thanhphat020308.id.vn` trên Google Search.
10. **Nhóm tránh làm lệch thống kê Google Analytics khi quản trị viên tự vào xem web bằng cách nào?**
    → Trong hàm `summitpro_core_output_tracking_head()`, chỉ chèn đoạn script `gtag.js` khi `! current_user_can( 'manage_options' )`.
11. **Nếu máy chủ bị lỗi hoặc bị tấn công, nhóm khôi phục website bằng cách nào?**
    → Khôi phục từ bản sao lưu gồm 2 phần bắt buộc: **Cơ sở dữ liệu (`.sql`)** + **Mã nguồn & thư mục `wp-content` (theme, plugin, uploads)**, và đã thử khôi phục thực tế trên môi trường test để xác nhận bản sao lưu dùng được.
12. **Tại sao mật khẩu database không được viết trong `docker-compose.yml` khi đẩy GitHub?**
    → Vì repository GitHub công khai sẽ làm lộ thông tin đăng nhập cho bất kỳ ai. Nhóm tách sang `.env` (liệt kê trong `.gitignore`) và chỉ commit `.env.example`.

---

## PHẦN 3: 6 BÀI TẬP THAO TÁC TẠI CHỖ TRONG ~10 PHÚT (MỖI THÀNH VIÊN TỰ LUYỆN)

> **Lưu ý khi làm trên môi trường Docker hiện tại:** Sau khi sửa bất kỳ file nào trong `D:\wordpress\storefront-mountain` hoặc `D:\wordpress\summitpro-core`, chạy lệnh sau trong PowerShell để cập nhật vào container `wp_app`:
> ```powershell
> docker cp D:\wordpress\storefront-mountain wp_app:/var/www/html/wp-content/themes/
> docker cp D:\wordpress\summitpro-core wp_app:/var/www/html/wp-content/plugins/
> ```

### Bài tập 1 (3–5 phút): Thay đổi Hotline, link Zalo/Facebook và bật/tắt nút nổi
- **Yêu cầu giả định của giảng viên:** *"Đổi số Hotline thành `1900 9999`, đổi link Zalo thành link cá nhân của em và tạm ẩn khung Chứng nhận an toàn trên trang sản phẩm."*
- **Cách làm:**
  1. Đăng nhập `http://localhost:8080/wp-admin` → **Cài đặt → SummitPro**.
  2. Sửa ô **Hotline hiển thị** thành `1900 9999`, sửa ô **Đường dẫn Zalo**, bỏ tích ô **Hiển thị khung Chứng nhận an toàn UIAA & CE** → nhấn **Lưu cấu hình SummitPro**.
  3. Mở trang chủ (thấy Topbar + nút nổi đổi thành `1900 9999`) và mở 1 trang sản phẩm (thấy khung chứng nhận đã ẩn). Sau khi demo xong, bật lại như cũ.

### Bài tập 2 (5 phút): Tạo nhanh 1 mã giảm giá mới và kiểm thử trên Giỏ hàng
- **Yêu cầu giả định:** *"Tạo mã giảm giá `TEST15` giảm 15% cho đơn từ 300.000₫, tối đa giảm 200.000₫, rồi đặt thử 1 đơn thanh toán COD."*
- **Cách làm:**
  1. Vào **WP Admin → Tiếp thị (Marketing) → Mã ưu đãi → Thêm mã ưu đãi**.
  2. Nhập mã `TEST15`, chọn loại **Giảm giá theo phần trăm**, mức `15`.
  3. Tab **Hạn chế sử dụng**: Chi tiêu tối thiểu `300000` → nhấn **Đăng**.
  4. Mở trang Cửa hàng, thêm 1 sản phẩm vào giỏ → nhập `TEST15` → nhấn Áp dụng → qua trang Thanh toán chọn COD và hoàn tất đơn.

### Bài tập 3 (8–10 phút): Thêm 1 trường nhập mới vào Form liên hệ `[summitpro_contact_form]`
- **Yêu cầu giả định:** *"Thêm ô 'Cung núi dự định leo' vào Form liên hệ và lưu luôn giá trị đó vào mục Liên hệ SummitPro trong WP Admin."*
- **Cách làm trong [summitpro-core.php](file:///d:/wordpress/summitpro-core/summitpro-core.php):**
  1. Thêm `'peak' => ''` vào mảng `$old_values`.
  2. Đọc & làm sạch dữ liệu POST:
     `$old_values['peak'] = isset( $_POST['summit_peak'] ) ? sanitize_text_field( wp_unslash( $_POST['summit_peak'] ) ) : '';`
  3. Nối thêm dòng `"Cung núi dự định: %s\n"` vào `$post_content`.
  4. Thêm thẻ `<input type="text" name="summit_peak" ...>` trong phần HTML `<form>`.
  5. Chạy `docker cp` cho `summitpro-core` → mở `http://localhost:8080/lien-he/`, gửi thử và mở **WP Admin → Liên hệ SummitPro** chứng minh dữ liệu đã được lưu.

### Bài tập 4 (5–8 phút): Đổi màu chủ đạo & thêm dòng thông báo trên Topbar
- **Yêu cầu giả định:** *"Đổi màu nút cam chủ đạo của trang web sang màu xanh lam đậm `#0284c7` và thêm chữ 'Giảm 10% mã SUMMIT10' lên thanh trên cùng."*
- **Cách làm:**
  1. Mở [style.css](file:///d:/wordpress/storefront-mountain/style.css), sửa biến `--summit-orange: #0284c7;` trong `:root`.
  2. Mở [functions.php](file:///d:/wordpress/storefront-mountain/functions.php), hàm `summit_add_topbar()`, thêm `<span>🏷️ Nhập mã SUMMIT10 giảm 10%</span>`.
  3. Chạy `docker cp` cho `storefront-mountain` → tải lại trang (chú thích được nhờ `filemtime()` nên không cần xóa cache thủ công!).

### Bài tập 5 (8–10 phút): Chỉnh sửa giao diện danh mục hoặc số bài viết hiển thị trên Trang chủ
- **Yêu cầu giả định:** *"Hiển thị 6 bài viết thay vì 3 bài viết ở mục Cẩm nang trên Trang chủ."*
- **Cách làm:**
  1. Mở [template-homepage.php](file:///d:/wordpress/storefront-mountain/template-homepage.php), tìm mảng tham số `WP_Query` ở mục `8. CẨM NANG & KIẾN THỨC`.
  2. Đổi `'posts_per_page' => 3` thành `'posts_per_page' => 6`.
  3. Chạy `docker cp` → tải lại trang chủ và giải thích vai trò của `wp_reset_postdata()`.

### Bài tập 6 (5–8 phút): Quy trình Git chuẩn trên nhánh mới
- **Yêu cầu giả định:** *"Tạo một nhánh mới, sửa 1 dòng mô tả trong `README.md`, commit và đẩy nhánh lên GitHub."*
- **Cách làm:**
  ```powershell
  git checkout -b feature/update-readme-demo
  # (Sửa 1 dòng trong README.md)
  git status
  git add README.md
  git commit -m "docs: cap nhat huong dan kiem thu SummitPro"
  git push -u origin feature/update-readme-demo
  ```
  Sau đó mở GitHub tạo Pull Request vào `main` và kiểm tra tab **Files changed** đảm bảo không có file `.env` hay file nhạy cảm nào lọt vào.
