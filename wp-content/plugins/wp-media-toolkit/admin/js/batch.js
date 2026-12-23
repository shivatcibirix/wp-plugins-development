/**
 * WP Media Toolkit: batch runner for every <form class="wpmt-batch"> (progress bar, Stop, Continue).
 *
 * Server side and data format: admin/batch.php. The form's fields named options[...] are read once
 * when a run starts and sent with every request. All texts come from PHP (window.wpmtBatch.i18n).
 */
( function () {
	'use strict';

	var config = window.wpmtBatch;
	var maxErrorsShown = 100;

	if ( ! config ) {
		return;
	}

	// "%1$s of %2$s" / "%s" placeholders.
	function format( text, values ) {
		return text
			.replace( /%(\d+)\$s/g, function ( match, n ) {
				return values[ n - 1 ];
			} )
			.replace( '%s', values[ 0 ] );
	}

	function num( value ) {
		return Number( value ).toLocaleString();
	}

	// 1536 -> "1.5 KB", 13107200 -> "12.5 MB".
	function bytes( value ) {
		var units = [ 'B', 'KB', 'MB', 'GB', 'TB' ];
		var i = 0;
		while ( value >= 1024 && i < units.length - 1 ) {
			value /= 1024;
			i++;
		}
		return Number( value.toFixed( i ? 1 : 0 ) ).toLocaleString() + ' ' + units[ i ];
	}

	function init( box ) {
		var ui = {};
		var state = null;

		[ 'start', 'continue', 'stop', 'options', 'progress', 'count', 'summary', 'status', 'errors', 'notes' ].forEach( function ( name ) {
			ui[ name ] = box.querySelector( '.wpmt-batch-' + name );
		} );
		ui.track = box.querySelector( '.wpmt-progress' );
		ui.bar = box.querySelector( '.wpmt-progress-bar' );

		// No buttons when there is nothing to process (e.g. no images yet).
		if ( ! ui.start ) {
			return;
		}

		// Options as [ name, value ] pairs, read once per run (disabled fields are not in FormData).
		function readOptions() {
			var pairs = [];
			new FormData( box ).forEach( function ( value, key ) {
				if ( 0 === key.indexOf( 'options[' ) ) {
					pairs.push( [ key, value ] );
				}
			} );
			return pairs;
		}

		function setRunning( running ) {
			ui.start.disabled = running;
			ui.options.disabled = running;
			ui.stop.hidden = ! running;
			ui.stop.disabled = false;
			ui.continue.hidden = true;
			ui.progress.hidden = false;
		}

		function render() {
			var percent = state.total ? Math.min( 100, Math.round( ( state.processed / state.total ) * 100 ) ) : 100;
			ui.bar.style.width = percent + '%';
			ui.track.setAttribute( 'aria-valuenow', percent );
			ui.count.textContent = format( config.i18n.progress, [ num( state.processed ), num( state.total ) ] );
			ui.summary.textContent = format( config.i18n.summary, [ num( state.counts.done ), num( state.counts.skipped ), num( state.counts.error ) ] ) +
				( state.freed ? ' ' + format( config.i18n.freed, [ bytes( state.freed ) ] ) : '' );
		}

		// Add one line to a list (errors or notes): "<image title link>: message". At most maxErrorsShown per list.
		function addItem( kind, item ) {
			var list = ui[ kind ];
			var li;
			var link;

			if ( ! list ) {
				return;
			}
			state.lists[ kind ].count++;
			if ( state.lists[ kind ].count > maxErrorsShown ) {
				if ( ! state.lists[ kind ].more ) {
					state.lists[ kind ].more = document.createElement( 'li' );
					list.appendChild( state.lists[ kind ].more );
				}
				state.lists[ kind ].more.textContent = format( config.i18n.moreFails, [ num( state.lists[ kind ].count - maxErrorsShown ) ] );
				return;
			}

			li = document.createElement( 'li' );
			if ( item.url ) {
				link = document.createElement( 'a' );
				link.href = item.url;
				link.textContent = item.title || '#';
				li.appendChild( link );
			} else {
				li.appendChild( document.createTextNode( item.title ) );
			}
			li.appendChild( document.createTextNode( ': ' + item.message ) );
			list.appendChild( li );
		}

		function finish( message, complete ) {
			state.running = false;
			setRunning( false );
			ui.continue.hidden = complete;
			ui.status.textContent = message;
			if ( complete ) {
				ui.bar.style.width = '100%';
				ui.track.setAttribute( 'aria-valuenow', 100 );
			}
		}

		function next() {
			var data = new FormData();
			data.append( 'action', 'wpmt_batch_run' );
			data.append( 'nonce', config.nonce );
			data.append( 'job', box.getAttribute( 'data-job' ) );
			data.append( 'after', state.last );
			state.options.forEach( function ( pair ) {
				data.append( pair[ 0 ], pair[ 1 ] );
			} );

			fetch( config.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: data } )
				.then( function ( response ) {
					return response.json();
				} )
				.then( function ( json ) {
					var result;
					if ( ! json || ! json.success ) {
						throw new Error( json && json.data && json.data.message ? json.data.message : '' );
					}
					result = json.data;
					state.last = result.last;
					state.processed += result.processed;
					[ 'done', 'skipped', 'error' ].forEach( function ( key ) {
						state.counts[ key ] += result.counts[ key ] || 0;
					} );
					result.errors.forEach( function ( item ) {
						addItem( 'errors', item );
					} );
					( result.notes || [] ).forEach( function ( item ) {
						addItem( 'notes', item );
					} );
					state.freed += result.freed || 0;
					render();

					if ( result.done ) {
						finish( config.i18n.finished, true );
					} else if ( state.stopRequested ) {
						finish( config.i18n.stopped, false );
					} else {
						ui.status.textContent = '';
						next();
					}
				} )
				.catch( function ( error ) {
					finish( error && error.message ? error.message : config.i18n.failed, false );
				} );
		}

		function begin( fresh ) {
			if ( state && state.running ) {
				return;
			}
			if ( fresh || ! state ) {
				// Options that need a yes first (e.g. deleting files): data-wpmt-confirm-run="question" on a ticked box.
				if ( Array.prototype.some.call( box.querySelectorAll( '[data-wpmt-confirm-run]:checked' ), function ( input ) {
					return ! window.confirm( input.getAttribute( 'data-wpmt-confirm-run' ) );
				} ) ) {
					return;
				}
				state = {
					total: parseInt( box.getAttribute( 'data-total' ), 10 ) || 0,
					processed: 0,
					counts: { done: 0, skipped: 0, error: 0 },
					freed: 0,
					last: 0,
					lists: { errors: { count: 0, more: null }, notes: { count: 0, more: null } },
					options: readOptions(),
				};
				ui.errors.textContent = '';
				if ( ui.notes ) {
					ui.notes.textContent = '';
				}
			}
			state.running = true;
			state.stopRequested = false;
			setRunning( true );
			ui.status.textContent = config.i18n.starting;
			render();
			next();
		}

		// The Start button submits the form; Continue goes on from the last image handled.
		box.addEventListener( 'submit', function ( event ) {
			event.preventDefault();
			begin( true );
		} );
		ui.continue.addEventListener( 'click', function () {
			begin( false );
		} );
		ui.stop.addEventListener( 'click', function () {
			state.stopRequested = true;
			ui.stop.disabled = true;
			ui.status.textContent = config.i18n.stopping;
		} );

		window.addEventListener( 'beforeunload', function ( event ) {
			if ( state && state.running ) {
				event.preventDefault();
				event.returnValue = config.i18n.leave;
				return config.i18n.leave;
			}
		} );
	}

	document.querySelectorAll( 'form.wpmt-batch' ).forEach( init );
}() );
