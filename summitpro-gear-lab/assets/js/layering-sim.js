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
    var outEl = document.getElementById('sp-lay-result');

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

    var layers = { base: true, mid: true, shell: false };
    var links = {};
    try {
      links = JSON.parse(app.getAttribute('data-links') || '{}');
    } catch (e) {}

    function syncLayerUI() {
      ['base', 'mid', 'shell'].forEach(function (k) {
        var btn = app.querySelector('.summitpro_lab_layer_btn[data-layer="' + k + '"]');
        var svgLayer = document.getElementById('sp-lay-svg-' + k);
        var on = !!layers[k];
        if (btn) {
          btn.classList.toggle('is-active', on);
          btn.setAttribute('aria-pressed', on ? 'true' : 'false');
        }
        if (svgLayer) {
          svgLayer.classList.toggle('is-off', !on);
        }
      });
    }

    function autoSuggestLayers(ambient, hum, ex) {
      layers.base = true;
      layers.mid = ambient <= 16 && !(ambient >= 12 && ex === 'high');
      layers.shell = hum === 'high' || ambient <= 8;
      syncLayerUI();
    }

    function renderSimulation() {
      var ambient = parseInt(tempEl ? tempEl.value : '8', 10);
      if (isNaN(ambient)) ambient = 8;
      var hum = humEl ? humEl.value : 'high';
      var ex = exEl ? exEl.value : 'medium';
      var h = parseInt(hEl ? hEl.value : '170', 10) || 170;
      var w = parseInt(wEl ? wEl.value : '64', 10) || 64;
      if (tempVal) tempVal.textContent = ambient + '°C';

      // Tính nhiệt độ cảm nhận cơ thể (effectiveTemp)
      var windPenalty = hum === 'high' ? -5 : (hum === 'medium' ? -2 : 0);
      if (layers.shell && hum === 'high') {
        windPenalty += 4; // Shell chắn gió ẩm hiệu quả
      }
      var exBonus = ex === 'high' ? 7 : (ex === 'medium' ? 3 : -2);
      var layerBonus = (layers.base ? 3 : 0) + (layers.mid ? 7 : 0) + (layers.shell ? 4 : 0);
      var effectiveTemp = Math.round(ambient + windPenalty + exBonus + layerBonus);

      // Cập nhật thanh nhiệt kế cảm nhận (-10°C..42°C -> 0..100%)
      var pct = Math.max(5, Math.min(100, Math.round(((effectiveTemp + 10) / 52) * 100)));
      var thermoColor = '#38bdf8';
      if (effectiveTemp >= 14 && effectiveTemp <= 24) {
        thermoColor = '#10b981';
      } else if (effectiveTemp > 24) {
        thermoColor = effectiveTemp > 28 ? '#ef4444' : '#f97316';
      }
      if (thermoValEl) thermoValEl.textContent = effectiveTemp + '°C';
      if (thermoFillEl) {
        thermoFillEl.style.width = pct + '%';
        thermoFillEl.style.background = thermoColor;
      }

      // Cập nhật nền thời tiết SVG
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

      // Cảnh báo thông minh & hiệu ứng nhân vật
      var overheated = effectiveTemp > 25 || (layers.shell && ambient >= 22 && ex === 'high');
      var hypothermic = effectiveTemp < 5;

      if (hikerBodyEl) hikerBodyEl.classList.toggle('is-shivering', hypothermic);
      if (fxBreathEl) fxBreathEl.classList.toggle('is-on', hypothermic || ambient <= 4);
      if (fxSweatEl) fxSweatEl.classList.toggle('is-on', overheated);

      if (alertEl) {
        alertEl.classList.remove('is-cold', 'is-ideal', 'is-hot');
        if (hypothermic) {
          alertEl.classList.add('is-cold');
          var need = [];
          if (!layers.base) need.push('Base Layer');
          if (!layers.mid) need.push('Mid Layer (Nỉ/Lông vũ)');
          if (!layers.shell) need.push('Outer Shell');
          alertEl.innerHTML = '<strong>❄️ Nguy cơ hạ thân nhiệt (Cảm nhận ' + esc(effectiveTemp) + '°C)</strong>' +
            (need.length ? 'Nên bật thêm: ' + esc(need.join(', ')) + ' để giữ ấm an toàn.' : 'Đã bật đủ 3 lớp — nên kết hợp găng tay & mũ giữ nhiệt.');
        } else if (overheated) {
          alertEl.classList.add('is-hot');
          alertEl.innerHTML = '<strong>🔥 Cảnh báo quá nhiệt / bí ẩm (Cảm nhận ' + esc(effectiveTemp) + '°C)</strong>' +
            (layers.shell ? 'Nên tắt bớt Outer Shell hoặc Mid Layer để thoát mồ hôi nhanh hơn.' : 'Nên cởi bớt lớp giữ nhiệt và bù nước điện giải.');
        } else if (effectiveTemp >= 14 && effectiveTemp <= 24) {
          alertEl.classList.add('is-ideal');
          alertEl.innerHTML = '<strong>✅ Trạng thái lý tưởng (Cảm nhận ' + esc(effectiveTemp) + '°C)</strong>Cấu hình lớp áo cân bằng, giữ ấm tốt mà không bị bí mồ hôi.';
        } else {
          alertEl.classList.add('is-cold');
          alertEl.innerHTML = '<strong>🌬️ Hơi se lạnh (Cảm nhận ' + esc(effectiveTemp) + '°C)</strong>Có thể giữ Base + Mid hoặc khoác thêm Shell khi dừng nghỉ đón gió.';
        }
      }

      // 4 Thẻ gợi ý sản phẩm + Size
      var baseTxt = ambient <= 5 ? 'Áo giữ nhiệt Merino 200–250g/m² (tránh Cotton)' : 'Áo thể thao thoát ẩm nhanh Polyester / Merino mỏng';
      var midTxt = ambient <= 0 ? 'Áo lông vũ 700–800 Fill + Nỉ Fleece' : (ambient <= 15 ? 'Áo nỉ Fleece giữ ấm vừa phải' : 'Không cần Mid Layer khi đang leo dốc');
      var shellTxt = (hum === 'high' || ambient <= 10) ? 'Áo khoác chống bão / mưa Gore-Tex' : 'Áo gió siêu nhẹ thoáng khí';
      var size = (w < 56 && h < 165) ? 'Size S' : ((w < 68 && h < 174) ? 'Size M' : ((w < 80 && h < 182) ? 'Size L' : 'Size XL'));
      var shoeNote = ex === 'high' ? 'Cộng +0.5 đến +1 size giày tránh kích mũi khi xuống dốc.' : 'Chọn vừa khít gót, dư ~1 cm mũi chân.';

      if (outEl) {
        outEl.innerHTML =
          '<div class="sp-lab-layer-box"><strong>1. Base Layer (Trong cùng)</strong><p>' + esc(baseTxt) + '</p></div>' +
          '<div class="sp-lab-layer-box"><strong>2. Mid Layer (Giữ nhiệt)</strong><p>' + esc(midTxt) + '</p></div>' +
          '<div class="sp-lab-layer-box"><strong>3. Outer Shell (Chống gió/mưa)</strong><p>' + esc(shellTxt) + '</p><a class="sp-lab-btn-secondary" href="' + esc(links.shell || '/cua-hang/') + '">Xem áo khoác Gore-Tex →</a></div>' +
          '<div class="sp-lab-layer-box"><strong>4. Gợi ý Size &amp; Giày/Đai</strong><p>Áo/Đai: <strong>' + esc(size) + '</strong> (' + esc(h) + 'cm / ' + esc(w) + 'kg). ' + esc(shoeNote) + '</p><a class="sp-lab-btn-secondary" href="' + esc(links.boots || '/cua-hang/') + '">Xem giày &amp; đai →</a></div>';
      }
    }

    function toggleLayer(name) {
      if (!name || typeof layers[name] === 'undefined') return;
      layers[name] = !layers[name];
      syncLayerUI();
      renderSimulation();
    }

    app.querySelectorAll('.summitpro_lab_layer_btn').forEach(function (btn) {
      btn.addEventListener('click', function () {
        toggleLayer(btn.getAttribute('data-layer'));
      });
    });

    ['base', 'mid', 'shell'].forEach(function (k) {
      var el = document.getElementById('sp-lay-svg-' + k);
      if (el) {
        el.addEventListener('click', function () {
          toggleLayer(k);
        });
      }
    });

    [tempEl, humEl, exEl].forEach(function (el) {
      if (!el) return;
      el.addEventListener('input', function () {
        var amb = parseInt(tempEl ? tempEl.value : '8', 10) || 8;
        autoSuggestLayers(amb, humEl ? humEl.value : 'high', exEl ? exEl.value : 'medium');
        renderSimulation();
      });
      el.addEventListener('change', function () {
        var amb = parseInt(tempEl ? tempEl.value : '8', 10) || 8;
        autoSuggestLayers(amb, humEl ? humEl.value : 'high', exEl ? exEl.value : 'medium');
        renderSimulation();
      });
    });

    [hEl, wEl].forEach(function (el) {
      if (el) el.addEventListener('input', renderSimulation);
    });

    autoSuggestLayers(8, 'high', 'medium');
    renderSimulation();
  }

  document.addEventListener('DOMContentLoaded', function () {
    try { initSummitProLayeringSim(); } catch (e) {}
  });
})();
