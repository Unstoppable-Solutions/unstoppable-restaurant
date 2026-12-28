=== Unstoppable Restaurant for WooCommerce ===
Contributors: paramedic192
Tags: woocommerce, restaurant, food ordering, online ordering, menu
Requires at least: 5.8
Tested up to: 7.2
Stable tag: 2.19.0
Requires PHP: 7.4
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Turn WooCommerce into a restaurant ordering menu: menu layouts, a slide-in cart, step-by-step product options and store hours.

== Description ==

Unstoppable Restaurant turns your WooCommerce products into a menu customers can order from quickly. It uses your existing WooCommerce products, categories and checkout, so payments, taxes and order emails work exactly as they do now.

Everything described here is in this free plugin. There are no locked features, trials or licence keys.

= Menu layouts =

* **Classic** – a category sidebar with product cards in a grid.
* **Modern Tabs** – category tabs that stay at the top while customers scroll.
* **Minimal** – one category at a time with a compact list, good for large menus.

Pick a site-wide layout under Restaurant > Appearance, or give each menu its own.

= Step-by-step product options (conversational modifiers) =

Ask for options in the order a server would: "How would you like it cooked?", then "Any toppings?". Each step can be single or multiple choice, required or optional, with minimum and maximum selections and a price for each option. A short kitchen label (for example "XTRA BACON") can be saved for each option.

Prices for options are always worked out on the server from the flow you set up, never taken from the browser. Choices show in the cart, at checkout, on the order screen and in order emails.

= Slide-in cart =

Customers add items, change quantities and remove items without leaving the menu page.

= Several menus =

Create as many menus as you need (Breakfast, Lunch, Drinks), each with its own categories, layout and optional sections. Menus can switch on by day of the week, time of day or date range.

= Store hours and closures =

Set opening hours for pickup and delivery, with more than one time window per day and hours that run past midnight. Add closed days or date ranges with a reason. When the store is closed, customers see when ordering reopens and items can't be added to the cart.

= Product labels and menu order =

Mark products as Spicy, Vegan, Gluten-Free, Popular, New, Chef's Pick or Contains Nuts. Drag categories and products into the order you want on Restaurant > Menu Order.

= Shortcodes =

* `[unstoppable_menu]` – shows the default menu.
* `[unstoppable_menu menu="lunch"]` – shows a specific menu by its slug.
* `[unstoppable_menus]` – shows every menu that is active right now.

= Works with =

* Any theme. Templates can be overridden by copying them into `yourtheme/unstoppable-restaurant/`.
* WooCommerce High-Performance Order Storage (HPOS).
* The block checkout and the classic checkout.

= Pro add-on =

A separate Pro add-on for kitchen ticket printing is in development. It adds features this plugin doesn't contain; it doesn't unlock anything in it.

== External Services ==

This plugin does not connect to any external services. It sends no data off your site.

== Installation ==

1. Make sure WooCommerce is installed and active.
2. Install Unstoppable Restaurant from Plugins > Add New, or upload the `unstoppable-restaurant` folder to `/wp-content/plugins/`.
3. Activate the plugin.
4. Go to Restaurant > Menus to choose which product categories appear on your menu.
5. Add `[unstoppable_menu]` to a page.
6. Optional: set opening hours under Restaurant > Schedule, and add step-by-step options under Restaurant > Modifiers.

== Frequently Asked Questions ==

= Does it work with my theme? =

It should work with any theme that follows WordPress standards. To change the markup, copy a template from the plugin's `templates` folder into `yourtheme/unstoppable-restaurant/` and edit the copy.

= Can I change the colours? =

Yes. Set the primary and accent colours under Restaurant > Appearance.

= How do I add options like cooking temperature or toppings? =

Go to Restaurant > Modifiers, create a flow with one step per question, and assign it to products or whole categories.

= Does it take payments? =

It uses WooCommerce's checkout, so any WooCommerce payment method you have set up works.

= What happens when the store is closed? =

If you have set hours under Restaurant > Schedule, items can't be added to the cart while you are closed, and customers see when ordering opens again.

= Does it print kitchen tickets? =

Not this plugin. Ticket printing will be part of the separate Pro add-on.

== Changelog ==

= 2.19.0 =
First release prepared for WordPress.org.

* Fixed: Menu Order showed "No categories found" on a new store, and dragging categories didn't change the order on the menu
* Fixed: Menu Order drag-and-drop didn't start
* Fixed: saving or deleting a modifier flow could cause a fatal error on some hosts
* Fixed: some admin screens could show typed text (closure reasons, category and product names) as HTML
* Security: removed a public diagnostic endpoint that listed the site's active plugins
* Changed: all styles and scripts load as files; admin files load only on the plugin's own screens
* Changed: plugin notices appear only on the plugin's own screens; the review request notice is gone
* Changed: the Restaurant menu is in setup order: Dashboard, Menus, Modifiers, Appearance, Schedule, Menu Order
* Changed: uninstalling removes all of the plugin's settings, on every site of a multisite network
* Removed: debug logging and the debug order inspector box

= 2.18.22 =
* Fixed: choosing a layout on a menu's edit screen had no effect
* New: "Use site default" layout option on menus

= 2.18.21 =
* Fixed: the cart froze for 30 seconds after adding an item
* Fixed: modifier choices didn't reach the cart or the order
* Fixed: required options could be skipped with the + button
* Fixed: checkbox options in the options popup couldn't be selected
* Fixed: the Minimal layout couldn't add to cart
* Improved: chosen options show on the order screen, confirmation page and emails

Earlier versions are listed in CHANGELOG.md in the plugin's GitHub repository: https://github.com/Unstoppable-Solutions/unstoppable-restaurant

== Upgrade Notice ==

= 2.19.0 =
Fixes Menu Order on new stores, removes a public diagnostic endpoint, and tidies notices and admin loading. Recommended for all users.
