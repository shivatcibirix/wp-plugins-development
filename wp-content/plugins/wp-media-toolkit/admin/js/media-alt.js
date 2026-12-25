/**
 * WP Media Toolkit: edit an image's alt text in place, in the Media Library list view (admin/media-alt.php).
 *
 * "Add" / "Edit" in the Alt text column turns the cell into a text field with Save and Cancel
 * (Enter saves, Esc cancels). Saved over AJAX ('wpmt_alt_save'); the answer's HTML replaces the cell.
 *
 * Data from PHP: window.wpmtMediaAlt = { ajaxUrl, nonce, i18n }.
 */
( function () {
	'use strict';

	var config = window.wpmtMediaAlt;

	if ( ! config ) {
		return;
	}

	var i18n = config.i18n;

	function replaceCell( cell, html ) {
		var holder = document.createElement( 'div' );
		holder.innerHTML = html; // Built and escaped by PHP (wpmt_media_alt_cell_html()).
		cell.parentNode.replaceChild( holder.firstElementChild, cell );
	}

	function openEditor( button ) {
		var cell = button.closest( '.wpmt-alt-cell' );
		var id = button.getAttribute( 'data-id' );
		var original = cell.innerHTML;
		var form = document.createElement( 'div' );
		var input, save, cancel, status;

		form.className = 'wpmt-alt-form';
		form.innerHTML =
			'<label class="screen-reader-text" for="wpmt-alt-input-' + id + '"></label>' +
			'<textarea id="wpmt-alt-input-' + id + '" rows="2" maxlength="1000"></textarea>' +
			'<span class="wpmt-alt-help"></span>' +
			'<span class="wpmt-alt-buttons"><button type="button" class="button button-primary button-small"></button> ' +
			'<button type="button" class="button button-small"></button></span>' +
			'<span class="wpmt-alt-status" role="status"></span>';

		form.querySelector( 'label' ).textContent = i18n.label;
		form.querySelector( '.wpmt-alt-help' ).textContent = i18n.help;
		input = form.querySelector( 'textarea' );
		input.value = button.getAttribute( 'data-alt' ) || '';
		save = form.querySelectorAll( '.wpmt-alt-buttons button' )[ 0 ];
		cancel = form.querySelectorAll( '.wpmt-alt-buttons button' )[ 1 ];
		save.textContent = i18n.save;
		cancel.textContent = i18n.cancel;
		status = form.querySelector( '.wpmt-alt-status' );

		cell.innerHTML = '';
		cell.appendChild( form );
		input.focus();
		input.select();

		function close() {
			cell.innerHTML = original;
			var again = cell.querySelector( '.wpmt-alt-edit' );
			if ( again ) {
				again.focus();
			}
		}

		function submit() {
			var data = new FormData();

			if ( save.disabled ) {
				return;
			}
			save.disabled = true;
			cancel.disabled = true;
			status.classList.remove( 'is-error' );
			status.textContent = i18n.saving;

			data.append( 'action', 'wpmt_alt_save' );
			data.append( 'nonce', config.nonce );
			data.append( 'id', id );
			data.append( 'alt', input.value.trim() );

			fetch( config.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: data } )
				.then( function ( response ) {
					return response.json();
				} )
				.then( function ( json ) {
					var td = cell.parentNode;
					var fresh;
					if ( ! json || ! json.success || ! json.data.html ) {
						throw new Error( json && json.data && json.data.message ? json.data.message : i18n.error );
					}
					replaceCell( cell, json.data.html );
					fresh = td.querySelector( '.wpmt-alt-cell' );
					status = document.createElement( 'span' );
					status.className = 'wpmt-alt-status screen-reader-text';
					status.setAttribute( 'role', 'status' );
					fresh.appendChild( status );
					status.textContent = json.data.message;
					if ( fresh.querySelector( '.wpmt-alt-edit' ) ) {
						fresh.querySelector( '.wpmt-alt-edit' ).focus();
					}
				} )
				.catch( function ( error ) {
					save.disabled = false;
					cancel.disabled = false;
					status.classList.add( 'is-error' );
					status.textContent = error && error.message ? error.message : i18n.error;
				} );
		}

		save.addEventListener( 'click', submit );
		cancel.addEventListener( 'click', close );
		input.addEventListener( 'keydown', function ( event ) {
			if ( 'Enter' === event.key && ! event.shiftKey ) {
				event.preventDefault();
				submit();
			} else if ( 'Escape' === event.key ) {
				event.preventDefault();
				close();
			}
		} );
	}

	document.addEventListener( 'click', function ( event ) {
		var button = event.target.closest( '.wpmt-alt-edit' );
		if ( button ) {
			event.preventDefault();
			openEditor( button );
		}
	} );
}() );
