(function () {
  'use strict';

  function esc(str) {
    return String(str == null ? '' : str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function initSummitProLayeringSim() {
    var app = document.getElementById('summitpro-layering-app');
    if (!app) return;

    var tempEl = document.getElementById('sp-lay-temp');
    var tempVal = document.getElementById('sp-lay-temp-val');
    var humEl = document.getElementById('sp-lay-humidity');
    var exEl = document.getElementById('sp-lay-exertion');
    var hEl = document.getElementById('sp-lay-height');
    var wEl = document.getElementById('sp-lay-weight');

    var stageEl = document.getElementById('sp-lay-svg-stage');
    var hikerBodyEl = document.getElementById('sp-lay-hiker-body');
    var fxSnowEl = document.getElementById('sp-lay-fx-snow');
    var fxWindEl = document.getElementById('sp-lay-fx-wind');
    var fxSunEl = document.getElementById('sp-lay-fx-sun');
    var fxBreathEl = document.getElementById('sp-lay-fx-breath');
    var fxSweatEl = document.getElementById('sp-lay-fx-sweat');

    var thermoValEl = document.getElementById('sp-lay-thermo-val');
    var thermoFillEl = document.getElementById('sp-lay-thermo-fill');
    var alertEl = document.getElementById('sp-lay-alert');
    var rowsEl = document.getElementById('sp-lay-rows');
    var fitCardEl = document.getElementById('sp-lay-fit-card');

    var layers = { base: true, mid: true, shell: false };
    var links = {};
    try {
      links = JSON.parse(app.getAttribute('data-links') || '{}');
    } catch (e) {}

    var presets = {
      'ba-den': { temp: 28, hum: 'medium', ex: 'high' },
      'ta-xua': { temp: 10, hum: 'high', ex: 'medium' },
      'fansipan': { temp: 2, hum: 'high', ex: 'high' },
      'reset': { temp: 8, hum: 'high', ex: 'medium' }
    };

    function syncSvgLayers() {
      ['base', 'mid', 'shell'].forEach(function (k) {
        var svgLayer = document.getElementById('sp-lay-svg-' + k);
        if (svgLayer) svgLayer.classList.toggle('is-off', !layers[k]);
      });
    }

    function autoSuggestLayers(ambient, hum, ex) {
      layers.base = true;
      layers.mid = ambient <= 16 && !(ambient >= 12 && ex === 'high');
      layers.shell = hum === 'high' || ambient <= 8;
      syncSvgLayers();
    }

    function renderAll() {
      var ambient = parseInt(tempEl ? tempEl.value : '8', 10);
      if (isNaN(ambient)) ambient = 8;
      var hum = humEl ? humEl.value : 'high';
      var ex = exEl ? exEl.value : 'medium';
      var h = parseInt(hEl ? hEl.value : '170', 10) || 170;
      var w = parseInt(wEl ? wEl.value : '64', 10) || 64;
      if (tempVal) tempVal.textContent = ambient + '°C';

      var windPenalty = hum === 'high' ? -5 : (hum === 'medium' ? -2 : 0);
      if (layers.shell && hum === 'high') windPenalty += 4;
      var exBonus = ex === 'high' ? 7 : (ex === 'medium' ? 3 : -2);
      var layerBonus = (layers.base ? 3 : 0) + (layers.mid ? 7 : 0) + (layers.shell ? 4 : 0);
      var effectiveTemp = Math.round(ambient + windPenalty + exBonus + layerBonus);

      var pct = Math.max(5, Math.min(100, Math.round(((effectiveTemp + 10) / 52) * 100)));
      var thermoColor = '#38bdf8';
      if (effectiveTemp >= 10 && effectiveTemp <= 26) thermoColor = '#10b981';
      else if (effectiveTemp > 26) thermoColor = effectiveTemp > 28 ? '#ef4444' : '#f97316';

      if (thermoValEl) thermoValEl.textContent = effectiveTemp + '°C';
      if (thermoFillEl) {
        thermoFillEl.style.width = pct + '%';
        thermoFillEl.style.background = thermoColor;
      }

      if (stageEl) {
        stageEl.classList.toggle('is-weather-cold', ambient <= 5);
        stageEl.classList.toggle('is-weather-hot', ambient >= 25);
      }
      if (fxSnowEl) {
        fxSnowEl.style.display = ambient <= 3 ? '' : 'none';
        fxSnowEl.classList.toggle('is-on', ambient <= 3);
      }
      if (fxWindEl) fxWindEl.style.display = (hum === 'high' || ambient <= 12) ? '' : 'none';
      if (fxSunEl) fxSunEl.style.display = (ambient >= 20 && hum !== 'high') ? '' : 'none';

      var isColdWarn = effectiveTemp < 10;
      var isHotWarn = effectiveTemp > 28 || (layers.shell && ambient >= 22 && ex === 'high');

      if (hikerBodyEl) hikerBodyEl.classList.toggle('is-shivering', effectiveTemp < 5);
      if (fxBreathEl) fxBreathEl.classList.toggle('is-on', effectiveTemp < 5 || ambient <= 4);
      if (fxSweatEl) fxSweatEl.classList.toggle('is-on', isHotWarn);

      if (alertEl) {
        alertEl.classList.remove('is-cold-warn', 'is-hot-warn');
        if (isColdWarn) {
          alertEl.classList.add('is-cold-warn');
          alertEl.innerHTML = '<strong>❄️ Cảnh báo lạnh (' + esc(effectiveTemp) + '°C):</strong> Nên bật thêm Mid Layer (Nỉ/Lông vũ) hoặc Outer Shell để giữ ấm.';
        } else if (isHotWarn) {
          alertEl.classList.add('is-hot-warn');
          alertEl.innerHTML = '<strong>🔥 Cảnh báo quá nhiệt / bí ẩm (' + esc(effectiveTemp) + '°C):</strong> Nên tắt bớt Shell/Mid để thoát mồ hôi.';
        } else {
          alertEl.innerHTML = '<strong>✓ Trạng thái ổn định (' + esc(effectiveTemp) + '°C):</strong> Phối lớp áo cân bằng cho điều kiện hiện tại.';
        }
      }

      if (rowsEl) {
        var specs = [
          {
            key: 'base',
            title: '1. Base Layer (Trong cùng)',
            desc: ambient <= 5 ? 'Merino 200–250g/m² giữ nhiệt' : 'Polyester / Merino mỏng thoát ẩm',
            url: links.base || '/cua-hang/'
          },
          {
            key: 'mid',
            title: '2. Mid Layer (Giữ nhiệt)',
            desc: ambient <= 0 ? 'Lông vũ 700–800 Fill ấm sâu' : 'Áo nỉ Fleece gọn nhẹ',
            url: links.mid || '/cua-hang/'
          },
          {
            key: 'shell',
            title: '3. Outer Shell (Chắn gió/mưa)',
            desc: (hum === 'high' || ambient <= 10) ? 'Áo khoác chống bão Gore-Tex' : 'Áo gió siêu nhẹ thoáng khí',
            url: links.shell || '/cua-hang/'
          }
        ];

        rowsEl.innerHTML = specs.map(function (sp) {
          var on = !!layers[sp.key];
          return '<div class="summitpro_lab_layer_row">' +
            '<div class="summitpro_lab_row_left">' +
              '<button type="button" class="summitpro_lab_row_toggle ' + (on ? 'is-on' : '') + '" data-layer="' + esc(sp.key) + '">' + (on ? 'Đang bật' : 'Đang tắt') + '</button>' +
              '<div class="summitpro_lab_row_info"><strong>' + esc(sp.title) + '</strong><span>' + esc(sp.desc) + '</span></div>' +
            '</div>' +
            '<a class="summitpro_lab_row_link" href="' + esc(sp.url) + '">Xem SP →</a>' +
          '</div>';
        }).join('');
      }

      if (fitCardEl) {
        var size = (w < 56 && h < 165) ? 'Size S' : ((w < 68 && h < 174) ? 'Size M' : ((w < 80 && h < 182) ? 'Size L' : 'Size XL'));
        var shoeNote = ex === 'high' ? 'Nên tăng +0.5 đến +1 size giày để tránh kích mũi khi xuống dốc.' : 'Chọn vừa khít gót chân, dư ~1 cm mũi giày.';
        fitCardEl.innerHTML =
          '<div><strong>📏 Gợi ý Size Áo &amp; Đai an toàn:</strong> <span style="color:#ff8a3d;font-weight:800;">' + esc(size) + '</span> (theo ' + esc(h) + ' cm / ' + esc(w) + ' kg)</div>' +
          '<div style="margin-top:6px;"><strong>🥾 Gợi ý Giày trekking:</strong> ' + esc(shoeNote) + '</div>' +
          '<div class="summitpro_lab_fit_actions">' +
            '<a class="sp-lab-btn-secondary" href="' + esc(links.boots || '/cua-hang/') + '">Xem Giày Leo Núi →</a>' +
            '<a class="sp-lab-btn-secondary" href="' + esc(links.harness || '/cua-hang/') + '">Xem Đai An Toàn →</a>' +
          '</div>';
      }
    }

    function toggleLayer(key) {
      if (!key || typeof layers[key] === 'undefined') return;
      layers[key] = !layers[key];
      syncSvgLayers();
      renderAll();
    }

    if (rowsEl) {
      rowsEl.addEventListener('click', function (e) {
        var btn = e.target.closest('.summitpro_lab_row_toggle');
        if (btn) toggleLayer(btn.getAttribute('data-layer'));
      });
    }

    ['base', 'mid', 'shell'].forEach(function (k) {
      var el = document.getElementById('sp-lay-svg-' + k);
      if (el) el.addEventListener('click', function () { toggleLayer(k); });
    });

    app.querySelectorAll('.summitpro_lab_preset_btn').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var key = btn.getAttribute('data-preset');
        var cfg = presets[key];
        if (!cfg) return;
        app.querySelectorAll('.summitpro_lab_preset_btn').forEach(function (b) { b.classList.remove('is-active'); });
        if (key !== 'reset') btn.classList.add('is-active');
        if (tempEl) tempEl.value = cfg.temp;
        if (humEl) humEl.value = cfg.hum;
        if (exEl) exEl.value = cfg.ex;
        autoSuggestLayers(cfg.temp, cfg.hum, cfg.ex);
        renderAll();
      });
    });

    app.querySelectorAll('.summitpro_lab_tab_btn').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var target = btn.getAttribute('data-tab');
        app.querySelectorAll('.summitpro_lab_tab_btn').forEach(function (b) {
          var active = b === btn;
          b.classList.toggle('is-active', active);
          b.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        var pLayers = document.getElementById('sp-lay-panel-layers');
        var pFit = document.getElementById('sp-lay-panel-fit');
        if (pLayers) pLayers.hidden = target !== 'layers';
        if (pFit) pFit.hidden = target !== 'fit';
      });
    });

    [tempEl, humEl, exEl].forEach(function (el) {
      if (!el) return;
      el.addEventListener('input', function () {
        var amb = parseInt(tempEl ? tempEl.value : '8', 10) || 8;
        autoSuggestLayers(amb, humEl ? humEl.value : 'high', exEl ? exEl.value : 'medium');
        renderAll();
      });
      el.addEventListener('change', function () {
        var amb = parseInt(tempEl ? tempEl.value : '8', 10) || 8;
        autoSuggestLayers(amb, humEl ? humEl.value : 'high', exEl ? exEl.value : 'medium');
        renderAll();
      });
    });

    [hEl, wEl].forEach(function (el) {
      if (el) el.addEventListener('input', renderAll);
    });

    autoSuggestLayers(8, 'high', 'medium');
    renderAll();
  }

  document.addEventListener('DOMContentLoaded', function () {
    try { initSummitProLayeringSim(); } catch (e) {}
  });
})();
