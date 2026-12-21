<?php
/**
 * Tính năng 3: Gear Safety Passport (Hộ chiếu thiết bị, mã Serial/QR & nhắc kiểm định)
 * - Bảng riêng: {$wpdb->prefix}summitpro_passports
 * - Shortcode: [summitpro_passport]
 * - WooCommerce My Account endpoint: /my-account/gear-passport/
 *
 * @package SummitPro_Gear_Lab
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tạo bảng lưu hộ chiếu thiết bị an toàn nếu chưa tồn tại.
 */
function summitpro_lab_ensure_passport_table() {
	global $wpdb;
	$table   = $wpdb->prefix . 'summitpro_passports';
	$charset = $wpdb->get_charset_collate();

	$sql = "CREATE TABLE IF NOT EXISTS {$table} (
		id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
		user_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
		order_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
		product_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
		product_name VARCHAR(255) NOT NULL DEFAULT '',
		serial_code VARCHAR(64) NOT NULL DEFAULT '',
		mfg_date VARCHAR(20) NOT NULL DEFAULT '',
		usage_count INT(11) NOT NULL DEFAULT 0,
		incident_count INT(11) NOT NULL DEFAULT 0,
		safety_status VARCHAR(32) NOT NULL DEFAULT 'verified',
		next_inspect_date VARCHAR(20) NOT NULL DEFAULT '',
		notes TEXT NULL,
		created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
		PRIMARY KEY (id),
		UNIQUE KEY serial_code (serial_code),
		KEY user_id (user_id)
	) {$charset};";

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( $sql );
}

/**
 * Sinh hộ chiếu thiết bị tự động khi đơn hàng WooCommerce hoàn tất/đang xử lý.
 *
 * @param int $order_id ID đơn hàng.
 */
function summitpro_lab_issue_passports_for_order( $order_id ) {
	if ( ! function_exists( 'wc_get_order' ) ) {
		return;
	}
	summitpro_lab_ensure_passport_table();
	global $wpdb;
	$table = $wpdb->prefix . 'summitpro_passports';

	$order = wc_get_order( $order_id );
	if ( ! $order ) {
		return;
	}
	$user_id = (int) $order->get_user_id();

	foreach ( $order->get_items() as $item ) {
		$pid  = (int) $item->get_product_id();
		$prod = $pid ? wc_get_product( $pid ) : null;
		if ( ! $prod ) {
			continue;
		}
		$specs = summitpro_lab_extract_product_specs( $prod );
		if ( 'Standard Outdoor' === $specs['safety_std'] ) {
			continue;
		}
		$serial = sprintf( 'SP-%d-%d-%s', $order_id, $pid, strtoupper( substr( md5( $order_id . ':' . $pid ), 0, 4 ) ) );
		$exists = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE serial_code = %s", $serial ) );
		if ( $exists ) {
			continue;
		}
		$wpdb->insert(
			$table,
			array(
				'user_id'           => $user_id,
				'order_id'          => $order_id,
				'product_id'        => $pid,
				'product_name'      => $prod->get_name(),
				'serial_code'       => $serial,
				'mfg_date'          => gmdate( 'Y-m-d' ),
				'usage_count'       => 0,
				'incident_count'    => 0,
				'safety_status'     => 'verified',
				'next_inspect_date' => gmdate( 'Y-m-d', strtotime( '+6 months' ) ),
				'notes'             => 'Chuẩn ' . $specs['safety_std'],
			),
			array( '%d', '%d', '%d', '%s', '%s', '%s', '%d', '%d', '%s', '%s', '%s' )
		);
	}
}
add_action( 'woocommerce_order_status_processing', 'summitpro_lab_issue_passports_for_order' );
add_action( 'woocommerce_order_status_completed', 'summitpro_lab_issue_passports_for_order' );

/**
 * Tạo SVG QR code định danh trực quan dựa trên mã serial (không phụ thuộc API ngoài).
 *
 * @param string $code Mã serial.
 * @return string SVG markup.
 */
function summitpro_lab_render_serial_qr_svg( $code ) {
	$hash  = md5( $code );
	$cells = '';
	$size  = 7;
	for ( $r = 0; $r < $size; $r++ ) {
		for ( $c = 0; $c < $size; $c++ ) {
			$is_corner = ( $r < 2 && $c < 2 ) || ( $r < 2 && $c > 4 ) || ( $r > 4 && $c < 2 );
			$idx       = ( $r * $size + $c ) % strlen( $hash );
			$on        = $is_corner || ( hexdec( $hash[ $idx ] ) % 2 === 0 );
			if ( $on ) {
				$x      = 6 + $c * 6;
				$y      = 6 + $r * 6;
				$cells .= '<rect x="' . $x . '" y="' . $y . '" width="5" height="5" rx="1" fill="currentColor"/>';
			}
		}
	}
	return '<svg class="sp-lab-qr-svg" viewBox="0 0 54 54" width="54" height="54" aria-label="QR ' . esc_attr( $code ) . '">' . $cells . '</svg>';
}

/**
 * REST API tra cứu & cập nhật nhật ký kiểm định hộ chiếu thiết bị.
 */
function summitpro_lab_register_passport_routes() {
	register_rest_route(
		'summitpro-lab/v1',
		'/passport/lookup',
		array(
			'methods'             => 'GET',
			'callback'            => function( WP_REST_Request $req ) {
				summitpro_lab_ensure_passport_table();
				global $wpdb;
				$table  = $wpdb->prefix . 'summitpro_passports';
				$serial = strtoupper( sanitize_text_field( (string) $req->get_param( 'serial' ) ) );
				if ( '' === $serial ) {
					return new WP_REST_Response( array( 'error' => 'Vui lòng nhập mã Serial.' ), 400 );
				}
				$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE serial_code = %s", $serial ), ARRAY_A );
				if ( ! $row ) {
					return new WP_REST_Response( array( 'error' => 'Không tìm thấy hộ chiếu cho mã Serial này.' ), 404 );
				}
				$row['qr_svg'] = summitpro_lab_render_serial_qr_svg( $row['serial_code'] );
				return new WP_REST_Response( $row, 200 );
			},
			'permission_callback' => '__return_true',
		)
	);

	register_rest_route(
		'summitpro-lab/v1',
		'/passport/register',
		array(
			'methods'             => 'POST',
			'callback'            => function( WP_REST_Request $req ) {
				summitpro_lab_ensure_passport_table();
				global $wpdb;
				$table = $wpdb->prefix . 'summitpro_passports';

				$pid      = absint( $req->get_param( 'product_id' ) );
				$mfg_date = sanitize_text_field( (string) $req->get_param( 'mfg_date' ) ?: gmdate( 'Y-m-d' ) );
				$prod     = $pid && function_exists( 'wc_get_product' ) ? wc_get_product( $pid ) : null;
				$pname    = $prod ? $prod->get_name() : sanitize_text_field( (string) $req->get_param( 'product_name' ) );
				if ( '' === trim( $pname ) ) {
					return new WP_REST_Response( array( 'error' => 'Vui lòng chọn hoặc nhập tên thiết bị.' ), 400 );
				}

				$serial = 'SP-PASS-' . strtoupper( wp_generate_password( 6, false, false ) );
				$next   = gmdate( 'Y-m-d', strtotime( '+6 months' ) );

				$ok = $wpdb->insert(
					$table,
					array(
						'user_id'           => get_current_user_id(),
						'order_id'          => 0,
						'product_id'        => $pid,
						'product_name'      => $pname,
						'serial_code'       => $serial,
						'mfg_date'          => $mfg_date,
						'usage_count'       => 0,
						'incident_count'    => 0,
						'safety_status'     => 'verified',
						'next_inspect_date' => $next,
						'notes'             => 'Đăng ký kiểm định định kỳ UIAA / CE EN',
					),
					array( '%d', '%d', '%d', '%s', '%s', '%s', '%d', '%d', '%s', '%s', '%s' )
				);

				if ( ! $ok ) {
					return new WP_REST_Response( array( 'error' => 'Không thể tạo hộ chiếu mới.' ), 500 );
				}

				$row           = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE serial_code = %s", $serial ), ARRAY_A );
				$row['qr_svg'] = summitpro_lab_render_serial_qr_svg( $serial );
				return new WP_REST_Response( $row, 200 );
			},
			'permission_callback' => function() {
				return wp_verify_nonce( sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_WP_NONCE'] ?? '' ) ), 'wp_rest' );
			},
		)
	);

	register_rest_route(
		'summitpro-lab/v1',
		'/passport/log',
		array(
			'methods'             => 'POST',
			'callback'            => function( WP_REST_Request $req ) {
				summitpro_lab_ensure_passport_table();
				global $wpdb;
				$table  = $wpdb->prefix . 'summitpro_passports';
				$serial = strtoupper( sanitize_text_field( (string) $req->get_param( 'serial' ) ) );
				$type   = sanitize_key( (string) $req->get_param( 'event_type' ) );

				$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE serial_code = %s", $serial ), ARRAY_A );
				if ( ! $row ) {
					return new WP_REST_Response( array( 'error' => 'Không tìm thấy mã Serial.' ), 404 );
				}

				$usage     = (int) $row['usage_count'];
				$incidents = (int) $row['incident_count'];
				$status    = $row['safety_status'];

				if ( 'incident' === $type ) {
					$incidents++;
					$status = 'inspect_required';
				} else {
					$usage++;
					if ( $usage >= 30 && 'verified' === $status ) {
						$status = 'due_soon';
					}
				}

				$wpdb->update(
					$table,
					array(
						'usage_count'    => $usage,
						'incident_count' => $incidents,
						'safety_status'  => $status,
					),
					array( 'id' => (int) $row['id'] ),
					array( '%d', '%d', '%s' ),
					array( '%d' )
				);

				$updated           = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", (int) $row['id'] ), ARRAY_A );
				$updated['qr_svg'] = summitpro_lab_render_serial_qr_svg( $serial );
				return new WP_REST_Response( $updated, 200 );
			},
			'permission_callback' => function() {
				return wp_verify_nonce( sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_WP_NONCE'] ?? '' ) ), 'wp_rest' );
			},
		)
	);
}
add_action( 'rest_api_init', 'summitpro_lab_register_passport_routes' );

/**
 * Shortcode [summitpro_passport]
 */
function summitpro_lab_passport_shortcode() {
	summitpro_lab_enqueue_assets();
	$catalog = summitpro_lab_get_catalog_items();

	ob_start();
	?>
	<section class="sp-lab-card" id="summitpro-passport-app">
		<div class="sp-lab-head">
			<span class="sp-lab-badge">GEAR SAFETY PASSPORT</span>
			<h3>Hộ Chiếu Thiết Bị An Toàn &amp; Nhắc Kiểm Định UIAA/CE</h3>
			<p>Tra cứu mã Serial/QR, đăng ký ngày sản xuất cho thiết bị bảo hộ cá nhân (PPE) và ghi nhận số lần dùng / sự cố rơi ngã.</p>
		</div>

		<div class="sp-lab-passport-cols">
			<div class="sp-lab-subpanel">
				<h4>1. Tra cứu &amp; Ghi nhật ký theo Serial</h4>
				<div class="sp-lab-inline-form">
					<input type="text" id="sp-pass-lookup-input" placeholder="Nhập mã Serial (VD: SP-PASS-XXXXXX)">
					<button type="button" class="sp-lab-btn-secondary" id="sp-pass-lookup-btn">Tra cứu</button>
				</div>
				<div id="sp-pass-result" class="sp-pass-card-view"></div>
			</div>

			<div class="sp-lab-subpanel">
				<h4>2. Cấp Hộ chiếu mới cho Thiết bị</h4>
				<label class="sp-lab-field">
					<span>Chọn thiết bị trong danh mục SummitPro</span>
					<select id="sp-pass-product">
						<?php foreach ( $catalog as $item ) : ?>
							<option value="<?php echo esc_attr( $item['id'] ); ?>">
								<?php echo esc_html( $item['name'] . ' [' . $item['safety_std'] . ']' ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</label>
				<label class="sp-lab-field">
					<span>Ngày sản xuất / Mua hàng</span>
					<input type="date" id="sp-pass-mfg" value="<?php echo esc_attr( gmdate( 'Y-m-d' ) ); ?>">
				</label>
				<button type="button" class="sp-lab-btn-primary" id="sp-pass-create-btn">🪪 Cấp mã Serial &amp; QR kiểm định</button>
			</div>
		</div>
	</section>
	<?php
	return ob_get_clean();
}
add_shortcode( 'summitpro_passport', 'summitpro_lab_passport_shortcode' );

/**
 * Gắn tab "Hộ chiếu Thiết bị" vào WooCommerce My Account.
 */
function summitpro_lab_add_my_account_endpoint() {
	add_rewrite_endpoint( 'gear-passport', EP_ROOT | EP_PAGES );
}
add_action( 'init', 'summitpro_lab_add_my_account_endpoint' );

function summitpro_lab_my_account_menu_item( $items ) {
	$new = array();
	foreach ( $items as $key => $label ) {
		if ( 'customer-logout' === $key ) {
			$new['gear-passport'] = 'Hộ chiếu Thiết bị';
		}
		$new[ $key ] = $label;
	}
	return $new;
}
add_filter( 'woocommerce_account_menu_items', 'summitpro_lab_my_account_menu_item' );

function summitpro_lab_my_account_content() {
	echo summitpro_lab_passport_shortcode(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}
add_action( 'woocommerce_account_gear-passport_endpoint', 'summitpro_lab_my_account_content' );
