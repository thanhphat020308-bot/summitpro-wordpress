<?php
/**
 * Plugin Name:       SummitPro Gear Lab
 * Description:       Mô-đun mở rộng độc lập: Tính tải trọng & tương thích (Loadout), Mô phỏng lớp áo (Layering), Hộ chiếu an toàn thiết bị (Safety Passport), Checklist đóng gói AI & Ghim thiết bị theo cung đường.
 * Version:           1.0.0
 * Author:            SummitPro Team
 * License:           GPL-2.0-or-later
 * Text Domain:       summitpro-gear-lab
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SUMMITPRO_LAB_VERSION', '1.0.0' );
define( 'SUMMITPRO_LAB_PATH', plugin_dir_path( __FILE__ ) );
define( 'SUMMITPRO_LAB_URL', plugin_dir_url( __FILE__ ) );

require_once SUMMITPRO_LAB_PATH . 'includes/catalog-data.php';
require_once SUMMITPRO_LAB_PATH . 'includes/loadout-calculator.php';
require_once SUMMITPRO_LAB_PATH . 'includes/layering-simulator.php';
require_once SUMMITPRO_LAB_PATH . 'includes/safety-passport.php';
require_once SUMMITPRO_LAB_PATH . 'includes/ai-checklist-upgrade.php';
require_once SUMMITPRO_LAB_PATH . 'includes/trail-gear-pins.php';

/**
 * Tạo bảng riêng cho Gear Safety Passport khi kích hoạt plugin (an toàn, không sửa bảng lõi WP).
 */
function summitpro_lab_activate() {
	summitpro_lab_ensure_passport_table();
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'summitpro_lab_activate' );

function summitpro_lab_deactivate() {
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'summitpro_lab_deactivate' );

/**
 * Đăng ký asset CSS/JS và chỉ tải có điều kiện trên trang sử dụng mô-đun.
 */
function summitpro_lab_register_assets() {
	$css_ver = SUMMITPRO_LAB_VERSION . '.' . ( file_exists( SUMMITPRO_LAB_PATH . 'assets/css/gear-lab.css' ) ? filemtime( SUMMITPRO_LAB_PATH . 'assets/css/gear-lab.css' ) : '2' );
	$js_ver  = SUMMITPRO_LAB_VERSION . '.' . ( file_exists( SUMMITPRO_LAB_PATH . 'assets/js/gear-lab.js' ) ? filemtime( SUMMITPRO_LAB_PATH . 'assets/js/gear-lab.js' ) : '2' );

	wp_register_style(
		'summitpro-lab-css',
		SUMMITPRO_LAB_URL . 'assets/css/gear-lab.css',
		array(),
		$css_ver
	);
	wp_register_script(
		'summitpro-lab-js',
		SUMMITPRO_LAB_URL . 'assets/js/gear-lab.js',
		array(),
		$js_ver,
		true
	);
	wp_localize_script(
		'summitpro-lab-js',
		'summitProLabConfig',
		array(
			'restUrl'  => esc_url_raw( rest_url( 'summitpro-lab/v1' ) ),
			'ajaxUrl'  => esc_url_raw( admin_url( 'admin-ajax.php', 'relative' ) ),
			'nonce'    => wp_create_nonce( 'wp_rest' ),
			'ajaxNonce'=> wp_create_nonce( 'summitpro_lab_ajax' ),
			'cartUrl'  => function_exists( 'wc_get_cart_url' ) ? esc_url_raw( wc_get_cart_url() ) : home_url( '/gio-hang/' ),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'summitpro_lab_register_assets', 20 );

/**
 * Enqueue có điều kiện để không làm nặng trang chủ (giữ PageSpeed ~90 mobile).
 */
function summitpro_lab_enqueue_assets() {
	if ( ! wp_style_is( 'summitpro-lab-css', 'registered' ) ) {
		summitpro_lab_register_assets();
	}
	wp_enqueue_style( 'summitpro-lab-css' );
	wp_enqueue_script( 'summitpro-lab-js' );
}
