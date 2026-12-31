/**
 * Admin forms: imports take a few seconds, so show that something happens and block a second click.
 */
document.addEventListener( 'submit', ( event ) => {
	const button = event.target.querySelector( '[data-isurev-busy]' );
	if ( ! button || event.defaultPrevented ) {
		return;
	}
	// After the browser collected the form data.
	setTimeout( () => {
		button.disabled = true;
		button.textContent = button.dataset.isurevBusy;
	} );
} );

// Google photo links expire: show the initial, as the block does. Error events do not bubble, so capture.
document.addEventListener(
	'error',
	( { target } ) => {
		if ( ! target.dataset?.isurevInitial ) {
			return;
		}
		const initial = document.createElement( 'span' );
		initial.className = 'isurev-avatar isurev-avatar--initial';
		initial.style.setProperty( '--isurev-hue', target.dataset.isurevHue );
		initial.textContent = target.dataset.isurevInitial;
		target.replaceWith( initial );
	},
	true
);

// Back button: the page may come from the cache with the button still disabled.
window.addEventListener( 'pageshow', ( event ) => {
	if ( event.persisted ) {
		window.location.reload();
	}
} );
