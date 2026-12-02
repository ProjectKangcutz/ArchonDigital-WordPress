/**
 * ArchonDigital Client Portal — Progressive Enhancement Script
 * All core auth, brief submission, and dashboard flows operate via native WordPress HTTP POST/GET
 * even if JavaScript is unavailable; this script enhances mobile drawer navigation and UX guards.
 */
(function () {
	'use strict';

	document.addEventListener('DOMContentLoaded', function () {
		// 1. Mobile Dashboard Sidebar Drawer Toggle (standalone fallback & Unified My Account)
		var menuToggle = document.querySelector('[data-ad-portal-menu-toggle]');
		var sidebar = document.querySelector('[data-ad-portal-sidebar]');

		if (menuToggle && sidebar) {
			menuToggle.addEventListener('click', function () {
				var isOpen = sidebar.classList.toggle('is-open');
				menuToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
			});
		}

		var wcMenuToggle = document.querySelector('[data-ad-wc-menu-toggle]');
		var wcNav = document.querySelector('.woocommerce-account .woocommerce-MyAccount-navigation');

		if (wcMenuToggle && wcNav) {
			wcMenuToggle.addEventListener('click', function () {
				var isOpen = wcNav.classList.toggle('is-mobile-open');
				wcMenuToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
			});
		}

		// 2. Prevent accidental double submission on Client Brief form
		var briefForm = document.querySelector('[data-ad-brief-form]');
		if (briefForm) {
			briefForm.addEventListener('submit', function () {
				var submitBtn = briefForm.querySelector('[data-ad-submit-once]');
				if (submitBtn) {
					if (submitBtn.dataset.adSubmitting === '1') {
						return false;
					}
					submitBtn.dataset.adSubmitting = '1';
					submitBtn.setAttribute('aria-busy', 'true');
					submitBtn.style.opacity = '0.75';
				}
			});
		}

		// 3. Password confirmation match feedback
		var pairs = [
			['#ad-reg-password', '#ad-reg-password-confirm'],
			['#ad-reset-pw', '#ad-reset-pw2'],
			['#ad-pw-new', '#ad-pw-conf']
		];

		pairs.forEach(function (pair) {
			var primary = document.querySelector(pair[0]);
			var confirm = document.querySelector(pair[1]);
			if (!primary || !confirm) {
				return;
			}

			var syncMatch = function () {
				if (confirm.value && primary.value !== confirm.value) {
					confirm.setCustomValidity('Konfirmasi kata sandi tidak cocok.');
				} else {
					confirm.setCustomValidity('');
				}
			};

			primary.addEventListener('input', syncMatch);
			confirm.addEventListener('input', syncMatch);
		});
	});
})();
