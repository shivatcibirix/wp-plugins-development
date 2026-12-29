/**
 * WP SEO Wizard: admin scripts (loaded on WP SEO Wizard screens only).
 *
 * SEO Checklist: while a check runs (it can take a few seconds), the clicked button
 * shows "Checking..." and is disabled, so it is not clicked twice.
 */
( function () {
	'use strict';

	var forms = document.querySelectorAll( '.wpsw-run-form, .wpsw-check-form' );

	Array.prototype.forEach.call( forms, function ( form ) {
		form.addEventListener( 'submit', function () {
			var button = form.querySelector( 'button[type="submit"]' );
			if ( ! button ) {
				return;
			}
			button.classList.add( 'is-busy' );
			// Disable after the browser has read the form, so the button's own value is still sent.
			window.setTimeout( function () {
				button.disabled = true;
				button.lastChild.textContent = ' ' + ( window.wpswAdmin ? window.wpswAdmin.checking : 'Checking...' );
			}, 0 );
		} );
	} );
}() );
