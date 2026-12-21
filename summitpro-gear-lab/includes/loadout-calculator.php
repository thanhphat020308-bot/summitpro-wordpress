<?php
/**
 * Tính năng 1: Gear Loadout & Compatibility Check
 * - Shortcode: [summitpro_loadout]
 * - REST API: GET /wp-json/summitpro-lab/v1/loadout
 * - AJAX: wp_ajax_summitpro_lab_add_bundle / nopriv
 *
 * @package SummitPro_Gear_Lab
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Định nghĩa cấu hình các cung đường chuẩn.
 *
 * @return array
 */
function summitpro_lab_get_route_presets() {
	return array(
		'ta-xua' => array(
			'label'       => 'Săn mây Tà Xùa & Lảo Thẩn (2.860m • 2N1Đ)',
			'max_load_kg' => 11.0,
			'required'    => array( 'giay', 'balo', 'ao', 'den', 'gps' ),
			'keywords'    => array( 'giày', 'balo', 'áo', 'đèn', 'gps', 'gậy' ),
		),
		'fansipan' => array(
			'label'       => 'Chinh phục Fansipan / Bạch Mộc (3.143m • 3N2Đ)',
			'max_load_kg' => 14.0,
			'required'    => array( 'giay', 'balo', 'ao', 'leu', 'tui_ngu', 'den', 'so_cuu' ),
			'keywords'    => array( 'giày', 'balo', 'áo', 'lều', 'túi ngủ', 'đèn', 'sơ cứu', 'gậy', 'bếp' ),
		),
		'da-nhan-tao' => array(
			'label'       => 'Leo vách đá tự nhiên / Đá nhân tạo (Kỹ thuật)',
			'max_load_kg' => 8.5,
			'required'    => array( 'day_dong', 'dai', 'carabiner', 'ham', 'mu' ),
			'keywords'    => array( 'dây leo núi động', 'đai', 'carabiner', 'hãm', 'mũ', 'găng' ),
		),
	);
}

/**
 * Phân loại nhanh tên sản phẩm vào nhóm chức năng cốt lõi.
 *
 * @param string $name Tên sản phẩm.
 * @return string
 */
function summitpro_lab_classify_slot( $name ) {
	$l = function_exists( 'mb_strtolower' ) ? mb_strtolower( $name, 'UTF-8' ) : strtolower( $name );
	if ( false !== strpos( $l, 'dây leo núi động' ) || false !== strpos( $l, 'dynamic' ) ) return 'day_dong';
	if ( false !== strpos( $l, 'đai' ) ) return 'dai';
	if ( false !== strpos( $l, 'carabiner' ) || false !== strpos( $l, 'móc' ) ) return 'carabiner';
	if ( false !== strpos( $l, 'hãm' ) || false !== strpos( $l, 'grigri' ) || false !== strpos( $l, 'reverso' ) ) return 'ham';
	if ( false !== strpos( $l, 'mũ' ) ) return 'mu';
	if ( false !== strpos( $l, 'giày' ) ) return 'giay';
	if ( false !== strpos( $l, 'balo' ) ) return 'balo';
	if ( false !== strpos( $l, 'áo' ) ) return 'ao';
	if ( false !== strpos( $l, 'lều' ) ) return 'leu';
	if ( false !== strpos( $l, 'túi ngủ' ) ) return 'tui_ngu';
	if ( false !== strpos( $l, 'đèn' ) ) return 'den';
	if ( false !== strpos( $l, 'sơ cứu' ) ) return 'so_cuu';
	if ( false !== strpos( $l, 'gps' ) ) return 'gps';
	return 'khac';
}

/**
 * Tính toán danh sách gợi ý & cảnh báo tương thích.
 */
function summitpro_lab_compute_loadout( $route_key, $weather, $exp ) {
	$presets = summitpro_lab_get_route_presets();
	if ( ! isset( $presets[ $route_key ] ) ) {
		$route_key = 'ta-xua';
	}
	$preset  = $presets[ $route_key ];
	$catalog = summitpro_lab_get_catalog_items();

	$selected   = array();
	$used_slots = array();

	foreach ( $catalog as $item ) {
		if ( empty( $item['purchasable'] ) || empty( $item['in_stock'] ) ) {
			continue;
		}
		$slot = summitpro_lab_classify_slot( $item['name'] );
		if ( 'khac' === $slot ) {
			continue;
		}
		if ( ! in_array( $slot, $preset['required'], true ) && 'cold_rain' !== $weather ) {
			continue;
		}
		if ( isset( $used_slots[ $slot ] ) ) {
			continue;
		}
		if ( in_array( $slot, $preset['required'], true ) || ( 'cold_rain' === $weather && in_array( $slot, array( 'ao', 'tui_ngu', 'den' ), true ) ) ) {
			$used_slots[ $slot ] = true;
			$item['slot']        = $slot;
			$selected[]          = $item;
		}
	}

	$total_g = 0;
	$total_p = 0;
	$uiaa_cnt = 0;
	foreach ( $selected as $s ) {
		$total_g += (int) $s['weight_g'];
		$total_p += (float) $s['price'];
		if ( false !== strpos( $s['safety_std'], 'UIAA' ) || false !== strpos( $s['safety_std'], 'EN' ) ) {
			$uiaa_cnt++;
		}
	}

	$warnings = array();
	$slot_labels = array(
		'day_dong'  => 'Dây động chuẩn UIAA 101 / EN 892',
		'dai'       => 'Đai an toàn chuẩn UIAA 105',
		'carabiner' => 'Móc Carabiner khóa an toàn UIAA 121',
		'ham'       => 'Thiết bị hãm dây chuẩn UIAA 128',
		'mu'        => 'Mũ bảo hiểm chuẩn UIAA 106',
		'giay'      => 'Giày leo núi / trekking bám đá',
		'balo'      => 'Balo trợ lực phù hợp số ngày',
		'ao'        => 'Áo khoác chống gió/mưa Gore-Tex',
		'leu'       => 'Lều 3–4 mùa chịu gió',
		'tui_ngu'   => 'Túi ngủ giữ nhiệt đúng ngưỡng Comfort',
		'den'       => 'Đèn pin đội đầu chống nước IPX4+',
		'so_cuu'    => 'Bộ sơ cứu y tế sinh tồn',
		'gps'       => 'Thiết bị định vị GPS / SOS',
	);

	foreach ( $preset['required'] as $req ) {
		if ( ! isset( $used_slots[ $req ] ) ) {
			$warnings[] = 'Thiếu nhóm thiết bị cốt lõi trong kho: ' . ( $slot_labels[ $req ] ?? $req );
		}
	}

	$total_kg = round( $total_g / 1000, 2 );
	$max_kg   = (float) $preset['max_load_kg'];
	if ( 'beginner' === $exp ) {
		$max_kg = round( $max_kg * 0.85, 1 );
	}
	if ( $total_kg > $max_kg ) {
		$warnings[] = sprintf( 'Tổng tải trọng (%.2f kg) vượt ngưỡng khuyến nghị cho cấp độ này (≤ %.1f kg). Hãy cân nhắc giảm bớt đồ hoặc chọn phiên bản siêu nhẹ.', $total_kg, $max_kg );
	}
	if ( 'da-nhan-tao' === $route_key && $uiaa_cnt < 3 ) {
		$warnings[] = 'Cung leo kỹ thuật yêu cầu kiểm tra đồng bộ chuẩn UIAA/CE trên dây, đai, móc và thiết bị hãm.';
	}

	return array(
		'route_key'     => $route_key,
		'route_label'   => $preset['label'],
		'weather'       => $weather,
		'exp'           => $exp,
		'items'         => $selected,
		'total_g'       => $total_g,
		'total_kg'      => $total_kg,
		'max_kg'        => $max_kg,
		'total_price'   => $total_p,
		'total_price_f' => function_exists( 'wc_price' ) ? wp_strip_all_tags( wc_price( $total_p ) ) : number_format( $total_p ) . ' đ',
		'warnings'      => $warnings,
		'uiaa_count'    => $uiaa_cnt,
	);
}

/**
 * REST API: GET /wp-json/summitpro-lab/v1/loadout
 */
function summitpro_lab_register_loadout_routes() {
	register_rest_route(
		'summitpro-lab/v1',
		'/loadout',
		array(
			'methods'             => 'GET',
			'callback'            => function( WP_REST_Request $req ) {
				$route   = sanitize_key( (string) $req->get_param( 'route' ) ?: 'ta-xua' );
				$weather = sanitize_key( (string) $req->get_param( 'weather' ) ?: 'cold_rain' );
				$exp     = sanitize_key( (string) $req->get_param( 'exp' ) ?: 'beginner' );
				return new WP_REST_Response( summitpro_lab_compute_loadout( $route, $weather, $exp ), 200 );
			},
			'permission_callback' => '__return_true',
		)
	);
}
add_action( 'rest_api_init', 'summitpro_lab_register_loadout_routes' );

/**
 * AJAX thêm nhiều món từ Gear Loadout vào giỏ hàng chuẩn WooCommerce.
 */
function summitpro_lab_ajax_add_bundle() {
	check_ajax_referer( 'summitpro_lab_ajax', 'nonce' );

	if ( ! function_exists( 'WC' ) ) {
		wp_send_json_error( array( 'message' => 'WooCommerce chưa sẵn sàng.' ), 500 );
	}
	if ( ! WC()->cart && function_exists( 'wc_load_cart' ) ) {
		wc_load_cart();
	}
	if ( ! WC()->cart ) {
		wp_send_json_error( array( 'message' => 'Không thể khởi tạo giỏ hàng.' ), 500 );
	}

	$raw_ids = isset( $_POST['item_ids'] ) ? sanitize_text_field( wp_unslash( $_POST['item_ids'] ) ) : '';
	$ids     = array_filter( array_map( 'absint', explode( ',', $raw_ids ) ) );
	$added   = 0;

	foreach ( $ids as $pid ) {
		$prod = wc_get_product( $pid );
		if ( $prod && 'publish' === $prod->get_status() && $prod->is_purchasable() && $prod->is_in_stock() ) {
			if ( WC()->cart->add_to_cart( $pid, 1 ) ) {
				$added++;
			}
		}
	}

	if ( $added > 0 ) {
		wp_send_json_success(
			array(
				'added'    => $added,
				'cart_url' => wc_get_cart_url(),
				'message'  => sprintf( 'Đã thêm %d thiết bị vào giỏ hàng!', $added ),
			)
		);
	}

	wp_send_json_error( array( 'message' => 'Không có sản phẩm hợp lệ để thêm vào giỏ.' ), 400 );
}
add_action( 'wp_ajax_summitpro_lab_add_bundle', 'summitpro_lab_ajax_add_bundle' );
add_action( 'wp_ajax_nopriv_summitpro_lab_add_bundle', 'summitpro_lab_ajax_add_bundle' );

/**
 * Shortcode [summitpro_loadout]
 */
function summitpro_lab_loadout_shortcode() {
	summitpro_lab_enqueue_assets();
	$initial = summitpro_lab_compute_loadout( 'ta-xua', 'cold_rain', 'beginner' );

	ob_start();
	?>
	<section class="sp-lab-card" id="summitpro-loadout-app" data-initial="<?php echo esc_attr( wp_json_encode( $initial ) ); ?>">
		<div class="sp-lab-head">
			<span class="sp-lab-badge">GEAR LOADOUT &amp; COMPATIBILITY</span>
			<h3>Tính Tải Trọng &amp; Kiểm Tra Tương Thích Thiết Bị</h3>
			<p>Chọn cung đường, thời tiết và kinh nghiệm để tính tổng trọng lượng balo, kiểm tra chuẩn UIAA/CE và phát hiện thiếu món cốt lõi.</p>
		</div>

		<div class="sp-lab-controls">
			<label class="sp-lab-field">
				<span>Cung đường mục tiêu</span>
				<select id="sp-lab-route">
					<option value="ta-xua">Săn mây Tà Xùa &amp; Lảo Thẩn (2.860m • 2N1Đ)</option>
					<option value="fansipan">Chinh phục Fansipan / Bạch Mộc (3.143m • 3N2Đ)</option>
					<option value="da-nhan-tao">Leo vách đá tự nhiên / Đá nhân tạo</option>
				</select>
			</label>
			<label class="sp-lab-field">
				<span>Điều kiện thời tiết</span>
				<select id="sp-lab-weather">
					<option value="cold_rain">Gió lạnh &amp; Mưa phùn (0–12°C)</option>
					<option value="dry_cool">Khô ráo, se lạnh (12–22°C)</option>
					<option value="hot_sun">Nắng nóng ban ngày (25–35°C)</option>
				</select>
			</label>
			<label class="sp-lab-field">
				<span>Kinh nghiệm người leo</span>
				<select id="sp-lab-exp">
					<option value="beginner">Người mới (ưu tiên gọn nhẹ)</option>
					<option value="experienced">Có kinh nghiệm (chịu tải tiêu chuẩn)</option>
				</select>
			</label>
		</div>

		<div class="sp-lab-summary" id="sp-lab-loadout-summary"></div>
		<div class="sp-lab-warnings" id="sp-lab-loadout-warnings" hidden></div>
		<div class="sp-lab-items" id="sp-lab-loadout-items"></div>

		<div class="sp-lab-footer">
			<button type="button" class="sp-lab-btn-primary" id="sp-lab-add-all-btn">
				🛒 Thêm bộ đã chọn vào giỏ hàng
			</button>
			<span class="sp-lab-status" id="sp-lab-loadout-status" role="status"></span>
		</div>
	</section>
	<?php
	return ob_get_clean();
}
add_shortcode( 'summitpro_loadout', 'summitpro_lab_loadout_shortcode' );
