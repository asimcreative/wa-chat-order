# WA Chat & Order: WhatsApp chat button and Order on WhatsApp for WordPress and WooCommerce

**WA Chat & Order** is a free, open-source WordPress plugin for shops and businesses that adds a floating WhatsApp chat button to any site, plus **"Order on WhatsApp"** buttons for WooCommerce products and the cart. It is built by [Muhammad Asim Saleem](https://www.asimsaleem.dev) for stores where customers would rather send a message than fill in a checkout form, which is a lot of stores in Pakistan and beyond.

```bash
cd wp-content/plugins && git clone https://github.com/asimcreative/wa-chat-order.git
```

[![CI](https://github.com/asimcreative/wa-chat-order/actions/workflows/ci.yml/badge.svg)](https://github.com/asimcreative/wa-chat-order/actions/workflows/ci.yml) [![License: GPL v2 or later](https://img.shields.io/badge/license-GPL--2.0--or--later-blue.svg)](LICENSE) [![PHP 7.4+](https://img.shields.io/badge/PHP-7.4%2B-777bb4.svg)](https://www.php.net/) [![WordPress 6.4+](https://img.shields.io/badge/WordPress-6.4%2B-21759b.svg)](https://wordpress.org/) [![WooCommerce 8.0+](https://img.shields.io/badge/WooCommerce-8.0%2B-96588a.svg)](https://woocommerce.com/) [![HPOS compatible](https://img.shields.io/badge/HPOS-compatible-success.svg)](#woocommerce)

![Product page on a local test store (WordPress 7.2, WooCommerce 11.3) with the "Order on WhatsApp" button next to Add to cart and the floating "Chat with us on WhatsApp" button with its greeting bubble](docs/screenshot-product-page.png)

> Not affiliated with, endorsed or sponsored by WhatsApp or Meta. See [Trademark](#trademark).

- No external requests, no tracking, no cookies, no jQuery on the front end (it only listens to WooCommerce's own jQuery variation events when WooCommerce has loaded jQuery).
- Assets load only on pages that show a button.
- Works without JavaScript: every button is a real link to `https://wa.me/...`; the scripts only add the extras.

---

## Features

**Floating chat button**

- Left or right corner, adjustable side and bottom offsets, button and icon colours.
- Optional visible label, and an optional greeting bubble that appears after a delay (dismissible for the rest of the visit).
- Show on desktop, mobile or both (pure CSS, so full-page caches are not confused).
- Show everywhere or only on selected content types, their archives, specific pages and/or the front page.
- **Multiple agents** (name, role, number). One agent opens their chat directly; two or more open a small, keyboard-accessible picker.
- **Business hours** per weekday in the site timezone, including shifts past midnight. Outside hours either show an offline message or hide the button. The browser re-checks the hours, so a cached page never shows a stale "online" state.

**WooCommerce**

- "Order on WhatsApp" button on product pages, next to Add to cart or below the form.
- Message template with `{product}`, `{variation}`, `{quantity}`, `{price}`, `{url}`, `{site}`.
- **Variation aware:** listens to WooCommerce's `found_variation` event, so the message carries the chosen options, their price and a link that preselects them. The button asks for a choice before ordering an unselected variable product.
- Optional: hide the regular Add to cart button on product pages.
- "Send order on WhatsApp" button on the cart page (classic cart and Cart block) with `{cart_items}` and `{cart_total}`. On the Cart block the message follows quantity changes without a reload.
- Declares compatibility with High-Performance Order Storage and the Cart/Checkout blocks.

**Anywhere**

- `[wa_chat_button]` shortcode and a **WhatsApp Button** block (server-rendered, no build step).
- Phone normalisation that understands Pakistani formats (`0300-1234567`, `+92 300 1234567`, `0092...`, even the common `+92 0300...` typo) and any international number written with `+` or `00`.
- Messages handle Urdu, emoji, `&`, `#`, `?` and line breaks correctly (`*bold*` works too).

## Screenshots

![Settings, WA Chat & Order, WooCommerce tab: the order number, product page button text and placement, and the prefilled order message with placeholders](docs/screenshot-settings.png)

Screenshots are from a local test store (WordPress 7.2, WooCommerce 11.3) with sample products and a test order.

## Requirements

| | Minimum | Tested up to |
| --- | --- | --- |
| WordPress | 6.4 | 7.2 |
| PHP | 7.4 | 8.3 |
| WooCommerce (optional) | 8.0 | 11.3 |

## Installation

1. Download the latest release zip (or clone this repository) into `wp-content/plugins/wa-chat-order`.
2. Activate **WA Chat & Order** under *Plugins*.
3. Open *Settings > WA Chat & Order*, enter your WhatsApp number and save.

```bash
cd wp-content/plugins
git clone https://github.com/asimcreative/wa-chat-order.git
```

The plugin has no runtime Composer dependencies; `composer install` is only needed for development.

## Settings reference

All settings live in one option, `wa_chat_order_settings`. Each tab only saves its own fields.

### Chat button

| Setting | Default | Notes |
| --- | --- | --- |
| Enable | On | Shows the floating button. Nothing is shown until a number or an agent exists. |
| WhatsApp number | — | Used when there are no agents. Normalised on save (see [Phone numbers](#phone-numbers)). |
| Prefilled message | `Hello! I have a question about {title}: {url}` | Placeholders: `{site}`, `{title}`, `{url}`, `{agent}`. |
| Link format | `wa.me` | `https://wa.me/<number>?text=...` or `https://api.whatsapp.com/send?phone=...&text=...`. |
| New tab | On | Opens WhatsApp links in a new tab. |
| Button text | `Chat with us on WhatsApp` | Screen-reader text and tooltip. |
| Visible text | Off | Shows the button text next to the icon. |
| Position | Bottom right | Bottom right or bottom left. |
| Side / bottom offset | 20 px / 20 px | 0-200 px. Safe-area insets on notched phones are added automatically. |
| Button / icon colour | `#25d366` / `#ffffff` | Also used by the order and inline buttons. |
| Greeting bubble | — | Optional text in a bubble next to the button. |
| Greeting delay | 3 s | 0-60 seconds. |
| Desktop / Mobile | On / On | Breakpoint: 768 px. |
| Pages | Everywhere | Or *only the content selected*: content types (single + archives + their taxonomy archives), specific pages, front page. |

### Agents

| Setting | Default | Notes |
| --- | --- | --- |
| Team | — | Up to 20 agents with name, role and number. Rows without a valid number are not saved. |
| Popup title | `Start a conversation` | Heading of the picker. |
| Popup intro | `Choose who you would like to chat with.` | Shown while online. |

### Business hours

| Setting | Default | Notes |
| --- | --- | --- |
| Enable | Off | Uses the timezone from *Settings > General*. |
| Weekly schedule | Mon-Fri 09:00-18:00 | Closing before opening = shift past midnight (e.g. 20:00-02:00). Same opening and closing time = open all day. |
| Outside hours | Show offline message | Or hide the button. |
| Offline message | `We are offline right now...` | Shown in the bubble and the picker while closed. |

### WooCommerce

| Setting | Default | Notes |
| --- | --- | --- |
| Order number | — | Receives orders. Falls back to the main number, then the first agent. |
| Product page: Enable | On | External/affiliate products are skipped. |
| Product page: Button text | `Order on WhatsApp` | |
| Product page: Placement | Next to Add to cart | Or below the add to cart form (also shown for out-of-stock products on classic themes). |
| Product page: Message | see below | Placeholders: `{product}`, `{variation}`, `{quantity}`, `{price}`, `{url}`, `{site}`. |
| Hide Add to cart | Off | Hides the regular button on product pages with CSS (a display preference, not a purchase restriction). |
| Cart page: Enable | Off | Classic cart: below *Proceed to checkout*. Cart block: after the block. |
| Cart page: Button text | `Send order on WhatsApp` | |
| Cart page: Message | see below | Placeholders: `{cart_items}`, `{cart_total}`, `{site}`, `{url}`. |

Default product message:

```text
Hello! I would like to order:

*{product}*
Option: {variation}
Quantity: {quantity}
Price: {price}

{url}
```

A line whose placeholders are all empty is left out, so `Option: {variation}` simply disappears for simple products. Prices are sent as plain text (`Rs 2,500`); a struck-through regular price next to a sale price is dropped.

## Shortcode

```text
[wa_chat_button]
[wa_chat_button label="Ask about bulk orders" message="Hi {site}, I need a quote for {title}"]
[wa_chat_button number="+971 50 123 4567" align="center"]
[wa_chat_button agent="Ayesha"]   (or agent="2" for the second agent)
```

| Attribute | Default | Notes |
| --- | --- | --- |
| `number` | main number | Any format the normaliser accepts. Takes precedence over `agent`. |
| `agent` | — | Agent name (case-insensitive) or 1-based position. |
| `message` | *Prefilled message* setting | Placeholders: `{site}`, `{title}`, `{url}`. |
| `label` | `Chat on WhatsApp` | Button text. |
| `align` | — | `left`, `center` or `right`. |
| `class` | — | Extra CSS classes for the wrapper. |

If no valid number can be found, visitors see nothing and logged-in editors see a short hint.

## Block

Search for **WhatsApp Button** in the block inserter. The sidebar has the same options as the shortcode (text, number, agent, message) plus left/centre/right alignment, and the editor shows a live server-rendered preview. The block is registered from `blocks/button/block.json` and needs no build step.

## Phone numbers

Spaces (including non-breaking spaces), `-`, `(`, `)` and `.` are removed first. Then:

| Input | Result |
| --- | --- |
| `0300-1234567`, `+92 300 1234567`, `0092 300 1234567`, `923001234567` | `923001234567` |
| `+92 0300 1234567` (extra trunk zero) | `923001234567` |
| `+44 (0)20 7946 0958` (trunk zero in brackets) | `442079460958` |
| `+44 20 7946 0958`, `0044 20 7946 0958` | `442079460958` |
| `14155550123` (11-15 bare digits) | `14155550123` |
| `021 3456 7890`, `3001234567`, `4155550123` | rejected: add the country code |

Pakistani mobiles follow `^(?:\+92|0092|92|0)(3\d{9})$`. Anything else needs a `+` or `00` prefix (or 11+ bare digits) and must end up with 8-15 digits.

## Hooks for developers

### Filters

| Filter | Arguments | Use it to |
| --- | --- | --- |
| `wa_chat_order_settings` | `array $settings` | Override any setting in code. |
| `wa_chat_order_show_floating_button` | `bool $show, array $settings` | Show or hide the floating button on the current request. |
| `wa_chat_order_agents` | `array $agents` | Change the agent list (each agent: `name`, `role`, digits-only `phone`). |
| `wa_chat_order_show_product_button` | `bool $show, WC_Product $product` | Skip the order button for certain products. |
| `wa_chat_order_product_message_vars` | `array $vars, WC_Product $product` | Add or change product placeholders (values may be HTML; they become plain text). |
| `wa_chat_order_cart_message_vars` | `array $vars, WC_Cart $cart` | Add or change cart placeholders. |
| `wa_chat_order_cart_item_template` | `string $template` | Format of each `{cart_items}` line. Default `{quantity} x {name} - {line_total}`. |
| `wa_chat_order_message` | `string $message, string $context, array $vars` | Change the final plain-text message. `$context`: `chat`, `agent`, `inline`, `product`, `cart`. |
| `wa_chat_order_whatsapp_url` | `string $url, string $phone, string $message, string $context` | Change the final link. |

Examples:

```php
// Always add the SKU to product messages: put {sku} in the template.
add_filter( 'wa_chat_order_product_message_vars', function ( $vars, $product ) {
	$vars['sku'] = $product->get_sku();
	return $vars;
}, 10, 2 );

// No floating button on checkout.
add_filter( 'wa_chat_order_show_floating_button', function ( $show ) {
	return $show && ! ( function_exists( 'is_checkout' ) && is_checkout() );
} );
```

On product pages and the Cart block the browser rebuilds the message when the shopper picks a variation or changes the cart, using the template and the placeholder values the server provided. Custom placeholders added through the `*_message_vars` filters are kept; changes made in `wa_chat_order_message` or `wa_chat_order_whatsapp_url` apply to the server-rendered link only.

## FAQ

### Is WA Chat & Order free?

Yes. It is free and open source under the GPL v2 or later, with no paid add-ons.

### Does it need WooCommerce?

No. The chat button, agents, business hours, shortcode and block work on any WordPress site. The WooCommerce tab appears when WooCommerce is active.

### Does it work with page caching?

Yes. Device visibility is CSS-only and business hours are re-checked in the browser using the site timezone, so a page cached at 17:59 does not keep saying "online" at 21:00.

### Does it create orders in WooCommerce?

No. It sends the order details to your WhatsApp; you confirm the order with the customer there. Nothing is stored.

### Which phone number formats are accepted?

Pakistani mobiles in any common format (03001234567, 0300-1234567, +92 300 1234567, 0092 300 1234567, 923001234567, even +92 0300 1234567). Other countries need the + or 00 prefix, for example +44 20 7946 0958.

### How do I add a WhatsApp button inside a page?

Use the WhatsApp Button block or the `[wa_chat_button]` shortcode, for example `[wa_chat_button label="Ask us" align="center"]`. Attributes: number, agent (name or position), message, label, align and class.

### Why is the Order button greyed out on a variable product?

The shopper has not chosen all options yet. Clicking it explains what is missing and moves focus to the first option to choose.

### Can I use my own icon or styling?

Colours are settings. Everything else can be styled with CSS: the floating button is `#wacho-chat .wacho-button`, order buttons are `.wacho-order-button` and inline buttons are `.wacho-inline-button`, and the CSS custom properties `--wacho-bg` and `--wacho-fg` carry the colours.

### Will it slow my site down?

The floating button adds one stylesheet and one deferred script (about 4 KB together when gzipped, unminified source), only on pages that show it. Product and cart pages with an order button add another small pair (about 5 KB gzipped).

### Is it accessible?

The buttons are real links with text. The agent picker is a labelled dialog that opens with Enter or Space, moves focus to the first agent, closes with Escape and returns focus, and animations are disabled for `prefers-reduced-motion`.

### Can developers change the messages?

Yes. Filters include `wa_chat_order_product_message_vars`, `wa_chat_order_cart_message_vars`, `wa_chat_order_cart_item_template`, `wa_chat_order_message`, `wa_chat_order_whatsapp_url`, `wa_chat_order_agents`, `wa_chat_order_show_floating_button`, `wa_chat_order_show_product_button` and `wa_chat_order_settings`.

## Privacy

WA Chat & Order does not make external HTTP requests, does not load remote fonts or scripts, does not track clicks and sets no cookies. The only browser storage used is a `sessionStorage` flag that remembers a dismissed greeting bubble for the current visit. Data leaves the site only when a visitor clicks a button and their own device opens WhatsApp with the prefilled message. Uninstalling the plugin deletes its single option.

## Trademark

WhatsApp is a trademark of its owner, WhatsApp LLC / Meta Platforms, Inc. This plugin is independent and is not affiliated with, endorsed or sponsored by them. The chat-bubble icon used by the plugin is a generic icon drawn for it and is not the WhatsApp logo.

## Development

```bash
composer install
composer test     # PHPUnit: phone normaliser, templates, link builder, business hours
composer lint     # php -l on every file
composer phpcs    # WordPress Coding Standards + PHP 7.4 compatibility
```

Project layout:

```text
wa-chat-order.php          Plugin header and bootstrap
uninstall.php              Removes the option
src/Support/               WordPress-free classes covered by unit tests
src/Settings.php           Defaults and sanitisation
src/Admin/                 Settings page
src/Frontend/              Floating button, inline button, assets
src/WooCommerce/           Product and cart buttons
blocks/button/             Block (block.json, render.php, editor script)
assets/                    CSS and vanilla JavaScript
languages/                 Translation template
tests/                     PHPUnit tests
```

## Changelog

See [CHANGELOG.md](CHANGELOG.md).

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).

Built by [Muhammad Asim Saleem](https://www.asimsaleem.dev).
