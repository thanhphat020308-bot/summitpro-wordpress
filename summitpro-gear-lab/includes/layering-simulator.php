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
				$warmth     = $price >= 10000000 ? 14 : ( $price >= 4000000 ? 11 : 9 );
				$wind_block = $price >= 10000000 ? 0.90 : 0.75;
			} elseif ( false !== strpos( $lower, 'lông vũ' ) || false !== strpos( $lower, 'down' ) || false !== strpos( $lower, 'nỉ' ) ) {
				$wear_slot  = 'mid';
				$role_label = 'Áo Mid Layer';
				$warmth     = $price >= 3500000 ? 14 : 11;
				$wind_block = 0.35;
			} else {
				$wear_slot  = 'base';
				$role_label = 'Áo Base Layer';
				$warmth     = $price >= 2000000 ? 10 : 8;
				$wind_block = 0.15;
			}
		} elseif ( false !== strpos( $lower, 'quần' ) ) {
			$filter_group = 'bottoms';
			$wear_slot    = 'pants';
			$zone         = 'lower';
			if ( false !== strpos( $lower, 'phao' ) || false !== strpos( $lower, 'lông vũ' ) || false !== strpos( $lower, 'expedition' ) ) {
				$role_label = 'Quần phao giữ nhiệt';
				$warmth     = $price >= 6000000 ? 22 : 18;
				$wind_block = 0.90;
			} elseif ( false !== strpos( $lower, 'softshell' ) || false !== strpos( $lower, 'gamma' ) ) {
				$role_label = 'Quần Softshell';
				$warmth     = $price >= 4500000 ? 18 : 15;
				$wind_block = 0.85;
			} elseif ( false !== strpos( $lower, 'giữ nhiệt' ) || false !== strpos( $lower, 'lót nỉ' ) || false !== strpos( $lower, 'lông cừu' ) || false !== strpos( $lower, 'chống gió' ) ) {
				$role_label = 'Quần giữ nhiệt';
				$warmth     = $price >= 2000000 ? 16 : 13;
				$wind_block = 0.80;
			} else {
				$role_label = 'Quần trekking';
				$warmth     = $price >= 2000000 ? 12 : 11;
				$wind_block = 0.50;
			}
		} elseif ( false !== strpos( $lower, 'tất' ) || false !== strpos( $lower, 'vớ' ) ) {
			$filter_group = 'footwear';
			$wear_slot    = 'sock';
			$zone         = 'feet';
			$role_label   = 'Tất leo núi';
			$warmth       = $price >= 350000 ? 5 : 3;
			$wind_block   = 0.20;
		} elseif ( false !== strpos( $lower, 'giày' ) ) {
			$filter_group = 'footwear';
			$wear_slot    = 'boots';
			$zone         = 'feet';
			$role_label   = 'Giày leo núi';
			$warmth       = $price >= 5500000 ? 14 : ( $price >= 4000000 ? 11 : 8 );
			$wind_block   = $price >= 4500000 ? 0.85 : 0.55;
		} elseif ( false !== strpos( $lower, 'mũ len' ) || false !== strpos( $lower, 'beanie' ) || false !== strpos( $lower, 'toque' ) ) {
			$filter_group = 'accessories';
			$wear_slot    = 'hat';
			$zone         = 'upper';
			$role_label   = 'Mũ len giữ nhiệt';
			$warmth       = 5;
			$wind_block   = 0.45;
		} elseif ( false !== strpos( $lower, 'mũ' ) ) {
			$filter_group = 'accessories';
			$wear_slot    = 'hat';
			$zone         = 'upper';
			$role_label   = false !== strpos( $lower, 'bảo hiểm' ) ? 'Mũ bảo hiểm' : 'Mũ chống nắng';
			$warmth       = 1;
			$wind_block   = 0.20;
		} elseif ( false !== strpos( $lower, 'găng tay' ) ) {
			$filter_group = 'accessories';
			$wear_slot    = 'gloves';
			$zone         = 'upper';
			$role_label   = 'Găng tay leo núi';
			$warmth       = $price >= 1000000 ? 6 : 4;
			$wind_block   = 0.40;
		} elseif ( false !== strpos( $lower, 'kính' ) ) {
			$filter_group = 'accessories';
			$wear_slot    = 'glasses';
			$zone         = 'none';
			$role_label   = 'Kính chống tia UV';
			$warmth       = 0;
			$wind_block   = 0.1;
		} elseif ( false !== strpos( $lower, 'đai' ) ) {
			$filter_group = 'accessories';
			$wear_slot    = '';
			$role_label   = 'Đai an toàn';
		} elseif ( false !== strpos( $lower, 'balo' ) || false !== strpos( $lower, 'túi khô' ) ) {
			$filter_group = 'accessories';
			$wear_slot    = '';
			$role_label   = 'Balo & Túi';
		} elseif ( false !== strpos( $lower, 'gậy' ) ) {
			$filter_group = 'accessories';
			$wear_slot    = '';
			$role_label   = 'Gậy trekking';
		} elseif ( false !== strpos( $lower, 'đèn' ) ) {
			$filter_group = 'accessories';
			$wear_slot    = '';
			$role_label   = 'Đèn đội đầu';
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
	<section class="sp-lab-card summitpro_lab_card_compact" id="summitpro-layering-app" data-catalog="<?php echo esc_attr( wp_json_encode( $catalog ) ); ?>" data-items="<?php echo esc_attr( wp_json_encode( $wearable_items ) ); ?>">
		<div class="summitpro_lab_top_bar">
			<div>
				<span class="sp-lab-badge">LAYERING &amp; FIT SIMULATOR</span>
				<h3>Mô Phỏng Trang Phục &amp; Gợi Ý Đồ Theo Thời Tiết</h3>
			</div>
			<div class="summitpro_lab_top_actions">
				<button type="button" class="summitpro_lab_preset_btn" id="sp-lay-reset-btn">↺ Đặt lại</button>
			</div>
		</div>

		<div class="summitpro_lab_lay_wrap">
			<!-- CỘT TRÁI: NHÂN VẬT 2D GIẢI PHẪU NGƯỜI THẬT + THANH NHIỆT KẾ -->
			<div class="summitpro_lab_stage_col">
				<div class="summitpro_lab_svg_stage" id="sp-lay-svg-stage">
					<svg class="summitpro_lab_hiker_svg" viewBox="0 0 280 320" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Nhân vật 2D mô phỏng trang phục leo núi">
						<defs>
							<linearGradient id="spSkinGrad" x1="0" y1="0" x2="0" y2="1">
								<stop offset="0%" stop-color="#f6c79e"/>
								<stop offset="100%" stop-color="#e3a476"/>
							</linearGradient>
							<linearGradient id="spBaseGrad" x1="0" y1="0" x2="0" y2="1">
								<stop offset="0%" stop-color="#38bdf8"/>
								<stop offset="100%" stop-color="#0284c7"/>
							</linearGradient>
							<linearGradient id="spMidGrad" x1="0" y1="0" x2="0" y2="1">
								<stop offset="0%" stop-color="#fbbf24"/>
								<stop offset="100%" stop-color="#d97706"/>
							</linearGradient>
							<linearGradient id="spShellGrad" x1="0" y1="0" x2="0" y2="1">
								<stop offset="0%" stop-color="#ff6b1a"/>
								<stop offset="100%" stop-color="#c2410c"/>
							</linearGradient>
							<filter id="spLabShadow" x="-15%" y="-10%" width="130%" height="125%">
								<feDropShadow dx="0" dy="5" stdDeviation="4" flood-color="#000000" flood-opacity="0.35"/>
							</filter>
						</defs>

						<!-- Nền địa hình núi -->
						<polygon points="0,320 75,180 155,320" fill="rgba(148,163,184,0.12)"/>
						<polygon points="115,320 205,150 280,320" fill="rgba(148,163,184,0.18)"/>
						<ellipse cx="140" cy="298" rx="68" ry="8" fill="rgba(15,23,42,0.35)"/>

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

						<!-- Nhân vật giải phẫu 2D -->
						<g id="sp-lay-hiker-body" class="summitpro_lab_hiker_body" filter="url(#spLabShadow)">
							<!-- Balo sau lưng -->
							<path d="M104 92 C94 94, 92 162, 104 168 L176 168 C188 162, 186 94, 176 92 Z" fill="#1e293b" stroke="#0f172a" stroke-width="1.4"/>
							<rect x="108" y="84" width="64" height="14" rx="6" fill="#334155" stroke="#0f172a" stroke-width="1.2"/>

							<!-- Cổ & Đầu -->
							<rect x="132" y="66" width="16" height="18" rx="6" fill="url(#spSkinGrad)"/>
							<path d="M122 44 C122 25, 158 25, 158 44 C158 59, 150 69, 140 69 C130 69, 122 59, 122 44 Z" fill="url(#spSkinGrad)" stroke="#0f172a" stroke-width="1.2"/>
							<!-- Tóc -->
							<path d="M121 42 C121 24, 159 24, 159 42 C154 33, 126 33, 121 42 Z" fill="#1e293b"/>
							<!-- Mắt & Miệng -->
							<circle cx="134" cy="46" r="1.6" fill="#0f172a"/>
							<circle cx="146" cy="46" r="1.6" fill="#0f172a"/>
							<path d="M135 56 Q140 59 145 56" stroke="#7c2d12" stroke-width="1.4" fill="none" stroke-linecap="round"/>

							<!-- Kính mát (Trời nóng) -->
							<g id="sp-lay-svg-glasses" style="display:none;">
								<rect x="128" y="42" width="10" height="6" rx="2" fill="#0f172a"/>
								<rect x="142" y="42" width="10" height="6" rx="2" fill="#0f172a"/>
								<line x1="138" y1="45" x2="142" y2="45" stroke="#0f172a" stroke-width="1.5"/>
							</g>
							<!-- Mũ rộng vành (Nóng) -->
							<g id="sp-lay-svg-sunhat" style="display:none;">
								<ellipse cx="140" cy="33" rx="28" ry="5" fill="#d97706" stroke="#0f172a" stroke-width="1.2"/>
								<path d="M124 33 C124 20, 156 20, 156 33 Z" fill="#f59e0b" stroke="#0f172a" stroke-width="1.2"/>
							</g>
							<!-- Mũ len (Lạnh) -->
							<g id="sp-lay-svg-beanie" style="display:none;">
								<path d="M121 39 C121 20, 159 20, 159 39 Z" fill="#dc2626" stroke="#0f172a" stroke-width="1.2"/>
								<rect x="120" y="34" width="40" height="7" rx="3" fill="#991b1b" stroke="#0f172a" stroke-width="1"/>
							</g>

							<!-- Khói thở lạnh & Giọt mồ hôi -->
							<g id="sp-lay-fx-breath" class="summitpro_lab_fx_breath">
								<circle cx="160" cy="56" r="4" fill="#ffffff"/>
								<circle cx="169" cy="51" r="5.5" fill="#e0f2fe"/>
							</g>
							<g id="sp-lay-fx-sweat" class="summitpro_lab_fx_sweat">
								<path d="M120 46 C117 52, 123 52, 120 46 Z" fill="#38bdf8"/>
								<path d="M160 44 C157 50, 163 50, 160 44 Z" fill="#38bdf8"/>
							</g>

							<!-- Cánh tay & Bàn tay (nền da) -->
							<path d="M111 86 L96 132 L94 166" stroke="url(#spSkinGrad)" stroke-width="13" stroke-linecap="round" stroke-linejoin="round" fill="none"/>
							<path d="M169 86 L184 132 L186 166" stroke="url(#spSkinGrad)" stroke-width="13" stroke-linecap="round" stroke-linejoin="round" fill="none"/>
							<circle cx="94" cy="170" r="6" fill="url(#spSkinGrad)"/>
							<circle cx="186" cy="170" r="6" fill="url(#spSkinGrad)"/>

							<!-- Găng tay (khi lạnh) -->
							<g id="sp-lay-svg-gloves" style="display:none;">
								<circle cx="94" cy="170" r="7.5" fill="#1e293b" stroke="#0f172a" stroke-width="1.2"/>
								<circle cx="186" cy="170" r="7.5" fill="#1e293b" stroke="#0f172a" stroke-width="1.2"/>
							</g>

							<!-- Chân & Đầu gối (nền da) -->
							<path d="M126 172 L123 230 L122 276" stroke="url(#spSkinGrad)" stroke-width="16" stroke-linecap="round" fill="none"/>
							<path d="M154 172 L157 230 L158 276" stroke="url(#spSkinGrad)" stroke-width="16" stroke-linecap="round" fill="none"/>

							<!-- TRANG PHỤC MẶC ĐỊNH: ÁO PHÔNG + QUẦN ĐÙI + GIÀY THƯỜNG -->
							<g id="sp-lay-casual-shorts">
								<path d="M114 168 L166 168 L169 212 L145 212 L140 190 L135 212 L111 212 Z" fill="#64748b" stroke="#0f172a" stroke-width="1.3"/>
							</g>
							<g id="sp-lay-casual-shoes">
								<path d="M111 278 L133 278 L135 292 L106 292 Q106 284 111 278 Z" fill="#e2e8f0" stroke="#0f172a" stroke-width="1.2"/>
								<path d="M147 278 L169 278 Q174 284 174 292 L145 292 Z" fill="#e2e8f0" stroke="#0f172a" stroke-width="1.2"/>
							</g>
							<g id="sp-lay-casual-tee">
								<path d="M112 82 Q140 77 168 82 L166 170 L114 170 Z" fill="#f1f5f9" stroke="#0f172a" stroke-width="1.3"/>
								<path d="M112 84 L99 112 M168 84 L181 112" stroke="#cbd5e1" stroke-width="14" stroke-linecap="round" fill="none"/>
							</g>

							<!-- TẤT LEN MERINO (Hiện khi Mặc tất) -->
							<g id="sp-lay-svg-sock" style="display:none;">
								<rect x="115" y="252" width="14" height="28" rx="3" fill="#0f766e" stroke="#0f172a" stroke-width="1.1"/>
								<rect x="151" y="252" width="14" height="28" rx="3" fill="#0f766e" stroke="#0f172a" stroke-width="1.1"/>
							</g>

							<!-- QUẦN DÀI / GIỮ NHIỆT (Hiện khi Mặc quần) -->
							<g id="sp-lay-svg-pants-long" style="display:none;">
								<path d="M114 168 L166 168 L168 274 L147 274 L140 202 L133 274 L112 274 Z" fill="#334155" stroke="#0f172a" stroke-width="1.3"/>
							</g>
							<g id="sp-lay-svg-pants-therm" style="display:none;">
								<path d="M113 168 L167 168 L169 276 L146 276 L140 200 L134 276 L111 276 Z" fill="#1e293b" stroke="#38bdf8" stroke-width="1.4"/>
							</g>

							<!-- GIÀY TREKKING (Hiện khi Mặc giày) -->
							<g id="sp-lay-svg-boots" style="display:none;">
								<path d="M110 272 L134 272 L136 293 L104 293 Q104 282 110 272 Z" fill="#78350f" stroke="#0f172a" stroke-width="1.3"/>
								<path d="M146 272 L170 272 Q176 282 176 293 L144 293 Z" fill="#78350f" stroke="#0f172a" stroke-width="1.3"/>
								<rect x="103" y="291" width="34" height="5" rx="2" fill="#0f172a"/>
								<rect x="143" y="291" width="34" height="5" rx="2" fill="#0f172a"/>
							</g>

							<!-- LỚP 1: BASE LAYER -->
							<g id="sp-lay-svg-base" class="summitpro_lab_svg_layer" style="display:none;">
								<title>Bấm để Mặc/Cởi Base Layer</title>
								<path d="M112 82 Q140 76 168 82 L166 170 L114 170 Z" fill="url(#spBaseGrad)" stroke="#0f172a" stroke-width="1.3"/>
								<path id="sp-lay-base-sleeves" d="M112 84 L96 132 L94 162 M168 84 L184 132 L186 162" stroke="#0284c7" stroke-width="14" stroke-linecap="round" fill="none"/>
							</g>

							<!-- LỚP 2: MID LAYER -->
							<g id="sp-lay-svg-mid" class="summitpro_lab_svg_layer" style="display:none;">
								<title>Bấm để Mặc/Cởi Mid Layer</title>
								<path d="M108 80 Q140 74 172 80 L170 168 L110 168 Z" fill="url(#spMidGrad)" stroke="#0f172a" stroke-width="1.3"/>
								<path d="M109 84 L95 132 L94 160 M171 84 L185 132 L186 160" stroke="#d97706" stroke-width="16" stroke-linecap="round" fill="none"/>
								<line x1="112" y1="104" x2="168" y2="104" stroke="#fef3c7" stroke-width="1.1" opacity="0.6"/>
								<line x1="111" y1="126" x2="169" y2="126" stroke="#fef3c7" stroke-width="1.1" opacity="0.6"/>
								<line x1="111" y1="148" x2="169" y2="148" stroke="#fef3c7" stroke-width="1.1" opacity="0.6"/>
							</g>

							<!-- LỚP 3: OUTER SHELL -->
							<g id="sp-lay-svg-shell" class="summitpro_lab_svg_layer" style="display:none;">
								<title>Bấm để Mặc/Cởi Outer Shell</title>
								<path d="M105 78 Q140 70 175 78 L174 173 Q140 177 106 173 Z" fill="url(#spShellGrad)" stroke="#0f172a" stroke-width="1.4"/>
								<path d="M106 83 L92 132 L92 162 M174 83 L188 132 L188 162" stroke="#c2410c" stroke-width="18" stroke-linecap="round" fill="none"/>
								<line x1="140" y1="74" x2="140" y2="174" stroke="#ffffff" stroke-width="1.8"/>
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
						<button type="button" class="summitpro_lab_cat_btn is-active" data-filter="all">Tất cả</button>
						<button type="button" class="summitpro_lab_cat_btn" data-filter="tops">Áo</button>
						<button type="button" class="summitpro_lab_cat_btn" data-filter="bottoms">Quần</button>
						<button type="button" class="summitpro_lab_cat_btn" data-filter="footwear">Giày &amp; Tất</button>
						<button type="button" class="summitpro_lab_cat_btn" data-filter="accessories">Mũ &amp; Phụ kiện</button>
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
						<div id="sp-lay-shoe-eu-wrap" class="summitpro_lab_foot_dims" hidden>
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
	<?php
	return ob_get_clean();
}
add_shortcode( 'summitpro_layering', 'summitpro_lab_layering_shortcode' );
