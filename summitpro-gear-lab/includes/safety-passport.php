<?php
/**
 * Tính năng 3: Gear Safety Passport (Hộ chiếu thiết bị, Quét QR Camera, Bảo hành & Nhắc kiểm định)
 * - Bảng riêng: {$wpdb->prefix}summitpro_passports
 * - Shortcode: [summitpro_passport]
 * - WooCommerce My Account endpoint: /my-account/gear-passport/
 * - Trang tra cứu công khai qua QR: ?serial=SP-PASS-XXXXXX
 *
 * @package SummitPro_Gear_Lab
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tạo / nâng cấp an toàn bảng lưu hộ chiếu thiết bị (không sửa bảng lõi WordPress).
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
		gear_category VARCHAR(32) NOT NULL DEFAULT 'ppe',
		serial_code VARCHAR(64) NOT NULL DEFAULT '',
		mfg_date VARCHAR(20) NOT NULL DEFAULT '',
		warranty_months INT(11) NOT NULL DEFAULT 24,
		warranty_end_date VARCHAR(20) NOT NULL DEFAULT '',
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

	// Bổ sung cột mới nếu bảng đã tồn tại từ phiên bản trước.
	$cols = $wpdb->get_col( "SHOW COLUMNS FROM {$table}", 0 ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	if ( is_array( $cols ) ) {
		if ( ! in_array( 'gear_category', $cols, true ) ) {
			$wpdb->query( "ALTER TABLE {$table} ADD COLUMN gear_category VARCHAR(32) NOT NULL DEFAULT 'ppe' AFTER product_name" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}
		if ( ! in_array( 'warranty_months', $cols, true ) ) {
			$wpdb->query( "ALTER TABLE {$table} ADD COLUMN warranty_months INT(11) NOT NULL DEFAULT 24 AFTER mfg_date" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}
		if ( ! in_array( 'warranty_end_date', $cols, true ) ) {
			$wpdb->query( "ALTER TABLE {$table} ADD COLUMN warranty_end_date VARCHAR(20) NOT NULL DEFAULT '' AFTER warranty_months" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}
	}
}

/**
 * Phân loại sản phẩm thuộc nhóm PPE (bắt buộc kiểm định UIAA/CE) hay Phụ kiện / Trang phục.
 *
 * @param WC_Product|null $prod Sản phẩm WooCommerce.
 * @param string          $fallback_name Tên sản phẩm dự phòng.
 * @return array{category:string,safety_std:string,default_warranty:int}
 */
function summitpro_lab_classify_passport_product( $prod, $fallback_name = '' ) {
	$name  = $prod ? $prod->get_name() : $fallback_name;
	$lower = mb_strtolower( (string) $name, 'UTF-8' );
	$specs = ( $prod && function_exists( 'summitpro_lab_extract_product_specs' ) )
		? summitpro_lab_extract_product_specs( $prod )
		: array( 'safety_std' => 'Standard Outdoor' );

	$std    = $specs['safety_std'] ?? 'Standard Outdoor';
	$is_ppe = ( 'Standard Outdoor' !== $std ) ||
		false !== strpos( $lower, 'dây' ) ||
		false !== strpos( $lower, 'đai' ) ||
		false !== strpos( $lower, 'carabiner' ) ||
		false !== strpos( $lower, 'móc khóa' ) ||
		false !== strpos( $lower, 'hãm' ) ||
		false !== strpos( $lower, 'bát số 8' ) ||
		false !== strpos( $lower, 'mũ bảo hiểm' ) ||
		false !== strpos( $lower, 'crampon' ) ||
		false !== strpos( $lower, 'rìu' );

	return array(
		'category'         => $is_ppe ? 'ppe' : 'accessory',
		'safety_std'       => $is_ppe && 'Standard Outdoor' === $std ? 'UIAA / CE EN' : $std,
		'default_warranty' => $is_ppe ? 24 : 12,
	);
}

/**
 * Lấy URL tra cứu công khai qua QR cho 1 mã serial.
 *
 * @param string $serial Mã serial.
 * @return string
 */
function summitpro_lab_get_passport_public_url( $serial ) {
	return add_query_arg( 'serial', rawurlencode( strtoupper( $serial ) ), home_url( '/gear-lab/' ) );
}

/**
 * Tạo SVG QR code dự phòng phía server (nền trắng sắc nét, JS phía client sẽ nâng cấp thành QR Matrix chuẩn scan được).
 *
 * @param string $code Mã serial.
 * @return string SVG markup.
 */
function summitpro_lab_render_serial_qr_svg( $code ) {
	$hash  = md5( $code );
	$cells = '';
	$size  = 9;
	for ( $r = 0; $r < $size; $r++ ) {
		for ( $c = 0; $c < $size; $c++ ) {
			$is_corner = ( $r < 3 && $c < 3 ) || ( $r < 3 && $c > 5 ) || ( $r > 5 && $c < 3 );
			$idx       = ( $r * $size + $c ) % strlen( $hash );
			$on        = $is_corner || ( hexdec( $hash[ $idx ] ) % 2 === 0 );
			if ( $on ) {
				$x      = 6 + $c * 6;
				$y      = 6 + $r * 6;
				$cells .= '<rect x="' . $x . '" y="' . $y . '" width="5" height="5" rx="1" fill="#0f172a"/>';
			}
		}
	}
	return '<svg class="sp-lab-qr-svg" viewBox="0 0 66 66" width="96" height="96" aria-label="QR ' . esc_attr( $code ) . '"><rect width="66" height="66" rx="6" fill="#ffffff"/>' . $cells . '</svg>';
}

/**
 * Làm giàu dữ liệu hộ chiếu (ảnh thật, hạn bảo hành, số ngày còn lại, trạng thái màu) & lọc quyền riêng tư.
 *
 * @param array $row Bản ghi DB.
 * @return array
 */
function summitpro_lab_enrich_passport_row( $row ) {
	$pid   = isset( $row['product_id'] ) ? absint( $row['product_id'] ) : 0;
	$prod  = ( $pid && function_exists( 'wc_get_product' ) ) ? wc_get_product( $pid ) : null;
	$class = summitpro_lab_classify_passport_product( $prod, $row['product_name'] ?? '' );

	$gear_cat = ! empty( $row['gear_category'] ) ? $row['gear_category'] : $class['category'];
	$w_months = isset( $row['warranty_months'] ) && (int) $row['warranty_months'] > 0 ? (int) $row['warranty_months'] : $class['default_warranty'];
	$mfg_date = ! empty( $row['mfg_date'] ) ? $row['mfg_date'] : gmdate( 'Y-m-d' );
	$mfg_ts   = strtotime( $mfg_date ) ?: time();

	$w_end_date = ! empty( $row['warranty_end_date'] )
		? $row['warranty_end_date']
		: gmdate( 'Y-m-d', strtotime( '+' . $w_months . ' months', $mfg_ts ) );
	$w_end_ts   = strtotime( $w_end_date ) ?: $mfg_ts;
	$days_left  = (int) floor( ( $w_end_ts - time() ) / DAY_IN_SECONDS );

	$next_inspect = ! empty( $row['next_inspect_date'] ) ? $row['next_inspect_date'] : '';
	if ( 'ppe' === $gear_cat && '' === $next_inspect ) {
		$next_inspect = gmdate( 'Y-m-d', strtotime( '+6 months', $mfg_ts ) );
	}
	$inspect_days_left = $next_inspect ? (int) floor( ( strtotime( $next_inspect ) - time() ) / DAY_IN_SECONDS ) : 999;

	$incidents = (int) ( $row['incident_count'] ?? 0 );
	$status    = $row['safety_status'] ?? 'verified';

	if ( 'inspect_required' === $status || $incidents > 0 || ( 'ppe' === $gear_cat && $inspect_days_left < 0 ) ) {
		$status_code  = 'danger';
		$status_label = 'Ngừng sử dụng — có sự cố rơi ngã / Hết hạn kiểm định';
	} elseif ( 'due_soon' === $status || ( 'ppe' === $gear_cat && $inspect_days_left <= 30 ) || ( $days_left > 0 && $days_left <= 30 ) ) {
		$status_code  = 'warning';
		$status_label = 'Sắp đến hạn kiểm định / bảo hành';
	} elseif ( $days_left < 0 ) {
		$status_code  = 'warning';
		$status_label = 'Hết hạn bảo hành (kiểm tra định kỳ)';
	} else {
		$status_code  = 'safe';
		$status_label = 'An toàn / Còn bảo hành';
	}

	$placeholder = function_exists( 'wc_placeholder_img_src' ) ? wc_placeholder_img_src( 'thumbnail' ) : '';
	$img_url     = '';
	if ( $prod && $prod->get_image_id() ) {
		$img_url = wp_get_attachment_image_url( $prod->get_image_id(), 'medium' ) ?: wp_get_attachment_image_url( $prod->get_image_id(), 'thumbnail' );
	}

	$current_uid = get_current_user_id();
	$row_uid     = (int) ( $row['user_id'] ?? 0 );
	$can_log     = is_user_logged_in() && ( current_user_can( 'manage_options' ) || 0 === $row_uid || $row_uid === $current_uid );

	// Bảo vệ quyền riêng tư: không trả user_id, order_id, email/SĐT khi chưa đăng nhập đúng chủ sở hữu.
	return array(
		'product_id'         => $pid,
		'product_name'       => $row['product_name'] ?? '',
		'product_image'      => $img_url ?: $placeholder,
		'product_url'        => $prod ? get_permalink( $pid ) : '',
		'gear_category'      => $gear_cat,
		'category_label'     => 'ppe' === $gear_cat ? 'PPE Kiểm định bắt buộc' : 'Phụ kiện / Bảo hành',
		'safety_std'         => $class['safety_std'],
		'serial_code'        => $row['serial_code'] ?? '',
		'mfg_date'           => $mfg_date,
		'warranty_months'    => $w_months,
		'warranty_end_date'  => $w_end_date,
		'warranty_days_left' => $days_left,
		'next_inspect_date'  => 'ppe' === $gear_cat ? $next_inspect : '',
		'usage_count'        => (int) ( $row['usage_count'] ?? 0 ),
		'incident_count'     => $incidents,
		'safety_status'      => $status,
		'status_code'        => $status_code,
		'status_label'       => $status_label,
		'public_url'         => summitpro_lab_get_passport_public_url( $row['serial_code'] ?? '' ),
		'qr_svg'             => summitpro_lab_render_serial_qr_svg( $row['serial_code'] ?? '' ),
		'can_log'            => $can_log,
	);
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
		$class  = summitpro_lab_classify_passport_product( $prod );
		$serial = sprintf( 'SP-%d-%d-%s', $order_id, $pid, strtoupper( substr( md5( $order_id . ':' . $pid ), 0, 4 ) ) );
		$exists = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE serial_code = %s", $serial ) );
		if ( $exists ) {
			continue;
		}
		$mfg_date = gmdate( 'Y-m-d' );
		$w_months = $class['default_warranty'];
		$w_end    = gmdate( 'Y-m-d', strtotime( '+' . $w_months . ' months' ) );
		$next_ins = 'ppe' === $class['category'] ? gmdate( 'Y-m-d', strtotime( '+6 months' ) ) : '';

		$wpdb->insert(
			$table,
			array(
				'user_id'           => $user_id,
				'order_id'          => $order_id,
				'product_id'        => $pid,
				'product_name'      => $prod->get_name(),
				'gear_category'     => $class['category'],
				'serial_code'       => $serial,
				'mfg_date'          => $mfg_date,
				'warranty_months'   => $w_months,
				'warranty_end_date' => $w_end,
				'usage_count'       => 0,
				'incident_count'    => 0,
				'safety_status'     => 'verified',
				'next_inspect_date' => $next_ins,
				'notes'             => 'Chuẩn ' . $class['safety_std'],
			),
			array( '%d', '%d', '%d', '%s', '%s', '%s', '%s', '%d', '%s', '%d', '%d', '%s', '%s', '%s' )
		);
	}
}
add_action( 'woocommerce_order_status_processing', 'summitpro_lab_issue_passports_for_order' );
add_action( 'woocommerce_order_status_completed', 'summitpro_lab_issue_passports_for_order' );

/**
 * REST API tra cứu, cấp mới & cập nhật nhật ký kiểm định hộ chiếu thiết bị.
 */
function summitpro_lab_register_passport_routes() {
	register_rest_route(
		'summitpro-lab/v1',
		'/passport/lookup',
		array(
			'methods'             => 'GET',
			'callback'            => function ( WP_REST_Request $req ) {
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
				return new WP_REST_Response( summitpro_lab_enrich_passport_row( $row ), 200 );
			},
			'permission_callback' => '__return_true',
		)
	);

	register_rest_route(
		'summitpro-lab/v1',
		'/passport/register',
		array(
			'methods'             => 'POST',
			'callback'            => function ( WP_REST_Request $req ) {
				summitpro_lab_ensure_passport_table();
				global $wpdb;
				$table = $wpdb->prefix . 'summitpro_passports';

				$pid      = absint( $req->get_param( 'product_id' ) );
				$mfg_date = sanitize_text_field( (string) $req->get_param( 'mfg_date' ) ?: gmdate( 'Y-m-d' ) );
				$mfg_ts   = strtotime( $mfg_date ) ?: time();
				$mfg_date = gmdate( 'Y-m-d', $mfg_ts );

				$prod  = $pid && function_exists( 'wc_get_product' ) ? wc_get_product( $pid ) : null;
				$pname = $prod ? $prod->get_name() : sanitize_text_field( (string) $req->get_param( 'product_name' ) );
				if ( '' === trim( $pname ) ) {
					return new WP_REST_Response( array( 'error' => 'Vui lòng chọn thiết bị hợp lệ.' ), 400 );
				}

				$class    = summitpro_lab_classify_passport_product( $prod, $pname );
				$w_months = absint( $req->get_param( 'warranty_months' ) );
				if ( $w_months < 1 || $w_months > 60 ) {
					$w_months = $class['default_warranty'];
				}

				$serial   = 'SP-PASS-' . strtoupper( wp_generate_password( 6, false, false ) );
				$w_end    = gmdate( 'Y-m-d', strtotime( '+' . $w_months . ' months', $mfg_ts ) );
				$next_ins = 'ppe' === $class['category'] ? gmdate( 'Y-m-d', strtotime( '+6 months', $mfg_ts ) ) : '';

				$ok = $wpdb->insert(
					$table,
					array(
						'user_id'           => get_current_user_id(),
						'order_id'          => 0,
						'product_id'        => $pid,
						'product_name'      => $pname,
						'gear_category'     => $class['category'],
						'serial_code'       => $serial,
						'mfg_date'          => $mfg_date,
						'warranty_months'   => $w_months,
						'warranty_end_date' => $w_end,
						'usage_count'       => 0,
						'incident_count'    => 0,
						'safety_status'     => 'verified',
						'next_inspect_date' => $next_ins,
						'notes'             => 'ppe' === $class['category'] ? 'Kiểm định định kỳ UIAA / CE EN' : 'Bảo hành chính hãng SummitPro',
					),
					array( '%d', '%d', '%d', '%s', '%s', '%s', '%s', '%d', '%s', '%d', '%d', '%s', '%s', '%s' )
				);

				if ( ! $ok ) {
					return new WP_REST_Response( array( 'error' => 'Không thể tạo hộ chiếu mới.' ), 500 );
				}

				$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE serial_code = %s", $serial ), ARRAY_A );
				return new WP_REST_Response( summitpro_lab_enrich_passport_row( $row ), 200 );
			},
			'permission_callback' => function () {
				return wp_verify_nonce( sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_WP_NONCE'] ?? '' ) ), 'wp_rest' );
			},
		)
	);

	register_rest_route(
		'summitpro-lab/v1',
		'/passport/log',
		array(
			'methods'             => 'POST',
			'callback'            => function ( WP_REST_Request $req ) {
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

				$updated = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", (int) $row['id'] ), ARRAY_A );
				return new WP_REST_Response( summitpro_lab_enrich_passport_row( $updated ), 200 );
			},
			'permission_callback' => function () {
				return wp_verify_nonce( sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_WP_NONCE'] ?? '' ) ), 'wp_rest' );
			},
		)
	);
}
add_action( 'rest_api_init', 'summitpro_lab_register_passport_routes' );

/**
 * Trang tra cứu công khai qua QR (?serial=SP-PASS-XXXXXX):
 * - Chạy trước auth gate (priority 0) để khách quét QR bằng điện thoại xem ngay không cần đăng nhập.
 * - Tuyệt đối không lộ email/SĐT/tên chủ sở hữu.
 */
function summitpro_lab_public_serial_lookup_page() {
	if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || ! isset( $_GET['serial'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}
	$raw_serial = strtoupper( sanitize_text_field( wp_unslash( $_GET['serial'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( '' === $raw_serial || ! preg_match( '/^SP-[A-Z0-9\-]{4,40}$/', $raw_serial ) ) {
		return;
	}
	// Nếu đang ở trong /my-account/gear-passport/ khi đã đăng nhập, để JS tự điền và hiển thị trong app.
	if ( is_user_logged_in() && function_exists( 'is_account_page' ) && is_account_page() ) {
		return;
	}

	summitpro_lab_ensure_passport_table();
	global $wpdb;
	$table = $wpdb->prefix . 'summitpro_passports';
	$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE serial_code = %s", $raw_serial ), ARRAY_A );
	$data  = $row ? summitpro_lab_enrich_passport_row( $row ) : null;

	nocache_headers();
	status_header( $data ? 200 : 404 );
	?><!DOCTYPE html>
	<html lang="vi">
	<head>
		<meta charset="utf-8">
		<meta name="viewport" content="width=device-width, initial-scale=1">
		<title><?php echo esc_html( $data ? ( $data['serial_code'] . ' — Hộ Chiếu Thiết Bị SummitPro' ) : 'Không tìm thấy Hộ chiếu Thiết bị' ); ?></title>
		<style>
			:root { color-scheme: dark light; }
			body { margin: 0; font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif; background: #0b1622; color: #f8fafc; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 18px; }
			.sp-pub-card { width: 100%; max-width: 480px; background: #102030; border: 1px solid rgba(148,163,184,0.28); border-radius: 18px; padding: 22px; box-shadow: 0 20px 44px rgba(0,0,0,0.4); }
			.sp-pub-top { display: flex; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 14px; }
			.sp-pub-brand { font-weight: 900; letter-spacing: 0.5px; color: #ff6b1a; font-size: 14px; }
			.sp-pub-cat { font-size: 11px; font-weight: 800; padding: 4px 10px; border-radius: 999px; background: rgba(255,107,26,0.18); color: #fdba74; border: 1px solid rgba(255,107,26,0.4); }
			.sp-pub-head { display: flex; gap: 14px; align-items: center; margin-bottom: 16px; }
			.sp-pub-thumb { width: 72px; height: 72px; border-radius: 12px; object-fit: contain; background: #ffffff; padding: 4px; flex-shrink: 0; }
			.sp-pub-title { margin: 0 0 4px; font-size: 17px; font-weight: 800; line-height: 1.35; }
			.sp-pub-serial { font-family: ui-monospace, Consolas, monospace; font-size: 13px; color: #94a3b8; }
			.sp-pub-status { padding: 10px 14px; border-radius: 12px; font-weight: 800; font-size: 13.5px; margin-bottom: 14px; }
			.sp-pub-status.is-safe { background: rgba(16,185,129,0.16); border: 1px solid rgba(16,185,129,0.5); color: #6ee7b7; }
			.sp-pub-status.is-warning { background: rgba(245,158,11,0.18); border: 1px solid rgba(245,158,11,0.55); color: #fde68a; }
			.sp-pub-status.is-danger { background: rgba(239,68,68,0.2); border: 1px solid rgba(239,68,68,0.6); color: #fca5a5; }
			.sp-pub-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; font-size: 13px; }
			.sp-pub-cell { background: rgba(15,23,42,0.55); padding: 10px 12px; border-radius: 10px; border: 1px solid rgba(148,163,184,0.16); }
			.sp-pub-cell span { display: block; font-size: 11px; color: #94a3b8; margin-bottom: 3px; }
			.sp-pub-foot { margin-top: 16px; padding-top: 12px; border-top: 1px solid rgba(148,163,184,0.2); display: flex; justify-content: space-between; align-items: center; font-size: 12px; color: #94a3b8; }
			.sp-pub-foot a { color: #ff8a3d; text-decoration: none; font-weight: 700; }
			@media (prefers-color-scheme: light) {
				body { background: #f1f5f9; color: #0f172a; }
				.sp-pub-card { background: #ffffff; box-shadow: 0 12px 30px rgba(15,23,42,0.1); }
				.sp-pub-cell { background: #f8fafc; }
				.sp-pub-status.is-safe { color: #047857; }
				.sp-pub-status.is-warning { color: #b45309; }
				.sp-pub-status.is-danger { color: #b91c1c; }
			}
		</style>
	</head>
	<body>
		<main class="sp-pub-card">
			<div class="sp-pub-top">
				<span class="sp-pub-brand">SUMMITPRO • GEAR SAFETY PASSPORT</span>
				<?php if ( $data ) : ?>
					<span class="sp-pub-cat"><?php echo esc_html( $data['category_label'] ); ?></span>
				<?php endif; ?>
			</div>

			<?php if ( ! $data ) : ?>
				<h1 style="font-size:18px;margin:0 0 8px;">Không tìm thấy mã Serial: <?php echo esc_html( $raw_serial ); ?></h1>
				<p style="font-size:13.5px;color:#94a3b8;margin:0;">Mã hộ chiếu thiết bị không tồn tại hoặc chưa được đăng ký trên hệ thống SummitPro.</p>
			<?php else : ?>
				<div class="sp-pub-head">
					<img class="sp-pub-thumb" src="<?php echo esc_url( $data['product_image'] ); ?>" alt="<?php echo esc_attr( $data['product_name'] ); ?>">
					<div>
						<h1 class="sp-pub-title"><?php echo esc_html( $data['product_name'] ); ?></h1>
						<div class="sp-pub-serial">Serial: <?php echo esc_html( $data['serial_code'] ); ?></div>
					</div>
				</div>

				<div class="sp-pub-status is-<?php echo esc_attr( $data['status_code'] ); ?>">
					<?php echo esc_html( $data['status_label'] ); ?>
				</div>

				<div class="sp-pub-grid">
					<div class="sp-pub-cell"><span>Chuẩn an toàn</span><strong><?php echo esc_html( $data['safety_std'] ); ?></strong></div>
					<div class="sp-pub-cell"><span>Ngày sản xuất / Mua</span><strong><?php echo esc_html( $data['mfg_date'] ); ?></strong></div>
					<div class="sp-pub-cell"><span>Hạn bảo hành (<?php echo esc_html( (string) $data['warranty_months'] ); ?> tháng)</span><strong><?php echo esc_html( $data['warranty_end_date'] ); ?></strong></div>
					<div class="sp-pub-cell">
						<span><?php echo 'ppe' === $data['gear_category'] ? 'Kiểm định tiếp theo' : 'Loại thiết bị'; ?></span>
						<strong><?php echo 'ppe' === $data['gear_category'] ? esc_html( $data['next_inspect_date'] ) : 'Phụ kiện / Trang phục'; ?></strong>
					</div>
					<div class="sp-pub-cell"><span>Số lần sử dụng</span><strong><?php echo esc_html( (string) $data['usage_count'] ); ?> lần</strong></div>
					<div class="sp-pub-cell"><span>Sự cố rơi ngã</span><strong><?php echo esc_html( (string) $data['incident_count'] ); ?> lần</strong></div>
				</div>
			<?php endif; ?>

			<div class="sp-pub-foot">
				<span>Tra cứu công khai bảo mật (ẩn dữ liệu cá nhân)</span>
				<a href="<?php echo esc_url( home_url( '/my-account/gear-passport/' ) ); ?>">Quản lý tài khoản →</a>
			</div>
		</main>
	</body>
	</html>
	<?php
	exit;
}
add_action( 'template_redirect', 'summitpro_lab_public_serial_lookup_page', 0 );

/**
 * Shortcode [summitpro_passport]
 */
function summitpro_lab_passport_shortcode() {
	summitpro_lab_enqueue_assets();

	$ppe_items = array();
	$acc_items = array();

	if ( function_exists( 'wc_get_products' ) ) {
		$all_prods = wc_get_products(
			array(
				'status'  => 'publish',
				'limit'   => -1,
				'orderby' => 'title',
				'order'   => 'ASC',
			)
		);
		foreach ( $all_prods as $p ) {
			if ( ! $p instanceof WC_Product ) {
				continue;
			}
			$class = summitpro_lab_classify_passport_product( $p );
			$entry = array(
				'id'       => $p->get_id(),
				'name'     => $p->get_name(),
				'std'      => $class['safety_std'],
				'category' => $class['category'],
				'warranty' => $class['default_warranty'],
			);
			if ( 'ppe' === $class['category'] ) {
				$ppe_items[] = $entry;
			} else {
				$acc_items[] = $entry;
			}
		}
	}

	$prefill_serial = isset( $_GET['serial'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_GET['serial'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

	ob_start();
	?>
	<section class="sp-lab-card" id="summitpro-passport-app" data-prefill-serial="<?php echo esc_attr( $prefill_serial ); ?>">
		<div class="sp-lab-head">
			<span class="sp-lab-badge">GEAR SAFETY PASSPORT</span>
			<h3>Hộ Chiếu Thiết Bị An Toàn &amp; Nhắc Kiểm Định UIAA/CE</h3>
			<p>Tra cứu / Quét QR mã Serial, quản lý thời hạn bảo hành, lịch kiểm định định kỳ PPE (+6 tháng) và ghi nhận nhật ký sử dụng.</p>
		</div>

		<div class="sp-lab-passport-cols">
			<div class="sp-lab-subpanel">
				<h4>1. Tra cứu &amp; Quét mã QR</h4>
				<div class="sp-lab-inline-form">
					<input type="text" id="sp-pass-lookup-input" value="<?php echo esc_attr( $prefill_serial ); ?>" placeholder="Nhập mã Serial (VD: SP-PASS-XXXXXX)">
					<button type="button" class="sp-lab-btn-secondary" id="sp-pass-lookup-btn">Tra cứu</button>
					<button type="button" class="sp-lab-btn-secondary" id="sp-pass-scan-btn">📷 Quét QR</button>
				</div>
				<div id="sp-pass-scan-notice" class="sp-pass-notice" hidden></div>
				<div id="sp-pass-result" class="sp-pass-card-view"></div>
			</div>

			<div class="sp-lab-subpanel">
				<h4>2. Cấp Hộ chiếu mới cho Thiết bị</h4>
				<label class="sp-lab-field">
					<span>Chọn thiết bị trong danh mục SummitPro</span>
					<select id="sp-pass-product">
						<?php if ( ! empty( $ppe_items ) ) : ?>
							<optgroup label="Thiết bị bảo hộ PPE (Bắt buộc kiểm định UIAA/CE)">
								<?php foreach ( $ppe_items as $item ) : ?>
									<option value="<?php echo esc_attr( $item['id'] ); ?>" data-cat="ppe" data-warranty="<?php echo esc_attr( $item['warranty'] ); ?>">
										<?php echo esc_html( $item['name'] . ' [' . $item['std'] . ']' ); ?>
									</option>
								<?php endforeach; ?>
							</optgroup>
						<?php endif; ?>
						<?php if ( ! empty( $acc_items ) ) : ?>
							<optgroup label="Trang phục &amp; Phụ kiện (Lưu bảo hành &amp; ngày mua)">
								<?php foreach ( $acc_items as $item ) : ?>
									<option value="<?php echo esc_attr( $item['id'] ); ?>" data-cat="accessory" data-warranty="<?php echo esc_attr( $item['warranty'] ); ?>">
										<?php echo esc_html( $item['name'] ); ?>
									</option>
								<?php endforeach; ?>
							</optgroup>
						<?php endif; ?>
					</select>
				</label>

				<div class="sp-pass-form-grid">
					<label class="sp-lab-field">
						<span>Ngày sản xuất / Mua hàng</span>
						<input type="date" id="sp-pass-mfg" value="<?php echo esc_attr( gmdate( 'Y-m-d' ) ); ?>">
					</label>
					<label class="sp-lab-field">
						<span>Thời hạn bảo hành</span>
						<select id="sp-pass-warranty">
							<option value="6">6 tháng</option>
							<option value="12">12 tháng</option>
							<option value="24" selected>24 tháng (Chuẩn PPE)</option>
							<option value="36">36 tháng</option>
						</select>
					</label>
				</div>

				<button type="button" class="sp-lab-btn-primary" id="sp-pass-create-btn">🪪 Cấp mã Serial &amp; QR kiểm định</button>
			</div>
		</div>

		<!-- Modal Quét QR bằng Camera -->
		<div class="sp-pass-modal" id="sp-pass-qr-modal" hidden role="dialog" aria-modal="true" aria-label="Quét mã QR Hộ chiếu Thiết bị">
			<div class="sp-pass-modal-box">
				<div class="sp-pass-modal-head">
					<strong>📷 Đưa mã QR thiết bị vào khung hình</strong>
					<button type="button" class="sp-lab-btn-secondary" id="sp-pass-scan-close">Đóng ✕</button>
				</div>
				<div class="sp-pass-video-wrap">
					<video id="sp-pass-video" playsinline muted></video>
				</div>
				<p class="sp-pass-modal-hint" id="sp-pass-modal-status">Đang khởi động camera...</p>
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
