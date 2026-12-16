<?php
/**
 * Server-side render for the wa-chat-order/button block.
 *
 * @package WAChatOrder
 *
 * @var array<string, mixed> $attributes Block attributes.
 */

defined( 'ABSPATH' ) || exit;

echo \WAChatOrder\Frontend\InlineButton::render( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in render().
	(array) $attributes,
	get_block_wrapper_attributes(
		array(
			'class' => 'wacho-inline',
			'style' => \WAChatOrder\Frontend\Assets::color_css(),
		)
	)
);
