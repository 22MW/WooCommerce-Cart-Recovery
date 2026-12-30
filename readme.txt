=== WooCommerce Cart Recovery ===
Contributors: 22mw
Tags: woocommerce, abandoned cart, cart recovery, coupons
Requires at least: 6.7
Tested up to: 7.1
Requires PHP: 8.1
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Recover abandoned WooCommerce carts with scheduled reminder emails, native coupons and locale-aware recovery links.

== Description ==

WooCommerce Cart Recovery helps store owners recover abandoned carts and unpaid WooCommerce orders using up to three reminder emails, optional native coupons, signed recovery links and local statistics.

Features:

* Captures carts once a valid customer email is available.
* Supports classic checkout and WooCommerce Checkout Blocks.
* Detects abandoned carts after a configurable inactivity delay.
* Sends up to three recovery emails with independent delays and discount rules.
* Uses native WooCommerce coupons when a step requires a discount.
* Restores carts with signed recovery URLs.
* Tracks sent, clicked and resolved recovery steps.
* Imports eligible pending and failed WooCommerce orders into the recovery flow.
* Supports multilingual email subjects and bodies by locale.
* Includes translation catalogs for `es_ES`, `en_US`, `de_DE` and `ca`.
* Lets you exclude products and taxonomy terms from recovery, including their WPML/Polylang translations.
* Uses WooCommerce Action Scheduler for recurring recovery jobs.
* Stops the reminders when the customer buys, and sends one last email when they bought only part of the cart.
* Optional daily cleanup of the WooCommerce carts without activity, and shortcuts to the WooCommerce order cleanup periods.
* Stores the email and the cart encrypted, adds an unsubscribe link to every reminder and works with the WordPress tools to export or erase personal data.
* Includes its documentation in English and Spanish, next to the settings.

The plugin never deletes, cancels or changes the status of a WooCommerce order.

== Installation ==

1. Upload the plugin to `/wp-content/plugins/woocommerce-cart-recovery`.
2. Activate the plugin from WordPress admin.
3. Go to WooCommerce > Cart Recovery > License and paste the activation key from your order or from My account > My licenses in the store where you bought it.
4. In Settings, choose after how many minutes a cart counts as abandoned, and check the three emails.
5. Test it: add a product to the cart, type your email at checkout and leave without buying.

Reminders use WooCommerce scheduled actions, which normally run when someone visits the site. For exact times, add a server cron every 5 minutes.

== License and updates ==

The plugin settings need an active license. Without it your shop, the recovery emails and the scheduled tasks keep working exactly the same; only the plugin settings and updates are locked.

What is sent to the store where you bought the plugin, and when:

* When you activate, check or deactivate the license (License tab), and once a day in the background: the domain of this site, the license key, the plugin name (`woocommerce-cart-recovery`) and the installed plugin version.
* When WordPress looks for updates, or you click "Check for updates": the plugin name and the installed version (not the key).
* When you install an update: the license key, to download the package. The key is never shown in the page, the update links or the logs.

Nothing else is sent: no customer, order or cart data. Every update package is checked against its author's signature before it is installed. Uninstalling the plugin removes the license data from this site but does not free the site in the store: click "Deactivate" first, or remove the site in My account > My licenses.

== Frequently Asked Questions ==

= Does it work with WooCommerce Checkout Blocks? =

Yes. The plugin captures recovery data from classic checkout and Checkout Blocks / Store API flows.

= Can I recover unpaid orders too? =

Yes. Pending and failed WooCommerce orders can be imported into the same recovery workflow when they match the plugin rules.

= Can I configure different email content per language? =

Yes. If WPML or Polylang is active, the plugin shows separate email tabs by locale and sends each recovery email using the locale captured with the cart or order.

= Can I exclude products from recovery? =

Yes. You can exclude individual products and taxonomy terms from Settings. Exclusions also expand to translated products and terms when WPML or Polylang is active.

= What happens if the license expires? =

The plugin settings and the carts list are locked until you renew it, and updates cannot be installed. Your shop, the cart capture and the recovery emails keep working with the settings you had. Nothing is deleted.

= Does the plugin delete orders? =

No. Deleting a cart only removes the record of the plugin. The cleanup of old unpaid orders belongs to WooCommerce and only works if you set its periods.

= What customer data is stored? =

The email, the name, the language, the contents of the cart and the dates. The email and the cart are encrypted, and everything is deleted after 90 days (you can change it).

= Why do the emails arrive late? =

WooCommerce scheduled actions run when someone visits the site. In a store with few visits, ask your hosting provider for a server cron every 5 minutes.

= Where can I get help? =

The Documentation button in the plugin header opens the guides. For support, write to us at https://22mw.online/soporte/#/create

== Changelog ==

= 1.1.0 =
First public version after 0.2.8. It also includes everything listed in 1.0.0, which was never published.

* New: guides for the License screen and for what changes in this version, and every guide checked against the current screens.
* New: the Documentation button on License opens the license guide.
* Changed: the plugin declares WooCommerce as a required plugin, so WordPress asks for it before activating.
* Changed: Spanish, Catalan, German and English translations compiled with all the new texts.

= 1.0.0 (not published) =
* New: 22MW license. The plugin admin needs an active license (one activation key from the 22MW store); without it only the License screen is open. The shop, emails, scheduled tasks and cart capture keep working without a license.
* New: updates come from the 22MW store through the normal WordPress update screens, and every package is checked against its author signature before it is installed. The GitHub updater is removed.
* New: the whole admin uses the 22MW Admin Kit 2.7.0: a side menu with icons that opens with the mouse or the keyboard and can be pinned, day and night mode, documentation in a side panel, a save bar in Settings and confirmations before deleting or deactivating.
* New: Carts as cards or as a table, with sort, view and bulk delete in one row; Settings with one folding block per email and email texts by language.
* Changed: footer with links to the documentation and to 22MW support.

= 0.2.8 =
* New: the dashboard also lists captured carts that are not abandoned yet, labelled "Waiting". They go last when sorting by status and do not count in the statistics.
* New: the carts list is paginated (20 per page) instead of stopping at 100 items.
* New: the WooCommerce cleanup periods for pending, failed and cancelled orders can be edited from the plugin settings. They are the same WooCommerce settings and are saved only with their own "Save periods" button.
* New: optional daily cleanup of WooCommerce carts without activity after X days (minimum 7, 30 by default): saved carts of customers with an account and expired guest sessions. Carts followed by the plugin, orders and customers are never touched. Off on sites that update, on for new installs.

= 0.2.7 =
* Fixed: on a classic checkout (shortcode or Elementor widget) placed on a page other than the one set in WooCommerce, the script that saves the guest's email was not loaded, so the cart was not captured. It now loads with the printed checkout form.
* Fixed: admin notices (for example "deleted") no longer appear inside the documentation panel, and the "deleted" notice no longer returns when the page is reloaded.
* Fixed: an empty or 0 "Delete data after" field no longer deletes every case and log; it now means 90 days. Delays, abandonment time and coupon expiry have a minimum of 1.
* Fixed: a failure inside the plugin during cart, checkout, payment, email links or coupon removal no longer breaks the request; it is logged under the `wccr` source in WooCommerce logs.
* Fixed: a failed unsubscribe request now shows an error page instead of looking successful; the carts list no longer redirects after the page has started printing; archived revenue uses the amount paid.
* Changed: the text domain is now `woocommerce-cart-recovery`. Custom translations made for the old domain are no longer picked up.
* Changed: coupons of a closed or recovered case go to the trash if unused; the daily cleanup works in batches; the GitHub updater remembers failures for one hour.
* Tested with WordPress 7.1 and WooCommerce 11.3.

= 0.2.6 =
* Fixed: the second reminder email was not scheduled on time.
* Fixed: the automatic check of unpaid orders found none. It now picks up orders created from this update on; older ones are only imported with the manual button.
* Fixed: already reviewed unpaid orders no longer prevent newer ones from being checked.
* Fixed: an earlier purchase made the same day no longer stops an unpaid order from being imported.
* The plugin never deletes, trashes, cancels or changes WooCommerce orders. Deleting a recovery item only flags its linked order so it is not imported again.
* Finished and cancelled plugin actions are deleted right away; scheduled tasks start staggered.
* Unsubscribe link now asks for confirmation and is shown in the customer's language.
* Recovered carts no longer keep a next email date.
* Emails include the one-click unsubscribe header (List-Unsubscribe-Post).
* New: a settings notice can set the empty WooCommerce retention periods for pending, failed and cancelled orders to 30 days (WooCommerce then moves them to the trash). Nothing is activated on its own.
* Spanish, Catalan, German and English translations completed.

= 0.1.28 =
* Updated translation catalogs.
* Added Catalan (`ca_ES`) language files.
* Included latest admin CSS refinements.

= 0.1.27 =
* Added recovery exclusions for products and taxonomy terms.
* Added multilingual expansion for excluded products and terms.
* Added autocomplete selectors in Settings.
* Refined the Cart Recovery admin interface and cart card actions.

= 0.1.26 =
* Skipped discount steps when the cart total is below the configured minimum.
* Hid coupon and discount placeholders when no coupon is generated.
* Improved click tracking per email step.

= 0.1.25 =
* Switched recurring jobs to WooCommerce Action Scheduler.
* Fixed email rendering issues with serialized cart snapshots.
* Improved WPML locale capture and localized email fallback handling.

== Upgrade Notice ==

= 1.1.0 =
Have your activation key ready: Carts and Settings now need an active license. Your shop, the cart capture and the recovery emails keep working without it, with the settings you already had.
