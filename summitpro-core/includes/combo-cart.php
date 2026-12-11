<?php
/**
 * Module Thêm Combo Vào Giỏ 1 Chạm & Sự Kiện GA4 (G-92LPG0J3CF).
 *
 * @package SummitPro_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 1. Xử lý AJAX 1 chạm: Thêm toàn bộ sản phẩm trong Combo vào giỏ hàng WooCommerce.
 */
function summitpro_ajax_add_combo_to_cart() {
	check_ajax_referer( 'summitpro_combo_nonce', 'nonce' );

	if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
		wp_send_json_error( array( 'message' => 'Giỏ hàng WooCommerce chưa sẵn sàng.' ), 500 );
	}

	$combo_id = isset( $_POST['combo_id'] ) ? absint( $_POST['combo_id'] ) : 0;
	$combo    = $combo_id ? wc_get_product( $combo_id ) : null;
	$added    = 0;

	if ( $combo && $combo->is_type( 'grouped' ) ) {
		foreach ( $combo->get_children() as $child_id ) {
			$child = wc_get_product( $child_id );
			if ( $child && $child->is_purchasable() && $child->is_in_stock() ) {
				if ( WC()->cart->add_to_cart( $child_id, 1 ) ) {
					$added++;
				}
			}
		}
	}

	if ( $added > 0 ) {
		wp_send_json_success(
			array(
				'added'    => $added,
				'cart_url' => wc_get_cart_url(),
				'message'  => sprintf( 'Đã thêm %d thiết bị trong Combo vào giỏ hàng!', $added ),
			)
		);
	}

	wp_send_json_error( array( 'message' => 'Không thể thêm sản phẩm Combo vào giỏ. Vui lòng mở trang Combo để chọn thủ công.' ), 400 );
}
add_action( 'wp_ajax_summitpro_add_combo', 'summitpro_ajax_add_combo_to_cart' );
add_action( 'wp_ajax_nopriv_summitpro_add_combo', 'summitpro_ajax_add_combo_to_cart' );

/**
 * 2. Script thêm Combo 1 chạm & gửi sự kiện GA4 khi mở danh sách hoặc mua Combo.
 */
function summitpro_render_combo_scripts() {
	$ajax_url    = admin_url( 'admin-ajax.php' );
	$combo_nonce = wp_create_nonce( 'summitpro_combo_nonce' );
	?>
	<script>
	(function() {
		function sendGA4(eventName, params) {
			if (typeof window.gtag === 'function') {
				window.gtag('event', eventName, params || {});
			}
		}

		document.addEventListener('click', function(e) {
			var comboBtn = e.target.closest('.summit-combo-buy-btn');
			if (!comboBtn) return;

			var comboId = comboBtn.getAttribute('data-combo-id');
			var comboSlug = comboBtn.getAttribute('data-combo-slug') || '';
			var comboName = comboBtn.getAttribute('data-combo-name') || '';
			var comboVal = parseFloat(comboBtn.getAttribute('data-combo-value') || '0') || 0;
			sendGA4('summit_add_combo_cart', { combo_slug: comboSlug, combo_name: comboName, value: comboVal, currency: 'VND' });

			if (comboId) {
				e.preventDefault();
				var origText = comboBtn.textContent;
				comboBtn.textContent = 'Đang thêm...';
				comboBtn.style.pointerEvents = 'none';

				var body = new URLSearchParams();
				body.append('action', 'summitpro_add_combo');
				body.append('nonce', '<?php echo esc_js( $combo_nonce ); ?>');
				body.append('combo_id', comboId);

				fetch('<?php echo esc_url( $ajax_url ); ?>', {
					method: 'POST',
					credentials: 'same-origin',
					headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
					body: body.toString()
				})
				.then(function(r) { return r.json(); })
				.then(function(res) {
					if (res && res.success && res.data && res.data.cart_url) {
						window.location.href = res.data.cart_url;
					} else {
						window.location.href = comboBtn.getAttribute('href');
					}
				})
				.catch(function() {
					comboBtn.textContent = origText;
					comboBtn.style.pointerEvents = '';
					window.location.href = comboBtn.getAttribute('href');
				});
			}
		});

		document.querySelectorAll('.summit-combo-drawer').forEach(function(det) {
			det.addEventListener('toggle', function() {
				if (det.open) {
					sendGA4('summit_combo_expand', {
						combo_name: det.getAttribute('data-combo-name') || 'Combo SummitPro'
					});
				}
			});
		});
	})();
	</script>
	<?php
}
add_action( 'wp_footer', 'summitpro_render_combo_scripts', 30 );
