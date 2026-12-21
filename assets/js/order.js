/**
 * WA Chat & Order - "Order on WhatsApp" buttons.
 *
 * Every button already has a working server-rendered link. This script
 * keeps the link in sync with what the shopper picks: the selected
 * variation and quantity on product pages, and the live cart contents on
 * the Cart block. Template rendering mirrors WAChatOrder\Support\MessageTemplate.
 */
( function () {
	'use strict';

	var PLACEHOLDER = /\{([a-z0-9_]+)\}/g;

	function hasOwn( object, key ) {
		return Object.prototype.hasOwnProperty.call( object, key );
	}

	/**
	 * Converts a value (possibly HTML) into clean plain text.
	 *
	 * @param {*} value Value.
	 * @return {string} Plain text.
	 */
	function plainText( value ) {
		if ( null === value || undefined === value || 'boolean' === typeof value || 'object' === typeof value ) {
			return '';
		}

		var text = String( value );

		if ( /[<&]/.test( text ) && window.DOMParser ) {
			var doc = new window.DOMParser().parseFromString( '<body>' + text + '</body>', 'text/html' );
			Array.prototype.forEach.call( doc.querySelectorAll( 'script, style, del, .screen-reader-text' ), function ( node ) {
				node.parentNode.removeChild( node );
			} );
			text = doc.body ? doc.body.textContent || '' : '';
		}

		return text
			.replace( /\r\n?/g, '\n' )
			.replace( /[^\S\n]+/g, ' ' )
			.replace( / *\n */g, '\n' )
			.replace( /\n{3,}/g, '\n\n' )
			.trim();
	}

	/**
	 * Renders a template. Lines whose placeholders are all empty are dropped.
	 *
	 * @param {string} template Template.
	 * @param {Object} vars     Placeholder values.
	 * @return {string} Message.
	 */
	function render( template, vars ) {
		var map = {};
		Object.keys( vars || {} ).forEach( function ( key ) {
			if ( /^[a-z0-9_]+$/.test( key ) ) {
				map[ key ] = plainText( vars[ key ] );
			}
		} );

		var lines = [];
		String( template || '' ).replace( /\r\n?/g, '\n' ).split( '\n' ).forEach( function ( line ) {
			var found = false;
			var filled = false;

			line.replace( PLACEHOLDER, function ( match, name ) {
				if ( hasOwn( map, name ) ) {
					found = true;
					filled = filled || '' !== map[ name ];
				}
				return match;
			} );

			if ( found && ! filled ) {
				return;
			}

			lines.push( line.replace( PLACEHOLDER, function ( match, name ) {
				return hasOwn( map, name ) ? map[ name ] : match;
			} ) );
		} );

		return lines.join( '\n' ).trim();
	}

	/**
	 * Builds a click-to-chat URL (mirrors WAChatOrder\Support\LinkBuilder).
	 *
	 * @param {string} phone   Digits-only number.
	 * @param {string} message Message.
	 * @param {string} style   "wa_me" or "api".
	 * @return {string} URL or "".
	 */
	function buildLink( phone, message, style ) {
		phone = String( phone || '' );
		if ( ! /^[1-9]\d{7,14}$/.test( phone ) ) {
			return '';
		}

		message = String( message || '' ).replace( /\r\n?/g, '\n' ).trim();
		var text = message ? encodeURIComponent( message ) : '';

		if ( 'api' === style ) {
			return 'https://api.whatsapp.com/send?phone=' + phone + ( text ? '&text=' + text : '' );
		}

		return 'https://wa.me/' + phone + ( text ? '?text=' + text : '' );
	}

	/**
	 * Formats an amount like wc_price() does, as plain text.
	 *
	 * @param {number} amount   Amount.
	 * @param {Object} currency Currency settings from PHP.
	 * @return {string} Formatted price.
	 */
	function formatPrice( amount, currency ) {
		var number = Number( amount );
		if ( ! isFinite( number ) ) {
			return '';
		}

		var decimals = Math.max( 0, parseInt( currency.decimals, 10 ) || 0 );
		var parts = Math.abs( number ).toFixed( decimals ).split( '.' );
		var whole = parts[ 0 ].replace( /\B(?=(\d{3})+(?!\d))/g, currency.thousand );
		var formatted = whole + ( parts[ 1 ] ? currency.decimal + parts[ 1 ] : '' );

		if ( currency.trimZeros && decimals > 0 ) {
			var zeros = new RegExp( '\\' + currency.decimal.split( '' ).join( '\\' ) + '0{' + decimals + '}$' );
			formatted = formatted.replace( zeros, '' );
		}

		var price = String( currency.format || '%1$s%2$s' ).replace( '%1$s', currency.symbol ).replace( '%2$s', formatted );

		return ( number < 0 ? '-' : '' ) + price;
	}

	function readConfig( button ) {
		try {
			return JSON.parse( button.getAttribute( 'data-wacho-order' ) || '{}' ) || {};
		} catch ( e ) {
			return {};
		}
	}

	/* ------------------------------------------------------------------
	 * Product pages.
	 * ---------------------------------------------------------------- */

	function setupProductButton( button ) {
		var config = readConfig( button );
		var form = button.closest( 'form.cart' ) || document.querySelector( 'form.cart' );
		var notice = button.parentNode.querySelector( '.wacho-order-notice' );
		var variation = null;

		function selectedAttributes() {
			var result = { labels: [], query: [] };
			if ( ! form ) {
				return result;
			}

			Array.prototype.forEach.call( form.querySelectorAll( 'select[name^="attribute_"]' ), function ( select ) {
				if ( ! select.value ) {
					return;
				}
				var option = select.options[ select.selectedIndex ];
				var label = select.id ? form.querySelector( 'label[for="' + select.id + '"]' ) : null;
				var labelText = label ? plainText( label.textContent ) : '';
				var valueText = plainText( option ? option.text : select.value );

				result.labels.push( labelText ? labelText + ': ' + valueText : valueText );
				result.query.push( [ select.name, select.value ] );
			} );

			return result;
		}

		function quantity() {
			var input = form ? form.querySelector( 'input[name="quantity"]' ) : null;
			var value = input ? parseFloat( input.value ) : NaN;
			return isFinite( value ) && value > 0 ? String( value ) : config.vars.quantity;
		}

		function productUrl( query ) {
			var base = config.vars.url;
			if ( ! query.length || ! window.URL ) {
				return base;
			}
			try {
				var url = new window.URL( base, window.location.href );
				query.forEach( function ( pair ) {
					url.searchParams.set( pair[ 0 ], pair[ 1 ] );
				} );
				return url.toString();
			} catch ( e ) {
				return base;
			}
		}

		function update() {
			var vars = Object.assign( {}, config.vars, { quantity: quantity() } );

			if ( config.variable ) {
				if ( variation ) {
					var attributes = selectedAttributes();
					vars.variation = attributes.labels.join( ', ' );
					vars.url = productUrl( attributes.query );
					vars.price = '' !== variation.display_price && null !== variation.display_price && undefined !== variation.display_price
						? formatPrice( variation.display_price, config.currency )
						: plainText( variation.price_html );
				}
				button.classList.toggle( 'is-disabled', ! variation );
				if ( variation ) {
					button.removeAttribute( 'aria-disabled' );
					if ( notice ) {
						notice.hidden = true;
					}
				} else {
					button.setAttribute( 'aria-disabled', 'true' );
				}
			}

			var url = buildLink( config.phone, render( config.template, vars ), config.style );
			if ( url ) {
				button.href = url;
			}
		}

		/**
		 * Fallback for scripts that ran after the variation was already found:
		 * look the chosen variation up in the form's embedded data.
		 */
		function variationFromForm() {
			if ( ! form ) {
				return null;
			}
			var idInput = form.querySelector( 'input[name="variation_id"]' );
			var id = idInput ? parseInt( idInput.value, 10 ) : 0;
			if ( ! id ) {
				return null;
			}
			try {
				var list = JSON.parse( form.getAttribute( 'data-product_variations' ) || 'false' );
				if ( Array.isArray( list ) ) {
					for ( var i = 0; i < list.length; i++ ) {
						if ( list[ i ].variation_id === id ) {
							return list[ i ];
						}
					}
				}
			} catch ( e ) {
				return null;
			}
			return null;
		}

		if ( config.variable && form && window.jQuery ) {
			// WooCommerce announces variations with jQuery events only.
			window.jQuery( form )
				.on( 'found_variation.wacho', function ( event, found ) {
					variation = found || null;
					update();
				} )
				.on( 'reset_data.wacho hide_variation.wacho', function () {
					variation = null;
					update();
				} );
		}

		if ( form ) {
			form.addEventListener( 'input', update );
			form.addEventListener( 'change', update );
		}

		button.addEventListener( 'click', function ( event ) {
			if ( config.variable && ! variation ) {
				variation = variationFromForm();
				update();
			}

			if ( config.variable && ! variation ) {
				event.preventDefault();
				if ( notice ) {
					notice.hidden = false;
				}
				// Send keyboard focus to the first option still to choose.
				var selects = form ? form.querySelectorAll( 'select[name^="attribute_"]' ) : [];
				var target = null;
				Array.prototype.some.call( selects, function ( select ) {
					target = select.value ? null : select;
					return !! target;
				} );
				target = target || selects[ 0 ];
				if ( target ) {
					target.focus();
				}
				return;
			}

			update();
		} );

		update();
	}

	/* ------------------------------------------------------------------
	 * Cart block: rebuild the message from the live cart store on click.
	 * ---------------------------------------------------------------- */

	function cartStore() {
		var data = window.wp && window.wp.data;
		if ( ! data || 'function' !== typeof data.select ) {
			return null;
		}
		try {
			var store = data.select( 'wc/store/cart' );
			return store && 'function' === typeof store.getCartData ? store : null;
		} catch ( e ) {
			return null;
		}
	}

	function minorToCurrency( value, totals ) {
		var minor = parseInt( totals.currency_minor_unit, 10 ) || 0;
		var amount = parseInt( value, 10 ) / Math.pow( 10, minor );

		return formatPrice( amount, {
			symbol: '',
			// Prefix/suffix often carry a meaningful space ("Rs "): do not trim them.
			format: String( totals.currency_prefix || '' ) + '%2$s' + String( totals.currency_suffix || '' ),
			decimals: minor,
			decimal: totals.currency_decimal_separator || '.',
			thousand: totals.currency_thousand_separator || '',
			trimZeros: false,
		} );
	}

	/**
	 * Details of a cart line: the chosen variation and the data other plugins
	 * add to the item (an engraving, a gift message), as the cart shows them.
	 * Mirrors wc_get_formatted_cart_item_data(), which the server uses.
	 *
	 * @param {Object} item Cart item from the store.
	 * @return {string[]} "Label: value" texts.
	 */
	function itemDetails( item ) {
		var details = ( item.variation || [] ).map( function ( attribute ) {
			return plainText( attribute.attribute ) + ': ' + plainText( attribute.value );
		} );

		( item.item_data || [] ).forEach( function ( data ) {
			var label = plainText( data.key || data.name );
			var value = plainText( data.display || data.value ).replace( /\n+/g, ', ' );
			if ( ! data.hidden && value ) {
				details.push( label ? label + ': ' + value : value );
			}
		} );

		return details;
	}

	function cartVarsFromStore( config, cart ) {
		var lines = ( cart.items || [] ).map( function ( item ) {
			var totals = item.totals || {};
			var lineTotal = parseInt( totals.line_total, 10 ) || 0;
			if ( config.pricesIncludeTax ) {
				lineTotal += parseInt( totals.line_total_tax, 10 ) || 0;
			}
			var details = itemDetails( item );
			var name = plainText( item.name ) + ( details.length ? ' (' + details.join( ', ' ) + ')' : '' );

			return render( config.itemTemplate, {
				quantity: item.quantity,
				name: name,
				line_total: minorToCurrency( lineTotal, totals ),
			} );
		} );

		var cartTotals = cart.totals || {};

		return Object.assign( {}, config.vars, {
			cart_items: lines.join( '\n' ),
			cart_total: minorToCurrency( cartTotals.total_price, cartTotals ),
		} );
	}

	function setupCartButton( button ) {
		var config = readConfig( button );
		var wrapper = button.closest( '.wacho-order' );

		function refresh() {
			var store = cartStore();
			if ( ! store || ! config.blocks ) {
				return;
			}
			var cart = store.getCartData();
			if ( ! cart || ! Array.isArray( cart.items ) ) {
				return;
			}
			if ( wrapper ) {
				wrapper.hidden = 0 === cart.items.length;
			}
			if ( cart.items.length ) {
				var url = buildLink( config.phone, render( config.template, cartVarsFromStore( config, cart ) ), config.style );
				if ( url ) {
					button.href = url;
				}
			}
		}

		button.addEventListener( 'click', refresh );

		if ( config.blocks && window.wp && window.wp.data && 'function' === typeof window.wp.data.subscribe ) {
			var pending = false;
			window.wp.data.subscribe( function () {
				if ( pending ) {
					return;
				}
				pending = true;
				window.setTimeout( function () {
					pending = false;
					refresh();
				}, 250 );
			} );
		}
	}

	/* ------------------------------------------------------------------
	 * Start.
	 * ---------------------------------------------------------------- */

	function setupAll( root ) {
		Array.prototype.forEach.call( root.querySelectorAll( '.wacho-order-button[data-wacho-order]' ), function ( button ) {
			if ( button.getAttribute( 'data-wacho-ready' ) ) {
				return;
			}
			button.setAttribute( 'data-wacho-ready', '1' );

			var context = readConfig( button ).context;
			if ( 'product' === context ) {
				setupProductButton( button );
			} else if ( 'cart' === context ) {
				setupCartButton( button );
			}
		} );
	}

	setupAll( document );

	// The classic cart re-renders its totals (and our button) after updates.
	if ( window.jQuery ) {
		window.jQuery( document.body ).on( 'updated_cart_totals updated_wc_div', function () {
			setupAll( document );
		} );
	}
} )();
