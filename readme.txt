=== Pinnit ===
Contributors: gekode
Tags: wishlist, favorites, bookmark, woocommerce
Requires at least: 6.6
Requires PHP: 8.3
Tested up to: 7.2
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Pinnit is a wishlist plugin for WordPress: logged-in users and (optionally) guests keep a personal list of posts, pages, and other public content.

== Description ==

Pinnit lets your visitors save and revisit the content they care about:

* A pin button and a wishlist list, placed with the `pinnit/list` block or the `[pinnit_button]` / `[pinnit_list]` shortcodes.
* Optional automatic button insertion on single posts, with duplicate protection.
* Guest wishlists: visitors without an account keep a private list in their own browser (30-day cookie); logged-in members' lists are stored in your site's database. Log-in-only mode for members is also available.
* Read-only share links that owners can create and revoke at any time.
* A pin button that matches modern themes out of the box (`wp-element-button`) plus a setting to add your theme's own button CSS classes to every Pinnit button.
* A choice of button icon (heart, pin, or no icon) and custom button labels for every Pinnit button, with your site's translations used wherever a label is left empty.
* Configurable pinnable content types, including WooCommerce products when active.
* `pinnit_button` / `pinnit_list` theme action hooks for theme integrations.
* Works without JavaScript: server-rendered button and list fallbacks.
* Privacy-friendly: server-side ownership, personal-data export/erase for members, guest self-erasure, and no external services.

More information, documentation, and updates: https://www.gekode.eu/pinnit
Source code and development: https://github.com/andygi/pinnit

== Installation ==

1. In your WordPress admin, go to Plugins → Add New → Upload Plugin.
2. Upload `pinnit.zip` and click Install Now.
3. Click Activate.
4. Go to Settings → Pinnit to choose pinnable content types, guest access, sharing, and button styling.
5. Add the wishlist to a page with the `pinnit/list` block or the `[pinnit_button]` / `[pinnit_list]` shortcodes.

Full walkthrough: the Pinnit user guide online at https://www.gekode.eu/pinnit.

== Frequently Asked Questions ==

= Do guests need an account or email address? =

No. Guest wishlists are anonymous and live in the visitor's browser for 30 days. Turn "Allow guest wishlists" off in Settings → Pinnit to restrict wishlists to logged-in users.

= Can visitors share their wishlist? =

Yes, when sharing is enabled: the "Share list" box creates a read-only link that can be revoked at any time.

= The button doesn't match my theme. =

Add your theme's button CSS class in Settings → Pinnit → Button appearance. Pinnit also carries the shared `wp-element-button` class, so block themes style it automatically.

= What happens to wishlists if I deactivate or delete the plugin? =

Deactivating keeps all data. Uninstalling keeps it too, unless "Delete all data on uninstall" is enabled in the settings.

= Does Pinnit work on WordPress multisite? =

Pinnit v1 targets single-site installations. On a multisite network, network activation is not supported: the activation stops with an explanatory message and the plugin is not activated. If you use multisite, activate Pinnit on each site individually instead.

== Screenshots ==

1. Settings → Pinnit: set up wishlists in three steps — content types, guest access, sharing, and button styling.
2. Add the Pinnit Wishlist block in the editor, with the shortcodes `[pinnit_button]` and `[pinnit_list]` as alternatives.
3. The "Add to wishlist" button on a single post, matching the theme's styles.
4. The wishlist list: remove items, clear the list, and paginate.

== Privacy ==

Logged-in members' wishlists are stored in your own WordPress database; guest wishlists are stored only in the visitor's browser (a 30-day cookie) and never touch your database. Nothing is sent to external services. Logged-in users' lists can be exported or erased with the standard WordPress personal-data tools. Guest lists are anonymous, browser-bound, expire after 30 days, and can be erased by the visitor with the "Clear list" control.

== Credits ==

The optional pin (thumbtack) button icon is from Font Awesome Free 7.3.1 (https://fontawesome.com), (c) Fonticons, Inc., licensed under CC BY 4.0 (https://creativecommons.org/licenses/by/4.0/).

== Changelog ==

= 1.0.0 =
* Initial release: pin button and wishlist list (block, shortcodes, theme hooks), automatic button insertion, guest wishlists, read-only share links, configurable content types and button classes, personal-data export/erase, and a no-JavaScript fallback for every component.
