# Changelog

All notable user-facing changes are documented here. For WordPress.org users,
the same changelog lives in `readme.txt` and renders on the plugin's directory
page. This file follows the format described at https://keepachangelog.com.

## [Unreleased]

## [2.18.22]

- Fixed: a menu's own layout choice was ignored; Appearance always won.
- New: "Use site default" layout option on menus (follows Appearance); default for new menus.

## [2.18.21]

- Fixed: cart froze for 30 seconds after adding an item.
- Fixed: modifier choices never reached the cart or order; server now rebuilds them and their prices from the flow.
- Fixed: required options could be skipped with the + button.
- Fixed: checkbox options in the popup couldn't be selected.
- Fixed: Minimal layout add-to-cart on standard WooCommerce.
- Fixed: Modern Tabs script broken by WordPress content filters; layout scripts now load as files.
- Improved: chosen options show on orders, confirmation page and emails.

## [2.18.20]

- First release tracked on GitHub. Imported from the 2.18.x line; full history is in `readme.txt`.
