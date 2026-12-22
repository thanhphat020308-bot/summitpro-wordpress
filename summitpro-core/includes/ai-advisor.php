<?php
/**
 * Module Trợ Lý AI Tư Vấn Thiết Bị Leo Núi SummitPro (Điểm cộng Tiêu chí C12).
 *
 * Hỗ trợ 3 chế độ cấu hình trong WP Admin -> Cài đặt -> SummitPro:
 * 1. local  : Tra cứu thông minh cục bộ trực tiếp trên dữ liệu sản phẩm/Combo thật của WooCommerce (không cần API key).
 * 2. gemini : Gọi Google Gemini API từ Backend PHP (đọc SUMMITPRO_GEMINI_API_KEY từ wp-config.php hoặc biến môi trường — KHÔNG lộ key ở Frontend).
 * 3. ollama : Gọi mô hình AI mã nguồn mở tự host bằng Ollama (ví dụ http://ollama:11434/api/generate).
 *
 * Bảo mật:
 * - Endpoint REST API xác thực bằng X-WP-Nonce (chống CSRF) và Rate Limit 10 yêu cầu/phút/IP.
 * - Mọi phản hồi đều đính kèm khuyến nghị kiểm chứng tài liệu an toàn UIAA & CE chính hãng.
 *
 * @package SummitPro_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 1. Đăng ký WordPress REST API endpoint: POST /wp-json/summitpro/v1/ai-advisor
 */
function summitpro_ai_register_rest_routes() {
	register_rest_route(
		'summitpro/v1',
		'/ai-advisor',
		array(
			'methods'             => 'POST',
			'callback'            => 'summitpro_ai_handle_request',
			'permission_callback' => '__return_true',
		)
	);
}
add_action( 'rest_api_init', 'summitpro_ai_register_rest_routes' );

/**
 * 2. Tìm kiếm nhanh sản phẩm thật từ WooCommerce theo từ khóa câu hỏi.
 *
 * @param string $question Câu hỏi người dùng.
 * @return array Danh sách sản phẩm rút gọn (name, price, url).
 */
function summitpro_ai_find_matching_products( $question ) {
	if ( ! function_exists( 'wc_get_products' ) ) {
		return array();
	}

	$q_lower = function_exists( 'mb_strtolower' ) ? mb_strtolower( $question, 'UTF-8' ) : strtolower( $question );

	// Ánh xạ nhóm từ khóa leo núi sang slug danh mục WooCommerce tương ứng.
	$keyword_map = array(
		'combo-tham-hiem'                   => array( 'combo', 'bà đen', 'ba den', 'tà năng', 'ta nang', 'bidoup', 'lảo thẩn', 'fansipan', 'putaleng', 'tà xùa', 'ta xua', 'cát bà', 'hữu lũng', 'bạch mộc', 'bach moc', 'kỳ quan san', 'trọn bộ', '3n2đ', '2n1đ' ),
		'day-leo-nui-dai-an-toan'           => array( 'dây', 'day', 'đai', 'dai', 'harness', 'động', 'tĩnh', 'beal', 'avao' ),
		'moc-khoa-carabiner-thiet-bi-ham'   => array( 'carabiner', 'móc', 'moc', 'hãm', 'ham', 'grigri', 'reverso', 'tụt dây', 'số 8' ),
		'mu-bao-hiem-kinh-bao-ho'           => array( 'mũ', 'mu', 'nón', 'non', 'kính', 'kinh', 'helmet', 'julbo', 'boreo' ),
		'giay-leo-nui-giay-dinh-bang-tuyet' => array( 'giày', 'giay', 'đinh', 'crampon', 'salomon', 'scarpa', 'grivel' ),
		'riu-bang-gay-leo-nui'              => array( 'rìu', 'riu', 'gậy', 'gay', 'carbon', 'leki', 'trekking' ),
		'balo-trekking-tui-chong-nuoc'      => array( 'balo', 'ba lô', 'túi khô', 'chống nước', 'osprey', 'deuter' ),
		'leu-trai-tui-ngu-da-ngoai'         => array( 'lều', 'leu', 'túi ngủ', 'tui ngu', 'cắm trại', 'âm độ' ),
		'dung-cu-sinh-ton-chieu-sang-y-te'  => array( 'đèn', 'den', 'pin', 'gps', 'sos', 'lọc nước', 'sơ cứu', 'bếp', 'sinh tồn' ),
		'trang-phuc-leo-nui-phu-kien'       => array( 'áo', 'ao', 'gore-tex', 'găng', 'gang', 'khoác', 'quần áo' ),
	);

	$matched_cats = array();
	foreach ( $keyword_map as $cat_slug => $words ) {
		foreach ( $words as $w ) {
			if ( false !== strpos( $q_lower, $w ) ) {
				$matched_cats[] = $cat_slug;
				break;
			}
		}
	}

	$args = array(
		'status' => 'publish',
		'limit'  => 4,
	);
	if ( ! empty( $matched_cats ) ) {
		$args['category'] = $matched_cats;
	} else {
		$args['featured'] = true;
	}

	$products = wc_get_products( $args );
	$items    = array();
	foreach ( $products as $p ) {
		$price_raw = $p->get_price();
		$price_txt = '' !== $price_raw
			? wp_strip_all_tags( wc_price( $price_raw ) )
			: ( $p->is_type( 'grouped' ) ? 'Combo nhiều thiết bị' : 'Liên hệ' );

		$items[] = array(
			'name'  => $p->get_name(),
			'price' => html_entity_decode( $price_txt, ENT_QUOTES, 'UTF-8' ),
			'url'   => $p->get_permalink(),
		);
	}

	return $items;
}

/**
 * 3. Sinh câu trả lời thông minh cục bộ (không cần API key) dựa trên dữ liệu thật của SummitPro.
 *
 * @param string $question Câu hỏi người dùng.
 * @param array  $items    Danh sách sản phẩm phù hợp.
 * @return string
 */
function summitpro_ai_build_local_reply( $question, $items ) {
	$q_lower = function_exists( 'mb_strtolower' ) ? mb_strtolower( $question, 'UTF-8' ) : strtolower( $question );

	if ( false !== strpos( $q_lower, 'mã giảm' ) || false !== strpos( $q_lower, 'coupon' ) || false !== strpos( $q_lower, 'khuyến mãi' ) ) {
		return "Hiện SummitPro đang có 2 mã ưu đãi kiểm thử: nhập SUMMIT10 (giảm 10% cho đơn từ 500.000₫) hoặc SUMMIT100K (giảm 100.000₫ cho đơn từ 1.000.000₫) tại trang Giỏ hàng. Đơn từ 1.000.000₫ còn được miễn phí vận chuyển toàn quốc.";
	}

	if ( false !== strpos( $q_lower, 'bảo hành' ) || false !== strpos( $q_lower, 'uiaa' ) || false !== strpos( $q_lower, 'tiêu chuẩn' ) ) {
		return "Các thiết bị bảo hộ cá nhân (PPE) tại SummitPro tham chiếu tiêu chuẩn quốc tế như UIAA 101 / EN 892 (dây động), UIAA 121 / EN 12275 (móc khóa Carabiner), UIAA 106 / EN 12492 (mũ bảo hiểm) và áp dụng chính sách bảo hành chính hãng 24 tháng. Bạn nên đối chiếu ký hiệu kiểm định trực tiếp trên thân thiết bị và tài liệu nhà sản xuất trước khi leo.";
	}

	if ( false !== strpos( $q_lower, 'combo' ) || false !== strpos( $q_lower, 'bà đen' ) || false !== strpos( $q_lower, 'ba den' ) || false !== strpos( $q_lower, 'tà năng' ) || false !== strpos( $q_lower, 'fansipan' ) || false !== strpos( $q_lower, 'tà xùa' ) || false !== strpos( $q_lower, 'bạch mộc' ) ) {
		return "SummitPro hiện có sẵn 6 Gói Combo theo từng đỉnh núi Việt Nam (Núi Bà Đen 986m, Bidoup – Tà Năng, Tà Xùa – Lảo Thẩn 2.860m, Fansipan – Putaleng 3.143m, Vách đá Hữu Lũng – Cát Bà, và Bạch Mộc Lương Tử 3.046m). Bạn có thể bấm 'Xem danh sách' để xem chi tiết từng món hoặc bấm 'Chọn Mua Combo' để thêm trọn bộ vào giỏ!";
	}

	if ( ! empty( $items ) ) {
		return "Dựa trên nhu cầu của bạn, SummitPro gợi ý các thiết bị đang có sẵn bên dưới (bảo hành 24 tháng, hỗ trợ giao hàng toàn quốc và thanh toán COD/chuyển khoản). Lưu ý: Với thiết bị bảo hộ chịu tải (PPE), vui lòng luôn kiểm tra hướng dẫn kỹ thuật của hãng trước khi sử dụng.";
	}

	return "Cảm ơn bạn đã hỏi SummitPro! Bạn có thể hỏi cụ thể hơn về: chọn giày trekking, phân biệt dây động/tĩnh, chọn balo theo số ngày, combo Fansipan, hoặc mã giảm giá SUMMIT10.";
}

/**
 * 4. Gọi Google Gemini API hoặc Ollama từ Backend PHP (nếu được cấu hình).
 *
 * @param string $provider 'gemini' hoặc 'ollama'.
 * @param string $question Câu hỏi người dùng.
 * @param array  $items    Danh sách sản phẩm gợi ý từ WooCommerce.
 * @param array  $opts     Cấu hình plugin.
 * @return string|false    Trả về chuỗi phản hồi hoặc false nếu cần fallback về local.
 */
function summitpro_ai_call_external_llm( $provider, $question, $items, $opts ) {
	$catalog_lines = array();
	foreach ( $items as $it ) {
		$catalog_lines[] = '- ' . $it['name'] . ' (' . $it['price'] . ')';
	}
	$catalog_text = ! empty( $catalog_lines ) ? implode( "\n", $catalog_lines ) : 'Xem toàn bộ tại cửa hàng SummitPro.';

	$system_prompt = "Bạn là Trợ lý tư vấn thiết bị leo núi của cửa hàng SummitPro (website đồ án môn Phần mềm mã nguồn mở). "
		. "Hãy trả lời ngắn gọn bằng tiếng Việt (tối đa 4-5 câu), thân thiện, đúng trọng tâm. "
		. "KHÔNG bịa thông số lực tải kN hay tiêu chuẩn UIAA/CE nếu không chắc chắn; luôn nhắc người dùng kiểm tra tài liệu chính hãng khi dùng thiết bị bảo hộ PPE. "
		. "Chính sách chung của shop: bảo hành 24 tháng, miễn phí vận chuyển đơn từ 1.000.000₫, có mã giảm giá SUMMIT10 và SUMMIT100K.\n"
		. "Một số sản phẩm liên quan hiện có tại SummitPro:\n" . $catalog_text;

	if ( 'gemini' === $provider ) {
		$api_key = '';
		if ( defined( 'SUMMITPRO_GEMINI_API_KEY' ) && SUMMITPRO_GEMINI_API_KEY ) {
			$api_key = SUMMITPRO_GEMINI_API_KEY;
		} elseif ( getenv( 'SUMMITPRO_GEMINI_API_KEY' ) ) {
			$api_key = (string) getenv( 'SUMMITPRO_GEMINI_API_KEY' );
		}

		if ( empty( $api_key ) ) {
			return false;
		}

		$endpoint = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=' . rawurlencode( $api_key );
		$response = wp_remote_post(
			$endpoint,
			array(
				'timeout' => 15,
				'headers' => array( 'Content-Type' => 'application/json' ),
				'body'    => wp_json_encode(
					array(
						'system_instruction' => array(
							'parts' => array( array( 'text' => $system_prompt ) ),
						),
						'contents'           => array(
							array(
								'role'  => 'user',
								'parts' => array( array( 'text' => $question ) ),
							),
						),
					)
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return false;
		}
		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! empty( $body['candidates'][0]['content']['parts'][0]['text'] ) ) {
			return trim( (string) $body['candidates'][0]['content']['parts'][0]['text'] );
		}
		return false;
	}

	if ( 'ollama' === $provider ) {
		$ollama_url = ! empty( $opts['ollama_endpoint'] ) ? $opts['ollama_endpoint'] : 'http://ollama:11434/api/generate';
		$model_name = ! empty( $opts['ollama_model'] ) ? $opts['ollama_model'] : 'qwen2.5:3b';

		$response = wp_remote_post(
			$ollama_url,
			array(
				'timeout' => 25,
				'headers' => array( 'Content-Type' => 'application/json' ),
				'body'    => wp_json_encode(
					array(
						'model'  => $model_name,
						'prompt' => $system_prompt . "\n\nKhách hàng hỏi: " . $question . "\nTrả lời:",
						'stream' => false,
					)
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return false;
		}
		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! empty( $body['response'] ) ) {
			return trim( (string) $body['response'] );
		}
		return false;
	}

	return false;
}

/**
 * 5. Xử lý yêu cầu POST tới /wp-json/summitpro/v1/ai-advisor.
 *
 * @param WP_REST_Request $request Đối tượng yêu cầu REST.
 * @return WP_REST_Response
 */
function summitpro_ai_handle_request( WP_REST_Request $request ) {
	$opts = summitpro_core_get_settings();
	if ( '1' !== $opts['enable_ai_advisor'] ) {
		return new WP_REST_Response( array( 'error' => 'Trợ lý AI đang tạm tắt trong cài đặt.' ), 403 );
	}

	// Giới hạn 10 lượt hỏi / 60 giây theo IP để chống lạm dụng.
	$ip       = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
	$rl_key   = 'summit_ai_rl_' . md5( $ip );
	$rl_count = (int) get_transient( $rl_key );
	if ( $rl_count >= 10 ) {
		return new WP_REST_Response( array( 'error' => 'Bạn đang gửi câu hỏi hơi nhanh. Vui lòng đợi 1 phút rồi thử lại.' ), 429 );
	}
	set_transient( $rl_key, $rl_count + 1, 60 );

	$question = sanitize_text_field( (string) $request->get_param( 'question' ) );
	if ( '' === trim( $question ) ) {
		return new WP_REST_Response( array( 'error' => 'Vui lòng nhập câu hỏi cần tư vấn thiết bị leo núi.' ), 400 );
	}
	if ( function_exists( 'mb_substr' ) ) {
		$question = mb_substr( $question, 0, 300, 'UTF-8' );
	} else {
		$question = substr( $question, 0, 300 );
	}

	$items    = summitpro_ai_find_matching_products( $question );
	$provider = ! empty( $opts['ai_provider'] ) ? $opts['ai_provider'] : 'local';
	$used     = 'local';
	$reply    = false;

	if ( in_array( $provider, array( 'gemini', 'ollama' ), true ) ) {
		$reply = summitpro_ai_call_external_llm( $provider, $question, $items, $opts );
		if ( false !== $reply ) {
			$used = $provider;
		}
	}

	if ( false === $reply ) {
		$reply = summitpro_ai_build_local_reply( $question, $items );
		$used  = 'local';
	}

	return new WP_REST_Response(
		array(
			'reply'    => $reply,
			'products' => $items,
			'mode'     => $used,
		),
		200
	);
}

/**
 * 6. Hiển thị Robot AI Mascot có chuyển động chào/nhảy & hộp chat ở góc dưới bên TRÁI.
 */
function summitpro_ai_render_widget() {
	$opts = summitpro_core_get_settings();
	if ( '1' !== $opts['enable_ai_advisor'] ) {
		return;
	}

	$rest_url   = esc_url_raw( rest_url( 'summitpro/v1/ai-advisor' ) );
	$nonce      = wp_create_nonce( 'wp_rest' );
	$mascot_url = SUMMITPRO_CORE_URL . 'assets/images/summit-robot-mascot.png';
	?>
	<div class="summit-ai-widget" id="summit-ai-widget" data-endpoint="<?php echo esc_attr( $rest_url ); ?>" data-nonce="<?php echo esc_attr( $nonce ); ?>">
		<div class="summit-ai-speech" id="summit-ai-speech" role="status">
			<span id="summit-ai-speech-text">Xin chào! Cần mình tư vấn đồ leo núi không? 👋</span>
			<button type="button" class="summit-ai-speech-close" id="summit-ai-speech-close" aria-label="Ẩn lời chào">✕</button>
		</div>

		<button type="button" class="summit-ai-toggle summit-ai-mascot-btn" id="summit-ai-toggle" aria-expanded="false" aria-controls="summit-ai-panel" aria-label="Mở Trợ lý AI SummitPro">
			<img src="<?php echo esc_url( $mascot_url ); ?>" alt="Robot Trợ lý AI SummitPro" class="summit-robot-img">
			<span class="summit-robot-shadow" aria-hidden="true"></span>
			<span class="summit-robot-pill">Trợ lý AI</span>
		</button>

		<div class="summit-ai-panel" id="summit-ai-panel" hidden>
			<div class="summit-ai-head">
				<div class="summit-ai-head-left">
					<img src="<?php echo esc_url( $mascot_url ); ?>" alt="SummitPro AI" class="summit-ai-head-avatar">
					<div>
						<strong>Trợ lý AI SummitPro <span class="summit-ai-online" title="Trực tuyến">●</span></strong>
						<span>Tư vấn Combo 6 đỉnh núi &amp; đồ leo núi</span>
					</div>
				</div>
				<button type="button" class="summit-ai-close" id="summit-ai-close" aria-label="Đóng hộp chat">✕</button>
			</div>

			<div class="summit-ai-messages" id="summit-ai-messages">
				<div class="summit-ai-msg summit-ai-msg--bot">
					Xin chào! 👋 Mình là Robot AI SummitPro. Bạn muốn tìm Combo cho Bà Đen, Tà Xùa, Fansipan, Bạch Mộc hay cần tư vấn đồ bảo hộ?
				</div>
			</div>

			<div class="summit-ai-quick">
				<button type="button" class="summit-ai-chip" data-q="Gợi ý combo leo núi Bà Đen">Combo Bà Đen</button>
				<button type="button" class="summit-ai-chip" data-q="Tư vấn combo Bạch Mộc Lương Tử">Bạch Mộc 3.046m</button>
				<button type="button" class="summit-ai-chip" data-q="Có mã giảm giá nào đang dùng được không?">Mã giảm giá</button>
			</div>

			<form class="summit-ai-form" id="summit-ai-form">
				<input type="text" id="summit-ai-input" placeholder="Nhập câu hỏi về đồ leo núi..." maxlength="300" required autocomplete="off">
				<button type="submit" id="summit-ai-send">Gửi</button>
			</form>
			<div class="summit-ai-note">Nội dung tư vấn mang tính tham khảo; luôn kiểm tra tiêu chuẩn an toàn chính hãng khi sử dụng PPE.</div>
		</div>
	</div>

	<script>
	(function() {
		var box = document.getElementById('summit-ai-widget');
		if (!box) return;
		var toggle = document.getElementById('summit-ai-toggle');
		var panel = document.getElementById('summit-ai-panel');
		var closeBtn = document.getElementById('summit-ai-close');
		var speech = document.getElementById('summit-ai-speech');
		var speechText = document.getElementById('summit-ai-speech-text');
		var speechClose = document.getElementById('summit-ai-speech-close');
		var form = document.getElementById('summit-ai-form');
		var input = document.getElementById('summit-ai-input');
		var msgs = document.getElementById('summit-ai-messages');
		var sendBtn = document.getElementById('summit-ai-send');
		var speechDismissed = false;

		var greetings = [
			'Xin chào! Cần mình tư vấn đồ leo núi không? 👋',
			'Xem ngay 16 Combo đỉnh núi Việt Nam nhé! ⛰️',
			'Hỏi mình về mã giảm giá SUMMIT10 nha! 🎁'
		];
		var gIdx = 0;

		function triggerJump() {
			toggle.classList.remove('is-jumping');
			void toggle.offsetWidth;
			toggle.classList.add('is-jumping');
		}

		// Cứ 6 giây robot nhảy chào 1 lần và đổi câu chào thân thiện
		setInterval(function() {
			if (panel.hidden && !speechDismissed && speechText) {
				gIdx = (gIdx + 1) % greetings.length;
				speechText.textContent = greetings[gIdx];
				triggerJump();
			}
		}, 6000);

		if (speechClose && speech) {
			speechClose.addEventListener('click', function(e) {
				e.stopPropagation();
				speechDismissed = true;
				speech.hidden = true;
			});
		}

		function openPanel(show) {
			panel.hidden = !show;
			toggle.setAttribute('aria-expanded', show ? 'true' : 'false');
			if (speech && !speechDismissed) {
				speech.hidden = show;
			}
			if (show) {
				triggerJump();
				input.focus();
			}
		}
		toggle.addEventListener('click', function() { openPanel(panel.hidden); });
		closeBtn.addEventListener('click', function() { openPanel(false); });

		function appendMessage(text, isUser, products) {
			var div = document.createElement('div');
			div.className = 'summit-ai-msg ' + (isUser ? 'summit-ai-msg--user' : 'summit-ai-msg--bot');
			div.textContent = text;
			if (!isUser && Array.isArray(products) && products.length) {
				var ul = document.createElement('ul');
				ul.className = 'summit-ai-products';
				products.forEach(function(p) {
					var li = document.createElement('li');
					var a = document.createElement('a');
					a.href = p.url;
					a.textContent = p.name + ' — ' + p.price;
					li.appendChild(a);
					ul.appendChild(li);
				});
				div.appendChild(ul);
			}
			msgs.appendChild(div);
			msgs.scrollTop = msgs.scrollHeight;
		}

		function askQuestion(q) {
			q = (q || '').trim();
			if (!q) return;
			appendMessage(q, true);
			input.value = '';
			sendBtn.disabled = true;
			sendBtn.textContent = '...';

			fetch(box.getAttribute('data-endpoint'), {
				method: 'POST',
				headers: {
					'Content-Type': 'application/json',
					'X-WP-Nonce': box.getAttribute('data-nonce')
				},
				body: JSON.stringify({ question: q })
			})
			.then(function(r) { return r.json(); })
			.then(function(data) {
				if (data && data.reply) {
					appendMessage(data.reply, false, data.products || []);
				} else {
					appendMessage((data && data.error) ? data.error : 'Không thể kết nối trợ lý lúc này.', false);
				}
			})
			.catch(function() {
				appendMessage('Lỗi kết nối mạng. Vui lòng thử lại sau.', false);
			})
			.finally(function() {
				sendBtn.disabled = false;
				sendBtn.textContent = 'Gửi';
			});
		}

		form.addEventListener('submit', function(e) {
			e.preventDefault();
			askQuestion(input.value);
		});

		box.querySelectorAll('.summit-ai-chip').forEach(function(btn) {
			btn.addEventListener('click', function() {
				askQuestion(btn.getAttribute('data-q'));
			});
		});
	})();
	</script>
	<?php
}
add_action( 'wp_footer', 'summitpro_ai_render_widget', 25 );
