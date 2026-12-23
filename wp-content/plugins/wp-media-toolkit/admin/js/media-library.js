/**
 * WP Media Toolkit: Media Library list view.
 *
 * "Regenerate" row action (admin/media-regenerate.php): runs over AJAX instead of reloading the page,
 * and shows the result under the file name. Without JavaScript the link still works (page load + notice).
 * All texts come from PHP (window.wpmtMediaLibrary.i18n).
 */
( function () {
	'use strict';

	var config = window.wpmtMediaLibrary;

	if ( ! config ) {
		return;
	}

	// One status line per row, under the row actions, so it stays visible after the mouse leaves the row.
	function showStatus( link, message, isError, isBusy ) {
		var cell = link.closest( 'td' );
		var status = cell.querySelector( '.wpmt-row-status' );

		if ( ! status ) {
			status = document.createElement( 'p' );
			status.className = 'wpmt-row-status';
			status.setAttribute( 'role', 'status' );
			cell.appendChild( status );
		}
		status.textContent = message;
		status.classList.toggle( 'is-error', !! isError );
		status.classList.toggle( 'is-busy', !! isBusy );
	}

	document.addEventListener( 'click', function ( event ) {
		var link = event.target.closest( 'a.wpmt-regenerate-link' );
		var label;
		var data;

		if ( ! link ) {
			return;
		}
		event.preventDefault();
		if ( link.classList.contains( 'is-busy' ) ) {
			return;
		}

		label = link.textContent;
		link.classList.add( 'is-busy' );
		link.setAttribute( 'aria-disabled', 'true' );
		link.textContent = config.i18n.working;
		showStatus( link, config.i18n.busy, false, true );

		data = new FormData();
		data.append( 'action', 'wpmt_regenerate_single' );
		data.append( 'id', link.getAttribute( 'data-id' ) );
		data.append( 'nonce', link.getAttribute( 'data-nonce' ) );

		fetch( config.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: data } )
			.then( function ( response ) {
				return response.json();
			} )
			.then( function ( json ) {
				var message = json && json.data && json.data.message ? json.data.message : config.i18n.failed;
				showStatus( link, message, ! ( json && json.success ) );
			} )
			.catch( function () {
				showStatus( link, config.i18n.failed, true );
			} )
			.then( function () {
				link.classList.remove( 'is-busy' );
				link.removeAttribute( 'aria-disabled' );
				link.textContent = label;
			} );
	} );
}() );
