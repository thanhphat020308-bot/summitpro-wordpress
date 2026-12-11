<?php
/**
 * Module Xem Vật Phẩm 3D & Sự Kiện GA4 + Thêm Combo Vào Giỏ (Tiêu chí 4 & 5).
 *
 * Tính năng:
 * - Chỉ nạp thư viện @google/model-viewer và file .glb khi người dùng bấm nút "Xem 3D"
 *   (Lazy-load tối ưu PageSpeed Mobile).
 * - Hỗ trợ xoay 360 độ, thu phóng, đặt lại góc nhìn và bấm các điểm chú thích (hotspot).
 * - Nút "Xem 3D" tự động hiển thị trên từng thiết bị trong Combo và trên trang chi tiết sản phẩm.
 * - Hỗ trợ thêm toàn bộ sản phẩm trong Combo vào giỏ hàng WooCommerce qua AJAX 1 chạm.
 * - Gửi sự kiện tương tác sang Google Analytics 4 (G-92LPG0J3CF).
 *
 * @package SummitPro_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 1. Ánh xạ sản phẩm sang file mô hình 3D (.glb) và các điểm chú thích (hotspots).
 *    Có thể ghi đè từng sản phẩm bằng custom field `_summitpro_3d_model_url`.
 *
 * @param int $product_id ID sản phẩm WooCommerce.
 * @return array|null
 */
function summitpro_get_product_3d_data( $product_id ) {
	$product_id  = (int) $product_id;
	$models_url  = SUMMITPRO_CORE_URL . 'assets/models/';
	$models_dir  = SUMMITPRO_CORE_DIR . 'assets/models/';
	$custom_url  = get_post_meta( $product_id, '_summitpro_3d_model_url', true );
	$title       = get_the_title( $product_id );
	$title_lower = function_exists( 'mb_strtolower' ) ? mb_strtolower( $title, 'UTF-8' ) : strtolower( $title );

	$presets = array(
		'carabiner' => array(
			'file'     => 'carabiner.glb',
			'hotspots' => array(
				array( 'pos' => '0.21 0.05 0.06', 'norm' => '0 0 1', 'label' => 'Khóa vít an toàn chống tự mở' ),
				array( 'pos' => '-0.35 0.0 0.05', 'norm' => '-1 0 0', 'label' => 'Thân hợp kim chịu tải 24kN (tham chiếu)' ),
				array( 'pos' => '0.0 0.30 0.05', 'norm' => '0 1 0', 'label' => 'Mũi Keylock chống vướng dây' ),
			),
		),
		'helmet' => array(
			'file'     => 'helmet.glb',
			'hotspots' => array(
				array( 'pos' => '0.0 0.34 0.0', 'norm' => '0 1 0', 'label' => 'Vỏ cứng bảo vệ chống đá rơi từ trên' ),
				array( 'pos' => '0.0 0.14 0.45', 'norm' => '0 0 1', 'label' => 'Kẹp gắn đèn pin đội đầu' ),
				array( 'pos' => '0.38 -0.02 0.0', 'norm' => '1 0 0', 'label' => 'Viền gia cố hấp thụ xung lực' ),
			),
		),
		'pole' => array(
			'file'     => 'trekking-pole.glb',
			'hotspots' => array(
				array( 'pos' => '0.0 0.56 0.05', 'norm' => '0 0 1', 'label' => 'Tay cầm Cork thấm mồ hôi, chống trượt' ),
				array( 'pos' => '0.0 0.05 0.04', 'norm' => '0 0 1', 'label' => 'Thân hợp kim / Carbon nhẹ giảm chấn' ),
				array( 'pos' => '0.0 -0.45 0.05', 'norm' => '0 0 1', 'label' => 'Đầu mũi bám đá & đĩa chắn bùn' ),
			),
		),
		'backpack' => array(
			'file'     => 'backpack.glb',
			'hotspots' => array(
				array( 'pos' => '0.0 0.38 0.17', 'norm' => '0 0 1', 'label' => 'Nắp trên đựng vật dụng lấy nhanh' ),
				array( 'pos' => '0.0 -0.05 0.21', 'norm' => '0 0 1', 'label' => 'Ngăn chính dung tích lớn chống ẩm' ),
				array( 'pos' => '0.26 -0.26 0.16', 'norm' => '1 0 0', 'label' => 'Đai hông trợ lực phân tán tải trọng' ),
			),
		),
		'boot' => array(
			'file'     => 'climbing-boot.glb',
			'hotspots' => array(
				array( 'pos' => '0.0 -0.22 0.25', 'norm' => '0 -1 0', 'label' => 'Đế rãnh sâu bám đá & đất dốc' ),
				array( 'pos' => '0.0 -0.08 0.18', 'norm' => '0 0 1', 'label' => 'Thân giày thoáng khí & chống thấm' ),
				array( 'pos' => '0.0 0.12 -0.05', 'norm' => '0 1 0', 'label' => 'Cổ cao ôm bảo vệ khớp cổ chân' ),
			),
		),
	);

	$matched_key = null;
	if ( false !== strpos( $title_lower, 'carabiner' ) || false !== strpos( $title_lower, 'móc khóa' ) || false !== strpos( $title_lower, 'grigri' ) || false !== strpos( $title_lower, 'reverso' ) || false !== strpos( $title_lower, 'bát số 8' ) ) {
		$matched_key = 'carabiner';
	} elseif ( false !== strpos( $title_lower, 'mũ bảo hiểm' ) || false !== strpos( $title_lower, 'helmet' ) ) {
		$matched_key = 'helmet';
	} elseif ( false !== strpos( $title_lower, 'gậy' ) || false !== strpos( $title_lower, 'rìu' ) ) {
		$matched_key = 'pole';
	} elseif ( false !== strpos( $title_lower, 'balo' ) || false !== strpos( $title_lower, 'túi khô' ) ) {
		$matched_key = 'backpack';
	} elseif ( false !== strpos( $title_lower, 'giày' ) ) {
		$matched_key = 'boot';
	}

	if ( ! empty( $custom_url ) ) {
		return array(
			'url'      => esc_url_raw( $custom_url ),
			'title'    => $title,
			'hotspots' => $matched_key ? $presets[ $matched_key ]['hotspots'] : $presets['carabiner']['hotspots'],
		);
	}

	if ( $matched_key && file_exists( $models_dir . $presets[ $matched_key ]['file'] ) ) {
		return array(
			'url'      => $models_url . $presets[ $matched_key ]['file'],
			'title'    => $title,
			'hotspots' => $presets[ $matched_key ]['hotspots'],
		);
	}

	return null;
}

/**
 * 2. Hiển thị nút "Xem 3D" trên trang chi tiết sản phẩm WooCommerce (nếu sản phẩm có mô hình 3D).
 */
function summitpro_render_single_product_3d_button() {
	global $product;
	if ( ! $product || $product->is_type( 'grouped' ) ) {
		return;
	}

	$model = summitpro_get_product_3d_data( $product->get_id() );
	if ( ! $model ) {
		return;
	}
	?>
	<div class="summit-single-3d-wrap">
		<button
			type="button"
			class="summit-btn-3d summit-btn-3d--single"
			data-3d-url="<?php echo esc_url( $model['url'] ); ?>"
			data-3d-title="<?php echo esc_attr( $model['title'] ); ?>"
			data-3d-id="<?php echo esc_attr( $product->get_id() ); ?>"
			data-3d-hotspots="<?php echo esc_attr( wp_json_encode( $model['hotspots'] ) ); ?>"
		>
			<span aria-hidden="true">🧊</span> Xem Vật Phẩm 3D (Xoay 360°)
		</button>
	</div>
	<?php
}
add_action( 'woocommerce_single_product_summary', 'summitpro_render_single_product_3d_button', 27 );

/**
 * 3. Thêm trường nhập đường dẫn file .glb tùy chỉnh trong WP Admin (Tab Chung của Sản phẩm).
 */
function summitpro_add_3d_model_admin_field() {
	woocommerce_wp_text_input(
		array(
			'id'          => '_summitpro_3d_model_url',
			'label'       => 'Đường dẫn mô hình 3D (.glb)',
			'placeholder' => 'https://thanhphat020308.id.vn/wp-content/uploads/models/ten-san-pham.glb',
			'desc_tip'    => true,
			'description' => 'Tải file .glb lên Media Library hoặc thư mục uploads/models và dán URL vào đây. Nếu để trống, hệ thống dùng mô hình mặc định theo loại thiết bị.',
		)
	);
}
add_action( 'woocommerce_product_options_general_product_data', 'summitpro_add_3d_model_admin_field' );

function summitpro_save_3d_model_admin_field( $post_id ) {
	if ( isset( $_POST['_summitpro_3d_model_url'] ) ) {
		$val = esc_url_raw( trim( wp_unslash( $_POST['_summitpro_3d_model_url'] ) ) );
		update_post_meta( $post_id, '_summitpro_3d_model_url', $val );
	}
}
add_action( 'woocommerce_process_product_meta', 'summitpro_save_3d_model_admin_field' );

/**
 * 4. Xử lý AJAX 1 chạm: Thêm toàn bộ sản phẩm trong Combo vào giỏ hàng WooCommerce.
 */
function summitpro_ajax_add_combo_to_cart() {
	check_ajax_referer( 'summitpro_combo_nonce', 'nonce' );

	if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
		wp_send_json_error( array( 'message' => 'Giỏ hàng WooCommerce chưa sẵn sàng.' ), 500 );
	}

	$combo_id = isset( $_POST['combo_id'] ) ? absint( $_POST['combo_id'] ) : 0;
	$combo    = $combo_id ? wc_get_product( $combo_id ) : null;
	$added    = 0;

	if ( $combo && $combo->is_type( 'grouped' ) ) {
		foreach ( $combo->get_children() as $child_id ) {
			$child = wc_get_product( $child_id );
			if ( $child && $child->is_purchasable() && $child->is_in_stock() ) {
				if ( WC()->cart->add_to_cart( $child_id, 1 ) ) {
					$added++;
				}
			}
		}
	}

	if ( $added > 0 ) {
		wp_send_json_success(
			array(
				'added'    => $added,
				'cart_url' => wc_get_cart_url(),
				'message'  => sprintf( 'Đã thêm %d thiết bị trong Combo vào giỏ hàng!', $added ),
			)
		);
	}

	wp_send_json_error( array( 'message' => 'Không thể thêm sản phẩm Combo vào giỏ. Vui lòng mở trang Combo để chọn thủ công.' ), 400 );
}
add_action( 'wp_ajax_summitpro_add_combo', 'summitpro_ajax_add_combo_to_cart' );
add_action( 'wp_ajax_nopriv_summitpro_add_combo', 'summitpro_ajax_add_combo_to_cart' );

/**
 * 5. Khung Modal Xem 3D + Script Lazy-Load Model-Viewer & Gửi sự kiện GA4 (G-92LPG0J3CF).
 */
function summitpro_render_3d_modal_and_scripts() {
	$ajax_url    = admin_url( 'admin-ajax.php' );
	$combo_nonce = wp_create_nonce( 'summitpro_combo_nonce' );
	?>
	<div class="summit-3d-modal" id="summit-3d-modal" hidden role="dialog" aria-modal="true" aria-labelledby="summit-3d-modal-title">
		<div class="summit-3d-backdrop" data-close-3d="1"></div>
		<div class="summit-3d-dialog">
			<div class="summit-3d-header">
				<div>
					<span class="summit-3d-badge">XEM VẬT PHẨM 3D • 360°</span>
					<h3 id="summit-3d-modal-title">Mô hình thiết bị leo núi</h3>
				</div>
				<button type="button" class="summit-3d-close" data-close-3d="1" aria-label="Đóng khung 3D">✕</button>
			</div>

			<div class="summit-3d-stage" id="summit-3d-stage">
				<div class="summit-3d-loading" id="summit-3d-loading">Đang tải mô hình 3D...</div>
			</div>

			<div class="summit-3d-hotspot-info" id="summit-3d-hotspot-info">
				Kéo chuột hoặc chạm để xoay 360°, cuộn/chụm ngón để thu phóng. Bấm các chấm cam để xem chú thích kỹ thuật.
			</div>

			<div class="summit-3d-footer">
				<button type="button" class="summit-3d-reset" id="summit-3d-reset">↺ Đặt lại góc nhìn</button>
				<button type="button" class="summit-3d-done" data-close-3d="1">Đóng</button>
			</div>
		</div>
	</div>

	<script>
	(function() {
		var mvLoaded = false;
		var mvLoading = false;
		var pendingModel = null;
		var modal = document.getElementById('summit-3d-modal');
		var stage = document.getElementById('summit-3d-stage');
		var titleEl = document.getElementById('summit-3d-modal-title');
		var infoEl = document.getElementById('summit-3d-hotspot-info');
		var resetBtn = document.getElementById('summit-3d-reset');

		function sendGA4(eventName, params) {
			if (typeof window.gtag === 'function') {
				window.gtag('event', eventName, params || {});
			}
		}

		function loadModelViewerScript(cb) {
			if (mvLoaded) { cb(); return; }
			if (mvLoading) { pendingModel = cb; return; }
			mvLoading = true;
			var s = document.createElement('script');
			s.type = 'module';
			s.src = 'https://ajax.googleapis.com/ajax/libs/model-viewer/3.5.0/model-viewer.min.js';
			s.onload = function() {
				mvLoaded = true;
				mvLoading = false;
				cb();
				if (pendingModel) { var fn = pendingModel; pendingModel = null; fn(); }
			};
			s.onerror = function() {
				mvLoading = false;
				stage.innerHTML = '<div class="summit-3d-loading">Không tải được trình xem 3D. Vui lòng kiểm tra kết nối mạng.</div>';
			};
			document.head.appendChild(s);
		}

		function renderViewer(url, title, hotspots) {
			stage.innerHTML = '';
			var mv = document.createElement('model-viewer');
			mv.setAttribute('src', url);
			mv.setAttribute('alt', title || 'Thiết bị leo núi 3D');
			mv.setAttribute('camera-controls', '');
			mv.setAttribute('touch-action', 'pan-y');
			mv.setAttribute('auto-rotate', '');
			mv.setAttribute('shadow-intensity', '1');
			mv.setAttribute('exposure', '1.05');
			mv.setAttribute('camera-orbit', '35deg 70deg 105%');
			mv.style.width = '100%';
			mv.style.height = '100%';

			if (Array.isArray(hotspots)) {
				hotspots.forEach(function(hs, idx) {
					var btn = document.createElement('button');
					btn.type = 'button';
					btn.className = 'summit-3d-hotspot';
					btn.setAttribute('slot', 'hotspot-' + (idx + 1));
					btn.setAttribute('data-position', hs.pos);
					btn.setAttribute('data-normal', hs.norm);
					btn.setAttribute('aria-label', hs.label);
					btn.textContent = String(idx + 1);
					btn.addEventListener('click', function() {
						infoEl.textContent = 'Điểm ' + (idx + 1) + ': ' + hs.label;
					});
					mv.appendChild(btn);
				});
			}

			stage.appendChild(mv);
			resetBtn.onclick = function() {
				mv.cameraOrbit = '35deg 70deg 105%';
				mv.fieldOfView = 'auto';
				infoEl.textContent = 'Đã đặt lại góc nhìn chuẩn. Kéo để xoay 360° hoặc bấm các điểm chú thích.';
			};
		}

		function open3DModal(btn) {
			var url = btn.getAttribute('data-3d-url');
			var title = btn.getAttribute('data-3d-title') || 'Thiết bị SummitPro';
			var pid = btn.getAttribute('data-3d-id') || '';
			var hotspots = [];
			try { hotspots = JSON.parse(btn.getAttribute('data-3d-hotspots') || '[]'); } catch (e) {}

			titleEl.textContent = title;
			infoEl.textContent = 'Kéo chuột hoặc chạm để xoay 360°, cuộn/chụm ngón để thu phóng. Bấm các chấm cam để xem chú thích.';
			stage.innerHTML = '<div class="summit-3d-loading">Đang khởi tạo mô hình 3D...</div>';
			modal.hidden = false;
			document.body.style.overflow = 'hidden';

			sendGA4('summit_view_3d', { item_id: pid, item_name: title, model_url: url });
			loadModelViewerScript(function() { renderViewer(url, title, hotspots); });
		}

		function close3DModal() {
			if (!modal) return;
			modal.hidden = true;
			stage.innerHTML = '';
			document.body.style.overflow = '';
		}

		document.addEventListener('click', function(e) {
			var btn3d = e.target.closest('.summit-btn-3d');
			if (btn3d) {
				e.preventDefault();
				open3DModal(btn3d);
				return;
			}
			if (e.target.closest('[data-close-3d="1"]')) {
				close3DModal();
				return;
			}
			var comboBtn = e.target.closest('.summit-combo-buy-btn');
			if (comboBtn) {
				var comboId = comboBtn.getAttribute('data-combo-id');
				var comboSlug = comboBtn.getAttribute('data-combo-slug') || '';
				var comboName = comboBtn.getAttribute('data-combo-name') || '';
				var comboVal = parseFloat(comboBtn.getAttribute('data-combo-value') || '0') || 0;
				sendGA4('summit_add_combo_cart', { combo_slug: comboSlug, combo_name: comboName, value: comboVal, currency: 'VND' });

				if (comboId) {
					e.preventDefault();
					var origText = comboBtn.textContent;
					comboBtn.textContent = 'Đang thêm...';
					comboBtn.style.pointerEvents = 'none';

					var body = new URLSearchParams();
					body.append('action', 'summitpro_add_combo');
					body.append('nonce', '<?php echo esc_js( $combo_nonce ); ?>');
					body.append('combo_id', comboId);

					fetch('<?php echo esc_url( $ajax_url ); ?>', {
						method: 'POST',
						credentials: 'same-origin',
						headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
						body: body.toString()
					})
					.then(function(r) { return r.json(); })
					.then(function(res) {
						if (res && res.success && res.data && res.data.cart_url) {
							window.location.href = res.data.cart_url;
						} else {
							window.location.href = comboBtn.getAttribute('href');
						}
					})
					.catch(function() {
						comboBtn.textContent = origText;
						comboBtn.style.pointerEvents = '';
						window.location.href = comboBtn.getAttribute('href');
					});
				}
			}
		});

		document.addEventListener('keydown', function(e) {
			if (e.key === 'Escape' && modal && !modal.hidden) close3DModal();
		});

		document.querySelectorAll('.summit-combo-drawer').forEach(function(det) {
			det.addEventListener('toggle', function() {
				if (det.open) {
					sendGA4('summit_combo_expand', {
						combo_name: det.getAttribute('data-combo-name') || 'Combo SummitPro'
					});
				}
			});
		});
	})();
	</script>
	<?php
}
add_action( 'wp_footer', 'summitpro_render_3d_modal_and_scripts', 30 );
