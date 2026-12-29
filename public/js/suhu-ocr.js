/**
 * suhu-ocr.js — Kompresi foto kamera HP + Lazy-Load OCR Termometer (Tesseract.js CDN)
 * dengan fallback manual instan bila offline atau layar termometer buram/silau.
 *
 * Cara pakai di HTML:
 *   <input type="file" accept="image/*" capture="environment"
 *          data-ocr-target="#input-suhu-id"
 *          data-ocr-range="35,130"
 *          data-ocr-status="#status-id">
 */
(function () {
  var CDN_URL = 'https://cdn.jsdelivr.net/npm/tesseract.js@5/dist/tesseract.min.js';
  var tesseractPromise = null;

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

  /** Kompresi gambar ke JPEG <= 900px agar hemat bandwidth & storage, sekaligus kembalikan canvas OCR. */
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

          // 1. Canvas foto terkompresi untuk upload
          var upCanvas = document.createElement('canvas');
          upCanvas.width = w;
          upCanvas.height = h;
          upCanvas.getContext('2d').drawImage(img, 0, 0, w, h);

          // 2. Canvas kontras tinggi (grayscale + contrast stretch) untuk akurasi OCR layar termometer
          var ocrCanvas = document.createElement('canvas');
          ocrCanvas.width = w;
          ocrCanvas.height = h;
          var ctx = ocrCanvas.getContext('2d');
          ctx.drawImage(img, 0, 0, w, h);
          var imgData = ctx.getImageData(0, 0, w, h);
          var d = imgData.data;
          for (var i = 0; i < d.length; i += 4) {
            var gray = 0.299 * d[i] + 0.587 * d[i + 1] + 0.114 * d[i + 2];
            // Tingkatkan kontras agar angka digital lebih tajam
            var c = (gray - 128) * 1.65 + 128;
            c = c < 0 ? 0 : (c > 255 ? 255 : c);
            d[i] = d[i + 1] = d[i + 2] = c;
          }
          ctx.putImageData(imgData, 0, 0);

          upCanvas.toBlob(function (blob) {
            resolve({ blob: blob, ocrDataUrl: ocrCanvas.toDataURL('image/png') });
          }, 'image/jpeg', 0.78);
        };
        img.src = ev.target.result;
      };
      reader.readAsDataURL(file);
    });
  }

  /** Ekstrak angka suhu paling masuk akal dari teks mentah OCR berdasarkan rentang [min, max]. */
  function parseTemperature(rawText, minVal, maxVal) {
    if (!rawText) return null;
    var cleaned = String(rawText)
      .replace(/[Oo]/g, '0')
      .replace(/[lI|]/g, '1')
      .replace(/,/g, '.')
      .replace(/[^\d.\-\s]/g, ' ');
    var matches = cleaned.match(/-?\d{1,3}(?:\.\d{1,2})?/g) || [];
    var candidates = [];

    for (var i = 0; i < matches.length; i++) {
      var val = parseFloat(matches[i]);
      if (isNaN(val)) continue;
      // Koreksi umum 7-segment bila titik desimal tidak terbaca (mis. "926" -> 92.6 atau "-188" -> -18.8)
      if ((val > maxVal || val < minVal) && Math.abs(val) >= 100 && Math.abs(val) <= 1300) {
        var dec = Math.round((val / 10) * 10) / 10;
        if (dec >= minVal && dec <= maxVal) {
          candidates.push({ val: dec, score: 1 });
          continue;
        }
      }
      if (val >= minVal && val <= maxVal) {
        var hasDecimal = matches[i].indexOf('.') !== -1;
        candidates.push({ val: Math.round(val * 10) / 10, score: hasDecimal ? 3 : 2 });
      }
    }
    if (!candidates.length) return null;
    candidates.sort(function (a, b) { return b.score - a.score; });
    return candidates[0].val;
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
      var rangeStr = (input.getAttribute('data-ocr-range') || '-40,140').split(',');
      var minVal = parseFloat(rangeStr[0]);
      var maxVal = parseFloat(rangeStr[1]);
      if (isNaN(minVal)) minVal = -40;
      if (isNaN(maxVal)) maxVal = 140;

      setStatus(statusEl, 'Mengompresi foto & membaca angka suhu...', 'info');

      prepareImages(file).then(function (res) {
        var jpegName = (file.name || ('suhu_' + new Date().toISOString().slice(0, 19).replace(/[-:T]/g, ''))).replace(/\.[^.]+$/, '') + '.jpg';
        // Ganti file asli dengan versi terkompresi (<= 900px JPEG) agar tersimpan ke server saat form disubmit
        if (res.blob && typeof DataTransfer !== 'undefined') {
          try {
            var dt = new DataTransfer();
            dt.items.add(new File([res.blob], jpegName, { type: 'image/jpeg' }));
            input.files = dt.files;
          } catch (e) {}
        }

        // Tampilkan pratinjau foto langsung + tombol simpan salinan ke galeri HP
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
          prev.innerHTML =
            '<img src="' + blobUrl + '" alt="Pratinjau foto">' +
            '<div><b>Foto siap disimpan ke laporan</b> (' + kb + ' KB)<br>' +
            '<a href="' + blobUrl + '" download="' + jpegName + '">Simpan salinan ke HP ↓</a></div>';
          prev.classList.add('show');
        }

        if (!target) {
          setStatus(statusEl, 'Foto terkompresi siap disimpan saat tombol Simpan diklik.', 'ok');
          return;
        }

        return loadTesseract().then(function (Tesseract) {
          return Tesseract.recognize(res.ocrDataUrl, 'eng', {
            tessedit_char_whitelist: '0123456789.,-',
          });
        }).then(function (out) {
          var text = out && out.data ? out.data.text : '';
          var temp = parseTemperature(text, minVal, maxVal);
          if (temp !== null) {
            target.value = temp.toFixed(1);
            target.dispatchEvent(new Event('input', { bubbles: true }));
            setStatus(statusEl, '✓ OCR membaca ' + temp.toFixed(1).replace('.', ',') + ' °C · Foto ikut tersimpan saat Simpan diklik', 'ok');
          } else {
            setStatus(statusEl, 'Foto siap tersimpan. Angka layar belum terbaca — silakan ketik suhu manual.', 'warn');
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

  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('input[type="file"][data-ocr-target], input[type="file"][data-ocr-status]')
      .forEach(bindOcrInput);
  });
})();
