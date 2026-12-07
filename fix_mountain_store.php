<?php
/**
 * Fix and polish SummitPro Mountain Store:
 * - Generate dedicated, beautiful product graphics for all 33 products
 * - Update category thumbnails
 * - Update guide images
 * - Disable coming soon mode
 * - Set theme colors
 */

define( 'WP_USE_THEMES', false );
require_once __DIR__ . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';

echo "=== BẮT ĐẦU NÂNG CẤP HÌNH ẢNH & GIAO DIỆN SUMMITPRO ===\n";

// 1. Tắt hoàn toàn WooCommerce Coming Soon mode
update_option( 'woocommerce_coming_soon', 'no' );
update_option( 'woocommerce_store_pages_only', 'no' );

// Cập nhật màu Footer trong Theme Mod của Storefront
set_theme_mod( 'storefront_footer_background_color', '#0b2419' );
set_theme_mod( 'storefront_footer_heading_color', '#ffffff' );
set_theme_mod( 'storefront_footer_text_color', '#cbd5e1' );
set_theme_mod( 'storefront_footer_link_color', '#ff9800' );

// 2. Hàm sinh ảnh sản phẩm chuyên nghiệp bằng PHP GD
function generate_summit_product_graphic( $title, $brand, $category_tag, $spec_badge, $bg_color1, $bg_color2, $icon_text ) {
    $upload_dir = wp_upload_dir();
    $slug = sanitize_title( $title );
    $filename = 'gear_' . $slug . '.png';
    $filepath = $upload_dir['path'] . '/' . $filename;

    $w = 800;
    $h = 800;
    $im = imagecreatetruecolor( $w, $h );
    imagealphablending( $im, true );
    imagesavealpha( $im, true );

    // Vẽ nền Gradient đa tầng
    for ( $y = 0; $y < $h; $y++ ) {
        $ratio = $y / $h;
        $r = (int)( $bg_color1[0] * (1 - $ratio) + $bg_color2[0] * $ratio );
        $g = (int)( $bg_color1[1] * (1 - $ratio) + $bg_color2[1] * $ratio );
        $b = (int)( $bg_color1[2] * (1 - $ratio) + $bg_color2[2] * $ratio );
        $line_color = imagecolorallocate( $im, $r, $g, $b );
        imageline( $im, 0, $y, $w, $y, $line_color );
    }

    // Các màu sắc giao diện
    $white     = imagecolorallocate( $im, 255, 255, 255 );
    $orange    = imagecolorallocate( $im, 255, 87, 34 );
    $gold      = imagecolorallocate( $im, 255, 179, 0 );
    $slate_box = imagecolorallocate( $im, 15, 23, 42 );
    $card_bg   = imagecolorallocate( $im, 255, 255, 255 );
    $border    = imagecolorallocate( $im, 255, 255, 255 );

    // Khung viền kép cao cấp
    imagesetthickness( $im, 4 );
    imagerectangle( $im, 25, 25, $w - 25, $h - 25, $border );
    imagesetthickness( $im, 2 );
    imagerectangle( $im, 33, 33, $w - 33, $h - 33, $orange );

    // Hộp trung tâm mô phỏng sản phẩm
    imagefilledrectangle( $im, 80, 160, $w - 80, $h - 220, $slate_box );
    imagesetthickness( $im, 2 );
    imagerectangle( $im, 80, 160, $w - 80, $h - 220, $gold );

    // Header thương hiệu
    imagestring( $im, 5, 50, 50, "SUMMITPRO MOUNTAIN GEAR", $gold );
    imagestring( $im, 5, $w - 240, 50, "UIAA & CE CERTIFIED", $orange );

    // Tag phân loại
    imagestring( $im, 4, 100, 190, "[ " . mb_strtoupper( $category_tag, 'UTF-8' ) . " ]", $gold );

    // Tên thương hiệu lớn
    imagestring( $im, 5, 100, 230, "BRAND: " . mb_strtoupper( $brand, 'UTF-8' ), $white );

    // Biểu tượng / Tên thiết bị lớn chính giữa
    imagestring( $im, 5, 100, 310, $icon_text, $orange );

    // Tên sản phẩm rút gọn
    $short_title = mb_substr( $title, 0, 48, 'UTF-8' );
    imagestring( $im, 5, 100, 370, mb_strtoupper( $short_title, 'UTF-8' ), $white );

    // Thông số nổi bật
    imagestring( $im, 5, 100, 440, "SPEC: " . $spec_badge, $gold );
    imagestring( $im, 4, 100, 490, "TESTING: UIAA 101/121 • CE EN COMPLIANT", $white );

    // Footer thẻ bảo hành
    imagefilledrectangle( $im, 60, $h - 180, $w - 60, $h - 60, imagecolorallocate( $im, 11, 41, 28 ) );
    imagerectangle( $im, 60, $h - 180, $w - 60, $h - 60, $orange );
    imagestring( $im, 5, 80, $h - 155, "CHINH HANG 100% - BAO HANH 24 THANG TOAN QUOC", $white );
    imagestring( $im, 4, 80, $h - 115, "Phan phoi boi SummitPro Vietnam | Ho tro kiem dinh luc tai mien phi", $gold );

    imagepng( $im, $filepath, 8 );
    imagedestroy( $im );

    // Đưa vào media library nếu chưa có
    $attachment = array(
        'guid'           => $upload_dir['url'] . '/' . $filename,
        'post_mime_type' => 'image/png',
        'post_title'     => $title,
        'post_content'   => '',
        'post_status'    => 'inherit',
    );
    $attach_id = wp_insert_attachment( $attachment, $filepath );
    $attach_data = wp_generate_attachment_metadata( $attach_id, $filepath );
    wp_update_attachment_metadata( $attach_id, $attach_data );

    return $attach_id;
}

// 3. Cấu hình hình ảnh chuẩn xác cho từng sản phẩm
$product_specs = array(
    'BEAL-KARMA-98' => array(
        'brand' => 'BEAL (Pháp)',
        'cat'   => 'Dây Leo Núi Động',
        'spec'  => '9.8mm x 60m • UIAA Falls: 7 • Impact: 7.5kN',
        'bg1'   => [15, 56, 38], 'bg2' => [7, 25, 17],
        'icon'  => '>>> [ DYNAMIC CLIMBING ROPE 60M ] <<<',
    ),
    'PETZL-CLUB-10' => array(
        'brand' => 'PETZL (Pháp)',
        'cat'   => 'Dây Tĩnh Thám Hiểm',
        'spec'  => '10mm x 50m • Low Stretch 3% • Force: 28kN',
        'bg1'   => [20, 40, 60], 'bg2' => [10, 20, 35],
        'icon'  => '>>> [ SEMI-STATIC CAVING & RESCUE ROPE ] <<<',
    ),
    'PETZL-AVAO-FAST' => array(
        'brand' => 'PETZL (Pháp)',
        'cat'   => 'Đai An Toàn Toàn Thân',
        'spec'  => 'Fast LT Buckles • CE EN 361/358/813 • 6 Loops',
        'bg1'   => [27, 94, 63], 'bg2' => [11, 41, 28],
        'icon'  => '>>> [ FULL BODY RESCUE HARNESS ] <<<',
    ),
    'BD-MOMENTUM-H' => array(
        'brand' => 'BLACK DIAMOND (Mỹ)',
        'cat'   => 'Đai Leo Núi Hông',
        'spec'  => 'Dual Core Construction • Speed Adjust • 4 Loops',
        'bg1'   => [30, 41, 59], 'bg2' => [15, 23, 42],
        'icon'  => '>>> [ ROCK CLIMBING SIT HARNESS ] <<<',
    ),
    'PETZL-BOREO-W' => array(
        'brand' => 'PETZL (Pháp)',
        'cat'   => 'Mũ Bảo Hiểm Leo Núi',
        'spec'  => 'Hybrid ABS + EPP/EPS • Top & Side Protection • 285g',
        'bg1'   => [30, 58, 138], 'bg2' => [15, 30, 75],
        'icon'  => '>>> [ HYBRID CLIMBING HELMET ] <<<',
    ),
    'BD-VAPOR-CARBON' => array(
        'brand' => 'BLACK DIAMOND (Mỹ)',
        'cat'   => 'Mũ Leo Núi Siêu Nhẹ',
        'spec'  => 'Ultralight 186g • Carbon + Kevlar Reinforcement',
        'bg1'   => [51, 65, 85], 'bg2' => [30, 41, 59],
        'icon'  => '>>> [ ULTRALIGHT CARBON HELMET ] <<<',
    ),
    'JULBO-EXPLORER-2' => array(
        'brand' => 'JULBO (Pháp)',
        'cat'   => 'Kính Chống Lóa Tuyết',
        'spec'  => 'Cameleon Cat 4 Polarized • 100% UV400 Protection',
        'bg1'   => [14, 116, 144], 'bg2' => [8, 51, 68],
        'icon'  => '>>> [ GLACIER MOUNTAIN GLASSES CAT 4 ] <<<',
    ),
    'PETZL-ATTACHE-SL' => array(
        'brand' => 'PETZL (Pháp)',
        'cat'   => 'Móc Khóa Carabiner HMS',
        'spec'  => 'Screw-Lock Gate • Strength: 22kN • Weight: 56g',
        'bg1'   => [180, 83, 9], 'bg2' => [120, 53, 15],
        'icon'  => '>>> [ CARABINER SCREW-LOCK 22kN ] <<<',
    ),
    'BD-ROCKLOCK-TWIST' => array(
        'brand' => 'BLACK DIAMOND (Mỹ)',
        'cat'   => 'Móc Khóa Xoay Tự Động',
        'spec'  => 'Twistlock Auto-gate • Strength: 24kN • Pear Shape',
        'bg1'   => [194, 65, 12], 'bg2' => [124, 45, 18],
        'icon'  => '>>> [ TWISTLOCK AUTO-CARABINER 24kN ] <<<',
    ),
    'PETZL-GRIGRI-PLUS' => array(
        'brand' => 'PETZL (Pháp)',
        'cat'   => 'Thiết Bị Hãm Trợ Lực',
        'spec'  => 'Anti-Panic Handle • Top-rope / Lead Mode • 8.5-11mm',
        'bg1'   => [15, 118, 110], 'bg2' => [19, 78, 74],
        'icon'  => '>>> [ ASSISTED BRAKING BELAY DEVICE ] <<<',
    ),
    'PETZL-REVERSO-V' => array(
        'brand' => 'PETZL (Pháp)',
        'cat'   => 'Thiết Bị Hãm Tụt Dây',
        'spec'  => 'Multipurpose Belay/Rappel • Weight: 57g • V-Grooves',
        'bg1'   => [100, 116, 139], 'bg2' => [51, 65, 85],
        'icon'  => '>>> [ REVERSO BELAY / RAPPEL DEVICE ] <<<',
    ),
    'CT-FIG8-30KN' => array(
        'brand' => 'CLIMBING TECHNOLOGY (Ý)',
        'cat'   => 'Bát Số 8 Tụt Dốc',
        'spec'  => 'Hot-forged Aluminum Alloy • Strength: 30kN • 110g',
        'bg1'   => [180, 83, 9], 'bg2' => [120, 53, 15],
        'icon'  => '>>> [ FIGURE 8 DESCENDER 30kN ] <<<',
    ),
    'SALOMON-QUEST-4' => array(
        'brand' => 'SALOMON (Pháp)',
        'cat'   => 'Giày Trekking Cổ Lửng',
        'spec'  => 'GORE-TEX® Waterproof • 4D Chassis • Contagrip® Sole',
        'bg1'   => [120, 53, 15], 'bg2' => [67, 20, 7],
        'icon'  => '>>> [ SALOMON QUEST 4 GORE-TEX BOOTS ] <<<',
    ),
    'SCARPA-ZODIAC-GTX' => array(
        'brand' => 'SCARPA (Ý)',
        'cat'   => 'Giày Leo Núi Chuyên Nghiệp',
        'spec'  => 'Perwanger Leather 1.8mm • Vibram® Drumlin • Sock-Fit',
        'bg1'   => [80, 30, 10], 'bg2' => [40, 15, 5],
        'icon'  => '>>> [ SCARPA ZODIAC PLUS GTX BOOTS ] <<<',
    ),
    'LASPORT-SOLUTION' => array(
        'brand' => 'LA SPORTIVA (Ý)',
        'cat'   => 'Giày Leo Vách Đá',
        'spec'  => 'Vibram XS Grip2 3.5mm • Fast Lacing • Downturned Toe',
        'bg1'   => [202, 138, 4], 'bg2' => [133, 77, 14],
        'icon'  => '>>> [ TECHNICAL CLIMBING SHOES ] <<<',
    ),
    'GRIVEL-G12-CRAMPON' => array(
        'brand' => 'GRIVEL (Ý)',
        'cat'   => 'Giày Đinh Băng Tuyết',
        'spec'  => '12 Chromoly Steel Points • Semi-automatic • Antibott',
        'bg1'   => [71, 85, 105], 'bg2' => [30, 41, 59],
        'icon'  => '>>> [ 12-POINT STEEL ICE CRAMPONS ] <<<',
    ),
    'BD-DISTANCE-C-FLZ' => array(
        'brand' => 'BLACK DIAMOND (Mỹ)',
        'cat'   => 'Gậy Leo Núi Carbon',
        'spec'  => '100% Carbon Fiber • Z-Pole Folding • 360g / Pair',
        'bg1'   => [30, 41, 59], 'bg2' => [15, 23, 42],
        'icon'  => '>>> [ Z-POLE CARBON TREKKING POLES ] <<<',
    ),
    'LEKI-MAKALU-AS' => array(
        'brand' => 'LEKI (Đức)',
        'cat'   => 'Gậy Trekking Giảm Xóc',
        'spec'  => 'Antishock DSS Suspension • Aergon Air Grip • HTS 6.5',
        'bg1'   => [180, 83, 9], 'bg2' => [120, 53, 15],
        'icon'  => '>>> [ LEKI ANTISHOCK TREKKING POLES ] <<<',
    ),
    'PETZL-SUMMIT-EVO' => array(
        'brand' => 'PETZL (Pháp)',
        'cat'   => 'Rìu Băng Kỹ Thuật',
        'spec'  => 'Hydroformed Curved Shaft • Forged Steel Pick • UIAA',
        'bg1'   => [15, 118, 110], 'bg2' => [19, 78, 74],
        'icon'  => '>>> [ TECHNICAL MOUNTAIN ICE AXE ] <<<',
    ),
    'OSPREY-ATMOS-65' => array(
        'brand' => 'OSPREY (Mỹ)',
        'cat'   => 'Balo Trợ Lực 65L Nam',
        'spec'  => 'Anti-Gravity 3D Mesh • Fit-on-the-Fly • Raincover',
        'bg1'   => [15, 76, 92], 'bg2' => [8, 45, 55],
        'icon'  => '>>> [ OSPREY ATMOS AG 65L BACKPACK ] <<<',
    ),
    'OSPREY-AURA-50' => array(
        'brand' => 'OSPREY (Mỹ)',
        'cat'   => 'Balo Leo Núi 50L Nữ',
        'spec'  => 'Women-specific Ergonomics • Anti-Gravity Suspension',
        'bg1'   => [131, 24, 67], 'bg2' => [80, 7, 36],
        'icon'  => '>>> [ OSPREY AURA AG 50L BACKPACK ] <<<',
    ),
    'DEUTER-GUIDE-34' => array(
        'brand' => 'DEUTER (Đức)',
        'cat'   => 'Balo Leo Vách Đá',
        'spec'  => 'Alpine Back System • 330D Polyamide Ripstop • 34+8L',
        'bg1'   => [30, 41, 59], 'bg2' => [15, 23, 42],
        'icon'  => '>>> [ DEUTER ALPINE GUIDE 34+8L ] <<<',
    ),
    'STS-BIGRIVER-35' => array(
        'brand' => 'SEA TO SUMMIT (Úc)',
        'cat'   => 'Túi Khô Chống Nước',
        'spec'  => '420D Nylon TPU Laminate • IPX7 Waterproof • 35L',
        'bg1'   => [14, 116, 144], 'bg2' => [8, 51, 68],
        'icon'  => '>>> [ BIG RIVER HEAVY-DUTY DRY BAG 35L ] <<<',
    ),
    'TNF-MOUNTAIN-25' => array(
        'brand' => 'THE NORTH FACE (Mỹ)',
        'cat'   => 'Lều 4 Mùa Chịu Bão',
        'spec'  => 'DAC Featherlite Poles • 4-Season Expedition • 2 Person',
        'bg1'   => [220, 38, 38], 'bg2' => [153, 27, 27],
        'icon'  => '>>> [ 4-SEASON STORM EXPEDITION TENT ] <<<',
    ),
    'NH-CLOUDUP2-20D' => array(
        'brand' => 'NATUREHIKE',
        'cat'   => 'Lều Siêu Nhẹ 1.7kg',
        'spec'  => '20D Silicone Nylon • Waterproof 4000mm • 2 Person',
        'bg1'   => [5, 150, 105], 'bg2' => [4, 120, 87],
        'icon'  => '>>> [ ULTRALIGHT 1.7KG TREKKING TENT ] <<<',
    ),
    'NH-SNOWBIRD-DOWN' => array(
        'brand' => 'NATUREHIKE',
        'cat'   => 'Túi Ngủ Lông Vũ -15°C',
        'spec'  => 'Natural Down 750FP • Extreme Limit -15°C • Mummy',
        'bg1'   => [88, 28, 135], 'bg2' => [59, 7, 100],
        'icon'  => '>>> [ DOWN SLEEPING BAG -15°C ] <<<',
    ),
    'PETZL-ACTIK-CORE' => array(
        'brand' => 'PETZL (Pháp)',
        'cat'   => 'Đèn Pin Đội Đầu Sạc USB',
        'spec'  => '600 Lumens • Hybrid Core Battery • Beam 115m • IPX4',
        'bg1'   => [194, 65, 12], 'bg2' => [124, 45, 18],
        'icon'  => '>>> [ 600 LUMENS RECHARGEABLE HEADLAMP ] <<<',
    ),
    'SAWYER-SQUEEZE-KIT' => array(
        'brand' => 'SAWYER (Mỹ)',
        'cat'   => 'Bộ Lọc Nước Dã Ngoại',
        'spec'  => 'Filters 99.99999% Bacteria • 370,000 Liters Capacity',
        'bg1'   => [2, 132, 199], 'bg2' => [3, 105, 161],
        'icon'  => '>>> [ SAWYER SQUEEZE WATER FILTER ] <<<',
    ),
    'SOTO-WINDMASTER-JP' => array(
        'brand' => 'SOTO (Nhật Bản)',
        'cat'   => 'Bếp Ga Mini Chống Gió',
        'spec'  => 'Micro Regulator System • Boils 1L in 2.5m • 87g',
        'bg1'   => [217, 119, 6], 'bg2' => [180, 83, 9],
        'icon'  => '>>> [ SOTO WINDMASTER CAMPING STOVE ] <<<',
    ),
    'LIFESYS-MTN-KIT' => array(
        'brand' => 'LIFESYSTEMS (Anh)',
        'cat'   => 'Bộ Sơ Cứu Cứu Sinh',
        'spec'  => '40 Medical Items • Splints, Gauze, Shears • Ripstop',
        'bg1'   => [185, 28, 28], 'bg2' => [127, 29, 29],
        'icon'  => '>>> [ MOUNTAIN FIRST AID MEDICAL KIT ] <<<',
    ),
    'GARMIN-INREACH-M2' => array(
        'brand' => 'GARMIN (Mỹ)',
        'cat'   => 'Bộ Định Vị SOS Vệ Tinh',
        'spec'  => '100% Global Iridium Network • 2-Way SOS • 14 Days Bat',
        'bg1'   => [30, 41, 59], 'bg2' => [15, 23, 42],
        'icon'  => '>>> [ GARMIN INREACH MINI 2 SATELLITE SOS ] <<<',
    ),
    'ARCTERYX-BETA-AR' => array(
        'brand' => 'ARC\'TERYX (Canada)',
        'cat'   => 'Áo Khoác Chống Bão',
        'spec'  => 'GORE-TEX® PRO 3L • WaterTight™ • RECCO® Reflector',
        'bg1'   => [15, 23, 42], 'bg2' => [2, 6, 23],
        'icon'  => '>>> [ ARC\'TERYX GORE-TEX PRO STORM JACKET ] <<<',
    ),
    'BD-CRAG-GLOVE' => array(
        'brand' => 'BLACK DIAMOND (Mỹ)',
        'cat'   => 'Găng Tay Leo Vách Đá',
        'spec'  => 'Synthetic Leather Palm • 4-Way Stretch Mesh • Knuckle Pad',
        'bg1'   => [51, 65, 85], 'bg2' => [30, 41, 59],
        'icon'  => '>>> [ CRAG CLIMBING & BELAY GLOVES ] <<<',
    ),
);

// Tạo ảnh và cập nhật cho từng sản phẩm
foreach ( $product_specs as $sku => $cfg ) {
    $product_id = wc_get_product_id_by_sku( $sku );
    if ( $product_id ) {
        $product = wc_get_product( $product_id );
        $title   = $product->get_name();

        $attach_id = generate_summit_product_graphic(
            $title,
            $cfg['brand'],
            $cfg['cat'],
            $cfg['spec'],
            $cfg['bg1'],
            $cfg['bg2'],
            $cfg['icon']
        );

        if ( $attach_id ) {
            $product->set_image_id( $attach_id );
            $product->save();
            echo "  [✓] Cập nhật ảnh chuẩn nét cho: {$title}\n";
        }
    }
}

// 4. Cập nhật ảnh đại diện cho các Danh mục sản phẩm (Categories)
$category_images = array(
    'day-leo-nui-dai-an-toan'          => 'https://images.unsplash.com/photo-1522163182402-834f871fd851?w=800&q=80',
    'moc-khoa-carabiner-thiet-bi-ham'  => 'https://images.unsplash.com/photo-1589182373726-e4f658ab50f0?w=800&q=80',
    'mu-bao-hiem-kinh-bao-ho'          => 'https://images.unsplash.com/photo-1519681393784-d120267933ba?w=800&q=80',
    'giay-leo-nui-giay-dinh-bang-tuyet'=> 'https://images.unsplash.com/photo-1486870591958-9b9d0d1dda99?w=800&q=80',
    'riu-bang-gay-leo-nui'             => 'https://images.unsplash.com/photo-1464822759023-fed622ff2c3b?w=800&q=80',
    'balo-trekking-tui-chong-nuoc'     => 'https://images.unsplash.com/photo-1551632811-561732d1e306?w=800&q=80',
    'leu-trai-tui-ngu-da-ngoai'        => 'https://images.unsplash.com/photo-1510312305653-8ed496efae75?w=800&q=80',
    'dung-cu-sinh-ton-chieu-sang-y-te' => 'https://images.unsplash.com/photo-1506744038136-46273834b3fb?w=800&q=80',
    'trang-phuc-leo-nui-phu-kien'      => 'https://images.unsplash.com/photo-1483728642387-6c3bdd6c93e5?w=800&q=80',
);

foreach ( $category_images as $slug => $img_url ) {
    $term = get_term_by( 'slug', $slug, 'product_cat' );
    if ( $term ) {
        // Tải ảnh vào media
        $tmp = download_url( $img_url, 10 );
        if ( ! is_wp_error( $tmp ) ) {
            $file_array = array(
                'name'     => 'cat_' . $slug . '.jpg',
                'tmp_name' => $tmp,
            );
            $id = media_handle_sideload( $file_array, 0 );
            if ( ! is_wp_error( $id ) ) {
                update_term_meta( $term->term_id, 'thumbnail_id', $id );
                echo "  [✓] Cập nhật ảnh danh mục: {$term->name}\n";
            }
        }
    }
}

// 5. Cập nhật ảnh đại diện bài viết cẩm nang (Featured Images cho Blog Posts)
$posts_images = array(
    'huong-dan-chon-giay-leo-nui' => 'https://images.unsplash.com/photo-1520639888713-7851133b1ed0?w=800&q=80',
    'phan-biet-day-dong-va-tinh'  => 'https://images.unsplash.com/photo-1522163182402-834f871fd851?w=800&q=80',
    'checklist-sinh-ton-leo-nui'  => 'https://images.unsplash.com/photo-1506744038136-46273834b3fb?w=800&q=80',
);

foreach ( $posts_images as $pslug => $purl ) {
    $p = get_page_by_path( $pslug, OBJECT, 'post' );
    if ( $p ) {
        $tmp = download_url( $purl, 10 );
        if ( ! is_wp_error( $tmp ) ) {
            $file_array = array(
                'name'     => 'post_' . $pslug . '.jpg',
                'tmp_name' => $tmp,
            );
            $id = media_handle_sideload( $file_array, $p->ID );
            if ( ! is_wp_error( $id ) ) {
                set_post_thumbnail( $p->ID, $id );
                echo "  [✓] Cập nhật ảnh bài viết: {$p->post_title}\n";
            }
        }
    }
}

echo "=== HOÀN TẤT NÂNG CẤP HÌNH ẢNH TOÀN DIỆN! ===\n";
