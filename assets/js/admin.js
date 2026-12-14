/**
 * Nota Invoice Sync — admin UI behaviour.
 * Loaded only on the plugin's own settings page — see class-admin-assets.php.
 */
document.addEventListener( 'DOMContentLoaded', function () {
	var button = document.getElementById( 'nota-inv-copy-diagnostics' );
	var textarea = document.getElementById( 'nota-inv-diagnostics-text' );
	var status = document.getElementById( 'nota-inv-copy-diagnostics-status' );

	if ( ! button || ! textarea ) {
		return;
	}

	button.addEventListener( 'click', function () {
		textarea.focus();
		textarea.select();
		textarea.setSelectionRange( 0, textarea.value.length );

		var copied = false;
		try {
			copied = document.execCommand( 'copy' );
		} catch ( err ) {
			copied = false;
		}

		if ( status ) {
			status.textContent = copied ? status.getAttribute( 'data-copied' ) : status.getAttribute( 'data-failed' );
		}
	} );
} );

/*
 * Settings page tabs. Display only: hidden cards stay in the form and are
 * submitted like the visible ones (nothing is ever disabled). Without this
 * script every card is shown and the tab links jump to their card.
 */
document.addEventListener( 'DOMContentLoaded', function () {
	var wrap = document.querySelector( '.nota-inv-settings' );

	if ( ! wrap ) {
		return;
	}

	var tabs = wrap.querySelectorAll( '.nota-inv-tab' );
	var panels = wrap.querySelectorAll( '[data-nota-panel]' );
	var field = document.getElementById( 'nota-inv-active-tab' );

	if ( ! tabs.length || ! panels.length ) {
		return;
	}

	function exists( name ) {
		for ( var i = 0; i < tabs.length; i++ ) {
			if ( tabs[ i ].getAttribute( 'data-nota-tab' ) === name ) {
				return true;
			}
		}
		return false;
	}

	function show( name ) {
		var i;

		for ( i = 0; i < tabs.length; i++ ) {
			var on = tabs[ i ].getAttribute( 'data-nota-tab' ) === name;
			tabs[ i ].classList.toggle( 'is-active', on );
			if ( on ) {
				tabs[ i ].setAttribute( 'aria-current', 'page' );
			} else {
				tabs[ i ].removeAttribute( 'aria-current' );
			}
		}

		for ( i = 0; i < panels.length; i++ ) {
			panels[ i ].classList.toggle( 'is-active', panels[ i ].getAttribute( 'data-nota-panel' ) === name );
		}

		if ( field ) {
			field.value = name;
		}
	}

	// Tab from the address (#nota-inv-tab-…, or an older #nota-inv-section-… link),
	// else the one the page was saved on.
	var start = wrap.getAttribute( 'data-active-tab' );
	var hash = window.location.hash.slice( 1 );
	var target = hash ? document.getElementById( hash ) : null;
	var panel = target && target.closest ? target.closest( '[data-nota-panel]' ) : null;

	if ( 0 === hash.indexOf( 'nota-inv-tab-' ) ) {
		start = hash.slice( 13 );
	} else if ( panel ) {
		start = panel.getAttribute( 'data-nota-panel' );
	}

	wrap.classList.add( 'nota-inv-tabs-ready' );
	show( exists( start ) ? start : tabs[ 0 ].getAttribute( 'data-nota-tab' ) );

	for ( var i = 0; i < tabs.length; i++ ) {
		tabs[ i ].addEventListener( 'click', function ( event ) {
			event.preventDefault();
			show( this.getAttribute( 'data-nota-tab' ) );
			if ( window.history && window.history.replaceState ) {
				// Not the card's own id, so the browser does not scroll down to it.
				window.history.replaceState( null, '', '#nota-inv-tab-' + this.getAttribute( 'data-nota-tab' ) );
			}
		} );
	}

	// A field the browser rejects (e.g. a negative number) may sit on a hidden
	// tab; open that tab so the browser can point at it instead of silently
	// refusing to submit.
	wrap.addEventListener( 'invalid', function ( event ) {
		var owner = event.target && event.target.closest ? event.target.closest( '[data-nota-panel]' ) : null;
		if ( owner && ! owner.classList.contains( 'is-active' ) ) {
			show( owner.getAttribute( 'data-nota-panel' ) );
		}
	}, true );
} );
