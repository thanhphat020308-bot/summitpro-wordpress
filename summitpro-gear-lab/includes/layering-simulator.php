<?php
/**
 * Tính năng 2: Layering & Fit Simulator (Nhân vật 2D giải phẫu, đề xuất đồ thật & biến thể Size)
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
	$css_ver = SUMMITPRO_LAB_VERSION . '.' . ( file_exists( SUMMITPRO_LAB_PATH . 'assets/css/layering-sim.css' ) ? filemtime( SUMMITPRO_LAB_PATH . 'assets/css/layering-sim.css' ) : '4' );
	$js_ver  = SUMMITPRO_LAB_VERSION . '.' . ( file_exists( SUMMITPRO_LAB_PATH . 'assets/js/layering-sim.js' ) ? filemtime( SUMMITPRO_LAB_PATH . 'assets/js/layering-sim.js' ) : '4' );

	wp_register_style(
		'summitpro-lab-layering-css',
		SUMMITPRO_LAB_URL . 'assets/css/layering-sim.css',
		array( 'summitpro-lab-css' ),
		$css_ver
	);
	wp_register_script(
		'summitpro-lab-layering-js',
		SUMMITPRO_LAB_URL . 'assets/js/layering-sim.js',
		array(),
		$js_ver,
		true
	);
}
add_action( 'wp_enqueue_scripts', 'summitpro_lab_register_layering_assets', 25 );

/**
 * Lấy thông tin sản phẩm thật từ WooCommerce theo SKU (kèm ảnh fallback & bản đồ biến thể Size).
 *
 * @return array
 */
function summitpro_lab_get_layering_catalog() {
	if ( ! function_exists( 'wc_get_product' ) ) {
		return array();
	}

	$cached = get_transient( 'summitpro_lab_layering_cat_v1' );
	if ( is_array( $cached ) && ! empty( $cached ) ) {
		return $cached;
	}

	$sku_map = array(
		'base'        => 'SP-BASE-MERINO',
		'mid'         => 'SP-MID-DOWN',
		'shell'       => 'ARCTERYX-BETA-AR',
		'pants_trek'  => 'SP-PANTS-TREK',
		'pants_therm' => 'SP-PANTS-THERM',
		'shoe_low'    => 'SP-SHOE-LOW',
		'shoe_mid'    => 'SALOMON-QUEST-4',
		'shoe_high'   => 'SCARPA-ZODIAC-GTX',
		'sock'        => 'SP-SOCK-MERINO',
		'hat_sun'     => 'SP-HAT-SUN',
		'beanie'      => 'SP-BEANIE-WOOL',
		'gloves'      => 'BD-CRAG-GLOVE',
		'sunglasses'  => 'JULBO-EXPLORER-2',
		'poles'       => 'LEKI-MAKALU-AS',
		'harness'     => 'BD-MOMENTUM-H',
		'harness_full'=> 'PETZL-AVAO-FAST',
		'backpack'    => 'OSPREY-ATMOS-65',
		'helmet'      => 'PETZL-BOREO-W',
	);

	$placeholder = function_exists( 'wc_placeholder_img_src' ) ? wc_placeholder_img_src( 'thumbnail' ) : '';
	$result      = array();

	foreach ( $sku_map as $slot => $sku ) {
		$pid = wc_get_product_id_by_sku( $sku );
		$p   = $pid ? wc_get_product( $pid ) : null;
		if ( ! $p || 'publish' !== $p->get_status() ) {
			continue;
		}

		$img_id  = $p->get_image_id();
		$img_url = $img_id ? ( wp_get_attachment_image_url( $img_id, 'medium' ) ?: wp_get_attachment_image_url( $img_id, 'thumbnail' ) ) : $placeholder;
		$sizes   = array();
		$vars    = array();

		if ( $p->is_type( 'variable' ) ) {
			foreach ( $p->get_children() as $vid ) {
				$v = wc_get_product( $vid );
				if ( ! $v || ! $v->is_in_stock() ) {
					continue;
				}
				$sz = $v->get_attribute( 'pa_size' );
				if ( '' !== $sz ) {
					$key          = strtolower( $sz );
					$sizes[]      = strtoupper( $sz );
					$vars[ $key ] = $vid;
				}
			}
		}

		$specs = summitpro_lab_extract_product_specs( $p );

		$result[ $slot ] = array(
			'id'         => $pid,
			'slot'       => $slot,
			'sku'        => $sku,
			'name'       => $p->get_name(),
			'price_html' => wp_strip_all_tags( wc_price( (float) $p->get_price() ) ),
			'url'        => get_permalink( $pid ),
			'image'      => $img_url ?: $placeholder,
			'std'        => $specs['safety_std'] !== 'Standard Outdoor' ? $specs['safety_std'] : $specs['waterproof'],
			'is_var'     => $p->is_type( 'variable' ),
			'sizes'      => $sizes,
			'vars'       => $vars,
		);
	}

	set_transient( 'summitpro_lab_layering_cat_v1', $result, 15 * MINUTE_IN_SECONDS );
	return $result;
}

/**
 * Xóa cache layering khi cập nhật sản phẩm.
 */
function summitpro_lab_flush_layering_cache() {
	delete_transient( 'summitpro_lab_layering_cat_v1' );
	delete_transient( 'summitpro_lab_wearable_items_v1' );
}
add_action( 'woocommerce_update_product', 'summitpro_lab_flush_layering_cache' );

/**
 * Truy vấn toàn bộ sản phẩm trang phục, giày dép, tất, mũ & phụ kiện cá nhân trên WooCommerce
 * kèm hệ số giữ ấm tính theo loại sản phẩm và giá bán thực tế.
 *
 * @return array
 */
function summitpro_lab_get_all_wearable_items() {
	if ( ! function_exists( 'wc_get_products' ) ) {
		return array();
	}

	$cached = get_transient( 'summitpro_lab_wearable_items_v1' );
	if ( is_array( $cached ) && ! empty( $cached ) ) {
		return $cached;
	}

	$products    = wc_get_products(
		array(
			'status'  => 'publish',
			'limit'   => -1,
			'orderby' => 'menu_order title',
			'order'   => 'ASC',
		)
	);
	$placeholder = function_exists( 'wc_placeholder_img_src' ) ? wc_placeholder_img_src( 'thumbnail' ) : '';
	$items       = array();

	foreach ( $products as $p ) {
		if ( ! $p instanceof WC_Product ) {
			continue;
		}
		$pid   = $p->get_id();
		$name  = $p->get_name();
		$sku   = $p->get_sku();
		$lower = mb_strtolower( $name . ' ' . $sku, 'UTF-8' );
		$cats  = wp_get_post_terms( $pid, 'product_cat', array( 'fields' => 'names' ) );
		$cat_s = mb_strtolower( is_array( $cats ) ? implode( ' ', $cats ) : '', 'UTF-8' );

		// Loại trừ combo, dây leo, móc khóa, lều trại, bếp ga, bộ lọc nước, rìu băng
		if ( false !== strpos( $cat_s, 'combo' ) ||
			false !== strpos( $lower, 'dây tĩnh' ) ||
			false !== strpos( $lower, 'dây leo' ) ||
			false !== strpos( $lower, 'carabiner' ) ||
			false !== strpos( $lower, 'móc khóa' ) ||
			false !== strpos( $lower, 'bát số 8' ) ||
			false !== strpos( $lower, 'hãm' ) ||
			false !== strpos( $lower, 'lều' ) ||
			false !== strpos( $lower, 'túi ngủ' ) ||
			false !== strpos( $lower, 'bếp ga' ) ||
			false !== strpos( $lower, 'lọc nước' ) ||
			false !== strpos( $lower, 'sơ cứu' ) ||
			false !== strpos( $lower, 'vệ tinh' ) ||
			false !== strpos( $lower, 'rìu' ) ) {
			continue;
		}

		$price = (float) $p->get_price();
		if ( $price <= 0 ) {
			$price = 1200000; // Fallback hợp lý nếu chưa set giá
		}

		$filter_group = 'accessories';
		$wear_slot    = '';
		$zone         = 'none';
		$warmth       = 0;
		$wind_block   = 0.0;
		$role_label   = 'Phụ kiện leo núi';

		if ( false !== strpos( $lower, 'áo' ) ) {
			$filter_group = 'tops';
			$zone         = 'upper';
			if ( false !== strpos( $lower, 'gore-tex' ) || false !== strpos( $lower, 'chống bão' ) || false !== strpos( $lower, 'shell' ) ) {
				$wear_slot  = 'shell';
				$role_label = 'Áo Outer Shell';
				$warmth     = $price >= 10000000 ? 18 : ( $price >= 4000000 ? 15 : 12 );
				$wind_block = $price >= 10000000 ? 0.92 : 0.78;
			} elseif ( false !== strpos( $lower, 'lông vũ' ) || false !== strpos( $lower, 'down' ) || false !== strpos( $lower, 'nỉ' ) ) {
				$wear_slot  = 'mid';
				$role_label = 'Áo Mid Layer';
				$warmth     = $price >= 3500000 ? 17 : 14;
				$wind_block = 0.40;
			} else {
				$wear_slot  = 'base';
				$role_label = 'Áo Base Layer';
				$warmth     = $price >= 2000000 ? 12 : 10;
				$wind_block = 0.20;
			}
		} elseif ( false !== strpos( $lower, 'quần' ) ) {
			$filter_group = 'bottoms';
			$wear_slot    = 'pants';
			$zone         = 'lower';
			if ( false !== strpos( $lower, 'phao' ) || false !== strpos( $lower, 'lông vũ' ) || false !== strpos( $lower, 'expedition' ) ) {
				$role_label = 'Quần phao giữ nhiệt';
				$warmth     = $price >= 6000000 ? 25 : 21;
				$wind_block = 0.92;
			} elseif ( false !== strpos( $lower, 'softshell' ) || false !== strpos( $lower, 'gamma' ) ) {
				$role_label = 'Quần Softshell';
				$warmth     = $price >= 4500000 ? 21 : 18;
				$wind_block = 0.88;
			} elseif ( false !== strpos( $lower, 'giữ nhiệt' ) || false !== strpos( $lower, 'lót nỉ' ) || false !== strpos( $lower, 'lông cừu' ) || false !== strpos( $lower, 'chống gió' ) ) {
				$role_label = 'Quần giữ nhiệt';
				$warmth     = $price >= 2000000 ? 19 : 16;
				$wind_block = 0.82;
			} else {
				$role_label = 'Quần trekking';
				$warmth     = $price >= 2000000 ? 15 : 13;
				$wind_block = 0.55;
			}
		} elseif ( false !== strpos( $lower, 'tất' ) || false !== strpos( $lower, 'vớ' ) ) {
			$filter_group = 'footwear';
			$wear_slot    = 'sock';
			$zone         = 'feet';
			$role_label   = 'Tất leo núi';
			$warmth       = $price >= 600000 ? 9 : 7;
			$wind_block   = 0.25;
		} elseif ( false !== strpos( $lower, 'giày' ) ) {
			$filter_group = 'footwear';
			$wear_slot    = 'boots';
			$zone         = 'feet';
			$role_label   = 'Giày leo núi';
			$warmth       = $price >= 10000000 ? 24 : ( $price >= 5500000 ? 20 : ( $price >= 4000000 ? 16 : 12 ) );
			$wind_block   = $price >= 4500000 ? 0.88 : 0.60;
		} else {
			continue;
		}

		$warmth_parts = array();
		if ( $warmth > 0 ) {
			$warmth_parts[] = 'Giữ ấm +' . $warmth . '°C';
		}
		if ( $wind_block >= 0.7 ) {
			$warmth_parts[] = 'Chắn gió/ẩm tốt';
		} elseif ( $wind_block >= 0.35 ) {
			$warmth_parts[] = 'Cản gió vừa';
		}

		$img_id  = $p->get_image_id();
		$img_url = $img_id ? ( wp_get_attachment_image_url( $img_id, 'medium' ) ?: wp_get_attachment_image_url( $img_id, 'thumbnail' ) ) : $placeholder;

		$sizes = array();
		$vars  = array();
		if ( $p->is_type( 'variable' ) ) {
			foreach ( $p->get_children() as $vid ) {
				$v = wc_get_product( $vid );
				if ( ! $v || ! $v->is_in_stock() ) {
					continue;
				}
				$sz = $v->get_attribute( 'pa_size' );
				if ( '' !== $sz ) {
					$key          = strtolower( $sz );
					$sizes[]      = strtoupper( $sz );
					$vars[ $key ] = $vid;
				}
			}
		}

		$specs = summitpro_lab_extract_product_specs( $p );

		$items[] = array(
			'id'           => $pid,
			'sku'          => $sku,
			'name'         => $name,
			'price'        => $price,
			'price_html'   => wp_strip_all_tags( wc_price( (float) $p->get_price() ) ),
			'url'          => get_permalink( $pid ),
			'image'        => $img_url ?: $placeholder,
			'std'          => $specs['safety_std'] !== 'Standard Outdoor' ? $specs['safety_std'] : $specs['waterproof'],
			'is_var'       => $p->is_type( 'variable' ),
			'sizes'        => $sizes,
			'vars'         => $vars,
			'filter_group' => $filter_group,
			'wear_slot'    => $wear_slot,
			'role'         => $role_label,
			'zone'         => $zone,
			'warmth'       => $warmth,
			'wind_block'   => $wind_block,
			'warmth_label' => implode( ' • ', $warmth_parts ),
			'rating'       => (float) $p->get_average_rating(),
			'review_count' => (int) $p->get_review_count(),
		);
	}

	set_transient( 'summitpro_lab_wearable_items_v1', $items, 15 * MINUTE_IN_SECONDS );
	return $items;
}

/**
 * AJAX thêm 1 sản phẩm (kèm biến thể Size nếu có) từ Layering Simulator vào giỏ WooCommerce.
 */
function summitpro_lab_ajax_add_single_item() {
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

	$pid   = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
	$vid   = isset( $_POST['variation_id'] ) ? absint( $_POST['variation_id'] ) : 0;
	$size  = isset( $_POST['size'] ) ? sanitize_text_field( wp_unslash( $_POST['size'] ) ) : '';
	$prod  = $pid ? wc_get_product( $pid ) : null;

	if ( ! $prod || 'publish' !== $prod->get_status() ) {
		wp_send_json_error( array( 'message' => 'Sản phẩm không tồn tại.' ), 404 );
	}

	$added = false;
	if ( $prod->is_type( 'variable' ) ) {
		if ( ! $vid && '' !== $size ) {
			foreach ( $prod->get_children() as $child_id ) {
				$v = wc_get_product( $child_id );
				if ( $v && strtolower( $v->get_attribute( 'pa_size' ) ) === strtolower( $size ) ) {
					$vid = $child_id;
					break;
				}
			}
		}
		if ( $vid ) {
			$added = (bool) WC()->cart->add_to_cart( $pid, 1, $vid, array( 'attribute_pa_size' => strtolower( $size ) ) );
		}
	} else {
		$added = (bool) WC()->cart->add_to_cart( $pid, 1 );
	}

	if ( $added ) {
		wp_send_json_success(
			array(
				'cart_url' => wc_get_cart_url(),
				'message'  => 'Đã thêm vào giỏ!',
			)
		);
	}

	wp_send_json_error( array( 'message' => 'Không thể thêm sản phẩm này vào giỏ.' ), 400 );
}
add_action( 'wp_ajax_summitpro_lab_add_single', 'summitpro_lab_ajax_add_single_item' );
add_action( 'wp_ajax_nopriv_summitpro_lab_add_single', 'summitpro_lab_ajax_add_single_item' );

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

	$catalog        = summitpro_lab_get_layering_catalog();
	$wearable_items = summitpro_lab_get_all_wearable_items();

	ob_start();
	?>
	<div class="summitpro_lab_hero_banner" aria-label="SummitPro Gear Lab Hero">
		<svg class="summitpro_lab_hero_bg" viewBox="0 0 1200 220" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
			<defs>
				<linearGradient id="spHeroSky" x1="0" y1="0" x2="1" y2="1">
					<stop offset="0%" stop-color="#cfe4f7"/>
					<stop offset="50%" stop-color="#e8f2fc"/>
					<stop offset="100%" stop-color="#c7dff4"/>
				</linearGradient>
				<radialGradient id="spHeroSun" cx="62%" cy="32%" r="38%">
					<stop offset="0%" stop-color="#ffffff" stop-opacity="0.95"/>
					<stop offset="45%" stop-color="#fde68a" stop-opacity="0.35"/>
					<stop offset="100%" stop-color="#cfe4f7" stop-opacity="0"/>
				</radialGradient>
			</defs>
			<rect width="1200" height="220" fill="url(#spHeroSky)"/>
			<rect width="1200" height="220" fill="url(#spHeroSun)"/>
			<polygon points="0,220 140,95 280,175 430,75 610,220" fill="#94b8d7" opacity="0.48"/>
			<polygon points="140,95 190,130 155,132 120,115" fill="#ffffff" opacity="0.72"/>
			<polygon points="430,75 495,128 450,124 415,108" fill="#ffffff" opacity="0.78"/>
			<polygon points="490,220 680,110 830,178 990,62 1200,195 1200,220" fill="#648eb5" opacity="0.52"/>
			<polygon points="990,62 1062,115 1012,112 975,92" fill="#ffffff" opacity="0.82"/>
			<polygon points="620,220 790,135 920,220" fill="#3b5f82" opacity="0.65"/>
			<g transform="translate(776, 86)" fill="#1e293b" opacity="0.85">
				<circle cx="14" cy="8" r="5"/>
				<path d="M8 14 L20 14 L22 32 L17 32 L15 48 L10 48 L11 32 L7 32 Z"/>
				<rect x="3" y="14" width="6" height="14" rx="2" fill="#ea580c"/>
				<line x1="25" y1="16" x2="27" y2="49" stroke="#1e293b" stroke-width="2" stroke-linecap="round"/>
			</g>
		</svg>
		<div class="summitpro_lab_hero_inner">
			<div class="summitpro_lab_hero_brand">
				<div class="summitpro_lab_hero_emblem" aria-hidden="true">
					<svg viewBox="0 0 64 48" fill="none" xmlns="http://www.w3.org/2000/svg">
						<path d="M4 42L22 10L34 29L43 16L60 42H4Z" fill="#0f2942"/>
						<path d="M22 10L28 20L23 22L18 17L22 10Z" fill="#ffffff"/>
						<path d="M43 16L49 25L44 26L40 21L43 16Z" fill="#38bdf8"/>
					</svg>
				</div>
				<div>
					<h2 class="summitpro_lab_hero_title">SummitPro Gear Lab</h2>
					<p class="summitpro_lab_hero_sub">— Công Cụ Kỹ Thuật Leo Núi —</p>
					<p class="summitpro_lab_hero_slogan">Thiết kế trang bị &bull; Mô phỏng thực tế &bull; Nâng tầm trải nghiệm</p>
				</div>
			</div>
			<div class="summitpro_lab_hero_tagline">Reach Higher</div>
		</div>
	</div>

	<section class="sp-lab-card summitpro_lab_card_compact" id="summitpro-layering-app" data-catalog="<?php echo esc_attr( wp_json_encode( $catalog ) ); ?>" data-items="<?php echo esc_attr( wp_json_encode( $wearable_items ) ); ?>">
		<div class="summitpro_lab_top_bar">
			<div class="summitpro_lab_top_left">
				<div class="summitpro_lab_top_meta">
					<span class="sp-lab-badge">LAYERING &amp; FIT SIMULATOR</span>
					<span class="summitpro_lab_breadcrumb_inline">Trang chủ &rsaquo; SummitPro Gear Lab — Công Cụ Kỹ Thuật Leo Núi</span>
				</div>
				<h3 class="summitpro_lab_main_heading">
					<svg class="summitpro_lab_heading_icon" viewBox="0 0 28 20" fill="none" aria-hidden="true">
						<path d="M2 18L10 4L16 13L20 7L26 18H2Z" fill="currentColor"/>
						<path d="M10 4L13 9L10.5 10L8 7.5L10 4Z" fill="#38bdf8"/>
					</svg>
					<span>Mô Phỏng Trang Phục &amp; Gợi Ý Đồ Theo Thời Tiết</span>
				</h3>
			</div>
			<div class="summitpro_lab_top_actions">
				<button type="button" class="summitpro_lab_preset_btn" id="sp-lay-reset-btn">↻ Cài đặt lại</button>
			</div>
		</div>

		<div class="summitpro_lab_lay_wrap">
			<!-- CỘT TRÁI: NHÂN VẬT 2D GIẢI PHẪU NGƯỜI THẬT + THANH NHIỆT KẾ -->
			<div class="summitpro_lab_stage_col">
				<div class="summitpro_lab_svg_stage" id="sp-lay-svg-stage">
					<span class="summitpro_lab_badge_360" title="Mô phỏng trực quan 2D/3D">
						<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 12a9 9 0 0 1-9 9m9-9a9 9 0 0 0-9-9m9 9H3m9 9a9 9 0 0 1-9-9m9 9c1.66 0 3-4.03 3-9s-1.34-9-3-9m0 18c-1.66 0-3-4.03-3-9s1.34-9 3-9"/></svg>
						<span>360°</span>
					</span>
					<div class="summitpro_lab_stage_tools" aria-label="Công cụ khung mô phỏng">
						<button type="button" class="summitpro_lab_stage_btn" data-stage-action="zoom" title="Phóng to / Thu gọn">
							<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 3h6v6M9 21H3v-6M21 3l-7 7M3 21l7-7"/></svg>
						</button>
						<button type="button" class="summitpro_lab_stage_btn" data-stage-action="layers" title="Làm nổi bật lớp áo">
							<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.38 3.46L16 2a4 4 0 0 1-8 0L3.62 3.46a2 2 0 0 0-1.34 2.23l.58 3.47a1 1 0 0 0 .99.84H6v10c0 1.1.9 2 2 2h8a2 2 0 0 0 2-2V10h2.15a1 1 0 0 0 .99-.84l.58-3.47a2 2 0 0 0-1.34-2.23z"/></svg>
						</button>
						<button type="button" class="summitpro_lab_stage_btn" data-stage-action="print" title="In / Lưu cấu hình">
							<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
						</button>
					</div>
					<svg class="summitpro_lab_hiker_svg" viewBox="0 0 280 320" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Nhân vật 2D mô phỏng trang phục leo núi">
						<defs>
							<linearGradient id="spSkinGrad" x1="0" y1="0" x2="0" y2="1">
								<stop offset="0%" stop-color="#f7caa4"/>
								<stop offset="100%" stop-color="#df9c6c"/>
							</linearGradient>
							<linearGradient id="spBaseGrad" x1="0" y1="0" x2="0" y2="1">
								<stop offset="0%" stop-color="#38bdf8"/>
								<stop offset="100%" stop-color="#0369a1"/>
							</linearGradient>
							<linearGradient id="spMidGrad" x1="0" y1="0" x2="0" y2="1">
								<stop offset="0%" stop-color="#fbbf24"/>
								<stop offset="100%" stop-color="#d97706"/>
							</linearGradient>
							<linearGradient id="spShellGrad" x1="0" y1="0" x2="0" y2="1">
								<stop offset="0%" stop-color="#ff6b1a"/>
								<stop offset="100%" stop-color="#c2410c"/>
							</linearGradient>
							<linearGradient id="spTeeGrad" x1="0" y1="0" x2="0" y2="1">
								<stop offset="0%" stop-color="#f8fafc"/>
								<stop offset="100%" stop-color="#e2e8f0"/>
							</linearGradient>
							<linearGradient id="spShortGrad" x1="0" y1="0" x2="0" y2="1">
								<stop offset="0%" stop-color="#64748b"/>
								<stop offset="100%" stop-color="#475569"/>
							</linearGradient>
							<radialGradient id="spFloorHalo" cx="50%" cy="50%" r="50%">
								<stop offset="0%" stop-color="#38bdf8" stop-opacity="0.35"/>
								<stop offset="70%" stop-color="#0ea5e9" stop-opacity="0.12"/>
								<stop offset="100%" stop-color="#0ea5e9" stop-opacity="0"/>
							</radialGradient>
							<filter id="spLabShadow" x="-15%" y="-10%" width="130%" height="125%">
								<feDropShadow dx="0" dy="6" stdDeviation="4.5" flood-color="#0f172a" flood-opacity="0.28"/>
							</filter>
						</defs>

						<!-- Nền địa hình núi tuyết & vòng sáng chân đế -->
						<polygon points="0,320 65,172 145,320" fill="rgba(100,142,181,0.20)"/>
						<polygon points="65,172 95,212 72,216 52,194" fill="rgba(255,255,255,0.45)"/>
						<polygon points="118,320 212,144 280,280 280,320" fill="rgba(100,142,181,0.25)"/>
						<polygon points="212,144 244,186 216,190 194,168" fill="rgba(255,255,255,0.52)"/>
						<path d="M0 288 Q140 272 280 288 L280 320 L0 320 Z" fill="rgba(241,245,249,0.55)"/>
						<ellipse cx="140" cy="296" rx="82" ry="14" fill="url(#spFloorHalo)"/>
						<ellipse cx="140" cy="296" rx="74" ry="11" fill="none" stroke="rgba(56,189,248,0.55)" stroke-width="1.6"/>
						<ellipse cx="140" cy="296" rx="54" ry="7" fill="rgba(15,23,42,0.25)"/>

						<!-- Thời tiết: Nắng / Gió / Tuyết -->
						<g id="sp-lay-fx-sun" style="display:none;">
							<circle cx="235" cy="40" r="18" fill="#fbbf24" opacity="0.92"/>
							<circle cx="235" cy="40" r="28" fill="#fbbf24" opacity="0.22"/>
						</g>
						<g id="sp-lay-fx-wind" opacity="0.55">
							<path d="M18 54 Q46 48 76 54" stroke="#bae6fd" stroke-width="2" fill="none" stroke-linecap="round"/>
							<path d="M196 86 Q226 80 258 86" stroke="#bae6fd" stroke-width="2" fill="none" stroke-linecap="round"/>
						</g>
						<g id="sp-lay-fx-snow" class="summitpro_lab_fx_snow" style="display:none;">
							<circle cx="48" cy="42" r="2.8" fill="#ffffff"/>
							<circle cx="96" cy="70" r="2.4" fill="#ffffff"/>
							<circle cx="192" cy="46" r="2.8" fill="#ffffff"/>
							<circle cx="228" cy="78" r="2.5" fill="#ffffff"/>
						</g>

						<!-- Nhân vật giải phẫu 2D tỷ lệ cân đối -->
						<g id="sp-lay-hiker-body" class="summitpro_lab_hiker_body" filter="url(#spLabShadow)">
							<!-- Balo sau lưng -->
							<path d="M106 88 C95 92, 93 158, 105 166 L175 166 C187 158, 185 92, 174 88 Z" fill="#1e293b" stroke="#0f172a" stroke-width="1.2"/>
							<rect x="110" y="81" width="60" height="12" rx="5" fill="#334155" stroke="#0f172a" stroke-width="1.1"/>

							<!-- Cổ & Vai cơ bắp -->
							<path d="M132 64 L148 64 L151 81 L129 81 Z" fill="url(#spSkinGrad)"/>
							<path d="M126 78 Q140 73 154 78 L168 85 L112 85 Z" fill="url(#spSkinGrad)"/>
							<!-- Đầu & Quai hàm -->
							<path d="M124 41 C124 24, 156 24, 156 41 C156 54, 149 66, 140 66 C131 66, 124 54, 124 41 Z" fill="url(#spSkinGrad)" stroke="#9a6440" stroke-width="0.9"/>
							<!-- Tai -->
							<ellipse cx="123" cy="44" rx="2.5" ry="4.5" fill="#e5a779"/>
							<ellipse cx="157" cy="44" rx="2.5" ry="4.5" fill="#e5a779"/>
							<!-- Tóc nam gọn gàng -->
							<path d="M123 40 C122 22, 158 21, 157 40 C154 31, 145 29, 138 31 C131 32, 126 35, 123 40 Z" fill="#1e293b"/>
							<!-- Lông mày, Mắt, Mũi & Miệng -->
							<path d="M130 41 Q134 39 137 41" stroke="#1e293b" stroke-width="1.2" fill="none" stroke-linecap="round"/>
							<path d="M143 41 Q146 39 150 41" stroke="#1e293b" stroke-width="1.2" fill="none" stroke-linecap="round"/>
							<circle cx="134" cy="44.5" r="1.5" fill="#0f172a"/>
							<circle cx="146" cy="44.5" r="1.5" fill="#0f172a"/>
							<path d="M140 45 L139 50 L141 51" stroke="#b4754a" stroke-width="1" fill="none" stroke-linecap="round"/>
							<path d="M136 55 Q140 57.5 144 55" stroke="#8c3b1e" stroke-width="1.3" fill="none" stroke-linecap="round"/>

							<!-- Kính mát (Trời nóng) -->
							<g id="sp-lay-svg-glasses" style="display:none;">
								<rect x="128" y="41" width="10" height="6" rx="2" fill="#0f172a"/>
								<rect x="142" y="41" width="10" height="6" rx="2" fill="#0f172a"/>
								<line x1="138" y1="44" x2="142" y2="44" stroke="#0f172a" stroke-width="1.5"/>
							</g>
							<!-- Mũ rộng vành (Nóng) -->
							<g id="sp-lay-svg-sunhat" style="display:none;">
								<ellipse cx="140" cy="31" rx="28" ry="5" fill="#d97706" stroke="#0f172a" stroke-width="1.1"/>
								<path d="M124 31 C124 18, 156 18, 156 31 Z" fill="#f59e0b" stroke="#0f172a" stroke-width="1.1"/>
							</g>
							<!-- Mũ len (Lạnh) -->
							<g id="sp-lay-svg-beanie" style="display:none;">
								<path d="M122 37 C122 19, 158 19, 158 37 Z" fill="#dc2626" stroke="#0f172a" stroke-width="1.1"/>
								<rect x="121" y="32" width="38" height="7" rx="3" fill="#991b1b" stroke="#0f172a" stroke-width="1"/>
							</g>

							<!-- Khói thở lạnh & Giọt mồ hôi -->
							<g id="sp-lay-fx-breath" class="summitpro_lab_fx_breath">
								<circle cx="160" cy="54" r="4" fill="#ffffff"/>
								<circle cx="169" cy="49" r="5.5" fill="#e0f2fe"/>
							</g>
							<g id="sp-lay-fx-sweat" class="summitpro_lab_fx_sweat">
								<path d="M120 44 C117 50, 123 50, 120 44 Z" fill="#38bdf8"/>
								<path d="M160 42 C157 48, 163 48, 160 42 Z" fill="#38bdf8"/>
							</g>

							<!-- Cánh tay & Bàn tay (giải phẫu tự nhiên) -->
							<path d="M112 85 L98 130 L96 164" stroke="url(#spSkinGrad)" stroke-width="12" stroke-linecap="round" stroke-linejoin="round" fill="none"/>
							<path d="M168 85 L182 130 L184 164" stroke="url(#spSkinGrad)" stroke-width="12" stroke-linecap="round" stroke-linejoin="round" fill="none"/>
							<ellipse cx="96" cy="170" rx="5" ry="7" fill="url(#spSkinGrad)"/>
							<ellipse cx="184" cy="170" rx="5" ry="7" fill="url(#spSkinGrad)"/>

							<!-- Găng tay (khi lạnh) -->
							<g id="sp-lay-svg-gloves" style="display:none;">
								<circle cx="96" cy="170" r="7.5" fill="#1e293b" stroke="#0f172a" stroke-width="1.2"/>
								<circle cx="184" cy="170" r="7.5" fill="#1e293b" stroke="#0f172a" stroke-width="1.2"/>
							</g>

							<!-- Chân & Đầu gối (nền da) -->
							<path d="M127 170 L124 228 L123 276" stroke="url(#spSkinGrad)" stroke-width="15.5" stroke-linecap="round" fill="none"/>
							<path d="M153 170 L156 228 L157 276" stroke="url(#spSkinGrad)" stroke-width="15.5" stroke-linecap="round" fill="none"/>

							<!-- TRANG PHỤC MẶC ĐỊNH: ÁO PHÔNG + QUẦN ĐÙI + GIÀY THƯỜNG -->
							<g id="sp-lay-casual-shorts">
								<path d="M115 166 L165 166 L169 214 L145 214 L140 189 L135 214 L111 214 Z" fill="url(#spShortGrad)" stroke="#1e293b" stroke-width="1.2"/>
								<line x1="115" y1="173" x2="165" y2="173" stroke="#334155" stroke-width="1.2"/>
							</g>
							<g id="sp-lay-casual-shoes">
								<path d="M112 277 L133 277 L135 292 L106 292 Q106 284 112 277 Z" fill="#e2e8f0" stroke="#334155" stroke-width="1.2"/>
								<path d="M147 277 L168 277 Q174 284 174 292 L145 292 Z" fill="#e2e8f0" stroke="#334155" stroke-width="1.2"/>
								<rect x="106" y="289" width="29" height="3" rx="1.5" fill="#94a3b8"/>
								<rect x="145" y="289" width="29" height="3" rx="1.5" fill="#94a3b8"/>
							</g>
							<g id="sp-lay-casual-tee">
								<path d="M113 82 Q140 77 167 82 L164 168 L116 168 Z" fill="url(#spTeeGrad)" stroke="#334155" stroke-width="1.2"/>
								<path d="M131 80 Q140 87 149 80" stroke="#94a3b8" stroke-width="1.4" fill="none"/>
								<path d="M113 84 L100 112 M167 84 L180 112" stroke="#cbd5e1" stroke-width="13.5" stroke-linecap="round" fill="none"/>
							</g>

							<!-- TẤT LEN MERINO (Hiện khi Mặc tất) -->
							<g id="sp-lay-svg-sock" style="display:none;">
								<rect x="116" y="252" width="14" height="28" rx="3" fill="#0f766e" stroke="#0f172a" stroke-width="1.1"/>
								<rect x="150" y="252" width="14" height="28" rx="3" fill="#0f766e" stroke="#0f172a" stroke-width="1.1"/>
							</g>

							<!-- QUẦN DÀI / GIỮ NHIỆT (Hiện khi Mặc quần) -->
							<g id="sp-lay-svg-pants-long" style="display:none;">
								<path d="M114 166 L166 166 L168 274 L147 274 L140 198 L133 274 L112 274 Z" fill="#475569" stroke="#0f172a" stroke-width="1.2"/>
								<rect x="114" y="212" width="13" height="20" rx="2" fill="#334155" opacity="0.65"/>
								<rect x="153" y="212" width="13" height="20" rx="2" fill="#334155" opacity="0.65"/>
							</g>
							<g id="sp-lay-svg-pants-therm" style="display:none;">
								<path d="M114 166 L166 166 L169 276 L146 276 L140 198 L134 276 L111 276 Z" fill="#1e293b" stroke="#38bdf8" stroke-width="1.3"/>
							</g>

							<!-- GIÀY TREKKING (Hiện khi Mặc giày) -->
							<g id="sp-lay-svg-boots" style="display:none;">
								<path d="M110 272 L134 272 L136 293 L104 293 Q104 282 110 272 Z" fill="#78350f" stroke="#0f172a" stroke-width="1.2"/>
								<path d="M146 272 L170 272 Q176 282 176 293 L144 293 Z" fill="#78350f" stroke="#0f172a" stroke-width="1.2"/>
								<rect x="103" y="290" width="34" height="5" rx="2" fill="#0f172a"/>
								<rect x="143" y="290" width="34" height="5" rx="2" fill="#0f172a"/>
							</g>

							<!-- LỚP 1: BASE LAYER -->
							<g id="sp-lay-svg-base" class="summitpro_lab_svg_layer" style="display:none;">
								<title>Bấm để Mặc/Cởi Base Layer</title>
								<path d="M112 81 Q140 76 168 81 L165 168 L115 168 Z" fill="url(#spBaseGrad)" stroke="#0f172a" stroke-width="1.2"/>
								<path id="sp-lay-base-sleeves" d="M112 84 L98 130 L96 161 M168 84 L182 130 L184 161" stroke="#0284c7" stroke-width="13.5" stroke-linecap="round" fill="none"/>
							</g>

							<!-- LỚP 2: MID LAYER -->
							<g id="sp-lay-svg-mid" class="summitpro_lab_svg_layer" style="display:none;">
								<title>Bấm để Mặc/Cởi Mid Layer</title>
								<path d="M108 79 Q140 73 172 79 L169 167 L111 167 Z" fill="url(#spMidGrad)" stroke="#0f172a" stroke-width="1.2"/>
								<path d="M109 84 L97 130 L96 159 M171 84 L183 130 L184 159" stroke="#d97706" stroke-width="15.5" stroke-linecap="round" fill="none"/>
								<line x1="112" y1="104" x2="168" y2="104" stroke="#fef3c7" stroke-width="1.1" opacity="0.6"/>
								<line x1="111" y1="126" x2="169" y2="126" stroke="#fef3c7" stroke-width="1.1" opacity="0.6"/>
								<line x1="111" y1="148" x2="169" y2="148" stroke="#fef3c7" stroke-width="1.1" opacity="0.6"/>
							</g>

							<!-- LỚP 3: OUTER SHELL -->
							<g id="sp-lay-svg-shell" class="summitpro_lab_svg_layer" style="display:none;">
								<title>Bấm để Mặc/Cởi Outer Shell</title>
								<path d="M105 77 Q140 69 175 77 L173 172 Q140 176 107 172 Z" fill="url(#spShellGrad)" stroke="#0f172a" stroke-width="1.3"/>
								<path d="M106 83 L94 130 L94 160 M174 83 L186 130 L186 160" stroke="#c2410c" stroke-width="17.5" stroke-linecap="round" fill="none"/>
								<line x1="140" y1="73" x2="140" y2="173" stroke="#ffffff" stroke-width="1.8"/>
							</g>
						</g>
					</svg>
				</div>

				<div class="summitpro_lab_thermo_box">
					<div class="summitpro_lab_thermo_head">
						<span>🌡️ Cảm nhận nhiệt độ cơ thể</span>
						<strong id="sp-lay-thermo-val">20°C</strong>
					</div>
					<div class="summitpro_lab_thermo_track">
						<div class="summitpro_lab_thermo_fill" id="sp-lay-thermo-fill"></div>
					</div>
					<div class="summitpro_lab_zones">
						<span class="summitpro_lab_zone_pill" id="sp-lay-zone-upper">Thân trên: --°C</span>
						<span class="summitpro_lab_zone_pill" id="sp-lay-zone-lower">Thân dưới: --°C</span>
						<span class="summitpro_lab_zone_pill" id="sp-lay-zone-feet">Bàn chân: --°C</span>
					</div>
				</div>
			</div>

			<!-- CỘT PHẢI: 2 TAB RÕ RÀNG -->
			<div class="summitpro_lab_ctrl_col">
				<div class="summitpro_lab_tabs" role="tablist">
					<button type="button" class="summitpro_lab_tab_btn is-active" data-tab="layers" role="tab" aria-selected="true">🧥 Lớp áo &amp; Vật dụng đề xuất</button>
					<button type="button" class="summitpro_lab_tab_btn" data-tab="fit" role="tab" aria-selected="false">📏 Size &amp; Bảo hộ</button>
				</div>

				<!-- TAB 1: 3 THÔNG SỐ THỜI TIẾT + CẢNH BÁO + THẺ SẢN PHẨM THẬT -->
				<div class="summitpro_lab_tab_panel is-active" id="sp-lay-panel-layers" role="tabpanel">
					<div class="summitpro_lab_inputs_3">
						<label class="sp-lab-field summitpro_lab_field_clean">
							<span class="summitpro_lab_lbl">Nhiệt độ: <strong id="sp-lay-temp-val">20°C</strong></span>
							<input type="range" id="sp-lay-temp" min="-80" max="50" step="1" value="20">
						</label>
						<label class="sp-lab-field summitpro_lab_field_clean">
							<span class="summitpro_lab_lbl">Độ ẩm / Gió</span>
							<select id="sp-lay-humidity">
								<option value="low">Thấp / Khô ráo</option>
								<option value="medium" selected>Trung bình / Sương nhẹ</option>
								<option value="high">Cao / Mưa gió lớn</option>
							</select>
						</label>
						<label class="sp-lab-field summitpro_lab_field_clean">
							<span class="summitpro_lab_lbl">Vận động</span>
							<select id="sp-lay-exertion">
								<option value="low">Nghỉ ngơi / Cắm trại</option>
								<option value="medium" selected>Đi bộ / Trekking đều</option>
								<option value="high">Leo dốc gắt / Mang nặng</option>
							</select>
						</label>
					</div>

					<div class="summitpro_lab_alert" id="sp-lay-alert" role="status"></div>

					<div class="summitpro_lab_cat_filters" id="sp-lay-cat-filters" role="group" aria-label="Lọc nhóm trang bị">
						<button type="button" class="summitpro_lab_cat_btn is-active" data-filter="all">
							<svg viewBox="0 0 16 16" width="13" height="13" fill="currentColor" aria-hidden="true"><rect x="1" y="1" width="6" height="6" rx="1.5"/><rect x="9" y="1" width="6" height="6" rx="1.5"/><rect x="1" y="9" width="6" height="6" rx="1.5"/><rect x="9" y="9" width="6" height="6" rx="1.5"/></svg>
							<span>Tất cả</span>
						</button>
						<button type="button" class="summitpro_lab_cat_btn" data-filter="tops">
							<svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M20.38 3.46L16 2a4 4 0 0 1-8 0L3.62 3.46a2 2 0 0 0-1.34 2.23l.58 3.47a1 1 0 0 0 .99.84H6v10c0 1.1.9 2 2 2h8a2 2 0 0 0 2-2V10h2.15a1 1 0 0 0 .99-.84l.58-3.47a2 2 0 0 0-1.34-2.23z"/></svg>
							<span>Áo</span>
						</button>
						<button type="button" class="summitpro_lab_cat_btn" data-filter="bottoms">
							<svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 3h12l1 18h-5l-2-10-2 10H5L6 3z"/></svg>
							<span>Quần</span>
						</button>
						<button type="button" class="summitpro_lab_cat_btn" data-filter="footwear">
							<svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 17h16v3H4zM6 17V9l5 3 4-4 3 5v4"/></svg>
							<span>Giày &amp; Tất</span>
						</button>
					</div>

					<div class="summitpro_lab_product_list" id="sp-lay-product-list"></div>
				</div>

				<!-- TAB 2: SIZE & BẢO HỘ -->
				<div class="summitpro_lab_tab_panel" id="sp-lay-panel-fit" role="tabpanel" hidden>
					<div class="summitpro_lab_fit_toolbar">
						<label class="sp-lab-field summitpro_lab_field_clean summitpro_lab_fit_search_wrap">
							<span class="summitpro_lab_lbl">Tìm sản phẩm cần đo size</span>
							<input type="search" id="sp-lay-fit-search" list="sp-lay-fit-datalist" value="áo" placeholder="Gõ: áo, quần, giày, đai, balo..." autocomplete="off">
							<datalist id="sp-lay-fit-datalist">
								<option value="áo">
								<option value="quần">
								<option value="giày">
								<option value="đai">
								<option value="balo">
								<option value="tất">
							</datalist>
						</label>
						<label class="sp-lab-field summitpro_lab_field_clean">
							<span class="summitpro_lab_lbl">Chiều cao (cm)</span>
							<input type="number" id="sp-lay-height" min="140" max="205" value="170">
						</label>
						<label class="sp-lab-field summitpro_lab_field_clean">
							<span class="summitpro_lab_lbl">Cân nặng (kg)</span>
							<input type="number" id="sp-lay-weight" min="40" max="130" value="64">
						</label>
						<div id="sp-lay-shoe-eu-wrap" class="summitpro_lab_foot_dims">
							<label class="sp-lab-field summitpro_lab_field_clean">
								<span class="summitpro_lab_lbl">Dài bàn chân (cm)</span>
								<input type="number" id="sp-lay-foot-len" min="20" max="31" step="0.5" value="25.5">
							</label>
							<label class="sp-lab-field summitpro_lab_field_clean">
								<span class="summitpro_lab_lbl">Rộng bàn chân (cm)</span>
								<input type="number" id="sp-lay-foot-width" min="7" max="13" step="0.5" value="9.5">
							</label>
						</div>
					</div>

					<div class="summitpro_lab_fit_summary" id="sp-lay-fit-summary"></div>
					<div class="summitpro_lab_product_list" id="sp-lay-fit-products"></div>
				</div>
			</div>
		</div>
	</section>
	<script>
	document.addEventListener('DOMContentLoaded', function () {
		var stage = document.getElementById('sp-lay-svg-stage');
		if (!stage) return;
		var btns = stage.querySelectorAll('.summitpro_lab_stage_btn');
		btns.forEach(function (btn) {
			btn.addEventListener('click', function () {
				var act = btn.getAttribute('data-stage-action');
				if (act === 'zoom') {
					stage.classList.toggle('is-zoomed');
					btn.classList.toggle('is-active');
				} else if (act === 'layers') {
					stage.classList.toggle('is-layer-highlight');
					btn.classList.toggle('is-active');
				} else if (act === 'print') {
					window.print();
				}
			});
		});
	});
	</script>
	<?php
	return ob_get_clean();
}
add_shortcode( 'summitpro_layering', 'summitpro_lab_layering_shortcode' );
