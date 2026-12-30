/**
 * suhu-ocr.js — Kompresi foto kamera HP + Lazy-Load OCR Termometer (Tesseract.js v5 CDN)
 * dengan Otsu binarization + denoise layar moire + dukungan penuh tanda minus ("-") & koma (",").
 *
 * Fitur:
 * - Lazy-load Tesseract.js v5 hanya saat tombol kamera/OCR diklik.
 * - Worker v5 dengan setParameters (whitelist angka, minus, koma, titik, °C) + 2-pass OCR.
 * - Kompresi JPEG (<= 900px) + pratinjau langsung + link simpan salinan ke HP.
 * - Tombol "±" untuk input angka minus instan di keyboard iPhone/Android.
 */
(function () {
  var CDN_URL = 'https://cdn.jsdelivr.net/npm/tesseract.js@5.1.1/dist/tesseract.min.js';
  var tesseractPromise = null;
  var workerPromise = null;

  function loadTesseract() {
    if (window.Tesseract) return Promise.resolve(window.Tesseract);
    if (tesseractPromise) return tesseractPromise;
    tesseractPromise = new Promise(function (resolve, reject) {
      if (!navigator.onLine) {
        reject(new Error('offline'));
        return;
      }
      var s = document.createElement('script');
      s.src = CDN_URL;
      s.crossOrigin = 'anonymous';
      s.async = true;
      s.onload = function () {
        if (window.Tesseract) resolve(window.Tesseract);
        else reject(new Error('unavailable'));
      };
      s.onerror = function () {
        tesseractPromise = null;
        reject(new Error('cdn_error'));
      };
      document.head.appendChild(s);
    });
    return tesseractPromise;
  }

  function getWorker() {
    if (workerPromise) return workerPromise;
    workerPromise = loadTesseract().then(function (Tesseract) {
      return Tesseract.createWorker('eng');
    }).catch(function (err) {
      workerPromise = null;
      throw err;
    });
    return workerPromise;
  }

  /** Hitung ambang binerisasi Otsu (memisahkan teks gelap vs latar abu-abu secara otomatis). */
  function otsuThreshold(gray) {
    var hist = new Int32Array(256);
    for (var i = 0; i < gray.length; i++) hist[gray[i]]++;
    var total = gray.length;
    var sum = 0;
    for (var t = 0; t < 256; t++) sum += t * hist[t];
    var sumB = 0, wB = 0, wF = 0, varMax = 0, threshold = 128;
    for (var t = 0; t < 256; t++) {
      wB += hist[t];
      if (wB === 0) continue;
      wF = total - wB;
      if (wF === 0) break;
      sumB += t * hist[t];
      var mB = sumB / wB;
      var mF = (sum - sumB) / wF;
      var between = wB * wF * (mB - mF) * (mB - mF);
      if (between > varMax) {
        varMax = between;
        threshold = t;
      }
    }
    return threshold;
  }

  /** Blur ringan 3x3 untuk meredam pola bintik/moire saat memotret layar LCD/monitor. */
  function boxBlur(gray, w, h) {
    var out = new Uint8ClampedArray(gray.length);
    for (var y = 0; y < h; y++) {
      for (var x = 0; x < w; x++) {
        var sum = 0, cnt = 0;
        for (var dy = -1; dy <= 1; dy++) {
          var ny = y + dy;
          if (ny < 0 || ny >= h) continue;
          for (var dx = -1; dx <= 1; dx++) {
            var nx = x + dx;
            if (nx < 0 || nx >= w) continue;
            sum += gray[ny * w + nx];
            cnt++;
          }
        }
        out[y * w + x] = Math.round(sum / cnt);
      }
    }
    return out;
  }

  /** Buat dataURL gambar hitam-putih tajam + padding putih 24px untuk Tesseract. */
  function buildOcrVariant(srcCanvas, invertMode) {
    var w = srcCanvas.width;
    var h = srcCanvas.height;
    var ctx = srcCanvas.getContext('2d');
    var data = ctx.getImageData(0, 0, w, h).data;
    var gray = new Uint8ClampedArray(w * h);
    for (var i = 0, p = 0; i < data.length; i += 4, p++) {
      gray[p] = Math.round(0.299 * data[i] + 0.587 * data[i + 1] + 0.114 * data[i + 2]);
    }
    var smooth = boxBlur(gray, w, h);
    var thr = otsuThreshold(smooth);

    // Hitung rasio piksel gelap: bila mayoritas gelap (teks terang di layar gelap), balik otomatis
    var darkCount = 0;
    for (var j = 0; j < smooth.length; j++) if (smooth[j] < thr) darkCount++;
    var autoInvert = (darkCount / smooth.length) > 0.55;
    var invert = invertMode ? !autoInvert : autoInvert;

    var pad = 24;
    var out = document.createElement('canvas');
    out.width = w + pad * 2;
    out.height = h + pad * 2;
    var octx = out.getContext('2d');
    octx.fillStyle = '#FFFFFF';
    octx.fillRect(0, 0, out.width, out.height);

    var imgData = octx.createImageData(w, h);
    var d = imgData.data;
    for (var k = 0, idx = 0; k < smooth.length; k++, idx += 4) {
      var isDark = smooth[k] < thr;
      var v = (invert ? isDark : !isDark) ? 255 : 0;
      d[idx] = d[idx + 1] = d[idx + 2] = v;
      d[idx + 3] = 255;
    }
    octx.putImageData(imgData, pad, pad);
    return out.toDataURL('image/png');
  }

  /** Kompresi gambar ke JPEG <= 900px untuk upload + siapkan 2 varian canvas OCR. */
  function prepareImages(file) {
    return new Promise(function (resolve, reject) {
      var reader = new FileReader();
      reader.onerror = reject;
      reader.onload = function (ev) {
        var img = new Image();
        img.onerror = reject;
        img.onload = function () {
          var maxW = 900;
          var scale = img.width > maxW ? (maxW / img.width) : 1;
          var w = Math.max(1, Math.round(img.width * scale));
          var h = Math.max(1, Math.round(img.height * scale));

          var upCanvas = document.createElement('canvas');
          upCanvas.width = w;
          upCanvas.height = h;
          upCanvas.getContext('2d').drawImage(img, 0, 0, w, h);

          // Skala optimal OCR (~700px agar tajam dan tetap cepat di HP)
          var ocrMaxW = 700;
          var oScale = img.width > ocrMaxW ? (ocrMaxW / img.width) : (img.width < 320 ? 2 : 1);
          var ow = Math.max(1, Math.round(img.width * oScale));
          var oh = Math.max(1, Math.round(img.height * oScale));
          var workCanvas = document.createElement('canvas');
          workCanvas.width = ow;
          workCanvas.height = oh;
          workCanvas.getContext('2d').drawImage(img, 0, 0, ow, oh);

          var pass1Url = buildOcrVariant(workCanvas, false);
          var pass2Url = workCanvas.toDataURL('image/png');

          upCanvas.toBlob(function (blob) {
            resolve({ blob: blob, pass1Url: pass1Url, pass2Url: pass2Url });
          }, 'image/jpeg', 0.80);
        };
        img.src = ev.target.result;
      };
      reader.readAsDataURL(file);
    });
  }

  /**
   * Ekstrak angka suhu paling akurat dari teks mentah OCR.
   * Mendukung tanda minus ("-", "−", "–", "—"), koma desimal (","), dan prioritas tinggi bila diikuti "°" / "C".
   */
  function parseTemperature(rawText, minVal, maxVal) {
    if (!rawText) return null;
    var norm = String(rawText)
      .replace(/[−–—~_]/g, '-')          // Samakan semua variasi garis minus ke "-"
      .replace(/-\s+(\d)/g, '-$1')       // "- 20,1" -> "-20,1"
      .replace(/(\d)\s*,\s*(\d)/g, '$1.$2')
      .replace(/(\d)\s*\.\s*(\d)/g, '$1.$2')
      .replace(/[Oo](?=\d)/g, '0')
      .replace(/(?<=\d)[Oo]/g, '0')
      .replace(/[lI|](?=\d)/g, '1');

    // Cari angka beserta apakah diikuti penanda derajat ° atau C
    var re = /(-?\d{1,3}(?:\.\d{1,2})?)(\s*[°º]?\s*[Cc])?/g;
    var m;
    var candidates = [];

    while ((m = re.exec(norm)) !== null) {
      var token = m[1];
      var hasUnit = !!(m[2] && m[2].trim().length > 0);
      var val = parseFloat(token);
      if (isNaN(val)) continue;

      var hasMinus = token.charAt(0) === '-';
      var hasDec = token.indexOf('.') !== -1;

      // Koreksi 7-segment jika titik desimal terlewat (mis. "-201" -> -20.1, "926" -> 92.6)
      if ((val > maxVal || val < minVal) && Math.abs(val) >= 100 && Math.abs(val) <= 1300) {
        var dec = Math.round((val / 10) * 10) / 10;
        if (dec >= minVal && dec <= maxVal) {
          candidates.push({ val: dec, score: (hasUnit ? 6 : 1) + (hasMinus ? 3 : 0) });
          continue;
        }
      }

      if (val >= minVal && val <= maxVal) {
        var score = 1;
        if (hasUnit) score += 6;
        if (hasDec) score += 4;
        if (hasMinus) score += 3;
        if (Math.abs(val) >= 10) score += 1;
        candidates.push({ val: Math.round(val * 10) / 10, score: score });
      }
    }

    if (!candidates.length) return null;
    candidates.sort(function (a, b) { return b.score - a.score; });
    return candidates[0].val;
  }

  function runOcr(pass1Url, pass2Url, minVal, maxVal) {
    return getWorker().then(function (worker) {
      return worker.setParameters({
        tessedit_char_whitelist: '0123456789.,-−°C ',
        tessedit_pageseg_mode: '6',
      }).then(function () {
        return worker.recognize(pass1Url);
      }).then(function (out1) {
        var text1 = out1 && out1.data ? out1.data.text : '';
        var val1 = parseTemperature(text1, minVal, maxVal);
        if (val1 !== null) return { val: val1, raw: text1.trim() };

        // Pass 2: coba gambar asli dengan mode sparse text (PSM 11) untuk layar LCD/LED bercahaya
        return worker.setParameters({
          tessedit_char_whitelist: '0123456789.,-−°C ',
          tessedit_pageseg_mode: '11',
        }).then(function () {
          return worker.recognize(pass2Url);
        }).then(function (out2) {
          var text2 = out2 && out2.data ? out2.data.text : '';
          return { val: parseTemperature(text2, minVal, maxVal), raw: text2.trim() };
        });
      });
    });
  }

  function setStatus(el, text, cls) {
    if (!el) return;
    el.textContent = text;
    el.className = 'ocr-status ' + (cls || '');
  }

  function bindOcrInput(input) {
    input.addEventListener('change', function () {
      var file = input.files && input.files[0];
      if (!file) return;

      var targetSel = input.getAttribute('data-ocr-target');
      var target = targetSel ? document.querySelector(targetSel) : null;
      var statusSel = input.getAttribute('data-ocr-status');
      var statusEl = statusSel ? document.querySelector(statusSel) : null;
      var rangeStr = (input.getAttribute('data-ocr-range') || '-50,150').split(',');
      var minVal = parseFloat(rangeStr[0]);
      var maxVal = parseFloat(rangeStr[1]);
      if (isNaN(minVal)) minVal = -50;
      if (isNaN(maxVal)) maxVal = 150;

      setStatus(statusEl, 'Mengompresi foto & membaca angka suhu (termasuk tanda minus)...', 'info');

      prepareImages(file).then(function (res) {
        var rawBase = (file.name || ('suhu_' + new Date().toISOString().slice(0, 19).replace(/[-:T]/g, ''))).replace(/\.[^.]+$/, '');
        var safeBase = rawBase.replace(/[^A-Za-z0-9._-]/g, '_').slice(0, 64) || 'suhu';
        var jpegName = safeBase + '.jpg';
        if (res.blob && typeof DataTransfer !== 'undefined') {
          try {
            var dt = new DataTransfer();
            dt.items.add(new File([res.blob], jpegName, { type: 'image/jpeg' }));
            input.files = dt.files;
          } catch (e) {}
        }

        // Pratinjau foto langsung + link simpan salinan ke HP (aman via DOM API tanpa innerHTML)
        if (res.blob && statusEl && statusEl.parentNode) {
          var prevId = (statusEl.id || 'ocr') + '-preview';
          var prev = document.getElementById(prevId);
          if (!prev) {
            prev = document.createElement('div');
            prev.id = prevId;
            prev.className = 'ocr-preview';
            statusEl.parentNode.insertBefore(prev, statusEl.nextSibling);
          }
          var oldUrl = prev.getAttribute('data-blob-url');
          if (oldUrl) { try { URL.revokeObjectURL(oldUrl); } catch (e) {} }
          var blobUrl = URL.createObjectURL(res.blob);
          prev.setAttribute('data-blob-url', blobUrl);
          var kb = Math.max(1, Math.round(res.blob.size / 1024));
          prev.textContent = '';
          var img = document.createElement('img');
          img.src = blobUrl;
          img.alt = 'Pratinjau foto';
          var wrap = document.createElement('div');
          var title = document.createElement('b');
          title.textContent = 'Foto siap disimpan ke laporan';
          wrap.appendChild(title);
          wrap.appendChild(document.createTextNode(' (' + kb + ' KB)'));
          wrap.appendChild(document.createElement('br'));
          var link = document.createElement('a');
          link.href = blobUrl;
          link.download = jpegName;
          link.textContent = 'Simpan salinan ke HP ↓';
          wrap.appendChild(link);
          prev.appendChild(img);
          prev.appendChild(wrap);
          prev.classList.add('show');
        }

        if (!target) {
          setStatus(statusEl, 'Foto terkompresi siap disimpan saat tombol Simpan diklik.', 'ok');
          return;
        }

        return runOcr(res.pass1Url, res.pass2Url, minVal, maxVal).then(function (r) {
          if (r && r.val !== null) {
            target.value = r.val.toFixed(1);
            target.dispatchEvent(new Event('input', { bubbles: true }));
            setStatus(statusEl, '✓ OCR membaca ' + r.val.toFixed(1).replace('.', ',') + ' °C · Foto ikut tersimpan saat Simpan diklik', 'ok');
          } else {
            setStatus(statusEl, 'Foto siap tersimpan. Angka layar belum terbaca — silakan ketik suhu manual (bisa pakai tombol ±).', 'warn');
          }
        }).catch(function (err) {
          var msg = (err && err.message === 'offline')
            ? 'Mode offline: foto tetap tersimpan, silakan ketik suhu secara manual.'
            : 'Foto siap tersimpan. OCR belum tersedia — silakan ketik suhu secara manual.';
          setStatus(statusEl, msg, 'warn');
        });
      }).catch(function () {
        setStatus(statusEl, 'Gagal memproses foto, silakan ketik suhu manual.', 'warn');
      });
    });
  }

  /** Tombol ± untuk memudahkan input nilai minus pada keyboard HP (terutama iOS Safari). */
  function bindSignToggles() {
    document.querySelectorAll('[data-toggle-sign]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var sel = btn.getAttribute('data-toggle-sign');
        var inp = sel ? document.querySelector(sel) : null;
        if (!inp) return;
        var cur = String(inp.value || '').trim().replace(',', '.');
        if (cur === '' || cur === '-') {
          inp.value = cur === '-' ? '' : '-';
        } else if (cur.charAt(0) === '-') {
          inp.value = cur.slice(1);
        } else {
          inp.value = '-' + cur;
        }
        inp.focus();
        inp.dispatchEvent(new Event('input', { bubbles: true }));
      });
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('input[type="file"][data-ocr-target], input[type="file"][data-ocr-status]')
      .forEach(bindOcrInput);
    bindSignToggles();
  });
})();
