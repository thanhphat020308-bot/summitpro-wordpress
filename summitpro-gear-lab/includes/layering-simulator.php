<?php
/**
 * Tính năng 2: Layering & Fit Simulator (Mô phỏng 3 lớp trang phục 2D SVG & gợi ý size)
 * Shortcode: [summitpro_layering]
 *
 * @package SummitPro_Gear_Lab
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Đăng ký CSS/JS riêng cho Layering Simulator (chỉ nạp khi có shortcode [summitpro_layering]).
 */
function summitpro_lab_register_layering_assets() {
	wp_register_style(
		'summitpro-lab-layering-css',
		SUMMITPRO_LAB_URL . 'assets/css/layering-sim.css',
		array( 'summitpro-lab-css' ),
		SUMMITPRO_LAB_VERSION
	);
	wp_register_script(
		'summitpro-lab-layering-js',
		SUMMITPRO_LAB_URL . 'assets/js/layering-sim.js',
		array(),
		SUMMITPRO_LAB_VERSION,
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
		'shell'   => home_url( '/product-category/trang-phuc-leo-nui-phu-kien/' ),
		'gloves'  => home_url( '/product-category/trang-phuc-leo-nui-phu-kien/' ),
		'boots'   => home_url( '/product-category/giay-leo-nui-giay-dinh-bang-tuyet/' ),
		'harness' => home_url( '/product-category/day-leo-nui-dai-an-toan/' ),
	);

	foreach ( $catalog as $item ) {
		$l = function_exists( 'mb_strtolower' ) ? mb_strtolower( $item['name'], 'UTF-8' ) : strtolower( $item['name'] );
		if ( false !== strpos( $l, 'áo khoác' ) ) {
			$links['shell'] = $item['url'];
		} elseif ( false !== strpos( $l, 'găng tay' ) ) {
			$links['gloves'] = $item['url'];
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
	<section class="sp-lab-card" id="summitpro-layering-app" data-links="<?php echo esc_attr( wp_json_encode( $links ) ); ?>">
		<div class="sp-lab-head">
			<span class="sp-lab-badge">LAYERING &amp; FIT SIMULATOR</span>
			<h3>Mô Phỏng 3 Lớp Trang Phục 2D &amp; Gợi Ý Kích Thước An Toàn</h3>
			<p>Bật/tắt trực tiếp 3 lớp áo trên nhân vật hoặc điều chỉnh thời tiết để kiểm tra cảm nhận nhiệt độ cơ thể và chọn size chuẩn.</p>
		</div>

		<div class="summitpro_lab_lay_wrap">
			<!-- CỘT TRÁI: NHÂN VẬT 2D SVG + BẬT/TẮT LỚP ÁO + NHIỆT KẾ -->
			<div class="summitpro_lab_stage_col">
				<div class="summitpro_lab_svg_stage" id="sp-lay-svg-stage">
					<svg class="summitpro_lab_hiker_svg" viewBox="0 0 260 230" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Nhân vật mô phỏng 3 lớp trang phục leo núi">
						<!-- Nền núi & thời tiết -->
						<polygon points="0,230 65,120 135,230" fill="rgba(148,163,184,0.16)"/>
						<polygon points="105,230 185,95 260,230" fill="rgba(148,163,184,0.22)"/>
						<rect x="0" y="206" width="260" height="24" fill="rgba(15,23,42,0.28)"/>

						<!-- Nắng -->
						<g id="sp-lay-fx-sun" style="display:none;">
							<circle cx="218" cy="36" r="18" fill="#fbbf24" opacity="0.9"/>
							<circle cx="218" cy="36" r="26" fill="#fbbf24" opacity="0.22"/>
						</g>
						<!-- Gió / Mưa phùn -->
						<g id="sp-lay-fx-wind" opacity="0.55">
							<line x1="18" y1="42" x2="62" y2="42" stroke="#bae6fd" stroke-width="2" stroke-linecap="round"/>
							<line x1="28" y1="60" x2="82" y2="60" stroke="#bae6fd" stroke-width="2" stroke-linecap="round"/>
							<line x1="184" y1="74" x2="238" y2="74" stroke="#bae6fd" stroke-width="2" stroke-linecap="round"/>
						</g>
						<!-- Tuyết rơi -->
						<g id="sp-lay-fx-snow" class="summitpro_lab_fx_snow" style="display:none;">
							<circle cx="45" cy="36" r="3" fill="#ffffff"/>
							<circle cx="92" cy="54" r="2.5" fill="#ffffff"/>
							<circle cx="176" cy="40" r="3" fill="#ffffff"/>
							<circle cx="215" cy="68" r="2.5" fill="#ffffff"/>
							<circle cx="66" cy="96" r="2.5" fill="#ffffff"/>
						</g>

						<!-- Nhân vật leo núi -->
						<g id="sp-lay-hiker-body" class="summitpro_lab_hiker_body">
							<!-- Đầu & Mũ -->
							<circle cx="130" cy="54" r="16" fill="#fdba74"/>
							<path d="M114 48 C114 34, 146 34, 146 48 Z" fill="#ff6b1a"/>
							<circle cx="125" cy="52" r="1.8" fill="#0f172a"/>
							<circle cx="135" cy="52" r="1.8" fill="#0f172a"/>
							<!-- Khói thở lạnh -->
							<g id="sp-lay-fx-breath" class="summitpro_lab_fx_breath">
								<circle cx="148" cy="58" r="4" fill="#ffffff"/>
								<circle cx="156" cy="54" r="5.5" fill="#e0f2fe"/>
							</g>
							<!-- Giọt mồ hôi -->
							<g id="sp-lay-fx-sweat" class="summitpro_lab_fx_sweat">
								<path d="M112 52 C108 58, 116 58, 112 52 Z" fill="#38bdf8"/>
								<path d="M148 50 C144 56, 152 56, 148 50 Z" fill="#38bdf8"/>
							</g>

							<!-- Quần & Giày -->
							<rect x="114" y="142" width="14" height="54" rx="5" fill="#334155"/>
							<rect x="132" y="142" width="14" height="54" rx="5" fill="#334155"/>
							<rect x="110" y="192" width="20" height="14" rx="4" fill="#78350f"/>
							<rect x="130" y="192" width="20" height="14" rx="4" fill="#78350f"/>

							<!-- Lớp 1: Base Layer (Merino / Thoát ẩm) -->
							<g id="sp-lay-svg-base" class="summitpro_lab_svg_layer">
								<title>Bấm để bật/tắt Base Layer</title>
								<rect x="108" y="74" width="44" height="68" rx="10" fill="#38bdf8"/>
								<rect x="92" y="78" width="16" height="48" rx="7" fill="#0284c7"/>
								<rect x="152" y="78" width="16" height="48" rx="7" fill="#0284c7"/>
							</g>

							<!-- Lớp 2: Mid Layer (Nỉ / Lông vũ giữ nhiệt) -->
							<g id="sp-lay-svg-mid" class="summitpro_lab_svg_layer">
								<title>Bấm để bật/tắt Mid Layer</title>
								<rect x="104" y="73" width="52" height="69" rx="12" fill="#f59e0b"/>
								<rect x="89" y="78" width="16" height="46" rx="7" fill="#d97706"/>
								<rect x="155" y="78" width="16" height="46" rx="7" fill="#d97706"/>
								<line x1="130" y1="74" x2="130" y2="141" stroke="#fef3c7" stroke-width="1.5"/>
							</g>

							<!-- Lớp 3: Outer Shell (Gore-Tex chống gió mưa) -->
							<g id="sp-lay-svg-shell" class="summitpro_lab_svg_layer">
								<title>Bấm để bật/tắt Outer Shell</title>
								<path d="M100 74 Q130 66 160 74 L164 144 Q130 148 96 144 Z" fill="#ea580c" stroke="#fed7aa" stroke-width="1.5"/>
								<rect x="86" y="76" width="16" height="50" rx="8" fill="#c2410c"/>
								<rect x="158" y="76" width="16" height="50" rx="8" fill="#c2410c"/>
								<line x1="130" y1="72" x2="130" y2="144" stroke="#ffffff" stroke-width="2"/>
							</g>
						</g>
					</svg>
				</div>

				<div class="summitpro_lab_layer_toggles" role="group" aria-label="Bật tắt 3 lớp trang phục">
					<button type="button" class="summitpro_lab_layer_btn is-active" data-layer="base">
						<span>1. Base Layer</span><small>Thoát ẩm</small>
					</button>
					<button type="button" class="summitpro_lab_layer_btn is-active" data-layer="mid">
						<span>2. Mid Layer</span><small>Giữ nhiệt</small>
					</button>
					<button type="button" class="summitpro_lab_layer_btn" data-layer="shell">
						<span>3. Outer Shell</span><small>Chắn gió mưa</small>
					</button>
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

			<!-- CỘT PHẢI: 4 INPUT + BANNER CẢNH BÁO + 4 THẺ GỢI Ý -->
			<div class="summitpro_lab_ctrl_col">
				<div class="summitpro_lab_inputs_2x2">
					<label class="sp-lab-field">
						<span>Nhiệt độ môi trường (°C): <strong id="sp-lay-temp-val">8°C</strong></span>
						<input type="range" id="sp-lay-temp" min="-10" max="35" step="1" value="8">
					</label>
					<label class="sp-lab-field">
						<span>Độ ẩm / Mưa gió</span>
						<select id="sp-lay-humidity">
							<option value="high">Cao / Sương mù / Mưa (&gt;75%)</option>
							<option value="medium">Trung bình (45–75%)</option>
							<option value="low">Khô ráo (&lt;45%)</option>
						</select>
					</label>
					<label class="sp-lab-field">
						<span>Cường độ vận động</span>
						<select id="sp-lay-exertion">
							<option value="high">Cao (Leo dốc liên tục)</option>
							<option value="medium" selected>Trung bình (Trekking đều)</option>
							<option value="low">Thấp (Nghỉ trại / Đỉnh gió)</option>
						</select>
					</label>
					<div class="sp-lab-field sp-lab-fit-inputs">
						<span>Chiều cao (cm) &amp; Cân nặng (kg)</span>
						<div class="sp-lab-pair">
							<input type="number" id="sp-lay-height" min="140" max="205" value="170" aria-label="Chiều cao cm">
							<input type="number" id="sp-lay-weight" min="40" max="130" value="64" aria-label="Cân nặng kg">
						</div>
					</div>
				</div>

				<div class="summitpro_lab_alert is-ideal" id="sp-lay-alert" role="status"></div>

				<div class="summitpro_lab_cards_2x2" id="sp-lay-result"></div>
			</div>
		</div>
	</section>
	<?php
	return ob_get_clean();
}
add_shortcode( 'summitpro_layering', 'summitpro_lab_layering_shortcode' );
