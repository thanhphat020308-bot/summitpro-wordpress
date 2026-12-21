<?php
/**
 * Tính năng 2: Layering & Fit Simulator (Mô phỏng 3 lớp trang phục & gợi ý size an toàn)
 * Shortcode: [summitpro_layering]
 *
 * @package SummitPro_Gear_Lab
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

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
	$links = summitpro_lab_get_layering_links();

	ob_start();
	?>
	<section class="sp-lab-card" id="summitpro-layering-app" data-links="<?php echo esc_attr( wp_json_encode( $links ) ); ?>">
		<div class="sp-lab-head">
			<span class="sp-lab-badge">LAYERING &amp; FIT SIMULATOR</span>
			<h3>Mô Phỏng 3 Lớp Trang Phục &amp; Gợi Ý Kích Thước An Toàn</h3>
			<p>Điều chỉnh nhiệt độ, độ ẩm, cường độ leo và chỉ số cơ thể để nhận cấu hình Base / Mid / Outer Shell và size đồ bảo hộ chuẩn.</p>
		</div>

		<div class="sp-lab-controls sp-lab-controls--4">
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

		<div class="sp-lab-layers-grid" id="sp-lay-result"></div>
	</section>
	<?php
	return ob_get_clean();
}
add_shortcode( 'summitpro_layering', 'summitpro_lab_layering_shortcode' );
