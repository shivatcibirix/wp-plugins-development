/**
 * WP Media Toolkit: admin screen scripts.
 *
 * Only small helpers: everything is saved by normal form posts and checked on the server.
 * Text shown here comes from PHP (data-confirm attributes), never hard-coded.
 */
( function () {
	'use strict';

	// Ask before following links that have data-confirm (e.g. Delete).
	document.addEventListener( 'click', function ( event ) {
		var link = event.target.closest( '[data-confirm]' );
		if ( link && ! window.confirm( link.getAttribute( 'data-confirm' ) ) ) {
			event.preventDefault();
		}
	} );

	// Image Sizes: dim a row as soon as its switch is turned off.
	document.addEventListener( 'change', function ( event ) {
		if ( event.target.classList.contains( 'wpmt-size-toggle' ) ) {
			event.target.closest( 'tr' ).classList.toggle( 'is-off', ! event.target.checked );
		}
	} );

	// Forms with data-wpmt-unsaved: warn before leaving the page (e.g. switching tabs) with unsaved changes.
	// The browser shows its own message.
	var unsaved = false;
	function markUnsaved( event ) {
		if ( event.target.closest && event.target.closest( 'form[data-wpmt-unsaved]' ) ) {
			unsaved = true;
		}
	}
	document.addEventListener( 'input', markUnsaved );
	document.addEventListener( 'change', markUnsaved );
	document.addEventListener( 'submit', function ( event ) {
		if ( event.target.hasAttribute( 'data-wpmt-unsaved' ) ) {
			unsaved = false;
		}
	} );
	window.addEventListener( 'beforeunload', function ( event ) {
		if ( unsaved ) {
			event.preventDefault();
			event.returnValue = '';
		}
	} );

	// "Select all / Select none" buttons (data-wpmt-check="1|0"): tick or untick every checkbox
	// in the [data-wpmt-check-group] of the same table cell (or, outside a table, of the same form).
	document.addEventListener( 'click', function ( event ) {
		var button = event.target.closest( '[data-wpmt-check]' );
		var scope;
		var group;
		if ( ! button ) {
			return;
		}
		scope = button.closest( 'td' ) || button.closest( 'form' );
		group = scope ? scope.querySelector( '[data-wpmt-check-group]' ) : null;
		if ( ! group ) {
			return;
		}
		group.querySelectorAll( 'input[type="checkbox"]:not(:disabled)' ).forEach( function ( box ) {
			box.checked = '1' === button.getAttribute( 'data-wpmt-check' );
		} );
		// Counts as a change for the unsaved-changes warning.
		group.dispatchEvent( new Event( 'change', { bubbles: true } ) );
	} );

	// Upload Rules: typing a large-image limit selects the "Custom" option.
	document.addEventListener( 'input', function ( event ) {
		var custom = document.getElementById( 'wpmt-big-image-custom' );
		if ( custom && 'wpmt-big-image-limit' === event.target.id ) {
			custom.checked = true;
		}
	} );
}() );
