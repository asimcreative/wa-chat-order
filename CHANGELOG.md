# Changelog

All notable changes to this project are documented here. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project uses [Semantic Versioning](https://semver.org/).

## [1.0.2] - 2026-12-21

### Fixed

- Phone numbers written with an en dash, em dash, non-breaking hyphen or minus sign instead of a plain hyphen (common when copied from a document or web page, e.g. `0300–1234567`) are now accepted in the settings and in the `number` attribute of the shortcode and block, instead of being rejected as invalid.
- International numbers with the trunk zero in brackets, such as `+44 (0)20 7946 0958`, no longer keep that zero. The link went to `4402079460958`, a number that does not exist, without any warning. `+92 (0)21 3456 7890` was rejected and is accepted now.
- Cart block: details that other plugins add to a cart item, such as an engraving or a gift note, are part of the WhatsApp message. They were in the link rendered by the server, but the script left them out when it rebuilt the message from the live cart, so the shop received an incomplete order.

## [1.0.1] - 2026-12-16

### Changed

- README: a one-line "not affiliated with WhatsApp or Meta" note right below the introduction, linking to the Trademark section. readme.txt already carried the same note in its description.

## [1.0.0] - 2026-12-16

### Added

- Floating WhatsApp chat button: left/right position, offsets, colours, optional visible label, greeting bubble with delay, desktop/mobile visibility, display rules for content types, pages and the front page.
- Multiple agents (name, role, number) with an accessible picker popup.
- Business hours per weekday in the site timezone, overnight shifts, offline message or hidden button outside hours, re-checked in the browser for cached pages.
- WooCommerce "Order on WhatsApp" button on product pages with `{product}`, `{variation}`, `{quantity}`, `{price}`, `{url}` and `{site}` placeholders, following the selected variation and quantity.
- Option to hide the regular Add to cart button on product pages.
- "Send order on WhatsApp" button for the classic cart and the Cart block with `{cart_items}` and `{cart_total}`.
- `[wa_chat_button]` shortcode and a server-rendered "WhatsApp Button" block.
- Phone normalisation for Pakistani formats and international numbers with `+` or `00`.
- Developer filters for settings, agents, visibility, placeholder values, messages and URLs.
- HPOS and Cart/Checkout blocks compatibility declarations.
- Uninstall cleanup, translation template, PHPUnit tests and coding standards configuration.

[1.0.2]: https://github.com/asimcreative/wa-chat-order/releases/tag/v1.0.2
[1.0.1]: https://github.com/asimcreative/wa-chat-order/releases/tag/v1.0.1
[1.0.0]: https://github.com/asimcreative/wa-chat-order/releases/tag/v1.0.0
