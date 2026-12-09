# Hướng Dẫn Triển Khai, GitHub, Tên Miền HTTPS, Bảo Mật, Sao Lưu & PageSpeed (Nhóm Tiêu Chí B — 3,0đ)

Tài liệu hướng dẫn từng bước thực tế để nhóm hoàn thiện đầy đủ 5 tiêu chí phần **B. Mã nguồn mở & triển khai**.

---

## B5. Trỏ tên miền `thanhphat020308.id.vn` (TenTen) & bật HTTPS chuẩn xác (0,5đ)

### Bước 1: Cấu hình DNS tại trang quản trị TenTen (`domain.tenten.vn`)
1. Đăng nhập tài khoản TenTen → chọn tên miền **`thanhphat020308.id.vn`** → vào mục **Quản lý DNS (Cài đặt bản ghi)**.
2. Thêm / sửa 2 bản ghi chuẩn trỏ về địa chỉ IP của Hosting/VPS (giả sử IP server là `X.X.X.X`):
   | Host / Tên | Loại (Type) | Giá trị (Value) | TTL |
   | :--- | :---: | :--- | :---: |
   | `@` | `A` | `X.X.X.X` *(IP máy chủ Hosting/VPS)* | `300` hoặc `3600` |
   | `www` | `CNAME` | `thanhphat020308.id.vn` | `300` hoặc `3600` |
3. Đợi 5–30 phút và kiểm tra trỏ DNS thành công bằng PowerShell:
   ```powershell
   nslookup thanhphat020308.id.vn
   ```

### Bước 2: Cài đặt chứng chỉ SSL (Let's Encrypt miễn phí) & bật HTTPS
- **Nếu dùng Hosting (cPanel / DirectAdmin):** Vào mục **SSL/TLS Status** hoặc **Let's Encrypt SSL** → chọn cấp chứng chỉ miễn phí cho cả `thanhphat020308.id.vn` và `www.thanhphat020308.id.vn` → bật **Force HTTPS Redirect**.
- **Nếu dùng VPS (Ubuntu + Apache/Nginx):** Chạy Certbot (`sudo certbot --apache -d thanhphat020308.id.vn -d www.thanhphat020308.id.vn`).
- **Nếu đi qua Cloudflare:** Vào Cloudflare → **SSL/TLS → Overview** → chọn chế độ **Full (strict)** *(tránh chế độ Flexible vì dễ gây lỗi vòng lặp chuyển hướng Redirect Loop!)*.

### Bước 3: Đồng bộ URL WordPress tránh lỗi Mixed Content & Redirect Loop
1. Khi đưa dữ liệu từ `http://localhost:8080` lên `https://thanhphat020308.id.vn`, vào **WP Admin → Cài đặt → Tổng quan** kiểm tra cả 2 ô đều là:
   - WordPress Address (URL): `https://thanhphat020308.id.vn`
   - Site Address (URL): `https://thanhphat020308.id.vn`
2. Chạy thay thế toàn bộ URL cũ `http://localhost:8080` trong database (ảnh, link nội bộ, bài viết) để **triệt tiêu 100% lỗi Mixed Content**:
   ```bash
   wp search-replace 'http://localhost:8080' 'https://thanhphat020308.id.vn' --all-tables --dry-run
   # Nếu thấy số lượng bản ghi cần thay hợp lý, bỏ --dry-run để thực thi:
   wp search-replace 'http://localhost:8080' 'https://thanhphat020308.id.vn' --all-tables
   wp rewrite flush
   ```
   *(Nếu hosting không có WP-CLI, dùng plugin miễn phí **Better Search Replace** rồi gỡ plugin sau khi chạy xong.)*
3. **Kiểm tra thành công:** Mở `https://thanhphat020308.id.vn` → nhấn `F12` → tab **Console** không có cảnh báo `Mixed Content`, biểu tượng ổ khóa HTTPS xanh/hợp lệ, vào `http://thanhphat020308.id.vn` tự chuyển về `https://` không lặp vô tận.

---

## B6. Quy trình Git & GitHub cho nhóm nhiều tuần (0,5đ)

### Bước 1: Khởi tạo Git an toàn tại `D:\wordpress`
File `.gitignore`, `README.md`, `LICENSE`, `.env.example` đã được tạo sẵn. Kiểm tra kỹ trước lần commit đầu tiên:
```powershell
cd D:\wordpress
git init
git branch -M main
git status
```
> **CẢNH BÁO BẮT BUỘC:** Quan sát kỹ output của `git status` — **KHÔNG ĐƯỢC THẤY** `.env`, `wp-config.php`, `wp-cli.phar`, hay file `.sql` nào trong danh sách chuẩn bị commit!

```powershell
git add .
git commit -m "chore: khoi tao cau truc du an SummitPro, child theme va plugin core"
git remote add origin https://github.com/<tai-khoan-nhom>/summitpro-wordpress.git
git push -u origin main
```

### Bước 2: Quy trình làm việc nhóm chia nhánh & commit đều nhiều tuần
Mỗi thành viên tạo nhánh theo nhiệm vụ (tránh dồn toàn bộ 1 commit vào đêm trước khi nộp!):
- **Tuần 1:** `feature/child-theme-ui` (chuẩn hóa Child Theme, sửa responsive mobile).
- **Tuần 2:** `feature/summitpro-core-plugin` (nút Zalo/FB, form liên hệ, GA4/GSC, Combo WooCommerce).
- **Tuần 3:** `docs/seo-20-articles` (phân công mỗi thành viên cập nhật tiến độ kiểm chứng 20 bài SEO + nguồn ảnh).
- **Tuần 4:** `docs/security-backup-pagespeed` (cập nhật bằng chứng backup/restore, ảnh chụp PageSpeed, nhật ký AI cá nhân).

Ví dụ thao tác cho từng thành viên:
```powershell
git pull origin main
git checkout -b feature/ten-thanh-vien-nhiem-vu
# Thực hiện chỉnh sửa...
git add <cac-file-da-sua>
git commit -m "feat: mo ta ngan gon thay doi cua thanh vien"
git push -u origin feature/ten-thanh-vien-nhiem-vu
```
Sau đó mở **Pull Request (PR)** trên GitHub → một thành viên khác review & nhấn **Merge pull request**.

### Bước 3: Checklist rà soát kho GitHub trước khi nộp
- [ ] Có đủ `README.md`, `LICENSE` (GPL-2.0), `.gitignore`, `.env.example`.
- [ ] Kiểm tra mục **Insights → Contributors**: mọi thành viên đều có lịch sử commit thật, phân bố nhiều ngày/tuần.
- [ ] Tìm kiếm trên repo GitHub các từ khóa `PASSWORD`, `API_KEY`, `wp-config.php` → **0 kết quả nhạy cảm**.

---

## B8. Bảo mật & Quy trình Sao lưu + Kiểm thử Khôi phục (0,5đ)

### Phần 1: Checklist Thiết lập Bảo mật WordPress
1. **Tài khoản & mật khẩu mạnh:**
   - Không dùng tên đăng nhập `admin` / `root`; mật khẩu tối thiểu 12 ký tự (chữ hoa, thường, số, ký tự đặc biệt).
   - Mỗi thành viên có tài khoản quản trị/biên tập riêng theo đúng vai trò (*Editor* cho người viết bài, *Administrator* cho trưởng nhóm).
2. **Giới hạn đăng nhập sai & chống brute-force:**
   - Cài plugin miễn phí chính chủ **Limit Login Attempts Reloaded** (cấu hình: sai quá **4 lần** khóa IP **20 phút**).
   - Kết hợp lớp bảo vệ có sẵn trong Form liên hệ của `summitpro-core` (Nonce + Honeypot + Rate-limit 30s).
3. **Tắt trình sửa code trực tiếp trong WP Admin** (thêm vào `wp-config.php` trên hosting):
   ```php
   define( 'DISALLOW_FILE_EDIT', true );
   ```
4. **Cập nhật an toàn:** Luôn cập nhật WordPress Core, WooCommerce, Storefront và plugin lên bản vá bảo mật mới nhất (sao lưu trước khi bấm cập nhật).

### Phần 2: Quy trình Sao lưu (Backup) & Kiểm thử Khôi phục (Restore) thành công

#### Cách 1: Trên môi trường Docker Local (lưu vào thư mục `D:\wordpress\backups\` — đã nằm trong `.gitignore`)
> **Lưu ý quan trọng trên Windows PowerShell:** Luôn xuất/nhập file `.sql` bên trong container kèm `--default-character-set=utf8mb4` rồi dùng `docker cp` (KHÔNG dùng `>` hay `Get-Content |` trực tiếp trong PowerShell 5.1 vì dễ làm sai bảng mã tiếng Việt thành dấu `?`).

```powershell
New-Item -ItemType Directory -Force -Path D:\wordpress\backups | Out-Null

# 1. Sao lưu Database chuẩn UTF-8 (.sql)
docker exec wp_db sh -c 'mariadb-dump --default-character-set=utf8mb4 -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE" > /tmp/summitpro_db_backup.sql'
docker cp wp_db:/tmp/summitpro_db_backup.sql D:\wordpress\backups\summitpro_db_backup.sql
docker exec wp_db rm -f /tmp/summitpro_db_backup.sql

# 2. Sao lưu thư mục wp-content (theme, plugin, uploads)
docker exec wp_app tar -czf /tmp/summitpro_wp_content.tar.gz -C /var/www/html wp-content
docker cp wp_app:/tmp/summitpro_wp_content.tar.gz D:\wordpress\backups\summitpro_wp_content.tar.gz
docker exec wp_app rm -f /tmp/summitpro_wp_content.tar.gz
```

#### Cách 2: Trên Hosting thật (`thanhphat020308.id.vn`) bằng plugin miễn phí **UpdraftPlus**
1. Cài & kích hoạt **UpdraftPlus** (bản miễn phí chính chủ WordPress.org).
2. Vào **Cài đặt → UpdraftPlus Backups** → thiết lập lịch sao lưu tự động hàng tuần (Database + Files), kết nối lưu bản sao lưu sang **Google Drive** của nhóm.
3. Nhấn **Sao lưu ngay (Backup Now)** và tải 1 bản về máy.

#### Bước bắt buộc để lấy trọn điểm: **Kiểm thử Khôi phục (Restore Test)**
1. Sau khi tạo bản sao lưu thành công, tạo thử 1 trang rác mang tên `"TEST_TRUOC_KHI_KHOI_PHUC"` (hoặc sửa thử 1 dòng tiêu đề).
2. Chạy khôi phục từ bản sao lưu vừa tạo:
   - *Trên UpdraftPlus:* Nhấn **Khôi phục (Restore)** → chọn Database (+ Plugins/Themes/Uploads nếu cần) → xác nhận hoàn tất.
   - *Trên Docker (chuẩn UTF-8 không lỗi dấu tiếng Việt trên Windows):*
     ```powershell
     docker cp D:\wordpress\backups\summitpro_db_backup.sql wp_db:/tmp/restore_utf8.sql
     docker exec wp_db sh -c 'mariadb --default-character-set=utf8mb4 -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE" < /tmp/restore_utf8.sql && rm -f /tmp/restore_utf8.sql'
     ```
3. Tải lại website → xác nhận trang `"TEST_TRUOC_KHI_KHOI_PHUC"` đã biến mất, toàn bộ 33 sản phẩm, 3 Combo và bài viết trở lại nguyên vẹn → **chụp ảnh màn hình làm bằng chứng trong báo cáo đồ án**.

---

## B9. SEO kỹ thuật (`sitemap.xml`, `robots.txt`) & Tối ưu PageSpeed Mobile ≥ 50 (0,5đ)

### 1. Vai trò `robots.txt` và `sitemap.xml`
- **`robots.txt`** (đã tạo sẵn tại [robots.txt](file:///d:/wordpress/robots.txt), đặt ở thư mục gốc web `/var/www/html/robots.txt`):
  - Hướng dẫn bot tìm kiếm không lãng phí tài nguyên thu thập `/wp-admin/`, `/gio-hang/`, `/thanh-toan/`, `/my-account/`, link `?add-to-cart=`.
  - Trỏ thẳng bot đến địa chỉ `Sitemap: https://thanhphat020308.id.vn/wp-sitemap.xml` (hoặc `/sitemap_index.xml` khi cài Yoast SEO / Rank Math).
- **`sitemap.xml`** (`https://thanhphat020308.id.vn/wp-sitemap.xml` hoặc `/sitemap_index.xml`):
  - Danh sách có cấu trúc XML liệt kê toàn bộ bài viết (20 bài SEO), sản phẩm (33 sản phẩm + 3 Combo) và danh mục để Google khám phá và lập chỉ mục đầy đủ, nhanh chóng.

### 2. Checklist tối ưu thực tế để đạt **PageSpeed Insights Mobile ≥ 50 điểm**
*(Đo trực tiếp tại `https://pagespeed.web.dev/` với URL `https://thanhphat020308.id.vn`)*

1. **Đã tối ưu sẵn trong mã nguồn SummitPro:**
   - Toàn bộ 9 ảnh danh mục đã chuyển từ ảnh ngoài Unsplash về ảnh cục bộ nén gọn (`64–130 KB`), có thuộc tính `loading="lazy"` và `decoding="async"`.
   - Không nạp thư viện Font/JS cồng kềnh (dùng System Font Stack siêu nhẹ trong `style.css`).
   - Giới hạn bộ lọc `gettext` chỉ chạy ở Frontend cho đúng domain `woocommerce`/`storefront`.
2. **Việc nhóm cần bật khi triển khai lên Hosting `thanhphat020308.id.vn`:**
   - **Bật Page Cache:** Cài **LiteSpeed Cache** (nếu hosting dùng LiteSpeed — phổ biến tại VN) hoặc **WP Super Cache** (nếu dùng Apache) → bật **Cache trang**, **Browser Cache**, **GZIP/Brotli** và **Minify CSS/JS** *(lưu ý: nếu bật Combine JS làm lỗi nút giỏ hàng/AI chat thì tắt Combine JS, chỉ giữ Minify)*.
   - **Chuyển ảnh sang WebP:** Trong LiteSpeed Cache hoặc plugin miễn phí **Converter for Media**, nén toàn bộ ảnh upload sản phẩm và 20 bài viết sang **WebP** (`≤ 150 KB/ảnh`).
   - **Tải cục bộ ảnh nền Hero:** Tải ảnh nền Hero trong `style.css` về `storefront-mountain/assets/images/hero-mountain.webp` (~70 KB) thay cho URL Unsplash ngoài để giảm mạnh chỉ số **LCP (Largest Contentful Paint)** trên điện thoại.
   - **Gỡ bỏ plugin thừa:** Xóa plugin mặc định không dùng (`Hello Dolly`, `Akismet` nếu chưa kích hoạt) để giảm thời gian phản hồi máy chủ (TTFB).
3. **Chụp ảnh màn hình báo cáo PageSpeed Mobile (≥ 50 điểm)** kèm ngày đo để nộp trong báo cáo đồ án.
