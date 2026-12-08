/**
 * ArchonDigital Theme — Progressive Enhancement Script.
 * Zero external dependencies. No fake form submission or data persistence.
 */
( function () {
	'use strict';

	document.documentElement.classList.add( 'archondigital-js-ready' );

	/**
	 * 1. Auto-generate Table of Contents for Single Post Articles.
	 */
	function initArticleToc() {
		const content = document.querySelector( '.ad-single-article .ad-entry-content' );
		const tocWrappers = document.querySelectorAll( '[data-ad-toc-wrapper]' );
		if ( ! content || 0 === tocWrappers.length ) {
			return;
		}

		const headings = Array.from( content.querySelectorAll( 'h2, h3' ) );
		if ( headings.length < 2 ) {
			tocWrappers.forEach( function ( wrap ) {
				wrap.setAttribute( 'hidden', 'hidden' );
			} );
			return;
		}

		const items = headings.map( function ( heading, index ) {
			if ( ! heading.id ) {
				const slug = ( heading.textContent || '' )
					.toLowerCase()
					.trim()
					.replace( /[^a-z0-9\s-]/g, '' )
					.replace( /\s+/g, '-' );
				heading.id = slug ? slug + '-' + ( index + 1 ) : 'bagian-' + ( index + 1 );
			}
			return {
				id: heading.id,
				text: ( heading.textContent || '' ).trim(),
				level: heading.tagName.toLowerCase(),
			};
		} );

		tocWrappers.forEach( function ( wrap ) {
			const list = wrap.querySelector( '[data-ad-toc-list]' );
			if ( ! list ) {
				return;
			}
			list.innerHTML = '';
			items.forEach( function ( item ) {
				const li = document.createElement( 'li' );
				if ( 'h3' === item.level ) {
					li.style.paddingLeft = '12px';
				}
				const link = document.createElement( 'a' );
				link.href = '#' + item.id;
				link.textContent = item.text;
				li.appendChild( link );
				list.appendChild( li );
			} );
			wrap.removeAttribute( 'hidden' );
		} );
	}

	/**
	 * 2. Portfolio Category Filter & Accessible Detail Modal.
	 */
	function initPortfolioInteractions() {
		const section = document.querySelector( '[data-ad-portfolio]' );
		if ( ! section ) {
			return;
		}

		const filterBtns = Array.from( section.querySelectorAll( '[data-ad-filter]' ) );
		const cards = Array.from( section.querySelectorAll( '[data-ad-category]' ) );
		const emptyState = section.querySelector( '[data-ad-empty]' );
		const countEl = section.querySelector( '[data-ad-portfolio-count]' );

		function applyFilter( category ) {
			let visible = 0;
			cards.forEach( function ( card ) {
				const raw = ( card.getAttribute( 'data-ad-category' ) || '' ).split( /\s+/ );
				const match = 'Semua' === category || raw.includes( category );
				if ( match ) {
					card.removeAttribute( 'hidden' );
					visible++;
				} else {
					card.setAttribute( 'hidden', 'hidden' );
				}
			} );

			filterBtns.forEach( function ( btn ) {
				const active = btn.getAttribute( 'data-ad-filter' ) === category;
				btn.setAttribute( 'aria-pressed', active ? 'true' : 'false' );
			} );

			if ( countEl ) {
				countEl.textContent = countEl.getAttribute( 'data-label-template' )
					? countEl.getAttribute( 'data-label-template' ).replace( '%d', String( visible ) )
					: String( visible );
			}

			if ( emptyState ) {
				if ( 0 === visible ) {
					emptyState.removeAttribute( 'hidden' );
				} else {
					emptyState.setAttribute( 'hidden', 'hidden' );
				}
			}
		}

		filterBtns.forEach( function ( btn ) {
			btn.addEventListener( 'click', function () {
				applyFilter( btn.getAttribute( 'data-ad-filter' ) || 'Semua' );
			} );
		} );

		const resetBtn = section.querySelector( '[data-ad-filter-reset]' );
		if ( resetBtn ) {
			resetBtn.addEventListener( 'click', function () {
				applyFilter( 'Semua' );
			} );
		}

		const modal = document.getElementById( 'ad-portfolio-modal' );
		if ( ! modal ) {
			return;
		}
		const closeBtn = modal.querySelector( '[data-ad-modal-close]' );
		const mLabel = modal.querySelector( '[data-ad-m-label]' );
		const mCat = modal.querySelector( '[data-ad-m-cat]' );
		const mTitle = modal.querySelector( '[data-ad-m-title]' );
		const mNote = modal.querySelector( '[data-ad-m-note]' );
		const mStack = modal.querySelector( '[data-ad-m-stack]' );
		const mImg = modal.querySelector( '[data-ad-m-img]' );
		const mList = modal.querySelector( '[data-ad-m-highlights]' );
		let lastFocused = null;

		function closeModal() {
			modal.setAttribute( 'hidden', 'hidden' );
			if ( lastFocused && typeof lastFocused.focus === 'function' ) {
				lastFocused.focus();
			}
		}

		section.querySelectorAll( '[data-ad-modal-open]' ).forEach( function ( trigger ) {
			trigger.addEventListener( 'click', function () {
				lastFocused = trigger;
				if ( mLabel ) mLabel.textContent = trigger.getAttribute( 'data-label' ) || 'Demo Konsep';
				if ( mCat ) mCat.textContent = trigger.getAttribute( 'data-category' ) || '';
				if ( mTitle ) mTitle.textContent = trigger.getAttribute( 'data-title' ) || '';
				if ( mNote ) mNote.textContent = trigger.getAttribute( 'data-note' ) || '';
				if ( mStack ) mStack.textContent = trigger.getAttribute( 'data-stack' ) || '';
				if ( mImg ) {
					mImg.setAttribute( 'src', trigger.getAttribute( 'data-image' ) || '' );
					mImg.setAttribute( 'alt', trigger.getAttribute( 'data-title' ) || '' );
				}
				if ( mList ) {
					mList.innerHTML = '';
					const items = ( trigger.getAttribute( 'data-highlights' ) || '' ).split( '|' );
					items.forEach( function ( text ) {
						if ( ! text.trim() ) return;
						const li = document.createElement( 'li' );
						li.textContent = text.trim();
						mList.appendChild( li );
					} );
				}
				modal.removeAttribute( 'hidden' );
				if ( closeBtn ) closeBtn.focus();
			} );
		} );

		if ( closeBtn ) {
			closeBtn.addEventListener( 'click', closeModal );
		}

		modal.addEventListener( 'click', function ( event ) {
			if ( event.target === modal ) {
				closeModal();
			}
		} );

		document.addEventListener( 'keydown', function ( event ) {
			if ( 'Escape' === event.key && ! modal.hasAttribute( 'hidden' ) ) {
				closeModal();
			}
		} );
	}

	/**
	 * 3. Services Category Filter.
	 */
	function initServiceFilters() {
		const container = document.querySelector( '[data-ad-services]' );
		if ( ! container ) {
			return;
		}

		const filterBtns = Array.from( container.querySelectorAll( '[data-ad-service-filter]' ) );
		const cards = Array.from( container.querySelectorAll( '[data-ad-service-cat]' ) );

		filterBtns.forEach( function ( btn ) {
			btn.addEventListener( 'click', function () {
				const category = btn.getAttribute( 'data-ad-service-filter' ) || 'all';
				filterBtns.forEach( function ( b ) {
					b.setAttribute( 'aria-pressed', b === btn ? 'true' : 'false' );
				} );
				cards.forEach( function ( card ) {
					const raw = ( card.getAttribute( 'data-ad-service-cat' ) || '' ).split( /\s+/ );
					if ( 'all' === category || raw.includes( category ) ) {
						card.removeAttribute( 'hidden' );
					} else {
						card.setAttribute( 'hidden', 'hidden' );
					}
				} );
			} );
		} );
	}

	/**
	 * 4. Pricing Package Mode Switcher (Pembuatan Baru vs Maintenance & Add-On).
	 */
	function initPricingTabs() {
		const container = document.querySelector( '[data-ad-pricing]' );
		if ( ! container ) {
			return;
		}

		const tabs = Array.from( container.querySelectorAll( '[data-ad-pricing-tab]' ) );
		const panels = Array.from( container.querySelectorAll( '[data-ad-pricing-panel]' ) );

		tabs.forEach( function ( tab ) {
			tab.addEventListener( 'click', function () {
				const target = tab.getAttribute( 'data-ad-pricing-tab' );
				tabs.forEach( function ( item ) {
					item.setAttribute( 'aria-selected', item === tab ? 'true' : 'false' );
				} );
				panels.forEach( function ( panel ) {
					if ( panel.getAttribute( 'data-ad-pricing-panel' ) === target ) {
						panel.removeAttribute( 'hidden' );
					} else {
						panel.setAttribute( 'hidden', 'hidden' );
					}
				} );
			} );
		} );
	}

	/**
	 * 5. Client Brief 3-Step Visual UI Switcher (Preview Only — No Data Submission).
	 */
	function initClientBriefPreview() {
		const container = document.querySelector( '[data-ad-brief-preview]' );
		if ( ! container ) {
			return;
		}

		const tabs = Array.from( container.querySelectorAll( '[data-ad-brief-step-btn]' ) );
		const panels = Array.from( container.querySelectorAll( '[data-ad-brief-panel]' ) );

		function showStep( step ) {
			tabs.forEach( function ( tab ) {
				const active = tab.getAttribute( 'data-ad-brief-step-btn' ) === step;
				tab.setAttribute( 'aria-selected', active ? 'true' : 'false' );
				tab.setAttribute( 'aria-pressed', active ? 'true' : 'false' );
			} );
			panels.forEach( function ( panel ) {
				if ( panel.getAttribute( 'data-ad-brief-panel' ) === step ) {
					panel.removeAttribute( 'hidden' );
				} else {
					panel.setAttribute( 'hidden', 'hidden' );
				}
			} );
		}

		tabs.forEach( function ( tab ) {
			tab.addEventListener( 'click', function () {
				showStep( tab.getAttribute( 'data-ad-brief-step-btn' ) || '1' );
			} );
		} );

		container.querySelectorAll( '[data-ad-brief-goto]' ).forEach( function ( btn ) {
			btn.addEventListener( 'click', function () {
				showStep( btn.getAttribute( 'data-ad-brief-goto' ) || '1' );
			} );
		} );
	}

	/**
	 * 6. Prevent non-backend preview forms from submitting falsely.
	 */
	function initPreviewFormNotice() {
		document.querySelectorAll( '[data-ad-preview-form]' ).forEach( function ( form ) {
			form.addEventListener( 'submit', function ( event ) {
				event.preventDefault();
				const notice = form.querySelector( '[data-ad-form-status]' );
				if ( notice ) {
					notice.removeAttribute( 'hidden' );
					notice.focus();
				}
			} );
		} );
	}

	/**
	 * 7. Header Navigation: Desktop Dropdown (Hover/Click/Keyboard) & Mobile Drawer.
	 */
	function initHeaderNavigation() {
		const header = document.querySelector( '[data-ad-site-header]' );
		if ( ! header ) {
			return;
		}

		const nav = header.querySelector( '[data-ad-primary-nav]' );
		const navToggle = header.querySelector( '[data-ad-nav-toggle]' );
		const backdrop = header.querySelector( '[data-ad-nav-backdrop]' );
		const dropdowns = Array.from( header.querySelectorAll( '[data-ad-dropdown]' ) );
		const desktopQuery = window.matchMedia( '(min-width: 1024px)' );

		function isDesktop() {
			return desktopQuery.matches;
		}

		function setNavDrawerState( open ) {
			if ( ! nav || ! navToggle ) {
				return;
			}

			const openLabel = navToggle.getAttribute( 'data-label-open' ) || 'Buka menu navigasi';
			const closeLabel = navToggle.getAttribute( 'data-label-close' ) || 'Tutup menu navigasi';

			nav.classList.toggle( 'is-menu-open', open );
			navToggle.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
			navToggle.setAttribute( 'aria-label', open ? closeLabel : openLabel );

			if ( backdrop ) {
				if ( open ) {
					backdrop.removeAttribute( 'hidden' );
				} else {
					backdrop.setAttribute( 'hidden', 'hidden' );
				}
			}

			if ( open && ! isDesktop() ) {
				dropdowns.forEach( function ( dropdown ) {
					if ( 'true' === dropdown.getAttribute( 'data-ad-has-active-child' ) ) {
						const toggle = dropdown.querySelector( '[data-ad-dropdown-toggle]' );
						dropdown.classList.add( 'is-open' );
						if ( toggle ) {
							toggle.setAttribute( 'aria-expanded', 'true' );
						}
					}
				} );
			}
		}

		const dropdownControllers = dropdowns.map( function ( dropdown ) {
			const toggle = dropdown.querySelector( '[data-ad-dropdown-toggle]' );
			const menu = dropdown.querySelector( '[data-ad-dropdown-menu]' );
			const sublinks = menu ? Array.from( menu.querySelectorAll( 'a' ) ) : [];
			let clickPinned = false;
			let hoverOpenedAt = 0;
			let closeTimer = null;

			function clearCloseTimer() {
				if ( closeTimer ) {
					window.clearTimeout( closeTimer );
					closeTimer = null;
				}
			}

			function isOpen() {
				return dropdown.classList.contains( 'is-open' );
			}

			function open( pin ) {
				clearCloseTimer();
				dropdown.classList.add( 'is-open' );
				if ( toggle ) {
					toggle.setAttribute( 'aria-expanded', 'true' );
				}
				if ( pin ) {
					clickPinned = true;
				}
			}

			function close() {
				clearCloseTimer();
				dropdown.classList.remove( 'is-open' );
				if ( toggle ) {
					toggle.setAttribute( 'aria-expanded', 'false' );
				}
				clickPinned = false;
				hoverOpenedAt = 0;
			}

			if ( toggle ) {
				toggle.addEventListener( 'click', function () {
					if ( ! isDesktop() ) {
						if ( isOpen() ) {
							close();
						} else {
							open( true );
						}
						return;
					}

					if ( isOpen() ) {
						if ( clickPinned || ( hoverOpenedAt && Date.now() - hoverOpenedAt > 250 ) ) {
							close();
						} else {
							clickPinned = true;
						}
					} else {
						open( true );
					}
				} );

				toggle.addEventListener( 'keydown', function ( event ) {
					if ( 'ArrowDown' === event.key && sublinks.length > 0 ) {
						event.preventDefault();
						open( true );
						sublinks[ 0 ].focus();
					} else if ( 'ArrowUp' === event.key && sublinks.length > 0 ) {
						event.preventDefault();
						open( true );
						sublinks[ sublinks.length - 1 ].focus();
					} else if ( 'Escape' === event.key && isOpen() ) {
						event.preventDefault();
						event.stopPropagation();
						close();
						toggle.focus();
					}
				} );
			}

			sublinks.forEach( function ( link, index ) {
				link.addEventListener( 'keydown', function ( event ) {
					if ( 'ArrowDown' === event.key ) {
						event.preventDefault();
						sublinks[ ( index + 1 ) % sublinks.length ].focus();
					} else if ( 'ArrowUp' === event.key ) {
						event.preventDefault();
						sublinks[ ( index - 1 + sublinks.length ) % sublinks.length ].focus();
					} else if ( 'Home' === event.key ) {
						event.preventDefault();
						sublinks[ 0 ].focus();
					} else if ( 'End' === event.key ) {
						event.preventDefault();
						sublinks[ sublinks.length - 1 ].focus();
					} else if ( 'Escape' === event.key ) {
						event.preventDefault();
						event.stopPropagation();
						close();
						if ( toggle ) {
							toggle.focus();
						}
					}
				} );
			} );

			dropdown.addEventListener( 'mouseenter', function () {
				if ( ! isDesktop() ) {
					return;
				}
				clearCloseTimer();
				if ( ! isOpen() ) {
					hoverOpenedAt = Date.now();
					open( false );
				}
			} );

			dropdown.addEventListener( 'mouseleave', function () {
				if ( ! isDesktop() || clickPinned ) {
					return;
				}
				clearCloseTimer();
				closeTimer = window.setTimeout( function () {
					if ( ! dropdown.contains( document.activeElement ) ) {
						close();
					}
				}, 140 );
			} );

			dropdown.addEventListener( 'focusout', function () {
				if ( ! isDesktop() ) {
					return;
				}
				window.setTimeout( function () {
					if ( ! dropdown.contains( document.activeElement ) && ! dropdown.matches( ':hover' ) ) {
						close();
					}
				}, 0 );
			} );

			return {
				el: dropdown,
				isOpen: isOpen,
				close: close,
			};
		} );

		if ( navToggle && nav ) {
			navToggle.addEventListener( 'click', function () {
				const willOpen = ! nav.classList.contains( 'is-menu-open' );
				setNavDrawerState( willOpen );
			} );
		}

		if ( backdrop ) {
			backdrop.addEventListener( 'click', function () {
				setNavDrawerState( false );
			} );
		}

		if ( nav ) {
			nav.querySelectorAll( 'a' ).forEach( function ( link ) {
				link.addEventListener( 'click', function () {
					if ( ! isDesktop() ) {
						setNavDrawerState( false );
					}
				} );
			} );
		}

		document.addEventListener( 'click', function ( event ) {
			dropdownControllers.forEach( function ( controller ) {
				if ( controller.isOpen() && ! controller.el.contains( event.target ) ) {
					controller.close();
				}
			} );

			if (
				! isDesktop() &&
				nav &&
				nav.classList.contains( 'is-menu-open' ) &&
				! header.contains( event.target )
			) {
				setNavDrawerState( false );
			}
		} );

		document.addEventListener( 'keydown', function ( event ) {
			if ( 'Escape' !== event.key ) {
				return;
			}

			let closedAnyDropdown = false;
			dropdownControllers.forEach( function ( controller ) {
				if ( controller.isOpen() ) {
					controller.close();
					closedAnyDropdown = true;
				}
			} );

			if ( ! closedAnyDropdown && nav && nav.classList.contains( 'is-menu-open' ) ) {
				setNavDrawerState( false );
				if ( navToggle ) {
					navToggle.focus();
				}
			}
		} );

		function handleViewportChange( event ) {
			if ( event.matches ) {
				setNavDrawerState( false );
				dropdownControllers.forEach( function ( controller ) {
					controller.close();
				} );
			}
		}

		if ( typeof desktopQuery.addEventListener === 'function' ) {
			desktopQuery.addEventListener( 'change', handleViewportChange );
		} else if ( typeof desktopQuery.addListener === 'function' ) {
			desktopQuery.addListener( handleViewportChange );
		}
	}

	/**
	 * 8. Progressive Enhancement: Auto-submit server-side sort selects (Articles / Products).
	 */
	function initAutoSubmitSelects() {
		document.querySelectorAll( '[data-ad-auto-submit]' ).forEach( function ( selectEl ) {
			selectEl.addEventListener( 'change', function () {
				const form = selectEl.closest( 'form' );
				if ( form ) {
					form.submit();
				}
			} );
		} );
	}

	initHeaderNavigation();
	initArticleToc();
	initPortfolioInteractions();
	initServiceFilters();
	initPricingTabs();
	initClientBriefPreview();
	initPreviewFormNotice();
	initAutoSubmitSelects();
} )();
