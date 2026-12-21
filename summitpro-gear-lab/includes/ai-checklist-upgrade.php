<?php
/**
 * Tính năng 4: Nâng cấp Trợ lý AI — xuất Checklist đóng gói kèm SKU/trọng lượng/chuẩn an toàn.
 * Giữ nguyên 100% widget & luồng SUMMIT10 hiện có trong summitpro-core.
 *
 * @package SummitPro_Gear_Lab
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * REST API: POST /wp-json/summitpro-lab/v1/packing-checklist
 */
function summitpro_lab_register_ai_checklist_route() {
	register_rest_route(
		'summitpro-lab/v1',
		'/packing-checklist',
		array(
			'methods'             => 'POST',
			'callback'            => function( WP_REST_Request $req ) {
				$route   = sanitize_key( (string) $req->get_param( 'route' ) ?: 'fansipan' );
				$weather = sanitize_key( (string) $req->get_param( 'weather' ) ?: 'cold_rain' );
				$loadout = summitpro_lab_compute_loadout( $route, $weather, 'beginner' );

				$lines = array();
				$lines[] = '=== CHECKLIST ĐÓNG GÓI SUMMITPRO ===';
				$lines[] = 'Cung đường: ' . $loadout['route_label'];
				$lines[] = 'Tổng tải trọng ước tính: ' . $loadout['total_kg'] . ' kg';
				$lines[] = '';
				foreach ( $loadout['items'] as $idx => $it ) {
					$lines[] = sprintf(
						'%d. [ ] %s (SKU: %s | ~%dg | %s)',
						$idx + 1,
						$it['name'],
						$it['sku'],
						$it['weight_g'],
						$it['safety_std']
					);
				}

				return new WP_REST_Response(
					array(
						'route'     => $loadout['route_label'],
						'total_kg'  => $loadout['total_kg'],
						'checklist' => implode( "\n", $lines ),
						'items'     => $loadout['items'],
						'warnings'  => $loadout['warnings'],
					),
					200
				);
			},
			'permission_callback' => '__return_true',
		)
	);
}
add_action( 'rest_api_init', 'summitpro_lab_register_ai_checklist_route' );

/**
 * Gắn thêm nút "Checklist đóng gói" một cách an toàn vào hộp chat AI hiện có (chỉ chạy JS nhỏ khi widget tồn tại).
 */
function summitpro_lab_inject_ai_checklist_chip() {
	$endpoint = esc_url_raw( rest_url( 'summitpro-lab/v1/packing-checklist' ) );
	?>
	<script>
	(function() {
		document.addEventListener('DOMContentLoaded', function() {
			try {
				var widget = document.getElementById('summit-ai-widget');
				if (!widget) return;
				var quick = widget.querySelector('.summit-ai-quick');
				var msgs = widget.querySelector('#summit-ai-messages');
				if (!quick || !msgs || quick.querySelector('.sp-lab-ai-checklist-btn')) return;

				var btn = document.createElement('button');
				btn.type = 'button';
				btn.className = 'summit-ai-chip sp-lab-ai-checklist-btn';
				btn.textContent = '📋 Checklist đóng gói';
				quick.appendChild(btn);

				btn.addEventListener('click', function() {
					var userDiv = document.createElement('div');
					userDiv.className = 'summit-ai-msg summit-ai-msg--user';
					userDiv.textContent = 'Xuất Checklist đóng gói leo núi chuẩn UIAA/CE';
					msgs.appendChild(userDiv);
					msgs.scrollTop = msgs.scrollHeight;

					fetch('<?php echo esc_url( $endpoint ); ?>', {
						method: 'POST',
						headers: { 'Content-Type': 'application/json' },
						body: JSON.stringify({ route: 'fansipan', weather: 'cold_rain' })
					})
					.then(function(r) { return r.json(); })
					.then(function(data) {
						var botDiv = document.createElement('div');
						botDiv.className = 'summit-ai-msg summit-ai-msg--bot';
						var pre = document.createElement('pre');
						pre.style.cssText = 'white-space:pre-wrap;font-size:11.5px;margin:0 0 8px 0;font-family:inherit;';
						pre.textContent = (data && data.checklist) ? data.checklist : 'Checklist cơ bản: Giày, Balo, Áo Gore-Tex, Đèn pin, Sơ cứu.';
						botDiv.appendChild(pre);

						var copyBtn = document.createElement('button');
						copyBtn.type = 'button';
						copyBtn.className = 'summit-ai-chip';
						copyBtn.textContent = '📄 Copy Checklist';
						copyBtn.addEventListener('click', function() {
							if (navigator.clipboard && pre.textContent) {
								navigator.clipboard.writeText(pre.textContent);
								copyBtn.textContent = '✓ Đã copy!';
							}
						});
						botDiv.appendChild(copyBtn);
						msgs.appendChild(botDiv);
						msgs.scrollTop = msgs.scrollHeight;
					})
					.catch(function() {
						var errDiv = document.createElement('div');
						errDiv.className = 'summit-ai-msg summit-ai-msg--bot';
						errDiv.textContent = 'Checklist dự phòng: Giày leo núi, Balo, Áo 3 lớp, Đèn pin đội đầu, Bộ sơ cứu.';
						msgs.appendChild(errDiv);
					});
				});
			} catch (e) {}
		});
	})();
	</script>
	<?php
}
add_action( 'wp_footer', 'summitpro_lab_inject_ai_checklist_chip', 35 );
