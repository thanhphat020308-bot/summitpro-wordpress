<?php
/**
 * Template trang chủ riêng cho cửa hàng thiết bị leo núi SummitPro.
 *
 * Template Name: Homepage
 *
 * Lưu ý kỹ thuật:
 * - Đường dẫn 9 danh mục lấy động qua get_term_link() (không hardcode URL tránh lỗi 404).
 * - Mỗi danh mục có thể bấm trực tiếp để vào trang danh mục WooCommerce (có danh mục con + sản phẩm)
 *   HOẶC bấm mở danh sách nhóm con & sản phẩm ngay trên trang chủ.
 * - 3 Gói Combo liên kết trực tiếp với 3 sản phẩm dạng Nhóm (WC_Product_Grouped) thật trong WooCommerce
 *   và có danh sách xổ xuống 5 thiết bị thật (kèm giá & link mua từng món).
 *
 * @package Storefront_Mountain_Pro
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$shop_url    = function_exists( 'summit_get_shop_url' ) ? summit_get_shop_url() : home_url( '/cua-hang/' );
$img_base    = trailingslashit( get_stylesheet_directory_uri() ) . 'assets/images/';
$has_wc      = function_exists( 'wc_get_products' ) && function_exists( 'wc_price' );

// Danh sách 9 danh mục chính (khớp 100% slug product_cat thật trong WooCommerce + ảnh dụng cụ cục bộ).
$summit_categories = array(
	array(
		'slug'  => 'day-leo-nui-dai-an-toan',
		'title' => 'Dây Leo Núi & Đai An Toàn',
		'desc'  => 'Dây động, dây tĩnh, đai toàn thân',
		'img'   => $img_base . 'cat-rope-harness.jpg',
	),
	array(
		'slug'  => 'moc-khoa-carabiner-thiet-bi-ham',
		'title' => 'Móc Carabiner & Thiết Bị Hãm',
		'desc'  => 'Carabiner chịu lực, GriGri+, Reverso',
		'img'   => $img_base . 'cat-carabiner-belay.jpg',
	),
	array(
		'slug'  => 'mu-bao-hiem-kinh-bao-ho',
		'title' => 'Mũ Bảo Hiểm & Kính Băng Tuyết',
		'desc'  => 'Vỏ cứng chống rơi đá, kính chống UV400',
		'img'   => $img_base . 'cat-helmet-goggles.jpg',
	),
	array(
		'slug'  => 'giay-leo-nui-giay-dinh-bang-tuyet',
		'title' => 'Giày Leo Núi & Giày Đinh',
		'desc'  => 'Giày Gore-Tex, đế Vibram, Crampons 12 răng',
		'img'   => $img_base . 'cat-boots-crampons.jpg',
	),
	array(
		'slug'  => 'riu-bang-gay-leo-nui',
		'title' => 'Rìu Băng & Gậy Trekking Carbon',
		'desc'  => 'Gậy Z-pole siêu nhẹ, rìu leo băng',
		'img'   => $img_base . 'cat-iceaxe-poles.jpg',
	),
	array(
		'slug'  => 'balo-trekking-tui-chong-nuoc',
		'title' => 'Balo Trợ Lực & Túi Chống Nước',
		'desc'  => 'Balo Osprey 50L-65L, túi khô chống nước',
		'img'   => $img_base . 'cat-backpack-drybag.jpg',
	),
	array(
		'slug'  => 'leu-trai-tui-ngu-da-ngoai',
		'title' => 'Lều Chịu Bão & Túi Ngủ Âm Độ',
		'desc'  => 'Lều 3-4 mùa, túi ngủ lông vũ giữ nhiệt',
		'img'   => $img_base . 'cat-tent-sleepingbag.jpg',
	),
	array(
		'slug'  => 'dung-cu-sinh-ton-chieu-sang-y-te',
		'title' => 'Dụng Cụ Sinh Tồn, Y Tế & GPS',
		'desc'  => 'Đèn đội đầu, lọc nước Sawyer, GPS SOS',
		'img'   => $img_base . 'cat-survival-gps.jpg',
	),
	array(
		'slug'  => 'trang-phuc-leo-nui-phu-kien',
		'title' => 'Trang Phục Leo Núi & Phụ Kiện',
		'desc'  => 'Áo khoác Gore-Tex, găng tay leo vách',
		'img'   => $img_base . 'cat-apparel-gloves.jpg',
	),
);

// Cấu hình 3 Gói Combo liên kết tới 3 sản phẩm Grouped Product thật trong WooCommerce.
$summit_combos = array(
	array(
		'slug'        => 'combo-trekking-fansipan-ta-xua',
		'badge'       => 'Bán chạy nhất',
		'fallback'    => 'Combo Trekking Fansipan & Tà Xùa (3N2Đ)',
		'summary'     => 'Trọn bộ 5 thiết bị trekking đường dài (Balo 65L, Giày Gore-Tex, Gậy Carbon, Đèn pin, Sơ cứu).',
		'img'         => $img_base . 'cat-backpack-drybag.jpg',
		'fallback_id' => array( 48, 35, 43, 61, 66 ),
	),
	array(
		'slug'        => 'combo-rock-climbing-vach-da',
		'badge'       => 'Chuẩn UIAA & CE',
		'fallback'    => 'Combo Rock Climbing Vách Đá Tự Nhiên',
		'summary'     => 'Bộ 5 trang bị bảo hộ leo vách đá đạt tiêu chuẩn quốc tế.',
		'img'         => $img_base . 'cat-rope-harness.jpg',
		'fallback_id' => array( 13, 19, 21, 29, 30 ),
	),
	array(
		'slug'        => 'combo-leo-nui-tuyet-cao-do',
		'badge'       => 'Đỉnh Băng Tuyết',
		'fallback'    => 'Combo Leo Núi Tuyết & Thám Hiểm Cao Độ',
		'summary'     => 'Bộ 5 trang bị chuyên dụng cho địa hình băng tuyết & gió bão.',
		'img'         => $img_base . 'cat-boots-crampons.jpg',
		'fallback_id' => array( 46, 41, 25, 55, 59 ),
	),
);
?>

<div id="primary" class="content-area">
	<main id="main" class="site-main" role="main">

		<!-- 1. HERO BANNER -->
		<section class="summit-hero" aria-label="Giới thiệu SummitPro">
			<div class="summit-hero-content">
				<span class="summit-hero-tag">Chuẩn An Toàn UIAA &amp; CE EN</span>
				<h1>CHINH PHỤC MỌI ĐỈNH CAO CÙNG <span>SUMMITPRO</span></h1>
				<p>Hệ thống trang thiết bị leo núi, trekking, thám hiểm hang động và cứu hộ chuyên nghiệp từ các thương hiệu uy tín: Petzl, Black Diamond, Salomon, Scarpa, Osprey.</p>
				<div class="summit-hero-buttons">
					<a href="<?php echo esc_url( $shop_url ); ?>" class="summit-btn-primary">
						Khám Phá Dụng Cụ Leo Núi ➔
					</a>
					<a href="#featured-combos" class="summit-btn-secondary">
						Combo Thám Hiểm 2026
					</a>
				</div>
				<div class="summit-hero-stats">
					<div class="summit-stat-item">
						<h4>100%</h4>
						<span>Kiểm định an toàn</span>
					</div>
					<div class="summit-stat-item">
						<h4>33+</h4>
						<span>Mẫu thiết bị chuyên dụng</span>
					</div>
					<div class="summit-stat-item">
						<h4>24 Tháng</h4>
						<span>Bảo hành chính hãng</span>
					</div>
					<div class="summit-stat-item">
						<h4>24/7</h4>
						<span>Tư vấn kỹ thuật</span>
					</div>
				</div>
			</div>
		</section>

		<!-- 2. FEATURES BAR / CAM KẾT GIÁ TRỊ -->
		<section class="summit-features-bar" aria-label="Cam kết dịch vụ">
			<div class="summit-feature-card">
				<div class="summit-feature-icon" aria-hidden="true">🛡️</div>
				<div class="summit-feature-text">
					<h3>Chuẩn An Toàn UIAA &amp; CE</h3>
					<p>Trang bị chịu tải và bảo hộ đạt tiêu chuẩn kiểm định quốc tế tương ứng.</p>
				</div>
			</div>
			<div class="summit-feature-card">
				<div class="summit-feature-icon" aria-hidden="true">⭐</div>
				<div class="summit-feature-text">
					<h3>Bảo Hành 24 Tháng</h3>
					<p>Cam kết bảo hành 24 tháng và hỗ trợ kiểm tra mài mòn định kỳ.</p>
				</div>
			</div>
			<div class="summit-feature-card">
				<div class="summit-feature-icon" aria-hidden="true">🚀</div>
				<div class="summit-feature-text">
					<h3>Giao Hàng Toàn Quốc</h3>
					<p>Miễn phí vận chuyển cho đơn từ 1.000.000₫, hỗ trợ thanh toán COD &amp; chuyển khoản.</p>
				</div>
			</div>
			<div class="summit-feature-card">
				<div class="summit-feature-icon" aria-hidden="true">🧗</div>
				<div class="summit-feature-text">
					<h3>Tư Vấn Kỹ Thuật</h3>
					<p>Hỗ trợ chọn size giày, đai an toàn và cấu hình dụng cụ phù hợp cung đường.</p>
				</div>
			</div>
		</section>

		<!-- 3. LƯỚI 9 DANH MỤC SẢN PHẨM (3x3) KÈM DANH MỤC CON & SẢN PHẨM BÊN TRONG -->
		<div class="summit-section-header">
			<span class="summit-section-badge">DANH MỤC TRANG BỊ</span>
			<h2>HỆ THỐNG DỤNG CỤ LEO NÚI CHUYÊN NGHIỆP</h2>
			<p>Bấm vào từng danh mục để mở trang sản phẩm, hoặc mở nhanh các nhóm thiết bị con ngay bên dưới</p>
		</div>

		<div class="summit-categories-grid">
			<?php
			foreach ( $summit_categories as $cat ) :
				$term     = get_term_by( 'slug', $cat['slug'], 'product_cat' );
				$cat_link = ( $term && ! is_wp_error( $term ) ) ? get_term_link( $term ) : $shop_url;
				if ( is_wp_error( $cat_link ) ) {
					$cat_link = $shop_url;
				}
				$cat_count = ( $term && ! is_wp_error( $term ) ) ? (int) $term->count : 0;

				// Lấy các danh mục con (Subcategories) bên trong danh mục cha này.
				$subcats = ( $term && ! is_wp_error( $term ) ) ? get_terms(
					array(
						'taxonomy'   => 'product_cat',
						'parent'     => $term->term_id,
						'hide_empty' => false,
					)
				) : array();

				// Lấy danh sách sản phẩm thật thuộc danh mục này.
				$cat_products = $has_wc ? wc_get_products(
					array(
						'status'   => 'publish',
						'limit'    => 6,
						'category' => array( $cat['slug'] ),
					)
				) : array();
				?>
				<div class="summit-cat-box">
					<a href="<?php echo esc_url( $cat_link ); ?>" class="summit-cat-card">
						<img
							class="summit-cat-bg"
							src="<?php echo esc_url( $cat['img'] ); ?>"
							alt="<?php echo esc_attr( $cat['title'] ); ?>"
							loading="lazy"
							decoding="async"
						>
						<div class="summit-cat-overlay"></div>
						<div class="summit-cat-content">
							<?php if ( $cat_count > 0 ) : ?>
								<span class="summit-cat-pill"><?php echo esc_html( $cat_count ); ?> sản phẩm</span>
							<?php endif; ?>
							<h3 class="summit-cat-title"><?php echo esc_html( $cat['title'] ); ?></h3>
							<span class="summit-cat-count"><?php echo esc_html( $cat['desc'] ); ?></span>
						</div>
					</a>

					<details class="summit-cat-drawer">
						<summary class="summit-cat-drawer-toggle">
							<span>Xem danh mục nhỏ &amp; thiết bị bên trong (<?php echo esc_html( count( $cat_products ) ); ?>)</span>
							<span class="summit-drawer-arrow" aria-hidden="true">▾</span>
						</summary>
						<div class="summit-cat-drawer-body">
							<?php if ( ! empty( $subcats ) && ! is_wp_error( $subcats ) ) : ?>
								<div class="summit-subcat-chips">
									<?php foreach ( $subcats as $sub ) : ?>
										<?php $sub_url = get_term_link( $sub ); ?>
										<?php if ( ! is_wp_error( $sub_url ) ) : ?>
											<a href="<?php echo esc_url( $sub_url ); ?>" class="summit-subcat-chip">
												<?php echo esc_html( $sub->name ); ?> (<?php echo esc_html( $sub->count ); ?>)
											</a>
										<?php endif; ?>
									<?php endforeach; ?>
								</div>
							<?php endif; ?>

							<?php if ( ! empty( $cat_products ) ) : ?>
								<ul class="summit-cat-prod-list">
									<?php foreach ( $cat_products as $p ) : ?>
										<li>
											<a href="<?php echo esc_url( $p->get_permalink() ); ?>" class="summit-cat-prod-name">
												<?php echo esc_html( $p->get_name() ); ?>
											</a>
											<span class="summit-cat-prod-price">
												<?php echo wp_kses_post( wc_price( $p->get_price() ) ); ?>
											</span>
										</li>
									<?php endforeach; ?>
								</ul>
							<?php endif; ?>

							<a href="<?php echo esc_url( $cat_link ); ?>" class="summit-cat-view-all">
								Mở toàn bộ danh mục <?php echo esc_html( $cat['title'] ); ?> ➔
							</a>
						</div>
					</details>
				</div>
			<?php endforeach; ?>
		</div>

		<!-- 4. SẢN PHẨM NỔI BẬT -->
		<section class="summit-products-section">
			<div class="summit-section-header">
				<span class="summit-section-badge">TOP ĐỀ XUẤT</span>
				<h2>TRANG BỊ LEO NÚI ĐƯỢC ƯA CHUỘNG NHẤT</h2>
				<p>Những dụng cụ bảo hộ và trekking nổi bật tại SummitPro</p>
			</div>
			<?php echo do_shortcode( '[products limit="8" columns="4" visibility="featured"]' ); ?>
		</section>

		<!-- 5. GÓI COMBO THÁM HIỂM (CÓ DANH SÁCH SẢN PHẨM XỔ XUỐNG & TRANG COMBO THẬT) -->
		<section id="featured-combos" class="summit-combos-section">
			<div class="summit-section-header summit-section-header--compact">
				<span class="summit-section-badge">GỢI Ý COMBO TIẾT KIỆM</span>
				<h2>GÓI COMBO TRANG BỊ CHO TỪNG HÀNH TRÌNH</h2>
				<p>Bấm mở danh sách bên dưới từng combo để xem chi tiết thiết bị, hoặc bấm "Chọn Mua Combo" để đặt trọn bộ</p>
			</div>

			<div class="summit-combos-grid">
				<?php
				foreach ( $summit_combos as $combo_cfg ) :
					$combo_post = get_page_by_path( $combo_cfg['slug'], OBJECT, 'product' );
					$combo_prod = ( $combo_post && function_exists( 'wc_get_product' ) ) ? wc_get_product( $combo_post->ID ) : null;
					$combo_url  = $combo_prod ? $combo_prod->get_permalink() : $shop_url;
					$combo_name = $combo_prod ? $combo_prod->get_name() : $combo_cfg['fallback'];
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
					<article class="summit-combo-card">
						<a href="<?php echo esc_url( $combo_url ); ?>" class="summit-combo-img">
							<img src="<?php echo esc_url( $combo_cfg['img'] ); ?>" alt="<?php echo esc_attr( $combo_name ); ?>" loading="lazy" decoding="async">
							<span class="summit-combo-badge"><?php echo esc_html( $combo_cfg['badge'] ); ?></span>
						</a>

						<div class="summit-combo-body">
							<h3>
								<a href="<?php echo esc_url( $combo_url ); ?>"><?php echo esc_html( $combo_name ); ?></a>
							</h3>
							<p class="summit-combo-summary"><?php echo esc_html( $combo_cfg['summary'] ); ?></p>

							<details class="summit-combo-drawer">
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
											<a href="<?php echo esc_url( $item->add_to_cart_url() ); ?>" class="summit-combo-quick-add" aria-label="Thêm <?php echo esc_attr( $item->get_name() ); ?> vào giỏ">
												+ Giỏ
											</a>
										</li>
									<?php endforeach; ?>
								</ul>
							</details>

							<div class="summit-combo-footer">
								<div class="summit-combo-price-wrap">
									<span class="summit-combo-price-label">Tổng giá trọn bộ:</span>
									<span class="summit-combo-price">
										<?php echo $has_wc && $total_price > 0 ? wp_kses_post( wc_price( $total_price ) ) : 'Liên hệ'; ?>
									</span>
								</div>
								<a href="<?php echo esc_url( $combo_url ); ?>" class="summit-btn-primary summit-btn-sm">
									Chọn Mua Combo ➔
								</a>
							</div>
						</div>
					</article>
				<?php endforeach; ?>
			</div>
		</section>

		<!-- 6. SẢN PHẨM ĐANG KHUYẾN MÃI -->
		<section class="summit-products-section">
			<div class="summit-section-header">
				<span class="summit-section-badge">ƯU ĐÃI ĐẶC BIỆT</span>
				<h2>THIẾT BỊ ĐANG KHUYẾN MÃI TUẦN NÀY</h2>
				<p>Sử dụng mã giảm giá <strong>SUMMIT10</strong> hoặc <strong>SUMMIT100K</strong> tại giỏ hàng để nhận thêm ưu đãi</p>
			</div>
			<?php echo do_shortcode( '[products limit="8" columns="4" on_sale="true"]' ); ?>
		</section>

		<!-- 7. ĐỐI TÁC THƯƠNG HIỆU -->
		<section class="summit-brands-strip" aria-label="Thương hiệu nổi bật">
			<div class="summit-brands-inner">
				<p class="summit-brands-label">THƯƠNG HIỆU LEO NÚI QUỐC TẾ TẠI SUMMITPRO</p>
				<div class="summit-brands-grid">
					<span class="summit-brand-petzl">PETZL</span>
					<span class="summit-brand-bd">BLACK DIAMOND</span>
					<span class="summit-brand-salomon">SALOMON</span>
					<span class="summit-brand-scarpa">SCARPA</span>
					<span class="summit-brand-osprey">OSPREY</span>
					<span class="summit-brand-beal">BEAL</span>
					<span class="summit-brand-grivel">GRIVEL</span>
					<span class="summit-brand-tnf">THE NORTH FACE</span>
				</div>
			</div>
		</section>

		<!-- 8. CẨM NANG & KIẾN THỨC (TRUY VẤN ĐỘNG TỪ BÀI VIẾT WORDPRESS) -->
		<section aria-label="Cẩm nang leo núi">
			<div class="summit-section-header">
				<span class="summit-section-badge">CẨM NANG &amp; KIẾN THỨC</span>
				<h2>HƯỚNG DẪN KỸ THUẬT &amp; CHỌN DỤNG CỤ LEO NÚI</h2>
				<p>Các bài viết hướng dẫn chọn trang bị, kiểm tra an toàn và kinh nghiệm trekking mới nhất</p>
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
									<?php
									the_post_thumbnail(
										'medium_large',
										array(
											'loading'  => 'lazy',
											'decoding' => 'async',
											'alt'      => get_the_title(),
										)
									);
									?>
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
									<?php echo esc_html( wp_trim_words( get_the_excerpt(), 24, '...' ) ); ?>
								</p>
								<a href="<?php the_permalink(); ?>" class="summit-guide-link">Đọc bài viết ➔</a>
							</div>
						</article>
					<?php endwhile; ?>
					<?php wp_reset_postdata(); ?>
				<?php else : ?>
					<p>Chưa có bài viết nào được xuất bản.</p>
				<?php endif; ?>
			</div>

			<?php
			$posts_page_id = (int) get_option( 'page_for_posts' );
			if ( $posts_page_id ) {
				$blog_url = get_permalink( $posts_page_id );
			} else {
				$top_cats = get_categories(
					array(
						'orderby' => 'count',
						'order'   => 'DESC',
						'number'  => 1,
					)
				);
				$blog_url = ! empty( $top_cats ) ? get_category_link( $top_cats[0]->term_id ) : home_url( '/' );
			}
			?>
			<div class="summit-guides-more">
				<a href="<?php echo esc_url( $blog_url ); ?>" class="summit-btn-primary summit-btn-sm">
					Xem thêm bài viết cẩm nang ➔
				</a>
			</div>
		</section>

		<!-- 9. ĐÁNH GIÁ CỘNG ĐỒNG -->
		<section class="summit-testimonials-section" aria-label="Đánh giá khách hàng">
			<div class="summit-testimonials-inner">
				<div class="summit-section-header summit-section-header--compact">
					<span class="summit-section-badge">ĐÁNH GIÁ MẪU</span>
					<h2>CỘNG ĐỒNG CLIMBER &amp; TREKKER NÓI VỀ SUMMITPRO</h2>
					<p>Phản hồi trải nghiệm sử dụng thiết bị bảo hộ và trekking (nội dung minh họa cho đồ án)</p>
				</div>
				<div class="summit-testimonials-grid">
					<div class="summit-testimonial-card">
						<div class="summit-testimonial-stars" aria-label="5 trên 5 sao">★★★★★</div>
						<p class="summit-testimonial-quote">"Bộ đai an toàn và dây động mua tại SummitPro cho cảm giác chắc chắn, đóng gói kèm đầy đủ tem hướng dẫn kiểm tra trước khi leo."</p>
						<div class="summit-testimonial-author">— Vũ Tuấn Anh (Người chơi leo núi hang động)</div>
					</div>
					<div class="summit-testimonial-card">
						<div class="summit-testimonial-stars" aria-label="5 trên 5 sao">★★★★★</div>
						<p class="summit-testimonial-quote">"Đôi giày chống nước cùng cặp gậy Carbon giúp mình hoàn thành cung trekking 3 ngày 2 đêm trong mưa mà không bị đau cổ chân."</p>
						<div class="summit-testimonial-author">— Đặng Mai Linh (Trekker đường dài)</div>
					</div>
					<div class="summit-testimonial-card">
						<div class="summit-testimonial-stars" aria-label="5 trên 5 sao">★★★★★</div>
						<p class="summit-testimonial-quote">"Thiết bị hãm hoạt động mượt, nhân viên tư vấn rõ về tiêu chuẩn bảo hành 24 tháng và cách bảo quản dây sau khi đi mưa."</p>
						<div class="summit-testimonial-author">— Phan Hoàng Hải (Thành viên CLB leo núi thể thao)</div>
					</div>
				</div>
			</div>
		</section>

	</main><!-- #main -->
</div><!-- #primary -->

<?php
get_footer();
