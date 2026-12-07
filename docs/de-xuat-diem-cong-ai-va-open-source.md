# Đề Xuất Điểm Cộng: Tích Hợp Tính Năng AI & Đóng Góp Pull Request Mã Nguồn Mở (Tiêu Chí C12 — Tối đa +1,0đ)

Tài liệu này đề xuất **2 hướng triển khai thực tế, an toàn và dễ trình bày trước giảng viên** để nhóm giành điểm cộng tối đa mà không gây nặng trang hay lộ API key.

---

## PHẦN 1: TÍCH HỢP TÍNH NĂNG AI VÀO WEBSITE SUMMITPRO

### Ý tưởng phù hợp nhất với chủ đề leo núi: **Trợ lý AI Tư vấn Chọn Thiết Bị SummitPro**
- **Bài toán thực tế:** Người mới leo núi thường không biết nên chọn balo bao nhiêu lít cho chuyến đi 3N2Đ, nên dùng dây động hay dây tĩnh, hoặc cần mua combo nào cho cung Fansipan / vách đá tự nhiên.
- **Nguyên tắc an toàn bắt buộc:**
  1. **Không bao giờ đặt API Key ở JavaScript trình duyệt (Frontend).** Mọi yêu cầu gọi AI phải đi qua máy chủ (WordPress REST API endpoint trong plugin `summitpro-core`), API key đọc từ `wp-config.php` hoặc biến môi trường server.
  2. **Kèm cảnh báo an toàn bắt buộc:** Trợ lý AI chỉ tư vấn tham khảo danh mục sản phẩm SummitPro, không thay thế huấn luyện viên leo núi hay hướng dẫn kỹ thuật chính thức của nhà sản xuất PPE.
  3. **Giới hạn tần suất (Rate Limit):** Giới hạn mỗi IP tối đa 5–10 lượt hỏi/phút bằng WordPress Transient để tránh bị lạm dụng hết hạn mức API.

---

### Lựa chọn A (Khuyên dùng cho web triển khai thật trên `thanhphat020308.id.vn`): Google Gemini API qua WordPress REST API

- **Ưu điểm:** Chạy được ngay trên shared hosting phổ thông (không cần VPS có GPU/RAM lớn), miễn phí hạn mức tốt với model `gemini-2.5-flash` (hoặc `gemini-2.0-flash`), tốc độ phản hồi nhanh (~1–2 giây), không cần cài thêm plugin nặng.
- **Kiến trúc luồng hoạt động (dễ vẽ sơ đồ trình bày khi vấn đáp):**
  ```text
  [Khách hàng gõ câu hỏi trên Widget Chat]
          │  (POST /wp-json/summitpro/v1/ai-advisor + X-WP-Nonce)
          ▼
  [Plugin summitpro-core (Backend PHP)]
    1. Kiểm tra Nonce + Rate Limit theo IP
    2. Lấy danh sách sản phẩm/danh mục thật từ WooCommerce làm ngữ cảnh
    3. Đọc SUMMITPRO_GEMINI_API_KEY từ wp-config.php (không đưa lên Git!)
    4. Gọi wp_remote_post() sang Google Gemini API
          │
          ▼
  [Trả về câu trả lời gọn + link sản phẩm SummitPro]
  ```
- **Cách bảo mật API Key tuyệt đối:**
  - Trong file `wp-config.php` (đã nằm trong `.gitignore`), thêm:
    ```php
    define( 'SUMMITPRO_GEMINI_API_KEY', 'DAN_API_KEY_CUA_BAN_TAI_DAY' );
    ```
  - Trong code PHP của plugin chỉ đọc `defined( 'SUMMITPRO_GEMINI_API_KEY' ) ? SUMMITPRO_GEMINI_API_KEY : ''` → **100% không bao giờ lộ key lên GitHub**.

### Lựa chọn B (Cực ghi điểm môn Phần mềm Mã nguồn mở — chạy Local Docker): AI Mã nguồn mở chạy bằng **Ollama**

- **Ưu điểm:** **100% mã nguồn mở & tự chủ dữ liệu**, chạy hoàn toàn miễn phí ngay trong Docker trên máy tính nhóm (không cần API key, không gửi dữ liệu ra ngoài), cực kỳ phù hợp tinh thần môn **Phần mềm mã nguồn mở**.
- **Cấu trúc bổ sung vào `docker-compose.yml` (chỉ bật khi demo local nếu máy có từ 8GB RAM trở lên):**
  ```yaml
  ollama:
    image: ollama/ollama:latest
    container_name: wp_ollama
    ports:
      - "11434:11434"
    volumes:
      - ollama_data:/root/.ollama
    networks:
      - wp_net
  ```
- **Cách chạy thử trong 2 lệnh:**
  ```powershell
  # 1. Tải mô hình nhỏ gọn chạy tốt trên CPU (hỗ trợ tiếng Việt khá tốt)
  docker exec -it wp_ollama ollama pull qwen2.5:3b
  # 2. Container WordPress (wp_app) gọi thẳng nội bộ qua http://ollama:11434/api/generate
  ```
- **Gợi ý cách kết hợp thông minh nhất:** Cho phép trong `summitpro-core` chọn nhà cung cấp AI:
  - Chạy **Local Docker** → chọn `Ollama (http://ollama:11434)` (demo sức mạnh AI mã nguồn mở tự host).
  - Chạy **Hosting thật `thanhphat020308.id.vn`** → chọn `Gemini API` (hoạt động ổn định 24/7 trên tên miền thật).

> *Nếu nhóm muốn, tôi có thể code luôn tính năng Widget Trợ lý AI SummitPro này (hỗ trợ cả Gemini API lẫn Ollama) vào plugin `summitpro-core` ngay sau khi hoàn tất Giai đoạn 3!*

---

## PHẦN 2: HƯỚNG DẪN ĐÓNG GÓP PULL REQUEST (PR) CHO DỰ ÁN MÃ NGUỒN MỞ

Để được cộng điểm phần đóng góp cộng đồng mã nguồn mở (không bị đánh dấu là PR rác/spam), nhóm nên chọn **đóng góp thực chất, có ích thật sự**:

### 3 loại đóng góp phù hợp & khả thi nhất cho sinh viên
1. **Đóng góp bản dịch tiếng Việt / cải thiện tài liệu (Documentation / i18n):**
   - Dịch hoặc sửa lỗi chính tả/liên kết hỏng trong tài liệu hướng dẫn (`README.md`, `docs/`) của các dự án mã nguồn mở liên quan đến WordPress, WooCommerce, Docker hoặc các thư viện học thuật đang mở nhãn `good first issue` / `documentation`.
   - Tham gia dịch chuỗi giao diện tiếng Việt cho WordPress / Storefront / WooCommerce tại `https://translate.wordpress.org/locale/vi/` (có hồ sơ đóng góp công khai theo tài khoản WordPress.org!).
2. **Báo cáo lỗi (Bug Report) có giá trị + PR sửa lỗi nhỏ:**
   - Tìm các issue gắn nhãn `good first issue` hoặc `help wanted` trên GitHub (lọc theo ngôn ngữ PHP, CSS, Markdown).
   - Chọn lỗi nhỏ rõ ràng (ví dụ sửa lỗi CSS responsive, sửa lỗi thiếu kiểm tra `null`, sửa ví dụ code lỗi thời trong docs).
3. **Công khai hóa chính plugin `summitpro-core` thành kho mã nguồn mở chuẩn mực (kèm hướng dẫn đóng góp):**
   - Có `LICENSE` (GPL-2.0-or-later), `CONTRIBUTING.md`, `CHANGELOG.md`, Issues và Pull Requests giữa các thành viên trong nhóm theo chuẩn mã nguồn mở (lưu ý: để lấy trọn điểm cộng đóng góp dự án *ngoài nhóm*, vẫn nên có tối thiểu 1 PR thực chất gửi vào 1 dự án mã nguồn mở cộng đồng).

### Quy trình 6 bước gửi Pull Request đúng chuẩn cộng đồng
1. **Đọc kỹ `CONTRIBUTING.md` và `CODE_OF_CONDUCT.md`** của dự án đích trước khi làm.
2. **Fork** repository về tài khoản GitHub cá nhân và clone về máy:
   ```powershell
   git clone https://github.com/<tai-khoan-cua-ban>/<ten-repo>.git
   cd <ten-repo>
   git remote add upstream https://github.com/<chu-du-an>/<ten-repo>.git
   ```
3. **Tạo nhánh riêng mô tả rõ mục đích** (không sửa trực tiếp trên `main`):
   ```powershell
   git checkout -b fix/typo-vietnamese-docs
   ```
4. **Thực hiện thay đổi gọn, đúng phạm vi** (chỉ sửa đúng lỗi đã nêu, không format lại toàn bộ file không liên quan).
5. **Kiểm tra lại & commit thông điệp rõ ràng:**
   ```powershell
   git add <file-da-sua>
   git commit -m "docs: fix broken link in installation guide"
   git push -u origin fix/typo-vietnamese-docs
   ```
6. **Mở Pull Request** trên GitHub của dự án gốc:
   - Ghi rõ: *Vấn đề là gì (What)*, *Tại sao cần sửa (Why)*, *Đã kiểm tra như thế nào (How tested)* + ảnh chụp trước/sau (nếu liên quan giao diện).
   - Chụp ảnh màn hình link PR công khai để nộp vào báo cáo đồ án (kể cả khi maintainer đang review, PR chất lượng và lịch sự vẫn chứng minh rõ kỹ năng làm việc với cộng đồng mã nguồn mở).
