/**
 * WP Media Toolkit: single-image actions over AJAX, in the Media Library list and the image edit screen.
 *
 * - "Regenerate sizes" (admin/media-regenerate.php, links a.wpmt-regenerate-link).
 * - Watermark and WebP actions (admin/media-single-actions.php, links a.wpmt-media-action with data-do),
 *   and the "Don't add a watermark" switch (input.wpmt-media-toggle, edit screen).
 * - "Files & sizes" popup (admin/media-files-popup.php, links a.wpmt-files-open): a native <dialog>.
 *
 * Without JavaScript the links still work (page load + notice). With it, the result is shown under the row
 * (list) or in the "Image tools" box (edit screen), and the answer's fresh HTML replaces the links, the WebP and
 * Watermark columns, and the edit screen's boxes. All texts come from PHP (window.wpmtMediaLibrary, data-* attributes).
 *
 * Shared with the bulk actions (admin/js/media-bulk-actions.js): window.wpmtMediaLibrary.api =
 * { statusElement( el ), showStatus( status, message, isError, isBusy ), refresh( el, answer ) }, where el is any
 * element inside the image's list row or its action bar.
 */
( function () {
	'use strict';

	var config = window.wpmtMediaLibrary;

	if ( ! config ) {
		return;
	}

	// The status line: in the edit screen's tools box, or one per list row (under the links).
	function statusElement( link ) {
		var wrap = link.closest( '.wpmt-tools-wrap' );
		var cell;
		var status;

		if ( wrap ) {
			return wrap.querySelector( '.wpmt-row-status' );
		}
		cell = link.closest( 'td' );
		if ( ! cell ) {
			return null;
		}
		status = cell.querySelector( '.wpmt-row-status' );
		if ( ! status ) {
			status = document.createElement( 'p' );
			status.className = 'wpmt-row-status';
			status.setAttribute( 'role', 'status' );
			cell.appendChild( status );
		}
		return status;
	}

	function showStatus( status, message, isError, isBusy ) {
		if ( ! status ) {
			return;
		}
		status.hidden = false;
		status.textContent = message;
		status.classList.toggle( 'is-error', !! isError );
		status.classList.toggle( 'is-busy', !! isBusy );
	}

	// The list row of the file (the action bar is a separate row right under it).
	function fileRow( link ) {
		var row = link.closest( 'tr' );
		if ( row && row.classList.contains( 'wpmt-actions-row' ) ) {
			return row.previousElementSibling;
		}
		return row;
	}

	function fromHtml( html ) {
		var holder = document.createElement( 'div' );
		holder.innerHTML = html;
		return holder.firstElementChild;
	}

	// Swap in the fresh HTML from the answer.
	function refresh( link, data ) {
		var row = link.closest( '.wpmt-tools-wrap' ) ? null : fileRow( link );
		var next = row ? row.nextElementSibling : null;
		// The links are in the action bar under the row (admin/js/media-actions-bar.js), or in the row itself.
		var linksRow = next && next.classList.contains( 'wpmt-actions-row' ) ? next : row;

		if ( data.boxes ) {
			Object.keys( data.boxes ).forEach( function ( key ) {
				var box = document.querySelector( '[data-wpmt-box="' + key + '"]' );
				if ( box ) {
					box.innerHTML = data.boxes[ key ];
				}
			} );
		}
		if ( ! row ) {
			return;
		}
		if ( data.columns ) {
			Object.keys( data.columns ).forEach( function ( key ) {
				var cell = row.querySelector( 'td.column-' + key );
				if ( cell ) {
					cell.innerHTML = data.columns[ key ];
				}
			} );
		}
		if ( data.links && linksRow ) {
			Object.keys( data.links ).forEach( function ( slot ) {
				var old = linksRow.querySelector( 'a[data-slot="' + slot + '"]' );
				var span = old ? old.parentNode : null;
				var fresh = data.links[ slot ] ? fromHtml( data.links[ slot ] ) : null;

				if ( ! old ) {
					return;
				}
				if ( fresh ) {
					span.replaceChild( fresh, old );
					span.hidden = false;
				} else {
					span.hidden = true;
				}
			} );
		}
	}

	// link: a button-like <a>, or the watermark switch (<input>), which is disabled while busy.
	function run( link, ajaxAction, busyText, failedText, busyLabel ) {
		var status = statusElement( link );
		var isInput = 'INPUT' === link.nodeName;
		var label = link.textContent;
		var data = new FormData();

		link.classList.add( 'is-busy' );
		link.setAttribute( 'aria-disabled', 'true' );
		if ( isInput ) {
			link.disabled = true;
		} else if ( busyLabel ) {
			link.textContent = busyLabel;
		}
		showStatus( status, busyText, false, true );

		data.append( 'action', ajaxAction );
		data.append( 'id', link.getAttribute( 'data-id' ) );
		data.append( 'nonce', link.getAttribute( 'data-nonce' ) );
		if ( link.getAttribute( 'data-do' ) ) {
			data.append( 'do', link.getAttribute( 'data-do' ) );
		}

		fetch( config.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: data } )
			.then( function ( response ) {
				return response.json();
			} )
			.then( function ( json ) {
				var answer = json && json.data ? json.data : {};
				showStatus( status, answer.message ? answer.message : failedText, ! ( json && json.success ) );
				refresh( link, answer );
			} )
			.catch( function () {
				showStatus( status, failedText, true );
			} )
			.then( function () {
				link.classList.remove( 'is-busy' );
				link.removeAttribute( 'aria-disabled' );
				if ( isInput ) {
					link.disabled = false;
				} else {
					link.textContent = label;
				}
			} );
	}

	// "Files & sizes" popup: one <dialog>, made on first use; the table is loaded each time it opens.
	var dialog = null;

	function filesDialog() {
		var head;
		var close;

		if ( dialog ) {
			return dialog;
		}
		dialog = document.createElement( 'dialog' );
		dialog.className = 'wpmt-files-dialog';
		dialog.setAttribute( 'aria-labelledby', 'wpmt-files-dialog-title' );

		head = document.createElement( 'div' );
		head.className = 'wpmt-files-dialog__head';
		head.innerHTML = '<h2 id="wpmt-files-dialog-title"></h2>';

		close = document.createElement( 'button' );
		close.type = 'button';
		close.className = 'wpmt-files-dialog__close';
		close.setAttribute( 'aria-label', config.i18n.close );
		close.innerHTML = '<span class="dashicons dashicons-no-alt" aria-hidden="true"></span>';
		close.addEventListener( 'click', function () {
			dialog.close();
		} );
		head.appendChild( close );

		dialog.appendChild( head );
		dialog.appendChild( document.createElement( 'div' ) ).className = 'wpmt-files-dialog__body';

		// A click on the dark area around the popup closes it (Esc closes it too: built into <dialog>).
		dialog.addEventListener( 'click', function ( event ) {
			if ( event.target === dialog ) {
				dialog.close();
			}
		} );
		document.body.appendChild( dialog );
		return dialog;
	}

	function openFiles( link ) {
		var box = filesDialog();
		var body = box.querySelector( '.wpmt-files-dialog__body' );
		var data = new FormData();

		box.querySelector( 'h2' ).textContent = link.getAttribute( 'data-title' ) || config.i18n.filesTitle;
		body.innerHTML = '<p class="wpmt-files-dialog__loading"></p>';
		body.firstChild.textContent = config.i18n.loading;
		if ( ! box.open ) {
			box.showModal();
		}

		data.append( 'action', 'wpmt_media_files' );
		data.append( 'id', link.getAttribute( 'data-id' ) );
		data.append( 'nonce', link.getAttribute( 'data-nonce' ) );

		fetch( config.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: data } )
			.then( function ( response ) {
				return response.json();
			} )
			.then( function ( json ) {
				if ( json && json.success && json.data.html ) {
					body.innerHTML = json.data.html; // Built and escaped by PHP (admin/media-files-popup.php).
					return;
				}
				body.firstChild.textContent = json && json.data && json.data.message ? json.data.message : config.i18n.loadError;
			} )
			.catch( function () {
				body.firstChild.textContent = config.i18n.loadError;
			} );
	}

	config.api = {
		statusElement: statusElement,
		showStatus: showStatus,
		refresh: refresh,
	};

	// "Don't add a watermark" switch (edit screen): saves at once.
	document.addEventListener( 'change', function ( event ) {
		var toggle = event.target;
		var question;

		if ( ! toggle.classList || ! toggle.classList.contains( 'wpmt-media-toggle' ) ) {
			return;
		}
		question = toggle.getAttribute( 'data-wpmt-confirm' );
		if ( toggle.checked && question && ! window.confirm( question ) ) {
			toggle.checked = false;
			return;
		}
		toggle.setAttribute( 'data-do', toggle.checked ? 'wm_exclude' : 'wm_include' );
		run( toggle, 'wpmt_media_action', toggle.getAttribute( 'data-busy' ), config.i18n.error, '' );
	} );

	document.addEventListener( 'click', function ( event ) {
		var regenerate = event.target.closest( 'a.wpmt-regenerate-link' );
		var action = event.target.closest( 'a.wpmt-media-action' );
		var files = event.target.closest( 'a.wpmt-files-open' );
		var link = regenerate || action;
		var question;

		if ( files && window.HTMLDialogElement ) {
			event.preventDefault();
			openFiles( files );
			return;
		}
		if ( ! link ) {
			return;
		}
		event.preventDefault();
		if ( link.classList.contains( 'is-busy' ) ) {
			return;
		}

		if ( regenerate ) {
			run( link, 'wpmt_regenerate_single', config.i18n.busy, config.i18n.failed, config.i18n.working );
			return;
		}

		question = link.getAttribute( 'data-wpmt-confirm' );
		if ( question && ! window.confirm( question ) ) {
			return;
		}
		run( link, 'wpmt_media_action', link.getAttribute( 'data-busy' ), config.i18n.error, '' );
	} );
}() );
