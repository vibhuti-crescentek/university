/**
 * University theme: header, hero slider and lead-form popup.
 * Vanilla JS, no dependencies.
 */
(function () {
	'use strict';

	var MOBILE_NAV_BREAKPOINT = 992;
	var LEAD_FORM_HASH = '#register-interest';
	var i18n = (window.universityTheme && window.universityTheme.i18n) || {
		required: '%s is required.',
		email: 'Enter a valid email address.',
		phone: 'Enter a valid phone number.'
	};

	document.addEventListener('DOMContentLoaded', function () {
		initHeaderHeight();
		initMobileNav();
		initHeroSlider();
		initLeadForm();
	});

	/**
	 * Expose the header's bottom edge as --header-h so the mobile drawer starts right under it.
	 */
	function updateHeaderHeight() {
		var header = document.getElementById('header');
		if (header) {
			document.documentElement.style.setProperty('--header-h', header.getBoundingClientRect().bottom + 'px');
		}
	}

	function initHeaderHeight() {
		updateHeaderHeight();
		window.addEventListener('resize', updateHeaderHeight);
	}

	/* ---------------------------------------------------------------------
	 * Mobile navigation
	 * ------------------------------------------------------------------- */

	var navToggle;
	var nav;

	function setNavOpen(open) {
		if (!navToggle || !nav) return;
		if (open) updateHeaderHeight();
		navToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
		nav.classList.toggle('is-open', open);
		document.body.classList.toggle('has-nav-open', open);
	}

	function initMobileNav() {
		navToggle = document.querySelector('.menu-toggle');
		nav = document.getElementById('main-nav');
		if (!navToggle || !nav) return;

		navToggle.addEventListener('click', function () {
			setNavOpen(navToggle.getAttribute('aria-expanded') !== 'true');
		});

		nav.addEventListener('click', function (e) {
			if (e.target.closest('a') && window.innerWidth <= MOBILE_NAV_BREAKPOINT) {
				setNavOpen(false);
			}
		});

		document.addEventListener('keydown', function (e) {
			if (e.key === 'Escape' && nav.classList.contains('is-open')) {
				setNavOpen(false);
				navToggle.focus();
			}
		});

		window.addEventListener('resize', function () {
			if (window.innerWidth > MOBILE_NAV_BREAKPOINT && nav.classList.contains('is-open')) {
				setNavOpen(false);
			}
		});
	}

	/* ---------------------------------------------------------------------
	 * Hero slider
	 * ------------------------------------------------------------------- */

	function initHeroSlider() {
		var slider = document.getElementById('hero-slider');
		if (!slider) return;

		var hero = slider.closest('.hero') || slider;
		var slides = slider.querySelectorAll('.hero-slide');
		var dots = document.querySelectorAll('#hero-dots .hero-dot');
		var prevBtn = document.getElementById('hero-prev');
		var nextBtn = document.getElementById('hero-next');
		var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

		if (slides.length < 2) return;

		var current = 0;
		var timer = null;
		var INTERVAL = 6000;

		function goTo(index) {
			slides[current].classList.remove('hero-slide--active');
			slides[current].setAttribute('aria-hidden', 'true');
			if (dots[current]) {
				dots[current].classList.remove('hero-dot--active');
				dots[current].setAttribute('aria-current', 'false');
			}

			current = (index + slides.length) % slides.length;

			slides[current].classList.add('hero-slide--active');
			slides[current].removeAttribute('aria-hidden');
			if (dots[current]) {
				dots[current].classList.add('hero-dot--active');
				dots[current].setAttribute('aria-current', 'true');
			}
		}

		function stop() {
			if (timer) clearInterval(timer);
			timer = null;
		}

		function start() {
			if (reduceMotion) return;
			stop();
			timer = setInterval(function () { goTo(current + 1); }, INTERVAL);
		}

		function step(delta) {
			goTo(current + delta);
			start();
		}

		if (nextBtn) nextBtn.addEventListener('click', function () { step(1); });
		if (prevBtn) prevBtn.addEventListener('click', function () { step(-1); });

		dots.forEach(function (dot, i) {
			dot.addEventListener('click', function () {
				goTo(i);
				start();
			});
		});

		// Pause while the pointer or keyboard focus is inside the hero.
		hero.addEventListener('mouseenter', stop);
		hero.addEventListener('mouseleave', start);
		hero.addEventListener('focusin', stop);
		hero.addEventListener('focusout', function (e) {
			if (!hero.contains(e.relatedTarget)) start();
		});

		var touchStartX = 0;
		slider.addEventListener('touchstart', function (e) {
			touchStartX = e.touches[0].clientX;
		}, { passive: true });
		slider.addEventListener('touchend', function (e) {
			var diff = touchStartX - e.changedTouches[0].clientX;
			if (Math.abs(diff) > 40) step(diff > 0 ? 1 : -1);
		}, { passive: true });

		start();
	}

	/* ---------------------------------------------------------------------
	 * Lead-form popup and thank-you screen
	 * ------------------------------------------------------------------- */

	function initLeadForm() {
		var modal = document.getElementById('register-interest-modal');
		if (!modal) return;

		var dialog = modal.querySelector('.modal-dialog');
		var form = document.getElementById('register-form');
		var formView = document.getElementById('modal-form-view');
		var successView = document.getElementById('modal-success-view');
		var lastTrigger = null;
		var closeTimer = null;

		function focusable() {
			return Array.prototype.filter.call(
				dialog.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'),
				function (el) { return el.offsetParent !== null; }
			);
		}

		function preselect(id, value) {
			var field = form && value ? form.querySelector('#' + id) : null;
			if (!field) return;
			Array.prototype.some.call(field.options, function (option) {
				if (option.value === value) {
					field.value = value;
					return true;
				}
				return false;
			});
		}

		function open(trigger) {
			if (closeTimer) {
				clearTimeout(closeTimer);
				closeTimer = null;
			}
			lastTrigger = trigger || document.activeElement;
			setNavOpen(false);

			// "Enquire now" on a programme page preselects that programme and its level.
			if (trigger && trigger.getAttribute) {
				preselect('level-interest', trigger.getAttribute('data-level'));
				preselect('prog-interest', trigger.getAttribute('data-programme'));
			}

			modal.removeAttribute('hidden');
			void modal.offsetHeight; // Reflow so the opening transition runs.
			modal.classList.add('is-open');
			document.body.classList.add('has-modal-open');

			var first = form ? form.querySelector('select, input') : null;
			setTimeout(function () { (first || dialog).focus(); }, 120);
		}

		function close() {
			modal.classList.remove('is-open');
			document.body.classList.remove('has-modal-open');

			closeTimer = setTimeout(function () {
				modal.setAttribute('hidden', '');
				resetForm();
				closeTimer = null;
			}, 220);

			if (window.location.hash === LEAD_FORM_HASH && window.history.replaceState) {
				window.history.replaceState(null, '', window.location.pathname + window.location.search);
			}
			if (lastTrigger && typeof lastTrigger.focus === 'function') {
				lastTrigger.focus();
			}
		}

		function isOpen() {
			return modal.classList.contains('is-open');
		}

		function resetForm() {
			if (!form) return;
			form.reset();
			form.querySelectorAll('[aria-invalid]').forEach(function (field) {
				setFieldError(field, '');
			});
			formView.removeAttribute('hidden');
			successView.setAttribute('hidden', '');
		}

		// One delegated listener opens the popup from any current or future trigger.
		document.addEventListener('click', function (e) {
			var trigger = e.target.closest('[data-open-lead-form], a[href$="' + LEAD_FORM_HASH + '"]');
			if (trigger) {
				e.preventDefault();
				open(trigger);
				return;
			}

			if (e.target.closest('[data-close-lead-form]') || e.target === modal) {
				close();
			}
		});

		document.addEventListener('keydown', function (e) {
			if (!isOpen()) return;

			if (e.key === 'Escape') {
				close();
				return;
			}

			if (e.key === 'Tab') {
				var items = focusable();
				if (!items.length) return;
				var first = items[0];
				var last = items[items.length - 1];

				if (e.shiftKey && document.activeElement === first) {
					e.preventDefault();
					last.focus();
				} else if (!e.shiftKey && document.activeElement === last) {
					e.preventDefault();
					first.focus();
				}
			}
		});

		if (window.location.hash === LEAD_FORM_HASH) {
			open(null);
		}

		if (form) initFormValidation(form, formView, successView);
	}

	function setFieldError(field, message) {
		var error = document.getElementById(field.id + '-error');

		if (message) {
			field.setAttribute('aria-invalid', 'true');
		} else {
			field.removeAttribute('aria-invalid');
		}

		if (error) {
			error.textContent = message;
			error.hidden = !message;
		}
	}

	function validateField(field) {
		var value = (field.value || '').trim();
		var label = field.closest('.form-group').querySelector('label');
		var name = label ? label.firstChild.textContent.trim() : '';

		if (!value || (field.type === 'tel' && value === '+91')) {
			return i18n.required.replace('%s', name);
		}
		if (field.type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) {
			return i18n.email;
		}
		if (field.type === 'tel' && !/^\+?[0-9\s-]{8,16}$/.test(value)) {
			return i18n.phone;
		}
		return '';
	}

	function initFormValidation(form, formView, successView) {
		// Re-check a field once the user changes it after a failed submit.
		form.addEventListener('change', function (e) {
			if (e.target.hasAttribute('aria-invalid')) {
				setFieldError(e.target, validateField(e.target));
			}
		});

		form.addEventListener('submit', function (e) {
			e.preventDefault();

			var firstInvalid = null;
			form.querySelectorAll('[required]').forEach(function (field) {
				var message = validateField(field);
				setFieldError(field, message);
				if (message && !firstInvalid) firstInvalid = field;
			});

			if (firstInvalid) {
				firstInvalid.focus();
				return;
			}

			// The brief only asks for the thank-you screen, so the lead is not sent anywhere.
			formView.setAttribute('hidden', '');
			successView.removeAttribute('hidden');

			var title = successView.querySelector('.success-banner__title');
			if (title) title.focus();
		});
	}
})();
