/* RankinAI v2: deferred vanilla JS. No jQuery, no libraries.
 * - Mobile menu toggle.
 * - First-visit attribution cookie (UTMs, gclid, landing page) that fills the
 *   hidden form fields already in the HTML.
 * - Inline form errors (same text as the server-side check); nothing is
 *   tracked on a validation error.
 * - GA4 and Clarity load after the first interaction, only when configured.
 * - cta_click, audit_request_submit, contact_form_submit, booking_complete.
 * - Calendly loads on click only, into an in-page panel. "Book a call" stays a
 *   normal link without JS or on modified clicks.
 */
(function () {
	'use strict';
	var cfg = window.rkConfig || {};
	var doc = document;

	function track(name, params) {
		params = params || {};
		params.page_path = location.pathname;
		if (typeof window.gtag === 'function') {
			window.gtag('event', name, params);
		}
	}

	/* Analytics: load on first interaction or when idle. */
	var analyticsLoaded = false;
	function loadAnalytics() {
		if (analyticsLoaded) { return; }
		analyticsLoaded = true;
		if (cfg.ga4) {
			var s = doc.createElement('script');
			s.async = true;
			s.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(cfg.ga4);
			doc.head.appendChild(s);
			window.gtag('js', new Date());
			window.gtag('config', cfg.ga4, cfg.dev ? { debug_mode: true, traffic_type: 'internal' } : {});
		}
		if (cfg.clarity) {
			(function (c, l, a, r, i) {
				c[a] = c[a] || function () { (c[a].q = c[a].q || []).push(arguments); };
				var t = l.createElement(r); t.async = 1; t.src = 'https://www.clarity.ms/tag/' + i;
				var y = l.getElementsByTagName(r)[0]; y.parentNode.insertBefore(t, y);
			})(window, doc, 'clarity', 'script', cfg.clarity);
		}
	}
	if (cfg.ga4 || cfg.clarity) {
		['pointerdown', 'keydown', 'scroll', 'touchstart'].forEach(function (ev) {
			window.addEventListener(ev, loadAnalytics, { once: true, passive: true });
		});
		window.addEventListener('load', function () {
			(window.requestIdleCallback || function (fn) { setTimeout(fn, 3500); })(loadAnalytics, { timeout: 5000 });
		});
		if (cfg.event) { loadAnalytics(); }
	}

	/* Success events, decided by the server after a valid send. */
	if (cfg.event) {
		track(cfg.event, {});
	}
	try {
		if (cfg.path === '/visibility-audit/booked/' && sessionStorage.getItem('rk_cf7_audit') === '1') {
			sessionStorage.removeItem('rk_cf7_audit');
			if (cfg.event !== 'audit_request_submit') { track('audit_request_submit', {}); }
		}
	} catch (e) { /* storage blocked */ }

	/* Mobile menu. */
	var toggle = doc.querySelector('.menu-toggle');
	var drawer = doc.getElementById('drawer');
	function setMenu(open) {
		toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
		toggle.setAttribute('aria-label', toggle.getAttribute(open ? 'data-label-close' : 'data-label-open'));
		drawer.hidden = !open;
		doc.body.classList.toggle('drawer-open', open);
	}
	if (toggle && drawer) {
		toggle.addEventListener('click', function () { setMenu(toggle.getAttribute('aria-expanded') !== 'true'); });
		doc.addEventListener('keydown', function (e) {
			if (e.key === 'Escape' && toggle.getAttribute('aria-expanded') === 'true') { setMenu(false); toggle.focus(); }
		});
		window.matchMedia('(min-width: 1024px)').addEventListener('change', function (m) { if (m.matches) { setMenu(false); } });
	}

	/* First-visit attribution cookie. */
	var KEYS = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'gclid', 'landing_page'];
	function readAttr() {
		var m = doc.cookie.match(/(?:^|;\s*)rk_attr=([^;]*)/);
		if (!m) { return null; }
		try { return JSON.parse(decodeURIComponent(m[1])); } catch (e) { return null; }
	}
	var attr = readAttr();
	if (!attr) {
		var q = new URLSearchParams(location.search);
		attr = { landing_page: location.pathname + location.search };
		KEYS.slice(0, 6).forEach(function (k) { if (q.get(k)) { attr[k] = q.get(k).slice(0, 200); } });
		doc.cookie = 'rk_attr=' + encodeURIComponent(JSON.stringify(attr)) + ';path=/;max-age=7776000;SameSite=Lax' + (location.protocol === 'https:' ? ';Secure' : '');
	}
	KEYS.forEach(function (k) {
		doc.querySelectorAll('input[data-attr="' + k + '"], .cf7-wrap input[name="' + k + '"]').forEach(function (input) {
			if (!input.value && attr[k]) { input.value = attr[k]; }
		});
	});

	/* Inline validation (mirrors inc/forms.php). */
	function urlOk(v) {
		v = v.replace(/\s+/g, '').replace(/^(https?:)?\/\//i, '');
		return /^[^\/?#]+\.[^\/?#]{2,}/.test(v);
	}
	function emailOk(v) { return /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v.trim()); }
	function showError(field, on) {
		var wrap = field.closest('.field');
		var err = doc.getElementById(field.id + '-error');
		if (!wrap || !err) { return; }
		wrap.classList.toggle('is-invalid', on);
		err.hidden = !on;
		if (on) {
			err.querySelector('span').textContent = field.getAttribute('data-error');
			field.setAttribute('aria-invalid', 'true');
		} else {
			field.removeAttribute('aria-invalid');
		}
	}
	function check(field) {
		var v = field.value || '';
		var bad = false;
		if (field.name === 'website_url' && field.required) { bad = !urlOk(v); }
		else if (field.type === 'email') { bad = !emailOk(v); }
		else if (field.required) { bad = !v.trim(); }
		if (field.hasAttribute('data-error')) { showError(field, bad); }
		return !bad;
	}
	doc.querySelectorAll('form[data-form]').forEach(function (form) {
		form.addEventListener('submit', function (e) {
			var first = null;
			form.querySelectorAll('[data-error]').forEach(function (f) { if (!check(f) && !first) { first = f; } });
			if (first) { e.preventDefault(); first.focus(); }
		});
		form.querySelectorAll('[data-error]').forEach(function (f) {
			/* Clear an error while the visitor types (not on blur, which would move the
			   submit button under a click that is already on its way). */
			f.addEventListener('input', function () { if (f.closest('.field').classList.contains('is-invalid')) { check(f); } });
		});
	});

	/* Contact Form 7 (when a CF7 form ID is set): track only real sends. */
	doc.addEventListener('wpcf7mailsent', function (e) {
		var wrap = e.target && e.target.closest ? e.target.closest('.cf7-wrap') : null;
		var which = wrap ? wrap.getAttribute('data-cf7-form') : '';
		if (which === 'contact') { track('contact_form_submit', {}); }
		if (which === 'audit') {
			try { sessionStorage.setItem('rk_cf7_audit', '1'); } catch (err) { /* ignore */ }
			location.href = (cfg.home || '/') + 'visibility-audit/booked/';
		}
	});

	/* cta_click. */
	doc.addEventListener('click', function (e) {
		var a = e.target.closest ? e.target.closest('[data-cta]') : null;
		if (!a) { return; }
		track('cta_click', {
			location: a.getAttribute('data-cta-location') || 'inline',
			cta_type: a.getAttribute('data-cta'),
			cta_label: (a.textContent || '').trim()
		});
	});

	/* Calendly on click only, in an in-page panel. */
	var calendlyLoading = null;
	function loadCalendly() {
		if (calendlyLoading) { return calendlyLoading; }
		calendlyLoading = new Promise(function (resolve, reject) {
			var css = doc.createElement('link');
			css.rel = 'stylesheet';
			css.href = 'https://assets.calendly.com/assets/external/widget.css';
			doc.head.appendChild(css);
			var s = doc.createElement('script');
			s.src = 'https://assets.calendly.com/assets/external/widget.js';
			s.async = true;
			s.onload = resolve;
			s.onerror = reject;
			doc.head.appendChild(s);
		});
		return calendlyLoading;
	}
	var panel = null;
	doc.addEventListener('click', function (e) {
		var a = e.target.closest ? e.target.closest('a[data-calendly]') : null;
		if (!a || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) { return; }
		e.preventDefault();
		if (toggle && toggle.getAttribute('aria-expanded') === 'true') { setMenu(false); }
		var anchor = a.closest('section') || doc.querySelector('main > section');
		if (a.closest('.site-header') || a.closest('.sticky-cta') || a.closest('.site-footer')) {
			anchor = doc.querySelector('main > section');
		}
		if (!panel) {
			panel = doc.createElement('div');
			panel.className = 'calendly-panel';
			panel.setAttribute('role', 'region');
			panel.setAttribute('aria-label', a.textContent.trim());
			panel.tabIndex = -1;
			panel.innerHTML = '<div class="container"><div class="calendly-panel__frame"></div></div>';
		}
		if (anchor && anchor.parentNode) { anchor.parentNode.insertBefore(panel, anchor.nextSibling); }
		var frame = panel.querySelector('.calendly-panel__frame');
		var url = a.href || cfg.calendly;
		loadCalendly().then(function () {
			if (!frame.getAttribute('data-ready')) {
				frame.setAttribute('data-ready', '1');
				window.Calendly.initInlineWidget({ url: url, parentElement: frame });
			}
			panel.scrollIntoView({ behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'start' });
			panel.focus({ preventScroll: true });
		}, function () { location.href = url; });
	});
	window.addEventListener('message', function (e) {
		if (e.origin !== 'https://calendly.com' || !e.data || e.data.event !== 'calendly.event_scheduled') { return; }
		track('booking_complete', {});
	});

	/* Sticky mobile CTA (only when switched on in RankinAI Settings). */
	var sticky = doc.querySelector('.sticky-cta');
	var hero = doc.querySelector('main > .hero');
	if (sticky && hero && 'IntersectionObserver' in window) {
		new IntersectionObserver(function (entries) {
			sticky.hidden = entries[0].isIntersecting;
		}).observe(hero);
	}
})();
