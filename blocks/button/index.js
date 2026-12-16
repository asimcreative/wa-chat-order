/**
 * WA Chat & Order - "WhatsApp Button" block (editor side).
 *
 * Plain script, no build step: the block is rendered on the server, the
 * editor shows a live ServerSideRender preview with settings in the sidebar.
 */
( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var PanelBody = wp.components.PanelBody;
	var TextControl = wp.components.TextControl;
	var TextareaControl = wp.components.TextareaControl;
	var Disabled = wp.components.Disabled;
	var ServerSideRender = wp.serverSideRender;

	wp.blocks.registerBlockType( 'wa-chat-order/button', {
		edit: function ( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;

			function field( Control, key, label, help, extra ) {
				return el( Control, Object.assign( {
					label: label,
					help: help,
					value: attributes[ key ],
					onChange: function ( value ) {
						var update = {};
						update[ key ] = value;
						setAttributes( update );
					},
					__nextHasNoMarginBottom: true,
					__next40pxDefaultSize: true,
				}, extra || {} ) );
			}

			return el(
				'div',
				useBlockProps(),
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Button settings', 'wa-chat-order' ), initialOpen: true },
						field( TextControl, 'label', __( 'Button text', 'wa-chat-order' ), __( 'Leave empty for "Chat on WhatsApp".', 'wa-chat-order' ) ),
						field( TextControl, 'number', __( 'WhatsApp number', 'wa-chat-order' ), __( 'Optional, e.g. +92 300 1234567. Leave empty to use the number from the plugin settings.', 'wa-chat-order' ), { type: 'tel' } ),
						field( TextControl, 'agent', __( 'Agent', 'wa-chat-order' ), __( 'Optional agent name or position (1, 2, ...) from the plugin settings. Ignored when a number is set.', 'wa-chat-order' ) ),
						field( TextareaControl, 'message', __( 'Prefilled message', 'wa-chat-order' ), __( 'Optional. Placeholders: {site}, {title}, {url}. Leave empty to use the default message.', 'wa-chat-order' ) )
					)
				),
				el(
					Disabled,
					null,
					el( ServerSideRender, {
						block: 'wa-chat-order/button',
						attributes: attributes,
					} )
				)
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp );
