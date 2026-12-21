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
        var isWearing = !!equipped[wearKey];
        wearHtml = '<button type="button" class="summitpro_lab_toggle_pill ' + (isWearing ? 'is-on' : '') + '" data-wear-slot="' + esc(wearKey) + '">' + (isWearing ? 'Cởi' : 'Mặc') + '</button>';
      }

      var hintHtml = sizeHint ? '<div class="summitpro_lab_prod_hint">👉 ' + esc(sizeHint) + '</div>' : '';

      return '<div class="summitpro_lab_prod_card" data-pid="' + esc(prod.id) + '" data-base-url="' + esc(prod.url) + '" data-vars="' + esc(JSON.stringify(prod.vars || {})) + '">' +
        '<div class="summitpro_lab_prod_left">' +
          '<a class="summitpro_lab_prod_link" href="' + esc(viewUrl) + '">' +
            '<img class="summitpro_lab_prod_thumb" src="' + esc(prod.image) + '" alt="' + esc(prod.name) + '" loading="lazy">' +
          '</a>' +
          '<div class="summitpro_lab_prod_info">' +
            '<div class="summitpro_lab_prod_slot">' + esc(roleLabel) + '</div>' +
            '<a class="summitpro_lab_prod_link" href="' + esc(viewUrl) + '"><div class="summitpro_lab_prod_title">' + esc(prod.name) + '</div></a>' +
            '<div class="summitpro_lab_prod_meta">' + esc(prod.price_html) + (prod.std ? ' • ' + esc(prod.std) : '') + '</div>' +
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

      // Tính nhiệt độ cảm nhận tách biệt 3 vùng: Thân trên, Thân dưới, Bàn chân (không tự ý mặc/cởi đồ)
      var windPenalty = hum === 'high' ? -5 : (hum === 'medium' ? -2 : 0);
      var upperWind = equipped.shell ? (windPenalty * 0.2) : windPenalty;
      var lowerWind = equipped.pants ? (windPenalty * 0.35) : windPenalty;
      var feetWind = equipped.boots ? (windPenalty * 0.25) : windPenalty;
      var exBonus = ex === 'high' ? 7 : (ex === 'medium' ? 3 : -2);

      var upperWarmth =
        (equipped.base ? 4 : 0) +
        (equipped.mid ? 8 : 0) +
        (equipped.shell ? 4 : 0) +
        (equipped.hat ? 2 : 0) +
        (equipped.gloves ? 1 : 0);
      var lowerWarmth = equipped.pants ? (ambient < 12 ? 7 : 4) : 0;
      var feetWarmth = (equipped.boots ? 5 : 0) + (equipped.sock ? 3 : 0);

      var upperTemp = Math.round(ambient + upperWind + exBonus + upperWarmth);
      var lowerTemp = Math.round(ambient + lowerWind + Math.round(exBonus * 0.7) + lowerWarmth);
      var feetTemp = Math.round(ambient + feetWind + Math.round(exBonus * 0.4) + feetWarmth);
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

      var pct = Math.max(5, Math.min(100, Math.round(((bodyTemp + 10) / 52) * 100)));
      var thermoColor = '#38bdf8';
      if (bodyTemp >= 14 && bodyTemp <= 26 && lowerTemp >= 13 && feetTemp >= 13) thermoColor = '#10b981';
      else if (bodyTemp > 26 || upperTemp > 28) thermoColor = bodyTemp > 29 ? '#ef4444' : '#f97316';

      if (thermoValEl) thermoValEl.textContent = bodyTemp + '°C';
      if (thermoFillEl) {
        thermoFillEl.style.width = pct + '%';
        thermoFillEl.style.background = thermoColor;
      }

      var isUpperWarmLowerCold = upperTemp >= 15 && (lowerTemp < 13 || feetTemp < 13);
      var isLowerWarmUpperCold = lowerTemp >= 15 && upperTemp < 13;
      var isColdWarn = bodyTemp < 14 || isUpperWarmLowerCold || isLowerWarmUpperCold || (ambient < 12 && (!equipped.mid || !equipped.pants || !equipped.boots));
      var isHotWarn = bodyTemp > 27 || upperTemp > 28 || (ambient > 25 && (equipped.mid || equipped.shell || equipped.pants || equipped.gloves)) || (equipped.shell && ambient >= 22 && ex === 'high');
      syncSvgCharacter(ambient, hum, bodyTemp, isHotWarn, isColdWarn);

      if (alertEl) {
        alertEl.classList.remove('is-cold-warn', 'is-hot-warn');
        if (isHotWarn) {
          alertEl.classList.add('is-hot-warn');
          var needTakeOff = [];
          if (equipped.shell) needTakeOff.push('áo khoác Shell');
          if (equipped.mid) needTakeOff.push('áo giữ nhiệt Mid');
          if (equipped.gloves) needTakeOff.push('găng tay');
          if (equipped.pants && ambient > 25) needTakeOff.push('quần dài');
          alertEl.innerHTML = '<strong>🔥 Cảnh báo quá nhiệt / bí mồ hôi (Cảm nhận ' + esc(bodyTemp) + '°C):</strong> ' +
            (needTakeOff.length
              ? 'Nhiệt độ thân trên đang lên tới ' + esc(upperTemp) + '°C. Nên bấm <b>Cởi</b>: ' + esc(needTakeOff.join(', ')) + ' để thoát nhiệt.'
              : 'Thời tiết nóng (' + esc(ambient) + '°C), giữ áo phông & quần đùi thoáng khí.');
        } else if (isUpperWarmLowerCold) {
          alertEl.classList.add('is-cold-warn');
          var lowerMiss = [];
          if (!equipped.pants) lowerMiss.push('quần dài giữ nhiệt/trekking');
          if (!equipped.boots) lowerMiss.push('giày leo núi');
          if (!equipped.sock) lowerMiss.push('tất len Merino');
          alertEl.innerHTML = '<strong>⚠️ Thân trên đang ấm (' + esc(upperTemp) + '°C), nhưng thân dưới (' + esc(lowerTemp) + '°C) &amp; bàn chân (' + esc(feetTemp) + '°C) vẫn bị lạnh!</strong> ' +
            'Bạn đang mặc quần đùi / chưa mang giày giữ ấm. Hãy bấm <b>Mặc</b>: ' + esc(lowerMiss.join(', ')) + ' bên dưới.';
        } else if (isLowerWarmUpperCold) {
          alertEl.classList.add('is-cold-warn');
          var upperMiss = [];
          if (!equipped.base) upperMiss.push('áo giữ nhiệt Base');
          if (!equipped.mid) upperMiss.push('áo lông vũ Mid');
          if (!equipped.shell) upperMiss.push('áo khoác chống gió Shell');
          alertEl.innerHTML = '<strong>⚠️ Thân dưới đã ổn (' + esc(lowerTemp) + '°C), nhưng thân trên vẫn lạnh (' + esc(upperTemp) + '°C)!</strong> ' +
            'Hãy bấm <b>Mặc</b> thêm: ' + esc(upperMiss.join(', ')) + '.';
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
          alertEl.innerHTML = '<strong>❄️ Nguy cơ nhiễm lạnh (Thân trên ' + esc(upperTemp) + '°C • Thân dưới ' + esc(lowerTemp) + '°C • Chân ' + esc(feetTemp) + '°C):</strong> ' +
            (needWear.length ? 'Bạn đang mặc thiếu đồ cho mức ' + esc(ambient) + '°C. Hãy bấm <b>Mặc</b>: ' + esc(needWear.join(', ')) + '.' : 'Đã mặc đủ đồ giữ ấm cho thời tiết lạnh.');
        } else {
          alertEl.innerHTML = '<strong>✅ Phối đồ cân bằng (Cảm nhận ' + esc(bodyTemp) + '°C):</strong> Thân trên (' + esc(upperTemp) + '°C), thân dưới (' + esc(lowerTemp) + '°C) và bàn chân (' + esc(feetTemp) + '°C) đều đang ở ngưỡng thoải mái.';
        }
      }

      var rec = getRecommendedSizes();

      if (listEl) {
        var html = '';
        html += buildProductCard(catalog.base, 'Áo Base Layer', rec.apparel, 'base');
        if (ambient <= 24 || equipped.mid) {
          html += buildProductCard(catalog.mid, 'Áo Mid Layer (Giữ nhiệt)', rec.apparel, 'mid');
        }
        if (ambient <= 24 || hum === 'high' || equipped.shell) {
          html += buildProductCard(catalog.shell, 'Áo Outer Shell (Chắn gió/mưa)', rec.apparel, 'shell');
        }
        if (ambient < 12) {
          html += buildProductCard(catalog.pants_therm, 'Quần giữ nhiệt lót nỉ', rec.apparel, 'pants');
          html += buildProductCard(catalog.shoe_high, 'Giày cổ cao Gore-Tex', rec.shoe, 'boots');
          html += buildProductCard(catalog.sock, 'Tất len Merino dày', rec.shoe, 'sock');
          html += buildProductCard(catalog.beanie, 'Mũ len giữ nhiệt', '', 'hat');
          html += buildProductCard(catalog.gloves, 'Găng tay giữ nhiệt', '', 'gloves');
        } else if (ambient <= 25) {
          html += buildProductCard(catalog.pants_trek, 'Quần trekking co giãn', rec.apparel, 'pants');
          html += buildProductCard(catalog.shoe_mid, 'Giày cổ lửng bám bùn', rec.shoe, 'boots');
          html += buildProductCard(catalog.sock, 'Tất len Merino trekking', rec.shoe, 'sock');
          html += buildProductCard(catalog.poles, 'Gậy trekking hỗ trợ dốc', '', null);
        } else {
          html += buildProductCard(catalog.pants_trek, 'Quần trekking nhanh khô', rec.apparel, 'pants');
          html += buildProductCard(catalog.shoe_low, 'Giày cổ thấp thoáng khí', rec.shoe, 'boots');
          html += buildProductCard(catalog.hat_sun, 'Mũ rộng vành chống nắng', '', 'hat');
          html += buildProductCard(catalog.sunglasses, 'Kính râm chống tia UV', '', 'glasses');
        }
        listEl.innerHTML = html;
      }

      if (fitSumEl || fitListEl) {
        renderFitTab(hEl, wEl, euEl, ex, rec);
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

    function renderFitTab(heightInput, weightInput, shoeInput, ex, rec) {
      var h = parseFloat(heightInput ? heightInput.value : '170') || 170;
      var w = parseFloat(weightInput ? weightInput.value : '64') || 64;
      var eu = parseInt(shoeInput ? shoeInput.value : '41', 10) || 41;
      var bmi = h > 0 ? (w / ((h / 100) * (h / 100))) : 22.1;

      var rawQuery = fitSearchEl ? fitSearchEl.value.trim() : '';
      var qNorm = normVi(rawQuery);

      var matches = [];
      Object.keys(fitSlotMeta).forEach(function (slotKey) {
        var prod = catalog[slotKey];
        if (!prod) return;
        var meta = fitSlotMeta[slotKey];
        if (!qNorm) {
          if (['base', 'shell', 'pants_trek', 'shoe_mid', 'harness', 'backpack'].indexOf(slotKey) !== -1) {
            matches.push({ key: slotKey, prod: prod, meta: meta });
          }
          return;
        }
        var hay = normVi(prod.name + ' ' + prod.sku + ' ' + meta.role + ' ' + meta.kw);
        var matched = false;
        if (qNorm.length <= 3) {
          var escQ = qNorm.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
          matched = new RegExp('(^|[\\s\\-_/])' + escQ + '($|[\\s\\-_/])').test(hay);
        } else {
          matched = hay.indexOf(qNorm) !== -1;
        }
        if (matched) {
          matches.push({ key: slotKey, prod: prod, meta: meta });
        }
      });

      var isShoeQuery = qNorm.indexOf('giay') !== -1 || qNorm.indexOf('tat') !== -1 || qNorm.indexOf('vo') !== -1 ||
        matches.some(function (m) { return m.meta.group === 'shoe'; });
      if (euWrapEl) {
        euWrapEl.hidden = !isShoeQuery;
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
        detailText = (ex === 'high'
          ? 'Đã cộng +1 EU (từ ' + eu + ' → ' + rec.shoe + ') để tránh dồn mũi chân khi đổ dốc gắt.'
          : 'Khuyến nghị ' + rec.shoe + ' EU (+0.5 đến +1 size so với giày thường khi đi trek dài).');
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
              itemHint = 'Bạn nên mang size EU ' + rec.shoe + (ex === 'high' ? ' (đã cộng +1 EU cho dốc gắt)' : ' (với cỡ chân ' + eu + ' EU)');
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

    [tempEl, humEl, exEl, hEl, wEl, euEl, fitSearchEl].forEach(function (el) {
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
