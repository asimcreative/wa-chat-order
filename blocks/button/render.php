<?php
/**
 * Server-side render for the wa-chat-order/button block.
 *
 * @package WAChatOrder
 *
 * @var array<string, mixed> $attributes Block attributes.
 */

defined( 'ABSPATH' ) || exit;

$wacho_wrapper = get_block_wrapper_attributes(
	array(
		'class' => 'wacho-inline',
		'style' => \WAChatOrder\Frontend\Assets::color_css(),
	)
);

echo \WAChatOrder\Frontend\InlineButton::render( (array) $attributes, $wacho_wrapper ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in render().
