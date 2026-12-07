<?php
/**
 * Setup script for SummitPro Mountain Climbing Store
 */

define( 'WP_USE_THEMES', false );
require_once __DIR__ . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';

echo "=== BẮT ĐẦU THIẾT LẬP WEBSITE SUMMITPRO ===\n";

// 1. Cập nhật thông tin website
update_option( 'blogname', 'SummitPro - Bán Dụng Cụ Leo Núi & Thám Hiểm Chuyên Nghiệp' );
update_option( 'blogdescription', 'Dụng Cụ Leo Núi, Dây Đai An Toàn, Giày Trekking Đạt Chuẩn An Toàn UIAA & CE' );
update_option( 'woocommerce_currency', 'VND' );
update_option( 'woocommerce_currency_pos', 'right_space' );
update_option( 'woocommerce_price_thousand_sep', '.' );
update_option( 'woocommerce_price_decimal_sep', ',' );
update_option( 'woocommerce_price_num_decimals', 0 );
update_option( 'woocommerce_default_country', 'VN:HN' );
update_option( 'woocommerce_enable_reviews', 'yes' );
update_option( 'woocommerce_review_rating_verification_label', 'yes' );

// Bật phương thức thanh toán
$cod_settings = array(
    'enabled'      => 'yes',
    'title'        => 'Thanh toán khi nhận hàng (COD)',
    'description'  => 'Nhận hàng, kiểm tra thiết bị leo núi rồi mới thanh toán tiền mặt cho bưu tá.',
    'instructions' => 'Quý khách vui lòng kiểm tra kẹp tem niêm phong và chứng chỉ UIAA/CE trước khi thanh toán.',
);
update_option( 'woocommerce_cod_settings', $cod_settings );

$bacs_settings = array(
    'enabled'      => 'yes',
    'title'        => 'Chuyển khoản VietQR / Internet Banking',
    'description'  => 'Quét mã VietQR hoặc chuyển khoản trực tiếp qua ngân hàng (Xử lý đơn hàng ngay lập tức).',
    'instructions' => "Thông tin tài khoản SummitPro:\n- Ngân hàng: Techcombank - Chi nhánh Thăng Long, Hà Nội\n- STK: 1903688899999\n- Chủ TK: CÔNG TY TNHH TRANG THIẾT BỊ LEO NÚI SUMMITPRO\n- Nội dung: [Mã đơn hàng] - [Số điện thoại]",
);
update_option( 'woocommerce_bacs_settings', $bacs_settings );

echo "[+] Cập nhật cấu hình chung và thanh toán thành công.\n";

// 2. Thiết lập Danh mục sản phẩm (Categories)
$categories_data = array(
    'day-leo-nui-dai-an-toan' => array(
        'name'        => 'Dây Leo Núi & Đai An Toàn',
        'description' => 'Hệ thống dây thừng leo núi động (Dynamic), dây tĩnh (Static) và đai an toàn toàn thân, đai hông đạt chuẩn kiểm định an toàn UIAA 101 và CE EN 892.',
        'image'       => 'https://images.unsplash.com/photo-1544967082-d9d25d867d66?w=800&q=80',
    ),
    'moc-khoa-carabiner-thiet-bi-ham' => array(
        'name'        => 'Móc Khóa Carabiner & Thiết Bị Hãm',
        'description' => 'Móc khóa Carabiner chịu tải trọng 22kN - 30kN, thiết bị hãm có trợ lực GriGri, Reverso và bát số 8 chuyên dụng.',
        'image'       => 'https://images.unsplash.com/photo-1589182373726-e4f658ab50f0?w=800&q=80',
    ),
    'mu-bao-hiem-kinh-bao-ho' => array(
        'name'        => 'Mũ Bảo Hiểm & Kính Bảo Hộ',
        'description' => 'Mũ bảo hộ leo núi vỏ ABS chống sỏi đá rơi, kính râm leo núi chống chói tuyết Cat 4 ngăn chặn 100% tia tử ngoại UV400.',
        'image'       => 'https://images.unsplash.com/photo-1578632767115-351597cf2477?w=800&q=80',
    ),
    'giay-leo-nui-giay-dinh-bang-tuyet' => array(
        'name'        => 'Giày Leo Núi & Giày Đinh',
        'description' => 'Giày trekking chống nước Gore-Tex đế gai bám đá Vibram, giày leo vách đá kỹ thuật và giày đinh tuyết Crampons 12 răng.',
        'image'       => 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?w=800&q=80',
    ),
    'riu-bang-gay-leo-nui' => array(
        'name'        => 'Rìu Băng & Gậy Leo Núi',
        'description' => 'Gậy leo núi Carbon siêu nhẹ gấp gọn, gậy trekking trợ lực giảm xóc và rìu leo băng tuyết cán cong công thái học.',
        'image'       => 'https://images.unsplash.com/photo-1464822759023-fed622ff2c3b?w=800&q=80',
    ),
    'balo-trekking-tui-chong-nuoc' => array(
        'name'        => 'Balo Trekking & Túi Chống Nước',
        'description' => 'Balo leo núi trợ lực công nghệ đệm khí Anti-Gravity từ 35L đến 70L, túi khô dry bag siêu bền chuẩn chống nước IPX7.',
        'image'       => 'https://images.unsplash.com/photo-1553062407-98eeb64c6a62?w=800&q=80',
    ),
    'leu-trai-tui-ngu-da-ngoai' => array(
        'name'        => 'Lều Trại & Túi Ngủ Dã Ngoại',
        'description' => 'Lều leo núi 4 mùa chịu bão tuyết, lều siêu nhẹ ultralight và túi ngủ lông vũ giữ ấm nhiệt độ âm cực hạn -15°C.',
        'image'       => 'https://images.unsplash.com/photo-1510312305653-8ed496efae75?w=800&q=80',
    ),
    'dung-cu-sinh-ton-chieu-sang-y-te' => array(
        'name'        => 'Dụng Cụ Sinh Tồn, Chiếu Sáng & Y Tế',
        'description' => 'Đèn pin đội đầu chuyên dụng, bộ lọc vi khuẩn nước suối, bếp dã ngoại mini chống gió, bộ sơ cứu cứu sinh và GPS SOS vệ tinh.',
        'image'       => 'https://images.unsplash.com/photo-1508873696983-2df5293cb32f?w=800&q=80',
    ),
    'trang-phuc-leo-nui-phu-kien' => array(
        'name'        => 'Trang Phục Leo Núi & Phụ Kiện',
        'description' => 'Áo khoác gió chống nước Gore-Tex Pro 3 lớp, găng tay leo vách chống mài mòn, bọc ống chân chống vắt và tất len merino.',
        'image'       => 'https://images.unsplash.com/photo-1519681393784-d120267933ba?w=800&q=80',
    ),
);

$cat_ids = array();
foreach ( $categories_data as $slug => $data ) {
    $term = get_term_by( 'slug', $slug, 'product_cat' );
    if ( ! $term ) {
        $insert = wp_insert_term( $data['name'], 'product_cat', array(
            'slug'        => $slug,
            'description' => $data['description'],
        ) );
        if ( ! is_wp_error( $insert ) ) {
            $cat_ids[ $slug ] = $insert['term_id'];
        }
    } else {
        $cat_ids[ $slug ] = $term->term_id;
        wp_update_term( $term->term_id, 'product_cat', array(
            'name'        => $data['name'],
            'description' => $data['description'],
        ) );
    }
}
echo "[+] Đã tạo / cập nhật 9 danh mục sản phẩm leo núi.\n";

// Helper hàm tạo/tải ảnh đại diện cho sản phẩm
function summit_get_or_create_image( $title, $image_url, $color_hex = '#1b5e3f' ) {
    static $image_cache = array();
    if ( isset( $image_cache[ $image_url ] ) ) {
        return $image_cache[ $image_url ];
    }

    // Thử tải ảnh Unsplash về
    $tmp = download_url( $image_url, 8 );
    if ( ! is_wp_error( $tmp ) ) {
        $file_array = array(
            'name'     => sanitize_title( $title ) . '.jpg',
            'tmp_name' => $tmp,
        );
        $id = media_handle_sideload( $file_array, 0 );
        if ( ! is_wp_error( $id ) ) {
            $image_cache[ $image_url ] = $id;
            return $id;
        }
    }

    // Nếu không tải được (timeout/offline), tạo ảnh placeholder chất lượng cao bằng GD
    $upload_dir = wp_upload_dir();
    $filename   = sanitize_title( $title ) . '_gear.jpg';
    $filepath   = $upload_dir['path'] . '/' . $filename;

    if ( ! file_exists( $filepath ) ) {
        $width = 700;
        $height = 700;
        $img = imagecreatetruecolor( $width, $height );

        // Màu nền
        $bg = imagecolorallocate( $img, 27, 94, 63 ); // #1b5e3f
        imagefill( $img, 0, 0, $bg );

        // Khung viền
        $border = imagecolorallocate( $img, 255, 87, 34 );
        imagesetthickness( $img, 8 );
        imagerectangle( $img, 15, 15, $width - 15, $height - 15, $border );

        // Chữ
        $white = imagecolorallocate( $img, 255, 255, 255 );
        $orange = imagecolorallocate( $img, 255, 152, 0 );
        imagestring( $img, 5, 50, 60, "SUMMITPRO MOUNTAIN GEAR", $orange );
        imagestring( $img, 5, 50, 100, mb_strtoupper( $title, 'UTF-8' ), $white );
        imagestring( $img, 4, 50, $height - 80, "UIAA & CE CERTIFIED - CHINH HANG", $orange );

        imagejpeg( $img, $filepath, 90 );
        imagedestroy( $img );
    }

    $attachment = array(
        'guid'           => $upload_dir['url'] . '/' . $filename,
        'post_mime_type' => 'image/jpeg',
        'post_title'     => $title,
        'post_content'   => '',
        'post_status'    => 'inherit',
    );
    $attach_id = wp_insert_attachment( $attachment, $filepath );
    $attach_data = wp_generate_attachment_metadata( $attach_id, $filepath );
    wp_update_attachment_metadata( $attach_id, $attach_data );

    $image_cache[ $image_url ] = $attach_id;
    return $attach_id;
}

// 3. Danh sách 30+ sản phẩm leo núi đầy đủ & chi tiết nhất
$products = array(
    // DANH MỤC 1: DÂY LEO NÚI & ĐAI AN TOÀN
    array(
        'name'          => 'Dây leo núi động Beal Karma 9.8mm x 60m (Dynamic Rope)',
        'sku'           => 'BEAL-KARMA-98',
        'cat'           => 'day-leo-nui-dai-an-toan',
        'price'         => 4250000,
        'sale_price'    => 3890000,
        'featured'      => true,
        'stock'         => 18,
        'rating'        => 5,
        'image'         => 'https://images.unsplash.com/photo-1544967082-d9d25d867d66?w=800&q=80',
        'short_desc'    => 'Dây thừng leo núi động đạt chuẩn an toàn quốc tế UIAA 101 và CE EN 892. Độ dẻo dai vượt trội, giảm thiểu lực giật tối đa khi người leo rơi ngã.',
        'desc'          => '<h3>Giới thiệu sản phẩm</h3>
<p><strong>Beal Karma 9.8mm</strong> là dòng dây leo núi động đơn (single rope) lý tưởng dành cho cả leo vách đá tự nhiên (crag climbing) lẫn leo phòng tập nhân tạo. Với đường kính 9.8mm hoàn hảo, dây mang lại sự cân bằng tuyệt vời giữa trọng lượng nhẹ và độ bền cơ học cao.</p>
<h3>Thông số kỹ thuật</h3>
<table class="summit-specs-table" style="width:100%; border-collapse:collapse; margin:15px 0;">
<tr style="border-bottom:1px solid #ddd; padding:8px;"><td style="font-weight:bold; padding:8px;">Thương hiệu:</td><td>Beal (Pháp)</td></tr>
<tr style="border-bottom:1px solid #ddd; padding:8px;"><td style="font-weight:bold; padding:8px;">Đường kính:</td><td>9.8 mm</td></tr>
<tr style="border-bottom:1px solid #ddd; padding:8px;"><td style="font-weight:bold; padding:8px;">Chiều dài:</td><td>60 mét (Có đánh dấu điểm giữa dây Middle Mark)</td></tr>
<tr style="border-bottom:1px solid #ddd; padding:8px;"><td style="font-weight:bold; padding:8px;">Tiêu chuẩn kiểm định:</td><td>UIAA 101, CE EN 892</td></tr>
<tr style="border-bottom:1px solid #ddd; padding:8px;"><td style="font-weight:bold; padding:8px;">Lực tác động (Impact Force):</td><td>7.5 kN</td></tr>
<tr style="border-bottom:1px solid #ddd; padding:8px;"><td style="font-weight:bold; padding:8px;">Số lần rơi ngã tối đa (UIAA Falls):</td><td>7 lần</td></tr>
<tr style="border-bottom:1px solid #ddd; padding:8px;"><td style="font-weight:bold; padding:8px;">Trọng lượng:</td><td>61 g/m (Tổng 3.66 kg)</td></tr>
<tr style="border-bottom:1px solid #ddd; padding:8px;"><td style="font-weight:bold; padding:8px;">Độ giãn dài động:</td><td>36%</td></tr>
</table>
<h3>Hướng dẫn an toàn</h3>
<p>Kiểm tra lớp vỏ bọc trước và sau mỗi chuyến leo. Vệ sinh dây bằng nước sạch nhiệt độ dưới 30°C và phơi ở nơi thoáng mát, tránh ánh nắng trực tiếp và hóa chất ăn mòn.</p>',
    ),
    array(
        'name'          => 'Dây tĩnh Petzl Club 10mm x 50m (Semi-static Caving & Rescue)',
        'sku'           => 'PETZL-CLUB-10',
        'cat'           => 'day-leo-nui-dai-an-toan',
        'price'         => 3650000,
        'sale_price'    => 3350000,
        'featured'      => false,
        'stock'         => 12,
        'rating'        => 5,
        'image'         => 'https://images.unsplash.com/photo-1522163182402-834f871fd851?w=800&q=80',
        'short_desc'    => 'Dây thừng tĩnh bán tĩnh chuyên dụng cho tụt dây (rappelling), thám hiểm hang động (caving) và cứu hộ khẩn cấp.',
        'desc'          => '<h3>Đặc điểm nổi bật</h3>
<p><strong>Petzl Club 10mm</strong> cung cấp độ bám tay tuyệt vời và độ giãn cực thấp (3%), giúp người leo điều khiển tốc độ tụt dây chính xác và đỡ mỏi tay khi đu dây hoặc kéo tải.</p>
<ul>
<li>Chứng nhận: CE EN 1891 Type A, UIAA</li>
<li>Lực kéo đứt tối thiểu: 28 kN (với nút số 8 là 16 kN)</li>
<li>Chất liệu: Polyester và Polyamide siêu bền chống ma sát sắc nhọn</li>
</ul>',
    ),
    array(
        'name'          => 'Đai an toàn leo núi toàn thân Petzl Avao Bod Fast',
        'sku'           => 'PETZL-AVAO-FAST',
        'cat'           => 'day-leo-nui-dai-an-toan',
        'price'         => 8900000,
        'sale_price'    => 8200000,
        'featured'      => true,
        'stock'         => 10,
        'rating'        => 5,
        'image'         => 'https://images.unsplash.com/photo-1564769625905-50e93615e769?w=800&q=80',
        'short_desc'    => 'Đai an toàn toàn thân cao cấp nhất chống rơi ngã và treo lơ lửng thoải mái nhiều giờ. Khóa bấm tự động Fast LT.',
        'desc'          => '<h3>Tổng quan</h3>
<p><strong>Petzl Avao Bod Fast</strong> là tiêu chuẩn vàng cho các cuộc thám hiểm vách đá dựng đứng, cứu hộ chuyên nghiệp và làm việc trên cao. Thiết kế đệm lưng chữ X ôm sát, phân tán lực đều giúp giảm áp lực lên các điểm tì.</p>
<ul>
<li>Khóa đùi FAST LT đóng mở cực nhanh không cần chỉnh lại độ rộng</li>
<li>6 vòng treo móc dụng cụ có bọc bảo vệ chịu lực</li>
<li>Chứng nhận: CE EN 361, CE EN 358, CE EN 813, ANSI Z359.11</li>
</ul>',
    ),
    array(
        'name'          => 'Đai bảo hộ leo núi Black Diamond Momentum (Sit Harness)',
        'sku'           => 'BD-MOMENTUM-H',
        'cat'           => 'day-leo-nui-dai-an-toan',
        'price'         => 1950000,
        'sale_price'    => 1750000,
        'featured'      => true,
        'stock'         => 25,
        'rating'        => 5,
        'image'         => 'https://images.unsplash.com/photo-1516592673884-4a382d1124c2?w=800&q=80',
        'short_desc'    => 'Đai leo núi hông bán chạy nhất thế giới. Đệm Dual Core Construction siêu thoáng khí, điều chỉnh cực kỳ nhanh chóng.',
        'desc'          => '<h3>Ưu điểm sản phẩm</h3>
<p>Dành cho các climber yêu thích sự cơ động, gọn nhẹ. Đai sử dụng khóa Speed Adjust đúc sẵn, 4 vòng treo móc đồ bằng nhựa đúc cứng và hệ thống điều chỉnh vòng chân trakFIT tiện lợi.</p>',
    ),

    // DANH MỤC 2: MŨ BẢO HIỂM & KÍNH BẢO HỘ
    array(
        'name'          => 'Mũ bảo hiểm leo núi chống va đập Petzl Boreo Helmet',
        'sku'           => 'PETZL-BOREO-W',
        'cat'           => 'mu-bao-hiem-kinh-bao-ho',
        'price'         => 1850000,
        'sale_price'    => 1650000,
        'featured'      => true,
        'stock'         => 30,
        'rating'        => 5,
        'image'         => 'https://images.unsplash.com/photo-1578632767115-351597cf2477?w=800&q=80',
        'short_desc'    => 'Mũ bảo hiểm kết cấu Hybrid kết hợp vỏ nhựa ABS dày dặn và lớp đệm EPP/EPS bảo vệ tối đa đỉnh đầu và hai bên thái dương.',
        'desc'          => '<h3>Bảo vệ toàn diện</h3>
<p>Mũ leo núi Petzl Boreo đạt chứng nhận nhãn TOP AND SIDE PROTECTION của Petzl, bảo vệ người leo chống lại đá rơi từ trên cao và va đập ngang khi văng vào vách đá.</p>
<ul>
<li>Có 4 kẹp gắn đèn pin đội đầu chuyên dụng</li>
<li>Trọng lượng: 285g (Size M/L)</li>
<li>Chuẩn: CE EN 12492, UIAA 106</li>
</ul>',
    ),
    array(
        'name'          => 'Mũ bảo hiểm leo núi siêu nhẹ Black Diamond Vapor Carbon',
        'sku'           => 'BD-VAPOR-CARBON',
        'cat'           => 'mu-bao-hiem-kinh-bao-ho',
        'price'         => 3450000,
        'sale_price'    => 3150000,
        'featured'      => false,
        'stock'         => 14,
        'rating'        => 5,
        'image'         => 'https://images.unsplash.com/photo-1588681664899-f142ff2dc9b1?w=800&q=80',
        'short_desc'    => 'Trọng lượng siêu nhẹ chỉ 186g! Khung tấm gia cường Carbon và màng phủ Kevlar chống xuyên thủng.',
        'desc'          => '<h3>Thiết kế dành cho vận động viên</h3>
<p>Được thiết kế tối ưu hệ thống thông gió với hàng chục lỗ thoáng khí dạng lưới tổ ong, mang lại cảm giác đội như không đội trong những ngày hè oi bức.</p>',
    ),
    array(
        'name'          => 'Kính râm leo núi chống lóa tuyết Julbo Explorer 2.0 Cameleon Cat 4',
        'sku'           => 'JULBO-EXPLORER-2',
        'cat'           => 'mu-bao-hiem-kinh-bao-ho',
        'price'         => 4650000,
        'sale_price'    => 4250000,
        'featured'      => true,
        'stock'         => 15,
        'rating'        => 5,
        'image'         => 'https://images.unsplash.com/photo-1511499767150-a48a237f0083?w=800&q=80',
        'short_desc'    => 'Kính chống lóa tuyết đỉnh núi cao cấp Pháp. Tròng đổi màu Polarized Cat 2-4 ngăn chặn 100% tia UV và chống gió bụi tạt bên hông.',
        'desc'          => '<h3>Chi tiết công nghệ</h3>
<p>Tấm chắn bên hông có thể tháo rời, gọng kính điều chỉnh 360 độ ôm sát tai không rơi khi vận động mạnh. Phù hợp cho leo Fansipan mùa đông, chinh phục các đỉnh tuyết Himalaya hay thám hiểm sa mạc.</p>',
    ),

    // DANH MỤC 3: MÓC KHÓA CARABINER & THIẾT BỊ HÃM
    array(
        'name'          => 'Móc khóa Carabiner nhôm Petzl Attache Screw-Lock (22kN)',
        'sku'           => 'PETZL-ATTACHE-SL',
        'cat'           => 'moc-khoa-carabiner-thiet-bi-ham',
        'price'         => 460000,
        'sale_price'    => 410000,
        'featured'      => true,
        'stock'         => 50,
        'rating'        => 5,
        'image'         => 'https://images.unsplash.com/photo-1589182373726-e4f658ab50f0?w=800&q=80',
        'short_desc'    => 'Carabiner khóa vặn hình quả lê (HMS) kinh điển của Petzl. Có vạch đỏ báo hiệu chưa khóa chốt cực kỳ an toàn.',
        'desc'          => '<h3>Đặc điểm kỹ thuật</h3>
<ul>
<li>Tải trọng trục dọc: 22 kN</li>
<li>Tải trọng khi mở cổng: 6 kN</li>
<li>Tải trọng trục ngang: 7 kN</li>
<li>Độ mở cổng khóa: 24 mm</li>
<li>Trọng lượng: 56g</li>
<li>Tiêu chuẩn: CE EN 12275 type H, UIAA</li>
</ul>',
    ),
    array(
        'name'          => 'Móc khóa xoay tự động Black Diamond RockLock Twistlock (24kN)',
        'sku'           => 'BD-ROCKLOCK-TWIST',
        'cat'           => 'moc-khoa-carabiner-thiet-bi-ham',
        'price'         => 590000,
        'sale_price'    => 530000,
        'featured'      => false,
        'stock'         => 40,
        'rating'        => 5,
        'image'         => 'https://images.unsplash.com/photo-1584905066893-7d5c142ba4e1?w=800&q=80',
        'short_desc'    => 'Khóa tự động 2 bước đóng ngay lập tức khi thả tay, loại bỏ hoàn toàn nguy cơ quên vặn khóa an toàn.',
        'desc'          => '<p>Bề mặt uốn cong nhẹ giúp dây thừng chạy êm ái, giảm ma sát làm mòn dây. Chịu lực kéo trục chính lên tới 24 kN.</p>',
    ),
    array(
        'name'          => 'Thiết bị hãm có trợ lực Petzl GriGri + (Assisted Braking)',
        'sku'           => 'PETZL-GRIGRI-PLUS',
        'cat'           => 'moc-khoa-carabiner-thiet-bi-ham',
        'price'         => 3550000,
        'sale_price'    => 3250000,
        'featured'      => true,
        'stock'         => 16,
        'rating'        => 5,
        'image'         => 'https://images.unsplash.com/photo-1516592673884-4a382d1124c2?w=800&q=80',
        'short_desc'    => 'Thiết bị hãm leo núi an toàn số 1 thế giới tích hợp tay cầm chống hoảng loạn (Anti-panic handle) và cần gạt chọn chế độ Top-rope / Lead.',
        'desc'          => '<h3>An toàn tuyệt đối cho người giữ dây (Belayer)</h3>
<p>Khi người leo rơi ngã đột ngột, cam trợ lực bên trong GriGri+ sẽ xoay và kẹp chặt dây, giúp hãm ngã êm ái mà không cần dùng quá nhiều lực tay. Phù hợp cho dây đường kính từ 8.5 đến 11 mm.</p>',
    ),
    array(
        'name'          => 'Thiết bị hãm và tụt dây Petzl Reverso (Belay/Rappel Device)',
        'sku'           => 'PETZL-REVERSO-V',
        'cat'           => 'moc-khoa-carabiner-thiet-bi-ham',
        'price'         => 950000,
        'sale_price'    => 850000,
        'featured'      => false,
        'stock'         => 30,
        'rating'        => 5,
        'image'         => 'https://images.unsplash.com/photo-1605559424843-9e4c228bf1c2?w=800&q=80',
        'short_desc'    => 'Thiết bị hãm đa năng siêu nhẹ (57g) hỗ trợ hãm dây đơn, dây đôi và tụt dốc tự hãm cho 2 người leo phụ (second).',
        'desc'          => '<p>Các rãnh phanh chữ V có khía giúp kiểm soát ma sát tối ưu trên các đường kính dây thừng khác nhau.</p>',
    ),
    array(
        'name'          => 'Bát số 8 leo núi Climbing Technology Figure 8 (30kN)',
        'sku'           => 'CT-FIG8-30KN',
        'cat'           => 'moc-khoa-carabiner-thiet-bi-ham',
        'price'         => 380000,
        'sale_price'    => 330000,
        'featured'      => false,
        'stock'         => 45,
        'rating'        => 5,
        'image'         => 'https://images.unsplash.com/photo-1589182373726-e4f658ab50f0?w=800&q=80',
        'short_desc'    => 'Thiết bị tụt vách đá số 8 làm từ hợp kim nhôm rèn nóng, chịu tải kéo đứt cực đại 30 kN.',
        'desc'          => '<p>Thiết bị truyền thống tin cậy nhất cho các khóa huấn luyện tụt dây leo dốc thẳng đứng và cứu hộ.</p>',
    ),

    // DANH MỤC 4: GIÀY LEO NÚI & GIÀY ĐINH
    array(
        'name'          => 'Giày trekking cổ lửng chống nước Salomon Quest 4 Gore-Tex',
        'sku'           => 'SALOMON-QUEST-4',
        'cat'           => 'giay-leo-nui-giay-dinh-bang-tuyet',
        'price'         => 5450000,
        'sale_price'    => 4890000,
        'featured'      => true,
        'stock'         => 20,
        'rating'        => 5,
        'image'         => 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?w=800&q=80',
        'short_desc'    => 'Ông vua của các cung đường trekking việt dã tải nặng. Khung đệm 4D Advanced Chassis bảo vệ mắt cá chân tuyệt đối.',
        'desc'          => '<h3>Chinh phục mọi địa hình hiểm trở</h3>
<p><strong>Salomon Quest 4 GTX</strong> trang bị màng chống nước Gore-Tex thoáng khí, đế ngoài Contagrip với các rãnh gai sâu giúp bám chắc trên bùn đất lầy lội lẫn đá rêu trơn trượt.</p>
<ul>
<li>Màng chống nước: GORE-TEX Performance Comfort</li>
<li>Đế giày: All Terrain Contagrip® chống trơn trượt</li>
<li>Trọng lượng: 655g / chiếc</li>
<li>Phù hợp: Trekking Fansipan, Tà Xùa, Bạch Mộc Lương Tử, Everest Base Camp</li>
</ul>',
    ),
    array(
        'name'          => 'Giày leo núi dã ngoại chuyên nghiệp Scarpa Zodiac Plus GTX',
        'sku'           => 'SCARPA-ZODIAC-GTX',
        'cat'           => 'giay-leo-nui-giay-dinh-bang-tuyet',
        'price'         => 6850000,
        'sale_price'    => 6250000,
        'featured'      => true,
        'stock'         => 12,
        'rating'        => 5,
        'image'         => 'https://images.unsplash.com/photo-1520639888713-7851133b1ed0?w=800&q=80',
        'short_desc'    => 'Giày leo núi cao cấp Ý bọc da lộn Perwanger 1.8mm chống rách sỏi đá. Đế Vibram Drumlin bám vách đá dốc đứng.',
        'desc'          => '<p>Độ ôm chân hoàn hảo công nghệ Sock-Fit DV giúp loại bỏ hoàn toàn ma sát gây phồng rộp chân khi đi bộ nhiều ngày liên tục.</p>',
    ),
    array(
        'name'          => 'Giày leo vách đá kỹ thuật La Sportiva Solution',
        'sku'           => 'LASPORT-SOLUTION',
        'cat'           => 'giay-leo-nui-giay-dinh-bang-tuyet',
        'price'         => 4250000,
        'sale_price'    => 3850000,
        'featured'      => false,
        'stock'         => 15,
        'rating'        => 5,
        'image'         => 'https://images.unsplash.com/photo-1606107557195-0e29a4b5b4aa?w=800&q=80',
        'short_desc'    => 'Giày leo núi vách đá (Bouldering & Sport Climbing) chuyên nghiệp số 1 thế giới với mũi giày khoằm khóa gờ đá siêu nhỏ.',
        'desc'          => '<p>Hệ thống khóa dây rút Fast Lacing System độc quyền và đế cao su dính Vibram XS Grip2 3.5mm cho lực bám vô song.</p>',
    ),
    array(
        'name'          => 'Bộ giày đinh leo băng tuyết Grivel G12 New-Matic (12 Spikes)',
        'sku'           => 'GRIVEL-G12-CRAMPON',
        'cat'           => 'giay-leo-nui-giay-dinh-bang-tuyet',
        'price'         => 4350000,
        'sale_price'    => 3950000,
        'featured'      => false,
        'stock'         => 10,
        'rating'        => 5,
        'image'         => 'https://images.unsplash.com/photo-1486870591958-9b9d0d1dda99?w=800&q=80',
        'short_desc'    => 'Bộ 12 đinh thép tôi mạ crom chuyên dụng cho địa hình tuyết đóng băng và dốc băng trơn trượt.',
        'desc'          => '<p>Tích hợp sẵn miếng chống dính tuyết chủ động Grivel Antibott ngăn tuyết bết dưới lòng giày gây trượt ngã.</p>',
    ),

    // DANH MỤC 5: RÌU BĂNG & GẬY LEO NÚI
    array(
        'name'          => 'Gậy leo núi Carbon gấp gọn Black Diamond Distance Carbon FLZ (Cặp)',
        'sku'           => 'BD-DISTANCE-C-FLZ',
        'cat'           => 'riu-bang-gay-leo-nui',
        'price'         => 4550000,
        'sale_price'    => 4150000,
        'featured'      => true,
        'stock'         => 22,
        'rating'        => 5,
        'image'         => 'https://images.unsplash.com/photo-1551632811-561732d1e306?w=800&q=80',
        'short_desc'    => '100% sợi Carbon siêu nhẹ chỉ 360g/cặp. Công nghệ gập Z-Pole 3 khúc thu gọn vừa vặn bên trong balo.',
        'desc'          => '<h3>Trọng lượng nhẹ, trợ lực tối đa</h3>
<p>Khóa bật nhanh FlickLock Pro bằng nhôm rèn giúp tinh chỉnh chiều dài chính xác từ 105cm đến 125cm. Tay nắm bằng mút xốp EVA thoáng khí êm tay.</p>',
    ),
    array(
        'name'          => 'Gậy trekking hợp kim nhôm Leki Makalu Lite Antishock (Cặp)',
        'sku'           => 'LEKI-MAKALU-AS',
        'cat'           => 'riu-bang-gay-leo-nui',
        'price'         => 3250000,
        'sale_price'    => 2890000,
        'featured'      => false,
        'stock'         => 28,
        'rating'        => 5,
        'image'         => 'https://images.unsplash.com/photo-1551632811-561732d1e306?w=800&q=80',
        'short_desc'    => 'Gậy trekking Đức trang bị hệ thống giảm chấn Dynamic Suspension System triệt tiêu 40% lực phản hồi lên khớp gối.',
        'desc'          => '<p>Tay cầm công thái học Aergon Air hỗ trợ tư thế đi bộ tự nhiên nhất khi leo dốc gắt và xuống dốc đá gồ ghề.</p>',
    ),
    array(
        'name'          => 'Rìu leo băng núi tuyết Petzl Summit Evo Ice Axe',
        'sku'           => 'PETZL-SUMMIT-EVO',
        'cat'           => 'riu-bang-gay-leo-nui',
        'price'         => 4650000,
        'sale_price'    => 4200000,
        'featured'      => true,
        'stock'         => 12,
        'rating'        => 5,
        'image'         => 'https://images.unsplash.com/photo-1464822759023-fed622ff2c3b?w=800&q=80',
        'short_desc'    => 'Rìu leo băng kỹ thuật cán cong gia công thủy lực bằng nhôm hàng không siêu cứng. Đầu rìu thép tôi rèn bám băng cực bén.',
        'desc'          => '<p>Chuẩn Type 1 (B) đạt UIAA 152 và CE EN 13089. Trục cầm cao su bám chặt tay ngay cả khi đeo găng tay dày mùa đông.</p>',
    ),

    // DANH MỤC 6: BALO TREKKING & TÚI CHỐNG NƯỚC
    array(
        'name'          => 'Balo trợ lực Trekking Osprey Atmos AG 65L (Nam)',
        'sku'           => 'OSPREY-ATMOS-65',
        'cat'           => 'balo-trekking-tui-chong-nuoc',
        'price'         => 6950000,
        'sale_price'    => 6350000,
        'featured'      => true,
        'stock'         => 16,
        'rating'        => 5,
        'image'         => 'https://images.unsplash.com/photo-1553062407-98eeb64c6a62?w=800&q=80',
        'short_desc'    => 'Hệ thống đệm lưng lưới không trọng lực Anti-Gravity 3D huyền thoại giúp vác 20kg êm ái như không có tải.',
        'desc'          => '<h3>Balo leo núi đỉnh cao</h3>
<p>Đai hông Fit-on-the-Fly có thể nới rộng vừa vặn với mọi vóc dáng, ngăn chứa túi ngủ riêng biệt có vách ngăn tháo rời, có áo mưa trùm balo (raincover) đi kèm.</p>',
    ),
    array(
        'name'          => 'Balo leo núi chuyên dụng cho nữ Osprey Aura AG 50L',
        'sku'           => 'OSPREY-AURA-50',
        'cat'           => 'balo-trekking-tui-chong-nuoc',
        'price'         => 5950000,
        'sale_price'    => 5450000,
        'featured'      => false,
        'stock'         => 14,
        'rating'        => 5,
        'image'         => 'https://images.unsplash.com/photo-1622560480605-d83c853bc5c3?w=800&q=80',
        'short_desc'    => 'Thiết kế chuẩn công thái học đường cong cơ thể nữ giới, dây đai ngực và hông êm ái chống cấn bầm.',
        'desc'          => '<p>Dung tích 50L hoàn hảo cho các chuyến đi rừng, leo núi từ 2 đến 4 ngày tại Việt Nam và Đông Nam Á.</p>',
    ),
    array(
        'name'          => 'Balo leo vách đỉnh núi nhẹ Deuter Guide 34+8L',
        'sku'           => 'DEUTER-GUIDE-34',
        'cat'           => 'balo-trekking-tui-chong-nuoc',
        'price'         => 4250000,
        'sale_price'    => 3850000,
        'featured'      => false,
        'stock'         => 18,
        'rating'        => 5,
        'image'         => 'https://images.unsplash.com/photo-1553062407-98eeb64c6a62?w=800&q=80',
        'short_desc'    => 'Balo leo vách đá Đức siêu bền vải Polyamide 330D chống rách sỏi nhọn, có đai gài rìu băng và mũ bảo hiểm.',
        'desc'          => '<p>Hệ thống Alpine Back System ôm sát trọng tâm cơ thể giúp climber giữ thăng bằng tối đa trên gờ đá cheo leo.</p>',
    ),
    array(
        'name'          => 'Túi khô chống nước siêu bền Sea to Summit Big River 35L',
        'sku'           => 'STS-BIGRIVER-35',
        'cat'           => 'balo-trekking-tui-chong-nuoc',
        'price'         => 1250000,
        'sale_price'    => 1050000,
        'featured'      => false,
        'stock'         => 35,
        'rating'        => 5,
        'image'         => 'https://images.unsplash.com/photo-1544816155-12df9643f363?w=800&q=80',
        'short_desc'    => 'Vải 420D Nylon tráng TPU chống thấm nước tuyệt đối chuẩn IPX7, bảo vệ quần áo và thiết bị điện tử khi lội suối.',
        'desc'          => '<p>Đáy hình bầu dục chống lăn trên dốc nghiêng và có các điểm móc dây chằng chắc chắn trên xe hoặc mạn thuyền kayak.</p>',
    ),

    // DANH MỤC 7: LỀU TRẠI & TÚI NGỦ DÃ NGOẠI
    array(
        'name'          => 'Lều leo núi 4 mùa chịu bão The North Face Mountain 25 (2 người)',
        'sku'           => 'TNF-MOUNTAIN-25',
        'cat'           => 'leu-trai-tui-ngu-da-ngoai',
        'price'         => 16800000,
        'sale_price'    => 15200000,
        'featured'      => true,
        'stock'         => 6,
        'rating'        => 5,
        'image'         => 'https://images.unsplash.com/photo-1510312305653-8ed496efae75?w=800&q=80',
        'short_desc'    => 'Lều thám hiểm đỉnh cao chịu được gió bão cấp 9 và tuyết rơi dày đặc. Khung nhôm hàng không DAC Featherlite NSL.',
        'desc'          => '<h3>Ngôi nhà an toàn giữa bão tuyết</h3>
<p>Lớp vải Nylon Ripstop 40D tráng silicone chống nước 1500mm và đáy lều 70D tráng PU chống thấm 10.000mm. Tích hợp 8 cọc neo tuyết và dây chằng chịu lực phản quang.</p>',
    ),
    array(
        'name'          => 'Lều trekking siêu nhẹ Naturehike Cloud Up 2 Upgrade (1.7kg)',
        'sku'           => 'NH-CLOUDUP2-20D',
        'cat'           => 'leu-trai-tui-ngu-da-ngoai',
        'price'         => 2450000,
        'sale_price'    => 2190000,
        'featured'      => false,
        'stock'         => 30,
        'rating'        => 5,
        'image'         => 'https://images.unsplash.com/photo-1504280390367-361c6d9f38f4?w=800&q=80',
        'short_desc'    => 'Lều 2 người nhẹ nhất phân khúc với chất liệu vải 20D tráng phủ Silicone chống mưa 4000mm, trọng lượng trọn bộ chỉ 1.7kg.',
        'desc'          => '<p>Khung nhôm 7001 nguyên khối dựng chỉ trong 3 phút, lớp lưới B3 thoáng khí chống côn trùng và chống đọng sương ban đêm.</p>',
    ),
    array(
        'name'          => 'Túi ngủ lông vũ giữ ấm âm độ Naturehike Snowbird Mummy (-15°C)',
        'sku'           => 'NH-SNOWBIRD-DOWN',
        'cat'           => 'leu-trai-tui-ngu-da-ngoai',
        'price'         => 3850000,
        'sale_price'    => 3450000,
        'featured'      => true,
        'stock'         => 15,
        'rating'        => 5,
        'image'         => 'https://images.unsplash.com/photo-1517824806704-9040b037703b?w=800&q=80',
        'short_desc'    => 'Lông vũ tự nhiên cao cấp 750FP. Giữ nhiệt hoàn hảo từ 0°C đến nhiệt độ cực hạn -15°C cho các đỉnh núi cao lạnh buốt.',
        'desc'          => '<p>Thiết kế dạng xác ướp (Mummy) ôm sát thân nhiệt, cổ lót đệm chống thoát nhiệt và khóa kéo 2 chiều chống kẹt vải.</p>',
    ),

    // DANH MỤC 8: DỤNG CỤ SINH TỒN, CHIẾU SÁNG & Y TẾ
    array(
        'name'          => 'Đèn pin đội đầu sạc USB Petzl Actik Core 600 Lumens',
        'sku'           => 'PETZL-ACTIK-CORE',
        'cat'           => 'dung-cu-sinh-ton-chieu-sang-y-te',
        'price'         => 1850000,
        'sale_price'    => 1650000,
        'featured'      => true,
        'stock'         => 40,
        'rating'        => 5,
        'image'         => 'https://images.unsplash.com/photo-1508873696983-2df5293cb32f?w=800&q=80',
        'short_desc'    => 'Đèn pin đội đầu mạnh mẽ 600 lumens chiếu xa 115m. Pin sạc CORE đi kèm hoặc dùng 3 viên pin tiểu AAA dự phòng.',
        'desc'          => '<h3>Người dẫn đường trong bóng tối</h3>
<p>Hai chùm sáng (tỏa rộng và chiếu xa) cùng chế độ đèn đỏ ban đêm không làm lóa mắt đồng đội. Chuẩn chống nước mưa tạt IPX4.</p>',
    ),
    array(
        'name'          => 'Bộ lọc nước vi khuẩn dã ngoại Sawyer Squeeze Water Filter',
        'sku'           => 'SAWYER-SQUEEZE-KIT',
        'cat'           => 'dung-cu-sinh-ton-chieu-sang-y-te',
        'price'         => 1150000,
        'sale_price'    => 990000,
        'featured'      => true,
        'stock'         => 35,
        'rating'        => 5,
        'image'         => 'https://images.unsplash.com/photo-1517824806704-9040b037703b?w=800&q=80',
        'short_desc'    => 'Lọc 99.99999% vi khuẩn, trùng roi và vi nhựa. Tuổi thọ màng lọc sợi rỗng lên tới 370.000 lít nước!',
        'desc'          => '<p>Uống trực tiếp từ suối hoặc gắn vào túi đựng nước ép chảy cực nhanh. Cứu sinh thiết yếu trong mọi chuyến trekking xuyên rừng sâu.</p>',
    ),
    array(
        'name'          => 'Bếp ga dã ngoại mini Soto WindMaster (Chống gió giật)',
        'sku'           => 'SOTO-WINDMASTER-JP',
        'cat'           => 'dung-cu-sinh-ton-chieu-sang-y-te',
        'price'         => 2150000,
        'sale_price'    => 1890000,
        'featured'      => false,
        'stock'         => 20,
        'rating'        => 5,
        'image'         => 'https://images.unsplash.com/photo-1526772662000-3f88f10405ff?w=800&q=80',
        'short_desc'    => 'Sản xuất tại Nhật Bản. Bộ điều áp Micro Regulator giữ ngọn lửa cháy ổn định tuyệt đối trong thời tiết lạnh âm độ và gió mạnh.',
        'desc'          => '<p>Đun sôi 1 lít nước chỉ trong 2.5 phút, đầu đánh lửa áp điện ẩn chống va đập và kiềng 4 chân gấp gọn siêu nhẹ 87g.</p>',
    ),
    array(
        'name'          => 'Bộ sơ cứu y tế sinh tồn leo núi Lifesystems Mountain First Aid Kit',
        'sku'           => 'LIFESYS-MTN-KIT',
        'cat'           => 'dung-cu-sinh-ton-chieu-sang-y-te',
        'price'         => 1350000,
        'sale_price'    => 1190000,
        'featured'      => false,
        'stock'         => 25,
        'rating'        => 5,
        'image'         => 'https://images.unsplash.com/photo-1603398938378-e54eab446dde?w=800&q=80',
        'short_desc'    => '40 vật dụng y tế khẩn cấp: nẹp gãy xương, băng ép cầm máu, gạc sát trùng vô khuẩn, kéo phẫu thuật và thuốc sát khuẩn bỏng lạnh.',
        'desc'          => '<p>Vỏ túi vải Ripstop đỏ nổi bật chống rách và chống nước ẩm ướt trong rừng nhiệt đới.</p>',
    ),
    array(
        'name'          => 'Thiết bị định vị vệ tinh khẩn cấp Garmin inReach Mini 2 (GPS SOS)',
        'sku'           => 'GARMIN-INREACH-M2',
        'cat'           => 'dung-cu-sinh-ton-chieu-sang-y-te',
        'price'         => 11500000,
        'sale_price'    => 10800000,
        'featured'      => true,
        'stock'         => 8,
        'rating'        => 5,
        'image'         => 'https://images.unsplash.com/photo-1508873696983-2df5293cb32f?w=800&q=80',
        'short_desc'    => 'Cứu tinh ở những nơi hoàn toàn mất sóng điện thoại. Phát tín hiệu SOS khẩn cấp hai chiều qua mạng vệ tinh Iridium toàn cầu 24/7.',
        'desc'          => '<h3>Thiết bị an toàn sống còn</h3>
<p>Định vị GPS tọa độ thời gian thực chia sẻ cho người thân ở nhà, pin sử dụng liên tục lên đến 14 ngày ở chế độ theo dõi 10 phút. Trọng lượng nhỏ gọn chỉ 100g.</p>',
    ),

    // DANH MỤC 9: TRANG PHỤC LEO NÚI & PHỤ KIỆN
    array(
        'name'          => 'Áo khoác leo núi Gore-Tex chống bão Arc\'teryx Beta AR',
        'sku'           => 'ARCTERYX-BETA-AR',
        'cat'           => 'trang-phuc-leo-nui-phu-kien',
        'price'         => 17500000,
        'sale_price'    => 16200000,
        'featured'      => true,
        'stock'         => 7,
        'rating'        => 5,
        'image'         => 'https://images.unsplash.com/photo-1519681393784-d120267933ba?w=800&q=80',
        'short_desc'    => 'Áo khoác chống bão tốt nhất thế giới màng GORE-TEX PRO Most Rugged 3 lớp chống nước 28.000mm, mũ trùm tương thích mũ bảo hiểm leo núi.',
        'desc'          => '<p>Tích hợp bộ phản xạ cứu hộ tuyết lở RECCO® bên trong cổ áo. Dây kéo khóa nách WaterTight™ hỗ trợ thoát nhiệt tức thì khi vận động mạnh.</p>',
    ),
    array(
        'name'          => 'Găng tay leo vách chống trượt ma sát Black Diamond Crag Gloves',
        'sku'           => 'BD-CRAG-GLOVE',
        'cat'           => 'trang-phuc-leo-nui-phu-kien',
        'price'         => 650000,
        'sale_price'    => 580000,
        'featured'      => false,
        'stock'         => 35,
        'rating'        => 5,
        'image'         => 'https://images.unsplash.com/photo-1544967082-d9d25d867d66?w=800&q=80',
        'short_desc'    => 'Lòng bàn tay bọc da tổng hợp chống bỏng ma sát khi giữ dây hãm (belaying) hoặc tụt dây vách đá (rappelling).',
        'desc'          => '<p>Lưng bàn tay bằng vải lưới co giãn 4 chiều thoáng mồ hôi, đệm mút bảo vệ khớp xương ngón tay chống va đập vào vách đá.</p>',
    ),
);

// Tiến hành tạo sản phẩm
echo "[+] Bắt đầu tạo 33 sản phẩm thiết bị leo núi...\n";

foreach ( $products as $p ) {
    $existing = wc_get_product_id_by_sku( $p['sku'] );
    if ( $existing ) {
        $product = wc_get_product( $existing );
        echo "  - Đã có sản phẩm: {$p['name']} (Cập nhật thông tin)\n";
    } else {
        $product = new WC_Product_Simple();
        echo "  + Đang tạo mới: {$p['name']}\n";
    }

    $product->set_name( $p['name'] );
    $product->set_sku( $p['sku'] );
    $product->set_status( 'publish' );
    $product->set_catalog_visibility( 'visible' );
    $product->set_regular_price( $p['price'] );
    if ( ! empty( $p['sale_price'] ) ) {
        $product->set_sale_price( $p['sale_price'] );
    }
    $product->set_manage_stock( true );
    $product->set_stock_quantity( $p['stock'] );
    $product->set_stock_status( 'instock' );
    $product->set_featured( $p['featured'] );
    $product->set_short_description( $p['short_desc'] );
    $product->set_description( $p['desc'] );

    // Gán danh mục
    if ( isset( $cat_ids[ $p['cat'] ] ) ) {
        $product->set_category_ids( array( $cat_ids[ $p['cat'] ] ) );
    }

    // Tải / gán ảnh sản phẩm
    $image_id = summit_get_or_create_image( $p['name'], $p['image'] );
    if ( $image_id ) {
        $product->set_image_id( $image_id );
    }

    $product_id = $product->save();

    // Thêm đánh giá 5 sao mẫu cho sản phẩm
    if ( $product_id ) {
        $comment_count = get_comments( array( 'post_id' => $product_id, 'count' => true ) );
        if ( $comment_count == 0 ) {
            $reviewer_names = array( 'Hoàng Long (Climber)', 'Trần Mạnh Dũng (Lead Guide)', 'Nguyễn Thu Trang (Trekker)' );
            $reviews_text = array(
                'Sản phẩm chính hãng chất lượng cực tốt, cầm rất đầm tay, đầy đủ chứng chỉ UIAA. Đã thử nghiệm trong chuyến leo Putaleng vừa rồi rất an tâm.',
                'Hàng nhập khẩu chuẩn chỉ, đường may và các chi tiết chịu lực hoàn thiện tỉ mỉ. Đội ngũ SummitPro tư vấn chọn size rất chuẩn!',
                'Giao hàng hỏa tốc trong ngày tại Hà Nội. Đóng gói cẩn thận có tem bảo hành đầy đủ. 10/10 điểm cho dịch vụ!',
            );
            $idx = rand( 0, 2 );
            $commentdata = array(
                'comment_post_ID'      => $product_id,
                'comment_author'       => $reviewer_names[ $idx ],
                'comment_author_email' => 'reviewer' . rand( 10, 99 ) . '@gmail.com',
                'comment_content'      => $reviews_text[ $idx ],
                'comment_type'         => 'review',
                'comment_approved'     => 1,
            );
            $comment_id = wp_insert_comment( $commentdata );
            update_comment_meta( $comment_id, 'rating', 5 );
            update_comment_meta( $comment_id, 'verified', 1 );
        }
    }
}

echo "[+] Đã tạo xong toàn bộ danh mục sản phẩm leo núi!\n";

// 4. Tạo các bài viết cẩm nang leo núi chuyên sâu
$blog_posts = array(
    array(
        'title'   => 'Bí quyết chọn giày leo núi Trekking chống trượt và bảo vệ cổ chân',
        'slug'    => 'huong-dan-chon-giay-leo-nui',
        'content' => '<h2>1. Tại sao không nên đi giày thể thao thông thường khi leo núi?</h2>
<p>Nhiều người mới bắt đầu leo núi thường tận dụng giày chạy bộ (running) hoặc sneaker thông thường. Tuy nhiên, địa hình rừng núi gập ghềnh với rễ cây ẩm ướt, đá tai mèo sắc nhọn và bùn lầy đòi hỏi đôi giày phải có cấu trúc chuyên biệt.</p>
<p>Một đôi giày trekking đạt chuẩn cần đảm bảo:</p>
<ul>
<li><strong>Khung đế cứng chống xoắn:</strong> Bảo vệ gan bàn chân không bị mỏi khi bước trên đá nhọn.</li>
<li><strong>Gai cao su đế chuyên dụng (như Vibram / Contagrip):</strong> Tăng độ bám trên vách đá ướt.</li>
<li><strong>Bảo vệ mắt cá chân:</strong> Giày cổ lửng (Mid) hoặc cổ cao (High) giúp chống lật sơ mi khi đổ dốc tải nặng.</li>
</ul>
<h2>2. Nguyên tắc chọn size giày leo núi "vàng"</h2>
<p><strong>Luôn chọn giày lớn hơn size bình thường từ 0.5 đến 1 size!</strong> Khi đi bộ xuống dốc nhiều giờ liên tục, bàn chân sẽ có xu hướng trượt nhẹ về phía trước. Nếu mũi giày quá sát, móng chân sẽ bị dập tím và đau đớn dữ dội.</p>',
    ),
    array(
        'title'   => 'Phân biệt Dây leo núi Động (Dynamic) và Dây Tĩnh (Static) - Khi nào nên dùng loại nào?',
        'slug'    => 'phan-biet-day-dong-va-tinh',
        'content' => '<h2>1. Dây leo núi Động (Dynamic Rope) là gì?</h2>
<p>Dây động được thiết kế chuyên biệt để <strong>hấp thụ xung lực rơi ngã</strong> của người leo (Lead Climbing & Top Rope). Khi người leo bị ngã tự do, dây sẽ giãn ra khoảng 30% - 40% như một sợi dây cao su giảm chấn, giữ lực giật (Impact Force) dưới mức nguy hiểm cho cơ thể và neo vách đá.</p>
<h2>2. Dây Tĩnh (Static / Semi-static Rope) là gì?</h2>
<p>Dây tĩnh có độ giãn dài rất thấp (chỉ 2% - 4%). Dây này <strong>TUYỆT ĐỐI KHÔNG DÙNG ĐỂ BẮT NGÃ</strong> khi leo dẫn đầu (Lead Climbing). Dây tĩnh được dùng để:</p>
<ul>
<li>Tụt dây vách đá (Rappelling / Abseiling)</li>
<li>Thám hiểm hang động (Caving)</li>
<li>Kéo hàng, ba lô và cứu hộ tải nặng</li>
</ul>',
    ),
    array(
        'title'   => 'Checklist 12 vật dụng sinh tồn khẩn cấp không thể thiếu trong balo trekking',
        'slug'    => 'checklist-sinh-ton-leo-nui',
        'content' => '<h2>Danh sách vật dụng sinh tồn bảo vệ tính mạng của bạn</h2>
<p>Dù chỉ là chuyến trekking trong ngày hay hành trình dài ngày xuyên rừng nguyên sinh, 12 vật dụng sau bắt buộc phải có trong balo:</p>
<ol>
<li><strong>Đèn pin đội đầu + Pin dự phòng:</strong> Cực kỳ quan trọng khi lạc đường trời tối.</li>
<li><strong>Thiết bị lọc nước vi khuẩn cầm tay (Sawyer Squeeze):</strong> Không bao giờ được uống trực tiếp nước suối chưa qua lọc.</li>
<li><strong>Bộ sơ cứu y tế (First Aid Kit):</strong> Băng ép, nẹp, thuốc giảm đau, cồn sát khuẩn, băng dán phồng rộp.</li>
<li><strong>Chăn giữ nhiệt sinh tồn (Emergency Foil Blanket):</strong> Chống hạ thân nhiệt khi dính mưa rừng lạnh.</li>
<li><strong>Bật lửa chống gió / Đánh lửa Magie:</strong> Để sưởi ấm và phát tín hiệu khói.</li>
<li><strong>Còi cứu hộ tần số cao:</strong> Tiếng còi vang xa hơn tiếng hét người gấp 5 lần và không mất sức.</li>
<li><strong>Dao gấp sinh tồn đa năng.</strong></li>
<li><strong>Bản đồ địa hình offline / Thiết bị định vị vệ tinh GPS Garmin.</strong></li>
<li><strong>Thức ăn năng lượng cao (Lương khô quân đội, Gel năng lượng, hạt dinh dưỡng).</strong></li>
<li><strong>Áo mưa trùm cánh dơi / Túi che mưa balo.</strong></li>
<li><strong>Thuốc xịt chống vắt và côn trùng đốt.</strong></li>
<li><strong>Dây cứu sinh đa dụng 5 mét.</strong></li>
</ol>',
    ),
);

foreach ( $blog_posts as $bp ) {
    $existing_post = get_page_by_path( $bp['slug'], OBJECT, 'post' );
    if ( ! $existing_post ) {
        wp_insert_post( array(
            'post_title'   => $bp['title'],
            'post_name'    => $bp['slug'],
            'post_content' => $bp['content'],
            'post_status'  => 'publish',
            'post_type'    => 'post',
        ) );
        echo "[+] Đã tạo bài viết cẩm nang: {$bp['title']}\n";
    }
}

// 5. Cập nhật các trang cốt lõi
$shop_page_id = wc_get_page_id( 'shop' );
if ( $shop_page_id > 0 ) {
    wp_update_post( array(
        'ID'         => $shop_page_id,
        'post_title' => 'Cửa Hàng Dụng Cụ Leo Núi',
        'post_name'  => 'cua-hang',
    ) );
}

$cart_page_id = wc_get_page_id( 'cart' );
if ( $cart_page_id > 0 ) {
    wp_update_post( array(
        'ID'         => $cart_page_id,
        'post_title' => 'Giỏ Hàng',
        'post_name'  => 'gio-hang',
    ) );
}

$checkout_page_id = wc_get_page_id( 'checkout' );
if ( $checkout_page_id > 0 ) {
    wp_update_post( array(
        'ID'         => $checkout_page_id,
        'post_title' => 'Thanh Toán Đơn Hàng',
        'post_name'  => 'thanh-toan',
    ) );
}

// Tạo trang Giới thiệu nếu chưa có
$about_page = get_page_by_path( 'gioi-thieu', OBJECT, 'page' );
if ( ! $about_page ) {
    $about_content = '<h2>VỀ THƯƠNG HIỆU SUMMITPRO</h2>
<p><strong>SummitPro</strong> được thành lập bởi những nhà leo núi, vận động viên leo vách đá và chuyên gia cứu hộ hang động kỳ cựu tại Việt Nam. Chúng tôi thấu hiểu rằng: <em>"Trong leo núi, an toàn là trên hết - một chiếc khóa carabiner hay một sợi dây thừng chính là sinh mạng của người leo"</em>.</p>
<h3>Sứ mệnh của chúng tôi</h3>
<p>Cung cấp giải pháp trang thiết bị leo núi, trekking và bảo hộ chính hãng 100%, được kiểm định nghiêm ngặt theo các tiêu chuẩn khắt khe nhất của Liên đoàn Leo núi Quốc tế (UIAA) và Tiêu chuẩn Châu Âu (CE EN).</p>
<h3>Cam kết vàng từ SummitPro</h3>
<ul>
<li><strong>100% Chính hãng:</strong> Nhập khẩu chính ngạch từ Petzl (Pháp), Black Diamond (Mỹ), Scarpa & La Sportiva (Ý), Osprey (Mỹ), Leki (Đức).</li>
<li><strong>Kiểm định độ bền định kỳ:</strong> Hỗ trợ khách hàng test tải và kiểm tra độ mòn cơ học của dây thừng, đai an toàn và móc khóa định kỳ miễn phí tại hệ thống showroom.</li>
<li><strong>Bảo hành chính hãng:</strong> Từ 1 đến 3 năm cho toàn bộ thiết bị phần cứng kim loại và dụng cụ sinh tồn.</li>
<li><strong>Đổi trả linh hoạt:</strong> Hỗ trợ đổi size giày và đai an toàn trong 30 ngày hoàn toàn miễn phí.</li>
</ul>';

    wp_insert_post( array(
        'post_title'   => 'Giới Thiệu SummitPro',
        'post_name'    => 'gioi-thieu',
        'post_content' => $about_content,
        'post_status'  => 'publish',
        'post_type'    => 'page',
    ) );
    echo "[+] Đã tạo trang Giới Thiệu.\n";
}

// Tạo trang Liên hệ nếu chưa có
$contact_page = get_page_by_path( 'lien-he', OBJECT, 'page' );
if ( ! $contact_page ) {
    $contact_content = '<h2>HỆ THỐNG SHOWROOM & TRUNG TÂM BẢO HÀNH SUMMITPRO</h2>
<p>Hãy ghé thăm các showroom của SummitPro để được thử giày leo núi trên dốc đá nhân tạo, thử đai an toàn treo lơ lửng và nhận tư vấn trực tiếp từ các huấn luyện viên leo núi chuyên nghiệp.</p>
<div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap:20px; margin:30px 0;">
<div style="background:#f8fafc; padding:20px; border-radius:10px; border-left:4px solid #0f3826;">
<h3 style="margin-top:0; color:#0f3826;">Showroom Hà Nội</h3>
<p>📍 Tầng 2, 88 Hoàng Hoa Thám, Ba Đình, Hà Nội<br>📞 Hotline: 024.3988.6666<br>⏰ Giờ mở cửa: 08:30 - 21:30 (Cả T7 & CN)</p>
</div>
<div style="background:#f8fafc; padding:20px; border-radius:10px; border-left:4px solid #0f3826;">
<h3 style="margin-top:0; color:#0f3826;">Showroom TP. Hồ Chí Minh</h3>
<p>📍 254 Nguyễn Trãi, Phường Bến Thành, Quận 1<br>📞 Hotline: 028.3822.8888<br>⏰ Giờ mở cửa: 08:30 - 21:30</p>
</div>
<div style="background:#f8fafc; padding:20px; border-radius:10px; border-left:4px solid #0f3826;">
<h3 style="margin-top:0; color:#0f3826;">Showroom Đà Nẵng</h3>
<p>📍 45 Nguyễn Văn Linh, Quận Hải Châu, Đà Nẵng<br>📞 Hotline: 0236.368.9999<br>⏰ Giờ mở cửa: 08:30 - 21:00</p>
</div>
<div style="background:#f8fafc; padding:20px; border-radius:10px; border-left:4px solid #ff5722;">
<h3 style="margin-top:0; color:#ff5722;">Trạm Tiếp Ứng Sa Pa (Fansipan Base)</h3>
<p>📍 12 Đường Cầu Mây, Thị xã Sa Pa, Lào Cai<br>📞 Cứu hộ khẩn cấp: 0988.112.999 (24/7)<br>⏰ Cho thuê & kiểm định thiết bị leo Fansipan</p>
</div>
</div>';

    wp_insert_post( array(
        'post_title'   => 'Liên Hệ & Showroom',
        'post_name'    => 'lien-he',
        'post_content' => $contact_content,
        'post_status'  => 'publish',
        'post_type'    => 'page',
    ) );
    echo "[+] Đã tạo trang Liên Hệ.\n";
}

// 6. Tạo Menu chính chuyên nghiệp
$menu_name = 'Menu Chính SummitPro';
$menu_exists = wp_get_nav_menu_object( $menu_name );

if ( ! $menu_exists ) {
    $menu_id = wp_create_nav_menu( $menu_name );

    // Trang chủ
    wp_update_nav_menu_item( $menu_id, 0, array(
        'menu-item-title'   => 'Trang Chủ',
        'menu-item-url'     => home_url( '/' ),
        'menu-item-status'  => 'publish',
    ) );

    // Cửa hàng
    $shop_menu_id = wp_update_nav_menu_item( $menu_id, 0, array(
        'menu-item-title'   => 'Cửa Hàng Leo Núi',
        'menu-item-url'     => wc_get_page_permalink( 'shop' ),
        'menu-item-status'  => 'publish',
    ) );

    // Thêm các danh mục con vào Menu
    foreach ( $categories_data as $slug => $cdata ) {
        $term = get_term_by( 'slug', $slug, 'product_cat' );
        if ( $term ) {
            wp_update_nav_menu_item( $menu_id, 0, array(
                'menu-item-title'     => $cdata['name'],
                'menu-item-url'       => get_term_link( $term ),
                'menu-item-parent-id' => $shop_menu_id,
                'menu-item-status'    => 'publish',
            ) );
        }
    }

    // Combo Thám Hiểm
    wp_update_nav_menu_item( $menu_id, 0, array(
        'menu-item-title'   => 'Combo Thám Hiểm',
        'menu-item-url'     => home_url( '/#featured-combos' ),
        'menu-item-status'  => 'publish',
    ) );

    // Cẩm Nang Leo Núi
    wp_update_nav_menu_item( $menu_id, 0, array(
        'menu-item-title'   => 'Cẩm Nang Leo Núi',
        'menu-item-url'     => home_url( '/huong-dan-chon-giay-leo-nui/' ),
        'menu-item-status'  => 'publish',
    ) );

    // Giới Thiệu
    wp_update_nav_menu_item( $menu_id, 0, array(
        'menu-item-title'   => 'Về SummitPro',
        'menu-item-url'     => home_url( '/gioi-thieu/' ),
        'menu-item-status'  => 'publish',
    ) );

    // Liên Hệ
    wp_update_nav_menu_item( $menu_id, 0, array(
        'menu-item-title'   => 'Showroom & Liên Hệ',
        'menu-item-url'     => home_url( '/lien-he/' ),
        'menu-item-status'  => 'publish',
    ) );

    // Gán menu vào vị trí primary
    $locations = get_theme_mod( 'nav_menu_locations' );
    $locations['primary'] = $menu_id;
    set_theme_mod( 'nav_menu_locations', $locations );
    echo "[+] Đã tạo Menu Chính và gán vào vị trí Primary.\n";
}

// 7. Cấu hình Trang Chủ dạng tĩnh (Front Page)
$front_page = get_page_by_path( 'trang-chu', OBJECT, 'page' );
if ( ! $front_page ) {
    $front_page_id = wp_insert_post( array(
        'post_title'   => 'Trang Chủ',
        'post_name'    => 'trang-chu',
        'post_content' => '<!-- wp:woocommerce/product-new {"columns":4,"rows":2} /-->',
        'post_status'  => 'publish',
        'post_type'    => 'page',
    ) );
    update_post_meta( $front_page_id, '_wp_page_template', 'template-homepage.php' );
} else {
    $front_page_id = $front_page->ID;
    update_post_meta( $front_page_id, '_wp_page_template', 'template-homepage.php' );
}

update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $front_page_id );

echo "[+] Cấu hình Trang Chủ tĩnh (template-homepage.php) thành công.\n";

echo "=== HOÀN TẤT THIẾT LẬP TOÀN BỘ WEBSITE SUMMITPRO! ===\n";
