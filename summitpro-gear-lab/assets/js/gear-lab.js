(function () {
  'use strict';

  function esc(str) {
    return String(str == null ? '' : str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function initLoadoutApp() {
    var app = document.getElementById('summitpro-loadout-app');
    if (!app) return;

    var routeEl = document.getElementById('sp-lab-route');
    var weatherEl = document.getElementById('sp-lab-weather');
    var expEl = document.getElementById('sp-lab-exp');
    var summaryEl = document.getElementById('sp-lab-loadout-summary');
    var warnEl = document.getElementById('sp-lab-loadout-warnings');
    var itemsEl = document.getElementById('sp-lab-loadout-items');
    var addBtn = document.getElementById('sp-lab-add-all-btn');
    var statusEl = document.getElementById('sp-lab-loadout-status');
    var cfg = window.summitProLabConfig || {};

    function render(data) {
      if (!data || !summaryEl || !itemsEl || !warnEl) return;

      summaryEl.innerHTML =
        '<div class="sp-lab-stat"><span>Tổng trọng lượng</span><strong>' + esc(data.total_kg) + ' kg (' + esc(data.total_g) + 'g)</strong></div>' +
        '<div class="sp-lab-stat"><span>Ngưỡng khuyến nghị</span><strong>≤ ' + esc(data.max_kg) + ' kg</strong></div>' +
        '<div class="sp-lab-stat"><span>Món đạt UIAA/CE</span><strong>' + esc(data.uiaa_count) + ' thiết bị</strong></div>' +
        '<div class="sp-lab-stat"><span>Tổng chi phí dự kiến</span><strong>' + esc(data.total_price_f) + '</strong></div>';

      if (Array.isArray(data.warnings) && data.warnings.length > 0) {
        warnEl.hidden = false;
        warnEl.innerHTML = '<strong>⚠️ Kiểm tra tương thích &amp; an toàn:</strong><ul>' +
          data.warnings.map(function (w) { return '<li>' + esc(w) + '</li>'; }).join('') + '</ul>';
      } else {
        warnEl.hidden = true;
        warnEl.innerHTML = '';
      }

      var items = Array.isArray(data.items) ? data.items : [];
      if (items.length === 0) {
        itemsEl.innerHTML = '<p>Chưa có thiết bị phù hợp trong kho cho cấu hình này.</p>';
        return;
      }

      itemsEl.innerHTML = items.map(function (it) {
        var est = it.weight_est ? ' (ước tính)' : '';
        return '<label class="sp-lab-item">' +
          '<input type="checkbox" class="sp-lab-item-cb" value="' + esc(it.id) + '" checked>' +
          '<div>' +
            '<strong><a href="' + esc(it.url) + '" style="color:inherit;text-decoration:none;">' + esc(it.name) + '</a></strong>' +
            '<div class="sp-lab-item-meta">SKU: ' + esc(it.sku) + ' • ~' + esc(it.weight_g) + 'g' + esc(est) + ' • ' + esc(it.safety_std) + '</div>' +
            '<div class="sp-lab-item-meta"><strong>' + esc(it.price_html) + '</strong></div>' +
          '</div>' +
        '</label>';
      }).join('');
    }

    function refresh() {
      if (!cfg.restUrl) return;
      var q = 'route=' + encodeURIComponent(routeEl ? routeEl.value : 'ta-xua') +
        '&weather=' + encodeURIComponent(weatherEl ? weatherEl.value : 'cold_rain') +
        '&exp=' + encodeURIComponent(expEl ? expEl.value : 'beginner');

      fetch(cfg.restUrl + '/loadout?' + q)
        .then(function (r) { return r.json(); })
        .then(function (data) { render(data); })
        .catch(function () {
          if (statusEl) statusEl.textContent = 'Đang dùng cấu hình dự phòng offline.';
        });
    }

    try {
      var initRaw = app.getAttribute('data-initial');
      if (initRaw) render(JSON.parse(initRaw));
    } catch (e) {}

    [routeEl, weatherEl, expEl].forEach(function (el) {
      if (el) el.addEventListener('change', refresh);
    });

    if (addBtn) {
      addBtn.addEventListener('click', function () {
        var ids = Array.prototype.slice.call(document.querySelectorAll('.sp-lab-item-cb:checked')).map(function (c) { return c.value; });
        if (!ids.length) {
          if (statusEl) statusEl.textContent = 'Vui lòng chọn ít nhất 1 thiết bị.';
          return;
        }
        addBtn.disabled = true;
        if (statusEl) statusEl.textContent = 'Đang thêm vào giỏ...';

        var body = new URLSearchParams();
        body.append('action', 'summitpro_lab_add_bundle');
        body.append('nonce', cfg.ajaxNonce || '');
        body.append('item_ids', ids.join(','));

        fetch(cfg.ajaxUrl || '/wp-admin/admin-ajax.php', {
          method: 'POST',
          credentials: 'same-origin',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
          body: body.toString()
        })
        .then(function (r) { return r.json(); })
        .then(function (res) {
          addBtn.disabled = false;
          if (res && res.success && res.data && res.data.cartUrl !== '') {
            window.location.href = res.data.cart_url || cfg.cartUrl || '/gio-hang/';
          } else {
            if (statusEl) statusEl.textContent = (res && res.data && res.data.message) || 'Không thể thêm vào giỏ.';
          }
        })
        .catch(function () {
          addBtn.disabled = false;
          if (statusEl) statusEl.textContent = 'Lỗi kết nối. Vui lòng thử lại.';
        });
      });
    }
  }

  function initLayeringApp() {
    var app = document.getElementById('summitpro-layering-app');
    if (!app) return;

    var tempEl = document.getElementById('sp-lay-temp');
    var tempVal = document.getElementById('sp-lay-temp-val');
    var humEl = document.getElementById('sp-lay-humidity');
    var exEl = document.getElementById('sp-lay-exertion');
    var hEl = document.getElementById('sp-lay-height');
    var wEl = document.getElementById('sp-lay-weight');
    var outEl = document.getElementById('sp-lay-result');

    var links = {};
    try {
      links = JSON.parse(app.getAttribute('data-links') || '{}');
    } catch (e) {}

    function compute() {
      var t = parseInt(tempEl ? tempEl.value : '8', 10);
      var hum = humEl ? humEl.value : 'high';
      var ex = exEl ? exEl.value : 'medium';
      var h = parseInt(hEl ? hEl.value : '170', 10) || 170;
      var w = parseInt(wEl ? wEl.value : '64', 10) || 64;
      if (tempVal) tempVal.textContent = t + '°C';

      var base = t <= 5 ? 'Áo giữ nhiệt Merino 200–250g/m² (tránh Cotton)' : 'Áo thể thao thoát ẩm nhanh Polyester / Merino mỏng';
      var mid = t <= 0 ? 'Áo lông vũ 700–800 Fill + Nỉ Fleece' : (t <= 15 ? 'Áo nỉ Fleece vừa phải' : 'Không cần Mid Layer khi đang leo dốc');
      var shell = (hum === 'high' || t <= 10) ? 'Áo khoác chống bão/chống thấm Gore-Tex' : 'Áo gió siêu nhẹ thoáng khí';
      var size = (w < 56 && h < 165) ? 'Size S' : ((w < 68 && h < 174) ? 'Size M' : ((w < 80 && h < 182) ? 'Size L' : 'Size XL'));
      var shoeNote = ex === 'high' ? 'Cộng +0.5 đến +1 size giày cho tất dày & tránh kích mũi khi xuống dốc.' : 'Chọn vừa khít gót, dư ~1 cm mũi chân.';

      if (!outEl) return;
      outEl.innerHTML =
        '<div class="sp-lab-layer-box"><strong>1. Base Layer (Trong cùng)</strong><p>' + esc(base) + '</p></div>' +
        '<div class="sp-lab-layer-box"><strong>2. Mid Layer (Giữ nhiệt)</strong><p>' + esc(mid) + '</p></div>' +
        '<div class="sp-lab-layer-box"><strong>3. Outer Shell (Chống gió/mưa)</strong><p>' + esc(shell) + '</p><a class="sp-lab-btn-secondary" href="' + esc(links.shell || '/cua-hang/') + '">Xem áo khoác Gore-Tex →</a></div>' +
        '<div class="sp-lab-layer-box"><strong>4. Gợi ý Size &amp; Đai/Giày</strong><p>Áo/Đai: <strong>' + esc(size) + '</strong> (' + esc(h) + 'cm / ' + esc(w) + 'kg). ' + esc(shoeNote) + '</p><a class="sp-lab-btn-secondary" href="' + esc(links.boots || '/cua-hang/') + '">Xem giày &amp; đai →</a></div>';
    }

    [tempEl, humEl, exEl, hEl, wEl].forEach(function (el) {
      if (el) el.addEventListener('input', compute);
      if (el) el.addEventListener('change', compute);
    });
    compute();
  }

  function initPassportApp() {
    var app = document.getElementById('summitpro-passport-app');
    if (!app) return;

    var cfg = window.summitProLabConfig || {};
    var lookupIn = document.getElementById('sp-pass-lookup-input');
    var lookupBtn = document.getElementById('sp-pass-lookup-btn');
    var createBtn = document.getElementById('sp-pass-create-btn');
    var prodSel = document.getElementById('sp-pass-product');
    var mfgIn = document.getElementById('sp-pass-mfg');
    var resEl = document.getElementById('sp-pass-result');

    function renderPassport(row) {
      if (!resEl) return;
      if (!row || row.error) {
        resEl.innerHTML = '<p style="color:#f87171;">' + esc((row && row.error) || 'Không có dữ liệu.') + '</p>';
        return;
      }
      var statusLabel = row.safety_status === 'verified' ? '✅ Đạt chuẩn an toàn' :
        (row.safety_status === 'due_soon' ? '⚠️ Sắp đến hạn kiểm định' : '🛑 Cần ngừng dùng & kiểm định');

      resEl.innerHTML =
        '<div class="sp-lab-qr-wrap">' + (row.qr_svg || '') +
          '<div><strong>' + esc(row.product_name) + '</strong><div>Serial: <code>' + esc(row.serial_code) + '</code></div><div>Trạng thái: <strong>' + esc(statusLabel) + '</strong></div></div>' +
        '</div>' +
        '<div>NSX: ' + esc(row.mfg_date) + ' • Hạn kiểm định tiếp theo: <strong>' + esc(row.next_inspect_date) + '</strong></div>' +
        '<div>Số lần sử dụng: <strong>' + esc(row.usage_count) + '</strong> • Sự cố: <strong>' + esc(row.incident_count) + '</strong></div>' +
        '<div style="display:flex;gap:8px;margin-top:10px;flex-wrap:wrap;">' +
          '<button type="button" class="sp-lab-btn-secondary" data-pass-log="usage" data-serial="' + esc(row.serial_code) + '">+1 Lần sử dụng</button>' +
          '<button type="button" class="sp-lab-btn-secondary" data-pass-log="incident" data-serial="' + esc(row.serial_code) + '">Báo cáo sự cố / rơi ngã</button>' +
        '</div>';
    }

    if (lookupBtn) {
      lookupBtn.addEventListener('click', function () {
        var s = lookupIn ? lookupIn.value.trim() : '';
        if (!s || !cfg.restUrl) return;
        fetch(cfg.restUrl + '/passport/lookup?serial=' + encodeURIComponent(s))
          .then(function (r) { return r.json(); })
          .then(renderPassport)
          .catch(function () { renderPassport({ error: 'Lỗi tra cứu Serial.' }); });
      });
    }

    if (createBtn) {
      createBtn.addEventListener('click', function () {
        if (!cfg.restUrl) return;
        fetch(cfg.restUrl + '/passport/register', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': cfg.nonce || '' },
          body: JSON.stringify({
            product_id: prodSel ? prodSel.value : 0,
            mfg_date: mfgIn ? mfgIn.value : ''
          })
        })
        .then(function (r) { return r.json(); })
        .then(function (data) {
          if (data && data.serial_code && lookupIn) lookupIn.value = data.serial_code;
          renderPassport(data);
        })
        .catch(function () { renderPassport({ error: 'Không thể cấp hộ chiếu mới.' }); });
      });
    }

    if (resEl) {
      resEl.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-pass-log]');
        if (!btn || !cfg.restUrl) return;
        fetch(cfg.restUrl + '/passport/log', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': cfg.nonce || '' },
          body: JSON.stringify({
            serial: btn.getAttribute('data-serial'),
            event_type: btn.getAttribute('data-pass-log')
          })
        })
        .then(function (r) { return r.json(); })
        .then(renderPassport)
        .catch(function () {});
      });
    }
  }

  document.addEventListener('DOMContentLoaded', function () {
    try { initLoadoutApp(); } catch (e) {}
    try { initLayeringApp(); } catch (e) {}
    try { initPassportApp(); } catch (e) {}
  });
})();
