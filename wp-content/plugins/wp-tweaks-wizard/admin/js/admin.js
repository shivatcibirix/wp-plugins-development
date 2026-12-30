/**
 * WP Tweaks Wizard: search and filters of the Tweaks tab (loaded on the plugin's own screen only).
 *
 * Rows are only hidden, never removed, so saving while filtered keeps the hidden switches.
 * On/Off follows the saved state (data-on), so a row doesn't disappear while you click its switch.
 */
( function () {
	'use strict';

	var bar = document.querySelector( '.wptw-filters' );
	if ( ! bar ) {
		return;
	}

	var search = document.getElementById( 'wptw-search' );
	var group = document.getElementById( 'wptw-group' );
	var buttons = Array.prototype.slice.call( bar.querySelectorAll( '[data-status]' ) );
	var sections = Array.prototype.slice.call( document.querySelectorAll( '.wptw-group' ) );
	var empty = document.querySelector( '.wptw-empty' );
	var status = 'all';

	function filter() {
		var words = search.value.toLowerCase().split( /\s+/ ).filter( Boolean );
		var found = 0;

		sections.forEach( function ( section ) {
			var inSection = 0;

			Array.prototype.forEach.call( section.querySelectorAll( '.wptw-tweak' ), function ( row ) {
				var text = row.textContent.toLowerCase();
				var show = ( ! group.value || group.value === section.getAttribute( 'data-group' ) ) &&
					( 'all' === status || status === row.getAttribute( 'data-on' ) ) &&
					words.every( function ( word ) {
						return -1 !== text.indexOf( word );
					} );

				row.hidden = ! show;
				inSection += show ? 1 : 0;
			} );

			section.hidden = ! inSection; // No heading without tweaks.
			found += inSection;
		} );

		empty.hidden = found > 0;
	}

	search.addEventListener( 'input', filter );
	group.addEventListener( 'change', filter );
	buttons.forEach( function ( button ) {
		button.addEventListener( 'click', function () {
			status = button.getAttribute( 'data-status' );
			buttons.forEach( function ( other ) {
				other.setAttribute( 'aria-pressed', other === button ? 'true' : 'false' );
			} );
			filter();
		} );
	} );

	bar.hidden = false; // Shown by the script, because it does nothing without it.
	filter(); // The browser may have kept a search after a reload.
}() );
