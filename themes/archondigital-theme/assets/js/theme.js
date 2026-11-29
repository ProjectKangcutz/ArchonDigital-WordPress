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

		function applyFilter( category ) {
			let visible = 0;
			cards.forEach( function ( card ) {
				const match = 'Semua' === category || card.getAttribute( 'data-ad-category' ) === category;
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
				if ( mLabel ) mLabel.textContent = trigger.getAttribute( 'data-label' ) || 'Demo';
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
	 * 3. Products Catalog Filter & License / Tab Preview (No Fake Checkout).
	 */
	function initProductsCatalog() {
		const section = document.querySelector( '[data-ad-products]' );
		if ( ! section ) {
			return;
		}

		const filterBtns = Array.from( section.querySelectorAll( '[data-ad-prod-filter]' ) );
		const searchInput = section.querySelector( '[data-ad-prod-search]' );
		const cards = Array.from( section.querySelectorAll( '[data-ad-prod-cat]' ) );
		let activeCat = 'Semua';

		function updateGrid() {
			const query = searchInput ? searchInput.value.toLowerCase().trim() : '';
			cards.forEach( function ( card ) {
				const catMatch = 'Semua' === activeCat || card.getAttribute( 'data-ad-prod-cat' ) === activeCat;
				const textMatch = ! query || ( card.textContent || '' ).toLowerCase().includes( query );
				if ( catMatch && textMatch ) {
					card.removeAttribute( 'hidden' );
				} else {
					card.setAttribute( 'hidden', 'hidden' );
				}
			} );
		}

		filterBtns.forEach( function ( btn ) {
			btn.addEventListener( 'click', function () {
				activeCat = btn.getAttribute( 'data-ad-prod-filter' ) || 'Semua';
				filterBtns.forEach( function ( b ) {
					b.setAttribute( 'aria-pressed', b === btn ? 'true' : 'false' );
				} );
				updateGrid();
			} );
		} );

		if ( searchInput ) {
			searchInput.addEventListener( 'input', updateGrid );
		}

		// Visual license switchers inside each product preview card.
		section.querySelectorAll( '[data-ad-license-btn]' ).forEach( function ( btn ) {
			btn.addEventListener( 'click', function () {
				const card = btn.closest( '[data-ad-prod-cat]' );
				if ( ! card ) return;
				const priceTarget = card.querySelector( '[data-ad-price-display]' );
				const nextPrice = btn.getAttribute( 'data-price' );
				if ( priceTarget && nextPrice ) {
					priceTarget.textContent = nextPrice;
				}
				card.querySelectorAll( '[data-ad-license-btn]' ).forEach( function ( b ) {
					b.setAttribute( 'aria-pressed', b === btn ? 'true' : 'false' );
				} );
			} );
		} );
	}

	/**
	 * 4. Client Brief 3-Step Visual UI Switcher (Preview Only — No Data Submission).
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
	 * 5. Prevent non-backend preview forms from submitting falsely.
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

	initArticleToc();
	initPortfolioInteractions();
	initProductsCatalog();
	initClientBriefPreview();
	initPreviewFormNotice();
} )();
