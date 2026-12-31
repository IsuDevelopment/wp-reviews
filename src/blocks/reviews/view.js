/**
 * Front end: "Read more" toggles, carousel buttons and missing photos. No dependencies.
 */

function initTextToggles( root ) {
	root.querySelectorAll( '.isurev-more[hidden]' ).forEach( ( button ) => {
		const text = root.querySelector(
			`#${ button.getAttribute( 'aria-controls' ) }`
		);

		if ( ! text ) {
			return;
		}

		const labelMore = button.textContent;
		button.addEventListener( 'click', () => {
			const expanded = button.getAttribute( 'aria-expanded' ) === 'true';
			button.setAttribute( 'aria-expanded', String( ! expanded ) );
			button.textContent = expanded
				? labelMore
				: button.dataset.labelLess;
			text.classList.toggle( 'is-expanded', ! expanded );
		} );

		// Observed, not measured once: the block may start in a hidden tab, and text wraps again on resize.
		new window.ResizeObserver( () => {
			if ( ! text.classList.contains( 'is-expanded' ) ) {
				button.hidden = text.scrollHeight <= text.clientHeight + 1;
			}
		} ).observe( text );
	} );
}

function initSlider( root ) {
	const viewport = root.querySelector( '.isurev__viewport' );
	const buttons = root.querySelectorAll( '[data-isurev-nav]' );

	if ( ! viewport || ! buttons.length ) {
		return;
	}

	const controls = root.querySelector( '.isurev__controls' );
	const update = () => {
		const max = viewport.scrollWidth - viewport.clientWidth - 1;
		controls.hidden = max <= 0;
		buttons.forEach( ( button ) => {
			const direction = Number( button.dataset.isurevNav );
			button.disabled =
				direction < 0
					? viewport.scrollLeft <= 0
					: viewport.scrollLeft >= max;
		} );
	};

	buttons.forEach( ( button ) =>
		button.addEventListener( 'click', () => {
			const item = viewport.querySelector( '.isurev__item' );
			const step = item ? item.getBoundingClientRect().width : 300;
			viewport.scrollBy( {
				left: Number( button.dataset.isurevNav ) * step,
			} );
		} )
	);

	viewport.addEventListener( 'scroll', update, { passive: true } );
	new window.ResizeObserver( update ).observe( viewport );
}

// Google photo links expire: show the author's initial instead of a broken image.
function initPhotos( root ) {
	root.querySelectorAll( 'img[data-isurev-initial]' ).forEach( ( img ) => {
		const replace = () => {
			const initial = document.createElement( 'span' );
			initial.className = 'isurev-avatar isurev-avatar--initial';
			initial.setAttribute( 'aria-hidden', 'true' );
			initial.style.setProperty( '--isurev-hue', img.dataset.isurevHue );
			initial.textContent = img.dataset.isurevInitial;
			img.replaceWith( initial );
		};

		if ( img.complete && img.src && ! img.naturalWidth ) {
			replace();
		} else {
			img.addEventListener( 'error', replace, { once: true } );
		}
	} );
}

function init() {
	document.querySelectorAll( '.isurev' ).forEach( ( root ) => {
		if ( root.dataset.isurevReady ) {
			return;
		}
		root.dataset.isurevReady = '1';
		initPhotos( root );
		initTextToggles( root );
		if ( root.classList.contains( 'isurev--slider' ) ) {
			initSlider( root );
		}
	} );
}

if ( document.readyState === 'loading' ) {
	document.addEventListener( 'DOMContentLoaded', init, { once: true } );
} else {
	init();
}
