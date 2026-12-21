=== WA Chat & Order ===
Contributors: asimcreative
Tags: whatsapp, woocommerce, chat, order, click to chat
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
WC requires at least: 8.0
WC tested up to: 11.3
Stable tag: 1.0.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Floating WhatsApp chat button with agents and business hours, plus "Order on WhatsApp" buttons for WooCommerce products and the cart.

== Description ==

WA Chat & Order lets visitors start a WhatsApp conversation with one tap, and lets WooCommerce shoppers send a ready-made order message instead of going through checkout.

**Floating chat button**

* Left or right corner, offsets, colours, optional visible label.
* Optional greeting bubble after a configurable delay.
* Show on desktop, mobile or both, everywhere or only on selected content types and pages.
* Multiple agents (name, role, number) with an accessible picker popup.
* Business hours in the site timezone, including shifts past midnight, with an offline message or a hidden button outside hours. Re-checked in the browser, so cached pages stay correct.

**WooCommerce**

* "Order on WhatsApp" button on product pages with a message template: {product}, {variation}, {quantity}, {price}, {url}, {site}.
* Follows the selected variation and quantity (listens to WooCommerce's found_variation event).
* Optionally hide the regular Add to cart button.
* "Send order on WhatsApp" on the cart page (classic cart and Cart block) with {cart_items} and {cart_total}.
* Compatible with High-Performance Order Storage (HPOS) and the Cart/Checkout blocks.

**Anywhere**

* [wa_chat_button] shortcode and a server-rendered "WhatsApp Button" block.
* Understands Pakistani number formats (0300-1234567, +92 300 1234567, 0092...) and any international number with + or 00.
* Urdu, emoji and multi-line messages are encoded correctly.

**Privacy friendly**

No external requests, no tracking, no cookies. Front-end scripts are vanilla JavaScript and load only where a button is shown.

WhatsApp is a trademark of its owner. This plugin is not affiliated with or endorsed by WhatsApp or Meta. The icon used is a generic chat bubble, not the WhatsApp logo.

== Installation ==

1. Upload the `wa-chat-order` folder to `/wp-content/plugins/`, or install the zip from Plugins > Add New > Upload.
2. Activate the plugin.
3. Go to Settings > WA Chat & Order, enter your WhatsApp number and save.
4. With WooCommerce active, configure the order buttons on the WooCommerce tab.

== Frequently Asked Questions ==

= Is WA Chat & Order free? =

Yes. It is free and open source under the GPL v2 or later, with no paid add-ons.

= Does it need WooCommerce? =

No. The chat button, agents, business hours, shortcode and block work on any WordPress site. The WooCommerce tab appears when WooCommerce is active.

= Does it work with page caching? =

Yes. Device visibility is CSS-only and business hours are re-checked in the browser using the site timezone, so a page cached at 17:59 does not keep saying "online" at 21:00.

= Does it create orders in WooCommerce? =

No. It sends the order details to your WhatsApp; you confirm the order with the customer there. Nothing is stored.

= Which phone number formats are accepted? =

Pakistani mobiles in any common format (03001234567, 0300-1234567, +92 300 1234567, 0092 300 1234567, 923001234567, even +92 0300 1234567). Other countries need the + or 00 prefix, for example +44 20 7946 0958.

= How do I add a WhatsApp button inside a page? =

Use the WhatsApp Button block or the `[wa_chat_button]` shortcode, for example `[wa_chat_button label="Ask us" align="center"]`. Attributes: number, agent (name or position), message, label, align and class.

= Why is the Order button greyed out on a variable product? =

The shopper has not chosen all options yet. Clicking it explains what is missing and moves focus to the first option to choose.

= Can I use my own icon or styling? =

Colours are settings. Everything else can be styled with CSS: the floating button is `#wacho-chat .wacho-button`, order buttons are `.wacho-order-button` and inline buttons are `.wacho-inline-button`, and the CSS custom properties `--wacho-bg` and `--wacho-fg` carry the colours.

= Will it slow my site down? =

The floating button adds one stylesheet and one deferred script (about 4 KB together when gzipped, unminified source), only on pages that show it. Product and cart pages with an order button add another small pair (about 5 KB gzipped).

= Is it accessible? =

The buttons are real links with text. The agent picker is a labelled dialog that opens with Enter or Space, moves focus to the first agent, closes with Escape and returns focus, and animations are disabled for `prefers-reduced-motion`.

= Can developers change the messages? =

Yes. Filters include `wa_chat_order_product_message_vars`, `wa_chat_order_cart_message_vars`, `wa_chat_order_cart_item_template`, `wa_chat_order_message`, `wa_chat_order_whatsapp_url`, `wa_chat_order_agents`, `wa_chat_order_show_floating_button`, `wa_chat_order_show_product_button` and `wa_chat_order_settings`.

== Privacy ==

The plugin makes no external HTTP requests, sets no cookies and collects no data. A sessionStorage flag remembers a dismissed greeting bubble for the current visit. A visitor's message is sent only when they click a button and their own device opens WhatsApp.

== Changelog ==

= 1.0.2 - 2026-12-21 =

* Fixed: phone numbers written with an en dash or another Unicode dash are accepted instead of being rejected.
* Fixed: the trunk zero in brackets, as in +44 (0)20 7946 0958, is dropped, so the link opens the right number.
* Fixed: item details added by other plugins are included in the message of the WooCommerce Cart block button.

= 1.0.1 - 2026-12-16 =

* Documentation: the README states near the top that the plugin is not affiliated with WhatsApp or Meta.

= 1.0.0 - 2026-12-16 =

* First release: floating chat button with agents, greeting and business hours; WooCommerce product and cart order buttons; shortcode and block; Pakistani and international phone normalisation.

== Upgrade Notice ==

= 1.0.2 =

Fixes for phone numbers with a bracketed zero or Unicode dashes, and for item details in the Cart block message.

= 1.0.1 =

Documentation only; no code changes.

= 1.0.0 =

First release.
