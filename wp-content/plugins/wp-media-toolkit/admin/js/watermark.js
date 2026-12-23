/**
 * WP Media Toolkit: Watermark settings (admin/views/parts/watermark-settings.php).
 *
 * - Shows the text or image fields for the chosen type.
 * - "Choose image" opens the WordPress media picker.
 * - Draws a text watermark as a transparent PNG with a <canvas>. The PNG is shown in the preview and,
 *   on save, sent in the hidden "text_png" field; the server only pastes PNGs, so it needs no fonts.
 * - Live preview: places the watermark on the example photo like the server will (size and margin as
 *   a share of the image width, never taller than 90% of it, opacity).
 *
 * Data from PHP: window.wpmtWatermark = { fonts: { key: CSS font stack }, i18n: {...} }.
 */
( function () {
	'use strict';

	var form = document.getElementById( 'wpmt-watermark-form' );
	if ( ! form ) {
		return;
	}

	var config = window.wpmtWatermark || { fonts: {}, i18n: {} };
	var preview = document.getElementById( 'wpmt-wm-preview' );
	var mark = document.getElementById( 'wpmt-wm-preview-mark' );
	var imageUrl = document.getElementById( 'wpmt-wm-thumb' ).getAttribute( 'data-full' ) || '';
	var frame = null;

	function field( name ) {
		return form.elements[ 'wm[' + name + ']' ];
	}

	function type() {
		var checked = form.querySelector( 'input[name="wm[type]"]:checked' );
		return checked ? checked.value : 'text';
	}

	function number( name, fallback ) {
		var value = parseInt( field( name ).value, 10 );
		return isNaN( value ) ? fallback : value;
	}

	// The text as a PNG data URL, or '' when there is no text.
	function drawText() {
		var text = field( 'text' ).value.trim();
		var stack = config.fonts[ field( 'font' ).value ] || 'sans-serif';
		var weight = field( 'bold' ).checked ? 'bold ' : '';
		var size = 160;
		var canvas = document.createElement( 'canvas' );
		var context = canvas.getContext( '2d' );
		var width;
		var pad;

		if ( ! text || ! context ) {
			return '';
		}
		context.font = weight + size + 'px ' + stack;
		width = Math.ceil( context.measureText( text ).width );
		if ( width > 5000 ) {
			size = Math.floor( ( size * 5000 ) / width );
			context.font = weight + size + 'px ' + stack;
			width = Math.ceil( context.measureText( text ).width );
		}

		pad = Math.ceil( size * 0.2 );
		canvas.width = width + pad * 2;
		canvas.height = Math.ceil( size * 1.3 ) + pad * 2;

		// Changing the canvas size resets the drawing settings.
		context.font = weight + size + 'px ' + stack;
		context.textBaseline = 'middle';
		context.fillStyle = field( 'color' ).value || '#ffffff';
		if ( field( 'shadow' ).checked ) {
			context.shadowColor = 'rgba(0, 0, 0, 0.6)';
			context.shadowBlur = Math.round( size * 0.08 );
			context.shadowOffsetX = Math.round( size * 0.03 );
			context.shadowOffsetY = Math.round( size * 0.03 );
		}
		context.fillText( text, pad, canvas.height / 2 );
		return canvas.toDataURL( 'image/png' );
	}

	function showTypeFields() {
		form.querySelectorAll( '[data-wpmt-wm-show]' ).forEach( function ( box ) {
			box.hidden = box.getAttribute( 'data-wpmt-wm-show' ) !== type();
		} );
	}

	function setMark( url ) {
		if ( url ) {
			mark.src = url;
		}
		mark.hidden = ! url;
	}

	// Same maths as wpmt_watermark_gd_place() in includes/watermark-gd.php, in preview pixels.
	function place() {
		var area = preview.getBoundingClientRect();
		var natural = mark.naturalWidth && mark.naturalHeight ? mark.naturalHeight / mark.naturalWidth : 0;
		var position = ( form.querySelector( 'input[name="wm[position]"]:checked' ) || { value: 'bottom-right' } ).value;
		var parts = position.indexOf( '-' ) === -1 ? [ position, 'center' ] : position.split( '-' );
		var width = ( area.width * Math.min( 100, Math.max( 5, number( 'width', 25 ) ) ) ) / 100;
		var height = width * natural;
		var margin = ( area.width * Math.min( 25, Math.max( 0, number( 'margin', 3 ) ) ) ) / 100;
		var left = ( area.width - width ) / 2;
		var top = ( area.height - height ) / 2;

		if ( ! natural || ! area.width ) {
			return;
		}
		if ( height > area.height * 0.9 ) {
			height = area.height * 0.9;
			width = height / natural;
			left = ( area.width - width ) / 2;
			top = ( area.height - height ) / 2;
		}
		if ( 'left' === parts[ 1 ] ) {
			left = margin;
		} else if ( 'right' === parts[ 1 ] ) {
			left = area.width - width - margin;
		}
		if ( 'top' === parts[ 0 ] ) {
			top = margin;
		} else if ( 'bottom' === parts[ 0 ] ) {
			top = area.height - height - margin;
		}

		mark.style.width = width + 'px';
		mark.style.left = Math.max( 0, left ) + 'px';
		mark.style.top = Math.max( 0, top ) + 'px';
		mark.style.opacity = Math.min( 100, Math.max( 5, number( 'opacity', 70 ) ) ) / 100;
	}

	function update( redraw ) {
		showTypeFields();
		if ( redraw ) {
			setMark( 'text' === type() ? drawText() : imageUrl );
		}
		form.querySelectorAll( 'output' ).forEach( function ( output ) {
			var input = document.getElementById( output.getAttribute( 'for' ) );
			output.textContent = input ? input.value : '';
		} );
		place();
	}

	function chooseImage() {
		if ( ! window.wp || ! window.wp.media ) {
			return;
		}
		if ( ! frame ) {
			frame = window.wp.media( {
				title: config.i18n.choose,
				button: { text: config.i18n.use },
				library: { type: 'image' },
				multiple: false,
			} );
			frame.on( 'select', function () {
				var image = frame.state().get( 'selection' ).first().toJSON();
				var thumb = document.getElementById( 'wpmt-wm-thumb' );
				field( 'image_id' ).value = image.id;
				thumb.src = image.sizes && image.sizes.medium ? image.sizes.medium.url : image.url;
				thumb.hidden = false;
				imageUrl = image.url;
				update( true );
				form.dispatchEvent( new Event( 'change', { bubbles: true } ) );
			} );
		}
		frame.open();
	}

	// Redraw the watermark only when what it looks like changes; position, size... only move it.
	form.addEventListener( 'input', function ( event ) {
		update( /wm\[(text|font|bold|color|shadow|type)\]/.test( event.target.name || '' ) );
	} );
	form.addEventListener( 'change', function ( event ) {
		update( /wm\[(text|font|bold|color|shadow|type)\]/.test( event.target.name || '' ) );
	} );
	form.addEventListener( 'submit', function () {
		document.getElementById( 'wpmt-wm-text-png' ).value = 'text' === type() ? drawText() : '';
	} );
	document.getElementById( 'wpmt-wm-choose' ).addEventListener( 'click', chooseImage );
	mark.addEventListener( 'load', place );
	preview.querySelectorAll( 'img' ).forEach( function ( img ) {
		img.addEventListener( 'load', place );
	} );
	window.addEventListener( 'resize', place );

	update( 'text' === type() );
}() );
