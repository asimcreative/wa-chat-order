=== WA Chat & Order ===
Contributors: asimcreative
Tags: whatsapp, woocommerce, chat, order, click to chat
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
WC requires at least: 8.0
WC tested up to: 11.3
Stable tag: 1.0.1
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

= Do I need WooCommerce? =

No. The chat button, agents, business hours, shortcode and block work without it.

= Which number formats are accepted? =

Pakistani mobiles in any common format (03001234567, 0300-1234567, +92 300 1234567, 0092 300 1234567, 923001234567, even +92 0300 1234567). Other countries need the + or 00 prefix, e.g. +44 20 7946 0958.

= How do I add a button inside a page? =

Use the "WhatsApp Button" block or the shortcode:

`[wa_chat_button label="Ask us" message="Hi {site}, I have a question about {title}" align="center"]`

Attributes: number, agent (name or position), message, label, align, class.

= Does it work with caching plugins? =

Yes. Mobile/desktop visibility is CSS-only and business hours are re-checked in the browser.

= Does it create WooCommerce orders? =

No. It opens WhatsApp with the order details so you can confirm the order with the customer.

= Can developers change the messages? =

Yes. Filters include wa_chat_order_product_message_vars, wa_chat_order_cart_message_vars, wa_chat_order_cart_item_template, wa_chat_order_message, wa_chat_order_whatsapp_url, wa_chat_order_agents, wa_chat_order_show_floating_button, wa_chat_order_show_product_button and wa_chat_order_settings. See the README on GitHub for details.

== Privacy ==

The plugin makes no external HTTP requests, sets no cookies and collects no data. A sessionStorage flag remembers a dismissed greeting bubble for the current visit. A visitor's message is sent only when they click a button and their own device opens WhatsApp.

== Changelog ==

= 1.0.1 - 2026-12-16 =

* Documentation: the README states near the top that the plugin is not affiliated with WhatsApp or Meta.

= 1.0.0 - 2026-12-16 =

* First release: floating chat button with agents, greeting and business hours; WooCommerce product and cart order buttons; shortcode and block; Pakistani and international phone normalisation.

== Upgrade Notice ==

= 1.0.1 =

Documentation only; no code changes.

= 1.0.0 =

First release.
