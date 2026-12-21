<?php
/**
 * Tính năng 5: Trail-to-Gear Pin trong bài Cẩm Nang + Bộ lọc kỹ thuật bổ sung ở Cửa Hàng.
 *
 * @package SummitPro_Gear_Lab
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Metabox gắn thiết bị theo chặng đường vào bài viết.
 */
function summitpro_lab_add_trail_pin_metabox() {
	add_meta_box(
		'summitpro_lab_trail_pins_box',
		'SummitPro Gear Lab — Ghim thiết bị theo chặng đường (Trail-to-Gear)',
		'summitpro_lab_render_trail_pin_metabox',
		'post',
		'normal',
		'default'
	);
}
add_action( 'add_meta_boxes', 'summitpro_lab_add_trail_pin_metabox' );

function summitpro_lab_render_trail_pin_metabox( $post ) {
	wp_nonce_field( 'summitpro_lab_save_pins', 'summitpro_lab_pins_nonce' );
	$raw = get_post_meta( $post->ID, '_summitpro_lab_trail_pins', true );
	?>
	<p>Nhập danh sách ID sản phẩm (cách nhau bằng dấu phẩy, ví dụ: <code>13,19,26</code>) để hiển thị khối thiết bị khuyến nghị cuối bài viết. Để trống nếu không dùng.</p>
	<input type="text" name="summitpro_lab_trail_pins" value="<?php echo esc_attr( $raw ); ?>" class="widefat" placeholder="Ví dụ: 13,19,26">
	<?php
}

function summitpro_lab_save_trail_pin_metabox( $post_id ) {
	if ( ! isset( $_POST['summitpro_lab_pins_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['summitpro_lab_pins_nonce'] ) ), 'summitpro_lab_save_pins' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$raw = isset( $_POST['summitpro_lab_trail_pins'] ) ? sanitize_text_field( wp_unslash( $_POST['summitpro_lab_trail_pins'] ) ) : '';
	if ( '' === trim( $raw ) ) {
		delete_post_meta( $post_id, '_summitpro_lab_trail_pins' );
	} else {
		update_post_meta( $post_id, '_summitpro_lab_trail_pins', $raw );
	}
}
add_action( 'save_post_post', 'summitpro_lab_save_trail_pin_metabox' );

/**
 * Hiển thị khối Trail-to-Gear Pin ở cuối bài viết CHỈ KHI bài viết có metadata _summitpro_lab_trail_pins.
 */
function summitpro_lab_append_trail_pins_to_post( $content ) {
	if ( ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}
	$raw = get_post_meta( get_the_ID(), '_summitpro_lab_trail_pins', true );
	if ( empty( $raw ) || ! function_exists( 'wc_get_product' ) ) {
		return $content;
	}

	$ids = array_filter( array_map( 'absint', explode( ',', $raw ) ) );
	if ( empty( $ids ) ) {
		return $content;
	}

	summitpro_lab_enqueue_assets();
	ob_start();
	?>
	<div class="sp-lab-trail-pin-box">
		<h4>🧭 Thiết bị khuyến nghị gắn theo chủ đề bài viết</h4>
		<div class="sp-lab-trail-pin-grid">
			<?php
			foreach ( $ids as $pid ) :
				$p = wc_get_product( $pid );
				if ( ! $p || 'publish' !== $p->get_status() ) {
					continue;
				}
				$specs = summitpro_lab_extract_product_specs( $p );
				?>
				<a href="<?php echo esc_url( $specs['url'] ); ?>" class="sp-lab-pin-item">
					<strong><?php echo esc_html( $specs['name'] ); ?></strong>
					<span><?php echo esc_html( $specs['safety_std'] . ' • ~' . $specs['weight_g'] . 'g' ); ?></span>
					<em><?php echo esc_html( $specs['price_html'] ); ?></em>
				</a>
			<?php endforeach; ?>
		</div>
	</div>
	<?php
	return $content . ob_get_clean();
}
add_filter( 'the_content', 'summitpro_lab_append_trail_pins_to_post', 25 );

/**
 * Bộ lọc kỹ thuật bổ sung (Chuẩn an toàn / Trọng lượng / Chống nước) trên trang Cửa hàng.
 */
function summitpro_lab_render_tech_filter_bar() {
	if ( ! function_exists( 'is_shop' ) || ( ! is_shop() && ! is_product_category() ) ) {
		return;
	}
	summitpro_lab_enqueue_assets();
	$std   = isset( $_GET['sp_std'] ) ? sanitize_key( wp_unslash( $_GET['sp_std'] ) ) : '';
	$water = isset( $_GET['sp_water'] ) ? sanitize_key( wp_unslash( $_GET['sp_water'] ) ) : '';
	?>
	<form method="get" class="sp-lab-tech-filter">
		<span class="sp-lab-filter-title">🔬 Lọc kỹ thuật:</span>
		<select name="sp_std" aria-label="Chuẩn an toàn">
			<option value="">Tất cả chuẩn an toàn</option>
			<option value="uiaa" <?php selected( $std, 'uiaa' ); ?>>Đạt chuẩn UIAA / CE EN</option>
		</select>
		<select name="sp_water" aria-label="Khả năng chống nước">
			<option value="">Tất cả mức chống nước</option>
			<option value="goretex" <?php selected( $water, 'goretex' ); ?>>Gore-Tex / Chống bão</option>
			<option value="ipx" <?php selected( $water, 'ipx' ); ?>>Chống nước IPX4–IPX7</option>
		</select>
		<button type="submit" class="sp-lab-btn-secondary">Lọc</button>
		<?php if ( $std || $water ) : ?>
			<a href="<?php echo esc_url( remove_query_arg( array( 'sp_std', 'sp_water' ) ) ); ?>" class="sp-lab-filter-reset">Xóa lọc</a>
		<?php endif; ?>
		<a href="<?php echo esc_url( home_url( '/gear-lab/' ) ); ?>" class="sp-lab-btn-primary" style="margin-left:auto;text-decoration:none;padding:7px 14px;font-size:12.5px;">⚖️ Tính tải trọng &amp; Cảnh báo đồ →</a>
	</form>
	<?php
}
add_action( 'woocommerce_before_shop_loop', 'summitpro_lab_render_tech_filter_bar', 25 );

/**
 * Áp dụng lọc kỹ thuật mà không làm hỏng bộ lọc danh mục hay tìm kiếm hiện tại.
 */
function summitpro_lab_apply_tech_filter_query( $q ) {
	if ( is_admin() || ! $q->is_main_query() ) {
		return;
	}
	if ( ! function_exists( 'is_shop' ) || ( ! is_shop() && ! is_product_category() ) ) {
		return;
	}
	$std   = isset( $_GET['sp_std'] ) ? sanitize_key( wp_unslash( $_GET['sp_std'] ) ) : '';
	$water = isset( $_GET['sp_water'] ) ? sanitize_key( wp_unslash( $_GET['sp_water'] ) ) : '';
	if ( ! $std && ! $water ) {
		return;
	}

	$catalog = summitpro_lab_get_catalog_items();
	$matched = array();
	foreach ( $catalog as $item ) {
		$ok = true;
		if ( 'uiaa' === $std && false === strpos( $item['safety_std'], 'UIAA' ) ) {
			$ok = false;
		}
		if ( 'goretex' === $water && false === strpos( $item['waterproof'], 'Gore-Tex' ) && false === strpos( $item['waterproof'], 'Chống Bão' ) ) {
			$ok = false;
		}
		if ( 'ipx' === $water && false === strpos( $item['waterproof'], 'IPX' ) ) {
			$ok = false;
		}
		if ( $ok ) {
			$matched[] = (int) $item['id'];
		}
	}
	$q->set( 'post__in', ! empty( $matched ) ? $matched : array( 0 ) );
}
add_action( 'woocommerce_product_query', 'summitpro_lab_apply_tech_filter_query', 25 );
