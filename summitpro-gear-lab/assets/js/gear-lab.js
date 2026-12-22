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

  function loadExternalScriptOnce(id, src) {
    return new Promise(function (resolve, reject) {
      if (document.getElementById(id)) {
        resolve();
        return;
      }
      var s = document.createElement('script');
      s.id = id;
      s.src = src;
      s.async = true;
      s.onload = resolve;
      s.onerror = reject;
      document.head.appendChild(s);
    });
  }

  function initPassportApp() {
    var app = document.getElementById('summitpro-passport-app');
    if (!app) return;

    var cfg = window.summitProLabConfig || {};
    var lookupIn = document.getElementById('sp-pass-lookup-input');
    var lookupBtn = document.getElementById('sp-pass-lookup-btn');
    var scanBtn = document.getElementById('sp-pass-scan-btn');
    var scanNotice = document.getElementById('sp-pass-scan-notice');
    var createBtn = document.getElementById('sp-pass-create-btn');
    var prodSel = document.getElementById('sp-pass-product');
    var mfgIn = document.getElementById('sp-pass-mfg');
    var warSel = document.getElementById('sp-pass-warranty');
    var resEl = document.getElementById('sp-pass-result');

    var modalEl = document.getElementById('sp-pass-qr-modal');
    var scanCloseBtn = document.getElementById('sp-pass-scan-close');
    var videoEl = document.getElementById('sp-pass-video');
    var modalStatus = document.getElementById('sp-pass-modal-status');
    var mediaStream = null;
    var scanRafId = 0;

    if (prodSel && warSel) {
      prodSel.addEventListener('change', function () {
        var opt = prodSel.options[prodSel.selectedIndex];
        var w = opt ? opt.getAttribute('data-warranty') : '';
        if (w) warSel.value = w;
      });
    }

    function showScanNotice(msg) {
      if (!scanNotice) return;
      if (!msg) {
        scanNotice.hidden = true;
        scanNotice.textContent = '';
      } else {
        scanNotice.hidden = false;
        scanNotice.textContent = msg;
      }
    }

    function buildRealQrSvg(text, fallbackSvg) {
      try {
        if (typeof window.qrcode === 'function') {
          var qr = window.qrcode(0, 'M');
          qr.addData(text);
          qr.make();
          var svgStr = qr.createSvgTag({ cellSize: 4, margin: 3 });
          return svgStr.replace('<svg ', '<svg class="sp-lab-qr-svg" aria-label="QR ' + esc(text) + '" ');
        }
      } catch (e) {}
      return fallbackSvg || '';
    }

    function renderPassport(row) {
      if (!resEl) return;
      if (!row || row.error) {
        resEl.innerHTML =
          '<div class="sp-pass-result-card">' +
            '<div class="sp-pass-status-badge is-danger">🚫 Không tìm thấy / Cảnh báo mã giả</div>' +
            '<p style="margin:6px 0 0;">' + esc((row && row.error) || 'Mã Serial này không tồn tại trên hệ thống SummitPro. Vui lòng kiểm tra lại tem chống giả.') + '</p>' +
          '</div>';
        return;
      }

      var statusClass = row.status_code === 'danger' ? 'is-danger' : (row.status_code === 'warning' ? 'is-warning' : 'is-safe');
      var statusIcon = row.status_code === 'danger' ? '🛑 ' : (row.status_code === 'warning' ? '⚠️ ' : '✅ ');
      var authBadge = row.auth_badge || (row.status_code === 'safe' ? 'Chính hãng — Đã xác thực' : 'Cần đối chiếu / Kiểm định lại');
      var remainTxt = row.warranty_remain_txt || (Number(row.warranty_days_left) >= 0 ? ('Còn ' + row.warranty_days_left + ' ngày') : 'Đã hết hạn');
      var inspectHtml = row.next_inspect_date
        ? '<div class="sp-pass-meta-cell"><span>Kiểm định định kỳ (+6 tháng)</span><strong>' + esc(row.next_inspect_date) + '</strong></div>'
        : '<div class="sp-pass-meta-cell"><span>Chuẩn an toàn</span><strong>' + esc(row.safety_std || 'Standard Outdoor') + '</strong></div>';

      var qrUrl = row.public_url || (window.location.origin + '/gear-lab/?serial=' + encodeURIComponent(row.serial_code));
      var qrSvg = buildRealQrSvg(qrUrl, row.qr_svg);

      var viewProdBtn = row.product_url
        ? '<a class="sp-lab-btn-primary" style="text-decoration:none;" href="' + esc(row.product_url) + '">Xem sản phẩm →</a>'
        : '';

      var logButtons = row.can_log
        ? '<button type="button" class="sp-lab-btn-secondary" data-pass-log="usage" data-serial="' + esc(row.serial_code) + '">+1 Lần dùng</button>' +
          '<button type="button" class="sp-lab-btn-secondary sp-pass-btn-danger" data-pass-log="incident" data-serial="' + esc(row.serial_code) + '">Báo cáo sự cố rơi ngã</button>'
        : '';

      resEl.innerHTML =
        '<div class="sp-pass-result-card" id="sp-pass-printable-card" data-serial="' + esc(row.serial_code) + '" data-name="' + esc(row.product_name) + '">' +
          '<div class="sp-pass-result-top">' +
            '<div class="sp-pass-prod-box">' +
              (row.product_image ? '<img class="sp-pass-thumb" src="' + esc(row.product_image) + '" alt="' + esc(row.product_name) + '">' : '') +
              '<div>' +
                '<span class="sp-pass-cat-pill">' + esc(row.category_label || 'PPE') + '</span>' +
                '<div><strong>' + esc(row.product_name) + '</strong></div>' +
                '<div style="font-size:12px;margin-top:2px;">Serial: <code>' + esc(row.serial_code) + '</code> &bull; SKU: <code>' + esc(row.sku || 'N/A') + '</code></div>' +
              '</div>' +
            '</div>' +
            '<div class="sp-pass-qr-box" id="sp-pass-qr-box">' + qrSvg + '</div>' +
          '</div>' +
          '<div class="sp-pass-status-badge ' + statusClass + '">' + statusIcon + '<strong>' + esc(authBadge) + '</strong> &mdash; ' + esc(row.status_label) + '</div>' +
          '<div class="sp-pass-meta-grid">' +
            '<div class="sp-pass-meta-cell"><span>Chuẩn an toàn &amp; Trọng lượng</span><strong>' + esc((row.safety_std || 'Standard Outdoor') + ' • ' + (row.weight || 'Theo NSX')) + '</strong></div>' +
            '<div class="sp-pass-meta-cell"><span>Chất liệu / Màu / Size</span><strong>' + esc(row.specs_summary || 'Tiêu chuẩn hãng') + '</strong></div>' +
            '<div class="sp-pass-meta-cell"><span>Ngày sản xuất / Kích hoạt</span><strong>' + esc(row.mfg_date) + '</strong></div>' +
            '<div class="sp-pass-meta-cell"><span>Bảo hành (' + esc(row.warranty_months) + ' tháng): ' + esc(row.warranty_end_date) + '</span><strong>' + esc(remainTxt) + '</strong></div>' +
            inspectHtml +
            '<div class="sp-pass-meta-cell"><span>Nhật ký sử dụng &amp; Sự cố</span><strong>' + esc(row.usage_count) + ' lần dùng • Sự cố: ' + esc(row.incident_count) + '</strong></div>' +
          '</div>' +
          '<div class="sp-pass-actions">' +
            viewProdBtn +
            '<button type="button" class="sp-lab-btn-secondary" data-pass-print="1">🖨 In / Lưu biên bản kiểm định</button>' +
            '<button type="button" class="sp-lab-btn-secondary" data-pass-download-qr="1">⬇ Tải ảnh QR (PNG)</button>' +
            logButtons +
          '</div>' +
        '</div>';

      // Nâng cấp QR SVG chuẩn nếu qrcode-generator chưa kịp tải
      if (typeof window.qrcode !== 'function') {
        loadExternalScriptOnce('sp-qrcode-gen-lib', 'https://cdn.jsdelivr.net/npm/qrcode-generator@1.4.4/qrcode.min.js')
          .then(function () {
            var box = document.getElementById('sp-pass-qr-box');
            if (box) box.innerHTML = buildRealQrSvg(qrUrl, row.qr_svg);
          })
          .catch(function () {});
      }
    }

    function performLookup(serialVal) {
      var s = (serialVal || (lookupIn ? lookupIn.value : '')).trim().toUpperCase();
      if (!s) {
        showScanNotice('Vui lòng nhập mã Serial (VD: SP-PASS-XXXXXX) hoặc bấm Quét QR.');
        if (lookupIn) lookupIn.focus();
        return;
      }
      if (!cfg.restUrl) return;
      if (lookupIn) lookupIn.value = s;
      showScanNotice('');
      fetch(cfg.restUrl + '/passport/lookup?serial=' + encodeURIComponent(s))
        .then(function (r) { return r.json(); })
        .then(renderPassport)
        .catch(function () { renderPassport({ error: 'Lỗi kết nối tra cứu Serial.' }); });
    }

    if (lookupBtn) {
      lookupBtn.addEventListener('click', function () { performLookup(); });
    }
    if (lookupIn) {
      lookupIn.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') {
          e.preventDefault();
          performLookup();
        }
      });
    }

    if (createBtn) {
      createBtn.addEventListener('click', function () {
        if (!cfg.restUrl) return;
        createBtn.disabled = true;
        fetch(cfg.restUrl + '/passport/register', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': cfg.nonce || '' },
          body: JSON.stringify({
            product_id: prodSel ? prodSel.value : 0,
            mfg_date: mfgIn ? mfgIn.value : '',
            warranty_months: warSel ? warSel.value : 24
          })
        })
        .then(function (r) { return r.json(); })
        .then(function (data) {
          createBtn.disabled = false;
          if (data && data.serial_code && lookupIn) lookupIn.value = data.serial_code;
          renderPassport(data);
        })
        .catch(function () {
          createBtn.disabled = false;
          renderPassport({ error: 'Không thể cấp hộ chiếu mới.' });
        });
      });
    }

    if (resEl) {
      resEl.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-pass-log]');
        if (btn && cfg.restUrl) {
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
          return;
        }

        var dlBtn = e.target.closest('[data-pass-download-qr]');
        if (dlBtn) {
          var card = document.getElementById('sp-pass-printable-card');
          var svgEl = card ? card.querySelector('.sp-lab-qr-svg') : null;
          if (!svgEl) return;
          var serialTxt = card.getAttribute('data-serial') || 'SP-PASS';
          var nameTxt = card.getAttribute('data-name') || 'SummitPro Gear';
          var svgXml = new XMLSerializer().serializeToString(svgEl);
          var img = new Image();
          img.onload = function () {
            var canvas = document.createElement('canvas');
            canvas.width = 360;
            canvas.height = 420;
            var ctx = canvas.getContext('2d');
            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, canvas.width, canvas.height);
            ctx.drawImage(img, 50, 24, 260, 260);
            ctx.fillStyle = '#0f172a';
            ctx.font = 'bold 20px sans-serif';
            ctx.textAlign = 'center';
            ctx.fillText(serialTxt, 180, 322);
            ctx.fillStyle = '#475569';
            ctx.font = '14px sans-serif';
            ctx.fillText(nameTxt.slice(0, 38), 180, 354);
            ctx.fillStyle = '#ff6b1a';
            ctx.font = 'bold 12px sans-serif';
            ctx.fillText('SUMMITPRO GEAR SAFETY PASSPORT', 180, 388);
            var a = document.createElement('a');
            a.download = serialTxt + '-QR.png';
            a.href = canvas.toDataURL('image/png');
            a.click();
          };
          img.src = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(svgXml);
          return;
        }

        var printBtn = e.target.closest('[data-pass-print]');
        if (printBtn) {
          var pCard = document.getElementById('sp-pass-printable-card');
          if (!pCard) return;
          var w = window.open('', '_blank', 'width=520,height=640');
          if (!w) return;
          w.document.write('<!doctype html><html><head><meta charset="utf-8"><title>In Hộ Chiếu Thiết Bị</title><style>body{font-family:system-ui,sans-serif;padding:20px;color:#0f172a}.sp-pass-actions{display:none!important}.sp-pass-meta-grid{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:12px}.sp-pass-meta-cell{border:1px solid #cbd5e1;padding:8px;border-radius:6px}.sp-pass-thumb{width:56px;height:56px;object-fit:contain}</style></head><body>' + pCard.outerHTML + '</body></html>');
          w.document.close();
          setTimeout(function () { w.focus(); w.print(); }, 250);
        }
      });
    }

    function stopCamera() {
      if (scanRafId) { cancelAnimationFrame(scanRafId); scanRafId = 0; }
      if (mediaStream) {
        mediaStream.getTracks().forEach(function (t) { try { t.stop(); } catch (e) {} });
        mediaStream = null;
      }
      if (videoEl) videoEl.srcObject = null;
      if (modalEl) modalEl.hidden = true;
    }

    function extractSerialFromQr(raw) {
      var str = String(raw || '').trim();
      var m = str.match(/serial=([A-Z0-9\-]+)/i);
      if (m && m[1]) return m[1].toUpperCase();
      var m2 = str.match(/(SP-[A-Z0-9\-]{4,40})/i);
      return m2 ? m2[1].toUpperCase() : str.toUpperCase();
    }

    if (scanCloseBtn) scanCloseBtn.addEventListener('click', stopCamera);

    if (scanBtn) {
      scanBtn.addEventListener('click', function () {
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
          showScanNotice('Trình duyệt hoặc thiết bị này không hỗ trợ camera. Vui lòng nhập mã Serial trực tiếp vào ô bên trên.');
          if (lookupIn) lookupIn.focus();
          return;
        }
        showScanNotice('');
        if (modalEl) modalEl.hidden = false;
        if (modalStatus) modalStatus.textContent = 'Đang xin quyền truy cập camera...';

        navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } })
          .then(function (stream) {
            mediaStream = stream;
            if (videoEl) {
              videoEl.srcObject = stream;
              videoEl.play();
            }
            if (modalStatus) modalStatus.textContent = 'Đang quét mã QR...';

            var hasNative = typeof window.BarcodeDetector === 'function';
            var detector = hasNative ? new window.BarcodeDetector({ formats: ['qr_code'] }) : null;
            var canvas = document.createElement('canvas');
            var ctx = canvas.getContext('2d');

            var startLoop = function () {
              var tick = function () {
                if (!mediaStream || !videoEl || videoEl.readyState < 2) {
                  scanRafId = requestAnimationFrame(tick);
                  return;
                }
                if (detector) {
                  detector.detect(videoEl).then(function (codes) {
                    if (codes && codes.length > 0 && codes[0].rawValue) {
                      var serial = extractSerialFromQr(codes[0].rawValue);
                      stopCamera();
                      performLookup(serial);
                    } else if (mediaStream) {
                      scanRafId = requestAnimationFrame(tick);
                    }
                  }).catch(function () {
                    if (mediaStream) scanRafId = requestAnimationFrame(tick);
                  });
                } else if (typeof window.jsQR === 'function') {
                  canvas.width = videoEl.videoWidth || 320;
                  canvas.height = videoEl.videoHeight || 240;
                  ctx.drawImage(videoEl, 0, 0, canvas.width, canvas.height);
                  var imgData = ctx.getImageData(0, 0, canvas.width, canvas.height);
                  var code = window.jsQR(imgData.data, imgData.width, imgData.height);
                  if (code && code.data) {
                    var serial2 = extractSerialFromQr(code.data);
                    stopCamera();
                    performLookup(serial2);
                    return;
                  }
                  scanRafId = requestAnimationFrame(tick);
                }
              };
              scanRafId = requestAnimationFrame(tick);
            };

            if (hasNative) {
              startLoop();
            } else {
              loadExternalScriptOnce('sp-jsqr-lib', 'https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.min.js')
                .then(startLoop)
                .catch(function () {
                  stopCamera();
                  showScanNotice('Không thể tải bộ đọc QR camera. Vui lòng nhập mã Serial trực tiếp.');
                  if (lookupIn) lookupIn.focus();
                });
            }
          })
          .catch(function () {
            stopCamera();
            showScanNotice('Không thể mở camera (bạn đã từ chối quyền hoặc máy không có webcam). Vui lòng nhập mã Serial vào ô tra cứu.');
            if (lookupIn) lookupIn.focus();
          });
      });
    }

    // Tự tra cứu nếu có ?serial= sẵn trên URL
    var prefill = app.getAttribute('data-prefill-serial') || '';
    if (prefill) {
      performLookup(prefill);
    }
  }

  document.addEventListener('DOMContentLoaded', function () {
    try { initLoadoutApp(); } catch (e) {}
    try { initLayeringApp(); } catch (e) {}
    try { initPassportApp(); } catch (e) {}
  });
})();
