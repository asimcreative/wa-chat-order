<?php
/**
 * Floating chat button.
 *
 * @package WAChatOrder
 */

namespace WAChatOrder\Frontend;

use DateTimeImmutable;
use WAChatOrder\Settings;
use WAChatOrder\Support\BusinessHours;
use WAChatOrder\WhatsApp;

defined( 'ABSPATH' ) || exit;

/**
 * Renders the floating WhatsApp button, its greeting bubble and the agent picker.
 */
final class FloatingButton {

	/**
	 * Cached result of should_display() for the current request.
	 *
	 * @var bool|null
	 */
	private $display = null;

	/**
	 * Registers front-end hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ) );
		add_action( 'wp_footer', array( $this, 'render' ) );
	}

	/**
	 * Whether the button belongs on the current request.
	 *
	 * @return bool
	 */
	public function should_display() {
		if ( null !== $this->display ) {
			return $this->display;
		}

		$settings = Settings::all();
		$display  = ! empty( $settings['enabled'] )
			&& ( ! empty( $settings['show_desktop'] ) || ! empty( $settings['show_mobile'] ) )
			&& '' !== WhatsApp::chat_phone()
			&& ! is_admin()
			&& ! is_feed()
			&& ! is_embed()
			&& ! is_robots()
			&& ! is_trackback()
			&& $this->matches_display_rules( $settings );

		/**
		 * Filters whether the floating chat button is shown on the current request.
		 *
		 * @param bool                 $display  Whether to show it.
		 * @param array<string, mixed> $settings Plugin settings.
		 */
		$this->display = (bool) apply_filters( 'wa_chat_order_show_floating_button', $display, $settings );

		return $this->display;
	}

	/**
	 * Applies the "where to show it" settings.
	 *
	 * @param array<string, mixed> $settings Plugin settings.
	 * @return bool
	 */
	private function matches_display_rules( array $settings ) {
		if ( 'selected' !== $settings['display_mode'] ) {
			return true;
		}

		if ( ! empty( $settings['include_front_page'] ) && is_front_page() ) {
			return true;
		}

		$page_ids = array_map( 'intval', (array) $settings['page_ids'] );
		if ( ! empty( $page_ids ) && is_page( $page_ids ) ) {
			return true;
		}

		$types = (array) $settings['post_types'];
		if ( empty( $types ) ) {
			return false;
		}

		if ( is_singular( $types ) || is_post_type_archive( $types ) ) {
			return true;
		}

		if ( in_array( 'post', $types, true ) && is_home() ) {
			return true;
		}

		// Category, tag and custom taxonomy archives of a selected type.
		if ( is_category() || is_tag() || is_tax() ) {
			$term     = get_queried_object();
			$taxonomy = ( $term instanceof \WP_Term ) ? get_taxonomy( $term->taxonomy ) : false;

			if ( $taxonomy && array_intersect( (array) $taxonomy->object_type, $types ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Enqueues assets only when the button is shown.
	 *
	 * @return void
	 */
	public function enqueue() {
		if ( ! $this->should_display() ) {
			return;
		}

		wp_enqueue_style( 'wa-chat-order-chat', WA_CHAT_ORDER_URL . 'assets/css/chat.css', array(), WA_CHAT_ORDER_VERSION );
		wp_enqueue_script(
			'wa-chat-order-chat',
			WA_CHAT_ORDER_URL . 'assets/js/chat.js',
			array(),
			WA_CHAT_ORDER_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}

	/**
	 * Business hours data for the browser. The server renders the state at
	 * render time; the script re-checks it so cached pages stay correct.
	 *
	 * @param array<string, mixed> $settings Plugin settings.
	 * @param BusinessHours        $hours    Schedule.
	 * @return array<string, mixed>
	 */
	private function hours_config( array $settings, BusinessHours $hours ) {
		$timezone = wp_timezone();
		$name     = $timezone->getName();
		$offset   = (int) round( $timezone->getOffset( new DateTimeImmutable( 'now', $timezone ) ) / 60 );

		return array(
			'tz'       => ( false !== strpos( $name, '/' ) || 'UTC' === $name ) ? $name : '',
			'offset'   => $offset,
			'schedule' => array_values( $hours->to_array() ),
			'behavior' => $settings['offline_behavior'],
		);
	}

	/**
	 * Prints the button in the footer.
	 *
	 * @return void
	 */
	public function render() {
		if ( ! $this->should_display() ) {
			return;
		}

		$settings = Settings::all();
		$agents   = WhatsApp::agents();
		$vars     = WhatsApp::page_vars() + array( 'agent' => '' );
		$template = (string) $settings['message'];
		$main_url = WhatsApp::link( WhatsApp::chat_phone(), $template, $vars, 'chat' );

		if ( '' === $main_url ) {
			return;
		}

		$use_hours = ! empty( $settings['hours_enabled'] );
		$hours     = new BusinessHours( (array) $settings['hours'], wp_timezone() );
		$is_open   = ! $use_hours || $hours->is_open( new DateTimeImmutable( 'now', wp_timezone() ) );
		$hide_now  = ! $is_open && 'hide' === $settings['offline_behavior'];
		$picker    = count( $agents ) > 1;
		$target    = WhatsApp::target_attributes();

		$classes = array( 'wacho-chat', 'wacho-chat--' . ( 'left' === $settings['position'] ? 'left' : 'right' ) );
		if ( empty( $settings['show_mobile'] ) ) {
			$classes[] = 'wacho-hide-mobile';
		}
		if ( empty( $settings['show_desktop'] ) ) {
			$classes[] = 'wacho-hide-desktop';
		}
		if ( ! $is_open ) {
			$classes[] = 'is-offline';
		}
		if ( ! empty( $settings['show_label'] ) ) {
			$classes[] = 'has-label';
		}

		$style = sprintf(
			'--wacho-bg:%1$s;--wacho-fg:%2$s;--wacho-x:%3$dpx;--wacho-y:%4$dpx;',
			sanitize_hex_color( $settings['bg_color'] ),
			sanitize_hex_color( $settings['icon_color'] ),
			absint( $settings['offset_x'] ),
			absint( $settings['offset_y'] )
		);

		$config = array(
			'greetingDelay' => absint( $settings['greeting_delay'] ),
			'hours'         => $use_hours ? $this->hours_config( $settings, $hours ) : null,
		);

		$label    = (string) $settings['label'];
		$greeting = trim( (string) $settings['greeting'] );
		$offline  = trim( (string) $settings['offline_message'] );

		printf(
			'<div id="wacho-chat" class="%1$s" style="%2$s" data-wacho-config="%3$s"%4$s>',
			esc_attr( implode( ' ', $classes ) ),
			esc_attr( $style ),
			esc_attr( (string) wp_json_encode( $config ) ),
			$hide_now ? ' hidden' : ''
		);

		// Greeting / offline bubble (revealed by the script).
		if ( '' !== $greeting || ( $use_hours && '' !== $offline ) ) {
			echo '<div class="wacho-greeting" role="status" hidden>';
			echo '<p class="wacho-greeting__text">';
			if ( '' !== $greeting ) {
				echo '<span class="wacho-online-only">' . nl2br( esc_html( $greeting ) ) . '</span>';
			}
			if ( $use_hours && '' !== $offline ) {
				echo '<span class="wacho-offline-only">' . nl2br( esc_html( $offline ) ) . '</span>';
			}
			echo '</p>';
			printf(
				'<button type="button" class="wacho-greeting__close" aria-label="%1$s">%2$s</button>',
				esc_attr__( 'Dismiss message', 'wa-chat-order' ),
				Icon::close() // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG.
			);
			echo '</div>';
		}

		if ( $picker ) {
			$this->render_panel( $agents, $settings, $template, $vars, $use_hours ? $offline : '', $target );
		}

		printf(
			'<a class="wacho-button" href="%1$s"%2$s title="%3$s"%4$s>%5$s<span class="wacho-button__label">%6$s</span></a>',
			WhatsApp::esc_link( $main_url ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by esc_link().
			$target, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static attributes.
			esc_attr( $label ),
			$picker ? ' data-wacho-toggle="wacho-panel"' : '',
			Icon::chat( 28 ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG.
			esc_html( $label )
		);

		echo '</div>';
	}

	/**
	 * The agent picker popup.
	 *
	 * @param array<int, array<string, string>> $agents   Agents.
	 * @param array<string, mixed>              $settings Settings.
	 * @param string                            $template Message template.
	 * @param array<string, string>             $vars     Placeholder values.
	 * @param string                            $offline  Offline message ("" when hours are off).
	 * @param string                            $target   Link target attributes.
	 * @return void
	 */
	private function render_panel( array $agents, array $settings, $template, array $vars, $offline, $target ) {
		echo '<div class="wacho-panel" id="wacho-panel" role="dialog" aria-labelledby="wacho-panel-title" hidden>';
		echo '<div class="wacho-panel__header">';
		echo '<p class="wacho-panel__title" id="wacho-panel-title">' . esc_html( $settings['popup_title'] ) . '</p>';
		printf(
			'<button type="button" class="wacho-panel__close" aria-label="%1$s">%2$s</button>',
			esc_attr__( 'Close', 'wa-chat-order' ),
			Icon::close() // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG.
		);
		echo '</div>';

		if ( '' !== trim( (string) $settings['popup_intro'] ) ) {
			echo '<p class="wacho-panel__intro wacho-online-only">' . esc_html( $settings['popup_intro'] ) . '</p>';
		}
		if ( '' !== $offline ) {
			echo '<p class="wacho-panel__intro wacho-panel__offline wacho-offline-only">' . esc_html( $offline ) . '</p>';
		}

		echo '<ul class="wacho-agents">';
		foreach ( $agents as $agent ) {
			$url = WhatsApp::link( $agent['phone'], $template, array_merge( $vars, array( 'agent' => $agent['name'] ) ), 'agent' );
			if ( '' === $url ) {
				continue;
			}

			$name    = '' !== $agent['name'] ? $agent['name'] : '+' . $agent['phone'];
			$initial = '' !== $agent['name'] ? mb_substr( $agent['name'], 0, 1 ) : '#';

			printf(
				'<li><a class="wacho-agent" href="%1$s"%2$s><span class="wacho-agent__avatar" aria-hidden="true">%3$s</span><span class="wacho-agent__text"><span class="wacho-agent__name">%4$s</span>%5$s</span>%6$s</a></li>',
				WhatsApp::esc_link( $url ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by esc_link().
				$target, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static attributes.
				esc_html( $initial ),
				esc_html( $name ),
				'' !== $agent['role'] ? '<span class="wacho-agent__role">' . esc_html( $agent['role'] ) . '</span>' : '',
				Icon::chat( 18, 'wacho-agent__icon' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG.
			);
		}
		echo '</ul></div>';
	}
}
