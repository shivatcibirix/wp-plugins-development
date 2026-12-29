/**
 * WP Media Toolkit: bulk actions for selected images (admin/media-bulk-actions.php), Media > Library list view.
 *
 * When one of our actions is chosen in the Bulk actions menu, "Apply" doesn't reload the page: the selected
 * images are handled one per request (so big selections never time out), with a progress notice and a Stop
 * button. Each image's result is shown in its row, and its columns and buttons are refreshed
 * (window.wpmtMediaLibrary.api from admin/js/media-library.js). Without JavaScript, WordPress submits the form
 * and PHP runs the action in one request.
 *
 * Data from PHP: window.wpmtMediaBulk = { nonce, actions: { menu value: { job, label, confirm } }, i18n }.
 */
( function () {
	'use strict';

	var bulk = window.wpmtMediaBulk;
	var library = window.wpmtMediaLibrary;
	var form = document.getElementById( 'posts-filter' );

	if ( ! bulk || ! library || ! library.api || ! form ) {
		return;
	}

	var api = library.api;
	var i18n = bulk.i18n;
	var running = false;
	var stopRequested = false;

	function format( text ) {
		var args = Array.prototype.slice.call( arguments, 1 );
		return text.replace( /%(\d+)\$s|%s/g, function ( match, position ) {
			return String( position ? args[ position - 1 ] : args.shift() );
		} );
	}

	// One notice above the list, reused for each run.
	function notice() {
		var box = document.getElementById( 'wpmt-bulk-notice' );
		var anchor = document.querySelector( '.wp-header-end' );

		if ( box ) {
			return box;
		}
		box = document.createElement( 'div' );
		box.id = 'wpmt-bulk-notice';
		box.className = 'notice wpmt-msg wpmt-bulk-notice';
		box.innerHTML = '<p class="wpmt-bulk-notice__text" role="status"></p><p><button type="button" class="button wpmt-bulk-notice__stop"></button></p>';
		box.querySelector( 'button' ).textContent = i18n.stop;
		box.querySelector( 'button' ).addEventListener( 'click', function () {
			stopRequested = true;
			this.disabled = true;
		} );
		if ( anchor && anchor.parentNode ) {
			anchor.parentNode.insertBefore( box, anchor.nextSibling );
		} else {
			form.parentNode.insertBefore( box, form );
		}
		return box;
	}

	function setNotice( type, text, showStop ) {
		var box = notice();
		var stop = box.querySelector( 'button' );

		box.className = 'notice wpmt-msg wpmt-bulk-notice notice-' + type;
		box.querySelector( '.wpmt-bulk-notice__text' ).textContent = text;
		stop.parentNode.hidden = ! showStop;
		stop.disabled = false;
	}

	function summary( label, counts ) {
		var parts = [ format( i18n.done, counts.done ) ];
		if ( counts.skipped ) {
			parts.push( format( i18n.skipped, counts.skipped ) );
		}
		if ( counts.error ) {
			parts.push( format( i18n.failed, counts.error ) );
		}
		if ( counts.left ) {
			parts.push( format( i18n.left, counts.left ) );
		}
		return label + ': ' + parts.join( ', ' ) + '.';
	}

	function runOne( action, checkbox ) {
		var row = checkbox.closest( 'tr' );
		var cell = row ? row.querySelector( 'td.column-title' ) || row.querySelector( 'td' ) : null;
		var status = cell ? api.statusElement( cell ) : null;
		var data = new FormData();

		api.showStatus( status, i18n.working, false, true );
		data.append( 'action', 'wpmt_media_bulk' );
		data.append( 'nonce', bulk.nonce );
		data.append( 'job', action.job );
		data.append( 'id', checkbox.value );

		return fetch( library.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: data } )
			.then( function ( response ) {
				return response.json();
			} )
			.then( function ( json ) {
				var answer = json && json.data ? json.data : {};
				var state = json && json.success && answer.status ? answer.status : 'error';
				api.showStatus( status, answer.message || i18n.error, 'error' === state );
				if ( cell ) {
					api.refresh( cell, answer );
				}
				return state;
			} )
			.catch( function () {
				api.showStatus( status, i18n.error, true );
				return 'error';
			} );
	}

	function start( action, boxes ) {
		var counts = { done: 0, skipped: 0, error: 0, left: 0 };
		var index = 0;

		running = true;
		stopRequested = false;

		function next() {
			if ( stopRequested || index >= boxes.length ) {
				counts.left = boxes.length - index;
				running = false;
				setNotice( counts.error || counts.left ? 'warning' : 'success', ( stopRequested ? i18n.stopped + ' ' : '' ) + summary( action.label, counts ), false );
				return;
			}
			setNotice( 'info', format( i18n.progress, action.label, index + 1, boxes.length ), true );
			runOne( action, boxes[ index ] ).then( function ( state ) {
				counts[ state ] = ( counts[ state ] || 0 ) + 1;
				index++;
				next();
			} );
		}
		next();
	}

	// "Apply" next to the top (action) or bottom (action2) menu.
	form.addEventListener( 'click', function ( event ) {
		var button = event.target.closest( '#doaction, #doaction2' );
		var select, action, boxes;

		if ( ! button ) {
			return;
		}
		select = form.querySelector( '#doaction2' === '#' + button.id ? 'select[name="action2"]' : 'select[name="action"]' );
		action = select ? bulk.actions[ select.value ] : null;
		if ( ! action ) {
			return; // Not ours: WordPress handles it.
		}
		event.preventDefault();
		if ( running ) {
			return;
		}

		boxes = Array.prototype.slice.call( form.querySelectorAll( '#the-list input[name="media[]"]:checked' ) );
		if ( ! boxes.length ) {
			window.alert( i18n.none );
			return;
		}
		if ( action.confirm && ! window.confirm( format( action.confirm, boxes.length ) ) ) {
			return;
		}
		start( action, boxes );
	} );
}() );
