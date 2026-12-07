<?php
require_once __DIR__ . '/wp-load.php';

$zone = new WC_Shipping_Zone();
$zone->set_zone_name("Toàn Quốc (Việt Nam)");
$zone->set_zone_order(1);
$zone->add_location("VN", "country");
$zone->save();

// Free shipping
$instance_id1 = $zone->add_shipping_method("free_shipping");
update_option("woocommerce_free_shipping_" . $instance_id1 . "_settings", [
    "title" => "Miễn phí vận chuyển (Đơn từ 1.000.000₫)",
    "requires" => "min_amount",
    "min_amount" => "1000000",
]);

// Flat rate standard
$instance_id2 = $zone->add_shipping_method("flat_rate");
update_option("woocommerce_flat_rate_" . $instance_id2 . "_settings", [
    "title" => "Giao hàng tiêu chuẩn (Toàn quốc 2-3 ngày)",
    "cost" => "35000",
    "tax_status" => "none",
]);

// Flat rate express
$instance_id3 = $zone->add_shipping_method("flat_rate");
update_option("woocommerce_flat_rate_" . $instance_id3 . "_settings", [
    "title" => "Giao hàng hỏa tốc 2H (Nội thành Hà Nội & TP.HCM)",
    "cost" => "60000",
    "tax_status" => "none",
]);

echo "SHIPPING ZONE CONFIGURED SUCCESSFULLY!\n";
