<?php
/**
 * Đọc dữ liệu sản phẩm WooCommerce có cache transient và fallback an toàn khi thiếu SKU/weight.
 *
 * @package SummitPro_Gear_Lab
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Suy đoán chuẩn an toàn, trọng lượng (gram), chống nước và nhóm công dụng từ sản phẩm thật.
 *
 * @param WC_Product $product Đối tượng sản phẩm WooCommerce.
 * @return array
 */
function summitpro_lab_extract_product_specs( $product ) {
	$id    = $product->get_id();
	$name  = $product->get_name();
	$lower = function_exists( 'mb_strtolower' ) ? mb_strtolower( $name, 'UTF-8' ) : strtolower( $name );

	$cats = wp_get_post_terms( $id, 'product_cat', array( 'fields' => 'slugs' ) );
	if ( is_wp_error( $cats ) ) {
		$cats = array();
	}

	// Trọng lượng: ưu tiên WooCommerce weight (kg -> gram), nếu trống thì fallback theo loại thiết bị.
	$raw_weight = (float) $product->get_weight();
	$weight_g   = $raw_weight > 0 ? (int) round( $raw_weight * 1000 ) : 0;
	$estimated  = false;

	if ( $weight_g <= 0 ) {
		$estimated = true;
		if ( false !== strpos( $lower, 'lều' ) ) {
			$weight_g = 1750;
		} elseif ( false !== strpos( $lower, 'balo' ) ) {
			$weight_g = 1650;
		} elseif ( false !== strpos( $lower, 'giày đinh' ) || false !== strpos( $lower, 'crampon' ) ) {
			$weight_g = 980;
		} elseif ( false !== strpos( $lower, 'giày' ) ) {
			$weight_g = 920;
		} elseif ( false !== strpos( $lower, 'túi ngủ' ) ) {
			$weight_g = 1150;
		} elseif ( false !== strpos( $lower, 'dây' ) ) {
			$weight_g = 3200;
		} elseif ( false !== strpos( $lower, 'áo' ) ) {
			$weight_g = 460;
		} elseif ( false !== strpos( $lower, 'đai' ) ) {
			$weight_g = 480;
		} elseif ( false !== strpos( $lower, 'mũ' ) ) {
			$weight_g = 260;
		} elseif ( false !== strpos( $lower, 'gậy' ) ) {
			$weight_g = 380;
		} elseif ( false !== strpos( $lower, 'rìu' ) ) {
			$weight_g = 450;
		} elseif ( false !== strpos( $lower, 'carabiner' ) || false !== strpos( $lower, 'móc' ) ) {
			$weight_g = 75;
		} elseif ( false !== strpos( $lower, 'hãm' ) || false !== strpos( $lower, 'grigri' ) || false !== strpos( $lower, 'số 8' ) ) {
			$weight_g = 175;
		} elseif ( false !== strpos( $lower, 'đèn' ) ) {
			$weight_g = 95;
		} elseif ( false !== strpos( $lower, 'bếp' ) ) {
			$weight_g = 85;
		} elseif ( false !== strpos( $lower, 'lọc nước' ) || false !== strpos( $lower, 'sơ cứu' ) || false !== strpos( $lower, 'gps' ) ) {
			$weight_g = 180;
		} else {
			$weight_g = 300;
		}
	}

	// Chuẩn an toàn UIAA / CE EN / IPX.
	$safety_std = 'Standard Outdoor';
	if ( false !== strpos( $lower, 'dây leo núi động' ) || false !== strpos( $lower, 'dynamic' ) ) {
		$safety_std = 'UIAA 101 / EN 892';
	} elseif ( false !== strpos( $lower, 'dây tĩnh' ) ) {
		$safety_std = 'EN 1891 Type A';
	} elseif ( false !== strpos( $lower, 'đai' ) ) {
		$safety_std = 'UIAA 105 / EN 12277';
	} elseif ( false !== strpos( $lower, 'mũ' ) ) {
		$safety_std = 'UIAA 106 / EN 12492';
	} elseif ( false !== strpos( $lower, 'carabiner' ) || false !== strpos( $lower, 'móc' ) ) {
		$safety_std = 'UIAA 121 / EN 12275';
	} elseif ( false !== strpos( $lower, 'hãm' ) || false !== strpos( $lower, 'grigri' ) || false !== strpos( $lower, 'reverso' ) ) {
		$safety_std = 'UIAA 128 / EN 15151';
	} elseif ( false !== strpos( $lower, 'rìu' ) || false !== strpos( $lower, 'giày đinh' ) ) {
		$safety_std = 'UIAA / CE EN';
	}

	$waterproof = 'Không yêu cầu';
	if ( false !== strpos( $lower, 'gore-tex' ) || false !== strpos( $lower, 'gtx' ) ) {
		$waterproof = 'Gore-Tex Chống Thấm';
	} elseif ( false !== strpos( $lower, 'chống nước' ) || false !== strpos( $lower, 'túi khô' ) || false !== strpos( $lower, 'lều' ) ) {
		$waterproof = 'Chống Nước / Chống Bão';
	} elseif ( false !== strpos( $lower, 'đèn' ) || false !== strpos( $lower, 'gps' ) ) {
		$waterproof = 'IPX4–IPX7';
	}

	$sku = $product->get_sku();
	if ( empty( $sku ) ) {
		$sku = 'SP-' . $id;
	}

	$img_id  = $product->get_image_id();
	$img_url = $img_id ? wp_get_attachment_image_url( $img_id, 'thumbnail' ) : '';

	return array(
		'id'           => $id,
		'name'         => $name,
		'sku'          => $sku,
		'price'        => (float) $product->get_price(),
		'price_html'   => wp_strip_all_tags( wc_price( (float) $product->get_price() ) ),
		'url'          => get_permalink( $id ),
		'image'        => $img_url ?: '',
		'weight_g'     => $weight_g,
		'weight_est'   => $estimated,
		'safety_std'   => $safety_std,
		'waterproof'   => $waterproof,
		'categories'   => $cats,
		'in_stock'     => $product->is_in_stock(),
		'purchasable'  => $product->is_purchasable(),
		'type'         => $product->get_type(),
	);
}

/**
 * Lấy toàn bộ danh mục sản phẩm đơn (có cache transient 15 phút).
 *
 * @return array
 */
function summitpro_lab_get_catalog_items() {
	if ( ! function_exists( 'wc_get_products' ) ) {
		return array();
	}

	$cached = get_transient( 'summitpro_lab_catalog_v1' );
	if ( is_array( $cached ) && ! empty( $cached ) ) {
		return $cached;
	}

	$products = wc_get_products(
		array(
			'status' => 'publish',
			'type'   => array( 'simple' ),
			'limit'  => 80,
		)
	);

	$items = array();
	foreach ( $products as $p ) {
		if ( ! $p instanceof WC_Product ) {
			continue;
		}
		$items[] = summitpro_lab_extract_product_specs( $p );
	}

	set_transient( 'summitpro_lab_catalog_v1', $items, 15 * MINUTE_IN_SECONDS );
	return $items;
}

/**
 * Xóa cache catalog khi sản phẩm được cập nhật.
 */
function summitpro_lab_flush_catalog_cache() {
	delete_transient( 'summitpro_lab_catalog_v1' );
}
add_action( 'woocommerce_update_product', 'summitpro_lab_flush_catalog_cache' );
add_action( 'woocommerce_new_product', 'summitpro_lab_flush_catalog_cache' );
