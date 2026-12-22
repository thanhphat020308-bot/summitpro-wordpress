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

						<!-- Nhân vật giải phẫu 2D hoàn chỉnh (không khối thừa dưới cánh tay) -->
						<g id="sp-lay-hiker-body" class="summitpro_lab_hiker_body" filter="url(#spLabShadow)">
							<!-- Cánh tay & Bàn tay (nền da giải phẫu mượt) -->
							<path d="M113 84 C104 88, 100 104, 97 126 L93 160 C92 165, 92 172, 96 175 C99 177, 102 174, 103 169 L104 162 L108 130 L114 108 Z" fill="url(#spSkinGrad)" stroke="#b87b52" stroke-width="0.7"/>
							<path d="M167 84 C176 88, 180 104, 183 126 L187 160 C188 165, 188 172, 184 175 C181 177, 178 174, 177 169 L176 162 L172 130 L166 108 Z" fill="url(#spSkinGrad)" stroke="#b87b52" stroke-width="0.7"/>

							<!-- Chân & Đầu gối (nền da giải phẫu tự nhiên) -->
							<path d="M117 174 L137 174 L135 222 C135 236, 134 252, 131 277 L120 277 C118 252, 117 236, 118 222 Z" fill="url(#spSkinGrad)" stroke="#b87b52" stroke-width="0.7"/>
							<path d="M143 174 L163 174 L162 222 C163 236, 162 252, 160 277 L149 277 C146 252, 145 236, 145 222 Z" fill="url(#spSkinGrad)" stroke="#b87b52" stroke-width="0.7"/>
							<!-- Đường gối nhẹ -->
							<path d="M122 224 Q126 227 131 224" stroke="#c98b5f" stroke-width="1" fill="none" opacity="0.7"/>
							<path d="M149 224 Q154 227 158 224" stroke="#c98b5f" stroke-width="1" fill="none" opacity="0.7"/>

							<!-- Cổ & Vai trên -->
							<path d="M132 62 L148 62 L150 78 Q140 83 130 78 Z" fill="url(#spSkinGrad)"/>
							<path d="M132 63 Q140 69 148 63" fill="#c98b5f" opacity="0.35"/>

							<!-- Đầu, Tai & Gương mặt -->
							<ellipse cx="123.5" cy="44" rx="2.6" ry="4.5" fill="#e5a779"/>
							<ellipse cx="156.5" cy="44" rx="2.6" ry="4.5" fill="#e5a779"/>
							<path d="M125 40 C125 24, 155 24, 155 40 C155 53, 149 65, 140 65 C131 65, 125 53, 125 40 Z" fill="url(#spSkinGrad)" stroke="#a66c44" stroke-width="0.8"/>
							<!-- Tóc dày gọn gàng -->
							<path d="M123.5 41 C122 24, 134 19, 142 20 C152 20, 158 27, 156.5 41 C154 33, 147 29, 139 30 C131 30, 126 35, 123.5 41 Z" fill="#231c1a"/>
							<path d="M129 25 Q140 22 151 27" stroke="#3f332e" stroke-width="1.2" fill="none" opacity="0.65"/>
							<!-- Lông mày, Mắt, Mũi & Miệng -->
							<path d="M130 40.5 Q134 38.8 137.5 40.5" stroke="#231c1a" stroke-width="1.2" fill="none" stroke-linecap="round"/>
							<path d="M142.5 40.5 Q146 38.8 150 40.5" stroke="#231c1a" stroke-width="1.2" fill="none" stroke-linecap="round"/>
							<circle cx="134" cy="44" r="1.45" fill="#0f172a"/>
							<circle cx="146" cy="44" r="1.45" fill="#0f172a"/>
							<path d="M140 44.5 L139 49.5 L141.2 50.5" stroke="#b4754a" stroke-width="1" fill="none" stroke-linecap="round"/>
							<path d="M135.5 54.5 Q140 57.2 144.5 54.5" stroke="#8c3b1e" stroke-width="1.3" fill="none" stroke-linecap="round"/>

							<!-- Kính mát (Trời nóng) -->
							<g id="sp-lay-svg-glasses" style="display:none;">
								<rect x="128" y="40.5" width="10" height="6" rx="2" fill="#0f172a"/>
								<rect x="142" y="40.5" width="10" height="6" rx="2" fill="#0f172a"/>
								<line x1="138" y1="43.5" x2="142" y2="43.5" stroke="#0f172a" stroke-width="1.5"/>
							</g>
							<!-- Mũ rộng vành (Nóng) -->
							<g id="sp-lay-svg-sunhat" style="display:none;">
								<ellipse cx="140" cy="30" rx="28" ry="5" fill="#d97706" stroke="#0f172a" stroke-width="1.1"/>
								<path d="M124 30 C124 17, 156 17, 156 30 Z" fill="#f59e0b" stroke="#0f172a" stroke-width="1.1"/>
							</g>
							<!-- Mũ len (Lạnh) -->
							<g id="sp-lay-svg-beanie" style="display:none;">
								<path d="M123 36 C123 18, 157 18, 157 36 Z" fill="#dc2626" stroke="#0f172a" stroke-width="1.1"/>
								<rect x="122" y="31" width="36" height="7" rx="3" fill="#991b1b" stroke="#0f172a" stroke-width="1"/>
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

							<!-- Găng tay (khi lạnh) -->
							<g id="sp-lay-svg-gloves" style="display:none;">
								<ellipse cx="97" cy="169" rx="6.5" ry="8" fill="#1e293b" stroke="#0f172a" stroke-width="1.1"/>
								<ellipse cx="183" cy="169" rx="6.5" ry="8" fill="#1e293b" stroke="#0f172a" stroke-width="1.1"/>
							</g>

							<!-- TRANG PHỤC MẶC ĐỊNH: ÁO PHÔNG LIỀN TAY + QUẦN ĐÙI + GIÀY THỂ THAO -->
							<g id="sp-lay-casual-shorts">
								<path d="M116 165 L164 165 L167 214 L144 214 L140 190 L136 214 L113 214 Z" fill="url(#spShortGrad)" stroke="#1e293b" stroke-width="1.1"/>
								<rect x="116" y="165" width="48" height="6.5" rx="1.5" fill="#475569" stroke="#1e293b" stroke-width="0.9"/>
								<line x1="140" y1="172" x2="140" y2="188" stroke="#334155" stroke-width="1"/>
								<path d="M118 176 L124 188 M162 176 L156 188" stroke="#334155" stroke-width="1" opacity="0.65"/>
							</g>
							<g id="sp-lay-casual-shoes">
								<path d="M118 276 L132 276 L134 291 L109 291 Q109 283 118 276 Z" fill="#f1f5f9" stroke="#334155" stroke-width="1.1"/>
								<path d="M148 276 L162 276 Q171 283 171 291 L146 291 Z" fill="#f1f5f9" stroke="#334155" stroke-width="1.1"/>
								<rect x="108" y="289" width="27" height="3.5" rx="1.5" fill="#64748b"/>
								<rect x="145" y="289" width="27" height="3.5" rx="1.5" fill="#64748b"/>
							</g>
							<g id="sp-lay-casual-tee">
								<path d="M130 77 Q140 85 150 77 L166 82 C173 85, 179 97, 182 114 L169 117 L164 104 L163 167 L117 167 L116 104 L111 117 L98 114 C101 97, 107 85, 114 82 Z" fill="url(#spTeeGrad)" stroke="#475569" stroke-width="1.1" stroke-linejoin="round"/>
								<path d="M129 78 Q140 88 151 78" stroke="#94a3b8" stroke-width="1.5" fill="none"/>
								<path d="M116 104 L118 88 M164 104 L162 88" stroke="#cbd5e1" stroke-width="1" fill="none"/>
							</g>

							<!-- TẤT LEN MERINO (Hiện khi Mặc tất) -->
							<g id="sp-lay-svg-sock" style="display:none;">
								<path d="M119 250 L133 250 L132 278 L119 278 Z" fill="#0f766e" stroke="#0f172a" stroke-width="1"/>
								<path d="M147 250 L161 250 L161 278 L148 278 Z" fill="#0f766e" stroke="#0f172a" stroke-width="1"/>
								<line x1="119" y1="254" x2="133" y2="254" stroke="#5eead4" stroke-width="1.4"/>
								<line x1="147" y1="254" x2="161" y2="254" stroke="#5eead4" stroke-width="1.4"/>
							</g>

							<!-- QUẦN DÀI / GIỮ NHIỆT (Hiện khi Mặc quần) -->
							<g id="sp-lay-svg-pants-long" style="display:none;">
								<path d="M116 165 L164 165 L165 222 L162 276 L147 276 L140 194 L133 276 L118 276 L115 222 Z" fill="#475569" stroke="#0f172a" stroke-width="1.15" stroke-linejoin="round"/>
								<rect x="116" y="165" width="48" height="6" rx="1" fill="#334155"/>
								<rect x="118" y="213" width="14" height="18" rx="2.5" fill="#334155" opacity="0.65"/>
								<rect x="148" y="213" width="14" height="18" rx="2.5" fill="#334155" opacity="0.65"/>
							</g>
							<g id="sp-lay-svg-pants-therm" style="display:none;">
								<path d="M116 165 L164 165 L166 222 L163 277 L146 277 L140 194 L134 277 L117 277 L114 222 Z" fill="#1e293b" stroke="#38bdf8" stroke-width="1.2" stroke-linejoin="round"/>
							</g>

							<!-- GIÀY TREKKING (Hiện khi Mặc giày) -->
							<g id="sp-lay-svg-boots" style="display:none;">
								<path d="M116 269 L133 269 L135 292 L106 292 Q106 281 116 269 Z" fill="#78350f" stroke="#0f172a" stroke-width="1.15"/>
								<path d="M147 269 L164 269 Q174 281 174 292 L145 292 Z" fill="#78350f" stroke="#0f172a" stroke-width="1.15"/>
								<rect x="105" y="289" width="31" height="5" rx="2" fill="#0f172a"/>
								<rect x="144" y="289" width="31" height="5" rx="2" fill="#0f172a"/>
								<line x1="118" y1="276" x2="128" y2="276" stroke="#fbbf24" stroke-width="1.1"/>
								<line x1="152" y1="276" x2="162" y2="276" stroke="#fbbf24" stroke-width="1.1"/>
							</g>

							<!-- LỚP 1: BASE LAYER (LIỀN TAY DÀI ÔM BODY) -->
							<g id="sp-lay-svg-base" class="summitpro_lab_svg_layer" style="display:none;">
								<title>Bấm để Mặc/Cởi Base Layer</title>
								<path id="sp-lay-base-sleeves" d="M130 76 Q140 83 150 76 L167 82 C175 86, 181 104, 184 128 L187 160 L176 161 L171 128 L165 104 L164 167 L116 167 L115 104 L109 128 L104 161 L93 160 L96 128 C99 104, 105 86, 113 82 Z" fill="url(#spBaseGrad)" stroke="#0f172a" stroke-width="1.15" stroke-linejoin="round"/>
								<path d="M129 77 Q140 85 151 77" stroke="#bae6fd" stroke-width="1.2" fill="none"/>
							</g>

							<!-- LỚP 2: MID LAYER (ÁO LÔNG VŨ CHẦN BÔNG LIỀN TAY) -->
							<g id="sp-lay-svg-mid" class="summitpro_lab_svg_layer" style="display:none;">
								<title>Bấm để Mặc/Cởi Mid Layer</title>
								<path d="M128 74 L152 74 L170 81 C179 86, 184 106, 187 130 L189 159 L175 160 L171 128 L167 104 L166 168 L114 168 L113 104 L109 128 L105 160 L91 159 L93 130 C96 106, 101 86, 110 81 Z" fill="url(#spMidGrad)" stroke="#0f172a" stroke-width="1.2" stroke-linejoin="round"/>
								<line x1="140" y1="74" x2="140" y2="168" stroke="#92400e" stroke-width="1.3"/>
								<line x1="115" y1="104" x2="165" y2="104" stroke="#fef3c7" stroke-width="1.1" opacity="0.65"/>
								<line x1="114" y1="126" x2="166" y2="126" stroke="#fef3c7" stroke-width="1.1" opacity="0.65"/>
								<line x1="114" y1="148" x2="166" y2="148" stroke="#fef3c7" stroke-width="1.1" opacity="0.65"/>
							</g>

							<!-- LỚP 3: OUTER SHELL (ÁO KHOÁC GORE-TEX CHỐNG BÃO LIỀN TAY) -->
							<g id="sp-lay-svg-shell" class="summitpro_lab_svg_layer" style="display:none;">
								<title>Bấm để Mặc/Cởi Outer Shell</title>
								<path d="M127 72 L153 72 L173 80 C183 86, 188 106, 190 132 L191 160 L175 161 L171 129 L169 105 L169 172 Q140 176 111 172 L111 105 L109 129 L105 161 L89 160 L90 132 C92 106, 97 86, 107 80 Z" fill="url(#spShellGrad)" stroke="#0f172a" stroke-width="1.25" stroke-linejoin="round"/>
								<line x1="140" y1="72" x2="140" y2="174" stroke="#ffffff" stroke-width="1.8"/>
								<line x1="118" y1="116" x2="129" y2="116" stroke="#1e293b" stroke-width="1.4" stroke-linecap="round"/>
								<line x1="151" y1="116" x2="162" y2="116" stroke="#1e293b" stroke-width="1.4" stroke-linecap="round"/>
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
