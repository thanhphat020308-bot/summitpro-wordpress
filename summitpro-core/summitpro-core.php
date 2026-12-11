<?php
/**
 * Plugin Name: SummitPro Core Toolkit
 * Plugin URI: https://thanhphat020308.id.vn
 * Description: Plugin tùy biến nhỏ gọn cho cửa hàng thiết bị leo núi SummitPro: Nút nổi Zalo/Facebook/Hotline, Form liên hệ có lưu quản trị, khối chứng nhận an toàn UIAA & CE trên sản phẩm, và gắn mã Google Analytics 4 + Google Search Console.
 * Version: 1.0.0
 * Author: Nhóm Đồ Án SummitPro
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: summitpro-core
 *
 * Lưu ý kiến trúc (phục vụ vấn đáp môn Phần mềm mã nguồn mở):
 * - Tất cả chức năng nghiệp vụ độc lập với giao diện được đóng gói trong plugin này.
 * - Khi đổi theme khác, dữ liệu cài đặt, nút Zalo/Facebook, form liên hệ và mã đo lường
 *   GA4/Search Console vẫn hoạt động bình thường, không bị mất.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SUMMITPRO_CORE_VERSION', '1.1.0' );
define( 'SUMMITPRO_CORE_DIR', plugin_dir_path( __FILE__ ) );
define( 'SUMMITPRO_CORE_URL', plugin_dir_url( __FILE__ ) );

// Nạp module Trợ lý AI Tư vấn Thiết bị (Điểm cộng Tiêu chí C12).
if ( file_exists( SUMMITPRO_CORE_DIR . 'includes/ai-advisor.php' ) ) {
	require_once SUMMITPRO_CORE_DIR . 'includes/ai-advisor.php';
}

// Nạp module Thêm Combo 1 chạm & Sự kiện GA4.
if ( file_exists( SUMMITPRO_CORE_DIR . 'includes/combo-cart.php' ) ) {
	require_once SUMMITPRO_CORE_DIR . 'includes/combo-cart.php';
}

// Nạp module Chế độ Sáng / Tối / Tự động.
if ( file_exists( SUMMITPRO_CORE_DIR . 'includes/theme-mode.php' ) ) {
	require_once SUMMITPRO_CORE_DIR . 'includes/theme-mode.php';
}

/**
 * 1. Trả về giá trị cấu hình mặc định (dữ liệu giả lập cho đồ án, có thể sửa trong WP Admin).
 *
 * @return array
 */
function summitpro_core_default_settings() {
	return array(
		'zalo_url'              => 'https://zalo.me/0988112999',
		'facebook_url'          => 'https://www.facebook.com/summitpro.demo',
		'hotline'               => '1900 6868',
		'rescue_phone'          => '0988.112.999 (24/7)',
		'contact_email'         => 'support@thanhphat020308.id.vn',
		'ga4_id'                => '',
		'gsc_verification'      => '',
		'show_floating_buttons' => '1',
		'show_safety_badge'     => '1',
		'enable_ai_advisor'     => '1',
		'ai_provider'           => 'local',
		'ollama_endpoint'       => 'http://ollama:11434/api/generate',
		'ollama_model'          => 'qwen2.5:3b',
	);
}

/**
 * Lấy toàn bộ cấu hình hiện tại đã hợp nhất với giá trị mặc định.
 *
 * @return array
 */
function summitpro_core_get_settings() {
	$saved = get_option( 'summitpro_core_settings', array() );
	if ( ! is_array( $saved ) ) {
		$saved = array();
	}
	return wp_parse_args( $saved, summitpro_core_default_settings() );
}

/**
 * Khi kích hoạt plugin lần đầu: lưu bộ cấu hình mặc định nếu chưa có.
 */
function summitpro_core_activate() {
	if ( false === get_option( 'summitpro_core_settings' ) ) {
		add_option( 'summitpro_core_settings', summitpro_core_default_settings() );
	}
}
register_activation_hook( __FILE__, 'summitpro_core_activate' );

/**
 * 2. Nạp CSS riêng của plugin ở giao diện người dùng.
 */
function summitpro_core_enqueue_assets() {
	$css_file = SUMMITPRO_CORE_DIR . 'assets/summitpro-core.css';
	$version  = file_exists( $css_file ) ? (string) filemtime( $css_file ) : SUMMITPRO_CORE_VERSION;

	wp_enqueue_style(
		'summitpro-core-style',
		SUMMITPRO_CORE_URL . 'assets/summitpro-core.css',
		array(),
		$version
	);
}
add_action( 'wp_enqueue_scripts', 'summitpro_core_enqueue_assets', 30 );

/**
 * 3. Đăng ký Custom Post Type 'summit_inquiry' để lưu tin nhắn từ Form Liên Hệ.
 *    Giúp xem lại yêu cầu khách hàng ngay trong WP Admin (kể cả khi chạy local chưa có SMTP).
 */
function summitpro_core_register_inquiry_cpt() {
	register_post_type(
		'summit_inquiry',
		array(
			'labels'          => array(
				'name'          => 'Liên hệ khách hàng',
				'singular_name' => 'Tin nhắn liên hệ',
				'menu_name'     => 'Liên hệ SummitPro',
				'all_items'     => 'Tất cả tin nhắn',
			),
			'public'          => false,
			'show_ui'         => true,
			'show_in_menu'    => true,
			'menu_icon'       => 'dashicons-email-alt',
			'menu_position'   => 26,
			'supports'        => array( 'title', 'editor' ),
			'capability_type' => 'post',
			'capabilities'    => array(
				'create_posts' => 'do_not_allow',
			),
			'map_meta_cap'    => true,
		)
	);
}
add_action( 'init', 'summitpro_core_register_inquiry_cpt' );

/**
 * 4. Trang cấu hình trong WP Admin: Cài đặt -> SummitPro.
 *    Cho phép nhóm tự nhập link Zalo, Facebook, Hotline, GA4, Search Console không cần sửa code.
 */
function summitpro_core_add_admin_menu() {
	add_options_page(
		'Cấu hình SummitPro Core',
		'SummitPro',
		'manage_options',
		'summitpro-core-settings',
		'summitpro_core_render_settings_page'
	);
}
add_action( 'admin_menu', 'summitpro_core_add_admin_menu' );

function summitpro_core_register_settings() {
	register_setting(
		'summitpro_core_group',
		'summitpro_core_settings',
		array(
			'sanitize_callback' => 'summitpro_core_sanitize_settings',
		)
	);
}
add_action( 'admin_init', 'summitpro_core_register_settings' );

/**
 * Làm sạch dữ liệu đầu vào trước khi lưu vào bảng wp_options.
 *
 * @param array $input Dữ liệu form từ trang cài đặt.
 * @return array
 */
function summitpro_core_sanitize_settings( $input ) {
	$defaults = summitpro_core_default_settings();
	$output   = array();

	$output['zalo_url']              = isset( $input['zalo_url'] ) ? esc_url_raw( trim( $input['zalo_url'] ) ) : $defaults['zalo_url'];
	$output['facebook_url']          = isset( $input['facebook_url'] ) ? esc_url_raw( trim( $input['facebook_url'] ) ) : $defaults['facebook_url'];
	$output['hotline']               = isset( $input['hotline'] ) ? sanitize_text_field( $input['hotline'] ) : $defaults['hotline'];
	$output['rescue_phone']          = isset( $input['rescue_phone'] ) ? sanitize_text_field( $input['rescue_phone'] ) : $defaults['rescue_phone'];
	$output['contact_email']         = isset( $input['contact_email'] ) ? sanitize_email( $input['contact_email'] ) : $defaults['contact_email'];
	$output['ga4_id']                = isset( $input['ga4_id'] ) ? preg_replace( '/[^A-Za-z0-9\-]/', '', trim( $input['ga4_id'] ) ) : '';
	$output['gsc_verification']      = isset( $input['gsc_verification'] ) ? sanitize_text_field( trim( $input['gsc_verification'] ) ) : '';
	$output['show_floating_buttons'] = ! empty( $input['show_floating_buttons'] ) ? '1' : '0';
	$output['show_safety_badge']     = ! empty( $input['show_safety_badge'] ) ? '1' : '0';
	$output['enable_ai_advisor']     = ! empty( $input['enable_ai_advisor'] ) ? '1' : '0';

	$allowed_providers       = array( 'local', 'gemini', 'ollama' );
	$provider                = isset( $input['ai_provider'] ) ? sanitize_text_field( $input['ai_provider'] ) : 'local';
	$output['ai_provider']   = in_array( $provider, $allowed_providers, true ) ? $provider : 'local';
	$output['ollama_endpoint'] = isset( $input['ollama_endpoint'] ) ? esc_url_raw( trim( $input['ollama_endpoint'] ) ) : $defaults['ollama_endpoint'];
	$output['ollama_model']    = isset( $input['ollama_model'] ) ? sanitize_text_field( trim( $input['ollama_model'] ) ) : $defaults['ollama_model'];

	return $output;
}

/**
 * Hiển thị giao diện trang Cài đặt -> SummitPro.
 */
function summitpro_core_render_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$opts = summitpro_core_get_settings();
	?>
	<div class="wrap">
		<h1>Cấu hình SummitPro Core Toolkit</h1>
		<p>Quản lý tập trung nút Zalo/Facebook, Hotline, Form liên hệ (<code>[summitpro_contact_form]</code>), Google Analytics 4 và Google Search Console.</p>

		<form method="post" action="options.php">
			<?php settings_fields( 'summitpro_core_group' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="sp_zalo_url">Đường dẫn Zalo</label></th>
					<td>
						<input name="summitpro_core_settings[zalo_url]" id="sp_zalo_url" type="url" class="regular-text" value="<?php echo esc_attr( $opts['zalo_url'] ); ?>" placeholder="https://zalo.me/09xxxxxxxx">
						<p class="description">Ví dụ: <code>https://zalo.me/0988112999</code> (để trống nếu muốn ẩn nút Zalo).</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="sp_facebook_url">Đường dẫn Facebook / Fanpage</label></th>
					<td>
						<input name="summitpro_core_settings[facebook_url]" id="sp_facebook_url" type="url" class="regular-text" value="<?php echo esc_attr( $opts['facebook_url'] ); ?>" placeholder="https://www.facebook.com/tenpage">
						<p class="description">Có thể dùng link Fanpage hoặc link Messenger <code>https://m.me/...</code>.</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="sp_hotline">Hotline hiển thị</label></th>
					<td>
						<input name="summitpro_core_settings[hotline]" id="sp_hotline" type="text" class="regular-text" value="<?php echo esc_attr( $opts['hotline'] ); ?>">
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="sp_rescue_phone">Số hỗ trợ kỹ thuật / cứu hộ (Footer)</label></th>
					<td>
						<input name="summitpro_core_settings[rescue_phone]" id="sp_rescue_phone" type="text" class="regular-text" value="<?php echo esc_attr( $opts['rescue_phone'] ); ?>">
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="sp_contact_email">Email nhận thông báo liên hệ</label></th>
					<td>
						<input name="summitpro_core_settings[contact_email]" id="sp_contact_email" type="email" class="regular-text" value="<?php echo esc_attr( $opts['contact_email'] ); ?>">
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="sp_ga4_id">Google Analytics 4 Measurement ID</label></th>
					<td>
						<input name="summitpro_core_settings[ga4_id]" id="sp_ga4_id" type="text" class="regular-text" value="<?php echo esc_attr( $opts['ga4_id'] ); ?>" placeholder="G-XXXXXXXXXX">
						<p class="description">Nhập mã bắt đầu bằng <code>G-</code> để tự động gắn mã theo dõi Google Analytics 4 vào thẻ <code>&lt;head&gt;</code>.</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="sp_gsc_verification">Mã xác minh Google Search Console</label></th>
					<td>
						<input name="summitpro_core_settings[gsc_verification]" id="sp_gsc_verification" type="text" class="regular-text" value="<?php echo esc_attr( $opts['gsc_verification'] ); ?>" placeholder="Chuỗi content trong thẻ meta google-site-verification">
						<p class="description">Chỉ dán phần giá trị trong <code>content="..."</code> của thẻ HTML xác minh Google Search Console.</p>
					</td>
				</tr>
				<tr>
					<th scope="row">Tính năng hiển thị</th>
					<td>
						<fieldset>
							<label>
								<input type="checkbox" name="summitpro_core_settings[show_floating_buttons]" value="1" <?php checked( $opts['show_floating_buttons'], '1' ); ?>>
								Hiển thị nút liên hệ nổi Zalo / Facebook / Hotline ở góc phải màn hình
							</label><br><br>
							<label>
								<input type="checkbox" name="summitpro_core_settings[show_safety_badge]" value="1" <?php checked( $opts['show_safety_badge'], '1' ); ?>>
								Hiển thị khung Chứng nhận an toàn UIAA &amp; CE (Bảo hành 24 tháng) trên trang chi tiết sản phẩm
							</label><br><br>
							<label>
								<input type="checkbox" name="summitpro_core_settings[enable_ai_advisor]" value="1" <?php checked( $opts['enable_ai_advisor'], '1' ); ?>>
								Bật Widget Trợ lý AI Tư vấn Thiết bị Leo Núi (Điểm cộng C12)
							</label>
						</fieldset>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="sp_ai_provider">Chế độ Trợ lý AI</label></th>
					<td>
						<select name="summitpro_core_settings[ai_provider]" id="sp_ai_provider">
							<option value="local" <?php selected( $opts['ai_provider'], 'local' ); ?>>Tra cứu thông minh cục bộ (Không cần API Key)</option>
							<option value="gemini" <?php selected( $opts['ai_provider'], 'gemini' ); ?>>Google Gemini API (Đọc SUMMITPRO_GEMINI_API_KEY từ wp-config.php)</option>
							<option value="ollama" <?php selected( $opts['ai_provider'], 'ollama' ); ?>>Ollama AI mã nguồn mở (Tự host qua Docker)</option>
						</select>
						<p class="description">Lưu ý bảo mật: API key Gemini khai báo bằng hằng <code>SUMMITPRO_GEMINI_API_KEY</code> trong <code>wp-config.php</code>, không lưu lên Git.</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="sp_ollama_endpoint">Ollama Endpoint &amp; Model (nếu chọn Ollama)</label></th>
					<td>
						<input name="summitpro_core_settings[ollama_endpoint]" id="sp_ollama_endpoint" type="url" class="regular-text" value="<?php echo esc_attr( $opts['ollama_endpoint'] ); ?>" placeholder="http://ollama:11434/api/generate"><br><br>
						<input name="summitpro_core_settings[ollama_model]" id="sp_ollama_model" type="text" class="regular-text" value="<?php echo esc_attr( $opts['ollama_model'] ); ?>" placeholder="qwen2.5:3b">
					</td>
				</tr>
			</table>
			<?php submit_button( 'Lưu cấu hình SummitPro' ); ?>
		</form>
	</div>
	<?php
}

/**
 * 5. Chèn thẻ xác minh Google Search Console và mã Google Analytics 4 vào <head>.
 */
function summitpro_core_output_tracking_head() {
	$opts = summitpro_core_get_settings();

	// Thẻ meta xác minh quyền sở hữu tên miền trên Google Search Console.
	if ( ! empty( $opts['gsc_verification'] ) ) {
		echo '<meta name="google-site-verification" content="' . esc_attr( $opts['gsc_verification'] ) . '" />' . "\n";
	}

	// Mã đo lường Google Analytics 4 (bỏ qua tài khoản quản trị viên để không làm nhiễu thống kê).
	if ( ! empty( $opts['ga4_id'] ) && ! current_user_can( 'manage_options' ) ) {
		$ga4_id = esc_attr( $opts['ga4_id'] );
		?>
		<!-- Google Analytics 4 (SummitPro Core) -->
		<script async src="https://www.googletagmanager.com/gtag/js?id=<?php echo $ga4_id; ?>"></script>
		<script>
			window.dataLayer = window.dataLayer || [];
			function gtag(){dataLayer.push(arguments);}
			gtag('js', new Date());
			gtag('config', '<?php echo esc_js( $opts['ga4_id'] ); ?>');
		</script>
		<?php
	}
}
add_action( 'wp_head', 'summitpro_core_output_tracking_head', 5 );

/**
 * 6. Khối Chứng nhận an toàn UIAA & CE trên trang chi tiết sản phẩm WooCommerce.
 *    Chuyển từ functions.php sang plugin để bảo toàn tính năng khi đổi theme.
 */
function summitpro_core_product_safety_badge() {
	$opts = summitpro_core_get_settings();
	if ( '1' !== $opts['show_safety_badge'] ) {
		return;
	}

	global $product;
	if ( ! $product ) {
		return;
	}
	?>
	<div class="summit-product-safety-badge">
		<span class="summit-safety-icon" aria-hidden="true">🛡️</span>
		<div class="summit-safety-content">
			<strong>CHỨNG NHẬN AN TOÀN UIAA &amp; CE • BẢO HÀNH 24 THÁNG</strong>
			<span>
				Sản phẩm thiết bị bảo hộ chính hãng, bảo hành 24 tháng theo tiêu chuẩn nhà sản xuất. Hỗ trợ kiểm tra mài mòn cơ học định kỳ tại hệ thống SummitPro.
			</span>
		</div>
	</div>
	<?php
}
add_action( 'woocommerce_single_product_summary', 'summitpro_core_product_safety_badge', 25 );

/**
 * 7. Nút liên hệ nổi Zalo / Facebook / Hotline ở góc màn hình (Tiêu chí A2).
 */
function summitpro_core_floating_contact_buttons() {
	$opts = summitpro_core_get_settings();
	if ( '1' !== $opts['show_floating_buttons'] ) {
		return;
	}

	$zalo_url     = $opts['zalo_url'];
	$facebook_url = $opts['facebook_url'];
	$hotline      = $opts['hotline'];
	$hotline_href = preg_replace( '/[^0-9+]/', '', $hotline );
	?>
	<div class="summit-floating-contact" aria-label="Kênh liên hệ nhanh SummitPro">
		<?php if ( ! empty( $zalo_url ) ) : ?>
			<a href="<?php echo esc_url( $zalo_url ); ?>" target="_blank" rel="noopener noreferrer" class="summit-float-btn summit-float-zalo" aria-label="Chat Zalo SummitPro">
				<span class="summit-float-badge">Zalo</span>
				<span class="summit-float-label">Chat Zalo</span>
			</a>
		<?php endif; ?>

		<?php if ( ! empty( $facebook_url ) ) : ?>
			<a href="<?php echo esc_url( $facebook_url ); ?>" target="_blank" rel="noopener noreferrer" class="summit-float-btn summit-float-fb" aria-label="Nhắn tin Facebook SummitPro">
				<span class="summit-float-badge">f</span>
				<span class="summit-float-label">Facebook</span>
			</a>
		<?php endif; ?>

		<?php if ( ! empty( $hotline_href ) ) : ?>
			<a href="tel:<?php echo esc_attr( $hotline_href ); ?>" class="summit-float-btn summit-float-call" aria-label="Gọi Hotline <?php echo esc_attr( $hotline ); ?>">
				<span class="summit-float-badge">📞</span>
				<span class="summit-float-label"><?php echo esc_html( $hotline ); ?></span>
			</a>
		<?php endif; ?>
	</div>
	<?php
}
add_action( 'wp_footer', 'summitpro_core_floating_contact_buttons', 20 );

/**
 * 8. Shortcode Form Liên Hệ: [summitpro_contact_form] (Tiêu chí A2).
 *    Có xác thực Nonce (chống CSRF), Honeypot (chống spam bot), làm sạch dữ liệu
 *    và lưu trực tiếp vào WP Admin (Liên hệ SummitPro) + gửi email nếu có SMTP.
 *
 * @return string
 */
function summitpro_core_contact_form_shortcode() {
	$status_message = '';
	$status_type    = '';

	$old_values = array(
		'name'    => '',
		'email'   => '',
		'phone'   => '',
		'topic'   => '',
		'message' => '',
	);

	// Xử lý khi người dùng nhấn nút gửi form.
	if ( isset( $_POST['summit_contact_submit'] ) ) {
		// 1) Kiểm tra Nonce chống giả mạo yêu cầu (CSRF).
		if ( ! isset( $_POST['summit_contact_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['summit_contact_nonce'] ) ), 'summit_contact_action' ) ) {
			$status_type    = 'error';
			$status_message = 'Phiên gửi biểu mẫu không hợp lệ. Vui lòng tải lại trang và thử lại.';
		} elseif ( ! empty( $_POST['summit_website'] ) ) {
			// 2) Kiểm tra trường bẫy Honeypot (chỉ bot tự điền mới có giá trị).
			$status_type    = 'error';
			$status_message = 'Yêu cầu bị từ chối do nghi ngờ spam tự động.';
		} else {
			// 3) Chống gửi liên tục (rate-limit 30 giây theo IP).
			$ip_address = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
			$rate_key   = 'summit_cf_limit_' . md5( $ip_address );

			if ( get_transient( $rate_key ) ) {
				$status_type    = 'error';
				$status_message = 'Bạn vừa gửi yêu cầu xong. Vui lòng đợi 30 giây trước khi gửi tiếp.';
			} else {
				// 4) Làm sạch dữ liệu đầu vào.
				$old_values['name']    = isset( $_POST['summit_name'] ) ? sanitize_text_field( wp_unslash( $_POST['summit_name'] ) ) : '';
				$old_values['email']   = isset( $_POST['summit_email'] ) ? sanitize_email( wp_unslash( $_POST['summit_email'] ) ) : '';
				$old_values['phone']   = isset( $_POST['summit_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['summit_phone'] ) ) : '';
				$old_values['topic']   = isset( $_POST['summit_topic'] ) ? sanitize_text_field( wp_unslash( $_POST['summit_topic'] ) ) : 'Tư vấn chung';
				$old_values['message'] = isset( $_POST['summit_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['summit_message'] ) ) : '';

				if ( empty( $old_values['name'] ) || ! is_email( $old_values['email'] ) || empty( $old_values['message'] ) ) {
					$status_type    = 'error';
					$status_message = 'Vui lòng nhập đầy đủ Họ tên, Email hợp lệ và Nội dung cần tư vấn.';
				} else {
					// 5) Lưu bản ghi vào Custom Post Type 'summit_inquiry' trong WP Admin.
					$post_content = sprintf(
						"Họ tên: %s\nEmail: %s\nSố điện thoại: %s\nChủ đề: %s\nThời gian: %s\n\nNội dung:\n%s",
						$old_values['name'],
						$old_values['email'],
						$old_values['phone'],
						$old_values['topic'],
						current_time( 'd/m/Y H:i:s' ),
						$old_values['message']
					);

					$inquiry_id = wp_insert_post(
						array(
							'post_type'    => 'summit_inquiry',
							'post_status'  => 'publish',
							'post_title'   => '[' . $old_values['topic'] . '] ' . $old_values['name'],
							'post_content' => $post_content,
						)
					);

					// 6) Gửi email thông báo (hoạt động tự động khi hosting đã cấu hình SMTP).
					$opts     = summitpro_core_get_settings();
					$to_email = ! empty( $opts['contact_email'] ) ? $opts['contact_email'] : get_option( 'admin_email' );
					$subject  = '[SummitPro Liên Hệ] ' . $old_values['topic'] . ' - ' . $old_values['name'];
					$headers  = array( 'Reply-To: ' . $old_values['name'] . ' <' . $old_values['email'] . '>' );
					@wp_mail( $to_email, $subject, $post_content, $headers );

					if ( $inquiry_id && ! is_wp_error( $inquiry_id ) ) {
						set_transient( $rate_key, 1, 30 );
						$status_type    = 'success';
						$status_message = 'Cảm ơn ' . $old_values['name'] . '! Yêu cầu của bạn đã được SummitPro ghi nhận. Đội ngũ kỹ thuật sẽ phản hồi sớm nhất.';
						$old_values     = array(
							'name'    => '',
							'email'   => '',
							'phone'   => '',
							'topic'   => '',
							'message' => '',
						);
					} else {
						$status_type    = 'error';
						$status_message = 'Không thể lưu yêu cầu lúc này. Vui lòng thử lại sau.';
					}
				}
			}
		}
	}

	ob_start();
	?>
	<div class="summit-contact-card" id="summit-contact-form">
		<div class="summit-contact-header">
			<span class="summit-contact-badge">HỖ TRỢ KHÁCH HÀNG</span>
			<h3>Gửi Yêu Cầu Tư Vấn Thiết Bị Leo Núi</h3>
			<p>Để lại thông tin bên dưới để được hỗ trợ chọn size giày, đai an toàn, dây leo núi hoặc kiểm tra chính sách bảo hành 24 tháng.</p>
		</div>

		<?php if ( ! empty( $status_message ) ) : ?>
			<div class="summit-contact-alert summit-contact-alert--<?php echo esc_attr( $status_type ); ?>" role="alert">
				<?php echo esc_html( $status_message ); ?>
			</div>
		<?php endif; ?>

		<form method="post" action="#summit-contact-form" class="summit-contact-form">
			<?php wp_nonce_field( 'summit_contact_action', 'summit_contact_nonce' ); ?>

			<!-- Trường bẫy Honeypot ẩn đối với người thật để chặn spam bot -->
			<div class="summit-hp-field" aria-hidden="true">
				<label for="summit_website">Website</label>
				<input type="text" name="summit_website" id="summit_website" value="" tabindex="-1" autocomplete="off">
			</div>

			<div class="summit-form-row">
				<div class="summit-form-group">
					<label for="summit_name">Họ và tên <span class="summit-req">*</span></label>
					<input type="text" id="summit_name" name="summit_name" required value="<?php echo esc_attr( $old_values['name'] ); ?>" placeholder="Nguyễn Văn A">
				</div>
				<div class="summit-form-group">
					<label for="summit_phone">Số điện thoại / Zalo</label>
					<input type="tel" id="summit_phone" name="summit_phone" value="<?php echo esc_attr( $old_values['phone'] ); ?>" placeholder="09xx xxx xxx">
				</div>
			</div>

			<div class="summit-form-row">
				<div class="summit-form-group">
					<label for="summit_email">Email liên hệ <span class="summit-req">*</span></label>
					<input type="email" id="summit_email" name="summit_email" required value="<?php echo esc_attr( $old_values['email'] ); ?>" placeholder="email@example.com">
				</div>
				<div class="summit-form-group">
					<label for="summit_topic">Chủ đề cần hỗ trợ</label>
					<select id="summit_topic" name="summit_topic">
						<option value="Tư vấn chọn thiết bị leo núi" <?php selected( $old_values['topic'], 'Tư vấn chọn thiết bị leo núi' ); ?>>Tư vấn chọn thiết bị leo núi</option>
						<option value="Hỏi tiêu chuẩn an toàn UIAA & CE" <?php selected( $old_values['topic'], 'Hỏi tiêu chuẩn an toàn UIAA & CE' ); ?>>Hỏi tiêu chuẩn an toàn UIAA &amp; CE</option>
						<option value="Bảo hành 24 tháng & kiểm tra thiết bị" <?php selected( $old_values['topic'], 'Bảo hành 24 tháng & kiểm tra thiết bị' ); ?>>Bảo hành 24 tháng &amp; kiểm tra thiết bị</option>
						<option value="Hỗ trợ đơn hàng & mã giảm giá" <?php selected( $old_values['topic'], 'Hỗ trợ đơn hàng & mã giảm giá' ); ?>>Hỗ trợ đơn hàng &amp; mã giảm giá</option>
					</select>
				</div>
			</div>

			<div class="summit-form-group">
				<label for="summit_message">Nội dung chi tiết <span class="summit-req">*</span></label>
				<textarea id="summit_message" name="summit_message" rows="5" required placeholder="Mô tả cung đường trekking/leo núi hoặc sản phẩm bạn cần tư vấn..."><?php echo esc_textarea( $old_values['message'] ); ?></textarea>
			</div>

			<button type="submit" name="summit_contact_submit" value="1" class="summit-contact-submit">
				Gửi Yêu Cầu Tư Vấn ➔
			</button>
		</form>
	</div>
	<?php
	return ob_get_clean();
}
add_shortcode( 'summitpro_contact_form', 'summitpro_core_contact_form_shortcode' );


/**
 * 9. Bảo mật: Chặn đăng nhập sai quá 5 lần theo địa chỉ IP (khóa tạm 15 phút) — Tiêu chí B8.
 *    Giúp chống tấn công dò mật khẩu (Brute-Force) ngay cả khi chưa cài thêm plugin ngoài.
 */
function summitpro_login_ip_key() {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
	return 'summit_login_fail_' . md5( $ip );
}

function summitpro_check_login_lockout( $user, $username, $password ) {
	if ( empty( $username ) && empty( $password ) ) {
		return $user;
	}
	$attempts = (int) get_transient( summitpro_login_ip_key() );
	if ( $attempts >= 5 ) {
		return new WP_Error(
			'summit_too_many_retries',
			'<strong>Bảo mật SummitPro:</strong> Bạn đã đăng nhập sai quá 5 lần. Vui lòng thử lại sau 15 phút.'
		);
	}
	return $user;
}
add_filter( 'authenticate', 'summitpro_check_login_lockout', 30, 3 );

function summitpro_record_failed_login( $username ) {
	$key      = summitpro_login_ip_key();
	$attempts = (int) get_transient( $key );
	set_transient( $key, $attempts + 1, 15 * MINUTE_IN_SECONDS );
}
add_action( 'wp_login_failed', 'summitpro_record_failed_login' );

function summitpro_clear_failed_login( $user_login, $user ) {
	delete_transient( summitpro_login_ip_key() );
}
add_action( 'wp_login', 'summitpro_clear_failed_login', 10, 2 );
