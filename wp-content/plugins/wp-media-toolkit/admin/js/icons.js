/**
 * WP Media Toolkit: SVG & Icons tab (admin/views/parts/icons-library.php).
 *
 * - "New set..." shows the field for the new set's name.
 * - Preview of the chosen files before uploading: a thumbnail (shown with <img>, which never runs code
 *   inside an SVG), the name, size, and a warning for files that will be refused. The server checks again.
 * - Copy buttons: data-wpmt-copy="text", or data-wpmt-copy-url="address of an SVG" (copies the file's code).
 * - Select all, and a confirmation before deleting icons.
 *
 * Data from PHP: window.wpmtIcons = { types: [ 'svg', ... ], maxBytes, i18n: {...} }.
 */
( function () {
	'use strict';

	var config = window.wpmtIcons || { types: [], maxBytes: 0, i18n: {} };
	var setChoice = document.getElementById( 'wpmt-icon-set-choice' );
	var newSet = document.getElementById( 'wpmt-icon-new-set' );
	var files = document.getElementById( 'wpmt-icon-files' );
	var preview = document.getElementById( 'wpmt-icon-preview' );
	var urls = [];

	if ( setChoice && newSet ) {
		setChoice.addEventListener( 'change', function () {
			newSet.hidden = 'new' !== setChoice.value;
			if ( ! newSet.hidden ) {
				newSet.querySelector( 'input' ).focus();
			}
		} );
	}

	function sizeText( bytes ) {
		return bytes < 1024 ? bytes + ' B' : Math.round( bytes / 1024 ) + ' KB';
	}

	if ( files && preview ) {
		files.addEventListener( 'change', function () {
			urls.forEach( function ( url ) {
				URL.revokeObjectURL( url );
			} );
			urls = [];
			preview.textContent = '';

			Array.prototype.forEach.call( files.files, function ( file ) {
				var ext = file.name.split( '.' ).pop().toLowerCase();
				var item = document.createElement( 'li' );
				var image = document.createElement( 'img' );
				var name = document.createElement( 'span' );
				var note = document.createElement( 'span' );
				var problem = '';

				if ( config.types.indexOf( ext ) === -1 ) {
					problem = config.i18n.badType;
				} else if ( file.size > config.maxBytes ) {
					problem = config.i18n.tooBig;
				}

				if ( ! problem ) {
					urls.push( URL.createObjectURL( file ) );
					image.src = urls[ urls.length - 1 ];
					image.alt = '';
					item.appendChild( image );
				}
				name.className = 'wpmt-icon-preview-name';
				name.textContent = file.name + ' (' + sizeText( file.size ) + ')';
				note.className = problem ? 'wpmt-icon-preview-bad' : 'wpmt-icon-preview-note';
				note.textContent = problem || ( 'svg' === ext ? config.i18n.svgNote : '' );
				item.className = problem ? 'is-bad' : '';
				item.appendChild( name );
				item.appendChild( note );
				preview.appendChild( item );
			} );
		} );
	}

	function flash( button, text ) {
		var label = button.textContent;
		button.textContent = text;
		window.setTimeout( function () {
			button.textContent = label;
		}, 1500 );
	}

	function copy( button, text ) {
		if ( ! navigator.clipboard ) {
			window.prompt( '', text );
			return;
		}
		navigator.clipboard.writeText( text ).then(
			function () {
				flash( button, config.i18n.copied );
			},
			function () {
				flash( button, config.i18n.copyFailed );
			}
		);
	}

	document.addEventListener( 'click', function ( event ) {
		var button = event.target.closest( '[data-wpmt-copy], [data-wpmt-copy-url]' );
		if ( ! button ) {
			return;
		}
		if ( button.hasAttribute( 'data-wpmt-copy' ) ) {
			copy( button, button.getAttribute( 'data-wpmt-copy' ) );
			return;
		}
		fetch( button.getAttribute( 'data-wpmt-copy-url' ), { credentials: 'same-origin' } )
			.then( function ( response ) {
				return response.text();
			} )
			.then( function ( text ) {
				copy( button, text );
			} )
			.catch( function () {
				flash( button, config.i18n.copyFailed );
			} );
	} );

	var selectAll = document.getElementById( 'wpmt-icon-select-all' );
	if ( selectAll ) {
		selectAll.addEventListener( 'change', function () {
			document.querySelectorAll( '#wpmt-icon-bulk input[name="ids[]"]' ).forEach( function ( box ) {
				box.checked = selectAll.checked;
			} );
		} );
	}

	var bulk = document.getElementById( 'wpmt-icon-bulk' );
	if ( bulk ) {
		bulk.addEventListener( 'submit', function ( event ) {
			var action = document.getElementById( 'wpmt-icon-bulk-action' ).value;
			if ( 'delete' === action && ! window.confirm( config.i18n.confirmDelete ) ) {
				event.preventDefault();
			}
		} );
	}
}() );
