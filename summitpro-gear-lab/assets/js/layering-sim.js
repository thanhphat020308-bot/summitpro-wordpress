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
    var footLenEl = document.getElementById('sp-lay-foot-len');
    var footWidthEl = document.getElementById('sp-lay-foot-width');
    var euWrapEl = document.getElementById('sp-lay-shoe-eu-wrap');
    var fitSearchEl = document.getElementById('sp-lay-fit-search');
    var resetBtn = document.getElementById('sp-lay-reset-btn');
    var autoBtn = document.getElementById('sp-lay-auto-btn');

    var stageEl = document.getElementById('sp-lay-svg-stage');
    var hikerBodyEl = document.getElementById('sp-lay-hiker-body');
    var fxSnowEl = document.getElementById('sp-lay-fx-snow');
    var fxWindEl = document.getElementById('sp-lay-fx-wind');
    var fxSunEl = document.getElementById('sp-lay-fx-sun');
    var fxBreathEl = document.getElementById('sp-lay-fx-breath');
    var fxSweatEl = document.getElementById('sp-lay-fx-sweat');

    var thermoValEl = document.getElementById('sp-lay-thermo-val');
    var thermoFillEl = document.getElementById('sp-lay-thermo-fill');
    var zoneUpperEl = document.getElementById('sp-lay-zone-upper');
    var zoneLowerEl = document.getElementById('sp-lay-zone-lower');
    var zoneFeetEl = document.getElementById('sp-lay-zone-feet');
    var alertEl = document.getElementById('sp-lay-alert');
    var listEl = document.getElementById('sp-lay-product-list');
    var fitSumEl = document.getElementById('sp-lay-fit-summary');
    var fitListEl = document.getElementById('sp-lay-fit-products');

    // Mặc định: nhân vật mặc áo phông + quần đùi + giày thường (tất cả trang bị chuyên dụng đang Cởi)
    var equipped = {
      base: false,
      mid: false,
      shell: false,
      pants: false,
      boots: false,
      sock: false,
      hat: false,
      gloves: false,
      glasses: false
    };

    var catalog = {};
    var allItems = [];
    try {
      catalog = JSON.parse(app.getAttribute('data-catalog') || '{}');
      allItems = JSON.parse(app.getAttribute('data-items') || '[]');
    } catch (e) {}

    var equippedIds = {};
    var currentFilter = 'all';
    var slotConflictMsg = '';
    var filterWrapEl = document.getElementById('sp-lay-cat-filters');

    var exclusiveSlotLabels = {
      boots: 'giày'
    };

    function findWornConflict(targetItem) {
      if (!targetItem || !targetItem.wear_slot || !exclusiveSlotLabels[targetItem.wear_slot]) {
        return null;
      }
      for (var i = 0; i < allItems.length; i++) {
        var it = allItems[i];
        if (equippedIds[it.id] && it.id !== targetItem.id && it.wear_slot === targetItem.wear_slot) {
          return it;
        }
      }
      return null;
    }

    function syncEquippedSlotsFromIds() {
      Object.keys(equipped).forEach(function (k) { equipped[k] = false; });
      allItems.forEach(function (item) {
        if (equippedIds[item.id] && item.wear_slot && typeof equipped[item.wear_slot] !== 'undefined') {
          equipped[item.wear_slot] = true;
        }
      });
    }

    function getRecommendedSizes() {
      var h = parseInt(hEl ? hEl.value : '170', 10) || 170;
      var w = parseInt(wEl ? wEl.value : '64', 10) || 64;
      var footLen = parseFloat(footLenEl ? footLenEl.value : '25.5') || 25.5;
      var footWidth = parseFloat(footWidthEl ? footWidthEl.value : '9.5') || 9.5;
      var ex = exEl ? exEl.value : 'medium';

      var apparelSize = 'M';
      if (w < 55 && h < 164) apparelSize = 'S';
      else if (w < 68 && h < 174) apparelSize = 'M';
      else if (w < 79 && h < 181) apparelSize = 'L';
      else if (w < 90 && h < 188) apparelSize = 'XL';
      else apparelSize = 'XXL';

      var harnessSize = apparelSize === 'XXL' ? 'XL' : apparelSize;

      // Tính cỡ giày EU tự động từ chiều dài & chiều rộng bàn chân (cm)
      var baseEu = Math.round((footLen + 1.5) * 1.5);
      var isWideFoot = footWidth >= 10.2 || (footLen > 0 && (footWidth / footLen) >= 0.40);
      var widthBonus = isWideFoot ? 1 : 0;
      var slopeBonus = ex === 'high' ? 1 : 0;
      var shoeEu = Math.min(44, Math.max(37, baseEu + widthBonus + slopeBonus));

      return {
        apparel: apparelSize,
        harness: harnessSize,
        shoe: String(shoeEu),
        footLen: footLen,
        footWidth: footWidth,
        isWideFoot: isWideFoot
      };
    }

    function applyRecommendedOutfit(ambient, hum, ex) {
      equipped.base = true;
      equipped.pants = ambient <= 25;
      equipped.boots = true;
      equipped.sock = ambient < 15;
      equipped.gloves = ambient < 12;
      if (ambient > 25) {
        equipped.mid = false;
        equipped.shell = false;
        equipped.hat = true;
        equipped.glasses = true;
      } else if (ambient >= 12) {
        equipped.mid = ex === 'low';
        equipped.shell = hum === 'high' || ex === 'low';
        equipped.hat = false;
        equipped.glasses = false;
      } else {
        equipped.mid = true;
        equipped.shell = true;
        equipped.hat = true;
        equipped.glasses = false;
      }
    }

    function resetCasualOutfit() {
      equippedIds = {};
      slotConflictMsg = '';
      Object.keys(equipped).forEach(function (k) { equipped[k] = false; });
    }

    function syncSvgCharacter(ambient, hum, bodyTemp, isHotWarn, isColdWarn) {
      var casualTee = document.getElementById('sp-lay-casual-tee');
      var casualShorts = document.getElementById('sp-lay-casual-shorts');
      var casualShoes = document.getElementById('sp-lay-casual-shoes');

      var bEl = document.getElementById('sp-lay-svg-base');
      var mEl = document.getElementById('sp-lay-svg-mid');
      var sEl = document.getElementById('sp-lay-svg-shell');
      var bSleeves = document.getElementById('sp-lay-base-sleeves');

      var hasAnyTop = equipped.base || equipped.mid || equipped.shell;
      if (casualTee) casualTee.style.display = hasAnyTop ? 'none' : '';
      if (casualShorts) casualShorts.style.display = equipped.pants ? 'none' : '';
      if (casualShoes) casualShoes.style.display = equipped.boots ? 'none' : '';

      if (bEl) { bEl.style.display = equipped.base ? '' : 'none'; bEl.classList.remove('is-off'); }
      if (mEl) { mEl.style.display = equipped.mid ? '' : 'none'; mEl.classList.remove('is-off'); }
      if (sEl) { sEl.style.display = equipped.shell ? '' : 'none'; sEl.classList.remove('is-off'); }
      if (bSleeves) bSleeves.style.display = ambient > 22 ? 'none' : '';

      var pLong = document.getElementById('sp-lay-svg-pants-long');
      var pTherm = document.getElementById('sp-lay-svg-pants-therm');
      if (pLong) pLong.style.display = (equipped.pants && ambient >= 12) ? '' : 'none';
      if (pTherm) pTherm.style.display = (equipped.pants && ambient < 12) ? '' : 'none';

      var sockEl = document.getElementById('sp-lay-svg-sock');
      var bootsEl = document.getElementById('sp-lay-svg-boots');
      if (sockEl) sockEl.style.display = equipped.sock ? '' : 'none';
      if (bootsEl) bootsEl.style.display = equipped.boots ? '' : 'none';

      var sunHat = document.getElementById('sp-lay-svg-sunhat');
      var beanie = document.getElementById('sp-lay-svg-beanie');
      var glasses = document.getElementById('sp-lay-svg-glasses');
      var gloves = document.getElementById('sp-lay-svg-gloves');
      if (sunHat) sunHat.style.display = (equipped.hat && ambient > 18) ? '' : 'none';
      if (beanie) beanie.style.display = (equipped.hat && ambient <= 18) ? '' : 'none';
      if (glasses) glasses.style.display = equipped.glasses ? '' : 'none';
      if (gloves) gloves.style.display = equipped.gloves ? '' : 'none';

      if (stageEl) {
        stageEl.classList.toggle('is-weather-cold', isColdWarn || ambient < 12);
        stageEl.classList.toggle('is-weather-ideal', !isColdWarn && !isHotWarn && ambient >= 12 && ambient <= 25);
        stageEl.classList.toggle('is-weather-hot', isHotWarn || ambient > 25);
      }
      if (fxSnowEl) {
        fxSnowEl.style.display = ambient < 10 ? '' : 'none';
        fxSnowEl.classList.toggle('is-on', ambient < 10);
      }
      if (fxWindEl) fxWindEl.style.display = (hum === 'high' || ambient < 12) ? '' : 'none';
      if (fxSunEl) fxSunEl.style.display = (ambient >= 22 && hum !== 'high') ? '' : 'none';

      if (hikerBodyEl) hikerBodyEl.classList.toggle('is-shivering', bodyTemp < 8);
      if (fxBreathEl) fxBreathEl.classList.toggle('is-on', bodyTemp < 12 || ambient < 8);
      if (fxSweatEl) fxSweatEl.classList.toggle('is-on', isHotWarn);
    }

    function buildProductCard(prod, roleLabel, recSize, wearKey, sizeHint) {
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

      var wearHtml = '';
      if (wearKey) {
        var isWearing = prod.id ? !!equippedIds[prod.id] : !!equipped[wearKey];
        var attrStr = prod.id ? 'data-wear-pid="' + esc(prod.id) + '"' : 'data-wear-slot="' + esc(wearKey) + '"';
        wearHtml = '<button type="button" class="summitpro_lab_toggle_pill ' + (isWearing ? 'is-on' : '') + '" ' + attrStr + '>' + (isWearing ? 'Cởi' : 'Mặc') + '</button>';
      }

      var warmthBadge = prod.warmth_label ? '<span class="summitpro_lab_warmth_tag">' + esc(prod.warmth_label) + '</span>' : '';
      var ratingHtml = (prod.rating > 0 && prod.review_count > 0)
        ? ' • <span class="summitpro_lab_stars">★ ' + esc(Number(prod.rating).toFixed(1)) + '</span> (' + esc(prod.review_count) + ')'
        : '';
      var hintHtml = sizeHint ? '<div class="summitpro_lab_prod_hint">👉 ' + esc(sizeHint) + '</div>' : '';

      return '<div class="summitpro_lab_prod_card" data-pid="' + esc(prod.id) + '" data-base-url="' + esc(prod.url) + '" data-vars="' + esc(JSON.stringify(prod.vars || {})) + '">' +
        '<div class="summitpro_lab_prod_left">' +
          '<a class="summitpro_lab_prod_link" href="' + esc(viewUrl) + '">' +
            '<img class="summitpro_lab_prod_thumb" src="' + esc(prod.image) + '" alt="' + esc(prod.name) + '" loading="lazy">' +
          '</a>' +
          '<div class="summitpro_lab_prod_info">' +
            '<div class="summitpro_lab_prod_slot">' + esc(roleLabel) + '</div>' +
            '<a class="summitpro_lab_prod_link" href="' + esc(viewUrl) + '"><div class="summitpro_lab_prod_title">' + esc(prod.name) + '</div></a>' +
            '<div class="summitpro_lab_prod_meta">' + esc(prod.price_html) + ratingHtml + (prod.std ? ' • ' + esc(prod.std) : '') + warmthBadge + '</div>' +
            hintHtml +
          '</div>' +
        '</div>' +
        '<div class="summitpro_lab_prod_right">' +
          wearHtml +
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

      syncEquippedSlotsFromIds();

      // Cộng dồn hệ số giữ ấm & chắn gió theo giá tiền/loại của từng món đang Mặc
      var upperWarmth = 0;
      var lowerWarmth = 0;
      var feetWarmth = 0;
      var upperWindBlock = 0;
      var lowerWindBlock = 0;
      var feetWindBlock = 0;
      var wornCount = 0;
      var wornWarmNames = [];

      allItems.forEach(function (item) {
        if (!equippedIds[item.id]) return;
        wornCount++;
        var wVal = Number(item.warmth) || 0;
        var wb = Number(item.wind_block) || 0;
        if (wVal > 0 || wb >= 0.35) {
          wornWarmNames.push(item.name);
        }
        if (item.zone === 'upper') {
          upperWarmth += wVal;
          upperWindBlock = Math.min(0.9, upperWindBlock + wb);
        } else if (item.zone === 'lower') {
          lowerWarmth += wVal;
          lowerWindBlock = Math.min(0.85, lowerWindBlock + wb);
        } else if (item.zone === 'feet') {
          feetWarmth += wVal;
          feetWindBlock = Math.min(0.85, feetWindBlock + wb);
        }
      });

      var isNormalBand = ambient >= 24 && ambient <= 30;
      var upperTemp = 22;
      var lowerTemp = 22;
      var feetTemp = 21;

      if (isNormalBand && wornCount === 0) {
        // Vùng bình thường 24°C - 30°C mặc định (áo phông + quần đùi): ổn định trong vùng xanh an toàn
        var bandBase = Math.min(25, Math.max(20, Math.round(21 + (ambient - 24) * 0.65 + (hum === 'high' ? -1 : 0))));
        upperTemp = bandBase;
        lowerTemp = bandBase;
        feetTemp = bandBase - 1;
      } else {
        var windPenalty = hum === 'high' ? -5 : (hum === 'medium' ? -2 : 0);
        var upperWind = Math.round(windPenalty * (1 - upperWindBlock));
        var lowerWind = Math.round(windPenalty * (1 - lowerWindBlock));
        var feetWind = Math.round(windPenalty * (1 - feetWindBlock));
        var exBonus = ex === 'high' ? 6 : (ex === 'medium' ? 2 : -2);
        var baseAmbient = isNormalBand ? Math.min(25, Math.max(21, Math.round(21 + (ambient - 24) * 0.65))) : ambient;
        var hasTopAndBottom = (equipped.base || equipped.mid || equipped.shell) && equipped.pants;
        var comboWarmthBonus = hasTopAndBottom ? 2 : 0;

        upperTemp = Math.round(baseAmbient + upperWind + (isNormalBand ? (ex === 'high' ? 2 : 0) : exBonus) + upperWarmth + comboWarmthBonus);
        lowerTemp = Math.round(baseAmbient + lowerWind + (isNormalBand ? 0 : Math.round(exBonus * 0.7)) + lowerWarmth + comboWarmthBonus);
        feetTemp = Math.round(baseAmbient + feetWind + (isNormalBand ? 0 : Math.round(exBonus * 0.4)) + feetWarmth);
      }

      var bodyTemp = Math.round(upperTemp * 0.5 + lowerTemp * 0.3 + feetTemp * 0.2);

      function updateZonePill(el, label, tempVal) {
        if (!el) return;
        el.textContent = label + ': ' + tempVal + '°C';
        el.classList.remove('is-cold', 'is-ok', 'is-hot');
        if (tempVal < 14) el.classList.add('is-cold');
        else if (tempVal <= 26) el.classList.add('is-ok');
        else el.classList.add('is-hot');
      }
      updateZonePill(zoneUpperEl, 'Thân trên', upperTemp);
      updateZonePill(zoneLowerEl, 'Thân dưới', lowerTemp);
      updateZonePill(zoneFeetEl, 'Bàn chân', feetTemp);

      var pct = Math.max(4, Math.min(100, Math.round(((bodyTemp + 80) / 130) * 100)));
      var thermoColor = '#38bdf8';
      if (bodyTemp >= 14 && bodyTemp <= 26 && lowerTemp >= 14 && feetTemp >= 14) thermoColor = '#10b981';
      else if (bodyTemp > 26 || upperTemp > 27) thermoColor = bodyTemp > 30 ? '#ef4444' : '#f97316';

      if (thermoValEl) thermoValEl.textContent = bodyTemp + '°C';
      if (thermoFillEl) {
        thermoFillEl.style.width = pct + '%';
        thermoFillEl.style.background = thermoColor;
      }

      var isUpperWarmLowerCold = upperTemp >= 15 && (lowerTemp < 14 || feetTemp < 14);
      var isLowerWarmUpperCold = (lowerTemp >= 15 || feetTemp >= 15) && upperTemp < 14;
      var isColdWarn = !(isNormalBand && wornCount === 0) && (upperTemp < 14 || lowerTemp < 14 || feetTemp < 14 || bodyTemp < 14);
      var isHotWarn = (isNormalBand && wornCount > 0 && (upperTemp > 26 || bodyTemp > 26 || upperWarmth > 0 || lowerWarmth > 0)) ||
        (!isNormalBand && (bodyTemp > 27 || upperTemp > 27 || ambient > 30));
      syncSvgCharacter(ambient, hum, bodyTemp, isHotWarn, isColdWarn);

      if (alertEl) {
        alertEl.classList.remove('is-cold-warn', 'is-hot-warn');
        var conflictBanner = slotConflictMsg
          ? '<div style="margin-bottom:6px;padding:6px 10px;border-radius:8px;background:rgba(245,158,11,0.22);border:1px solid rgba(245,158,11,0.6);color:#fde68a;"><strong>🚫 ' + esc(slotConflictMsg) + '</strong></div>'
          : '';
        if (slotConflictMsg) {
          alertEl.classList.add('is-hot-warn');
        }
        if (isHotWarn) {
          alertEl.classList.add('is-hot-warn');
          alertEl.innerHTML = conflictBanner + '<strong>🔥 Cảnh báo quá nhiệt / say nắng (Cảm nhận ' + esc(bodyTemp) + '°C):</strong> ' +
            (wornWarmNames.length
              ? 'Bạn đang mặc thêm (' + esc(wornWarmNames.slice(0, 3).join(', ')) + ') khiến thân trên lên ' + esc(upperTemp) + '°C. Hãy bấm <b>Cởi</b> bớt để thoát nhiệt.'
              : 'Thời tiết ngoài trời quá nóng (' + esc(ambient) + '°C), nên giữ trang phục siêu thoáng mát, tránh nắng gắt và bù nước điện giải.');
        } else if (isUpperWarmLowerCold) {
          alertEl.classList.add('is-cold-warn');
          var lowerMiss = [];
          if (!equipped.pants) lowerMiss.push('quần dài giữ nhiệt/trekking');
          if (!equipped.boots) lowerMiss.push('giày leo núi');
          if (!equipped.sock) lowerMiss.push('tất len Merino');
          alertEl.innerHTML = conflictBanner + '<strong>⚠️ Thân trên đang ấm (' + esc(upperTemp) + '°C), nhưng thân dưới (' + esc(lowerTemp) + '°C) &amp; bàn chân (' + esc(feetTemp) + '°C) vẫn bị lạnh!</strong> ' +
            (lowerMiss.length ? 'Hãy bấm <b>Mặc</b>: ' + esc(lowerMiss.join(', ')) + ' bên dưới.' : 'Nhiệt độ quá khắc nghiệt, cần bổ sung quần/giày giữ ấm chuyên dụng hơn.');
        } else if (isLowerWarmUpperCold) {
          alertEl.classList.add('is-cold-warn');
          var upperMiss = [];
          if (!equipped.base) upperMiss.push('áo giữ nhiệt Base');
          if (!equipped.mid) upperMiss.push('áo lông vũ Mid');
          if (!equipped.shell) upperMiss.push('áo khoác chống gió Shell');
          alertEl.innerHTML = conflictBanner + '<strong>⚠️ Thân dưới đã ổn (' + esc(lowerTemp) + '°C), nhưng thân trên vẫn lạnh (' + esc(upperTemp) + '°C)!</strong> ' +
            (upperMiss.length ? 'Hãy bấm <b>Mặc</b> thêm: ' + esc(upperMiss.join(', ')) + '.' : 'Cần thêm lớp áo giữ nhiệt cực hàn.');
        } else if (isColdWarn) {
          alertEl.classList.add('is-cold-warn');
          var needWear = [];
          if (!equipped.base) needWear.push('áo giữ nhiệt');
          if (!equipped.mid && ambient < 18) needWear.push('áo lông vũ/nỉ');
          if (!equipped.shell && (ambient < 15 || hum === 'high')) needWear.push('áo khoác chống gió');
          if (!equipped.pants) needWear.push('quần dài');
          if (!equipped.boots) needWear.push('giày leo núi');
          if (!equipped.sock && ambient < 16) needWear.push('tất len Merino');
          if (!equipped.hat && ambient < 12) needWear.push('mũ len');
          alertEl.innerHTML = conflictBanner + '<strong>❄️ Nguy cơ nhiễm lạnh (Thân trên ' + esc(upperTemp) + '°C • Thân dưới ' + esc(lowerTemp) + '°C • Chân ' + esc(feetTemp) + '°C):</strong> ' +
            (needWear.length ? 'Bạn đang mặc thiếu đồ cho mức ' + esc(ambient) + '°C. Hãy bấm <b>Mặc</b>: ' + esc(needWear.join(', ')) + '.' : 'Nhiệt độ cực hàn (' + esc(ambient) + '°C), vượt quá ngưỡng bảo vệ của bộ đồ hiện tại.');
        } else {
          alertEl.innerHTML = conflictBanner + '<strong>✅ Trạng thái bình thường / thoải mái (Cảm nhận ' + esc(bodyTemp) + '°C):</strong> Thân trên (' + esc(upperTemp) + '°C), thân dưới (' + esc(lowerTemp) + '°C) và bàn chân (' + esc(feetTemp) + '°C) đều đang ở ngưỡng an toàn.';
        }
      }

      var rec = getRecommendedSizes();

      if (listEl) {
        var groupOrder = { tops: 1, bottoms: 2, footwear: 3, accessories: 4 };
        var filteredItems = allItems.filter(function (item) {
          return currentFilter === 'all' || item.filter_group === currentFilter;
        }).sort(function (a, b) {
          return (groupOrder[a.filter_group] || 9) - (groupOrder[b.filter_group] || 9);
        });

        listEl.innerHTML = filteredItems.map(function (item) {
          var itemSize = '';
          if (item.filter_group === 'footwear') itemSize = rec.shoe;
          else if (item.filter_group === 'tops' || item.filter_group === 'bottoms') itemSize = rec.apparel;
          else if (item.role === 'Đai an toàn') itemSize = rec.harness;
          return buildProductCard(item, item.role, itemSize, item.wear_slot || null, '');
        }).join('');
      }

      if (fitSumEl || fitListEl) {
        renderFitTab(hEl, wEl, ex, rec);
      }
    }

    function normVi(str) {
      return String(str || '')
        .toLowerCase()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .replace(/đ/g, 'd');
    }

    var fitSlotMeta = {
      base: { group: 'apparel', role: 'Áo Base Layer giữ nhiệt', kw: 'ao base giu nhiet merino thun' },
      mid: { group: 'apparel', role: 'Áo Mid Layer lông vũ', kw: 'ao mid long vu am khoac' },
      shell: { group: 'apparel', role: 'Áo khoác chống bão Gore-Tex', kw: 'ao khoac gore tex shell chong nuoc gio' },
      pants_trek: { group: 'pants', role: 'Quần trekking nhanh khô', kw: 'quan trekking dai leo nui' },
      pants_therm: { group: 'pants', role: 'Quần giữ nhiệt lót nỉ', kw: 'quan giu nhiet lot ni am' },
      shoe_low: { group: 'shoe', role: 'Giày trekking cổ thấp', kw: 'giay trekking co thap leo nui' },
      shoe_mid: { group: 'shoe', role: 'Giày trekking cổ lửng', kw: 'giay trekking co lung bam da' },
      shoe_high: { group: 'shoe', role: 'Giày leo núi cổ cao GTX', kw: 'giay leo nui co cao gore tex' },
      sock: { group: 'shoe', role: 'Tất len Merino', kw: 'tat vo len merino giay' },
      harness: { group: 'harness', role: 'Đai an toàn bán thân', kw: 'dai an toan harness uiaa ce' },
      harness_full: { group: 'harness', role: 'Đai an toàn toàn thân', kw: 'dai an toan toan than petzl avao' },
      backpack: { group: 'backpack', role: 'Balo leo núi chuyên dụng', kw: 'balo tui deo lung osprey' },
      hat_sun: { group: 'gear', role: 'Mũ rộng vành chống nắng', kw: 'mu non rong vanh chong nang' },
      beanie: { group: 'gear', role: 'Mũ len giữ nhiệt', kw: 'mu non len giu nhiet' },
      gloves: { group: 'gear', role: 'Găng tay leo núi', kw: 'gang tay bao ho' },
      helmet: { group: 'gear', role: 'Mũ bảo hiểm leo núi', kw: 'mu bao hiem petzl uiaa' },
      sunglasses: { group: 'gear', role: 'Kính râm chống tia UV', kw: 'kinh mat ram uv' },
      poles: { group: 'gear', role: 'Gậy trekking hỗ trợ dốc', kw: 'gay trekking leo nui' }
    };

    function buildFitPool() {
      var pool = [];
      var seen = {};
      if (Array.isArray(allItems)) {
        allItems.forEach(function (item) {
          if (!item || !item.id || seen[item.id]) return;
          seen[item.id] = true;
          var n = normVi(item.name || '');
          var grp = 'gear';
          var kw = '';
          if (item.filter_group === 'tops' || /\bao\b/.test(n)) {
            grp = 'apparel';
            kw = 'ao base mid shell giu nhiet khoac long vu gore tex thun';
          } else if (item.filter_group === 'bottoms' || /\bquan\b/.test(n)) {
            grp = 'pants';
            kw = 'quan trekking leo nui giu nhiet lot ni dai short';
          } else if (item.filter_group === 'footwear' || /\bgiay\b|\btat\b|\bvo\b/.test(n)) {
            grp = 'shoe';
            kw = /\btat\b|\bvo\b/.test(n) ? 'tat vo len merino giay' : 'giay trekking leo nui boot';
          } else if (/\bdai\b|harness/.test(n)) {
            grp = 'harness';
            kw = 'dai an toan harness uiaa ce';
          } else if (/balo/.test(n)) {
            grp = 'backpack';
            kw = 'balo tui deo lung';
          }
          pool.push({
            key: 'item_' + item.id,
            prod: item,
            meta: {
              group: grp,
              role: item.role || 'Trang bị leo núi',
              kw: kw
            }
          });
        });
      }
      Object.keys(fitSlotMeta).forEach(function (slotKey) {
        var prod = catalog[slotKey];
        if (!prod || !prod.id || seen[prod.id]) return;
        seen[prod.id] = true;
        pool.push({
          key: slotKey,
          prod: prod,
          meta: fitSlotMeta[slotKey]
        });
      });
      return pool;
    }

    function renderFitTab(heightInput, weightInput, ex, rec) {
      var h = parseFloat(heightInput ? heightInput.value : '170') || 170;
      var w = parseFloat(weightInput ? weightInput.value : '64') || 64;
      var bmi = h > 0 ? (w / ((h / 100) * (h / 100))) : 22.1;

      var rawQuery = fitSearchEl ? fitSearchEl.value.trim() : '';
      var qNorm = normVi(rawQuery);
      var fitPool = buildFitPool();

      var matches = [];
      fitPool.forEach(function (entry) {
        var prod = entry.prod;
        var meta = entry.meta;
        if (!qNorm) {
          matches.push(entry);
          return;
        }
        var hay = normVi((prod.name || '') + ' ' + (prod.sku || '') + ' ' + (meta.role || '') + ' ' + (meta.kw || ''));
        var matched = false;
        if (qNorm.length <= 3) {
          var escQ = qNorm.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
          matched = new RegExp('(^|[\\s\\-_/])' + escQ + '($|[\\s\\-_/])').test(hay);
        } else {
          matched = hay.indexOf(qNorm) !== -1;
        }
        if (matched) {
          matches.push(entry);
        }
      });

      var isShoeQuery = qNorm.indexOf('giay') !== -1 || qNorm.indexOf('tat') !== -1 || qNorm.indexOf('vo') !== -1 ||
        matches.some(function (m) { return m.meta.group === 'shoe'; });
      if (euWrapEl) {
        euWrapEl.hidden = false;
      }

      var primaryGroup = 'apparel';
      if (qNorm.indexOf('giay') !== -1 || qNorm.indexOf('tat') !== -1) primaryGroup = 'shoe';
      else if (qNorm.indexOf('dai') !== -1 || qNorm.indexOf('harness') !== -1) primaryGroup = 'harness';
      else if (qNorm.indexOf('balo') !== -1) primaryGroup = 'backpack';
      else if (qNorm.indexOf('quan') !== -1) primaryGroup = 'pants';
      else if (matches.length > 0) primaryGroup = matches[0].meta.group;

      var bmiNote = '';
      if (bmi < 18.5) {
        bmiNote = 'Dáng gọn (BMI ' + bmi.toFixed(1) + ') • ôm vừa chuẩn, giữ nhiệt tốt.';
      } else if (bmi <= 24.5) {
        bmiNote = 'Cân đối (BMI ' + bmi.toFixed(1) + ') • có thể tăng +1 size nếu mặc đè 2–3 lớp.';
      } else {
        bmiNote = 'Form rộng (BMI ' + bmi.toFixed(1) + ') • ưu tiên độ thoáng và biên độ cử động.';
      }

      var packVol = h >= 175 ? '60L–75L (Lưng L)' : (h >= 163 ? '50L–65L (Lưng M)' : '35L–50L (Lưng S)');
      var badgeText = '';
      var detailText = '';
      if (primaryGroup === 'shoe') {
        badgeText = 'Size Giày EU ' + rec.shoe;
        detailText = 'Tính tự động từ bàn chân ' + rec.footLen + ' × ' + rec.footWidth + ' cm' +
          (rec.isWideFoot ? ' (bàn chân bè rộng, đã +1 size tránh kích mu)' : '') +
          (ex === 'high' ? ' +1 size cho leo dốc gắt.' : '.');
      } else if (primaryGroup === 'harness') {
        badgeText = 'Size Đai an toàn ' + rec.harness;
        detailText = 'Vòng eo & đùi theo ' + Math.round(h) + 'cm / ' + Math.round(w) + 'kg • Chuẩn bảo hộ UIAA/CE.';
      } else if (primaryGroup === 'backpack') {
        badgeText = 'Dung tích ' + packVol;
        detailText = 'Chọn khung lưng theo chiều cao ' + Math.round(h) + 'cm để phân bổ tải trọng lên hông.';
      } else if (primaryGroup === 'pants') {
        badgeText = 'Size Quần ' + rec.apparel;
        detailText = bmiNote;
      } else {
        badgeText = 'Size Áo ' + rec.apparel;
        detailText = bmiNote;
      }

      if (fitSumEl) {
        var extraQuick = 'Áo/Quần: <strong>' + esc(rec.apparel) + '</strong> &bull; Đai: <strong>' + esc(rec.harness) + '</strong> &bull; Giày: <strong>EU ' + esc(rec.shoe) + '</strong>';
        if (matches.length === 0 && qNorm) {
          fitSumEl.innerHTML =
            '<div class="summitpro_lab_fit_badge">Gợi ý chung: ' + esc(badgeText) + '</div>' +
            '<div>Không tìm thấy sản phẩm khớp từ khóa <strong>"' + esc(rawQuery) + '"</strong>. Tham khảo nhanh: ' + extraQuick + '.</div>';
        } else {
          fitSumEl.innerHTML =
            '<div class="summitpro_lab_fit_badge">' + esc(badgeText) + '</div>' +
            '<div>' + esc(detailText) + ' <span style="opacity:.85">(' + extraQuick + ')</span></div>';
        }
      }

      if (fitListEl) {
        if (matches.length === 0) {
          var chips = ['áo', 'quần', 'giày', 'đai', 'balo', 'tất'];
          fitListEl.innerHTML =
            '<div class="summitpro_lab_fit_chips">' +
              '<span style="font-size:12.5px;opacity:.85;align-self:center;">Thử nhanh từ khóa:</span>' +
              chips.map(function (kw) {
                return '<button type="button" class="summitpro_lab_fit_chip" data-fit-kw="' + esc(kw) + '">' + esc(kw) + '</button>';
              }).join('') +
            '</div>';
        } else {
          fitListEl.innerHTML = matches.map(function (item) {
            var itemRecSize = '';
            var itemHint = '';
            if (item.meta.group === 'shoe') {
              itemRecSize = rec.shoe;
              itemHint = 'Bạn nên mang size EU ' + rec.shoe + ' (bàn chân ' + rec.footLen + ' × ' + rec.footWidth + ' cm' + (rec.isWideFoot ? ', chân bè' : '') + ')';
            } else if (item.meta.group === 'harness') {
              itemRecSize = rec.harness;
              itemHint = 'Bạn nên dùng đai an toàn size ' + rec.harness + ' (' + Math.round(h) + 'cm / ' + Math.round(w) + 'kg)';
            } else if (item.meta.group === 'backpack') {
              itemHint = 'Bạn nên chọn dung tích ' + packVol + ' theo chiều cao ' + Math.round(h) + 'cm';
            } else if (item.meta.group === 'apparel' || item.meta.group === 'pants') {
              itemRecSize = rec.apparel;
              itemHint = 'Bạn nên mặc size ' + rec.apparel + ' (theo chỉ số ' + Math.round(h) + 'cm / ' + Math.round(w) + 'kg)';
            }
            return buildProductCard(item.prod, item.meta.role, itemRecSize, null, itemHint);
          }).join('');
        }
      }
    }

    function bindCardInteractions(container) {
      if (!container) return;

      container.addEventListener('change', function (e) {
        var sel = e.target.closest('.summitpro_lab_size_select');
        if (!sel) return;
        var card = sel.closest('.summitpro_lab_prod_card');
        if (!card) return;
        var viewLinks = card.querySelectorAll('.summitpro_lab_btn_view, .summitpro_lab_prod_link');
        var baseUrl = card.getAttribute('data-base-url') || '';
        if (baseUrl) {
          var nextHref = baseUrl + (baseUrl.indexOf('?') === -1 ? '?' : '&') + 'attribute_pa_size=' + encodeURIComponent(sel.value.toLowerCase());
          viewLinks.forEach(function (lnk) { lnk.href = nextHref; });
        }
      });

      container.addEventListener('click', function (e) {
        var wearPidBtn = e.target.closest('[data-wear-pid]');
        if (wearPidBtn) {
          var wpid = wearPidBtn.getAttribute('data-wear-pid');
          if (wpid) {
            var targetItem = null;
            for (var j = 0; j < allItems.length; j++) {
              if (String(allItems[j].id) === String(wpid)) {
                targetItem = allItems[j];
                break;
              }
            }
            if (!equippedIds[wpid]) {
              var conflict = findWornConflict(targetItem);
              if (conflict) {
                var kindLabel = exclusiveSlotLabels[targetItem.wear_slot] || 'món đồ';
                slotConflictMsg = 'Bạn đang đeo/mặc ' + kindLabel + ' "' + conflict.name + '", phải bấm Cởi ra trước khi mặc món khác!';
                renderAll();
                if (alertEl) alertEl.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                return;
              }
            }
            slotConflictMsg = '';
            equippedIds[wpid] = !equippedIds[wpid];
            renderAll();
          }
          return;
        }

        var wearBtn = e.target.closest('[data-wear-slot]');
        if (wearBtn) {
          var key = wearBtn.getAttribute('data-wear-slot');
          if (key && typeof equipped[key] !== 'undefined') {
            equipped[key] = !equipped[key];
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
          equipped[k] = !equipped[k];
          renderAll();
        });
      }
    });

    if (autoBtn) {
      autoBtn.addEventListener('click', function () {
        var amb = parseInt(tempEl ? tempEl.value : '20', 10) || 20;
        applyRecommendedOutfit(amb, humEl ? humEl.value : 'medium', exEl ? exEl.value : 'medium');
        renderAll();
      });
    }

    if (filterWrapEl) {
      filterWrapEl.addEventListener('click', function (e) {
        var fBtn = e.target.closest('[data-filter]');
        if (!fBtn) return;
        currentFilter = fBtn.getAttribute('data-filter') || 'all';
        filterWrapEl.querySelectorAll('.summitpro_lab_cat_btn').forEach(function (b) {
          b.classList.toggle('is-active', b === fBtn);
        });
        renderAll();
      });
    }

    if (resetBtn) {
      resetBtn.addEventListener('click', function () {
        if (tempEl) tempEl.value = 20;
        if (humEl) humEl.value = 'medium';
        if (exEl) exEl.value = 'medium';
        resetCasualOutfit();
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

    [tempEl, humEl, exEl, hEl, wEl, footLenEl, footWidthEl, fitSearchEl].forEach(function (el) {
      if (!el) return;
      el.addEventListener('input', renderAll);
      el.addEventListener('change', renderAll);
      el.addEventListener('search', renderAll);
    });

    if (fitListEl) {
      fitListEl.addEventListener('click', function (e) {
        var chip = e.target.closest('[data-fit-kw]');
        if (!chip || !fitSearchEl) return;
        fitSearchEl.value = chip.getAttribute('data-fit-kw') || '';
        renderAll();
      });
    }

    // Mở trang mặc định: áo phông + quần đùi ở 20°C
    resetCasualOutfit();
    renderAll();
  }

  document.addEventListener('DOMContentLoaded', function () {
    try { initSummitProLayeringSim(); } catch (e) {}
  });
})();
