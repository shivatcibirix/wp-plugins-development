/**
 * WP Media Toolkit: Media Library list view, always-visible action bar (admin/media-actions-bar.php).
 *
 * Moves each file's links (WordPress' "row actions") out of the file name cell into a new full-width row
 * under the file, where the CSS shows them as buttons on a coloured bar. The links themselves are not changed,
 * so WordPress' own and other plugins' scripts on them keep working.
 * No texts here: everything shown comes from the links PHP printed.
 */
( function () {
	'use strict';

	// Number of VISIBLE columns, so the bar spans exactly the table's width. Columns hidden in Screen Options
	// must not be counted: a colspan larger than the real columns adds empty columns and widens the bar only.
	function columnCount( table ) {
		var header = table.querySelector( 'thead tr' );
		var count = 0;

		if ( header ) {
			Array.prototype.forEach.call( header.children, function ( cell ) {
				if ( 'none' !== window.getComputedStyle( cell ).display ) {
					count += cell.colSpan || 1;
				}
			} );
		}
		return count || 1;
	}

	// After a column is shown or hidden in Screen Options, fit every bar again.
	function refitBars( table ) {
		var columns = columnCount( table );

		Array.prototype.forEach.call( table.querySelectorAll( '.wpmt-actions-row > td' ), function ( cell ) {
			cell.colSpan = columns;
		} );
	}

	function addBar( row, columns ) {
		var actions;
		var bar;
		var cell;

		if ( row.classList.contains( 'wpmt-actions-row' ) || row.classList.contains( 'wpmt-has-actions-bar' ) ) {
			return;
		}
		actions = row.querySelector( '.row-actions' );
		if ( ! actions ) {
			return;
		}

		bar = document.createElement( 'tr' );
		bar.className = 'wpmt-actions-row';
		cell = document.createElement( 'td' );
		cell.colSpan = columns;

		actions.classList.add( 'visible' );
		cell.appendChild( actions );
		bar.appendChild( cell );

		row.classList.add( 'wpmt-has-actions-bar' );
		row.parentNode.insertBefore( bar, row.nextSibling );
	}

	function init() {
		var table = document.querySelector( '.wp-list-table.media' );
		var list = document.getElementById( 'the-list' );
		var columns;

		// Grid view has no table.
		if ( ! table || ! list ) {
			return;
		}
		columns = columnCount( table );

		// Copy the rows first: list.children is live, and every bar we insert would shift it,
		// so a loop over it stops halfway (forEach keeps the length it started with).
		Array.prototype.slice.call( list.children ).forEach( function ( row ) {
			addBar( row, columns );
		} );

		// Rows added later (e.g. by another plugin) get a bar too.
		new MutationObserver( function ( mutations ) {
			mutations.forEach( function ( mutation ) {
				Array.prototype.forEach.call( mutation.addedNodes, function ( node ) {
					if ( 1 === node.nodeType && 'TR' === node.nodeName ) {
						addBar( node, columnCount( table ) );
					}
				} );
			} );
		} ).observe( list, { childList: true } );

		// Screen Options column checkboxes: WordPress hides/shows the column right after the change.
		document.addEventListener( 'change', function ( event ) {
			if ( event.target.classList.contains( 'hide-column-tog' ) ) {
				window.setTimeout( function () {
					refitBars( table );
				}, 0 );
			}
		} );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
