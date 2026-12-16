<?php
/**
 * Admin settings screen.
 *
 * @package WAChatOrder
 */

namespace WAChatOrder\Admin;

use WAChatOrder\Settings;
use WAChatOrder\Support\BusinessHours;
use WAChatOrder\Support\LinkBuilder;

defined( 'ABSPATH' ) || exit;

/**
 * Settings > WA Chat & Order, built on the Settings API.
 */
final class SettingsPage {

	/**
	 * Menu slug.
	 */
	const SLUG = 'wa-chat-order';

	/**
	 * Hook suffix returned by add_options_page().
	 *
	 * @var string
	 */
	private $hook_suffix = '';

	/**
	 * Settings cached while the page renders.
	 *
	 * @var array<string, mixed>|null
	 */
	private $settings = null;

	/**
	 * Registers admin hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WA_CHAT_ORDER_FILE ), array( $this, 'action_links' ) );
	}

	/**
	 * Adds the page under Settings.
	 *
	 * @return void
	 */
	public function add_menu() {
		$this->hook_suffix = (string) add_options_page(
			__( 'WA Chat & Order', 'wa-chat-order' ),
			__( 'WA Chat & Order', 'wa-chat-order' ),
			'manage_options',
			self::SLUG,
			array( $this, 'render_page' )
		);
	}

	/**
	 * Adds a "Settings" link on the Plugins screen.
	 *
	 * @param string[] $links Existing links.
	 * @return string[]
	 */
	public function action_links( $links ) {
		array_unshift(
			$links,
			sprintf(
				'<a href="%s">%s</a>',
				esc_url( self::url() ),
				esc_html__( 'Settings', 'wa-chat-order' )
			)
		);

		return $links;
	}

	/**
	 * URL of the settings page.
	 *
	 * @param string $tab Optional tab.
	 * @return string
	 */
	public static function url( $tab = '' ) {
		$args = array( 'page' => self::SLUG );
		if ( '' !== $tab ) {
			$args['tab'] = $tab;
		}

		return add_query_arg( $args, admin_url( 'options-general.php' ) );
	}

	/**
	 * Enqueues the admin stylesheet and script on this page only.
	 *
	 * @param string $hook_suffix Current admin page.
	 * @return void
	 */
	public function enqueue( $hook_suffix ) {
		if ( '' === $this->hook_suffix || $hook_suffix !== $this->hook_suffix ) {
			return;
		}

		wp_enqueue_style( 'wa-chat-order-admin', WA_CHAT_ORDER_URL . 'assets/css/admin.css', array(), WA_CHAT_ORDER_VERSION );
		wp_enqueue_script(
			'wa-chat-order-admin',
			WA_CHAT_ORDER_URL . 'assets/js/admin.js',
			array(),
			WA_CHAT_ORDER_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}

	/**
	 * Tabs shown on the page.
	 *
	 * @return array<string, string> Tab key => label.
	 */
	private function tabs() {
		$tabs = array(
			'chat'   => __( 'Chat button', 'wa-chat-order' ),
			'agents' => __( 'Agents', 'wa-chat-order' ),
			'hours'  => __( 'Business hours', 'wa-chat-order' ),
		);

		if ( class_exists( 'WooCommerce' ) ) {
			$tabs['woocommerce'] = __( 'WooCommerce', 'wa-chat-order' );
		}

		return $tabs;
	}

	/**
	 * The tab being viewed.
	 *
	 * @return string
	 */
	private function current_tab() {
		// Read-only navigation parameter; nothing is changed based on it.
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'chat'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		return array_key_exists( $tab, $this->tabs() ) ? $tab : 'chat';
	}

	/**
	 * Registers the option, sections and fields.
	 *
	 * @return void
	 */
	public function register_settings() {
		register_setting(
			Settings::GROUP,
			Settings::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( Settings::class, 'sanitize' ),
				'show_in_rest'      => false,
			)
		);

		$this->register_chat_fields();
		$this->register_agent_fields();
		$this->register_hours_fields();
		$this->register_woocommerce_fields();
	}

	/**
	 * Fields for the "Chat button" tab.
	 *
	 * @return void
	 */
	private function register_chat_fields() {
		$page = self::SLUG . '-chat';

		add_settings_section( 'wacho_chat_basics', __( 'Floating chat button', 'wa-chat-order' ), '__return_false', $page );
		$this->field( 'enabled', __( 'Enable', 'wa-chat-order' ), 'checkbox', $page, 'wacho_chat_basics', array( 'label' => __( 'Show the floating WhatsApp button on the site', 'wa-chat-order' ) ) );
		$this->field(
			'phone',
			__( 'WhatsApp number', 'wa-chat-order' ),
			'phone',
			$page,
			'wacho_chat_basics',
			array( 'description' => __( 'Used when no agents are set up. Pakistani numbers like 0300 1234567 are converted automatically; other countries need the + or 00 prefix.', 'wa-chat-order' ) )
		);
		$this->field(
			'message',
			__( 'Prefilled message', 'wa-chat-order' ),
			'textarea',
			$page,
			'wacho_chat_basics',
			array(
				'rows'         => 3,
				'placeholders' => array( 'site', 'title', 'url', 'agent' ),
				'description'  => __( '{agent} is the chosen agent\'s name in the agent popup.', 'wa-chat-order' ),
			)
		);
		$this->field(
			'link_style',
			__( 'Link format', 'wa-chat-order' ),
			'select',
			$page,
			'wacho_chat_basics',
			array(
				'options'     => array(
					LinkBuilder::STYLE_WA_ME => 'https://wa.me/…',
					LinkBuilder::STYLE_API   => 'https://api.whatsapp.com/send?…',
				),
				'description' => __( 'Both open WhatsApp. wa.me is shorter; the api.whatsapp.com format can help with some older apps.', 'wa-chat-order' ),
			)
		);
		$this->field( 'new_tab', __( 'New tab', 'wa-chat-order' ), 'checkbox', $page, 'wacho_chat_basics', array( 'label' => __( 'Open WhatsApp links in a new tab', 'wa-chat-order' ) ) );

		add_settings_section( 'wacho_chat_look', __( 'Appearance', 'wa-chat-order' ), '__return_false', $page );
		$this->field( 'label', __( 'Button text', 'wa-chat-order' ), 'text', $page, 'wacho_chat_look', array( 'description' => __( 'Read out by screen readers and shown as a tooltip.', 'wa-chat-order' ) ) );
		$this->field( 'show_label', __( 'Visible text', 'wa-chat-order' ), 'checkbox', $page, 'wacho_chat_look', array( 'label' => __( 'Show the button text next to the icon', 'wa-chat-order' ) ) );
		$this->field(
			'position',
			__( 'Position', 'wa-chat-order' ),
			'select',
			$page,
			'wacho_chat_look',
			array(
				'options' => array(
					'right' => __( 'Bottom right', 'wa-chat-order' ),
					'left'  => __( 'Bottom left', 'wa-chat-order' ),
				),
			)
		);
		$this->field(
			'offset_x',
			__( 'Side offset', 'wa-chat-order' ),
			'number',
			$page,
			'wacho_chat_look',
			array(
				'min'    => 0,
				'max'    => 200,
				'suffix' => 'px',
			)
		);
		$this->field(
			'offset_y',
			__( 'Bottom offset', 'wa-chat-order' ),
			'number',
			$page,
			'wacho_chat_look',
			array(
				'min'    => 0,
				'max'    => 200,
				'suffix' => 'px',
			)
		);
		$this->field( 'bg_color', __( 'Button colour', 'wa-chat-order' ), 'color', $page, 'wacho_chat_look' );
		$this->field( 'icon_color', __( 'Icon colour', 'wa-chat-order' ), 'color', $page, 'wacho_chat_look' );
		$this->field(
			'greeting',
			__( 'Greeting bubble', 'wa-chat-order' ),
			'textarea',
			$page,
			'wacho_chat_look',
			array(
				'rows'        => 2,
				'description' => __( 'Optional short text shown in a bubble next to the button, e.g. "Need help? Chat with us!". Leave empty for no bubble.', 'wa-chat-order' ),
			)
		);
		$this->field(
			'greeting_delay',
			__( 'Greeting delay', 'wa-chat-order' ),
			'number',
			$page,
			'wacho_chat_look',
			array(
				'min'    => 0,
				'max'    => 60,
				'suffix' => __( 'seconds', 'wa-chat-order' ),
			)
		);

		add_settings_section( 'wacho_chat_display', __( 'Where to show it', 'wa-chat-order' ), '__return_false', $page );
		$this->field( 'show_desktop', __( 'Desktop', 'wa-chat-order' ), 'checkbox', $page, 'wacho_chat_display', array( 'label' => __( 'Show on screens wider than 768px', 'wa-chat-order' ) ) );
		$this->field( 'show_mobile', __( 'Mobile', 'wa-chat-order' ), 'checkbox', $page, 'wacho_chat_display', array( 'label' => __( 'Show on screens up to 768px wide', 'wa-chat-order' ) ) );
		$this->field(
			'display_mode',
			__( 'Pages', 'wa-chat-order' ),
			'select',
			$page,
			'wacho_chat_display',
			array(
				'options' => array(
					'all'      => __( 'Everywhere', 'wa-chat-order' ),
					'selected' => __( 'Only on the content selected below', 'wa-chat-order' ),
				),
			)
		);
		$this->field( 'post_types', __( 'Content types', 'wa-chat-order' ), 'post_types', $page, 'wacho_chat_display', array( 'description' => __( 'Single entries and archives of these types.', 'wa-chat-order' ) ) );
		$this->field( 'page_ids', __( 'Specific pages', 'wa-chat-order' ), 'pages', $page, 'wacho_chat_display' );
		$this->field( 'include_front_page', __( 'Front page', 'wa-chat-order' ), 'checkbox', $page, 'wacho_chat_display', array( 'label' => __( 'Also show on the front page', 'wa-chat-order' ) ) );
	}

	/**
	 * Fields for the "Agents" tab.
	 *
	 * @return void
	 */
	private function register_agent_fields() {
		$page = self::SLUG . '-agents';

		add_settings_section(
			'wacho_agents',
			__( 'Agents', 'wa-chat-order' ),
			static function () {
				echo '<p>' . esc_html__( 'With one agent the button opens their chat directly. With two or more, visitors pick who to talk to from a small popup.', 'wa-chat-order' ) . '</p>';
			},
			$page
		);
		$this->field( 'agents', __( 'Team', 'wa-chat-order' ), 'agents', $page, 'wacho_agents' );
		$this->field( 'popup_title', __( 'Popup title', 'wa-chat-order' ), 'text', $page, 'wacho_agents' );
		$this->field( 'popup_intro', __( 'Popup intro', 'wa-chat-order' ), 'textarea', $page, 'wacho_agents', array( 'rows' => 2 ) );
	}

	/**
	 * Fields for the "Business hours" tab.
	 *
	 * @return void
	 */
	private function register_hours_fields() {
		$page = self::SLUG . '-hours';

		add_settings_section( 'wacho_hours', __( 'Business hours', 'wa-chat-order' ), array( $this, 'render_hours_intro' ), $page );
		$this->field( 'hours_enabled', __( 'Enable', 'wa-chat-order' ), 'checkbox', $page, 'wacho_hours', array( 'label' => __( 'Use business hours for the floating button', 'wa-chat-order' ) ) );
		$this->field( 'hours', __( 'Weekly schedule', 'wa-chat-order' ), 'hours', $page, 'wacho_hours' );
		$this->field(
			'offline_behavior',
			__( 'Outside hours', 'wa-chat-order' ),
			'select',
			$page,
			'wacho_hours',
			array(
				'options' => array(
					'message' => __( 'Keep the button and show the offline message', 'wa-chat-order' ),
					'hide'    => __( 'Hide the button', 'wa-chat-order' ),
				),
			)
		);
		$this->field( 'offline_message', __( 'Offline message', 'wa-chat-order' ), 'textarea', $page, 'wacho_hours', array( 'rows' => 2 ) );
	}

	/**
	 * Fields for the "WooCommerce" tab.
	 *
	 * @return void
	 */
	private function register_woocommerce_fields() {
		$page = self::SLUG . '-woocommerce';

		add_settings_section( 'wacho_wc_general', __( 'Orders on WhatsApp', 'wa-chat-order' ), '__return_false', $page );
		$this->field( 'order_phone', __( 'Order number', 'wa-chat-order' ), 'phone', $page, 'wacho_wc_general', array( 'description' => __( 'Number that receives orders. Leave empty to use the main WhatsApp number (or the first agent).', 'wa-chat-order' ) ) );

		add_settings_section( 'wacho_wc_product', __( 'Product page', 'wa-chat-order' ), '__return_false', $page );
		$this->field( 'product_enabled', __( 'Enable', 'wa-chat-order' ), 'checkbox', $page, 'wacho_wc_product', array( 'label' => __( 'Show an "Order on WhatsApp" button on product pages', 'wa-chat-order' ) ) );
		$this->field( 'product_label', __( 'Button text', 'wa-chat-order' ), 'text', $page, 'wacho_wc_product' );
		$this->field(
			'product_position',
			__( 'Placement', 'wa-chat-order' ),
			'select',
			$page,
			'wacho_wc_product',
			array(
				'options'     => array(
					'after_button'  => __( 'Next to the Add to cart button', 'wa-chat-order' ),
					'after_summary' => __( 'Below the add to cart form', 'wa-chat-order' ),
				),
				'description' => __( '"Below the add to cart form" also shows the button for out-of-stock products.', 'wa-chat-order' ),
			)
		);
		$this->field(
			'product_template',
			__( 'Message', 'wa-chat-order' ),
			'textarea',
			$page,
			'wacho_wc_product',
			array(
				'rows'         => 8,
				'placeholders' => array( 'product', 'variation', 'quantity', 'price', 'url', 'site' ),
				'description'  => __( 'Lines whose placeholders are all empty (e.g. "Option: {variation}" on a simple product) are left out. Use *text* for bold in WhatsApp.', 'wa-chat-order' ),
			)
		);
		$this->field( 'hide_add_to_cart', __( 'Add to cart', 'wa-chat-order' ), 'checkbox', $page, 'wacho_wc_product', array( 'label' => __( 'Hide the regular Add to cart button on product pages', 'wa-chat-order' ) ) );

		add_settings_section( 'wacho_wc_cart', __( 'Cart page', 'wa-chat-order' ), '__return_false', $page );
		$this->field( 'cart_enabled', __( 'Enable', 'wa-chat-order' ), 'checkbox', $page, 'wacho_wc_cart', array( 'label' => __( 'Show a "Send order on WhatsApp" button on the cart page', 'wa-chat-order' ) ) );
		$this->field( 'cart_label', __( 'Button text', 'wa-chat-order' ), 'text', $page, 'wacho_wc_cart' );
		$this->field(
			'cart_template',
			__( 'Message', 'wa-chat-order' ),
			'textarea',
			$page,
			'wacho_wc_cart',
			array(
				'rows'         => 8,
				'placeholders' => array( 'cart_items', 'cart_total', 'site', 'url' ),
			)
		);
	}

	/**
	 * Shorthand for add_settings_field().
	 *
	 * @param string               $key     Setting key.
	 * @param string               $title   Field title.
	 * @param string               $type    Field type.
	 * @param string               $page    Settings page.
	 * @param string               $section Section ID.
	 * @param array<string, mixed> $args    Extra arguments.
	 * @return void
	 */
	private function field( $key, $title, $type, $page, $section, array $args = array() ) {
		$args['key']  = $key;
		$args['type'] = $type;

		if ( in_array( $type, array( 'text', 'phone', 'textarea', 'select', 'number', 'color', 'pages' ), true ) ) {
			$args['label_for'] = self::field_id( $key );
		}

		add_settings_field( 'wacho_' . $key, $title, array( $this, 'render_field' ), $page, $section, $args );
	}

	/**
	 * HTML id for a setting's input.
	 *
	 * @param string $key Setting key.
	 * @return string
	 */
	private static function field_id( $key ) {
		return 'wacho-' . str_replace( '_', '-', $key );
	}

	/**
	 * Current settings (cached for the request).
	 *
	 * @return array<string, mixed>
	 */
	private function settings() {
		if ( null === $this->settings ) {
			$this->settings = Settings::all();
		}

		return $this->settings;
	}

	/**
	 * Renders one field.
	 *
	 * @param array<string, mixed> $args Field arguments.
	 * @return void
	 */
	public function render_field( $args ) {
		$key      = $args['key'];
		$settings = $this->settings();
		$value    = isset( $settings[ $key ] ) ? $settings[ $key ] : '';
		$id       = self::field_id( $key );
		$name     = Settings::OPTION . '[' . $key . ']';
		$desc_id  = $id . '-description';
		$has_desc = ! empty( $args['description'] ) || ! empty( $args['placeholders'] );
		$describe = $has_desc ? ' aria-describedby="' . esc_attr( $desc_id ) . '"' : '';

		switch ( $args['type'] ) {
			case 'checkbox':
				printf(
					'<label for="%1$s"><input type="checkbox" id="%1$s" name="%2$s" value="1" %3$s%4$s /> %5$s</label>',
					esc_attr( $id ),
					esc_attr( $name ),
					checked( (bool) $value, true, false ),
					$describe, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built with esc_attr() above.
					esc_html( isset( $args['label'] ) ? $args['label'] : '' )
				);
				break;

			case 'text':
				printf(
					'<input type="text" class="regular-text" id="%1$s" name="%2$s" value="%3$s"%4$s />',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( (string) $value ),
					$describe // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built with esc_attr() above.
				);
				break;

			case 'phone':
				printf(
					'<input type="tel" class="regular-text code" id="%1$s" name="%2$s" value="%3$s" placeholder="+92 300 1234567" autocomplete="off"%4$s />',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( '' === $value ? '' : '+' . $value ),
					$describe // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built with esc_attr() above.
				);
				$test_url = LinkBuilder::build( (string) $value );
				if ( '' !== $test_url ) {
					printf(
						' <a href="%1$s" target="_blank" rel="noopener noreferrer">%2$s<span class="screen-reader-text"> %3$s</span></a>',
						esc_url( $test_url ),
						esc_html__( 'Test link', 'wa-chat-order' ),
						esc_html__( '(opens in a new tab)', 'wa-chat-order' )
					);
				}
				break;

			case 'textarea':
				printf(
					'<textarea class="large-text" rows="%1$d" id="%2$s" name="%3$s"%4$s>%5$s</textarea>',
					isset( $args['rows'] ) ? absint( $args['rows'] ) : 4,
					esc_attr( $id ),
					esc_attr( $name ),
					$describe, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built with esc_attr() above.
					esc_textarea( (string) $value )
				);
				break;

			case 'select':
				printf( '<select id="%1$s" name="%2$s"%3$s>', esc_attr( $id ), esc_attr( $name ), $describe ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built with esc_attr() above.
				foreach ( $args['options'] as $option => $label ) {
					printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $option ), selected( $value, $option, false ), esc_html( $label ) );
				}
				echo '</select>';
				break;

			case 'number':
				printf(
					'<input type="number" class="small-text" id="%1$s" name="%2$s" value="%3$d" min="%4$d" max="%5$d" step="1"%6$s /> %7$s',
					esc_attr( $id ),
					esc_attr( $name ),
					absint( $value ),
					absint( $args['min'] ),
					absint( $args['max'] ),
					$describe, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built with esc_attr() above.
					esc_html( isset( $args['suffix'] ) ? $args['suffix'] : '' )
				);
				break;

			case 'color':
				printf(
					'<input type="color" id="%1$s" name="%2$s" value="%3$s"%4$s />',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( (string) $value ),
					$describe // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built with esc_attr() above.
				);
				break;

			case 'post_types':
				$this->render_post_types( $name, (array) $value );
				break;

			case 'pages':
				$this->render_pages( $id, $name, (array) $value );
				break;

			case 'agents':
				$this->render_agents( (array) $value );
				break;

			case 'hours':
				$this->render_hours( (array) $value );
				break;
		}

		if ( $has_desc ) {
			echo '<p class="description" id="' . esc_attr( $desc_id ) . '">';
			if ( ! empty( $args['description'] ) ) {
				echo esc_html( $args['description'] ) . ' ';
			}
			if ( ! empty( $args['placeholders'] ) ) {
				echo esc_html__( 'Placeholders:', 'wa-chat-order' );
				foreach ( $args['placeholders'] as $placeholder ) {
					echo ' <code>{' . esc_html( $placeholder ) . '}</code>';
				}
			}
			echo '</p>';
		}
	}

	/**
	 * Checkbox list of public post types.
	 *
	 * @param string   $name     Field name.
	 * @param string[] $selected Selected post types.
	 * @return void
	 */
	private function render_post_types( $name, array $selected ) {
		$types = get_post_types( array( 'public' => true ), 'objects' );
		unset( $types['attachment'] );

		echo '<fieldset><legend class="screen-reader-text">' . esc_html__( 'Content types', 'wa-chat-order' ) . '</legend>';
		foreach ( $types as $type ) {
			printf(
				'<label class="wacho-inline-check"><input type="checkbox" name="%1$s[]" value="%2$s" %3$s /> %4$s</label>',
				esc_attr( $name ),
				esc_attr( $type->name ),
				checked( in_array( $type->name, $selected, true ), true, false ),
				esc_html( $type->labels->name )
			);
		}
		echo '</fieldset>';
	}

	/**
	 * Multi-select of published pages.
	 *
	 * @param string $id       Field ID.
	 * @param string $name     Field name.
	 * @param int[]  $selected Selected page IDs.
	 * @return void
	 */
	private function render_pages( $id, $name, array $selected ) {
		$selected = array_map( 'intval', $selected );
		$pages    = get_pages(
			array(
				'sort_column' => 'post_title',
				'number'      => 500,
			)
		);

		printf( '<select multiple size="8" class="wacho-pages" id="%1$s" name="%2$s[]">', esc_attr( $id ), esc_attr( $name ) );
		foreach ( $pages as $page ) {
			printf(
				'<option value="%1$d" %2$s>%3$s</option>',
				absint( $page->ID ),
				selected( in_array( (int) $page->ID, $selected, true ), true, false ),
				esc_html( '' === $page->post_title ? '#' . $page->ID : $page->post_title )
			);
		}
		echo '</select>';
		echo '<p class="description">' . esc_html__( 'Hold Ctrl (Cmd on Mac) to select several pages.', 'wa-chat-order' ) . '</p>';
	}

	/**
	 * Agents repeater. Works without JavaScript thanks to one spare empty row.
	 *
	 * @param array<int, array<string, string>> $agents Saved agents.
	 * @return void
	 */
	private function render_agents( array $agents ) {
		$agents   = array_values( $agents );
		$agents[] = array(
			'name'  => '',
			'role'  => '',
			'phone' => '',
		);

		printf(
			'<table class="widefat striped wacho-agents" id="wacho-agents" data-max="%1$d" data-next-index="%2$d">',
			absint( Settings::MAX_AGENTS ),
			count( $agents )
		);
		echo '<thead><tr>';
		echo '<th scope="col">' . esc_html__( 'Name', 'wa-chat-order' ) . '</th>';
		echo '<th scope="col">' . esc_html__( 'Role', 'wa-chat-order' ) . '</th>';
		echo '<th scope="col">' . esc_html__( 'WhatsApp number', 'wa-chat-order' ) . '</th>';
		echo '<th scope="col"><span class="screen-reader-text">' . esc_html__( 'Actions', 'wa-chat-order' ) . '</span></th>';
		echo '</tr></thead><tbody>';

		foreach ( $agents as $index => $agent ) {
			$this->render_agent_row( (string) $index, $agent );
		}

		echo '</tbody></table>';

		echo '<template id="wacho-agent-template">';
		$this->render_agent_row(
			'__INDEX__',
			array(
				'name'  => '',
				'role'  => '',
				'phone' => '',
			)
		);
		echo '</template>';

		printf(
			'<p><button type="button" class="button" id="wacho-add-agent" hidden>%s</button></p>',
			esc_html__( 'Add agent', 'wa-chat-order' )
		);
		echo '<p class="description">' . esc_html(
			sprintf(
				/* translators: %d: maximum number of agents. */
				__( 'Rows without a valid number are not saved. Up to %d agents.', 'wa-chat-order' ),
				Settings::MAX_AGENTS
			)
		) . '</p>';
	}

	/**
	 * One agent row.
	 *
	 * @param string                $index Row index.
	 * @param array<string, string> $agent Agent data.
	 * @return void
	 */
	private function render_agent_row( $index, array $agent ) {
		$base = Settings::OPTION . '[agents][' . $index . ']';

		echo '<tr class="wacho-agent-row">';
		printf(
			'<td><input type="text" class="widefat" name="%1$s[name]" value="%2$s" aria-label="%3$s" placeholder="%4$s" /></td>',
			esc_attr( $base ),
			esc_attr( isset( $agent['name'] ) ? $agent['name'] : '' ),
			esc_attr__( 'Agent name', 'wa-chat-order' ),
			esc_attr__( 'e.g. Ayesha', 'wa-chat-order' )
		);
		printf(
			'<td><input type="text" class="widefat" name="%1$s[role]" value="%2$s" aria-label="%3$s" placeholder="%4$s" /></td>',
			esc_attr( $base ),
			esc_attr( isset( $agent['role'] ) ? $agent['role'] : '' ),
			esc_attr__( 'Agent role', 'wa-chat-order' ),
			esc_attr__( 'e.g. Sales', 'wa-chat-order' )
		);
		printf(
			'<td><input type="tel" class="widefat code" name="%1$s[phone]" value="%2$s" aria-label="%3$s" placeholder="+92 300 1234567" autocomplete="off" /></td>',
			esc_attr( $base ),
			esc_attr( empty( $agent['phone'] ) ? '' : '+' . $agent['phone'] ),
			esc_attr__( 'Agent WhatsApp number', 'wa-chat-order' )
		);
		printf(
			'<td><button type="button" class="button-link button-link-delete wacho-remove-agent">%s</button></td>',
			esc_html__( 'Remove', 'wa-chat-order' )
		);
		echo '</tr>';
	}

	/**
	 * Explains which timezone is used and whether the chat is open right now.
	 *
	 * @return void
	 */
	public function render_hours_intro() {
		$settings = $this->settings();
		$hours    = new BusinessHours( (array) $settings['hours'], wp_timezone() );
		$is_open  = $hours->is_open( new \DateTimeImmutable( 'now', wp_timezone() ) );

		echo '<p>';
		printf(
			wp_kses(
				/* translators: 1: timezone name, 2: URL of Settings > General. */
				__( 'Times use the site timezone (<strong>%1$s</strong>), which you can change under <a href="%2$s">Settings &rsaquo; General</a>. If a closing time is earlier than the opening time, the shift runs past midnight. Use the same opening and closing time to stay open all day.', 'wa-chat-order' ),
				array(
					'strong' => array(),
					'a'      => array( 'href' => array() ),
				)
			),
			esc_html( wp_timezone_string() ),
			esc_url( admin_url( 'options-general.php' ) )
		);
		echo '</p><p>';
		echo esc_html(
			sprintf(
				/* translators: %s: current date and time. */
				__( 'Site time now: %s.', 'wa-chat-order' ),
				wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) )
			)
		);
		echo ' <strong>';
		echo $is_open
			? esc_html__( 'The saved schedule is open right now.', 'wa-chat-order' )
			: esc_html__( 'The saved schedule is closed right now.', 'wa-chat-order' );
		echo '</strong></p>';
	}

	/**
	 * Weekly schedule table.
	 *
	 * @param array<string, array<string, mixed>> $hours Saved schedule.
	 * @return void
	 */
	private function render_hours( array $hours ) {
		$labels = array(
			'mon' => __( 'Monday', 'wa-chat-order' ),
			'tue' => __( 'Tuesday', 'wa-chat-order' ),
			'wed' => __( 'Wednesday', 'wa-chat-order' ),
			'thu' => __( 'Thursday', 'wa-chat-order' ),
			'fri' => __( 'Friday', 'wa-chat-order' ),
			'sat' => __( 'Saturday', 'wa-chat-order' ),
			'sun' => __( 'Sunday', 'wa-chat-order' ),
		);

		// Start the table on the site's configured first day of the week (0 = Sunday).
		$start = (int) get_option( 'start_of_week', 1 );
		$start = 0 === $start ? 6 : $start - 1;
		$days  = array_merge( array_slice( BusinessHours::DAYS, $start ), array_slice( BusinessHours::DAYS, 0, $start ) );

		echo '<table class="widefat striped wacho-hours"><thead><tr>';
		echo '<th scope="col">' . esc_html__( 'Day', 'wa-chat-order' ) . '</th>';
		echo '<th scope="col">' . esc_html__( 'Open', 'wa-chat-order' ) . '</th>';
		echo '<th scope="col">' . esc_html__( 'Opens at', 'wa-chat-order' ) . '</th>';
		echo '<th scope="col">' . esc_html__( 'Closes at', 'wa-chat-order' ) . '</th>';
		echo '</tr></thead><tbody>';

		foreach ( $days as $day ) {
			$entry = isset( $hours[ $day ] ) ? $hours[ $day ] : array();
			$base  = Settings::OPTION . '[hours][' . $day . ']';

			echo '<tr>';
			echo '<th scope="row">' . esc_html( $labels[ $day ] ) . '</th>';
			printf(
				'<td><input type="checkbox" name="%1$s[enabled]" value="1" %2$s aria-label="%3$s" /></td>',
				esc_attr( $base ),
				checked( ! empty( $entry['enabled'] ), true, false ),
				/* translators: %s: day of the week. */
				esc_attr( sprintf( __( 'Open on %s', 'wa-chat-order' ), $labels[ $day ] ) )
			);
			printf(
				'<td><input type="time" name="%1$s[open]" value="%2$s" aria-label="%3$s" /></td>',
				esc_attr( $base ),
				esc_attr( isset( $entry['open'] ) ? $entry['open'] : '' ),
				/* translators: %s: day of the week. */
				esc_attr( sprintf( __( 'Opening time on %s', 'wa-chat-order' ), $labels[ $day ] ) )
			);
			printf(
				'<td><input type="time" name="%1$s[close]" value="%2$s" aria-label="%3$s" /></td>',
				esc_attr( $base ),
				esc_attr( isset( $entry['close'] ) ? $entry['close'] : '' ),
				/* translators: %s: day of the week. */
				esc_attr( sprintf( __( 'Closing time on %s', 'wa-chat-order' ), $labels[ $day ] ) )
			);
			echo '</tr>';
		}

		echo '</tbody></table>';
	}

	/**
	 * Renders the page.
	 *
	 * @return void
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$tab = $this->current_tab();

		echo '<div class="wrap wacho-settings">';
		echo '<h1>' . esc_html( get_admin_page_title() ) . '</h1>';

		echo '<nav class="nav-tab-wrapper" aria-label="' . esc_attr__( 'Settings sections', 'wa-chat-order' ) . '">';
		foreach ( $this->tabs() as $key => $label ) {
			printf(
				'<a href="%1$s" class="nav-tab%2$s"%3$s>%4$s</a>',
				esc_url( self::url( $key ) ),
				$key === $tab ? ' nav-tab-active' : '',
				$key === $tab ? ' aria-current="page"' : '',
				esc_html( $label )
			);
		}
		echo '</nav>';

		echo '<form method="post" action="options.php">';
		settings_fields( Settings::GROUP );
		printf( '<input type="hidden" name="%s[_tab]" value="%s" />', esc_attr( Settings::OPTION ), esc_attr( $tab ) );
		do_settings_sections( self::SLUG . '-' . $tab );
		submit_button();
		echo '</form>';

		echo '<p class="wacho-credit">';
		printf(
			/* translators: %s: author name linked to the author's website. */
			esc_html__( 'Developed by %s', 'wa-chat-order' ),
			'<a href="https://www.asimsaleem.dev" target="_blank" rel="noopener">Asim Saleem</a>'
		);
		echo '</p>';

		echo '</div>';
	}
}
