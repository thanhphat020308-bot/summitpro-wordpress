<?php
/**
 * Storefront Mountain Pro (Child Theme) - Functions and definitions.
 *
 * Vai trò kiến trúc (dùng giải thích khi vấn đáp):
 * - Child Theme chỉ chứa các thành phần thuộc về GIAO DIỆN (CSS, bố cục Topbar/Footer,
 *   template trang chủ, Việt hóa chuỗi hiển thị).
 * - Các chức năng nghiệp vụ độc lập với giao diện (nút Zalo/Facebook, Form liên hệ,
 *   mã Google Analytics / Search Console, khung chứng nhận an toàn sản phẩm) được tách
 *   sang plugin riêng "summitpro-core" để không bị mất khi đổi theme.
 *
 * @package Storefront_Mountain_Pro
 */

// Chặn truy cập trực tiếp vào file PHP ngoài WordPress.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 1. Hàm lấy URL trang Cửa hàng an toàn (không gây lỗi Fatal nếu tắt WooCommerce).
 *
 * @return string
 */
function summit_get_shop_url() {
	if ( function_exists( 'wc_get_page_permalink' ) ) {
		$shop_url = wc_get_page_permalink( 'shop' );
		if ( ! empty( $shop_url ) ) {
			return $shop_url;
		}
	}
	return home_url( '/cua-hang/' );
}

/**
 * 2. Hàm đọc cấu hình dùng chung từ plugin summitpro-core (nếu đang bật).
 *
 * @param string $key     Tên trường cấu hình.
 * @param string $default Giá trị mặc định nếu chưa cấu hình.
 * @return string
 */
function summit_get_setting( $key, $default = '' ) {
	$options = get_option( 'summitpro_core_settings', array() );
	if ( is_array( $options ) && ! empty( $options[ $key ] ) ) {
		return (string) $options[ $key ];
	}
	return $default;
}

/**
 * 3. Gỡ bộ Google Font mặc định của Storefront ('Source Sans Pro' thiếu bảng mã tiếng Việt)
 *    và nạp CSS của theme cha + Child Theme với cache-busting bằng filemtime().
 */
function summit_mountain_dequeue_broken_fonts() {
	wp_dequeue_style( 'storefront-fonts' );
	wp_deregister_style( 'storefront-fonts' );
}
add_action( 'wp_enqueue_scripts', 'summit_mountain_dequeue_broken_fonts', 100 );

function summit_mountain_enqueue_styles() {
	$child_css_path = get_stylesheet_directory() . '/style.css';
	$child_version  = file_exists( $child_css_path ) ? (string) filemtime( $child_css_path ) : wp_get_theme()->get( 'Version' );

	wp_enqueue_style(
		'storefront-parent-style',
		get_template_directory_uri() . '/style.css',
		array(),
		wp_get_theme( 'storefront' )->get( 'Version' )
	);

	wp_enqueue_style(
		'storefront-mountain-style',
		get_stylesheet_uri(),
		array( 'storefront-parent-style' ),
		$child_version
	);
}
add_action( 'wp_enqueue_scripts', 'summit_mountain_enqueue_styles', 20 );

/**
 * 4. Thanh thông báo đầu trang (Topbar) - tự ẩn trên màn hình nhỏ <= 900px.
 */
function summit_add_topbar() {
	$hotline      = summit_get_setting( 'hotline', '1900 6868' );
	$hotline_href = preg_replace( '/[^0-9+]/', '', $hotline );
	?>
	<div class="summit-topbar">
		<div class="summit-container">
			<div class="summit-topbar-left">
				<span>🏔️ <strong>SummitPro</strong> - Trang Bị Leo Núi Chính Hãng</span>
				<span class="summit-badge-promo">UIAA &amp; CE</span>
				<span>🚚 Miễn phí vận chuyển từ 1.000.000₫</span>
			</div>
			<div class="summit-topbar-right">
				<span>
					<span class="summit-topbar-phone-icon">📞</span>
					Hotline:
					<a href="tel:<?php echo esc_attr( $hotline_href ); ?>">
						<strong><?php echo esc_html( $hotline ); ?></strong>
					</a>
				</span>
				<span>📍 Showroom: Hà Nội • TP.HCM • Sa Pa</span>
			</div>
		</div>
	</div>
	<?php
}
add_action( 'storefront_before_header', 'summit_add_topbar', 5 );

/**
 * 4b. Luôn hiển thị tên thương hiệu SUMMITPRO trắng sáng cạnh Logo (tránh ẩn chữ khi dùng Custom Logo).
 */
function summit_site_title_next_to_logo( $html ) {
	if ( empty( $html ) ) {
		return $html;
	}
	$brand_badge = '<div class="summit-brand-text">'
		. '<a href="' . esc_url( home_url( '/' ) ) . '" class="summit-brand-name">SUMMIT<span>PRO</span> <small class="summit-brand-tagline-inline">— BÁN DỤNG CỤ LEO NÚI &amp; THÁM HIỂM CHUYÊN NGHIỆP</small></a>'
		. '<span class="summit-brand-sub">Dụng Cụ Leo Núi, Dây Đai An Toàn, Giày Trekking Đạt Chuẩn An Toàn UIAA &amp; CE</span>'
		. '</div>';
	return $html . $brand_badge;
}
add_filter( 'get_custom_logo', 'summit_site_title_next_to_logo', 20 );

/**
 * 5. Việt hóa nhãn nút và một số chuỗi hiển thị WooCommerce / Storefront.
 *    Chỉ chạy ở giao diện người dùng (! is_admin()) và đúng text-domain để tối ưu hiệu năng.
 */
function summit_loop_add_to_cart_text() {
	return 'Thêm vào giỏ ➔';
}
add_filter( 'woocommerce_product_add_to_cart_text', 'summit_loop_add_to_cart_text' );

function summit_single_add_to_cart_text( $text, $product = null ) {
	if ( $product && method_exists( $product, 'is_type' ) && $product->is_type( 'grouped' ) ) {
		return 'Thêm Combo đã chọn vào giỏ ➔';
	}
	return 'Thêm vào giỏ hàng ➔';
}
add_filter( 'woocommerce_product_single_add_to_cart_text', 'summit_single_add_to_cart_text', 10, 2 );

/**
 * 5b. Tự động đặt số lượng mặc định = 1 cho từng sản phẩm trong trang Combo (Grouped Product)
 *     để khách hàng có thể bấm mua trọn bộ ngay bằng 1 cú nhấp (hoặc chỉnh về 0 với món không cần).
 */
function summit_grouped_combo_default_qty( $args, $product ) {
	if ( is_product() ) {
		$main_product = wc_get_product( get_queried_object_id() );
		if ( $main_product && $main_product->is_type( 'grouped' ) ) {
			$args['input_value'] = 1;
		}
	}
	return $args;
}
add_filter( 'woocommerce_quantity_input_args', 'summit_grouped_combo_default_qty', 20, 2 );

function summit_translate_frontend_strings( $translated_text, $text, $domain ) {
	if ( is_admin() ) {
		return $translated_text;
	}

	if ( ! in_array( $domain, array( 'woocommerce', 'storefront' ), true ) ) {
		return $translated_text;
	}

	$translations = array(
		'Add to cart'                 => 'Thêm vào giỏ',
		'Sale!'                       => 'Giảm giá!',
		'Search products&hellip;'     => 'Tìm dụng cụ leo núi...',
		'Search products…'            => 'Tìm dụng cụ leo núi...',
		'Search products...'          => 'Tìm dụng cụ leo núi...',
		'Cart'                        => 'Giỏ hàng',
		'Checkout'                    => 'Thanh toán',
		'Description'                 => 'Mô tả chi tiết',
		'Additional information'      => 'Thông số kỹ thuật',
		'Reviews (%d)'                => 'Đánh giá (%d)',
		'Related products'            => 'Sản phẩm liên quan',
		'%d item'                     => '%d sản phẩm',
		'%d items'                    => '%d sản phẩm',
		'%d mục'                      => '%d sản phẩm',
		'Showing all %d results'      => 'Hiển thị tất cả %d sản phẩm',
		'Showing the single result'   => 'Hiển thị 1 sản phẩm',
		'Showing %1$d&ndash;%2$d of %3$d results' => 'Hiển thị %1$d–%2$d trên %3$d sản phẩm',
	);

	if ( isset( $translations[ $text ] ) ) {
		return $translations[ $text ];
	}

	return $translated_text;
}
add_filter( 'gettext', 'summit_translate_frontend_strings', 20, 3 );

/**
 * 5c. Việt hóa danh sách lựa chọn sắp xếp sản phẩm (Catalog Orderby).
 */
function summit_translate_catalog_orderby( $options ) {
	$vi = array(
		'menu_order' => 'Sắp xếp mặc định',
		'popularity' => 'Phổ biến nhất',
		'rating'     => 'Đánh giá cao nhất',
		'date'       => 'Mới nhất',
		'price'      => 'Giá: Thấp đến cao',
		'price-desc' => 'Giá: Cao đến thấp',
	);
	foreach ( $vi as $key => $label ) {
		if ( isset( $options[ $key ] ) ) {
			$options[ $key ] = $label;
		}
	}
	return $options;
}
add_filter( 'woocommerce_catalog_orderby', 'summit_translate_catalog_orderby', 20 );

/**
 * 5d. Hiển thị toàn màn hình (Full-Width, ẩn sidebar blog thừa) cho các trang bán hàng WooCommerce.
 */
function summit_fullwidth_woocommerce_pages() {
	if ( function_exists( 'is_woocommerce' ) && ( is_woocommerce() || is_cart() || is_checkout() || is_account_page() ) ) {
		remove_action( 'storefront_sidebar', 'storefront_get_sidebar', 10 );
	}
}
add_action( 'wp', 'summit_fullwidth_woocommerce_pages', 20 );

function summit_fullwidth_body_class( $classes ) {
	if ( function_exists( 'is_woocommerce' ) && ( is_woocommerce() || is_cart() || is_checkout() || is_account_page() ) ) {
		$classes[] = 'storefront-full-width-content';
	}
	return $classes;
}
add_filter( 'body_class', 'summit_fullwidth_body_class', 20 );

/**
 * 5e. Thanh lọc Danh mục con dạng nút gọn (Filter Pills) phía trên lưới sản phẩm.
 *     Thay thế ô danh mục con dạng card lớn giúp không bị lặp ảnh với sản phẩm.
 */
function summit_render_subcategory_filter_pills() {
	if ( ! is_product_category() ) {
		return;
	}

	$current_term = get_queried_object();
	if ( ! $current_term || empty( $current_term->term_id ) ) {
		return;
	}

	// Nếu đang ở danh mục con, lấy danh mục cha để hiển thị đầy đủ các nhóm anh em.
	$parent_id = (int) $current_term->parent > 0 ? (int) $current_term->parent : (int) $current_term->term_id;
	$parent    = get_term( $parent_id, 'product_cat' );
	if ( ! $parent || is_wp_error( $parent ) ) {
		return;
	}

	$subcats = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'parent'     => $parent_id,
			'hide_empty' => true,
		)
	);

	if ( empty( $subcats ) || is_wp_error( $subcats ) ) {
		return;
	}

	$parent_link = get_term_link( $parent );
	$is_all      = ( (int) $current_term->term_id === $parent_id );
	?>
	<div class="summit-subcat-filter-bar" aria-label="Lọc theo nhóm sản phẩm con">
		<span class="summit-filter-label">Nhóm thiết bị:</span>
		<?php if ( ! is_wp_error( $parent_link ) ) : ?>
			<a href="<?php echo esc_url( $parent_link ); ?>" class="summit-filter-pill <?php echo $is_all ? 'is-active' : ''; ?>">
				Tất cả <?php echo esc_html( $parent->name ); ?> (<?php echo esc_html( $parent->count ); ?>)
			</a>
		<?php endif; ?>
		<?php foreach ( $subcats as $sub ) : ?>
			<?php
			$sub_link  = get_term_link( $sub );
			$is_active = ( (int) $current_term->term_id === (int) $sub->term_id );
			if ( is_wp_error( $sub_link ) ) {
				continue;
			}
			?>
			<a href="<?php echo esc_url( $sub_link ); ?>" class="summit-filter-pill <?php echo $is_active ? 'is-active' : ''; ?>">
				<?php echo esc_html( $sub->name ); ?> (<?php echo esc_html( $sub->count ); ?>)
			</a>
		<?php endforeach; ?>
	</div>
	<?php
}
add_action( 'woocommerce_before_shop_loop', 'summit_render_subcategory_filter_pills', 15 );

/**
 * 6. Khối Footer 4 cột độ tương phản cao dành riêng cho SummitPro.
 *    Gắn vào hook 'storefront_before_footer' của theme cha Storefront.
 */
function summit_custom_footer() {
	$rescue_phone = summit_get_setting( 'rescue_phone', '0988.112.999 (24/7)' );
	$contact_mail = summit_get_setting( 'contact_email', 'support@thanhphat020308.id.vn' );
	?>
	<div class="summit-footer-wrapper">
		<div class="summit-footer-grid">
			<div class="summit-footer-col">
				<h3>VỀ SUMMITPRO</h3>
				<p><strong>SummitPro</strong> là đơn vị cung cấp trang thiết bị leo núi, trekking, thám hiểm hang động và cứu hộ với tiêu chuẩn kiểm định quốc tế UIAA &amp; CE EN. Bảo hành chính hãng 24 tháng.</p>
				<div class="summit-emergency-box">
					<strong>HỖ TRỢ KỸ THUẬT &amp; CỨU HỘ:</strong>
					<span><?php echo esc_html( $rescue_phone ); ?></span>
				</div>
			</div>

			<div class="summit-footer-col">
				<h3>HỆ THỐNG SHOWROOM</h3>
				<ul>
					<li>📍 <strong>Hà Nội:</strong> Tầng 2, 88 Hoàng Hoa Thám, Ba Đình</li>
					<li>📍 <strong>TP. Hồ Chí Minh:</strong> 254 Nguyễn Trãi, Quận 1</li>
					<li>📍 <strong>Đà Nẵng:</strong> 45 Nguyễn Văn Linh, Hải Châu</li>
					<li>📍 <strong>Sa Pa:</strong> 12 Cầu Mây, Sa Pa (Fansipan Base)</li>
					<li>✉️ <strong>Email:</strong> <a href="mailto:<?php echo esc_attr( $contact_mail ); ?>"><?php echo esc_html( $contact_mail ); ?></a></li>
				</ul>
			</div>

			<div class="summit-footer-col">
				<h3>HỖ TRỢ KHÁCH HÀNG</h3>
				<ul>
					<li><a href="<?php echo esc_url( home_url( '/gioi-thieu/' ) ); ?>">Giới thiệu &amp; chính sách bảo hành 24 tháng</a></li>
					<li><a href="<?php echo esc_url( home_url( '/lien-he/' ) ); ?>">Liên hệ tư vấn &amp; hệ thống showroom</a></li>
					<li><a href="<?php echo esc_url( summit_get_shop_url() ); ?>">Danh mục dụng cụ leo núi chính hãng</a></li>
					<li><a href="<?php echo esc_url( home_url( '/checklist-sinh-ton-leo-nui/' ) ); ?>">Checklist 12 vật dụng sinh tồn khi leo núi</a></li>
					<li><a href="<?php echo esc_url( home_url( '/phan-biet-day-dong-va-tinh/' ) ); ?>">Kiến thức chọn dây leo núi Động &amp; Tĩnh</a></li>
				</ul>
			</div>

			<div class="summit-footer-col">
				<h3>TIÊU CHUẨN AN TOÀN THAM CHIẾU</h3>
				<p>Các dòng thiết bị bảo hộ cá nhân (PPE) trong leo núi cần đạt chứng nhận kiểm định quốc tế tương ứng từng loại dụng cụ:</p>
				<p class="summit-footer-standards">
					✓ UIAA 101 (Dây động), UIAA 121 (Carabiner)<br>
					✓ CE EN 892 (Dây động), CE EN 12275 (Móc khóa)<br>
					✓ Bảo hành chính hãng 24 tháng
				</p>
			</div>
		</div>
	</div>
	<?php
}
add_action( 'storefront_before_footer', 'summit_custom_footer', 10 );


/**
 * 7. Khối "Bài viết liên quan" cuối mỗi bài blog (Tiêu chí A2: chuyên mục, tìm kiếm, bài liên quan).
 */
function summit_render_related_posts() {
	if ( ! is_singular( 'post' ) ) {
		return;
	}

	$current_id = get_the_ID();
	$cat_ids    = wp_get_post_categories( $current_id );

	$query_args = array(
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'posts_per_page'      => 3,
		'post__not_in'        => array( $current_id ),
		'ignore_sticky_posts' => true,
	);
	if ( ! empty( $cat_ids ) ) {
		$query_args['category__in'] = $cat_ids;
	}

	$related = new WP_Query( $query_args );

	// Nếu chuyên mục hiện tại chỉ có 1 bài, bổ sung thêm các bài mới nhất khác để luôn hiển thị gọn đẹp.
	if ( ! $related->have_posts() ) {
		unset( $query_args['category__in'] );
		$related = new WP_Query( $query_args );
	}

	if ( ! $related->have_posts() ) {
		return;
	}

	$fallback_img = trailingslashit( get_stylesheet_directory_uri() ) . 'assets/images/cat-rope-harness.jpg';
	?>
	<section class="summit-related-posts" aria-label="Bài viết liên quan">
		<h3>Bài viết liên quan</h3>
		<div class="summit-related-grid">
			<?php
			while ( $related->have_posts() ) :
				$related->the_post();
				?>
				<a href="<?php the_permalink(); ?>" class="summit-related-card">
					<?php if ( has_post_thumbnail() ) : ?>
						<?php the_post_thumbnail( 'medium', array( 'loading' => 'lazy', 'decoding' => 'async' ) ); ?>
					<?php else : ?>
						<img src="<?php echo esc_url( $fallback_img ); ?>" alt="<?php the_title_attribute(); ?>" loading="lazy" decoding="async">
					<?php endif; ?>
					<div class="summit-related-body">
						<span class="summit-related-date">📅 <?php echo esc_html( get_the_date( 'd/m/Y' ) ); ?></span>
						<div class="summit-related-title"><?php the_title(); ?></div>
					</div>
				</a>
			<?php endwhile; ?>
			<?php wp_reset_postdata(); ?>
		</div>
	</section>
	<?php
}
add_action( 'storefront_single_post_bottom', 'summit_render_related_posts', 15 );


/**
 * 8. Ẩn các gói Combo (danh mục combo-tham-hiem) khỏi trang /cua-hang/
 *    để trang Cửa Hàng chỉ hiển thị các sản phẩm thiết bị lẻ gọn gàng.
 *    Các Combo vẫn hiển thị đầy đủ trên Trang chủ (#featured-combos) và trang chi tiết Combo.
 */
function summit_exclude_combos_from_shop_archive( $q ) {
	if ( is_admin() || ! $q->is_main_query() ) {
		return;
	}
	if ( function_exists( 'is_shop' ) && is_shop() ) {
		$tax_query   = (array) $q->get( 'tax_query' );
		$tax_query[] = array(
			'taxonomy' => 'product_cat',
			'field'    => 'slug',
			'terms'    => array( 'combo-tham-hiem' ),
			'operator' => 'NOT IN',
		);
		$q->set( 'tax_query', $tax_query );
	}
}
add_action( 'woocommerce_product_query', 'summit_exclude_combos_from_shop_archive' );


/**
 * 9. Thiết kế trang Giỏ Hàng theo mẫu Alpine (Banner núi + Nút Xóa tất cả / Tiếp tục mua sắm + Thanh cam kết).
 *    Giữ nguyên 100% logic WooCommerce Cart Block (cập nhật số lượng, xóa món, mã giảm giá, thanh toán).
 */
function summit_cart_clear_handler() {
	if ( isset( $_POST['summit_clear_cart'] ) && function_exists( 'WC' ) && WC()->cart ) {
		if ( isset( $_POST['summit_clear_cart_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['summit_clear_cart_nonce'] ) ), 'summit_clear_cart_action' ) ) {
			WC()->cart->empty_cart();
			wp_safe_redirect( wc_get_cart_url() );
			exit;
		}
	}
}
add_action( 'template_redirect', 'summit_cart_clear_handler' );

function summit_render_cart_hero_banner() {
	if ( ! function_exists( 'is_cart' ) || ! is_cart() ) {
		return;
	}
	$img_base = trailingslashit( get_stylesheet_directory_uri() ) . 'assets/images/';
	?>
	<section class="summit-cart-hero" aria-label="Tiêu đề Giỏ Hàng">
		<div class="summit-cart-hero-bg" style="background-image: url('<?php echo esc_url( $img_base . 'hero-mountain.jpg' ); ?>');"></div>
		<div class="summit-cart-hero-scrim"></div>
		<div class="summit-cart-hero-inner">
			<div class="summit-cart-crumb">
				<svg class="summit-cart-crumb-icon" viewBox="0 0 28 16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 14L8.5 3.5L14 11L19.5 4.5L27 14"/></svg>
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>">Trang chủ</a>
				<span aria-hidden="true"> › </span>
				<span>Giỏ Hàng</span>
			</div>
			<h1>Giỏ Hàng</h1>
			<p>Chuẩn bị hành trang, sẵn sàng cho hành trình tiếp theo!</p>
			<span class="summit-cart-accent-line" aria-hidden="true"></span>
		</div>
	</section>
	<?php
}
add_action( 'storefront_before_content', 'summit_render_cart_hero_banner', 10 );

function summit_render_cart_footer_extras() {
	if ( ! function_exists( 'is_cart' ) || ! is_cart() ) {
		return;
	}
	$shop_url = function_exists( 'summit_get_shop_url' ) ? summit_get_shop_url() : home_url( '/cua-hang/' );
	$is_empty = function_exists( 'WC' ) && WC()->cart ? WC()->cart->is_empty() : true;
	?>
	<div class="summit-cart-extras-wrap">
		<div class="summit-cart-quick-actions">
			<?php if ( ! $is_empty ) : ?>
				<form method="post" action="<?php echo esc_url( wc_get_cart_url() ); ?>" class="summit-clear-cart-form">
					<?php wp_nonce_field( 'summit_clear_cart_action', 'summit_clear_cart_nonce' ); ?>
					<button type="submit" name="summit_clear_cart" value="1" class="summit-cart-action-btn summit-cart-action-btn--danger" onclick="return confirm('Bạn có chắc muốn xóa toàn bộ sản phẩm trong giỏ hàng?');">
						🗑️ Xóa tất cả
					</button>
				</form>
			<?php endif; ?>
			<a href="<?php echo esc_url( $shop_url ); ?>" class="summit-cart-action-btn">
				← Tiếp tục mua sắm
			</a>
		</div>

		<div class="summit-glass-stats summit-cart-trust-bar" aria-label="Cam kết SummitPro">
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
	<script>
	(function() {
		function enhanceCartLayout() {
			var sidebar = document.querySelector('.woocommerce-cart .wc-block-cart__sidebar');
			if (sidebar && !sidebar.querySelector('.summit-cart-pay-methods')) {
				var payHtml = document.createElement('div');
				payHtml.className = 'summit-cart-pay-methods';
				payHtml.innerHTML =
					'<div class="summit-cart-pay-divider"><span>Hoặc thanh toán với</span></div>' +
					'<div class="summit-cart-pay-badges">' +
						'<span class="summit-pay-badge summit-pay-visa">VISA</span>' +
						'<span class="summit-pay-badge summit-pay-mc"><i class="mc-r"></i><i class="mc-y"></i></span>' +
						'<span class="summit-pay-badge summit-pay-atm">ATM</span>' +
						'<span class="summit-pay-badge summit-pay-momo">MOMO</span>' +
						'<span class="summit-pay-badge summit-pay-cod">COD</span>' +
					'</div>';
				sidebar.appendChild(payHtml);
			}

			var mainCol = document.querySelector('.woocommerce-cart .wc-block-cart__main');
			var actions = document.querySelector('.summit-cart-quick-actions');
			if (mainCol && actions && !mainCol.contains(actions)) {
				mainCol.appendChild(actions);
			}
		}

		if (document.readyState === 'loading') {
			document.addEventListener('DOMContentLoaded', enhanceCartLayout);
		} else {
			enhanceCartLayout();
		}

		var target = document.querySelector('.woocommerce-cart .wp-block-woocommerce-cart') || document.body;
		if (window.MutationObserver && target) {
			var obs = new MutationObserver(function() {
				enhanceCartLayout();
			});
			obs.observe(target, { childList: true, subtree: true });
		}
	})();
	</script>
	<?php
}
add_action( 'storefront_page_after', 'summit_render_cart_footer_extras', 15 );

/**
 * 10. Đồng bộ URL tài nguyên (CSS/JS/Font icon) khi truy cập qua localhost:8080
 * Tránh trình duyệt chặn FontAwesome theo chính sách CORS gây lỗi ô vuông (□).
 */
function summit_local_asset_url_fix( $src ) {
	if ( empty( $_SERVER['HTTP_HOST'] ) ) {
		return $src;
	}
	$host = strtolower( wp_unslash( $_SERVER['HTTP_HOST'] ) );
	if ( strpos( $host, 'localhost' ) === 0 || strpos( $host, '127.0.0.1' ) === 0 ) {
		$scheme   = is_ssl() ? 'https://' : 'http://';
		$site_url = untrailingslashit( home_url() );
		$local    = $scheme . $host;
		if ( strpos( $src, $site_url ) === 0 ) {
			return $local . substr( $src, strlen( $site_url ) );
		}
	}
	return $src;
}
add_filter( 'style_loader_src', 'summit_local_asset_url_fix', 99 );
add_filter( 'script_loader_src', 'summit_local_asset_url_fix', 99 );
