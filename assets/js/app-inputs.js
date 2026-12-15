/*!
 * app-inputs.js : perilaku input seragam untuk seluruh aplikasi
 *
 *  1) NOMINAL  : <input class="input-money">  -> pemisah ribuan + selalu 2 desimal
 *                IDR (default) = 1.250.000,50   USD = 1,250,000.50  (mengikuti data-currency / window.APP_CURRENCY / <select name="currency">)
 *                data-fmt="id" memaksa format Indonesia (mis. kurs IDR per USD); data-default-zero mengubah kosong menjadi 0,00
 *  2) RATE (%) : <input type="number" class="input-rate"> -> step="any": jumlah desimal bebas (sampai 8)
 *                AppInputs.rateStr(n) / rateDisplay(n) / round8(n) untuk hasil kalkulasi (tanpa pembulatan paksa)
 *  3) SELECT   : semua <select> otomatis memakai Select2 (termasuk yang ditambahkan dinamis).
 *                Kecualikan dengan class "no-select2" atau atribut data-no-select2.
 *
 * Pasang SEKALI, paling akhir sebelum </body> (setelah semua library). Aman dengan layout yang memuat jQuery sendiri
 * maupun halaman yang memuat jQuery di bagiannya sendiri: semua event dipasang setelah DOM siap memakai window.jQuery yang berlaku saat itu.
 * Jika jQuery / Select2 belum ada, keduanya dimuat otomatis dari CDN.
 */
(function (root, factory) {
	var api = factory(root);
	root.AppInputs = api;
	if (typeof module !== 'undefined' && module.exports) { module.exports = api; }
})(typeof window !== 'undefined' ? window : globalThis, function (root) {
	'use strict';

	var AppInputs = {};
	var RATE_DECIMALS = 8;

	/* ================================================================== fungsi murni (tanpa DOM / jQuery) */

	function isUsd(cur, fmt) {
		if (fmt) { return fmt === 'en'; }
		return String(cur || 'IDR').toUpperCase() === 'USD';
	}

	/** Parse teks nominal sesuai format mata uang. "1.250.000,50" (IDR) / "1,250,000.50" (USD). */
	AppInputs.parseMoney = function (str, currency, fmt) {
		if (str === null || str === undefined) { return 0; }
		var s = String(str).replace(/[^0-9.,\-]/g, '');
		if (s === '' || s === '-') { return 0; }
		var neg = s.charAt(0) === '-';
		s = s.replace(/-/g, '');
		s = isUsd(currency, fmt) ? s.replace(/,/g, '') : s.replace(/\./g, '').replace(',', '.');
		var v = parseFloat(s);
		if (isNaN(v)) { return 0; }
		return neg ? -v : v;
	};

	/** Format angka -> "1.250.000,50" / "1,250,000.50" (selalu 2 desimal). */
	AppInputs.formatMoney = function (n, currency, fmt) {
		n = Number(n);
		if (!isFinite(n)) { n = 0; }
		return new Intl.NumberFormat(isUsd(currency, fmt) ? 'en-US' : 'id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(n);
	};

	/** String numerik untuk <input type="number">: sampai 8 desimal, tanpa nol di belakang. */
	AppInputs.rateStr = function (n) {
		n = Number(n);
		if (!isFinite(n)) { return '0'; }
		var s = (Math.round(n * 1e8) / 1e8).toFixed(RATE_DECIMALS).replace(/0+$/, '').replace(/\.$/, '');
		return s === '' || s === '-0' ? '0' : s;
	};

	/** Teks tampilan rate (koma desimal): minimal 2, maksimal 8 desimal, tidak dibulatkan paksa. */
	AppInputs.rateDisplay = function (n) {
		n = Number(n);
		if (!isFinite(n)) { n = 0; }
		return new Intl.NumberFormat('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: RATE_DECIMALS }).format(n);
	};

	AppInputs.round8 = function (n) { return Math.round(Number(n) * 1e8) / 1e8; };

	/**
	 * Logika format saat mengetik (murni, dapat diuji).
	 * @returns {{out: string, pos: number}}
	 */
	AppInputs.typingFormat = function (val, caret, typed, dec, th) {
		val = String(val);
		if (typeof caret !== 'number') { caret = val.length; }

		// '.' atau ',' yang BARU diketik di ujung dianggap pemisah desimal bila belum ada desimal
		if ((typed === '.' || typed === ',') && caret === val.length && val.indexOf(dec) === -1 && val.length > 1) {
			val = val.slice(0, -1) + dec;
		}

		var left = val.slice(0, caret);
		var digitsLeft = left.replace(/[^0-9]/g, '').length;
		var decLeft = left.indexOf(dec) !== -1;

		var decIdx = val.indexOf(dec);
		var intRaw = (decIdx === -1 ? val : val.slice(0, decIdx)).replace(/[^0-9]/g, '');
		var decRaw = decIdx === -1 ? null : val.slice(decIdx + 1).replace(/[^0-9]/g, '').slice(0, 2);

		intRaw = intRaw.replace(/^0+(?=\d)/, '');
		var intFmt = intRaw.replace(/\B(?=(\d{3})+(?!\d))/g, th);
		var out = (intFmt === '' && decRaw !== null ? '0' : intFmt) + (decRaw !== null ? dec + decRaw : '');

		// posisi kursor: setelah jumlah digit yang sama (dan pemisah desimal bila sudah dilewati)
		var pos = 0, seen = 0;
		while (pos < out.length && seen < digitsLeft) {
			if (/[0-9]/.test(out.charAt(pos))) { seen++; }
			pos++;
		}
		var oDec = out.indexOf(dec);
		if (decLeft && oDec !== -1 && pos <= oDec) { pos = oDec + 1; }
		return { out: out, pos: pos };
	};

	/* ================================================================== API elemen (DOM murni; menerima elemen atau objek jQuery) */

	function el0(x) {
		if (!x) { return null; }
		if (x.jquery) { return x[0] || null; }
		return x.nodeType === 1 ? x : (x[0] || null);
	}

	/** Mata uang untuk sebuah input: data-currency > window.APP_CURRENCY > <select name="currency"> > IDR. */
	AppInputs.currency = function (x) {
		var el = el0(x), c = '';
		if (el && el.getAttribute) { c = el.getAttribute('data-currency') || ''; }
		if (!c && root.APP_CURRENCY) { c = root.APP_CURRENCY; }
		if (!c && root.document) {
			var s = root.document.querySelector('select[name="currency"]');
			if (s) { c = s.value; }
		}
		return String(c || 'IDR').toUpperCase();
	};

	function ctxOf(el) {
		var cur = AppInputs.currency(el), fmt = (el && el.getAttribute && el.getAttribute('data-fmt')) || null;
		var usd = isUsd(cur, fmt);
		return { cur: cur, fmt: fmt, dec: usd ? '.' : ',', th: usd ? ',' : '.' };
	}

	/** Nilai angka dari input nominal. */
	AppInputs.getMoney = function (x) {
		var el = el0(x);
		if (!el) { return 0; }
		var c = ctxOf(el);
		return AppInputs.parseMoney(el.value, c.cur, c.fmt);
	};

	/** Isi input nominal dengan angka (terformat 2 desimal). */
	AppInputs.setMoney = function (x, n) {
		var el = el0(x);
		if (!el) { return; }
		var c = ctxOf(el);
		el.value = AppInputs.formatMoney(n, c.cur, c.fmt);
		el.setAttribute('data-cur-applied', c.cur + '|' + (c.fmt || ''));
	};

	/** Segarkan tampilan Select2 setelah nilai <select> diubah lewat kode (tidak memicu handler aplikasi). */
	AppInputs.sync = function (x) {
		var j = root.jQuery;
		if (!j || !x) { return; }
		var els = x.jquery ? x.get() : (x.nodeType === 1 ? [x] : x);
		j(els).trigger('change.select2');
	};

	function formatFinal(el) {
		var c = ctxOf(el);
		var raw = String(el.value).trim();
		if (raw === '') {
			if (el.hasAttribute('data-default-zero')) { AppInputs.setMoney(el, 0); }
			return;
		}
		var prev = el.getAttribute('data-cur-applied');
		var key = c.cur + '|' + (c.fmt || '');
		var n;
		if (prev && prev !== key) {
			// mata uang berubah: baca dengan format SEBELUMNYA agar nilainya tetap
			var p = prev.split('|');
			n = AppInputs.parseMoney(raw, p[0], p[1] || null);
		} else {
			n = AppInputs.parseMoney(raw, c.cur, c.fmt);
		}
		AppInputs.setMoney(el, n);
	}

	/** Terapkan format ke semua .input-money dan step="any" ke .input-rate di dalam rootEl (default: seluruh dokumen). */
	AppInputs.refresh = function (rootEl) {
		var r = rootEl && rootEl.jquery ? rootEl[0] : (rootEl || root.document);
		if (!r || !r.querySelectorAll) { return; }
		Array.prototype.forEach.call(r.querySelectorAll('input.input-money'), formatFinal);
		Array.prototype.forEach.call(r.querySelectorAll('input.input-rate'), function (i) {
			i.setAttribute('step', 'any');
			if (i.getAttribute('min') === null) { i.setAttribute('min', '0'); }
		});
	};

	/* ================================================================== bagian browser */
	if (!root.document) { return AppInputs; }

	var doc = root.document;

	function loadScript(src, cb) {
		var s = doc.createElement('script');
		s.src = src;
		s.onload = cb;
		doc.head.appendChild(s);
	}

	function loadSelect2(j, cb) {
		if (j.fn.select2) { cb(); return; }
		if (AppInputs._s2loading) { AppInputs._s2queue.push(cb); return; }
		AppInputs._s2loading = true;
		AppInputs._s2queue = [cb];
		var css = doc.createElement('link');
		css.rel = 'stylesheet';
		css.href = 'https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css';
		doc.head.appendChild(css);
		loadScript('https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js', function () {
			AppInputs._s2queue.forEach(function (f) { f(); });
			AppInputs._s2queue = [];
		});
	}

	/** Inisialisasi Select2 pada semua <select> di dalam rootEl (aman dipanggil berulang). */
	AppInputs.initSelects = function (rootEl) {
		var j = root.jQuery;
		if (!j) { return; }
		loadSelect2(j, function () {
			j(rootEl || doc).find('select')
				.not('.no-select2, [data-no-select2], .select2-hidden-accessible')
				.each(function () {
					var $s = j(this), $modal = $s.closest('.modal');
					$s.select2({ width: '100%', dropdownParent: $modal.length ? $modal : j(doc.body) });
					// Select2 hanya memicu event jQuery. Teruskan sebagai event bawaan browser agar handler yang dipasang
					// oleh instance jQuery lain (mis. jQuery yang dimuat per halaman) tetap menerima perubahan.
					$s.on('select2:select select2:unselect select2:clear', function () {
						this.dispatchEvent(new Event('change', { bubbles: true }));
					});
				});
		});
	};

	function bind(j) {
		// ---- nominal
		doc.addEventListener('input', function (ev) {
			var el = ev.target;
			if (!el || !el.matches || !el.matches('input.input-money')) { return; }
			var c = ctxOf(el);
			var r = AppInputs.typingFormat(el.value, typeof el.selectionStart === 'number' ? el.selectionStart : el.value.length, ev.data, c.dec, c.th);
			if (r.out !== el.value) {
				el.value = r.out;
				try { el.setSelectionRange(r.pos, r.pos); } catch (e) { /* abaikan */ }
			}
		}, true);
		doc.addEventListener('blur', function (ev) {
			if (ev.target && ev.target.matches && ev.target.matches('input.input-money')) { formatFinal(ev.target); }
		}, true);
		doc.addEventListener('change', function (ev) {
			var el = ev.target;
			if (!el || !el.matches) { return; }
			if (el.matches('input.input-money')) { formatFinal(el); }
			// ganti mata uang -> format ulang semua nominal tanpa mengubah nilainya
			if (el.matches('select[name="currency"]')) { AppInputs.refresh(); }
		}, true);
		doc.addEventListener('paste', function (ev) {
			var el = ev.target;
			if (!el || !el.matches || !el.matches('input.input-money')) { return; }
			setTimeout(function () {
				// tempelan bisa berformat apa saja: tebak (pemisah desimal = pemisah terakhir yang diikuti 1-2 digit)
				var raw = el.value.replace(/[^0-9.,]/g, '');
				var m = raw.match(/[.,](\d{1,2})$/);
				var n = m
					? parseFloat(raw.slice(0, raw.length - m[0].length).replace(/[.,]/g, '') + '.' + m[1])
					: parseFloat(raw.replace(/[.,]/g, ''));
				AppInputs.setMoney(el, isNaN(n) ? 0 : n);
			}, 0);
		}, true);

		// ---- mulai + elemen dinamis
		AppInputs.refresh();
		AppInputs.initSelects();

		if (root.MutationObserver) {
			new MutationObserver(function (muts) {
				muts.forEach(function (m) {
					Array.prototype.forEach.call(m.addedNodes, function (n) {
						if (n.nodeType !== 1) { return; }
						if (n.matches('select') || n.querySelector('select')) { AppInputs.initSelects(n.parentNode || doc); }
						if (n.matches('input.input-money, input.input-rate') || n.querySelector('input.input-money, input.input-rate')) { AppInputs.refresh(n); }
					});
				});
			}).observe(doc.body, { childList: true, subtree: true });
		}
	}

	function start() {
		if (AppInputs._booted) { return; }
		if (!root.jQuery) {
			loadScript('https://code.jquery.com/jquery-3.6.0.min.js', start);
			return;
		}
		AppInputs._booted = true;
		bind(root.jQuery);
	}

	if (doc.readyState === 'loading') { doc.addEventListener('DOMContentLoaded', start); } else { start(); }

	return AppInputs;
});