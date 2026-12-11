<?php
/**
 * Module Chuyển Chế Độ Sáng / Tối / Tự Động (Alpine Daylight & Dark Alpine).
 *
 * - Lưu lựa chọn vào localStorage ('summitpro_theme_mode': 'dark' | 'light' | 'auto').
 * - Mặc định 'dark' (giữ nguyên giao diện Dark Alpine hiện tại).
 * - Khi chọn 'auto', tự động theo chế độ sáng/tối của hệ điều hành (prefers-color-scheme).
 * - Nạp script sớm trong wp_head để áp dụng ngay trước khi vẽ trang (tránh chớp nháy FOUC).
 *
 * @package SummitPro_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 1. Áp dụng thuộc tính data-summit-theme lên <html> ngay trong <head>.
 */
function summitpro_theme_mode_head_script() {
	?>
	<script>
	(function() {
		try {
			var mode = localStorage.getItem('summitpro_theme_mode') || 'dark';
			var resolved = mode;
			if (mode === 'auto') {
				resolved = (window.matchMedia && window.matchMedia('(prefers-color-scheme: light)').matches) ? 'light' : 'dark';
			}
			document.documentElement.setAttribute('data-summit-mode', mode);
			document.documentElement.setAttribute('data-summit-theme', resolved);
		} catch (e) {
			document.documentElement.setAttribute('data-summit-mode', 'dark');
			document.documentElement.setAttribute('data-summit-theme', 'dark');
		}
	})();
	</script>
	<?php
}
add_action( 'wp_head', 'summitpro_theme_mode_head_script', 1 );

/**
 * 2. Hiển thị cụm nút 3 chế độ (Sáng / Tối / Tự động) ở góc trên & di động.
 */
function summitpro_render_theme_switcher() {
	?>
	<div class="summit-theme-switcher" id="summit-theme-switcher" role="group" aria-label="Chế độ hiển thị Sáng, Tối hoặc Tự động">
		<button type="button" class="summit-mode-btn" data-theme-choice="light" title="Chế độ Sáng (Alpine Daylight)">
			<span aria-hidden="true">☀️</span><span class="summit-mode-txt">Sáng</span>
		</button>
		<button type="button" class="summit-mode-btn" data-theme-choice="dark" title="Chế độ Tối (Dark Alpine)">
			<span aria-hidden="true">🌙</span><span class="summit-mode-txt">Tối</span>
		</button>
		<button type="button" class="summit-mode-btn" data-theme-choice="auto" title="Tự động theo thiết bị">
			<span aria-hidden="true">🌓</span><span class="summit-mode-txt">Tự động</span>
		</button>
	</div>

	<script>
	(function() {
		var switcher = document.getElementById('summit-theme-switcher');
		if (!switcher) return;
		var btns = switcher.querySelectorAll('.summit-mode-btn');
		var mq = window.matchMedia ? window.matchMedia('(prefers-color-scheme: light)') : null;

		function resolveTheme(mode) {
			if (mode === 'auto') {
				return (mq && mq.matches) ? 'light' : 'dark';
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

		var initialMode = 'dark';
		try { initialMode = localStorage.getItem('summitpro_theme_mode') || 'dark'; } catch (e) {}
		applyMode(initialMode, false);

		btns.forEach(function(b) {
			b.addEventListener('click', function() {
				applyMode(b.getAttribute('data-theme-choice'), true);
			});
		});

		if (mq) {
			var onSystemChange = function() {
				var cur = document.documentElement.getAttribute('data-summit-mode') || 'dark';
				if (cur === 'auto') applyMode('auto', false);
			};
			if (mq.addEventListener) mq.addEventListener('change', onSystemChange);
			else if (mq.addListener) mq.addListener(onSystemChange);
		}
	})();
	</script>
	<?php
}
add_action( 'wp_footer', 'summitpro_render_theme_switcher', 15 );
