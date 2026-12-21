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

    var cfg = window.summitProLabConfig || {};
    var tempEl = document.getElementById('sp-lay-temp');
    var tempVal = document.getElementById('sp-lay-temp-val');
    var humEl = document.getElementById('sp-lay-humidity');
    var exEl = document.getElementById('sp-lay-exertion');
    var hEl = document.getElementById('sp-lay-height');
    var wEl = document.getElementById('sp-lay-weight');
    var euEl = document.getElementById('sp-lay-shoe-eu');
    var resetBtn = document.getElementById('sp-lay-reset-btn');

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
    var listEl = document.getElementById('sp-lay-product-list');
    var fitSumEl = document.getElementById('sp-lay-fit-summary');
    var fitListEl = document.getElementById('sp-lay-fit-products');

    var layers = { base: true, mid: false, shell: false };
    var catalog = {};
    try {
      catalog = JSON.parse(app.getAttribute('data-catalog') || '{}');
    } catch (e) {}

    function getRecommendedSizes() {
      var h = parseInt(hEl ? hEl.value : '170', 10) || 170;
      var w = parseInt(wEl ? wEl.value : '64', 10) || 64;
      var eu = parseInt(euEl ? euEl.value : '40', 10) || 40;
      var ex = exEl ? exEl.value : 'medium';

      var apparelSize = 'M';
      if (w < 55 && h < 164) apparelSize = 'S';
      else if (w < 68 && h < 174) apparelSize = 'M';
      else if (w < 79 && h < 181) apparelSize = 'L';
      else if (w < 90 && h < 188) apparelSize = 'XL';
      else apparelSize = 'XXL';

      var harnessSize = apparelSize === 'XXL' ? 'XL' : apparelSize;
      var shoeEu = ex === 'high' ? Math.min(44, eu + 1) : eu;

      return { apparel: apparelSize, harness: harnessSize, shoe: String(shoeEu), baseEu: eu };
    }

    function autoSuggestLayers(ambient, hum, ex) {
      layers.base = true;
      if (ambient > 25) {
        layers.mid = false;
        layers.shell = false;
      } else if (ambient >= 12) {
        layers.mid = ex === 'low';
        layers.shell = hum === 'high' || ex === 'low';
      } else {
        layers.mid = true;
        layers.shell = true;
      }
    }

    function syncSvgCharacter(ambient, hum, effectiveTemp, isHotWarn) {
      var bEl = document.getElementById('sp-lay-svg-base');
      var mEl = document.getElementById('sp-lay-svg-mid');
      var sEl = document.getElementById('sp-lay-svg-shell');
      var bSleeves = document.getElementById('sp-lay-base-sleeves');

      if (bEl) bEl.classList.toggle('is-off', !layers.base);
      if (mEl) mEl.classList.toggle('is-off', !layers.mid);
      if (sEl) sEl.classList.toggle('is-off', !layers.shell);
      if (bSleeves) bSleeves.style.display = ambient > 22 ? 'none' : '';

      var pShort = document.getElementById('sp-lay-svg-pants-short');
      var pLong = document.getElementById('sp-lay-svg-pants-long');
      var pTherm = document.getElementById('sp-lay-svg-pants-therm');
      if (pShort) pShort.style.display = ambient > 25 ? '' : 'none';
      if (pLong) pLong.style.display = (ambient >= 12 && ambient <= 25) ? '' : 'none';
      if (pTherm) pTherm.style.display = ambient < 12 ? '' : 'none';

      var sunHat = document.getElementById('sp-lay-svg-sunhat');
      var glasses = document.getElementById('sp-lay-svg-glasses');
      var beanie = document.getElementById('sp-lay-svg-beanie');
      var gloves = document.getElementById('sp-lay-svg-gloves');
      if (sunHat) sunHat.style.display = ambient > 25 ? '' : 'none';
      if (glasses) glasses.style.display = ambient > 25 ? '' : 'none';
      if (beanie) beanie.style.display = ambient < 12 ? '' : 'none';
      if (gloves) gloves.style.display = ambient < 12 ? '' : 'none';

      if (stageEl) {
        stageEl.classList.toggle('is-weather-cold', ambient < 10);
        stageEl.classList.toggle('is-weather-ideal', ambient >= 14 && ambient <= 24);
        stageEl.classList.toggle('is-weather-hot', ambient > 25);
      }
      if (fxSnowEl) {
        fxSnowEl.style.display = ambient < 6 ? '' : 'none';
        fxSnowEl.classList.toggle('is-on', ambient < 6);
      }
      if (fxWindEl) fxWindEl.style.display = (hum === 'high' || ambient < 12) ? '' : 'none';
      if (fxSunEl) fxSunEl.style.display = (ambient >= 22 && hum !== 'high') ? '' : 'none';

      if (hikerBodyEl) hikerBodyEl.classList.toggle('is-shivering', effectiveTemp < 5);
      if (fxBreathEl) fxBreathEl.classList.toggle('is-on', effectiveTemp < 10);
      if (fxSweatEl) fxSweatEl.classList.toggle('is-on', isHotWarn);
    }

    function buildProductCard(prod, roleLabel, recSize, toggleKey) {
      if (!prod) return '';
      var sizes = Array.isArray(prod.sizes) ? prod.sizes : [];
      var selectedSize = sizes.indexOf(recSize) !== -1 ? recSize : (sizes[0] || '');
      var viewUrl = prod.url || '/cua-hang/';
      if (prod.is_var && selectedSize) {
        viewUrl += (viewUrl.indexOf('?') === -1 ? '?' : '&') + 'attribute_pa_size=' + encodeURIComponent(selectedSize.toLowerCase());
      }

      var sizeSelectHtml = '';
      if (sizes.length > 0) {
        sizeSelectHtml = '<select class="summitpro_lab_size_select" aria-label="Chọn size">' +
          sizes.map(function (sz) {
            var isRec = sz === recSize;
            return '<option value="' + esc(sz) + '"' + (sz === selectedSize ? ' selected' : '') + '>' + esc(sz) + (isRec ? ' ★' : '') + '</option>';
          }).join('') +
        '</select>';
      }

      var toggleHtml = '';
      if (toggleKey) {
        var isOn = !!layers[toggleKey];
        toggleHtml = '<button type="button" class="summitpro_lab_toggle_pill ' + (isOn ? 'is-on' : '') + '" data-toggle-layer="' + esc(toggleKey) + '">' + (isOn ? 'Bật' : 'Tắt') + '</button>';
      }

      return '<div class="summitpro_lab_prod_card" data-pid="' + esc(prod.id) + '" data-base-url="' + esc(prod.url) + '" data-vars="' + esc(JSON.stringify(prod.vars || {})) + '">' +
        '<div class="summitpro_lab_prod_left">' +
          '<img class="summitpro_lab_prod_thumb" src="' + esc(prod.image) + '" alt="' + esc(prod.name) + '" loading="lazy">' +
          '<div class="summitpro_lab_prod_info">' +
            '<div class="summitpro_lab_prod_slot">' + esc(roleLabel) + '</div>' +
            '<div class="summitpro_lab_prod_title">' + esc(prod.name) + '</div>' +
            '<div class="summitpro_lab_prod_meta">' + esc(prod.price_html) + (prod.std ? ' • ' + esc(prod.std) : '') + '</div>' +
          '</div>' +
        '</div>' +
        '<div class="summitpro_lab_prod_right">' +
          toggleHtml +
          sizeSelectHtml +
          '<a class="summitpro_lab_btn_view" href="' + esc(viewUrl) + '">Xem →</a>' +
          '<button type="button" class="summitpro_lab_btn_cart">Thêm giỏ</button>' +
        '</div>' +
      '</div>';
    }

    function renderAll() {
      var ambient = parseInt(tempEl ? tempEl.value : '20', 10);
      if (isNaN(ambient)) ambient = 20;
      var hum = humEl ? humEl.value : 'medium';
      var ex = exEl ? exEl.value : 'medium';
      if (tempVal) tempVal.textContent = ambient + '°C';

      var windPenalty = hum === 'high' ? -5 : (hum === 'medium' ? -2 : 0);
      if (layers.shell && hum === 'high') windPenalty += 4;
      var exBonus = ex === 'high' ? 7 : (ex === 'medium' ? 3 : -2);
      var layerBonus = (layers.base ? 3 : 0) + (layers.mid ? 7 : 0) + (layers.shell ? 4 : 0);
      var effectiveTemp = Math.round(ambient + windPenalty + exBonus + layerBonus);

      var pct = Math.max(5, Math.min(100, Math.round(((effectiveTemp + 10) / 52) * 100)));
      var thermoColor = '#38bdf8';
      if (effectiveTemp >= 14 && effectiveTemp <= 24) thermoColor = '#10b981';
      else if (effectiveTemp > 24) thermoColor = effectiveTemp > 28 ? '#ef4444' : '#f97316';

      if (thermoValEl) thermoValEl.textContent = effectiveTemp + '°C';
      if (thermoFillEl) {
        thermoFillEl.style.width = pct + '%';
        thermoFillEl.style.background = thermoColor;
      }

      var isColdWarn = effectiveTemp < 10;
      var isHotWarn = effectiveTemp > 28 || (layers.shell && ambient >= 22 && ex === 'high');
      syncSvgCharacter(ambient, hum, effectiveTemp, isHotWarn);

      if (alertEl) {
        alertEl.classList.remove('is-cold-warn', 'is-hot-warn');
        if (isColdWarn) {
          alertEl.classList.add('is-cold-warn');
          alertEl.innerHTML = '<strong>❄️ Cảnh báo lạnh (' + esc(effectiveTemp) + '°C):</strong> Nguy cơ mất nhiệt — nên bật đủ Base + Mid + Outer Shell và phụ kiện giữ ấm.';
        } else if (isHotWarn) {
          alertEl.classList.add('is-hot-warn');
          alertEl.innerHTML = '<strong>🔥 Cảnh báo quá nhiệt / bí ẩm (' + esc(effectiveTemp) + '°C):</strong> Nên tắt bớt Outer Shell / Mid Layer và bổ sung nước điện giải.';
        } else {
          alertEl.innerHTML = '<strong>✅ Trạng thái thoải mái (' + esc(effectiveTemp) + '°C):</strong> Cấu hình trang phục cân bằng với cường độ vận động.';
        }
      }

      var rec = getRecommendedSizes();

      // Danh sách vật dụng đề xuất theo 3 ngưỡng nhiệt độ
      if (listEl) {
        var html = '';
        html += buildProductCard(catalog.base, 'Áo Base Layer', rec.apparel, 'base');
        if (ambient <= 24 || layers.mid) {
          html += buildProductCard(catalog.mid, 'Áo Mid Layer (Giữ nhiệt)', rec.apparel, 'mid');
        }
        if (ambient <= 24 || hum === 'high' || layers.shell) {
          html += buildProductCard(catalog.shell, 'Áo Outer Shell (Chắn gió/mưa)', rec.apparel, 'shell');
        }
        if (ambient < 12) {
          html += buildProductCard(catalog.pants_therm, 'Quần giữ nhiệt / chống gió', rec.apparel, null);
          html += buildProductCard(catalog.shoe_high, 'Giày cổ cao Gore-Tex', rec.shoe, null);
          html += buildProductCard(catalog.sock, 'Tất len Merino dày', '', null);
          html += buildProductCard(catalog.beanie, 'Mũ len giữ nhiệt', '', null);
          html += buildProductCard(catalog.gloves, 'Găng tay giữ nhiệt', '', null);
        } else if (ambient <= 25) {
          html += buildProductCard(catalog.pants_trek, 'Quần trekking co giãn', rec.apparel, null);
          html += buildProductCard(catalog.shoe_mid, 'Giày cổ lửng bám bùn', rec.shoe, null);
          html += buildProductCard(catalog.poles, 'Gậy trekking hỗ trợ dốc', '', null);
        } else {
          html += buildProductCard(catalog.pants_trek, 'Quần trekking nhanh khô', rec.apparel, null);
          html += buildProductCard(catalog.shoe_low, 'Giày cổ thấp thoáng khí', rec.shoe, null);
          html += buildProductCard(catalog.hat_sun, 'Mũ rộng vành chống nắng', '', null);
          html += buildProductCard(catalog.sunglasses, 'Kính râm chống tia UV', '', null);
        }
        listEl.innerHTML = html;
      }

      // Tab 2: Size & Bảo hộ
      if (fitSumEl) {
        var slopeNote = ex === 'high' ? ' (đã cộng +1 EU cho leo dốc gắt)' : ' (vừa vặn tiêu chuẩn)';
        fitSumEl.innerHTML = '<strong>Size khuyến nghị theo chỉ số cơ thể:</strong> Áo/Quần <strong>' + esc(rec.apparel) + '</strong> &bull; Đai an toàn <strong>' + esc(rec.harness) + '</strong> &bull; Giày EU <strong>' + esc(rec.shoe) + '</strong>' + esc(slopeNote);
      }
      if (fitListEl) {
        var fHtml = '';
        fHtml += buildProductCard(catalog.base, 'Áo Base Layer', rec.apparel, null);
        fHtml += buildProductCard(catalog.shell, 'Áo khoác Gore-Tex', rec.apparel, null);
        fHtml += buildProductCard(catalog.pants_trek, 'Quần trekking', rec.apparel, null);
        fHtml += buildProductCard(ambient < 12 ? catalog.shoe_high : catalog.shoe_mid, 'Giày leo núi', rec.shoe, null);
        fHtml += buildProductCard(catalog.harness, 'Đai an toàn UIAA/CE', rec.harness, null);
        fitListEl.innerHTML = fHtml;
      }
    }

    function bindCardInteractions(container) {
      if (!container) return;

      container.addEventListener('change', function (e) {
        var sel = e.target.closest('.summitpro_lab_size_select');
        if (!sel) return;
        var card = sel.closest('.summitpro_lab_prod_card');
        if (!card) return;
        var viewLink = card.querySelector('.summitpro_lab_btn_view');
        var baseUrl = card.getAttribute('data-base-url') || '';
        if (viewLink && baseUrl) {
          viewLink.href = baseUrl + (baseUrl.indexOf('?') === -1 ? '?' : '&') + 'attribute_pa_size=' + encodeURIComponent(sel.value.toLowerCase());
        }
      });

      container.addEventListener('click', function (e) {
        var tog = e.target.closest('.summitpro_lab_toggle_pill');
        if (tog) {
          var key = tog.getAttribute('data-toggle-layer');
          if (key && typeof layers[key] !== 'undefined') {
            layers[key] = !layers[key];
            renderAll();
          }
          return;
        }

        var cartBtn = e.target.closest('.summitpro_lab_btn_cart');
        if (cartBtn) {
          var card = cartBtn.closest('.summitpro_lab_prod_card');
          if (!card) return;
          var pid = card.getAttribute('data-pid');
          var sel = card.querySelector('.summitpro_lab_size_select');
          var sizeVal = sel ? sel.value : '';
          var vars = {};
          try { vars = JSON.parse(card.getAttribute('data-vars') || '{}'); } catch (err) {}
          var vid = sizeVal ? (vars[sizeVal.toLowerCase()] || 0) : 0;

          cartBtn.disabled = true;
          cartBtn.textContent = 'Đang thêm...';

          var body = new URLSearchParams();
          body.append('action', 'summitpro_lab_add_single');
          body.append('nonce', cfg.ajaxNonce || '');
          body.append('product_id', pid);
          body.append('variation_id', vid);
          body.append('size', sizeVal);

          fetch(cfg.ajaxUrl || '/wp-admin/admin-ajax.php', {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
            body: body.toString()
          })
          .then(function (r) { return r.json(); })
          .then(function (res) {
            cartBtn.disabled = false;
            if (res && res.success) {
              cartBtn.textContent = '✓ Đã thêm';
              setTimeout(function () { cartBtn.textContent = 'Thêm giỏ'; }, 2200);
            } else {
              cartBtn.textContent = 'Thử lại';
            }
          })
          .catch(function () {
            cartBtn.disabled = false;
            cartBtn.textContent = 'Lỗi mạng';
          });
        }
      });
    }

    bindCardInteractions(listEl);
    bindCardInteractions(fitListEl);

    ['base', 'mid', 'shell'].forEach(function (k) {
      var el = document.getElementById('sp-lay-svg-' + k);
      if (el) {
        el.addEventListener('click', function () {
          layers[k] = !layers[k];
          renderAll();
        });
      }
    });

    if (resetBtn) {
      resetBtn.addEventListener('click', function () {
        if (tempEl) tempEl.value = 20;
        if (humEl) humEl.value = 'medium';
        if (exEl) exEl.value = 'medium';
        autoSuggestLayers(20, 'medium', 'medium');
        renderAll();
      });
    }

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
        var amb = parseInt(tempEl ? tempEl.value : '20', 10) || 20;
        autoSuggestLayers(amb, humEl ? humEl.value : 'medium', exEl ? exEl.value : 'medium');
        renderAll();
      });
      el.addEventListener('change', function () {
        var amb = parseInt(tempEl ? tempEl.value : '20', 10) || 20;
        autoSuggestLayers(amb, humEl ? humEl.value : 'medium', exEl ? exEl.value : 'medium');
        renderAll();
      });
    });

    [hEl, wEl, euEl].forEach(function (el) {
      if (el) el.addEventListener('input', renderAll);
      if (el) el.addEventListener('change', renderAll);
    });

    autoSuggestLayers(20, 'medium', 'medium');
    renderAll();
  }

  document.addEventListener('DOMContentLoaded', function () {
    try { initSummitProLayeringSim(); } catch (e) {}
  });
})();
