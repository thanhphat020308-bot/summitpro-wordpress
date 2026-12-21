<?php
/**
 * Tính năng 2: Layering & Fit Simulator (Tối giản, full-width, 2 tab rõ ràng)
 * Shortcode: [summitpro_layering]
 *
 * @package SummitPro_Gear_Lab
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Mở rộng full-width (ẩn sidebar thừa) chỉ trên trang chứa [summitpro_layering] mà không sửa theme.
 *
 * @param array $classes Danh sách body class.
 * @return array
 */
function summitpro_lab_layering_body_class( $classes ) {
	global $post;
	if ( is_singular() && $post instanceof WP_Post && has_shortcode( $post->post_content, 'summitpro_layering' ) ) {
		$classes[] = 'summitpro-lab-fullwidth';
	}
	return $classes;
}
add_filter( 'body_class', 'summitpro_lab_layering_body_class' );

/**
 * Đăng ký CSS/JS riêng cho Layering Simulator (chỉ nạp khi có shortcode [summitpro_layering]).
 */
function summitpro_lab_register_layering_assets() {
	wp_register_style(
		'summitpro-lab-layering-css',
		SUMMITPRO_LAB_URL . 'assets/css/layering-sim.css',
		array( 'summitpro-lab-css' ),
		SUMMITPRO_LAB_VERSION . '.2'
	);
	wp_register_script(
		'summitpro-lab-layering-js',
		SUMMITPRO_LAB_URL . 'assets/js/layering-sim.js',
		array(),
		SUMMITPRO_LAB_VERSION . '.2',
		true
	);
}
add_action( 'wp_enqueue_scripts', 'summitpro_lab_register_layering_assets', 25 );

/**
 * Tìm sản phẩm trang phục/giữ nhiệt thật trong WooCommerce để gắn link chuyển trang.
 *
 * @return array
 */
function summitpro_lab_get_layering_links() {
	$catalog = summitpro_lab_get_catalog_items();
	$links   = array(
		'base'    => home_url( '/product-category/trang-phuc-leo-nui-phu-kien/' ),
		'mid'     => home_url( '/product-category/trang-phuc-leo-nui-phu-kien/' ),
		'shell'   => home_url( '/product-category/trang-phuc-leo-nui-phu-kien/' ),
		'boots'   => home_url( '/product-category/giay-leo-nui-giay-dinh-bang-tuyet/' ),
		'harness' => home_url( '/product-category/day-leo-nui-dai-an-toan/' ),
	);

	foreach ( $catalog as $item ) {
		$l = function_exists( 'mb_strtolower' ) ? mb_strtolower( $item['name'], 'UTF-8' ) : strtolower( $item['name'] );
		if ( false !== strpos( $l, 'áo khoác' ) ) {
			$links['shell'] = $item['url'];
		} elseif ( false !== strpos( $l, 'găng tay' ) ) {
			$links['mid'] = $item['url'];
		} elseif ( false !== strpos( $l, 'giày trekking' ) ) {
			$links['boots'] = $item['url'];
		} elseif ( false !== strpos( $l, 'đai bảo hộ' ) || false !== strpos( $l, 'harness' ) ) {
			$links['harness'] = $item['url'];
		}
	}
	return $links;
}

/**
 * Shortcode [summitpro_layering]
 */
function summitpro_lab_layering_shortcode() {
	summitpro_lab_enqueue_assets();
	if ( ! wp_style_is( 'summitpro-lab-layering-css', 'registered' ) ) {
		summitpro_lab_register_layering_assets();
	}
	wp_enqueue_style( 'summitpro-lab-layering-css' );
	wp_enqueue_script( 'summitpro-lab-layering-js' );

	$links = summitpro_lab_get_layering_links();

	ob_start();
	?>
	<section class="sp-lab-card summitpro_lab_card_compact" id="summitpro-layering-app" data-links="<?php echo esc_attr( wp_json_encode( $links ) ); ?>">
		<div class="summitpro_lab_top_bar">
			<div>
				<span class="sp-lab-badge">LAYERING &amp; FIT SIMULATOR</span>
				<h3>Mô Phỏng 3 Lớp Áo &amp; Chọn Size An Toàn</h3>
			</div>
			<div class="summitpro_lab_presets" role="group" aria-label="Chọn nhanh cung đường">
				<button type="button" class="summitpro_lab_preset_btn" data-preset="ba-den">🏔️ Bà Đen</button>
				<button type="button" class="summitpro_lab_preset_btn" data-preset="ta-xua">☁️ Tà Xùa</button>
				<button type="button" class="summitpro_lab_preset_btn" data-preset="fansipan">❄️ Fansipan</button>
				<button type="button" class="summitpro_lab_preset_btn is-reset" data-preset="reset">↺ Đặt lại</button>
			</div>
		</div>

		<div class="summitpro_lab_lay_wrap">
			<!-- CỘT TRÁI: NHÂN VẬT SVG SẠCH + 1 THANH NHIỆT KẾ CẢM NHẬN -->
			<div class="summitpro_lab_stage_col">
				<div class="summitpro_lab_svg_stage" id="sp-lay-svg-stage">
					<svg class="summitpro_lab_hiker_svg" viewBox="0 0 260 225" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Nhân vật mô phỏng 3 lớp trang phục">
						<defs>
							<filter id="spLabShadow" x="-15%" y="-15%" width="130%" height="130%">
								<feDropShadow dx="0" dy="4" stdDeviation="3.5" flood-color="#000000" flood-opacity="0.35"/>
							</filter>
						</defs>
						<polygon points="0,225 70,122 140,225" fill="rgba(148,163,184,0.14)"/>
						<polygon points="105,225 188,92 260,225" fill="rgba(148,163,184,0.20)"/>
						<rect x="0" y="202" width="260" height="23" fill="rgba(15,23,42,0.24)"/>

						<g id="sp-lay-fx-sun" style="display:none;">
							<circle cx="218" cy="34" r="16" fill="#fbbf24" opacity="0.92"/>
							<circle cx="218" cy="34" r="24" fill="#fbbf24" opacity="0.22"/>
						</g>
						<g id="sp-lay-fx-wind" opacity="0.5">
							<line x1="20" y1="42" x2="64" y2="42" stroke="#bae6fd" stroke-width="2" stroke-linecap="round"/>
							<line x1="184" y1="72" x2="236" y2="72" stroke="#bae6fd" stroke-width="2" stroke-linecap="round"/>
						</g>
						<g id="sp-lay-fx-snow" class="summitpro_lab_fx_snow" style="display:none;">
							<circle cx="48" cy="38" r="2.8" fill="#ffffff"/>
							<circle cx="176" cy="40" r="2.8" fill="#ffffff"/>
							<circle cx="216" cy="70" r="2.4" fill="#ffffff"/>
						</g>

						<g id="sp-lay-hiker-body" class="summitpro_lab_hiker_body" filter="url(#spLabShadow)">
							<circle cx="130" cy="52" r="15.5" fill="#fdba74" stroke="#0f172a" stroke-width="1.5"/>
							<path d="M114 46 C114 32, 146 32, 146 46 Z" fill="#ff6b1a" stroke="#0f172a" stroke-width="1.4"/>
							<circle cx="125" cy="50" r="1.7" fill="#0f172a"/>
							<circle cx="135" cy="50" r="1.7" fill="#0f172a"/>

							<g id="sp-lay-fx-breath" class="summitpro_lab_fx_breath">
								<circle cx="148" cy="56" r="3.8" fill="#ffffff"/>
								<circle cx="156" cy="52" r="5" fill="#e0f2fe"/>
							</g>
							<g id="sp-lay-fx-sweat" class="summitpro_lab_fx_sweat">
								<path d="M112 50 C108 56, 116 56, 112 50 Z" fill="#38bdf8"/>
								<path d="M148 48 C144 54, 152 54, 148 48 Z" fill="#38bdf8"/>
							</g>

							<rect x="114" y="138" width="14" height="52" rx="5" fill="#334155" stroke="#0f172a" stroke-width="1.3"/>
							<rect x="132" y="138" width="14" height="52" rx="5" fill="#334155" stroke="#0f172a" stroke-width="1.3"/>
							<rect x="110" y="186" width="20" height="14" rx="4" fill="#78350f" stroke="#0f172a" stroke-width="1.3"/>
							<rect x="130" y="186" width="20" height="14" rx="4" fill="#78350f" stroke="#0f172a" stroke-width="1.3"/>

							<g id="sp-lay-svg-base" class="summitpro_lab_svg_layer">
								<title>Bấm bật/tắt Base Layer</title>
								<rect x="108" y="72" width="44" height="66" rx="10" fill="#38bdf8" stroke="#0f172a" stroke-width="1.3"/>
								<rect x="92" y="76" width="16" height="46" rx="7" fill="#0284c7" stroke="#0f172a" stroke-width="1.2"/>
								<rect x="152" y="76" width="16" height="46" rx="7" fill="#0284c7" stroke="#0f172a" stroke-width="1.2"/>
							</g>

							<g id="sp-lay-svg-mid" class="summitpro_lab_svg_layer">
								<title>Bấm bật/tắt Mid Layer</title>
								<rect x="104" y="71" width="52" height="67" rx="12" fill="#f59e0b" stroke="#0f172a" stroke-width="1.3"/>
								<rect x="89" y="76" width="16" height="44" rx="7" fill="#d97706" stroke="#0f172a" stroke-width="1.2"/>
								<rect x="155" y="76" width="16" height="44" rx="7" fill="#d97706" stroke="#0f172a" stroke-width="1.2"/>
								<line x1="130" y1="72" x2="130" y2="137" stroke="#fef3c7" stroke-width="1.5"/>
							</g>

							<g id="sp-lay-svg-shell" class="summitpro_lab_svg_layer">
								<title>Bấm bật/tắt Outer Shell</title>
								<path d="M100 72 Q130 64 160 72 L164 140 Q130 144 96 140 Z" fill="#ea580c" stroke="#0f172a" stroke-width="1.5"/>
								<rect x="86" y="74" width="16" height="48" rx="8" fill="#c2410c" stroke="#0f172a" stroke-width="1.3"/>
								<rect x="158" y="74" width="16" height="48" rx="8" fill="#c2410c" stroke="#0f172a" stroke-width="1.3"/>
								<line x1="130" y1="70" x2="130" y2="140" stroke="#ffffff" stroke-width="1.8"/>
							</g>
						</g>
					</svg>
				</div>

				<div class="summitpro_lab_thermo_box">
					<div class="summitpro_lab_thermo_head">
						<span>🌡️ Cảm nhận nhiệt độ cơ thể</span>
						<strong id="sp-lay-thermo-val">18°C</strong>
					</div>
					<div class="summitpro_lab_thermo_track">
						<div class="summitpro_lab_thermo_fill" id="sp-lay-thermo-fill"></div>
					</div>
				</div>
			</div>

			<!-- CỘT PHẢI: 2 TAB RÕ RÀNG -->
			<div class="summitpro_lab_ctrl_col">
				<div class="summitpro_lab_tabs" role="tablist">
					<button type="button" class="summitpro_lab_tab_btn is-active" data-tab="layers" role="tab" aria-selected="true">🧥 Lớp áo &amp; Cảnh báo</button>
					<button type="button" class="summitpro_lab_tab_btn" data-tab="fit" role="tab" aria-selected="false">📏 Size &amp; Bảo hộ</button>
				</div>

				<!-- TAB 1: LỚP ÁO & CẢNH BÁO -->
				<div class="summitpro_lab_tab_panel is-active" id="sp-lay-panel-layers" role="tabpanel">
					<div class="summitpro_lab_inputs_3">
						<label class="sp-lab-field summitpro_lab_field_clean">
							<span class="summitpro_lab_lbl">Nhiệt độ: <strong id="sp-lay-temp-val">8°C</strong></span>
							<input type="range" id="sp-lay-temp" min="-10" max="35" step="1" value="8">
						</label>
						<label class="sp-lab-field summitpro_lab_field_clean">
							<span class="summitpro_lab_lbl">Độ ẩm / Gió</span>
							<select id="sp-lay-humidity">
								<option value="high">Cao / Mưa gió</option>
								<option value="medium">Trung bình</option>
								<option value="low">Khô ráo</option>
							</select>
						</label>
						<label class="sp-lab-field summitpro_lab_field_clean">
							<span class="summitpro_lab_lbl">Vận động</span>
							<select id="sp-lay-exertion">
								<option value="high">Leo dốc gắt</option>
								<option value="medium" selected>Trekking đều</option>
								<option value="low">Nghỉ trại</option>
							</select>
						</label>
					</div>

					<div class="summitpro_lab_alert is-subtle" id="sp-lay-alert" role="status"></div>

					<div class="summitpro_lab_layer_rows" id="sp-lay-rows"></div>
				</div>

				<!-- TAB 2: SIZE & BẢO HỘ -->
				<div class="summitpro_lab_tab_panel" id="sp-lay-panel-fit" role="tabpanel" hidden>
					<div class="summitpro_lab_inputs_2">
						<label class="sp-lab-field summitpro_lab_field_clean">
							<span class="summitpro_lab_lbl">Chiều cao (cm)</span>
							<input type="number" id="sp-lay-height" min="140" max="205" value="170">
						</label>
						<label class="sp-lab-field summitpro_lab_field_clean">
							<span class="summitpro_lab_lbl">Cân nặng (kg)</span>
							<input type="number" id="sp-lay-weight" min="40" max="130" value="64">
						</label>
					</div>
					<div class="summitpro_lab_fit_card" id="sp-lay-fit-card"></div>
				</div>
			</div>
		</div>
	</section>
	<?php
	return ob_get_clean();
}
add_shortcode( 'summitpro_layering', 'summitpro_lab_layering_shortcode' );
