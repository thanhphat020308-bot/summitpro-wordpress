<?php
/**
 * Plugin Name: SummitPro Account & Profile
 * Description: Mở rộng Đăng ký / Đăng nhập bằng Email và Hồ sơ cá nhân leo núi (chiều cao, cân nặng, cỡ chân, địa chỉ) trên WooCommerce /my-account/, giữ nguyên chống brute-force của SummitPro Core.
 * Version: 1.0.0
 * Author: SummitPro
 * Text Domain: summitpro-account-profile
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SUMMITPRO_AUTH_VERSION', '1.0.0' );
define( 'SUMMITPRO_AUTH_PATH', plugin_dir_path( __FILE__ ) );
define( 'SUMMITPRO_AUTH_URL', plugin_dir_url( __FILE__ ) );

/**
 * Kích hoạt plugin: bật đăng ký trên /my-account/ và cho phép khách tự đặt mật khẩu.
 */
function summitpro_auth_activate() {
	update_option( 'woocommerce_enable_myaccount_registration', 'yes' );
	update_option( 'woocommerce_registration_generate_username', 'yes' );
	update_option( 'woocommerce_registration_generate_password', 'no' );
}
register_activation_hook( __FILE__, 'summitpro_auth_activate' );

/**
 * Nạp CSS có điều kiện chỉ trên trang /my-account/ hoặc trang chứa [summitpro_auth].
 */
function summitpro_auth_enqueue_assets() {
	global $post;
	$is_my_account = function_exists( 'is_account_page' ) && is_account_page();
	$has_shortcode = is_singular() && $post instanceof WP_Post && has_shortcode( $post->post_content, 'summitpro_auth' );

	if ( ! $is_my_account && ! $has_shortcode ) {
		return;
	}

	$css_file = SUMMITPRO_AUTH_PATH . 'assets/css/account-profile.css';
	$ver      = SUMMITPRO_AUTH_VERSION . '.' . ( file_exists( $css_file ) ? filemtime( $css_file ) : '1' );
	wp_enqueue_style( 'summitpro-auth-css', SUMMITPRO_AUTH_URL . 'assets/css/account-profile.css', array(), $ver );
}
add_action( 'wp_enqueue_scripts', 'summitpro_auth_enqueue_assets', 30 );

/**
 * Đảm bảo WordPress luôn hỗ trợ đăng nhập bằng Email + Mật khẩu trước khi qua lớp khóa brute-force (priority 30).
 */
add_filter( 'authenticate', 'wp_authenticate_email_password', 20, 3 );

/**
 * Thêm trường Họ và tên, Số điện thoại và Nhập lại mật khẩu vào form Đăng ký WooCommerce.
 */
function summitpro_auth_register_form_fields() {
	$full_name = isset( $_POST['summitpro_full_name'] ) ? sanitize_text_field( wp_unslash( $_POST['summitpro_full_name'] ) ) : '';
	$phone     = isset( $_POST['summitpro_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['summitpro_phone'] ) ) : '';
	?>
	<p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
		<label for="reg_summitpro_full_name"><?php esc_html_e( 'Họ và tên / Tên hiển thị', 'summitpro-account-profile' ); ?>&nbsp;<span class="required">*</span></label>
		<input type="text" class="woocommerce-Input woocommerce-Input--text input-text" name="summitpro_full_name" id="reg_summitpro_full_name" autocomplete="name" value="<?php echo esc_attr( $full_name ); ?>" placeholder="Ví dụ: Nguyễn Văn A" required />
	</p>

	<p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
		<label for="reg_summitpro_phone"><?php esc_html_e( 'Số điện thoại (tùy chọn)', 'summitpro-account-profile' ); ?></label>
		<input type="tel" class="woocommerce-Input woocommerce-Input--text input-text" name="summitpro_phone" id="reg_summitpro_phone" autocomplete="tel" value="<?php echo esc_attr( $phone ); ?>" placeholder="Ví dụ: 0901234567" />
	</p>
	<?php
}
add_action( 'woocommerce_register_form_start', 'summitpro_auth_register_form_fields' );

/**
 * Thêm ô Nhập lại mật khẩu ngay sau ô Mật khẩu trong form Đăng ký WooCommerce.
 */
function summitpro_auth_register_confirm_password_field() {
	?>
	<p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
		<label for="reg_summitpro_password_confirm"><?php esc_html_e( 'Nhập lại mật khẩu', 'summitpro-account-profile' ); ?>&nbsp;<span class="required">*</span></label>
		<input type="password" class="woocommerce-Input woocommerce-Input--text input-text" name="summitpro_password_confirm" id="reg_summitpro_password_confirm" autocomplete="new-password" required />
	</p>
	<?php
}
add_action( 'woocommerce_register_form', 'summitpro_auth_register_confirm_password_field', 5 );

/**
 * Kiểm tra dữ liệu đăng ký: Email hợp lệ/trùng, Họ tên, Mật khẩu 2 lần khớp nhau, SĐT hợp lệ.
 *
 * @param WP_Error $errors   Đối tượng lỗi đăng ký.
 * @param string   $username Tên đăng nhập.
 * @param string   $email    Email đăng ký.
 * @return WP_Error
 */
function summitpro_auth_validate_registration( $errors, $username, $email ) {
	$full_name = isset( $_POST['summitpro_full_name'] ) ? sanitize_text_field( wp_unslash( $_POST['summitpro_full_name'] ) ) : '';
	$phone     = isset( $_POST['summitpro_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['summitpro_phone'] ) ) : '';
	$pass1     = isset( $_POST['password'] ) ? (string) wp_unslash( $_POST['password'] ) : '';
	$pass2     = isset( $_POST['summitpro_password_confirm'] ) ? (string) wp_unslash( $_POST['summitpro_password_confirm'] ) : '';

	if ( '' === trim( $full_name ) ) {
		$errors->add( 'summitpro_name_required', 'Vui lòng nhập Họ và tên / Tên hiển thị của bạn.' );
	}

	if ( '' === trim( $email ) || ! is_email( $email ) ) {
		$errors->add( 'summitpro_email_invalid', 'Địa chỉ email không hợp lệ. Vui lòng kiểm tra lại.' );
	} elseif ( email_exists( $email ) ) {
		$errors->add( 'summitpro_email_exists', 'Email này đã được đăng ký tài khoản SummitPro. Vui lòng đăng nhập hoặc dùng chức năng Quên mật khẩu.' );
	}

	if ( strlen( $pass1 ) < 6 ) {
		$errors->add( 'summitpro_pass_short', 'Mật khẩu phải có ít nhất 6 ký tự để đảm bảo an toàn tài khoản.' );
	} elseif ( $pass1 !== $pass2 ) {
		$errors->add( 'summitpro_pass_mismatch', 'Mật khẩu nhập lại không khớp. Vui lòng kiểm tra lại cả 2 ô mật khẩu.' );
	}

	if ( '' !== trim( $phone ) && ! preg_match( '/^[0-9+\-\s().]{8,20}$/', $phone ) ) {
		$errors->add( 'summitpro_phone_invalid', 'Số điện thoại không đúng định dạng (chỉ gồm số, dấu +, khoảng trắng, tối thiểu 8 ký tự).' );
	}

	return $errors;
}
add_filter( 'woocommerce_registration_errors', 'summitpro_auth_validate_registration', 10, 3 );

/**
 * Tách Họ tên thành first_name & last_name theo tên tiếng Việt.
 *
 * @param string $full_name Họ và tên đầy đủ.
 * @return array{first_name:string,last_name:string}
 */
function summitpro_auth_split_name( $full_name ) {
	$parts = preg_split( '/\s+/', trim( $full_name ) );
	if ( ! is_array( $parts ) || empty( $parts ) ) {
		return array( 'first_name' => '', 'last_name' => '' );
	}
	if ( 1 === count( $parts ) ) {
		return array( 'first_name' => $parts[0], 'last_name' => '' );
	}
	$first = array_pop( $parts );
	$last  = implode( ' ', $parts );
	return array( 'first_name' => $first, 'last_name' => $last );
}

/**
 * Lưu Họ tên, Tên hiển thị và Số điện thoại khi tạo tài khoản mới thành công.
 *
 * @param int $customer_id ID người dùng vừa tạo.
 */
function summitpro_auth_save_registration_fields( $customer_id ) {
	$full_name = isset( $_POST['summitpro_full_name'] ) ? sanitize_text_field( wp_unslash( $_POST['summitpro_full_name'] ) ) : '';
	$phone     = isset( $_POST['summitpro_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['summitpro_phone'] ) ) : '';

	if ( '' !== $full_name ) {
		$split = summitpro_auth_split_name( $full_name );
		wp_update_user(
			array(
				'ID'           => $customer_id,
				'display_name' => $full_name,
				'nickname'     => $full_name,
				'first_name'   => $split['first_name'],
				'last_name'    => $split['last_name'],
			)
		);
		update_user_meta( $customer_id, 'billing_first_name', $split['first_name'] );
		update_user_meta( $customer_id, 'billing_last_name', $split['last_name'] );
	}

	if ( '' !== $phone ) {
		update_user_meta( $customer_id, 'summitpro_phone', $phone );
		update_user_meta( $customer_id, 'billing_phone', $phone );
	}
}
add_action( 'woocommerce_created_customer', 'summitpro_auth_save_registration_fields' );

/**
 * Việt hóa thông báo lỗi đăng nhập (giữ nguyên thông báo khóa brute-force từ SummitPro Core).
 *
 * @param string $error Thông báo lỗi gốc.
 * @return string
 */
function summitpro_auth_localize_login_error( $error ) {
	if ( false !== stripos( $error, 'Quá nhiều lần đăng nhập sai' ) ) {
		return $error;
	}
	if ( false !== stripos( $error, 'The password you entered' ) || false !== stripos( $error, 'incorrect' ) ) {
		return 'Email/Tên đăng nhập hoặc mật khẩu chưa chính xác. Vui lòng kiểm tra lại (tối đa 5 lần sai trước khi tạm khóa 15 phút).';
	}
	if ( false !== stripos( $error, 'Unknown email address' ) || false !== stripos( $error, 'not registered on this site' ) ) {
		return 'Email hoặc tên đăng nhập này chưa được đăng ký trên SummitPro.';
	}
	return $error;
}
add_filter( 'login_errors', 'summitpro_auth_localize_login_error' );

/**
 * Thêm các trường Hồ sơ cá nhân & Thông số leo núi vào /my-account/edit-account/.
 */
function summitpro_profile_edit_account_fields() {
	$user_id = get_current_user_id();
	if ( ! $user_id ) {
		return;
	}

	$phone   = get_user_meta( $user_id, 'summitpro_phone', true );
	if ( '' === $phone ) {
		$phone = get_user_meta( $user_id, 'billing_phone', true );
	}
	$address = get_user_meta( $user_id, 'billing_address_1', true );
	$city    = get_user_meta( $user_id, 'billing_city', true );
	$height  = get_user_meta( $user_id, 'summitpro_height', true );
	$weight  = get_user_meta( $user_id, 'summitpro_weight', true );
	$shoe_eu = get_user_meta( $user_id, 'summitpro_shoe_eu', true );
	?>
	<fieldset class="summitpro-profile-fieldset">
		<legend><?php esc_html_e( 'Thông tin liên hệ & Địa chỉ mặc định', 'summitpro-account-profile' ); ?></legend>
		<?php wp_nonce_field( 'summitpro_profile_save', 'summitpro_profile_nonce' ); ?>

		<p class="woocommerce-form-row woocommerce-form-row--first form-row form-row-first">
			<label for="summitpro_phone"><?php esc_html_e( 'Số điện thoại', 'summitpro-account-profile' ); ?></label>
			<input type="tel" class="woocommerce-Input woocommerce-Input--text input-text" name="summitpro_phone" id="summitpro_phone" value="<?php echo esc_attr( $phone ); ?>" placeholder="0901234567" />
		</p>

		<p class="woocommerce-form-row woocommerce-form-row--last form-row form-row-last">
			<label for="summitpro_city"><?php esc_html_e( 'Tỉnh / Thành phố', 'summitpro-account-profile' ); ?></label>
			<input type="text" class="woocommerce-Input woocommerce-Input--text input-text" name="summitpro_city" id="summitpro_city" value="<?php echo esc_attr( $city ); ?>" placeholder="TP. Hồ Chí Minh / Hà Nội..." />
		</p>

		<p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
			<label for="summitpro_address"><?php esc_html_e( 'Địa chỉ mặc định', 'summitpro-account-profile' ); ?></label>
			<input type="text" class="woocommerce-Input woocommerce-Input--text input-text" name="summitpro_address" id="summitpro_address" value="<?php echo esc_attr( $address ); ?>" placeholder="Số nhà, tên đường, phường/xã..." />
		</p>
	</fieldset>

	<fieldset class="summitpro-profile-fieldset">
		<legend><?php esc_html_e( 'Thông số tham chiếu leo núi (dùng cho gợi ý Size)', 'summitpro-account-profile' ); ?></legend>

		<p class="woocommerce-form-row woocommerce-form-row--first form-row form-row-first">
			<label for="summitpro_height"><?php esc_html_e( 'Chiều cao (cm)', 'summitpro-account-profile' ); ?></label>
			<input type="number" class="woocommerce-Input woocommerce-Input--text input-text" name="summitpro_height" id="summitpro_height" min="100" max="230" value="<?php echo esc_attr( $height ); ?>" placeholder="170" />
		</p>

		<p class="woocommerce-form-row woocommerce-form-row--last form-row form-row-last">
			<label for="summitpro_weight"><?php esc_html_e( 'Cân nặng (kg)', 'summitpro-account-profile' ); ?></label>
			<input type="number" class="woocommerce-Input woocommerce-Input--text input-text" name="summitpro_weight" id="summitpro_weight" min="30" max="180" value="<?php echo esc_attr( $weight ); ?>" placeholder="64" />
		</p>

		<p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
			<label for="summitpro_shoe_eu"><?php esc_html_e( 'Cỡ chân (Size EU)', 'summitpro-account-profile' ); ?></label>
			<input type="number" class="woocommerce-Input woocommerce-Input--text input-text" name="summitpro_shoe_eu" id="summitpro_shoe_eu" min="34" max="47" value="<?php echo esc_attr( $shoe_eu ); ?>" placeholder="41" />
		</p>

		<?php if ( function_exists( 'wc_get_account_endpoint_url' ) ) : ?>
			<div class="summitpro-profile-passport-box">
				<span>🛡️ Thiết bị bảo hộ UIAA/CE đã đăng ký của bạn:</span>
				<a class="button summitpro-profile-passport-btn" href="<?php echo esc_url( wc_get_account_endpoint_url( 'gear-passport' ) ); ?>">Mở Gear Safety Passport →</a>
			</div>
		<?php endif; ?>
	</fieldset>
	<?php
}
add_action( 'woocommerce_edit_account_form', 'summitpro_profile_edit_account_fields' );

/**
 * Kiểm tra hợp lệ các trường Hồ sơ mở rộng trước khi lưu.
 *
 * @param WP_Error $errors Đối tượng lỗi WooCommerce.
 * @param stdClass $user   Đối tượng user sắp lưu.
 */
function summitpro_profile_validate_account_fields( $errors, $user ) {
	if ( ! isset( $_POST['summitpro_profile_nonce'] ) ) {
		return;
	}
	$nonce = sanitize_text_field( wp_unslash( $_POST['summitpro_profile_nonce'] ) );
	if ( ! wp_verify_nonce( $nonce, 'summitpro_profile_save' ) ) {
		$errors->add( 'summitpro_profile_nonce_err', 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang và thử lưu lại.' );
		return;
	}

	$phone = isset( $_POST['summitpro_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['summitpro_phone'] ) ) : '';
	if ( '' !== $phone && ! preg_match( '/^[0-9+\-\s().]{8,20}$/', $phone ) ) {
		$errors->add( 'summitpro_profile_phone', 'Số điện thoại không hợp lệ (cần 8–20 ký tự số).' );
	}

	$height_raw = isset( $_POST['summitpro_height'] ) ? trim( (string) wp_unslash( $_POST['summitpro_height'] ) ) : '';
	if ( '' !== $height_raw ) {
		$h = absint( $height_raw );
		if ( $h < 100 || $h > 230 ) {
			$errors->add( 'summitpro_profile_height', 'Chiều cao tham chiếu cần nằm trong khoảng 100 – 230 cm.' );
		}
	}

	$weight_raw = isset( $_POST['summitpro_weight'] ) ? trim( (string) wp_unslash( $_POST['summitpro_weight'] ) ) : '';
	if ( '' !== $weight_raw ) {
		$w = absint( $weight_raw );
		if ( $w < 30 || $w > 180 ) {
			$errors->add( 'summitpro_profile_weight', 'Cân nặng tham chiếu cần nằm trong khoảng 30 – 180 kg.' );
		}
	}

	$shoe_raw = isset( $_POST['summitpro_shoe_eu'] ) ? trim( (string) wp_unslash( $_POST['summitpro_shoe_eu'] ) ) : '';
	if ( '' !== $shoe_raw ) {
		$eu = absint( $shoe_raw );
		if ( $eu < 34 || $eu > 47 ) {
			$errors->add( 'summitpro_profile_shoe', 'Cỡ chân EU cần nằm trong khoảng 34 – 47.' );
		}
	}
}
add_action( 'woocommerce_save_account_details_errors', 'summitpro_profile_validate_account_fields', 10, 2 );

/**
 * Lưu thông tin Hồ sơ mở rộng vào user_meta khi khách nhấn Lưu thay đổi.
 *
 * @param int $user_id ID người dùng.
 */
function summitpro_profile_save_account_fields( $user_id ) {
	if ( ! $user_id || ! isset( $_POST['summitpro_profile_nonce'] ) ) {
		return;
	}
	$nonce = sanitize_text_field( wp_unslash( $_POST['summitpro_profile_nonce'] ) );
	if ( ! wp_verify_nonce( $nonce, 'summitpro_profile_save' ) ) {
		return;
	}

	$phone   = isset( $_POST['summitpro_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['summitpro_phone'] ) ) : '';
	$address = isset( $_POST['summitpro_address'] ) ? sanitize_text_field( wp_unslash( $_POST['summitpro_address'] ) ) : '';
	$city    = isset( $_POST['summitpro_city'] ) ? sanitize_text_field( wp_unslash( $_POST['summitpro_city'] ) ) : '';
	$height  = isset( $_POST['summitpro_height'] ) ? trim( (string) wp_unslash( $_POST['summitpro_height'] ) ) : '';
	$weight  = isset( $_POST['summitpro_weight'] ) ? trim( (string) wp_unslash( $_POST['summitpro_weight'] ) ) : '';
	$shoe_eu = isset( $_POST['summitpro_shoe_eu'] ) ? trim( (string) wp_unslash( $_POST['summitpro_shoe_eu'] ) ) : '';

	update_user_meta( $user_id, 'summitpro_phone', $phone );
	update_user_meta( $user_id, 'billing_phone', $phone );
	update_user_meta( $user_id, 'billing_address_1', $address );
	update_user_meta( $user_id, 'billing_city', $city );
	update_user_meta( $user_id, 'summitpro_height', '' !== $height ? absint( $height ) : '' );
	update_user_meta( $user_id, 'summitpro_weight', '' !== $weight ? absint( $weight ) : '' );
	update_user_meta( $user_id, 'summitpro_shoe_eu', '' !== $shoe_eu ? absint( $shoe_eu ) : '' );
}
add_action( 'woocommerce_save_account_details', 'summitpro_profile_save_account_fields' );

/**
 * Hiển thị thẻ liên kết nhanh tới Hồ sơ & Gear Safety Passport trên Dashboard /my-account/.
 */
function summitpro_profile_dashboard_links() {
	if ( ! is_user_logged_in() || ! function_exists( 'wc_get_account_endpoint_url' ) ) {
		return;
	}
	$user = wp_get_current_user();
	$h    = get_user_meta( $user->ID, 'summitpro_height', true );
	$w    = get_user_meta( $user->ID, 'summitpro_weight', true );
	$eu   = get_user_meta( $user->ID, 'summitpro_shoe_eu', true );
	?>
	<div class="summitpro-profile-dash-card">
		<div class="summitpro-profile-dash-info">
			<strong>Hồ sơ leo núi SummitPro: <?php echo esc_html( $user->display_name ); ?></strong>
			<span>
				<?php
				if ( $h || $w || $eu ) {
					echo esc_html( sprintf( 'Thông số: %scm • %skg • Cỡ chân EU %s', $h ?: '--', $w ?: '--', $eu ?: '--' ) );
				} else {
					echo 'Chưa cập nhật thông số chiều cao / cân nặng / cỡ chân để gợi ý size.';
				}
				?>
			</span>
		</div>
		<div class="summitpro-profile-dash-actions">
			<a class="button" href="<?php echo esc_url( wc_get_endpoint_url( 'edit-account', '', wc_get_page_permalink( 'myaccount' ) ) ); ?>">Cập nhật hồ sơ</a>
			<a class="button summitpro-profile-passport-btn" href="<?php echo esc_url( wc_get_account_endpoint_url( 'gear-passport' ) ); ?>">🛡️ Gear Safety Passport</a>
		</div>
	</div>
	<?php
}
add_action( 'woocommerce_account_dashboard', 'summitpro_profile_dashboard_links' );

/**
 * Shortcode [summitpro_auth] dự phòng cho trang Đăng nhập / Đăng ký riêng nếu cần.
 *
 * @return string
 */
function summitpro_auth_shortcode() {
	if ( ! function_exists( 'wc_get_template' ) ) {
		return '';
	}
	ob_start();
	if ( is_user_logged_in() ) {
		$user = wp_get_current_user();
		?>
		<div class="summitpro-profile-dash-card">
			<div class="summitpro-profile-dash-info">
				<strong>Xin chào, <?php echo esc_html( $user->display_name ); ?></strong>
				<span>Email: <?php echo esc_html( $user->user_email ); ?></span>
			</div>
			<div class="summitpro-profile-dash-actions">
				<a class="button" href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>">Vào Tài khoản</a>
				<a class="button summitpro-profile-passport-btn" href="<?php echo esc_url( wc_get_account_endpoint_url( 'gear-passport' ) ); ?>">🛡️ Gear Safety Passport</a>
				<a class="button" href="<?php echo esc_url( wp_logout_url( wc_get_page_permalink( 'myaccount' ) ) ); ?>">Đăng xuất</a>
			</div>
		</div>
		<?php
	} else {
		wc_get_template( 'myaccount/form-login.php' );
	}
	return ob_get_clean();
}
add_shortcode( 'summitpro_auth', 'summitpro_auth_shortcode' );

/**
 * Hiển thị cụm Tài khoản (Avatar tròn to + nút Đăng xuất / Đổi tài khoản bên dưới)
 * nằm ở hàng trên cùng bên cạnh thanh tìm kiếm (#masthead > .col-full).
 */
function summitpro_auth_header_account_icon() {
	if ( ! function_exists( 'wc_get_page_permalink' ) ) {
		return;
	}
	$account_url = wc_get_page_permalink( 'myaccount' );
	if ( ! $account_url ) {
		return;
	}

	$logged_in = is_user_logged_in();
	if ( ! $logged_in ) {
		?>
		<div class="summitpro-header-account-wrap">
			<a class="summitpro-header-avatar-btn" href="<?php echo esc_url( $account_url ); ?>" title="Đăng nhập / Đăng ký tài khoản" aria-label="Đăng nhập / Đăng ký tài khoản">
				<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
					<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
					<circle cx="12" cy="7" r="4"></circle>
				</svg>
			</a>
			<a class="summitpro-header-sub-action" href="<?php echo esc_url( $account_url ); ?>">Đăng nhập</a>
		</div>
		<?php
		return;
	}

	$user       = wp_get_current_user();
	$avatar_img = get_avatar( $user->ID, 48, '', $user->display_name, array( 'class' => 'summitpro-header-avatar-img' ) );
	$edit_url   = function_exists( 'wc_get_account_endpoint_url' ) ? wc_get_account_endpoint_url( 'edit-account' ) : $account_url;
	$orders_url = function_exists( 'wc_get_account_endpoint_url' ) ? wc_get_account_endpoint_url( 'orders' ) : $account_url;
	$pass_url   = function_exists( 'wc_get_account_endpoint_url' ) ? wc_get_account_endpoint_url( 'gear-passport' ) : $account_url;
	$logout_url = wp_logout_url( $account_url );
	?>
	<div class="summitpro-header-account-wrap" id="summitpro-account-dropdown-wrap">
		<button type="button" class="summitpro-header-avatar-btn is-logged-in" id="summitpro-account-toggle" aria-expanded="false" aria-haspopup="true" title="<?php echo esc_attr( 'Tài khoản: ' . $user->display_name ); ?>">
			<?php
			if ( $avatar_img ) {
				echo wp_kses_post( $avatar_img );
			} else {
				?>
				<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
					<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
					<circle cx="12" cy="7" r="4"></circle>
				</svg>
				<?php
			}
			?>
		</button>
		<a class="summitpro-header-sub-action is-logout-link" href="<?php echo esc_url( $logout_url ); ?>" title="Đăng xuất để đổi tài khoản khác">Đăng xuất</a>
		<div class="summitpro-account-dropdown" id="summitpro-account-dropdown" hidden>
			<div class="summitpro-account-dd-head">
				<strong><?php echo esc_html( $user->display_name ); ?></strong>
				<span><?php echo esc_html( $user->user_email ); ?></span>
			</div>
			<a href="<?php echo esc_url( $edit_url ); ?>">👤 Hồ sơ của tôi</a>
			<a href="<?php echo esc_url( $orders_url ); ?>">📦 Đơn hàng</a>
			<a href="<?php echo esc_url( $pass_url ); ?>">🛡️ Gear Safety Passport</a>
			<a class="is-logout" href="<?php echo esc_url( $logout_url ); ?>">🚪 Đăng xuất / Đổi tài khoản</a>
		</div>
	</div>
	<?php
}
add_action(
	'init',
	function () {
		add_action( 'storefront_header', 'summitpro_auth_header_account_icon', 40 );
	},
	20
);

/**
 * CSS & JS gọn cho cụm Avatar tròn to + nút Đăng xuất bên dưới đặt cạnh thanh tìm kiếm.
 */
function summitpro_auth_header_icon_styles() {
	?>
	<style id="summitpro-header-account-css">
		@media (min-width: 768px) {
			#masthead > .col-full {
				display: flex !important;
				flex-wrap: wrap !important;
				align-items: center !important;
			}
			#masthead > .col-full > .site-branding {
				margin-right: auto !important;
				margin-bottom: 0 !important;
			}
			#masthead > .col-full > .site-search {
				width: 270px !important;
				max-width: 28vw !important;
				float: none !important;
				clear: none !important;
				margin: 0 12px 0 0 !important;
			}
		}
		.summitpro-header-account-wrap {
			position: relative;
			display: inline-flex;
			flex-direction: column;
			align-items: center;
			justify-content: center;
			gap: 4px;
			flex-shrink: 0;
			z-index: 50;
		}
		.summitpro-header-avatar-btn {
			display: inline-flex; align-items: center; justify-content: center;
			width: 48px; height: 48px; padding: 0; border-radius: 50%;
			background: rgba(255, 107, 26, 0.18);
			border: 2px solid rgba(255, 107, 26, 0.65);
			color: #ff8a3d !important; cursor: pointer;
			text-decoration: none !important; overflow: hidden;
			box-shadow: 0 4px 14px rgba(0, 0, 0, 0.25);
			transition: transform 0.16s ease, border-color 0.16s ease, background 0.16s ease;
		}
		.summitpro-header-avatar-btn:hover { transform: translateY(-1px); background: #ff6b1a; color: #ffffff !important; border-color: #ff6b1a; }
		.summitpro-header-avatar-img { width: 100%; height: 100%; object-fit: cover; border-radius: 50%; display: block; }
		.summitpro-header-sub-action {
			font-size: 11px;
			font-weight: 700;
			line-height: 1;
			padding: 3px 8px;
			border-radius: 999px;
			background: rgba(15, 32, 48, 0.85);
			border: 1px solid rgba(148, 163, 184, 0.35);
			color: #e2e8f0 !important;
			text-decoration: none !important;
			white-space: nowrap;
			transition: all 0.15s ease;
		}
		.summitpro-header-sub-action:hover {
			background: #ff6b1a;
			border-color: #ff6b1a;
			color: #ffffff !important;
		}
		.summitpro-header-sub-action.is-logout-link:hover {
			background: #dc2626;
			border-color: #dc2626;
		}
		.summitpro-account-dropdown {
			position: absolute; top: calc(100% + 8px); right: 0; min-width: 235px;
			background: #0f2030; border: 1px solid rgba(148, 163, 184, 0.3);
			border-radius: 14px; padding: 8px; z-index: 9999;
			box-shadow: 0 16px 36px rgba(0, 0, 0, 0.45);
		}
		.summitpro-account-dropdown[hidden] { display: none !important; }
		.summitpro-account-dd-head {
			padding: 8px 10px 10px; margin-bottom: 6px;
			border-bottom: 1px solid rgba(148, 163, 184, 0.2);
			display: flex; flex-direction: column; gap: 2px;
		}
		.summitpro-account-dd-head strong { font-size: 13.5px; color: #f8fafc; }
		.summitpro-account-dd-head span { font-size: 12px; color: #94a3b8; word-break: break-all; }
		.summitpro-account-dropdown a {
			display: block; padding: 8px 10px; border-radius: 8px;
			color: #e2e8f0 !important; font-size: 13px; font-weight: 600;
			text-decoration: none !important;
		}
		.summitpro-account-dropdown a:hover { background: rgba(255, 107, 26, 0.2); color: #ffffff !important; }
		.summitpro-account-dropdown a.is-logout { color: #fca5a5 !important; margin-top: 4px; border-top: 1px solid rgba(148, 163, 184, 0.16); padding-top: 10px; }
		html[data-summit-theme="light"] .summitpro-header-avatar-btn { background: rgba(255, 107, 26, 0.1); color: #c2410c !important; box-shadow: 0 4px 12px rgba(15, 23, 42, 0.1); }
		html[data-summit-theme="light"] .summitpro-header-avatar-btn:hover { color: #ffffff !important; }
		html[data-summit-theme="light"] .summitpro-header-sub-action { background: #ffffff; border-color: #cbd5e1; color: #1e293b !important; }
		html[data-summit-theme="light"] .summitpro-header-sub-action:hover { color: #ffffff !important; }
		html[data-summit-theme="light"] .summitpro-account-dropdown { background: #ffffff; border-color: #cbd5e1; box-shadow: 0 14px 32px rgba(15, 23, 42, 0.14); }
		html[data-summit-theme="light"] .summitpro-account-dd-head strong { color: #0f172a; }
		html[data-summit-theme="light"] .summitpro-account-dd-head span { color: #475569; }
		html[data-summit-theme="light"] .summitpro-account-dropdown a { color: #1e293b !important; }
		html[data-summit-theme="light"] .summitpro-account-dropdown a:hover { background: rgba(255, 107, 26, 0.12); color: #c2410c !important; }
		html[data-summit-theme="light"] .summitpro-account-dropdown a.is-logout { color: #dc2626 !important; }
	</style>
	<script>
	document.addEventListener('DOMContentLoaded', function () {
		var btn = document.getElementById('summitpro-account-toggle');
		var dd = document.getElementById('summitpro-account-dropdown');
		if (!btn || !dd) return;
		btn.addEventListener('click', function (e) {
			e.stopPropagation();
			var next = dd.hidden;
			dd.hidden = !next;
			btn.setAttribute('aria-expanded', next ? 'true' : 'false');
		});
		document.addEventListener('click', function (e) {
			if (!dd.hidden && !e.target.closest('#summitpro-account-dropdown-wrap')) {
				dd.hidden = true;
				btn.setAttribute('aria-expanded', 'false');
			}
		});
	});
	</script>
	<?php
}
add_action( 'wp_head', 'summitpro_auth_header_icon_styles', 99 );
