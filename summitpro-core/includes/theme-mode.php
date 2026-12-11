<?php
/**
 * Module Chuyển Chế Độ Sáng / Tối / Tự Động Theo Thời Gian Thực.
 *
 * - Mặc định 'auto': Tự động theo đồng hồ thời gian thực của người dùng:
 *   + Từ 06:00 sáng đến trước 18:00 tối -> Chế độ Sáng (light).
 *   + Từ 18:00 tối đến trước 06:00 sáng -> Chế độ Tối (dark).
 * - Có bộ đếm cập nhật thời gian thực mỗi 30 giây khi ở chế độ Tự động.
 * - Người dùng vẫn có thể bấm chọn thủ công 'Sáng' hoặc 'Tối' bất kỳ lúc nào (lưu localStorage).
 *
 * @package SummitPro_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 1. Áp dụng thuộc tính data-summit-theme lên <html> ngay trong <head> (không nháy FOUC).
 */
function summitpro_theme_mode_head_script() {
	?>
	<script>
	(function() {
		try {
			var mode = localStorage.getItem('summitpro_theme_mode') || 'auto';
			var resolved = mode;
			if (mode === 'auto') {
				var hour = (new Date()).getHours();
				resolved = (hour >= 6 && hour < 18) ? 'light' : 'dark';
			}
			document.documentElement.setAttribute('data-summit-mode', mode);
			document.documentElement.setAttribute('data-summit-theme', resolved);
		} catch (e) {
			document.documentElement.setAttribute('data-summit-mode', 'auto');
			document.documentElement.setAttribute('data-summit-theme', 'light');
		}
	})();
	</script>
	<?php
}
add_action( 'wp_head', 'summitpro_theme_mode_head_script', 1 );

/**
 * 2. Hiển thị cụm nút 3 chế độ (Sáng / Tối / Tự động) & cập nhật thời gian thực.
 */
function summitpro_render_theme_switcher() {
	?>
	<div class="summit-theme-switcher" id="summit-theme-switcher" role="group" aria-label="Chế độ hiển thị Sáng, Tối hoặc Tự động theo giờ">
		<button type="button" class="summit-mode-btn" data-theme-choice="light" title="Chế độ Sáng (Alpine Daylight)">
			<span aria-hidden="true">☀️</span><span class="summit-mode-txt">Sáng</span>
		</button>
		<button type="button" class="summit-mode-btn" data-theme-choice="dark" title="Chế độ Tối (Dark Alpine)">
			<span aria-hidden="true">🌙</span><span class="summit-mode-txt">Tối</span>
		</button>
		<button type="button" class="summit-mode-btn" data-theme-choice="auto" title="Tự động theo giờ thực (06:00–18:00 Sáng, 18:00–06:00 Tối)">
			<span aria-hidden="true">🕒</span><span class="summit-mode-txt">Tự động (6h–18h)</span>
		</button>
	</div>

	<script>
	(function() {
		var switcher = document.getElementById('summit-theme-switcher');
		if (!switcher) return;
		var btns = switcher.querySelectorAll('.summit-mode-btn');

		function resolveTheme(mode) {
			if (mode === 'auto') {
				var hour = (new Date()).getHours();
				return (hour >= 6 && hour < 18) ? 'light' : 'dark';
			}
			return (mode === 'light') ? 'light' : 'dark';
		}

		function applyMode(mode, save) {
			var resolved = resolveTheme(mode);
			document.documentElement.setAttribute('data-summit-mode', mode);
			document.documentElement.setAttribute('data-summit-theme', resolved);
			if (save) {
				try { localStorage.setItem('summitpro_theme_mode', mode); } catch (e) {}
			}
			btns.forEach(function(b) {
				var active = b.getAttribute('data-theme-choice') === mode;
				b.classList.toggle('is-active', active);
				b.setAttribute('aria-pressed', active ? 'true' : 'false');
			});
		}

		var initialMode = 'auto';
		try { initialMode = localStorage.getItem('summitpro_theme_mode') || 'auto'; } catch (e) {}
		applyMode(initialMode, false);

		btns.forEach(function(b) {
			b.addEventListener('click', function() {
				applyMode(b.getAttribute('data-theme-choice'), true);
			});
		});

		// Kiểm tra lại đồng hồ mỗi 30 giây để tự chuyển sáng/tối đúng mốc 06:00 và 18:00
		setInterval(function() {
			var cur = document.documentElement.getAttribute('data-summit-mode') || 'auto';
			if (cur === 'auto') {
				applyMode('auto', false);
			}
		}, 30000);
	})();
	</script>
	<?php
}
add_action( 'wp_footer', 'summitpro_render_theme_switcher', 15 );
