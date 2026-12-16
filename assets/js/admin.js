/**
 * WA Chat & Order - settings screen helpers (agents repeater).
 *
 * The form works without this script: the server always renders one
 * spare empty agent row. This only adds "Add agent" and "Remove".
 */
( function () {
	'use strict';

	var table = document.getElementById( 'wacho-agents' );
	var template = document.getElementById( 'wacho-agent-template' );
	var addButton = document.getElementById( 'wacho-add-agent' );

	if ( ! table || ! template || ! addButton ) {
		return;
	}

	var tbody = table.tBodies[ 0 ];
	var max = parseInt( table.getAttribute( 'data-max' ), 10 ) || 20;
	var nextIndex = parseInt( table.getAttribute( 'data-next-index' ), 10 ) || 0;

	function rowCount() {
		return tbody.querySelectorAll( '.wacho-agent-row' ).length;
	}

	function refresh() {
		addButton.disabled = rowCount() >= max;
	}

	addButton.hidden = false;
	refresh();

	addButton.addEventListener( 'click', function () {
		if ( rowCount() >= max ) {
			return;
		}

		var html = template.innerHTML.replace( /__INDEX__/g, String( nextIndex ) );
		nextIndex += 1;

		tbody.insertAdjacentHTML( 'beforeend', html );

		var firstInput = tbody.lastElementChild && tbody.lastElementChild.querySelector( 'input' );
		if ( firstInput ) {
			firstInput.focus();
		}

		refresh();
	} );

	tbody.addEventListener( 'click', function ( event ) {
		var button = event.target.closest( '.wacho-remove-agent' );
		if ( ! button ) {
			return;
		}

		var row = button.closest( 'tr' );
		var sibling = row.nextElementSibling || row.previousElementSibling;

		row.parentNode.removeChild( row );

		// Keep keyboard focus somewhere sensible.
		var target = sibling ? sibling.querySelector( '.wacho-remove-agent' ) : null;
		( target || addButton ).focus();

		refresh();
	} );
} )();
