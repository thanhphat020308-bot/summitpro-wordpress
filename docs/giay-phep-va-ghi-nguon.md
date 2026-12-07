# Bảng Kê Khai Giấy Phép Mã Nguồn Mở & Ghi Nguồn Hình Ảnh — SummitPro (Tiêu Chí B7 — 0,5đ)

> **Cam kết hợp lệ 100%:** Dự án **không sử dụng bất kỳ theme, plugin hay công cụ bẻ khóa (nulled/crack)** nào. Mọi thành phần phần mềm đều cài đặt từ nguồn chính chủ mã nguồn mở hoặc do nhóm tự viết theo giấy phép tương thích **GPL-2.0-or-later**.

---

## 1. Bảng kê khai Nền tảng, Theme, Plugin & Công cụ

| STT | Tên thành phần | Loại | Nguồn chính thức | Giấy phép (License) | Ghi chú sử dụng |
| :-: | :--- | :--- | :--- | :--- | :--- |
| 1 | **WordPress 6.7** | CMS lõi | `https://wordpress.org` | GNU GPLv2 or later | Hệ quản trị nội dung chính |
| 2 | **WooCommerce** | Plugin TMĐT | `https://wordpress.org/plugins/woocommerce/` | GNU GPLv3 or later | Sản phẩm, Giỏ hàng, Thanh toán COD/BACS, Coupon, Combo Grouped |
| 3 | **Storefront** | Theme cha (Parent) | `https://wordpress.org/themes/storefront/` | GNU GPLv2 or later | Giao diện nền tảng tối ưu cho WooCommerce |
| 4 | **Storefront Mountain Pro** (`storefront-mountain`) | Child Theme (Tự viết) | Kho GitHub của nhóm | GNU GPLv2 or later | Tùy biến giao diện thương hiệu SummitPro, CSS Grid, Responsive |
| 5 | **SummitPro Core Toolkit** (`summitpro-core`) | Plugin tùy biến (Tự viết) | Kho GitHub của nhóm | GNU GPLv2 or later | Nút Zalo/FB, Form liên hệ, GA4/GSC, Badge UIAA, Trợ lý AI |
| 6 | **MariaDB 11.4** | Hệ quản trị CSDL | `https://mariadb.org` | GNU GPLv2 | Cơ sở dữ liệu chạy trong Docker (`wp_db`) |
| 7 | **PHP 8.3 & Apache HTTPD** | Runtime / Web server | `https://www.php.net` / `https://httpd.apache.org` | PHP License 3.01 / Apache-2.0 | Môi trường thực thi WordPress (`wordpress:6.7-php8.3-apache`) |
| 8 | **WP-CLI** | Công cụ dòng lệnh | `https://wp-cli.org` | MIT License | Hỗ trợ quản trị, kiểm thử, backup (không commit file `.phar`) |
| 9 | **Yoast SEO / Rank Math** *(Khuyên cài bản miễn phí)* | Plugin SEO | `https://wordpress.org/plugins/` | GNU GPLv3 / GPLv2+ | Quản lý Meta SEO & Sitemap XML (chỉ dùng bản Free chính chủ) |
| 10 | **Limit Login Attempts Reloaded** *(Khuyên cài bản miễn phí)* | Plugin Bảo mật | `https://wordpress.org/plugins/limit-login-attempts-reloaded/` | GNU GPLv2 or later | Giới hạn số lần đăng nhập sai chống brute-force |
| 11 | **UpdraftPlus** *(Khuyên cài bản miễn phí)* | Plugin Sao lưu | `https://wordpress.org/plugins/updraftplus/` | GNU GPLv3 or later | Sao lưu & khôi phục dữ liệu định kỳ |
| 12 | **LiteSpeed Cache / WP Super Cache** *(Tùy loại hosting)* | Plugin Tốc độ | `https://wordpress.org/plugins/` | GNU GPLv3 / GPLv2+ | Nâng điểm PageSpeed Mobile ≥ 50 |

---

## 2. Bảng ghi nguồn hình ảnh sử dụng trên Website

### A. Hình ảnh 9 danh mục sản phẩm & 3 Gói Combo (`storefront-mountain/assets/images/`)

| STT | File hình ảnh | Danh mục / Vị trí | Tác giả / Nguồn | Giấy phép hợp lệ |
| :-: | :--- | :--- | :--- | :--- |
| 1 | `cat-rope-harness.jpg` | Dây Leo Núi & Đai An Toàn (+ Combo Rock Climbing) | **Climber.Ben.Johnson** — Wikimedia Commons (`File:Sport Climbing Equipment.jpg`) | **CC BY-SA 4.0** |
| 2 | `cat-carabiner-belay.jpg` | Móc Carabiner & Thiết Bị Hãm | **Stefan Bellini** — Wikimedia Commons (`File:Carabiner for climbing Petzl ball lock.JPG`) | **CC0 1.0 (Public Domain)** |
| 3 | `cat-helmet-goggles.jpg` | Mũ Bảo Hiểm & Kính Băng Tuyết | **Stewart Adcock** — Wikimedia Commons (`File:Climbing helmet.jpg`) | **CC BY-SA 3.0** |
| 4 | `cat-boots-crampons.jpg` | Giày Leo Núi & Giày Đinh (+ Combo Núi Tuyết) | **Johnny.m76** — Wikimedia Commons (`File:Mointain Boot with Crampons.jpg`) | **CC BY-SA 3.0** |
| 5 | `cat-iceaxe-poles.jpg` | Rìu Băng & Gậy Trekking Carbon | Nhóm đồ án SummitPro tạo bằng công cụ AI sinh ảnh cho mục đích minh họa học tập | Nội dung tự tạo cho đồ án (không vi phạm bản quyền bên thứ 3) |
| 6 | `cat-backpack-drybag.jpg` | Balo Trợ Lực & Túi Chống Nước (+ Combo Fansipan) | **Toomas Tartes** — Unsplash (`photo-1551632811-561732d1e306`) | **Unsplash License** |
| 7 | `cat-tent-sleepingbag.jpg` | Lều Chịu Bão & Túi Ngủ Âm Độ | **Vyacheslav Argenberg** — Wikimedia Commons (`File:Ergaki, Camping tent in the wild, Sayan Mountains, Siberia, Russia.jpg`) | **CC BY 4.0** |
| 8 | `cat-survival-gps.jpg` | Dụng Cụ Sinh Tồn, Y Tế & GPS | Wikimedia Commons (`File:GPS Receivers 2007.jpg`) | **CC BY-SA 3.0** |
| 9 | `cat-apparel-gloves.jpg` | Trang Phục Leo Núi & Phụ Kiện | Nhóm đồ án SummitPro tạo bằng công cụ AI sinh ảnh cho mục đích minh họa học tập | Nội dung tự tạo cho đồ án (không vi phạm bản quyền bên thứ 3) |

### B. Hình ảnh nền Hero, Sản phẩm & 20 Bài viết SEO

| Vị trí | Nguồn gốc | Giấy phép & Lưu ý kiểm chứng |
| :--- | :--- | :--- |
| Ảnh nền Hero (`style.css`) | Unsplash (`photo-1464822759023-fed622ff2c3b`) | **Unsplash License** (khuyến nghị tải nén WebP về máy chủ khi tối ưu PageSpeed) |
| Ảnh minh họa sản phẩm sinh bởi script `fix_mountain_store.php` | Sinh tự động bằng thư viện mã nguồn mở **PHP GD** (không lấy ảnh bản quyền từ shop khác) | Nhóm tự tạo; nếu nhóm thay bằng ảnh sản phẩm thật, hãy ghi rõ nguồn hoặc dùng ảnh tự chụp |
| Ảnh đại diện 20 bài viết SEO | Nhóm tự chụp hoặc tải từ Unsplash / Pexels / Wikimedia Commons | **Bắt buộc ghi rõ tên tác giả + link nguồn ở cuối mỗi bài** và cập nhật bổ sung vào bảng này khi xuất bản |

---

## 3. Liên kết toàn văn các giấy phép tham chiếu

- GNU GPLv2: `https://www.gnu.org/licenses/old-licenses/gpl-2.0.en.html`
- GNU GPLv3: `https://www.gnu.org/licenses/gpl-3.0.en.html`
- CC BY 4.0: `https://creativecommons.org/licenses/by/4.0/`
- CC BY-SA 4.0: `https://creativecommons.org/licenses/by-sa/4.0/`
- CC0 1.0: `https://creativecommons.org/publicdomain/zero/1.0/`
- Unsplash License: `https://unsplash.com/license`
