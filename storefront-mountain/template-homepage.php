<?php
/**
 * Template trang chủ SummitPro — Giao diện Dark Alpine hiện đại + Combo Gợi Ý Sẵn + Xem 3D.
 *
 * Template Name: Homepage
 *
 * @package Storefront_Mountain_Pro
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$shop_url = function_exists( 'summit_get_shop_url' ) ? summit_get_shop_url() : home_url( '/cua-hang/' );
$img_base = trailingslashit( get_stylesheet_directory_uri() ) . 'assets/images/';
$has_wc   = function_exists( 'wc_get_products' ) && function_exists( 'wc_price' );

// 9 danh mục trang bị (5 danh mục nổi bật hiển thị hàng đầu giống mẫu + 4 danh mục mở rộng).
$summit_categories = array(
	array(
		'slug'  => 'balo-trekking-tui-chong-nuoc',
		'icon'  => '🎒',
		'title' => 'Ba lô',
		'sub'   => 'Leo núi & Trợ lực',
		'img'   => $img_base . 'cat-backpack-drybag.jpg',
	),
	array(
		'slug'  => 'leu-trai-tui-ngu-da-ngoai',
		'icon'  => '⛺',
		'title' => 'Lều Trại',
		'sub'   => 'Dã ngoại & Túi ngủ',
		'img'   => $img_base . 'cat-tent-sleepingbag.jpg',
	),
	array(
		'slug'  => 'moc-khoa-carabiner-thiet-bi-ham',
		'icon'  => '🧗',
		'title' => 'Dụng Cụ',
		'sub'   => 'Carabiner & Thiết bị hãm',
		'img'   => $img_base . 'cat-carabiner-belay.jpg',
	),
	array(
		'slug'  => 'giay-leo-nui-giay-dinh-bang-tuyet',
		'icon'  => '🥾',
		'title' => 'Giày Leo Núi',
		'sub'   => 'Gore-Tex & Giày đinh',
		'img'   => $img_base . 'cat-boots-crampons.jpg',
	),
	array(
		'slug'  => 'trang-phuc-leo-nui-phu-kien',
		'icon'  => '🧥',
		'title' => 'Trang Phục',
		'sub'   => 'Outdoor & Găng vách',
		'img'   => $img_base . 'cat-apparel-gloves.jpg',
	),
	array(
		'slug'  => 'day-leo-nui-dai-an-toan',
		'icon'  => '🪢',
		'title' => 'Dây & Đai An Toàn',
		'sub'   => 'Dây động, dây tĩnh UIAA',
		'img'   => $img_base . 'cat-rope-harness.jpg',
	),
	array(
		'slug'  => 'mu-bao-hiem-kinh-bao-ho',
		'icon'  => '⛑️',
		'title' => 'Mũ & Kính Bảo Hộ',
		'sub'   => 'Vỏ ABS, kính UV400',
		'img'   => $img_base . 'cat-helmet-goggles.jpg',
	),
	array(
		'slug'  => 'riu-bang-gay-leo-nui',
		'icon'  => '🦯',
		'title' => 'Gậy & Rìu Băng',
		'sub'   => 'Carbon Z-pole & Rìu băng',
		'img'   => $img_base . 'cat-iceaxe-poles.jpg',
	),
	array(
		'slug'  => 'dung-cu-sinh-ton-chieu-sang-y-te',
		'icon'  => '🔦',
		'title' => 'Sinh Tồn & GPS',
		'sub'   => 'Đèn pin, lọc nước, sơ cứu',
		'img'   => $img_base . 'cat-survival-gps.jpg',
	),
);

// 6 Gói Combo gợi ý sẵn theo các đỉnh núi nổi tiếng Việt Nam & các mức độ cao/thời tiết khác nhau.
$summit_combos = array(
	array(
		'slug'        => 'combo-leo-nui-ba-den',
		'badge'       => 'BÁN CHẠY NHẤT • 986M',
		'fallback'    => 'Combo Leo Núi Bà Đen (986 m • 1 Ngày)',
		'summary'     => 'Dốc đá Tây Ninh, nắng nóng ban ngày (28–35°C).',
		'weather'     => '👕 Nên mặc: Áo thun nhanh khô, mũ rộng vành, giày cổ lửng bám đá & nhiều nước điện giải.',
		'img'         => $img_base . 'combo-ba-den.jpg',
		'fallback_id' => array( 35, 51, 44, 62, 66 ),
	),
	array(
		'slug'        => 'combo-bidoup-ta-nang',
		'badge'       => 'ĐỒI CỎ & RỪNG THÔNG • 2N1Đ',
		'fallback'    => 'Combo Trekking Bidoup – Tà Năng (2N1Đ)',
		'summary'     => 'Độ cao 1.100–2.287 m; ngày nắng gió, đêm se lạnh (14–18°C).',
		'weather'     => '👕 Nên mặc: Đồ thoáng nhẹ ban ngày + áo gió mỏng ban đêm, lều siêu nhẹ & bếp nấu.',
		'img'         => $img_base . 'combo-ta-nang.jpg',
		'fallback_id' => array( 50, 57, 44, 64, 61 ),
	),
	array(
		'slug'        => 'combo-ta-xua-lao-than',
		'badge'       => 'PHỔ BIẾN NHẤT • 2.860M',
		'fallback'    => 'Combo Săn Mây Tà Xùa & Lảo Thẩn (2.860 m • 2N1Đ)',
		'summary'     => 'Sống lưng gió mạnh, sương mù dày, đêm rét (6–12°C).',
		'weather'     => '🧥 Nên mặc: Áo khoác Gore-Tex chắn gió mưa, giày bám bùn, túi khô & định vị GPS.',
		'img'         => $img_base . 'combo-ta-xua.jpg',
		'fallback_id' => array( 37, 53, 69, 61, 67 ),
	),
	array(
		'slug'        => 'combo-trekking-fansipan-ta-xua',
		'badge'       => 'NÓC NHÀ ĐÔNG DƯƠNG • 3.143M',
		'fallback'    => 'Combo Chinh Phục Fansipan & Putaleng (3.143 m • 3N2Đ)',
		'summary'     => 'Trên 3.000 m, mưa phùn lạnh (0–8°C), đường dốc đá dài ngày.',
		'weather'     => '🧥 Nên mặc: Quy tắc 3 lớp (giữ nhiệt + nỉ + Gore-Tex), balo 65L, gậy Carbon & túi ngủ ấm.',
		'img'         => $img_base . 'combo-fansipan.jpg',
		'fallback_id' => array( 48, 35, 43, 69, 59 ),
	),
	array(
		'slug'        => 'combo-rock-climbing-vach-da',
		'badge'       => 'AN TOÀN UIAA & CE',
		'fallback'    => 'Combo Leo Vách Đá Hữu Lũng & Cát Bà (Kỹ Thuật)',
		'summary'     => 'Vách đá vôi tự nhiên cần thao tác dây, neo giữ & bảo hiểm trên cao.',
		'weather'     => '🧗 Trang bị bắt buộc: Đai an toàn, dây động, carabiner 24kN, GriGri+, mũ & găng vách.',
		'img'         => $img_base . 'combo-cat-ba.jpg',
		'fallback_id' => array( 19, 13, 29, 30, 21, 70 ),
	),
	array(
		'slug'        => 'combo-bach-moc-luong-tu',
		'badge'       => 'NÚI MUỐI • 3.046M',
		'fallback'    => 'Combo Chinh Phục Bạch Mộc Lương Tử (3.046 m • 3N2Đ)',
		'summary'     => 'Đỉnh Kỳ Quan San (Lai Châu – Lào Cai) nhiều gió, biển mây & đêm rét (2–10°C).',
		'weather'     => '🧥 Nên mặc: Áo giữ nhiệt + áo gió ấm, giày chống trượt, lều 2 người, túi ngủ ấm & bếp nấu.',
		'img'         => $img_base . 'combo-bach-moc.jpg',
		'fallback_id' => array( 50, 37, 57, 59, 64 ),
	),
	array(
		'slug'        => 'combo-pu-si-lung',
		'badge'       => 'CAO THỨ 2 VN • 3.083M',
		'fallback'    => 'Combo Thám Hiểm Pu Si Lung (3.083 m • Lai Châu • 4N3Đ)',
		'summary'     => 'Cung đường biên giới Tây Bắc hoang sơ, rừng trúc dài ngày, đêm rét sâu (0–8°C).',
		'weather'     => '🧥 Nên mặc: Áo giữ nhiệt Merino + áo lông vũ 800-Fill + Gore-Tex, balo 65L, giày cổ cao & định vị GPS.',
		'img'         => $img_base . 'combo-pu-si-lung.jpg',
		'fallback_id' => array( 48, 37, 69, 59, 67 ),
	),
	array(
		'slug'        => 'combo-pu-ta-leng',
		'badge'       => 'RỪNG ĐỖ QUYÊN • 3.049M',
		'fallback'    => 'Combo Chinh Phục Pu Ta Leng (3.049 m • Lai Châu • 3N2Đ)',
		'summary'     => 'Đỉnh cao thứ 3 Việt Nam, suối đá rêu phong, mưa ẩm & sương lạnh (3–10°C).',
		'weather'     => '🧥 Nên mặc: Áo khoác chống thấm Gore-Tex, giày chống nước bám đá, túi khô & gậy Carbon.',
		'img'         => $img_base . 'combo-pu-ta-leng.jpg',
		'fallback_id' => array( 35, 43, 69, 53, 59 ),
	),
	array(
		'slug'        => 'combo-ta-lien-son',
		'badge'       => 'RỪNG CỔ TÍCH • 2.996M',
		'fallback'    => 'Combo Trekking Tả Liên Sơn (2.996 m • Lai Châu • 2N1Đ)',
		'summary'     => 'Rừng nguyên sinh rêu phủ & lá phong đỏ, độ ẩm cao, đêm lạnh (5–12°C).',
		'weather'     => '🧥 Nên mặc: Áo giữ nhiệt thoáng ẩm, áo khoác chống mưa nhẹ, giày bám bùn & đèn pin đội đầu.',
		'img'         => $img_base . 'combo-ta-lien-son.jpg',
		'fallback_id' => array( 37, 69, 44, 61, 64 ),
	),
	array(
		'slug'        => 'combo-lung-cung',
		'badge'       => 'BIỂN MÂY YÊN BÁI • 2.913M',
		'fallback'    => 'Combo Săn Mây Lùng Cúng (2.913 m • Yên Bái • 2N1Đ)',
		'summary'     => 'Thung lũng táo mèo Mù Cang Chải, sống núi đón gió mạnh & biển mây rạng đông (6–14°C).',
		'weather'     => '🧥 Nên mặc: Áo giữ nhiệt + áo khoác chắn gió, quần trekking co giãn, gậy trekking & lều gọn.',
		'img'         => $img_base . 'combo-lung-cung.jpg',
		'fallback_id' => array( 35, 50, 44, 57, 61 ),
	),
	array(
		'slug'        => 'combo-nhiu-co-san',
		'badge'       => 'SỪNG TRÂU • 2.965M',
		'fallback'    => 'Combo Chinh Phục Nhìu Cồ San (2.965 m • Lào Cai • 2N1Đ)',
		'summary'     => 'Đỉnh đá Sừng Trâu Bát Xát, thác Ong Chúa, mùa đông có băng giá (0–9°C).',
		'weather'     => '🧥 Nên mặc: Quy tắc 3 lớp giữ nhiệt, giày trekking chống trượt, găng tay & túi ngủ ấm.',
		'img'         => $img_base . 'combo-nhiu-co-san.jpg',
		'fallback_id' => array( 37, 69, 59, 43, 62 ),
	),
	array(
		'slug'        => 'combo-ngoc-linh',
		'badge'       => 'NÓC NHÀ TÂY NGUYÊN • 2.598M',
		'fallback'    => 'Combo Thám Hiểm Ngọc Linh (2.598 m • Kon Tum • 3N2Đ)',
		'summary'     => 'Rừng rậm nhiệt đới ẩm ướt, đường dốc dài nhiều rễ cây & sương mù (10–18°C).',
		'weather'     => '🧥 Nên mặc: Đồ nhanh khô chống vắt, áo khoác chống mưa, túi khô balo & định vị GPS.',
		'img'         => $img_base . 'combo-ngoc-linh.jpg',
		'fallback_id' => array( 35, 53, 44, 67, 61 ),
	),
	array(
		'slug'        => 'combo-chu-yang-sin',
		'badge'       => 'NAM TÂY NGUYÊN • 2.442M',
		'fallback'    => 'Combo Trekking Chư Yang Sin (2.442 m • Đắk Lắk • 3N2Đ)',
		'summary'     => 'Rừng thông cổ thụ & suối thác đại ngàn, ngày nắng nhẹ, đêm lạnh (11–18°C).',
		'weather'     => '👕 Nên mặc: Áo thấm hút mồ hôi ban ngày, áo nỉ/gió ban đêm, lều 2 người & bếp nấu dã ngoại.',
		'img'         => $img_base . 'combo-chu-yang-sin.jpg',
		'fallback_id' => array( 50, 57, 59, 64, 44 ),
	),
	array(
		'slug'        => 'combo-langbiang',
		'badge'       => 'CAO NGUYÊN ĐÀ LẠT • 2.167M',
		'fallback'    => 'Combo Leo Đỉnh Langbiang (2.167 m • Lâm Đồng • 1 Ngày)',
		'summary'     => 'Đường mòn rừng thông Đà Lạt mát mẻ quanh năm, sương sớm se lạnh (15–22°C).',
		'weather'     => '👕 Nên mặc: Áo thun thể thao + áo gió mỏng, giày trekking cổ lửng, balo ngày & bình nước.',
		'img'         => $img_base . 'combo-langbiang.jpg',
		'fallback_id' => array( 35, 51, 44, 62, 66 ),
	),
	array(
		'slug'        => 'combo-chua-chan',
		'badge'       => 'ĐÔNG NAM BỘ • 837M',
		'fallback'    => 'Combo Leo Núi Chứa Chan – Gia Lào (837 m • Đồng Nai • 1 Ngày)',
		'summary'     => 'Cung đường cột điện nổi tiếng gần TP.HCM, nắng ấm & cắm trại săn bình minh (24–33°C).',
		'weather'     => '👕 Nên mặc: Áo nhanh khô thoáng mát, giày bám đá, đèn pin đội đầu & balo gọn nhẹ.',
		'img'         => $img_base . 'combo-chua-chan.jpg',
		'fallback_id' => array( 51, 44, 61, 62, 66 ),
	),
	array(
		'slug'        => 'combo-chu-nam',
		'badge'       => 'PHỐ NÚI GIA LAI • 1.472M',
		'fallback'    => 'Combo Săn Mây Đỉnh Chư Nâm (1.472 m • Gia Lai • 2N1Đ)',
		'summary'     => 'Đồi cỏ cao nguyên lộng gió, ngắm biển mây & hoàng hôn núi lửa Chư Đăng Ya (16–24°C).',
		'weather'     => '👕 Nên mặc: Quần áo thoáng khí, áo khoác chắn gió đêm, lều siêu nhẹ & bếp nấu gọn.',
		'img'         => $img_base . 'combo-chu-nam.jpg',
		'fallback_id' => array( 50, 57, 64, 44, 61 ),
	),
);
?>

<div id="primary" class="content-area">
	<main id="main" class="site-main" role="main">

		<!-- 1. HERO BANNER FULL-WIDTH (THEO MẪU DARK ALPINE) -->
		<section class="summit-hero-band" aria-label="Giới thiệu SummitPro">
			<div class="summit-hero-bg" style="background-image: url('<?php echo esc_url( $img_base . 'hero-mountain.jpg' ); ?>');"></div>
			<div class="summit-hero-scrim"></div>

			<div class="summit-hero-inner">
				<div class="summit-hero-content">
					<span class="summit-hero-tag">CHUẨN AN TOÀN UIAA &amp; CE EN</span>
					<h1>
						<span class="summit-hero-kicker">CHINH PHỤC MỌI ĐỈNH CAO CÙNG</span>
						<span class="summit-hero-brand">SUMMIT<span>PRO</span></span>
					</h1>
					<p>Hệ thống trang thiết bị leo núi, trekking, thám hiểm hàng đầu với chất lượng vượt trội từ Petzl, Black Diamond, Salomon, Scarpa, Osprey.</p>
					<div class="summit-hero-buttons">
						<a href="<?php echo esc_url( $shop_url ); ?>" class="summit-btn-primary">
							🚀 Khám Phá Dụng Cụ Leo Núi ➔
						</a>
						<a href="#featured-combos" class="summit-btn-secondary">
							📦 Combo Thám Hiểm 2026
						</a>
					</div>
				</div>

				<!-- THANH THỐNG KÊ KÍNH MỜ NỔI BẬT (ICON SVG TO RÕ ĐỒNG BỘ) -->
				<div class="summit-glass-stats" aria-label="Cam kết SummitPro">
					<div class="summit-glass-stat">
						<span class="summit-glass-icon" aria-hidden="true">
							<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
						</span>
						<div>
							<strong>100%</strong>
							<span>Kiểm định an toàn</span>
						</div>
					</div>
					<div class="summit-glass-stat">
						<span class="summit-glass-icon" aria-hidden="true">
							<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m8 3 4 8 5-5 5 15H2L8 3z"/></svg>
						</span>
						<div>
							<strong>33+</strong>
							<span>Mẫu thiết bị chuyên dụng</span>
						</div>
					</div>
					<div class="summit-glass-stat">
						<span class="summit-glass-icon" aria-hidden="true">
							<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="6"/><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/></svg>
						</span>
						<div>
							<strong>24 Tháng</strong>
							<span>Bảo hành chính hãng</span>
						</div>
					</div>
					<div class="summit-glass-stat">
						<span class="summit-glass-icon" aria-hidden="true">
							<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 18v-6a9 9 0 0 1 18 0v6"/><path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z"/></svg>
						</span>
						<div>
							<strong>24/7</strong>
							<span>Tư vấn kỹ thuật</span>
						</div>
					</div>
				</div>
			</div>
		</section>

		<!-- 2. DANH MỤC NỔI BẬT (DARK BAND + 5 THẺ CHÍNH + MỞ RỘNG 9 DANH MỤC) -->
		<section class="summit-cat-band" aria-label="Danh mục trang bị">
			<div class="summit-cat-band-inner">
				<div class="summit-cat-band-head">
					<div>
						<span class="summit-cat-kicker">— DANH MỤC NỔI BẬT</span>
						<h2>TRANG BỊ CHUYÊN NGHIỆP CHO MỌI HÀNH TRÌNH</h2>
					</div>
					<button type="button" class="summit-cat-all-btn" id="summit-toggle-all-cats" aria-expanded="false">
						Xem tất cả 9 danh mục ➔
					</button>
				</div>

				<div class="summit-cat-showcase-grid" id="summit-cat-showcase-grid">
					<?php
					foreach ( $summit_categories as $idx => $cat ) :
						$term     = get_term_by( 'slug', $cat['slug'], 'product_cat' );
						$cat_link = ( $term && ! is_wp_error( $term ) ) ? get_term_link( $term ) : $shop_url;
						if ( is_wp_error( $cat_link ) ) {
							$cat_link = $shop_url;
						}
						$is_extra = $idx >= 5;
						?>
						<a href="<?php echo esc_url( $cat_link ); ?>" class="summit-showcase-card <?php echo $is_extra ? 'summit-showcase-extra' : ''; ?>" <?php echo $is_extra ? 'hidden' : ''; ?>>
							<img src="<?php echo esc_url( $cat['img'] ); ?>" alt="<?php echo esc_attr( $cat['title'] ); ?>" loading="lazy" decoding="async">
							<div class="summit-showcase-overlay"></div>
							<div class="summit-showcase-meta">
								<div>
									<h3><?php echo esc_html( $cat['title'] ); ?></h3>
									<span><?php echo esc_html( $cat['sub'] ); ?></span>
								</div>
							</div>
						</a>
					<?php endforeach; ?>
				</div>
			</div>
		</section>

		<script>
		(function() {
			var btn = document.getElementById('summit-toggle-all-cats');
			if (!btn) return;
			btn.addEventListener('click', function() {
				var extras = document.querySelectorAll('.summit-showcase-extra');
				var expanded = btn.getAttribute('aria-expanded') === 'true';
				extras.forEach(function(el) { el.hidden = expanded; });
				btn.setAttribute('aria-expanded', expanded ? 'false' : 'true');
				btn.textContent = expanded ? 'Xem tất cả 9 danh mục ➔' : 'Thu gọn danh mục ▴';
			});
		})();
		</script>

		<!-- 3. COMBO GỢI Ý SẴN THEO CÁC ĐỈNH NÚI VIỆT NAM (HIỂN THỊ ĐỦ 6 COMBO + XEM 3D) -->
		<section id="featured-combos" class="summit-combos-section">
			<div class="summit-section-header summit-section-header--compact">
				<span class="summit-section-badge">COMBO GỢI Ý SẴN THEO ĐỈNH NÚI VIỆT NAM</span>
				<h2>CHỌN NHANH BỘ TRANG BỊ PHÙ HỢP ĐỘ CAO &amp; THỜI TIẾT</h2>
				<p>Mỗi combo đính kèm gợi ý trang phục &amp; thiết bị theo độ cao, thời tiết thực tế của từng ngọn núi — mở danh sách xem chi tiết hoặc Chọn Mua Combo</p>
			</div>

			<div class="summit-combos-grid" id="summit-combos-grid">
				<?php
				$total_combos = count( $summit_combos );
				foreach ( $summit_combos as $combo_idx => $combo_cfg ) :
					$is_extra   = ( $combo_idx >= 3 );
					$combo_post = get_page_by_path( $combo_cfg['slug'], OBJECT, 'product' );
					$combo_prod = ( $combo_post && function_exists( 'wc_get_product' ) ) ? wc_get_product( $combo_post->ID ) : null;
					$combo_id   = $combo_prod ? $combo_prod->get_id() : 0;
					$combo_url  = $combo_prod ? $combo_prod->get_permalink() : $shop_url;
					$combo_name = $combo_prod ? $combo_prod->get_name() : $combo_cfg['fallback'];
					$thumb_url  = $combo_cfg['img'];
					$child_ids  = ( $combo_prod && method_exists( $combo_prod, 'get_children' ) && ! empty( $combo_prod->get_children() ) )
						? $combo_prod->get_children()
						: $combo_cfg['fallback_id'];

					$child_items = array();
					$total_price = 0;
					if ( function_exists( 'wc_get_product' ) ) {
						foreach ( $child_ids as $cid ) {
							$cp = wc_get_product( $cid );
							if ( $cp && 'publish' === $cp->get_status() ) {
								$child_items[] = $cp;
								$total_price  += (float) $cp->get_price();
							}
						}
					}
					?>
					<article class="summit-combo-card<?php echo $is_extra ? ' is-extra-combo' : ''; ?>">
						<a href="<?php echo esc_url( $combo_url ); ?>" class="summit-combo-img">
							<img src="<?php echo esc_url( $thumb_url ); ?>" alt="<?php echo esc_attr( $combo_name ); ?>" loading="lazy" decoding="async">
							<span class="summit-combo-badge"><?php echo esc_html( $combo_cfg['badge'] ); ?></span>
						</a>

						<div class="summit-combo-body">
							<h3>
								<a href="<?php echo esc_url( $combo_url ); ?>"><?php echo esc_html( $combo_name ); ?></a>
							</h3>
							<p class="summit-combo-summary"><?php echo esc_html( $combo_cfg['summary'] ); ?></p>
							<p class="summit-combo-weather"><?php echo esc_html( $combo_cfg['weather'] ); ?></p>

							<details class="summit-combo-drawer" data-combo-name="<?php echo esc_attr( $combo_name ); ?>">
								<summary class="summit-combo-drawer-toggle">
									<span>📋 Xem danh sách <?php echo esc_html( count( $child_items ) ); ?> thiết bị trong Combo</span>
									<span class="summit-drawer-arrow" aria-hidden="true">▾</span>
								</summary>
								<ul class="summit-combo-item-list">
									<?php foreach ( $child_items as $item ) : ?>
										<li>
											<div class="summit-combo-item-info">
												<a href="<?php echo esc_url( $item->get_permalink() ); ?>" class="summit-combo-item-title">
													✓ <?php echo esc_html( $item->get_name() ); ?>
												</a>
												<span class="summit-combo-item-price">
													<?php echo wp_kses_post( wc_price( $item->get_price() ) ); ?>
												</span>
											</div>
											<div class="summit-combo-item-actions">
												<a href="<?php echo esc_url( $item->add_to_cart_url() ); ?>" class="summit-combo-quick-add" aria-label="Thêm <?php echo esc_attr( $item->get_name() ); ?> vào giỏ">
													+ Giỏ
												</a>
											</div>
										</li>
									<?php endforeach; ?>
								</ul>
							</details>

							<div class="summit-combo-footer">
								<div class="summit-combo-price-wrap">
									<span class="summit-combo-price-label">Giá trọn bộ:</span>
									<span class="summit-combo-price">
										<?php echo $has_wc && $total_price > 0 ? wp_kses_post( wc_price( $total_price ) ) : 'Liên hệ'; ?>
									</span>
								</div>
								<a
									href="<?php echo esc_url( $combo_id ? $combo_url : ( function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : $shop_url ) ); ?>"
									class="summit-btn-primary summit-btn-sm summit-combo-buy-btn"
									data-combo-id="<?php echo esc_attr( $combo_id ); ?>"
									data-item-ids="<?php echo esc_attr( implode( ',', array_map( function( $item ) { return $item->get_id(); }, $child_items ) ) ); ?>"
									data-combo-slug="<?php echo esc_attr( $combo_cfg['slug'] ); ?>"
									data-combo-name="<?php echo esc_attr( $combo_name ); ?>"
									data-combo-value="<?php echo esc_attr( $total_price ); ?>"
								>
									Chọn Mua Combo ➔
								</a>
							</div>
						</div>
					</article>
				<?php endforeach; ?>
			</div>

			<?php if ( $total_combos > 3 ) : ?>
				<div class="summit-combos-toggle-wrap">
					<button type="button" class="summit-combos-toggle-btn" id="summit-combos-toggle-btn" aria-expanded="false" aria-controls="summit-combos-grid">
						<span id="summit-combos-toggle-label">Xem thêm <?php echo esc_html( $total_combos - 3 ); ?> combo đỉnh núi khác</span>
						<svg class="summit-combos-toggle-arrow" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
							<polyline points="6 9 12 15 18 9"></polyline>
						</svg>
					</button>
				</div>
				<style>
					.summit-combos-grid:not(.is-expanded) .summit-combo-card.is-extra-combo {
						display: none !important;
					}
					.summit-combos-toggle-wrap {
						display: flex;
						justify-content: center;
						margin-top: 22px;
					}
					.summit-combos-toggle-btn {
						display: inline-flex;
						align-items: center;
						gap: 8px;
						padding: 10px 22px;
						border-radius: 999px;
						border: 1px solid rgba(255, 107, 26, 0.55);
						background: rgba(15, 32, 48, 0.85);
						color: #f8fafc;
						font-size: 13.5px;
						font-weight: 700;
						cursor: pointer;
						transition: all 0.2s ease;
						box-shadow: 0 6px 18px rgba(0, 0, 0, 0.22);
					}
					.summit-combos-toggle-btn:hover {
						background: #ff6b1a;
						border-color: #ff6b1a;
						color: #ffffff;
						transform: translateY(-1px);
					}
					.summit-combos-toggle-arrow {
						transition: transform 0.22s ease;
						flex-shrink: 0;
					}
					.summit-combos-toggle-btn[aria-expanded="true"] .summit-combos-toggle-arrow {
						transform: rotate(180deg);
					}
					html[data-summit-theme="light"] .summit-combos-toggle-btn {
						background: #ffffff;
						color: #0f172a;
						border-color: #cbd5e1;
						box-shadow: 0 6px 16px rgba(15, 23, 42, 0.08);
					}
					html[data-summit-theme="light"] .summit-combos-toggle-btn:hover {
						background: #ff6b1a;
						border-color: #ff6b1a;
						color: #ffffff;
					}
				</style>
				<script>
				document.addEventListener('DOMContentLoaded', function () {
					var grid = document.getElementById('summit-combos-grid');
					var btn = document.getElementById('summit-combos-toggle-btn');
					var lbl = document.getElementById('summit-combos-toggle-label');
					if (!grid || !btn || !lbl) return;
					var moreText = lbl.textContent;
					btn.addEventListener('click', function () {
						var expanded = grid.classList.toggle('is-expanded');
						btn.setAttribute('aria-expanded', expanded ? 'true' : 'false');
						lbl.textContent = expanded ? 'Thu gọn danh sách combo' : moreText;
						if (!expanded) {
							var sec = document.getElementById('featured-combos');
							if (sec && sec.scrollIntoView) {
								sec.scrollIntoView({ behavior: 'smooth', block: 'start' });
							}
						}
					});
				});
				</script>
			<?php endif; ?>
		</section>

		<!-- 4. SẢN PHẨM NỔI BẬT -->
		<section class="summit-products-section">
			<div class="summit-section-header">
				<span class="summit-section-badge">TOP ĐỀ XUẤT</span>
				<h2>TRANG BỊ LEO NÚI ĐƯỢC ƯA CHUỘNG NHẤT</h2>
				<p>Những dụng cụ bảo hộ và trekking nổi bật tại SummitPro</p>
			</div>
			<?php echo do_shortcode( '[products limit="8" columns="4" visibility="featured"]' ); ?>
		</section>

		<!-- 5. SẢN PHẨM ĐANG KHUYẾN MÃI -->
		<section class="summit-products-section">
			<div class="summit-section-header">
				<span class="summit-section-badge">ƯU ĐÃI ĐẶC BIỆT</span>
				<h2>THIẾT BỊ ĐANG KHUYẾN MÃI TUẦN NÀY</h2>
				<p>Sử dụng mã giảm giá <strong>SUMMIT10</strong> hoặc <strong>SUMMIT100K</strong> tại giỏ hàng để nhận thêm ưu đãi</p>
			</div>
			<?php echo do_shortcode( '[products limit="8" columns="4" on_sale="true"]' ); ?>
		</section>

		<!-- 6. CẨM NANG & KIẾN THỨC -->
		<section aria-label="Cẩm nang leo núi">
			<div class="summit-section-header">
				<span class="summit-section-badge">CẨM NANG &amp; KIẾN THỨC</span>
				<h2>HƯỚNG DẪN KỸ THUẬT &amp; CHỌN DỤNG CỤ LEO NÚI</h2>
				<p>Kiến thức chọn trang bị, kiểm tra an toàn UIAA &amp; CE và kinh nghiệm trekking</p>
			</div>

			<?php
			$guides_query = new WP_Query(
				array(
					'post_type'           => 'post',
					'post_status'         => 'publish',
					'posts_per_page'      => 3,
					'ignore_sticky_posts' => true,
				)
			);
			$fallback_img = $img_base . 'cat-rope-harness.jpg';
			?>

			<div class="summit-guides-grid">
				<?php if ( $guides_query->have_posts() ) : ?>
					<?php
					while ( $guides_query->have_posts() ) :
						$guides_query->the_post();
						$categories = get_the_category();
						$cat_name   = ! empty( $categories ) ? $categories[0]->name : 'Cẩm Nang Leo Núi';
						?>
						<article class="summit-guide-card">
							<a href="<?php the_permalink(); ?>" class="summit-guide-img">
								<?php if ( has_post_thumbnail() ) : ?>
									<?php the_post_thumbnail( 'medium_large', array( 'loading' => 'lazy', 'decoding' => 'async', 'alt' => get_the_title() ) ); ?>
								<?php else : ?>
									<img src="<?php echo esc_url( $fallback_img ); ?>" alt="<?php the_title_attribute(); ?>" loading="lazy" decoding="async">
								<?php endif; ?>
							</a>
							<div class="summit-guide-content">
								<span class="summit-guide-date">
									📅 <?php echo esc_html( get_the_date( 'd/m/Y' ) ); ?> • <?php echo esc_html( $cat_name ); ?>
								</span>
								<h3 class="summit-guide-title">
									<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
								</h3>
								<p class="summit-guide-desc">
									<?php echo esc_html( wp_trim_words( get_the_excerpt(), 22, '...' ) ); ?>
								</p>
								<a href="<?php the_permalink(); ?>" class="summit-guide-link">Đọc bài viết ➔</a>
							</div>
						</article>
					<?php endwhile; ?>
					<?php wp_reset_postdata(); ?>
				<?php endif; ?>
			</div>
		</section>

	</main><!-- #main -->
</div><!-- #primary -->

<?php
get_footer();
