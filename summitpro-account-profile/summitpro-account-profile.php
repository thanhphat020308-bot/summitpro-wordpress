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
 * Dùng ảnh đại diện tùy chỉnh từ user_meta 'summitpro_avatar_id' nếu khách đã tải lên.
 *
 * @param array $args       Tham số get_avatar_data.
 * @param mixed $id_or_email User ID, email hoặc WP_User.
 * @return array
 */
function summitpro_profile_custom_avatar_data( $args, $id_or_email ) {
	$user_id = 0;
	if ( is_numeric( $id_or_email ) ) {
		$user_id = absint( $id_or_email );
	} elseif ( $id_or_email instanceof WP_User ) {
		$user_id = (int) $id_or_email->ID;
	} elseif ( is_string( $id_or_email ) && is_email( $id_or_email ) ) {
		$u       = get_user_by( 'email', $id_or_email );
		$user_id = $u ? (int) $u->ID : 0;
	}
	if ( $user_id > 0 ) {
		$att_id = absint( get_user_meta( $user_id, 'summitpro_avatar_id', true ) );
		if ( $att_id > 0 ) {
			$url = wp_get_attachment_image_url( $att_id, 'thumbnail' );
			if ( $url ) {
				$args['url']          = $url;
				$args['found_avatar'] = true;
			}
		}
	}
	return $args;
}
add_filter( 'pre_get_avatar_data', 'summitpro_profile_custom_avatar_data', 20, 2 );

/**
 * AJAX tải lên ảnh đại diện mới cho tài khoản đang đăng nhập.
 */
function summitpro_profile_ajax_upload_avatar() {
	check_ajax_referer( 'summitpro_avatar_nonce', 'nonce' );
	if ( ! is_user_logged_in() ) {
		wp_send_json_error( array( 'message' => 'Vui lòng đăng nhập để đổi ảnh đại diện.' ), 401 );
	}
	if ( empty( $_FILES['avatar_file'] ) || ! empty( $_FILES['avatar_file']['error'] ) ) {
		wp_send_json_error( array( 'message' => 'Không nhận được tệp ảnh hợp lệ.' ), 400 );
	}

	$file = $_FILES['avatar_file']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	if ( (int) $file['size'] > 2 * 1024 * 1024 ) {
		wp_send_json_error( array( 'message' => 'Ảnh vượt quá giới hạn 2MB.' ), 400 );
	}

	$check = wp_check_filetype( $file['name'] );
	if ( ! in_array( strtolower( (string) $check['ext'] ), array( 'jpg', 'jpeg', 'png', 'webp' ), true ) ) {
		wp_send_json_error( array( 'message' => 'Chỉ hỗ trợ ảnh JPG, PNG hoặc WebP.' ), 400 );
	}

	require_once ABSPATH . 'wp-admin/includes/image.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';

	$att_id = media_handle_upload( 'avatar_file', 0 );
	if ( is_wp_error( $att_id ) ) {
		wp_send_json_error( array( 'message' => $att_id->get_error_message() ), 500 );
	}

	$uid = get_current_user_id();
	update_user_meta( $uid, 'summitpro_avatar_id', $att_id );
	$url = wp_get_attachment_image_url( $att_id, 'thumbnail' );

	wp_send_json_success( array( 'url' => $url ) );
}
add_action( 'wp_ajax_summitpro_upload_avatar', 'summitpro_profile_ajax_upload_avatar' );

/**
 * Render phần đầu Sidebar My Account (Avatar tròn + nút camera + Tên + Badge + 2 ô thống kê).
 */
function summitpro_profile_before_account_nav() {
	if ( ! is_user_logged_in() ) {
		return;
	}
	global $wpdb;
	$user       = wp_get_current_user();
	$uid        = (int) $user->ID;
	$avatar_url = get_avatar_url( $uid, array( 'size' => 150 ) );
	$orders_cnt = function_exists( 'wc_get_customer_order_count' ) ? (int) wc_get_customer_order_count( $uid ) : 0;

	$pass_table = $wpdb->prefix . 'summitpro_passports';
	$pass_cnt   = 0;
	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $pass_table ) ) === $pass_table ) {
		$pass_cnt = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$pass_table} WHERE user_id = %d", $uid ) );
	}
	$role_label = current_user_can( 'manage_options' ) ? 'Quản trị viên VIP' : 'Thành viên SummitPro';
	?>
	<div class="summitpro-account-sidebar">
		<div class="summitpro-sb-profile">
			<div class="summitpro-sb-avatar-wrap">
				<div class="summitpro-sb-avatar">
					<?php if ( $avatar_url ) : ?>
						<img id="summitpro-sb-avatar-img" src="<?php echo esc_url( $avatar_url ); ?>" alt="<?php echo esc_attr( $user->display_name ); ?>">
					<?php else : ?>
						<svg viewBox="0 0 24 24" width="38" height="38" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
							<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
							<circle cx="12" cy="7" r="4"></circle>
						</svg>
					<?php endif; ?>
				</div>
				<label class="summitpro-sb-cam-btn" for="summitpro-avatar-file-input" title="Đổi ảnh đại diện" aria-label="Đổi ảnh đại diện">📷</label>
			</div>
			<strong class="summitpro-sb-name"><?php echo esc_html( $user->display_name ); ?></strong>
			<span class="summitpro-sb-badge">⭐ <?php echo esc_html( $role_label ); ?></span>

			<div class="summitpro-sb-mini-stats">
				<div>
					<strong><?php echo esc_html( (string) $orders_cnt ); ?></strong>
					<span>Đơn hàng</span>
				</div>
				<div>
					<strong><?php echo esc_html( (string) $pass_cnt ); ?></strong>
					<span>Hộ chiếu</span>
				</div>
			</div>
		</div>
	<?php
}
add_action( 'woocommerce_before_account_navigation', 'summitpro_profile_before_account_nav' );

/**
 * Đóng khung Sidebar My Account sau menu điều hướng.
 */
function summitpro_profile_after_account_nav() {
	if ( ! is_user_logged_in() ) {
		return;
	}
	echo '</div><!-- /.summitpro-account-sidebar -->';
}
add_action( 'woocommerce_after_account_navigation', 'summitpro_profile_after_account_nav' );

/**
 * Hiển thị Profile Card + 4 KPI + Grid 2 cột + Bảng Đơn hàng gần đây trên Dashboard /my-account/.
 */
function summitpro_profile_dashboard_links() {
	if ( ! is_user_logged_in() || ! function_exists( 'wc_get_account_endpoint_url' ) ) {
		return;
	}
	global $wpdb;
	$user       = wp_get_current_user();
	$uid        = (int) $user->ID;
	$phone      = get_user_meta( $uid, 'summitpro_phone', true ) ?: get_user_meta( $uid, 'billing_phone', true );
	$avatar_url = get_avatar_url( $uid, array( 'size' => 150 ) );

	$orders_count = function_exists( 'wc_get_customer_order_count' ) ? (int) wc_get_customer_order_count( $uid ) : 0;
	$cart_total   = ( function_exists( 'WC' ) && WC()->cart ) ? wp_strip_all_tags( WC()->cart->get_cart_total() ) : '0 ₫';

	$pass_table = $wpdb->prefix . 'summitpro_passports';
	$pass_count = 0;
	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $pass_table ) ) === $pass_table ) {
		$pass_count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$pass_table} WHERE user_id = %d", $uid ) );
	}

	$recent_orders = function_exists( 'wc_get_orders' ) ? wc_get_orders(
		array(
			'customer_id' => $uid,
			'limit'       => 5,
			'orderby'     => 'date',
			'order'       => 'DESC',
		)
	) : array();

	$edit_url   = wc_get_endpoint_url( 'edit-account', '', wc_get_page_permalink( 'myaccount' ) );
	$orders_url = wc_get_account_endpoint_url( 'orders' );
	$pass_url   = wc_get_account_endpoint_url( 'gear-passport' );
	$cart_url   = function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/gio-hang/' );
	$shop_url   = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/cua-hang/' );
	$joined     = $user->user_registered ? gmdate( 'd/m/Y', strtotime( $user->user_registered ) ) : gmdate( 'd/m/Y' );
	$role_label = current_user_can( 'manage_options' ) ? 'Quản trị viên VIP' : 'Thành viên SummitPro';

	$ajax_nonce = wp_create_nonce( 'summitpro_avatar_nonce' );
	$ajax_url   = admin_url( 'admin-ajax.php', 'relative' );
	?>
	<input type="file" id="summitpro-avatar-file-input" accept="image/jpeg,image/png,image/webp" hidden>

	<div class="summitpro-dash-header">
		<div class="summitpro-dash-title-row">
			<span class="summitpro-dash-title-icon" aria-hidden="true">👤</span>
			<div>
				<h2>Tài Khoản Của Tôi</h2>
				<p>Quản lý thông tin tài khoản, theo dõi đơn hàng và hộ chiếu thiết bị của bạn</p>
			</div>
		</div>
	</div>

	<div id="summitpro-avatar-msg" class="summitpro-avatar-msg" hidden></div>

	<!-- Hàng 4 KPI Card -->
	<div class="summitpro-kpi-row">
		<a class="summitpro-kpi-card is-blue" href="<?php echo esc_url( $orders_url ); ?>">
			<div class="summitpro-kpi-ico">🛍️</div>
			<div class="summitpro-kpi-body">
				<strong><?php echo esc_html( (string) $orders_count ); ?></strong>
				<span>Đơn hàng</span>
			</div>
			<span class="summitpro-kpi-arrow">→</span>
		</a>
		<a class="summitpro-kpi-card is-amber" href="<?php echo esc_url( $pass_url ); ?>">
			<div class="summitpro-kpi-ico">🛡️</div>
			<div class="summitpro-kpi-body">
				<strong><?php echo esc_html( (string) $pass_count ); ?></strong>
				<span>Hộ chiếu PPE</span>
			</div>
			<span class="summitpro-kpi-arrow">→</span>
		</a>
		<a class="summitpro-kpi-card is-green" href="<?php echo esc_url( $cart_url ); ?>">
			<div class="summitpro-kpi-ico">💳</div>
			<div class="summitpro-kpi-body">
				<strong><?php echo esc_html( $cart_total ); ?></strong>
				<span>Giỏ hàng</span>
			</div>
			<span class="summitpro-kpi-arrow">→</span>
		</a>
		<a class="summitpro-kpi-card is-purple" href="<?php echo esc_url( $shop_url ); ?>">
			<div class="summitpro-kpi-ico">🎁</div>
			<div class="summitpro-kpi-body">
				<strong>SUMMIT10</strong>
				<span>Ưu đãi 10%</span>
			</div>
			<span class="summitpro-kpi-arrow">→</span>
		</a>
	</div>

	<!-- Grid 2 cột giữa: Thông tin tài khoản + Truy cập nhanh -->
	<div class="summitpro-mid-grid">
		<section class="summitpro-panel-card">
			<div class="summitpro-panel-head">
				<h3>👤 Thông tin tài khoản</h3>
				<a class="summitpro-edit-pill" href="<?php echo esc_url( $edit_url ); ?>">✏️ Chỉnh sửa</a>
			</div>
			<div class="summitpro-info-profile">
				<div class="summitpro-profile-avatar-lg">
					<?php if ( $avatar_url ) : ?>
						<img id="summitpro-dash-avatar-img" src="<?php echo esc_url( $avatar_url ); ?>" alt="<?php echo esc_attr( $user->display_name ); ?>">
					<?php else : ?>
						<svg viewBox="0 0 24 24" width="34" height="34" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
							<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
							<circle cx="12" cy="7" r="4"></circle>
						</svg>
					<?php endif; ?>
				</div>
				<div class="summitpro-info-meta">
					<strong><?php echo esc_html( $user->display_name ); ?></strong>
					<span>✉️ <?php echo esc_html( $user->user_email ); ?></span>
					<span>📞 <?php echo esc_html( $phone ?: 'Chưa cập nhật SĐT' ); ?></span>
					<span class="summitpro-profile-id-pill">⭐ <?php echo esc_html( $role_label ); ?></span>
				</div>
			</div>
			<div class="summitpro-info-foot">
				<span>Ngày tham gia</span>
				<strong>📅 <?php echo esc_html( $joined ); ?></strong>
			</div>
		</section>

		<section class="summitpro-panel-card">
			<div class="summitpro-panel-head">
				<h3>⚡ Truy cập nhanh</h3>
			</div>
			<div class="summitpro-quick-grid">
				<a href="<?php echo esc_url( $orders_url ); ?>" class="summitpro-quick-tile"><span>🛒</span><small>Đơn hàng</small></a>
				<a href="<?php echo esc_url( $edit_url ); ?>" class="summitpro-quick-tile"><span>⚙️</span><small>Hồ sơ</small></a>
				<a href="<?php echo esc_url( $pass_url ); ?>" class="summitpro-quick-tile"><span>🛡️</span><small>Hộ chiếu</small></a>
				<a href="<?php echo esc_url( $cart_url ); ?>" class="summitpro-quick-tile"><span>🎒</span><small>Giỏ hàng</small></a>
			</div>
			<div class="summitpro-promo-banner">
				<div>
					<strong>Ưu đãi dành riêng cho bạn!</strong>
					<span>Nhập mã <code>SUMMIT10</code> giảm ngay 10% đơn hàng</span>
				</div>
				<a class="summitpro-promo-btn" href="<?php echo esc_url( $shop_url ); ?>">Khám phá ngay →</a>
			</div>
		</section>
	</div>

	<!-- Bảng Đơn hàng gần đây -->
	<section class="summitpro-panel-card summitpro-recent-orders-card">
		<div class="summitpro-panel-head">
			<h3>📦 Đơn hàng gần đây</h3>
			<a class="summitpro-view-all-link" href="<?php echo esc_url( $orders_url ); ?>">Xem tất cả →</a>
		</div>
		<?php if ( empty( $recent_orders ) ) : ?>
			<p class="summitpro-recent-empty">Bạn chưa có đơn hàng nào gần đây.</p>
		<?php else : ?>
			<div class="summitpro-table-scroll">
				<table class="summitpro-recent-table">
					<thead>
						<tr>
							<th>Mã đơn hàng</th>
							<th>Ngày đặt</th>
							<th>Tổng tiền</th>
							<th>Trạng thái</th>
						</tr>
					</thead>
					<tbody>
						<?php
						$st_map = array(
							'pending'    => 'Chờ xác nhận',
							'on-hold'    => 'Chờ xác nhận',
							'processing' => 'Đang đóng gói',
							'shipping'   => 'Đang giao hàng',
							'completed'  => 'Đã giao',
							'cancelled'  => 'Đã hủy',
						);
						foreach ( $recent_orders as $ord ) :
							$st_key = $ord->get_status();
							$st_lbl = $st_map[ $st_key ] ?? wc_get_order_status_name( $st_key );
							$d_obj  = $ord->get_date_created();
							?>
							<tr>
								<td><a href="<?php echo esc_url( $ord->get_view_order_url() ); ?>">#<?php echo esc_html( $ord->get_order_number() ); ?></a></td>
								<td><?php echo esc_html( $d_obj ? $d_obj->date_i18n( 'd/m/Y' ) : '' ); ?></td>
								<td><strong><?php echo wp_kses_post( $ord->get_formatted_order_total() ); ?></strong></td>
								<td><span class="summitpro-order-badge is-<?php echo esc_attr( 'on-hold' === $st_key ? 'pending' : $st_key ); ?>"><?php echo esc_html( $st_lbl ); ?></span></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php endif; ?>
	</section>

	<script>
	document.addEventListener('DOMContentLoaded', function () {
		var fileIn = document.getElementById('summitpro-avatar-file-input');
		var imgEl = document.getElementById('summitpro-dash-avatar-img');
		var sbImgEl = document.getElementById('summitpro-sb-avatar-img');
		var msgEl = document.getElementById('summitpro-avatar-msg');
		if (!fileIn) return;
		fileIn.addEventListener('change', function () {
			if (!fileIn.files || !fileIn.files[0]) return;
			var fd = new FormData();
			fd.append('action', 'summitpro_upload_avatar');
			fd.append('nonce', '<?php echo esc_js( $ajax_nonce ); ?>');
			fd.append('avatar_file', fileIn.files[0]);
			if (msgEl) { msgEl.hidden = false; msgEl.textContent = 'Đang tải ảnh đại diện lên...'; }

			fetch('<?php echo esc_js( $ajax_url ); ?>', {
				method: 'POST',
				credentials: 'same-origin',
				body: fd
			})
			.then(function (r) { return r.json(); })
			.then(function (res) {
				if (res && res.success && res.data && res.data.url) {
					if (imgEl) imgEl.src = res.data.url;
					if (sbImgEl) sbImgEl.src = res.data.url;
					var hdrImg = document.querySelector('.summitpro-header-avatar-img');
					if (hdrImg) hdrImg.src = res.data.url;
					if (msgEl) { msgEl.textContent = '✅ Đã cập nhật ảnh đại diện thành công!'; }
				} else {
					if (msgEl) { msgEl.textContent = '⚠️ ' + ((res && res.data && res.data.message) || 'Không thể tải ảnh.'); }
				}
			})
			.catch(function () {
				if (msgEl) { msgEl.textContent = '⚠️ Lỗi mạng khi tải ảnh đại diện.'; }
			});
		});
	});
	</script>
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
 * Hiển thị nút Avatar tròn nằm cùng hàng, sát bên phải cụm Giỏ hàng (.site-header-cart):
 * - Chưa đăng nhập: icon đầu người tròn dẫn tới /my-account/
 * - Đã đăng nhập: avatar tròn + popover hồ sơ (Tên, Email, Hồ sơ, Đơn hàng, Gear Safety Passport, Đăng xuất)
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
				<svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
					<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
					<circle cx="12" cy="7" r="4"></circle>
				</svg>
			</a>
		</div>
		<?php
		return;
	}

	$user       = wp_get_current_user();
	$avatar_lg  = get_avatar( $user->ID, 44, '', $user->display_name, array( 'class' => 'summitpro-header-avatar-img' ) );
	$avatar_sm  = get_avatar( $user->ID, 36, '', $user->display_name, array( 'class' => 'summitpro-account-dd-avatar' ) );
	$edit_url   = function_exists( 'wc_get_account_endpoint_url' ) ? wc_get_account_endpoint_url( 'edit-account' ) : $account_url;
	$orders_url = function_exists( 'wc_get_account_endpoint_url' ) ? wc_get_account_endpoint_url( 'orders' ) : $account_url;
	$pass_url   = function_exists( 'wc_get_account_endpoint_url' ) ? wc_get_account_endpoint_url( 'gear-passport' ) : $account_url;
	$logout_url = wp_logout_url( $account_url );
	?>
	<div class="summitpro-header-account-wrap" id="summitpro-account-dropdown-wrap">
		<button type="button" class="summitpro-header-avatar-btn is-logged-in" id="summitpro-account-toggle" aria-expanded="false" aria-haspopup="true" title="<?php echo esc_attr( 'Tài khoản: ' . $user->display_name ); ?>">
			<?php
			if ( $avatar_lg ) {
				echo wp_kses_post( $avatar_lg );
			} else {
				?>
				<svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
					<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
					<circle cx="12" cy="7" r="4"></circle>
				</svg>
				<?php
			}
			?>
		</button>
		<div class="summitpro-account-dropdown" id="summitpro-account-dropdown" hidden>
			<div class="summitpro-account-dd-head">
				<?php if ( $avatar_sm ) : ?>
					<?php echo wp_kses_post( $avatar_sm ); ?>
				<?php endif; ?>
				<div class="summitpro-account-dd-user">
					<strong><?php echo esc_html( $user->display_name ); ?></strong>
					<span><?php echo esc_html( $user->user_email ); ?></span>
				</div>
			</div>
			<a href="<?php echo esc_url( $edit_url ); ?>">👤 Hồ sơ của tôi</a>
			<a href="<?php echo esc_url( $orders_url ); ?>">📦 Đơn hàng</a>
			<a href="<?php echo esc_url( $pass_url ); ?>">🛡️ Gear Safety Passport</a>
			<a class="is-logout" href="<?php echo esc_url( $logout_url ); ?>">🚪 Đăng xuất</a>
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
 * CSS & JS gọn cho Avatar tròn nằm hàng trên bên phải ngang bằng thanh tìm kiếm,
 * đồng thời giữ Giỏ hàng tách thoáng khỏi menu Showroom & Liên Hệ ở hàng dưới.
 */
function summitpro_auth_header_icon_styles() {
	?>
	<style id="summitpro-header-account-css">
		@media (min-width: 768px) {
			#masthead > .col-full {
				display: flex !important;
				flex-wrap: nowrap !important;
				align-items: center !important;
				gap: 12px !important;
			}
			#masthead > .col-full > .site-branding {
				margin-right: auto !important;
				margin-bottom: 0 !important;
			}
			#masthead > .col-full > .site-search {
				width: 265px !important;
				max-width: 26vw !important;
				float: none !important;
				clear: none !important;
				margin: 0 !important;
				flex-shrink: 0 !important;
			}
			.storefront-primary-navigation .col-full {
				display: flex !important;
				align-items: center !important;
				justify-content: space-between !important;
				gap: 24px !important;
			}
			.storefront-primary-navigation .main-navigation {
				flex: 0 1 auto !important;
				width: auto !important;
			}
			.storefront-primary-navigation .site-header-cart {
				margin-left: auto !important;
				margin-bottom: 0 !important;
				flex-shrink: 0 !important;
			}
		}
		.summitpro-header-account-wrap {
			position: relative;
			display: inline-flex;
			align-items: center;
			flex-shrink: 0;
			z-index: 60;
		}
		.summitpro-header-avatar-btn {
			display: inline-flex; align-items: center; justify-content: center;
			width: 42px; height: 42px; padding: 0; border-radius: 50%;
			background: rgba(255, 107, 26, 0.16);
			border: 2px solid rgba(255, 107, 26, 0.62);
			color: #ff8a3d !important; cursor: pointer;
			text-decoration: none !important; overflow: hidden;
			box-shadow: 0 4px 14px rgba(0, 0, 0, 0.24);
			transition: transform 0.16s ease, border-color 0.16s ease, background 0.16s ease;
		}
		.summitpro-header-avatar-btn:hover { transform: translateY(-1px); background: #ff6b1a; color: #ffffff !important; border-color: #ff6b1a; }
		.summitpro-header-avatar-img { width: 100%; height: 100%; object-fit: cover; border-radius: 50%; display: block; }
		.summitpro-account-dropdown {
			position: absolute; top: calc(100% + 10px); right: 0; min-width: 245px;
			background: #0f2030; border: 1px solid rgba(148, 163, 184, 0.3);
			border-radius: 14px; padding: 8px; z-index: 9999;
			box-shadow: 0 16px 36px rgba(0, 0, 0, 0.48);
		}
		.summitpro-account-dropdown[hidden] { display: none !important; }
		.summitpro-account-dd-head {
			padding: 8px 10px 10px; margin-bottom: 6px;
			border-bottom: 1px solid rgba(148, 163, 184, 0.2);
			display: flex; align-items: center; gap: 10px;
		}
		.summitpro-account-dd-avatar { width: 36px; height: 36px; border-radius: 50%; object-fit: cover; flex-shrink: 0; }
		.summitpro-account-dd-user { display: flex; flex-direction: column; gap: 2px; min-width: 0; }
		.summitpro-account-dd-user strong { font-size: 13.5px; color: #f8fafc; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
		.summitpro-account-dd-user span { font-size: 12px; color: #94a3b8; word-break: break-all; }
		.summitpro-account-dropdown a {
			display: block; padding: 8px 10px; border-radius: 8px;
			color: #e2e8f0 !important; font-size: 13px; font-weight: 600;
			text-decoration: none !important;
		}
		.summitpro-account-dropdown a:hover { background: rgba(255, 107, 26, 0.2); color: #ffffff !important; }
		.summitpro-account-dropdown a.is-logout { color: #fca5a5 !important; margin-top: 4px; border-top: 1px solid rgba(148, 163, 184, 0.16); padding-top: 10px; }
		html[data-summit-theme="light"] .summitpro-header-avatar-btn { background: rgba(255, 107, 26, 0.1); color: #c2410c !important; box-shadow: 0 4px 12px rgba(15, 23, 42, 0.1); }
		html[data-summit-theme="light"] .summitpro-header-avatar-btn:hover { color: #ffffff !important; }
		html[data-summit-theme="light"] .summitpro-account-dropdown { background: #ffffff; border-color: #cbd5e1; box-shadow: 0 14px 32px rgba(15, 23, 42, 0.14); }
		html[data-summit-theme="light"] .summitpro-account-dd-user strong { color: #0f172a; }
		html[data-summit-theme="light"] .summitpro-account-dd-user span { color: #475569; }
		html[data-summit-theme="light"] .summitpro-account-dropdown a { color: #1e293b !important; }
		html[data-summit-theme="light"] .summitpro-account-dropdown a:hover { background: rgba(255, 107, 26, 0.12); color: #c2410c !important; }
		html[data-summit-theme="light"] .summitpro-account-dropdown a.is-logout { color: #dc2626 !important; }
		@media (max-width: 767px) {
			.summitpro-header-avatar-btn { width: 38px; height: 38px; }
		}
	</style>
	<script>
	document.addEventListener('DOMContentLoaded', function () {
		var btn = document.getElementById('summitpro-account-toggle');
		var dd = document.getElementById('summitpro-account-dropdown');
		if (!btn || !dd) return;
		function closeDd() {
			dd.hidden = true;
			btn.setAttribute('aria-expanded', 'false');
		}
		btn.addEventListener('click', function (e) {
			e.stopPropagation();
			var next = dd.hidden;
			dd.hidden = !next;
			btn.setAttribute('aria-expanded', next ? 'true' : 'false');
		});
		document.addEventListener('click', function (e) {
			if (!dd.hidden && !e.target.closest('#summitpro-account-dropdown-wrap')) {
				closeDd();
			}
		});
		document.addEventListener('keydown', function (e) {
			if (e.key === 'Escape' && !dd.hidden) {
				closeDd();
				btn.focus();
			}
		});
	});
	</script>
	<?php
}
add_action( 'wp_head', 'summitpro_auth_header_icon_styles', 99 );

/**
 * Gỡ mục "Địa chỉ" (edit-address) khỏi menu Tài khoản của tôi.
 *
 * @param array $items Danh sách menu My Account.
 * @return array
 */
function summitpro_auth_remove_address_menu( $items ) {
	if ( isset( $items['edit-address'] ) ) {
		unset( $items['edit-address'] );
	}
	if ( isset( $items['downloads'] ) ) {
		unset( $items['downloads'] );
	}
	return $items;
}
add_filter( 'woocommerce_account_menu_items', 'summitpro_auth_remove_address_menu', 99 );

/**
 * Cổng bắt buộc đăng nhập / đăng ký (giống Facebook):
 * Khách chưa đăng nhập truy cập trang chủ hoặc trang nội dung sẽ được chuyển tới /my-account/.
 */
function summitpro_auth_gate_unauthenticated() {
	if ( is_user_logged_in() || is_admin() || wp_doing_ajax() || wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI ) || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return;
	}
	if ( function_exists( 'is_account_page' ) && is_account_page() ) {
		return;
	}

	$req_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
	if ( preg_match( '#^/(wp-login\.php|wp-register\.php|wp-cron\.php|wp-sitemap|robots\.txt|wp-json/)#i', $req_uri ) ) {
		return;
	}

	// Cho phép công cụ tìm kiếm, đo tốc độ (Googlebot, PageSpeed/Lighthouse) và chia sẻ mạng xã hội lập chỉ mục bình thường.
	$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
	if ( '' !== $ua && preg_match( '/Googlebot|Chrome-Lighthouse|PageSpeed|Google-InspectionTool|AdsBot-Google|Bingbot|Applebot|GTmetrix|facebookexternalhit|Zalo/i', $ua ) ) {
		return;
	}

	// Cho phép xem công khai 20 bài viết SEO (blog/chuyên mục) và tra cứu QR Hộ chiếu thiết bị (?serial=...).
	if ( is_singular( 'post' ) || is_category() || is_tag() || ! empty( $_GET['serial'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}

	$account_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : wp_login_url();
	if ( ! $account_url ) {
		return;
	}

	if ( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true );
	}
	nocache_headers();
	wp_safe_redirect( $account_url, 302 );
	exit;
}
add_action( 'template_redirect', 'summitpro_auth_gate_unauthenticated', 1 );

/**
 * Sau khi đăng nhập hoặc đăng ký thành công trên /my-account/, đưa thẳng về trang chủ SummitPro.
 *
 * @param string $redirect URL mặc định.
 * @return string
 */
function summitpro_auth_after_login_redirect( $redirect ) {
	if ( empty( $redirect ) || false !== strpos( $redirect, 'my-account' ) ) {
		return home_url( '/' );
	}
	return $redirect;
}
add_filter( 'woocommerce_login_redirect', 'summitpro_auth_after_login_redirect', 99 );
add_filter( 'woocommerce_registration_redirect', 'summitpro_auth_after_login_redirect', 99 );

/**
 * Banner chào mừng gọn phía trên cổng Đăng nhập / Đăng ký khi khách chưa đăng nhập.
 */
function summitpro_auth_login_welcome_banner() {
	if ( is_user_logged_in() ) {
		return;
	}
	?>
	<div class="summitpro-auth-gate-hero">
		<span class="summitpro-auth-gate-badge">SUMMITPRO • CỘNG ĐỒNG LEO NÚI &amp; AN TOÀN UIAA/CE</span>
		<h2>Chào mừng đến với SummitPro</h2>
		<p>Đăng nhập hoặc tạo tài khoản mới để khám phá thiết bị leo núi chuẩn UIAA/CE, mô phỏng trang phục và lưu Hộ chiếu Thiết bị cá nhân.</p>
	</div>
	<?php
}
add_action( 'woocommerce_before_customer_login_form', 'summitpro_auth_login_welcome_banner' );

/**
 * Gắn body class khi khách chưa đăng nhập đang ở cổng /my-account/ để ẩn khung menu/tìm kiếm cửa hàng.
 *
 * @param array $classes Danh sách body class.
 * @return array
 */
function summitpro_auth_gate_body_class( $classes ) {
	if ( ! is_user_logged_in() && function_exists( 'is_account_page' ) && is_account_page() ) {
		$classes[] = 'summitpro-auth-gate-screen';
	}
	return $classes;
}
add_filter( 'body_class', 'summitpro_auth_gate_body_class' );

/**
 * Việt hóa dòng thông báo chính sách quyền riêng tư trong form Đăng ký WooCommerce.
 *
 * @param string $text Nội dung gốc.
 * @param string $type Loại form ('registration' | 'checkout').
 * @return string
 */
function summitpro_auth_vietnamese_privacy_text( $text, $type ) {
	if ( 'registration' === $type ) {
		return 'Dữ liệu cá nhân của bạn sẽ được sử dụng để hỗ trợ trải nghiệm trên website SummitPro, quản lý quyền truy cập tài khoản và cho các mục đích khác được mô tả trong [privacy_policy].';
	}
	return $text;
}
add_filter( 'woocommerce_get_privacy_policy_text', 'summitpro_auth_vietnamese_privacy_text', 20, 2 );

/**
 * Đăng ký trạng thái đơn hàng chuẩn "Đang giao hàng" (wc-shipping) trong WooCommerce.
 */
function summitpro_orders_register_shipping_status() {
	register_post_status(
		'wc-shipping',
		array(
			'label'                     => 'Đang giao hàng',
			'public'                    => true,
			'exclude_from_search'       => false,
			'show_in_admin_all_list'    => true,
			'show_in_admin_status_list' => true,
			'label_count'               => _n_noop( 'Đang giao hàng <span class="count">(%s)</span>', 'Đang giao hàng <span class="count">(%s)</span>', 'summitpro-account-profile' ),
		)
	);
}
add_action( 'init', 'summitpro_orders_register_shipping_status' );

/**
 * Đưa trạng thái "Đang giao hàng" vào danh sách trạng thái đơn hàng WooCommerce.
 *
 * @param array $statuses Danh sách trạng thái hiện có.
 * @return array
 */
function summitpro_orders_add_shipping_to_list( $statuses ) {
	$new = array();
	foreach ( $statuses as $key => $label ) {
		if ( 'wc-processing' === $key ) {
			$new[ $key ]       = 'Đang đóng gói';
			$new['wc-shipping'] = 'Đang giao hàng';
		} elseif ( 'wc-completed' === $key ) {
			$new[ $key ] = 'Đã giao';
		} elseif ( 'wc-on-hold' === $key || 'wc-pending' === $key ) {
			$new[ $key ] = 'Chờ xác nhận';
		} elseif ( 'wc-cancelled' === $key ) {
			$new[ $key ] = 'Đã hủy';
		} else {
			$new[ $key ] = $label;
		}
	}
	return $new;
}
add_filter( 'wc_order_statuses', 'summitpro_orders_add_shipping_to_list' );

/**
 * Thiết kế lại trang Đơn hàng (/my-account/orders/) dạng Tab trạng thái + Card trực quan & chân thật.
 */
function summitpro_orders_render_custom_endpoint() {
	if ( ! is_user_logged_in() || ! function_exists( 'wc_get_orders' ) ) {
		return;
	}
	$user_id = get_current_user_id();
	$orders  = wc_get_orders(
		array(
			'customer_id' => $user_id,
			'limit'       => 30,
			'orderby'     => 'date',
			'order'       => 'DESC',
		)
	);

	$map_group = function ( $status ) {
		if ( in_array( $status, array( 'pending', 'on-hold' ), true ) ) {
			return 'pending';
		}
		if ( 'processing' === $status ) {
			return 'processing';
		}
		if ( 'shipping' === $status ) {
			return 'shipping';
		}
		if ( 'completed' === $status ) {
			return 'completed';
		}
		if ( in_array( $status, array( 'cancelled', 'failed', 'refunded' ), true ) ) {
			return 'cancelled';
		}
		return 'processing';
	};

	$counts = array(
		'all'        => count( $orders ),
		'pending'    => 0,
		'processing' => 0,
		'shipping'   => 0,
		'completed'  => 0,
		'cancelled'  => 0,
	);
	foreach ( $orders as $ord ) {
		$g = $map_group( $ord->get_status() );
		$counts[ $g ]++;
	}

	$tabs = array(
		'pending'    => 'Chờ xác nhận',
		'processing' => 'Đang đóng gói',
		'shipping'   => 'Đang giao',
		'completed'  => 'Đã giao',
		'cancelled'  => 'Đã hủy',
	);
	?>
	<div class="summitpro-orders-app" id="summitpro-orders-app">
		<div class="summitpro-orders-tabs" role="tablist">
			<?php foreach ( $tabs as $tkey => $tlabel ) : ?>
				<button type="button" class="summitpro-orders-tab <?php echo 'pending' === $tkey ? 'is-active' : ''; ?>" data-order-tab="<?php echo esc_attr( $tkey ); ?>">
					<?php echo esc_html( $tlabel ); ?>
					<span class="summitpro-orders-tab-cnt"><?php echo esc_html( (string) $counts[ $tkey ] ); ?></span>
				</button>
			<?php endforeach; ?>
		</div>

		<?php if ( empty( $orders ) ) : ?>
			<div class="summitpro-orders-empty">
				<p>Bạn chưa có đơn hàng nào trong lịch sử.</p>
				<a class="button summitpro-profile-passport-btn" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">Khám phá thiết bị leo núi →</a>
			</div>
		<?php else : ?>
			<div class="summitpro-orders-list" id="summitpro-orders-list">
				<?php
				foreach ( $orders as $order ) :
					$oid      = $order->get_id();
					$st       = $order->get_status();
					$grp      = $map_group( $st );
					$date_obj = $order->get_date_created();
					$date_str = $date_obj ? $date_obj->date_i18n( 'd/m/Y H:i' ) : '';
					$pay_name = $order->get_payment_method_title() ?: 'Thanh toán khi nhận hàng (COD)';
					$tracking = $order->get_meta( '_summitpro_tracking_code' );
					$carrier  = $order->get_meta( '_summitpro_carrier' );

					$st_labels = array(
						'pending'    => 'Chờ xác nhận',
						'processing' => 'Đang đóng gói',
						'shipping'   => 'Đang giao hàng',
						'completed'  => 'Đã giao thành công',
						'cancelled'  => 'Đã hủy',
					);
					$st_text = $st_labels[ $grp ] ?? 'Đang xử lý';
					$step_idx = array( 'pending' => 1, 'processing' => 2, 'shipping' => 3, 'completed' => 4, 'cancelled' => 0 );
					$cur_step = $step_idx[ $grp ] ?? 1;
					?>
					<article class="summitpro-order-card" data-order-group="<?php echo esc_attr( $grp ); ?>" <?php echo 'pending' !== $grp ? 'style="display:none;"' : ''; ?>>
						<header class="summitpro-order-head">
							<div class="summitpro-order-id">
								<strong>Đơn hàng #<?php echo esc_html( $order->get_order_number() ); ?></strong>
								<span>Đặt lúc <?php echo esc_html( $date_str ); ?></span>
							</div>
							<span class="summitpro-order-badge is-<?php echo esc_attr( $grp ); ?>"><?php echo esc_html( $st_text ); ?></span>
						</header>

						<?php if ( $cur_step > 0 ) : ?>
							<div class="summitpro-order-stepper" aria-label="Tiến trình giao hàng">
								<?php
								$steps = array(
									1 => 'Đã đặt hàng',
									2 => 'Đóng gói',
									3 => 'Đang giao',
									4 => 'Đã giao',
								);
								foreach ( $steps as $snum => $slabel ) :
									$cls = $snum <= $cur_step ? 'is-done' : '';
									if ( $snum === $cur_step ) {
										$cls .= ' is-current';
									}
									?>
									<div class="summitpro-order-step <?php echo esc_attr( $cls ); ?>">
										<span class="summitpro-step-dot"></span>
										<span class="summitpro-step-lbl"><?php echo esc_html( $slabel ); ?></span>
									</div>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>

						<div class="summitpro-order-items">
							<?php
							foreach ( $order->get_items() as $item ) :
								$prod = $item->get_product();
								$img  = $prod ? wp_get_attachment_image_url( $prod->get_image_id(), 'thumbnail' ) : '';
								if ( ! $img && function_exists( 'wc_placeholder_img_src' ) ) {
									$img = wc_placeholder_img_src( 'thumbnail' );
								}
								$p_url = $prod ? get_permalink( $prod->get_id() ) : '#';
								?>
								<div class="summitpro-order-item">
									<a href="<?php echo esc_url( $p_url ); ?>" class="summitpro-order-item-img-wrap">
										<img src="<?php echo esc_url( $img ); ?>" alt="<?php echo esc_attr( $item->get_name() ); ?>" loading="lazy">
									</a>
									<div class="summitpro-order-item-info">
										<a href="<?php echo esc_url( $p_url ); ?>" class="summitpro-order-item-name"><?php echo esc_html( $item->get_name() ); ?></a>
										<span class="summitpro-order-item-qty">Số lượng: x<?php echo esc_html( (string) $item->get_quantity() ); ?></span>
									</div>
									<div class="summitpro-order-item-price"><?php echo wp_kses_post( wc_price( (float) $item->get_total() ) ); ?></div>
								</div>
							<?php endforeach; ?>
						</div>

						<footer class="summitpro-order-foot">
							<div class="summitpro-order-meta">
								<span>💳 <?php echo esc_html( $pay_name ); ?></span>
								<?php if ( $tracking ) : ?>
									<span>🚚 <?php echo esc_html( ( $carrier ? $carrier . ' • ' : '' ) . 'Mã vận đơn: ' . $tracking ); ?></span>
								<?php endif; ?>
							</div>
							<div class="summitpro-order-actions">
								<div class="summitpro-order-total">Tổng tiền: <strong><?php echo wp_kses_post( $order->get_formatted_order_total() ); ?></strong></div>
								<a class="button summitpro-order-btn-view" href="<?php echo esc_url( $order->get_view_order_url() ); ?>">Xem chi tiết</a>
								<?php if ( 'completed' === $grp ) : ?>
									<a class="button summitpro-profile-passport-btn" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">Mua lại</a>
								<?php endif; ?>
							</div>
						</footer>
					</article>
				<?php endforeach; ?>
			</div>
			<div class="summitpro-orders-empty" id="summitpro-orders-tab-empty" <?php echo $counts['pending'] > 0 ? 'hidden' : ''; ?>>
				<p>Không có đơn hàng nào ở trạng thái này.</p>
			</div>
		<?php endif; ?>
	</div>
	<script>
	document.addEventListener('DOMContentLoaded', function () {
		var app = document.getElementById('summitpro-orders-app');
		if (!app) return;
		var tabs = app.querySelectorAll('.summitpro-orders-tab');
		var cards = app.querySelectorAll('.summitpro-order-card');
		var emptyBox = document.getElementById('summitpro-orders-tab-empty');
		tabs.forEach(function (tab) {
			tab.addEventListener('click', function () {
				var target = tab.getAttribute('data-order-tab');
				tabs.forEach(function (t) { t.classList.toggle('is-active', t === tab); });
				var shown = 0;
				cards.forEach(function (c) {
					var match = c.getAttribute('data-order-group') === target;
					c.style.display = match ? '' : 'none';
					if (match) shown++;
				});
				if (emptyBox) emptyBox.hidden = shown > 0;
			});
		});
	});
	</script>
	<?php
}
add_action(
	'init',
	function () {
		remove_action( 'woocommerce_account_orders_endpoint', 'woocommerce_account_orders' );
		add_action( 'woocommerce_account_orders_endpoint', 'summitpro_orders_render_custom_endpoint' );
	},
	25
);
