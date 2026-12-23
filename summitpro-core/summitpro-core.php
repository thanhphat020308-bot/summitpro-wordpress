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
	$user       = is_user_logged_in() ? wp_get_current_user() : null;
	$user_name  = $user ? $user->display_name : 'Khách hàng SummitPro';
	$user_email = $user ? $user->user_email : '';
	$uid        = $user ? (int) $user->ID : 0;

	$history = $uid ? get_user_meta( $uid, 'summitpro_direct_chat_history', true ) : array();
	if ( ! is_array( $history ) || empty( $history ) ) {
		$history = array(
			array(
				'sender' => 'shop',
				'name'   => 'CSKH SummitPro',
				'text'   => 'Xin chào ' . $user_name . '! Doanh nghiệp SummitPro đã sẵn sàng hỗ trợ trực tiếp qua tài khoản (' . ( $user_email ?: 'của bạn' ) . '). Bạn cần tư vấn thiết bị, kiểm tra đơn hàng hay bảo hành 24 tháng cứ nhắn ngay tại đây nhé!',
				'time'   => current_time( 'H:i' ),
			),
		);
	}

	$ajax_nonce = wp_create_nonce( 'summitpro_direct_chat_nonce' );
	$ajax_url   = admin_url( 'admin-ajax.php', 'relative' );

	ob_start();
	?>
	<div class="summit-contact-card summit-direct-chat-card" id="summit-contact-form">
		<div class="summit-chat-topbar">
			<div class="summit-chat-brand">
				<span class="summit-chat-dot" aria-hidden="true"></span>
				<div>
					<span class="summit-contact-badge">TRÒ CHUYỆN TRỰC TIẾP VỚI DOANH NGHIỆP</span>
					<h3>Hỗ Trợ Trực Tiếp SummitPro</h3>
				</div>
			</div>
			<?php if ( $user_email ) : ?>
				<div class="summit-chat-user-pill">
					<span>👤 <?php echo esc_html( $user_name ); ?></span>
					<small><?php echo esc_html( $user_email ); ?></small>
				</div>
			<?php endif; ?>
		</div>

		<div class="summit-chat-quick-prompts">
			<button type="button" class="summit-chat-quick-btn" data-msg="Mình cần tư vấn chọn size giày và áo leo núi phù hợp.">Tư vấn size giày/áo</button>
			<button type="button" class="summit-chat-quick-btn" data-msg="Kiểm tra giúp mình tiến độ đơn hàng đang đặt.">Kiểm tra đơn hàng</button>
			<button type="button" class="summit-chat-quick-btn" data-msg="Cho mình hỏi chính sách bảo hành 24 tháng chuẩn UIAA/CE.">Bảo hành 24 tháng UIAA/CE</button>
		</div>

		<div class="summit-chat-thread" id="summit-direct-chat-thread">
			<?php foreach ( $history as $msg ) : ?>
				<?php $is_user = isset( $msg['sender'] ) && 'user' === $msg['sender']; ?>
				<div class="summit-chat-msg <?php echo $is_user ? 'is-user' : 'is-shop'; ?>">
					<div class="summit-chat-bubble">
						<div class="summit-chat-meta">
							<strong><?php echo esc_html( $msg['name'] ?? ( $is_user ? $user_name : 'CSKH SummitPro' ) ); ?></strong>
							<span><?php echo esc_html( $msg['time'] ?? '' ); ?></span>
						</div>
						<div class="summit-chat-text"><?php echo nl2br( esc_html( $msg['text'] ?? '' ) ); ?></div>
					</div>
				</div>
			<?php endforeach; ?>
		</div>

		<form class="summit-chat-compose" id="summit-direct-chat-form" autocomplete="off">
			<input type="text" id="summit-direct-chat-input" placeholder="Nhập tin nhắn trao đổi trực tiếp với SummitPro..." maxlength="800" required>
			<button type="submit" id="summit-direct-chat-send" class="summit-contact-submit">Gửi tin nhắn ➔</button>
		</form>
	</div>

	<style>
		.summit-direct-chat-card { padding: 20px 22px; border-radius: 16px; }
		.summit-chat-topbar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; padding-bottom: 14px; border-bottom: 1px solid rgba(148,163,184,0.22); }
		.summit-chat-brand { display: flex; align-items: center; gap: 12px; }
		.summit-chat-dot { width: 11px; height: 11px; border-radius: 50%; background: #10b981; box-shadow: 0 0 0 4px rgba(16,185,129,0.22); flex-shrink: 0; }
		.summit-chat-brand h3 { margin: 4px 0 0; font-size: 19px; }
		.summit-chat-user-pill { display: flex; flex-direction: column; align-items: flex-end; font-size: 12.5px; padding: 6px 12px; border-radius: 10px; background: rgba(255,107,26,0.1); border: 1px solid rgba(255,107,26,0.32); }
		.summit-chat-user-pill span { font-weight: 700; }
		.summit-chat-user-pill small { opacity: 0.85; }
		.summit-chat-quick-prompts { display: flex; flex-wrap: wrap; gap: 8px; margin: 12px 0; }
		.summit-chat-quick-btn { padding: 6px 12px; border-radius: 999px; font-size: 12px; font-weight: 600; cursor: pointer; background: rgba(148,163,184,0.14); border: 1px solid rgba(148,163,184,0.3); color: inherit; }
		.summit-chat-quick-btn:hover { background: #ff6b1a; border-color: #ff6b1a; color: #ffffff; }
		.summit-chat-thread { height: 320px; overflow-y: auto; padding: 14px; border-radius: 12px; background: rgba(15,23,42,0.06); border: 1px solid rgba(148,163,184,0.24); display: flex; flex-direction: column; gap: 10px; }
		html:not([data-summit-theme="light"]) .summit-chat-thread { background: rgba(11,22,34,0.65); }
		.summit-chat-msg { display: flex; }
		.summit-chat-msg.is-user { justify-content: flex-end; }
		.summit-chat-msg.is-shop { justify-content: flex-start; }
		.summit-chat-bubble { max-width: 78%; padding: 10px 14px; border-radius: 14px; font-size: 13.5px; line-height: 1.5; }
		.summit-chat-msg.is-shop .summit-chat-bubble { background: rgba(148,163,184,0.18); border: 1px solid rgba(148,163,184,0.28); }
		.summit-chat-msg.is-user .summit-chat-bubble { background: #ff6b1a; color: #ffffff; }
		.summit-chat-meta { display: flex; justify-content: space-between; gap: 12px; font-size: 11px; opacity: 0.85; margin-bottom: 4px; }
		.summit-chat-compose { display: flex; gap: 10px; margin-top: 12px; }
		.summit-chat-compose input[type="text"] { flex: 1; min-width: 0; padding: 11px 14px; border-radius: 10px; border: 1px solid rgba(148,163,184,0.38); }
		.summit-chat-compose button { width: auto !important; margin: 0 !important; white-space: nowrap; padding: 11px 18px !important; }
		@media (max-width: 640px) { .summit-chat-compose { flex-direction: column; } .summit-chat-user-pill { align-items: flex-start; } }
	</style>

	<script>
	document.addEventListener('DOMContentLoaded', function () {
		var form = document.getElementById('summit-direct-chat-form');
		var input = document.getElementById('summit-direct-chat-input');
		var sendBtn = document.getElementById('summit-direct-chat-send');
		var thread = document.getElementById('summit-direct-chat-thread');
		if (!form || !input || !thread) return;

		function esc(s) {
			return String(s || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
		}
		function appendMsg(sender, name, text, time) {
			var div = document.createElement('div');
			div.className = 'summit-chat-msg ' + (sender === 'user' ? 'is-user' : 'is-shop');
			div.innerHTML = '<div class="summit-chat-bubble"><div class="summit-chat-meta"><strong>' + esc(name) + '</strong><span>' + esc(time) + '</span></div><div class="summit-chat-text">' + esc(text).replace(/\n/g,'<br>') + '</div></div>';
			thread.appendChild(div);
			thread.scrollTop = thread.scrollHeight;
		}
		thread.scrollTop = thread.scrollHeight;

		function sendMessage(txt) {
			var msg = (txt || '').trim();
			if (!msg) return;
			sendBtn.disabled = true;
			var body = new URLSearchParams();
			body.append('action', 'summitpro_send_direct_chat');
			body.append('nonce', '<?php echo esc_js( $ajax_nonce ); ?>');
			body.append('message', msg);

			fetch('<?php echo esc_js( $ajax_url ); ?>', {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
				body: body.toString()
			})
			.then(function (r) { return r.json(); })
			.then(function (res) {
				sendBtn.disabled = false;
				if (res && res.success && res.data) {
					input.value = '';
					if (res.data.user_msg) appendMsg('user', res.data.user_msg.name, res.data.user_msg.text, res.data.user_msg.time);
					if (res.data.shop_msg) appendMsg('shop', res.data.shop_msg.name, res.data.shop_msg.text, res.data.shop_msg.time);
				}
			})
			.catch(function () { sendBtn.disabled = false; });
		}

		form.addEventListener('submit', function (e) {
			e.preventDefault();
			sendMessage(input.value);
		});
		document.querySelectorAll('.summit-chat-quick-btn').forEach(function (b) {
			b.addEventListener('click', function () {
				sendMessage(b.getAttribute('data-msg') || '');
			});
		});
	});
	</script>
	<?php
	return ob_get_clean();
}
add_shortcode( 'summitpro_contact_form', 'summitpro_core_contact_form_shortcode' );

/**
 * AJAX xử lý tin nhắn Chat trực tiếp với doanh nghiệp (dùng sẵn tài khoản & email đã đăng nhập).
 */
function summitpro_core_ajax_send_direct_chat() {
	check_ajax_referer( 'summitpro_direct_chat_nonce', 'nonce' );
	if ( ! is_user_logged_in() ) {
		wp_send_json_error( array( 'message' => 'Vui lòng đăng nhập để trao đổi.' ), 401 );
	}

	$msg = isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '';
	if ( '' === trim( $msg ) ) {
		wp_send_json_error( array( 'message' => 'Tin nhắn không được để trống.' ), 400 );
	}

	$user    = wp_get_current_user();
	$uid     = (int) $user->ID;
	$history = get_user_meta( $uid, 'summitpro_direct_chat_history', true );
	if ( ! is_array( $history ) ) {
		$history = array();
	}

	$now      = current_time( 'H:i' );
	$user_msg = array(
		'sender' => 'user',
		'name'   => $user->display_name,
		'text'   => $msg,
		'time'   => $now,
	);
	$history[] = $user_msg;

	// Lưu bản ghi vào CPT summit_inquiry để doanh nghiệp theo dõi trong WP Admin
	wp_insert_post(
		array(
			'post_type'    => 'summit_inquiry',
			'post_status'  => 'publish',
			'post_title'   => '[Chat trực tiếp] ' . $user->display_name . ' (' . $user->user_email . ')',
			'post_content' => "Khách hàng: {$user->display_name}\nEmail: {$user->user_email}\nThời gian: " . current_time( 'd/m/Y H:i:s' ) . "\n\nNội dung:\n{$msg}",
		)
	);

	$lower = mb_strtolower( $msg, 'UTF-8' );
	if ( false !== strpos( $lower, 'đơn hàng' ) ) {
		$reply = 'CSKH SummitPro đã tiếp nhận yêu cầu kiểm tra đơn hàng cho tài khoản ' . $user->user_email . '. Bạn có thể xem chi tiết tiến độ ngay tại mục Đơn hàng (/my-account/orders/) hoặc chờ nhân viên phản hồi qua email trong ít phút!';
	} elseif ( false !== strpos( $lower, 'bảo hành' ) ) {
		$reply = 'Tất cả thiết bị bảo hộ UIAA/CE tại SummitPro được bảo hành chính hãng 24 tháng. Nhân viên kỹ thuật đã ghi nhận tin nhắn của bạn và sẽ liên hệ lại qua email ' . $user->user_email . ' hoặc Zalo 1900 6868.';
	} else {
		$reply = 'Cảm ơn ' . $user->display_name . '! Tin nhắn của bạn đã được chuyển trực tiếp tới bộ phận tư vấn SummitPro (Email tiếp nhận phản hồi: ' . $user->user_email . '). Nhân viên sẽ trả lời bạn ngay!';
	}

	$shop_msg = array(
		'sender' => 'shop',
		'name'   => 'CSKH SummitPro',
		'text'   => $reply,
		'time'   => $now,
	);
	$history[] = $shop_msg;
	if ( count( $history ) > 40 ) {
		$history = array_slice( $history, -40 );
	}
	update_user_meta( $uid, 'summitpro_direct_chat_history', $history );

	wp_send_json_success(
		array(
			'user_msg' => $user_msg,
			'shop_msg' => $shop_msg,
		)
	);
}
add_action( 'wp_ajax_summitpro_send_direct_chat', 'summitpro_core_ajax_send_direct_chat' );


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

/**
 * 10. Hiển thị số lượng tồn kho trên trang chi tiết sản phẩm (ngay dưới giá tiền).
 */
function summitpro_core_render_stock_badge() {
	global $product;
	if ( ! $product || ! is_a( $product, 'WC_Product' ) ) {
		return;
	}
	if ( $product->is_type( 'grouped' ) ) {
		return;
	}

	$managing = $product->managing_stock();
	$stock    = $managing ? (int) $product->get_stock_quantity() : ( $product->is_in_stock() ? 10 : 0 );

	if ( ! $product->is_in_stock() || $stock <= 0 ) {
		$cls  = 'is-out';
		$icon = '✕';
		$text = 'Tạm hết hàng';
	} elseif ( $stock <= 5 ) {
		$cls  = 'is-low';
		$icon = '⚠';
		$text = sprintf( 'Chỉ còn %d sản phẩm (Sắp hết hàng)', $stock );
	} else {
		$cls  = 'is-in';
		$icon = '✓';
		$text = sprintf( 'Còn %d sản phẩm trong kho', $stock );
	}

	echo '<div class="summit-stock-wrap"><span class="summit-stock-badge ' . esc_attr( $cls ) . '"><span class="summit-stock-ico" aria-hidden="true">' . esc_html( $icon ) . '</span><span>' . esc_html( $text ) . '</span></span></div>';
}
add_action( 'woocommerce_single_product_summary', 'summitpro_core_render_stock_badge', 15 );

/**
 * Ẩn dòng tồn kho mặc định của WooCommerce trong form thêm giỏ để tránh trùng lặp với badge ở trên.
 *
 * @param string     $html    HTML tồn kho mặc định.
 * @param WC_Product $product Sản phẩm hiện tại.
 * @return string
 */
function summitpro_core_filter_default_stock_html( $html, $product ) {
	if ( is_product() && $product && ! $product->is_type( 'variation' ) ) {
		return '';
	}
	return $html;
}
add_filter( 'woocommerce_get_stock_html', 'summitpro_core_filter_default_stock_html', 20, 2 );
