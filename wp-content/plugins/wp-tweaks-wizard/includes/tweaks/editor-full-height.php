<?php
/*
 * Tweak Name: Full height block editor
 * Group: Editor
 * Description: Shows the block editor and the meta boxes below it at their full height, with one scrollbar for both instead of two small scrolling areas.
 *
 * This file also works on its own, without the plugin. In another project, do ONE of these:
 * - copy it to wp-content/mu-plugins/ (nothing to activate), or
 * - copy it to the theme and add to functions.php: require_once get_theme_file_path( 'editor-full-height.php' );
 *
 * For WordPress 6.7 and newer; older versions don't have the two scrolling areas, and there it does nothing.
 * It changes only the edit screen of posts, pages and custom post types, never the website.
 * Settings: the two numbers at the top of the JavaScript. Details: docs/features/editor-full-height.md in the plugin.
 */

defined( 'ABSPATH' ) || exit;

// The check allows this file to be in the plugin and in a theme at the same time.
if ( ! function_exists( 'wptw_editor_full_height_assets' ) ) {

	add_action( 'enqueue_block_editor_assets', 'wptw_editor_full_height_assets' );

	/**
	 * Load the CSS and JavaScript on the block editor's edit screen (not in the Site Editor or Widgets).
	 */
	function wptw_editor_full_height_assets() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'post' !== $screen->base ) {
			return;
		}

		// No files of their own (src false): the CSS and JavaScript are the two functions below.
		wp_register_style( 'wptw-editor-full-height', false, array(), '1.0' );
		wp_enqueue_style( 'wptw-editor-full-height' );
		wp_add_inline_style( 'wptw-editor-full-height', wptw_editor_full_height_css() );

		wp_register_script( 'wptw-editor-full-height', false, array(), '1.0', true );
		wp_enqueue_script( 'wptw-editor-full-height' );
		wp_add_inline_script( 'wptw-editor-full-height', wptw_editor_full_height_js() );
	}

	/**
	 * CSS. The script adds the class "wptw-full-height" to <body> only when everything it needs is there,
	 * so if a WordPress update changes this screen, the normal layout stays.
	 *
	 * @return string
	 */
	function wptw_editor_full_height_css() {
		ob_start();
		?>
/* "!important" is needed: WordPress sets these sizes with stronger rules or in the style attribute. */

/* The editor: as tall as its content. The script measures it and sets the height in the style attribute. */
.wptw-full-height .interface-interface-skeleton__content .editor-visual-editor {
	flex: 0 0 auto !important;
	max-height: none !important;
}

/* The code editor. */
.wptw-full-height .interface-interface-skeleton__content .editor-text-editor {
	flex: 0 0 auto !important;
	overflow: visible !important;
}

/* The meta boxes: no fixed height, no scrollbar of their own. */
.wptw-full-height .edit-post-meta-boxes-main {
	flex: 0 0 auto !important;
	height: auto !important;
	max-height: none !important;
	padding-top: 0 !important; /* WordPress 6.8: the place of the drag handle. */
	overflow: visible;
}

.wptw-full-height .edit-post-meta-boxes-main .edit-post-meta-boxes-main__liner {
	overflow: visible;
}

/* The handle to drag the height: nothing to resize any more. In WordPress 6.8 it is the whole bar. */
.wptw-full-height .edit-post-meta-boxes-main__presenter > button[role="separator"],
.wptw-full-height .edit-post-meta-boxes-main__presenter:not(button):not(:has(> button[aria-expanded])) {
	display: none;
}
		<?php
		return ob_get_clean();
	}

	/**
	 * JavaScript.
	 *
	 * @return string
	 */
	function wptw_editor_full_height_js() {
		ob_start();
		?>
( function () {
	'use strict';

	var MIN_HEIGHT = 400;  // Height of an almost empty editor, in pixels.
	var SPACE_BELOW = 80;  // Empty space under the last block; click it to add a paragraph.

	var box = null;        // The editor's element that gets the height.
	var canvas = null;     // <body> of the page inside the editor's iframe.
	var style = null;      // Our <style> inside the iframe.
	var observer = null;
	var lastHeight = 0;
	var lastTime = 0;
	var growing = 0;       // How many times in a row the editor grew without a pause or a key press.
	var themeCss = '';     // Result of the last themeRules(), and what it was made from.
	var themeKey = '';

	/*
	 * CSS sizes in "vh" are a part of the iframe's height. The iframe's height now follows its content, so
	 * they would make each other grow forever. Inside the editor they get the browser window's height instead.
	 */
	function toPixels( value ) {
		return value.replace( /([\d.]+)[sld]?vh\b/g, function ( all, number ) {
			return ( number * window.innerHeight / 100 ) + 'px';
		} );
	}

	/**
	 * Copies of the CSS rules that use "vh", with pixels.
	 */
	function copyRules( rules ) {
		var css = '';

		Array.prototype.forEach.call( rules, function ( rule ) {
			var text = rule.cssText;
			var inside = '';
			var i, name, value;

			if ( ! /\dvh|\d[sld]vh/.test( text ) ) {
				return;
			}
			if ( rule.selectorText && rule.style ) {
				for ( i = 0; i < rule.style.length; i++ ) {
					name = rule.style[ i ];
					value = rule.style.getPropertyValue( name );
					if ( toPixels( value ) !== value ) {
						inside += name + ':' + toPixels( value ) + ( rule.style.getPropertyPriority( name ) ? '!important' : '' ) + ';';
					}
				}
				css += inside ? rule.selectorText + '{' + inside + '}' : '';
			} else if ( rule.cssRules ) {
				inside = copyRules( rule.cssRules ); // @media, @supports, @layer.
				css += inside ? text.slice( 0, text.indexOf( '{' ) ) + '{' + inside + '}' : '';
			}
		} );
		return css;
	}

	/**
	 * "vh" in the CSS of the theme and plugins. Read again only when the CSS or the window changes.
	 */
	function themeRules() {
		var lists = [];
		var key = String( window.innerHeight );

		Array.prototype.forEach.call( canvas.ownerDocument.styleSheets, function ( sheet ) {
			try {
				if ( sheet.ownerNode !== style ) {
					lists.push( sheet.cssRules );
					key += ',' + sheet.cssRules.length;
				}
			} catch ( error ) {} // CSS from another website can't be read.
		} );
		if ( key !== themeKey ) {
			themeKey = key;
			themeCss = lists.map( copyRules ).join( '' );
		}
		return themeCss;
	}

	/**
	 * "vh" set on a block itself, such as a Cover with "min-height: 100vh".
	 */
	function blockRules() {
		var done = {};
		var css = '';

		Array.prototype.forEach.call( canvas.querySelectorAll( '[style*="vh"]' ), function ( element ) {
			element.getAttribute( 'style' ).split( ';' ).forEach( function ( part ) {
				part = part.trim();
				if ( ! done[ part ] && /^(min-)?height:/.test( part ) && toPixels( part ) !== part ) {
					done[ part ] = true;
					css += '[style^="' + part + '"],[style*="; ' + part + '"]{' + toPixels( part ) + '!important}';
				}
			} );
		} );
		return css;
	}

	function updateCss() {
		var css = themeRules() + blockRules() +
			'html,body,.is-root-container{height:auto!important;min-height:0!important}' +
			'.editor-styles-wrapper::after{height:' + SPACE_BELOW + 'px!important}';

		if ( style.textContent !== css ) {
			style.textContent = css;
		}
	}

	/**
	 * Make the editor as tall as its content.
	 */
	function resize() {
		var margins, height, now;

		if ( ! canvas || ! canvas.isConnected ) {
			return;
		}
		updateCss();

		margins = canvas.ownerDocument.defaultView.getComputedStyle( canvas );
		height = Math.max( MIN_HEIGHT, Math.ceil(
			canvas.getBoundingClientRect().height + parseFloat( margins.marginTop ) + parseFloat( margins.marginBottom )
		) );
		if ( height === lastHeight ) {
			return;
		}

		// Safety net: something still grows together with the editor. Stop at a normal size; the editor then scrolls by itself.
		now = Date.now();
		growing = height > lastHeight && now - lastTime < 500 ? growing + 1 : 0;
		if ( growing > 60 || height > 500000 ) {
			observer.disconnect();
			height = window.innerHeight;
		}

		lastTime = now;
		lastHeight = height;
		box.style.height = height + 'px';
	}

	/**
	 * The user is typing, so growing is normal.
	 */
	function onKey() {
		growing = 0;
	}

	function stop() {
		if ( observer ) {
			observer.disconnect();
			observer = null;
		}
		if ( style ) {
			style.remove();
			style = null;
		}
		canvas = null;
		lastHeight = 0;
		growing = 0;
		themeKey = '';
		if ( box ) {
			box.style.height = '';
			box = null;
		}
	}

	/**
	 * Whether WordPress shows the canvas in a special size (tablet or mobile preview, zoomed out).
	 * The normal layout is used then.
	 */
	function isSpecialView( editor, page ) {
		return editor.matches( '.has-vertical-padding, .has-padding' ) ||
			!! editor.querySelector( '.is-zoomed-out' ) ||
			!! ( page && page.documentElement && page.documentElement.classList.contains( 'is-zoomed-out' ) );
	}

	/**
	 * Follow what the user does: WordPress replaces the editor when switching views.
	 */
	function check() {
		var content = document.querySelector( '.interface-interface-skeleton__content' );
		var editor = content && content.querySelector( '.editor-visual-editor' );
		var iframe = editor && editor.querySelector( 'iframe[name="editor-canvas"]' );
		var page = iframe && iframe.contentDocument;
		var body = page && page.body;
		var active = !! ( content && content.querySelector( '.edit-post-meta-boxes-main' ) );

		if ( active && editor && isSpecialView( editor, page ) ) {
			active = false;
		}
		if ( active && iframe && ! ( body && body.querySelector( '.is-root-container' ) ) ) {
			active = false; // Still loading.
		}

		if ( active !== document.body.classList.contains( 'wptw-full-height' ) ) {
			document.body.classList.toggle( 'wptw-full-height' );
		}

		if ( ! active || ! iframe ) {
			// Without an iframe (some older blocks) the CSS is enough.
			if ( canvas ) {
				stop();
			}
			return;
		}

		if ( canvas !== body || box !== editor || ! style.isConnected ) {
			stop();
			canvas = body;
			box = editor;
			style = page.createElement( 'style' );
			page.documentElement.appendChild( style ); // After all other CSS, some of which is in <body>.
			observer = new window.ResizeObserver( function () {
				window.requestAnimationFrame( resize );
			} );
			observer.observe( canvas, { box: 'border-box' } );
			page.addEventListener( 'keydown', onKey, true );
			resize();
		} else {
			updateCss(); // CSS that was loaded later, or another window size.
		}
	}

	if ( window.ResizeObserver && ! window.wptwEditorFullHeight ) {
		window.wptwEditorFullHeight = true; // Runs once, even if this file is loaded twice.
		window.setInterval( check, 300 );
	}
}() );
		<?php
		return ob_get_clean();
	}
}
