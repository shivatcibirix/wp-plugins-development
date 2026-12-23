/**
 * WP Media Toolkit: SVG & Icons tab, "SVG cleanup" section (admin/views/parts/svg-cleanup.php).
 *
 * Sends the chosen file's code (or the pasted code) to the server's SVG check (AJAX wpmt_svg_cleanup_check),
 * then shows the original and the clean version side by side, what changed, and the actions:
 * download or copy the clean code, or add it to an icon set (AJAX wpmt_svg_cleanup_add).
 *
 * Both previews are <img> elements with blob: addresses: an SVG shown as an image never runs code,
 * so even a dangerous file is safe to look at. Every text is set with textContent.
 *
 * Data from PHP: window.wpmtSvgCleanup = { ajaxUrl, nonce, maxBytes, i18n: {...} }.
 */
( function () {
	'use strict';

	var config = window.wpmtSvgCleanup;
	var check = document.getElementById( 'wpmt-svg-check' );
	if ( ! config || ! check ) {
		return;
	}

	var el = function ( id ) {
		return document.getElementById( 'wpmt-svg-' + id );
	};
	var fileInput = el( 'file' );
	var codeInput = el( 'code' );
	var status = el( 'status' );
	var result = el( 'result' );
	var message = el( 'message' );
	var lines = el( 'lines' );
	var clean = '';
	var fileName = 'icon.svg';
	var urls = [];

	function post( action, data ) {
		var body = new FormData();
		body.append( 'action', action );
		body.append( 'nonce', config.nonce );
		Object.keys( data ).forEach( function ( key ) {
			body.append( key, data[ key ] );
		} );
		return fetch( config.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body } ).then( function ( response ) {
			return response.json();
		} );
	}

	function preview( img, code ) {
		var url = URL.createObjectURL( new Blob( [ code ], { type: 'image/svg+xml' } ) );
		urls.push( url );
		img.src = url;
	}

	function show( type, text ) {
		message.className = 'notice inline notice-' + type;
		message.firstElementChild.textContent = text;
	}

	function readInput() {
		var file = fileInput.files && fileInput.files[ 0 ];
		if ( file ) {
			fileName = file.name;
			if ( file.size > config.maxBytes ) {
				return Promise.reject( config.i18n.tooBig );
			}
			return file.text();
		}
		fileName = 'icon.svg';
		return codeInput.value.trim() ? Promise.resolve( codeInput.value ) : Promise.reject( config.i18n.empty );
	}

	// Choosing a file clears the pasted code, and the other way round, so it is clear which one is checked.
	fileInput.addEventListener( 'change', function () {
		if ( fileInput.files.length ) {
			codeInput.value = '';
		}
	} );
	codeInput.addEventListener( 'input', function () {
		if ( codeInput.value ) {
			fileInput.value = '';
		}
	} );

	check.addEventListener( 'click', function () {
		var original = '';
		readInput()
			.then( function ( code ) {
				original = code;
				check.disabled = true;
				status.textContent = config.i18n.checking;
				return post( 'wpmt_svg_cleanup_check', { svg: code } );
			} )
			.then( function ( answer ) {
				urls.forEach( function ( url ) {
					URL.revokeObjectURL( url );
				} );
				urls = [];
				lines.textContent = '';
				status.textContent = '';
				result.hidden = false;

				if ( ! answer || ! answer.success ) {
					throw new Error( answer && answer.data && answer.data.message ? answer.data.message : config.i18n.failed );
				}
				var data = answer.data;
				preview( el( 'before' ), original );
				el( 'compare' ).hidden = false;

				if ( data.error ) {
					clean = '';
					show( 'error', data.error );
					el( 'after' ).removeAttribute( 'src' );
					el( 'actions' ).hidden = true;
					return;
				}
				clean = data.svg;
				preview( el( 'after' ), clean );
				show( 'success', config.i18n.size.replace( '%1$s', data.before ).replace( '%2$s', data.after ) );
				data.lines.forEach( function ( line ) {
					var item = document.createElement( 'li' );
					item.textContent = line;
					lines.appendChild( item );
				} );
				el( 'actions' ).hidden = false;
				if ( el( 'name' ) ) {
					el( 'name' ).value = fileName;
				}
			} )
			.catch( function ( error ) {
				status.textContent = error && error.message ? error.message : String( error || config.i18n.failed );
			} )
			.then( function () {
				check.disabled = false;
			} );
	} );

	el( 'download' ).addEventListener( 'click', function () {
		var link = document.createElement( 'a' );
		var url = URL.createObjectURL( new Blob( [ clean ], { type: 'image/svg+xml' } ) );
		link.href = url;
		link.download = fileName.replace( /\.svgz?$/i, '' ) + '.svg';
		document.body.appendChild( link );
		link.click();
		link.remove();
		window.setTimeout( function () {
			URL.revokeObjectURL( url );
		}, 1000 );
	} );

	el( 'copy' ).addEventListener( 'click', function () {
		var button = this;
		var label = button.textContent;
		if ( ! navigator.clipboard ) {
			window.prompt( '', clean );
			return;
		}
		navigator.clipboard.writeText( clean ).then( function () {
			button.textContent = config.i18n.copied;
			window.setTimeout( function () {
				button.textContent = label;
			}, 1500 );
		} );
	} );

	var add = el( 'add' );
	if ( add ) {
		add.addEventListener( 'click', function () {
			var addStatus = el( 'add-status' );
			if ( ! el( 'set' ).value ) {
				addStatus.textContent = config.i18n.noSet;
				return;
			}
			add.disabled = true;
			addStatus.textContent = config.i18n.adding;
			post( 'wpmt_svg_cleanup_add', { svg: clean, name: el( 'name' ).value, set: el( 'set' ).value } )
				.then( function ( answer ) {
					addStatus.textContent = '';
					if ( ! answer || ! answer.success ) {
						addStatus.textContent = answer && answer.data && answer.data.message ? answer.data.message : config.i18n.failed;
						return;
					}
					var link = document.createElement( 'a' );
					link.href = answer.data.url;
					link.textContent = config.i18n.open;
					addStatus.appendChild( document.createTextNode( answer.data.message + ' ' ) );
					addStatus.appendChild( link );
				} )
				.catch( function () {
					addStatus.textContent = config.i18n.failed;
				} )
				.then( function () {
					add.disabled = false;
				} );
		} );
	}
}() );
