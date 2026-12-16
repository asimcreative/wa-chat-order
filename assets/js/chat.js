/**
 * WA Chat & Order - floating chat button.
 *
 * Progressive enhancement: without this script the button is a plain link
 * to WhatsApp. The script adds the greeting bubble, the agent picker and a
 * client-side business-hours check (so full-page caches stay accurate).
 */
( function () {
	'use strict';

	var root = document.getElementById( 'wacho-chat' );
	if ( ! root ) {
		return;
	}

	var config = {};
	try {
		config = JSON.parse( root.getAttribute( 'data-wacho-config' ) || '{}' ) || {};
	} catch ( e ) {
		config = {};
	}

	var button = root.querySelector( '.wacho-button' );
	var greeting = root.querySelector( '.wacho-greeting' );
	var panelId = button ? button.getAttribute( 'data-wacho-toggle' ) : null;
	var panel = panelId ? document.getElementById( panelId ) : null;
	var DISMISS_KEY = 'wachoGreetingDismissed';
	var greetingTimer = null;

	/* ------------------------------------------------------------------
	 * Business hours (mirrors WAChatOrder\Support\BusinessHours).
	 * ---------------------------------------------------------------- */

	var DAYS = [ 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun' ];

	/**
	 * Current weekday (0 = Monday) and minutes after midnight in site time.
	 *
	 * @param {Object} hours Hours config.
	 * @return {{day: number, minutes: number}} Site-local time.
	 */
	function siteNow( hours ) {
		var now = new Date();

		if ( hours.tz && window.Intl && Intl.DateTimeFormat ) {
			try {
				var parts = new Intl.DateTimeFormat( 'en-US', {
					timeZone: hours.tz,
					weekday: 'short',
					hour: '2-digit',
					minute: '2-digit',
					hourCycle: 'h23',
				} ).formatToParts( now );
				var map = {};
				parts.forEach( function ( part ) {
					map[ part.type ] = part.value;
				} );
				var day = DAYS.indexOf( map.weekday );
				if ( day > -1 ) {
					return {
						day: day,
						minutes: ( parseInt( map.hour, 10 ) % 24 ) * 60 + parseInt( map.minute, 10 ),
					};
				}
			} catch ( e ) {
				// Unknown timezone in this browser: fall back to the offset.
			}
		}

		var shifted = new Date( now.getTime() + ( hours.offset || 0 ) * 60000 );
		return {
			day: ( shifted.getUTCDay() + 6 ) % 7,
			minutes: shifted.getUTCHours() * 60 + shifted.getUTCMinutes(),
		};
	}

	/**
	 * @param {Object} hours Hours config.
	 * @return {boolean} Whether the schedule is open right now.
	 */
	function isOpen( hours ) {
		var schedule = hours.schedule || [];
		var now = siteNow( hours );
		var today = schedule[ now.day ];
		var yesterday = schedule[ ( now.day + 6 ) % 7 ];

		if ( today && today.enabled ) {
			if ( today.open === today.close ) {
				return true;
			}
			if ( today.open < today.close && now.minutes >= today.open && now.minutes < today.close ) {
				return true;
			}
			if ( today.open > today.close && now.minutes >= today.open ) {
				return true;
			}
		}

		return !! ( yesterday && yesterday.enabled && yesterday.open > yesterday.close && now.minutes < yesterday.close );
	}

	function applyHours() {
		if ( ! config.hours ) {
			return;
		}

		var open = isOpen( config.hours );
		root.classList.toggle( 'is-offline', ! open );

		if ( 'hide' === config.hours.behavior ) {
			root.hidden = ! open;
			if ( ! open ) {
				closePanel( false );
			}
		}
	}

	/* ------------------------------------------------------------------
	 * Greeting bubble.
	 * ---------------------------------------------------------------- */

	function wasDismissed() {
		try {
			return '1' === window.sessionStorage.getItem( DISMISS_KEY );
		} catch ( e ) {
			return false;
		}
	}

	function greetingHasText() {
		if ( ! greeting ) {
			return false;
		}
		var selector = root.classList.contains( 'is-offline' ) ? '.wacho-offline-only' : '.wacho-online-only';
		var text = greeting.querySelector( selector );
		return !! ( text && text.textContent.trim() );
	}

	function showGreeting() {
		if ( greeting && greetingHasText() && ! wasDismissed() && ( ! panel || panel.hidden ) ) {
			greeting.hidden = false;
		}
	}

	function hideGreeting() {
		if ( greeting ) {
			greeting.hidden = true;
		}
		if ( greetingTimer ) {
			window.clearTimeout( greetingTimer );
			greetingTimer = null;
		}
	}

	if ( greeting ) {
		var close = greeting.querySelector( '.wacho-greeting__close' );
		if ( close ) {
			close.addEventListener( 'click', function () {
				hideGreeting();
				try {
					window.sessionStorage.setItem( DISMISS_KEY, '1' );
				} catch ( e ) {
					// Storage unavailable (private mode): dismiss for this page only.
				}
				if ( button ) {
					button.focus();
				}
			} );
		}
	}

	/* ------------------------------------------------------------------
	 * Agent picker.
	 * ---------------------------------------------------------------- */

	function onDocumentKeydown( event ) {
		if ( 'Escape' === event.key || 'Esc' === event.key ) {
			closePanel( true );
		}
	}

	function onDocumentClick( event ) {
		if ( ! root.contains( event.target ) ) {
			closePanel( false );
		}
	}

	function openPanel() {
		if ( ! panel ) {
			return;
		}
		hideGreeting();
		panel.hidden = false;
		button.setAttribute( 'aria-expanded', 'true' );
		document.addEventListener( 'keydown', onDocumentKeydown );
		document.addEventListener( 'click', onDocumentClick );

		var first = panel.querySelector( '.wacho-agent' );
		if ( first ) {
			first.focus();
		}
	}

	function closePanel( restoreFocus ) {
		if ( ! panel || panel.hidden ) {
			return;
		}
		panel.hidden = true;
		button.setAttribute( 'aria-expanded', 'false' );
		document.removeEventListener( 'keydown', onDocumentKeydown );
		document.removeEventListener( 'click', onDocumentClick );

		if ( restoreFocus ) {
			button.focus();
		}
	}

	if ( button && panel ) {
		// The link becomes a disclosure button for the popup.
		button.setAttribute( 'role', 'button' );
		button.setAttribute( 'aria-haspopup', 'dialog' );
		button.setAttribute( 'aria-expanded', 'false' );
		button.setAttribute( 'aria-controls', panel.id );

		button.addEventListener( 'click', function ( event ) {
			event.preventDefault();
			if ( panel.hidden ) {
				openPanel();
			} else {
				closePanel( true );
			}
		} );

		// Links react to Enter only; buttons also react to Space.
		button.addEventListener( 'keydown', function ( event ) {
			if ( ' ' === event.key || 'Spacebar' === event.key ) {
				event.preventDefault();
				button.click();
			}
		} );

		var panelClose = panel.querySelector( '.wacho-panel__close' );
		if ( panelClose ) {
			panelClose.addEventListener( 'click', function () {
				closePanel( true );
			} );
		}

		// Close after an agent is chosen (the link opens WhatsApp).
		panel.addEventListener( 'click', function ( event ) {
			if ( event.target.closest( '.wacho-agent' ) ) {
				window.setTimeout( function () {
					closePanel( false );
				}, 0 );
			}
		} );
	}

	/* ------------------------------------------------------------------
	 * Start.
	 * ---------------------------------------------------------------- */

	applyHours();
	if ( config.hours ) {
		window.setInterval( applyHours, 60000 );
	}

	greetingTimer = window.setTimeout( showGreeting, Math.max( 0, parseInt( config.greetingDelay, 10 ) || 0 ) * 1000 );
} )();
