# Changelog

All notable changes to this project should be documented in this file.

The format is based on Keep a Changelog, and this project follows a simple `MAJOR.MINOR.PATCH` versioning scheme.

## [1.1.0] - 2026-12-30

First public version after 0.2.8. It includes everything in 1.0.0, which was never published. **The plugin admin needs an active 22MW license**; the shop, emails and cart capture keep working without one.

### Added

- Guides **License** and **What's new in 1.1.0** (`docs/` and `docs/en_US/`); the Documentation button on License opens the first one.
- Hidden screenshot notes in the guides (`<!-- captura: id · text -->`), removed by the side panel. The copy for the web, with images, is generated in `_dev/help/` (not in the ZIP).
- Plugin header: `Author URI` and `Requires Plugins: woocommerce`.
- `readme.txt`: upgrade notice and questions about the license, orders, stored data, late emails and support.
- `_dev/deploy-release.sh`: clean ZIP, author signature and GitHub release.

### Changed

- Guides, `README.md` and `DOCUMENTATION.md` checked against the current screens (menu with three sections, sort and view applied on change).
- `Plugin URI` points to 22mw.online.
- Compiled translations (es_ES, ca, de_DE, en_US) with every text of 1.0.0 and 1.1.0.

### Removed

- The GitHub Actions release workflow: it published the ZIP without the author signature, and the plugin rejects unsigned packages.

### Fixed

- Settings: the excluded products search now filters by product name as you type. Before, it always listed every product.

## [1.0.0] - not published

First release with the 22MW license and the 22MW Admin Kit 2.7.0. **The plugin admin needs an active 22MW license** (see «License» below); the shop, emails and cart capture keep working without one. Technical detail: `DOCUMENTATION.md` 2.11 and 2.12.

### Added

- Side menu folded to icons (Carts, Settings, License): it opens over the page with the mouse or the keyboard, Escape folds it, and the top button pins it open and is remembered in the browser. Below 782 px, the kit «Menu» button. Its two icons that the kit does not bring are in `assets/icons/` (Lucide, ISC license).
- From the kit: a table that does not fit becomes cards at any width. No horizontal scroll.
- Complete translations (es_ES, ca, de_DE, en_US) for every new admin text; the nine wrong "fuzzy" entries are fixed.
- Links under the side menu: **Documentation** (the public guide on 22mw.online), **Support** (22MW support desk) and «© 22MW · year». The **Documentation** header button is also on **License** (general guide).
- From the kit: the figures are shared out in equal rows (6 figures: 6 or 3 + 3, never 5 + 1); inside the window and the side panel, links and the close button use the kit focus ring.

### Changed

- The whole admin uses the 22MW Admin Kit 2.7.0 (`22mw-admin-kit/`, minimum version `WCCR_Admin_Menu::KIT_MIN`; if another plugin loaded an older copy first, the screen says so). Header with the plugin name and the license status dot, the version, Documentation, day and night mode and the logo; the sections are in the side menu. With the admin locked, only the license, with no menu, at the same URL.
- The documentation opens in the kit side panel from the header button (**Documentation**).
- **License** with the kit: status card (badge, masked key, expiry, explanation) with only the buttons of the current state. Each button is still a normal form that works without JavaScript; with JavaScript it works without reloading (`vfKit.ajax`, the card comes back built by `wccr_license_card`). Change key and Deactivate ask first with the kit confirmation. Same core logic and gates.
- **Settings** with the kit: no more autosave. Changes show the save bar (**Save changes**), which sends the same `wccr_save_settings` AJAX action (now with its own nonce, `wccr_save_settings_ajax`). One folding block per email with its Enabled/Disabled badge; the discount amount and minimum total only show with a discount; email texts with tabs per language (only with more than one) and per email. Exclusions with the kit picker and the plugin search. "Reset to translated defaults" asks first with the kit confirmation and only fills the fields (saved with **Save changes**).
- WooCommerce order cleanup periods in their own normal form (number and unit on one line) after the settings form; the "Activate 30 days" notice is a kit warning with a button that asks first with the kit confirmation.
- **Carts** with the kit: figures, "Run now" and "Import unpaid orders" (normal forms), sort and view, and the list as kit cards (status and origin badges, customer, email, total, data, Delete, and the three emails with Copy URL under "View email details") or as a kit table (box per row; data and emails open under the row). One bulk form with the kit bulk selector (Delete, asks first); the server now also requires `wccr_bulk_action=delete`. Delete of one cart asks first with the kit confirmation. Kit pages under the list.

- **Carts** (review of the kit screens): sort, bulk action, list and pages in one grey block with white cards; the Abandoned badge is orange (red only for errors); dates in the site date and time format and numbers in the site format (rate «9,09 %»); the card date label is «Created»; the «Run now» and «Import unpaid orders» blocks have titles (Scheduled tasks, Unpaid orders).
- **License:** status, masked key and expiry as read-only kit facts (the key is still masked).
- **Carts:** the list controls in one row: Select all and the bulk action on the left; sort and view on the right, applied as soon as they change (same GET reload; without JavaScript the Apply button shows and works). On mobile, one above the other.
- Header: the name and the version on the left; Documentation, day and night and the logo on the right.
- Spanish name in the header: «Recuperar carritos».
- Header logo: the plugin no longer passes its own logo; the kit shows the round 22MW logo (day and night versions), the same height as the day and night button, with a link to 22mw.online in a new tab. Hidden below 782 px, as before.

### Removed

- The plugin's own admin style and script (`assets/css/admin.css`, `assets/js/admin.js`): its own toast, `window.confirm()` questions, the documentation drawer, the settings autosave, the "Bulk delete" mode and every `wccr-*` admin class (including the framework items listed under Unreleased). The admin only uses the kit and `assets/js/admin-screens.js`.
- The unused legacy statistics screen class (`WCCR_Stats_Page`).
- The night logo `assets/img/logo-night.svg` (never released) and the «Plugin logo» text: the header uses the kit 22MW logo. `assets/img/logo.svg` stays in the plugin but is no longer used.

### Known issues

- The excluded products search does not filter (it passes `search` instead of `s` to `wc_get_products()`; since 0.1.27).
- Without JavaScript the kit confirmations do not exist: bulk Delete and Deactivate run without asking, Delete of one cart does nothing, and the general settings cannot be used.

### License

#### Added

- 22MW license with the shared license core 1.1.0 (`includes/licencia-22mw/`, namespace `WCCR\Licencia22mw`). Only answers signed by the store's licenser change what the plugin knows about its license: no connection, a fake store, an edited database or a cloned site never open the admin. One activation key `<store-code>.<key>`, no email.
- **License** tab in the Cart Recovery screen: status (Active, Inactive, Expired, Revoked, Not valid, Not checked), explanation, masked key and expiry, with **Activate**, **Check**, **Change key**, **Deactivate** and **Check for updates**. Works by AJAX (one action at a time, buttons always come back) and without JavaScript. On the store site it explains how to update by uploading the ZIP.
- With the plugin admin locked the shop, emails, scheduled tasks and the checkout capture keep working; the screen shows only the License tab (same URL, no redirects) and every plugin form, settings AJAX request and `options.php` save of `wccr_settings_group` is rejected on the server. "Activate license" / "License" link in the Plugins row and a notice on the Dashboard, Plugins and the plugin screen.
- Admin framework: `.wccr-toast.warning` and a hidden-state rule for the license tab; generic badge tones (`--neutral`, `--success`, `--warning`, `--danger`), `.wccr-field`, `.wccr-actions--spaced`, a busy state, a disabled state for every plugin button (same button, dimmed, `not-allowed` cursor) and a toast shared by every admin module.

#### Changed

- Updates come from the store through the native WordPress update screens. The install button only appears with the admin open; the package URL is a decoy without the key, and each package is checked against its author signature (`<ZIP>.sig`) before WordPress installs it: an unsigned or altered package is not installed.
- Requires PHP 8.1 (already the plugin minimum).

#### Removed

- The GitHub updater (`WCCR_Github_Updater`). No request goes to GitHub any more.

#### Privacy

- What is sent to the store and when: see `readme.txt`, "License and updates".

## [0.2.8] - 2026-12-08

### Added

- The dashboard also lists captured carts that are not abandoned yet, with the **Waiting** label. They have no counter of their own, do not count in the statistics and go last when sorting by status.
- The carts list is paginated (20 per page); there is no fixed limit of 100 items any more.
- Settings card with the three WooCommerce cleanup periods for pending, failed and cancelled orders. It reads and writes the same WooCommerce options (no copy) and is saved only with its own **Save periods** button, never by the automatic settings save. It replaces the summary line; the notice with the "Activate 30 days" button stays. With `EMPTY_TRASH_DAYS` set to 0 it only warns.
- Optional daily task (03:30) that empties WooCommerce carts without activity after X days (minimum 7, 30 by default): saved carts of customers with an account and guest sessions expired more than X days ago. It never touches carts followed by the plugin, orders or customers, and customers without a last-activity date are skipped. If a database read fails, nothing is deleted in that run. Off by default on sites that update, on for new installs.

### Changed

- Admin framework: new `.wccr-field-pair` component (label above, number and unit on one line) and `.wccr-pagination` component; the pagination info uses the framework paragraph size.

## [0.2.7] - 2026-12-08

Review fixes on top of 0.2.6. Tested with WordPress 7.1 and WooCommerce 11.3.

### Fixed

- An empty or `0` **Delete data after** field deleted every case and log that night. It now means 90 days (1 to 6 become 7), abandonment time, delays and coupon expiry have a minimum of 1, and the `wccr_abandon_after_minutes` filter cannot go below 1 minute. The cleanup does nothing below one day.
- A failure inside the plugin during cart, checkout, payment, email links or coupon removal no longer breaks the request: it is logged under the `wccr` source in the WooCommerce logs.
- The plugin's order marks are written without saving the order, so its modification date and the "order updated" hooks are left alone.
- A recovered case is no longer processed again by each of the paid-order hooks.
- Deleting from the carts list redirected after the admin page had started printing.
- With a stopped cron, the pending emails of a case went out almost together: after a late email, the next one keeps the configured distance.
- A failed unsubscribe request now shows an error page (status 500, also on one-click) instead of looking successful.
- Archived revenue added the cart total instead of the amount paid.
- Sorting the carts list by email ordered the encrypted values. It now sorts the 100 most recent cases by the readable email.
- Admin styles: the custom select rule was ignored because of a stray brace, and the error notice had no background colour.
- Uninstall also removes the archived statistics, the updater cache and two internal flags.
- Classic checkout (shortcode or Elementor widget) on a page other than the one configured in WooCommerce did not load the script that saves the email, so a guest who typed it and left was not captured. The script now follows the printed form (since 0.2.5).
- Admin notices ended up inside the documentation panel; they now show under the plugin header. The "deleted" notice no longer comes back when the page is reloaded.

### Changed

- **Text domain is now `woocommerce-cart-recovery`** (was `vfwoo_woocommerce-cart-recovery`). Language files are renamed; custom translations made for the old domain (Loco Translate, WPML, `wp-content/languages`) are no longer picked up.
- Coupons of a closed or recovered case go to the trash if unused; used coupons are left untouched. The plugin no longer deletes them permanently.
- The daily cleanup works in batches of 200 rows with a time limit (new filter `wccr_cleanup_time_limit`); what is left waits for the next day.
- Database version 0.2.2: new index on `updated_at_gmt`. Migrations run only in wp-admin, cron or WP-CLI, one at a time.
- The GitHub updater remembers failures for one hour, waits 5 seconds at most and offers an update only when the release has the built ZIP.
- Scheduled actions are checked at most once an hour, never on AJAX requests.
- Plugin URI points to the GitHub repository; `.gitignore` is left out of the release ZIP.

## [0.2.6] - 2026-11-27

Fixes and adjustments tested on a staging store on top of 0.2.5. Not released yet.

### Added

- Settings tab notice with an **Activate 30 days** button for the native WooCommerce cleanup of pending, failed and cancelled orders (`woocommerce_trash_*_orders`). Shown while any of the three periods is empty; fills only the empty ones after a confirmation; no button when `EMPTY_TRASH_DAYS` is 0. WooCommerce does the cleanup, not the plugin, and nothing is activated on install or update.

### Fixed

- Email 2 (and retries / the partial-purchase final reminder) was not scheduled: the next `wccr_send_step` is created from inside the running one, and Action Scheduler rejected it as a duplicate (`unique = true` counts in-progress actions). It is now scheduled with `unique = false`; `cancel_send()` still keeps at most one pending action per case. Before, the next email went out 1 h–1 h 15 min late, when the detector repaired the case.
- The periodic unpaid-order sync found no orders at all: its `date_created` range (`<=to&>=from`) is not a format WooCommerce understands. It is now a numeric range. It only imports orders created since this code was first run (new option `wccr_sync_orders_since`, stored once, kept across deactivation, removed on uninstall), so older unpaid orders get no emails. The manual import and the failed-order hook are unchanged.
- A paid order placed earlier the same day no longer counts as a later purchase when importing an unpaid order.
- Reviewed pending/failed orders no longer fill the unpaid-order sync quota (50 per run, oldest first; manual import 200). Each reviewed order gets the meta `_wccr_reviewed = 1` and the periodic sync only asks for orders without it (HPOS and posts storage). Orders still too recent, or whose recovery row could not be stored, are not marked. The manual import leaves out imported and blocked orders, goes from newest to oldest, takes never reviewed orders first and uses the remaining quota to review older ones again. The mark does not save the order or change its modification date.
- Recovered cases (`mark_recovered()`, `mark_recovered_order()`, `mark_session_recovered()`) now clear `next_email_at_gmt` and set `sequence_done = 1`.
- A cart whose email was first given in the checkout request itself kept receiving reminders after the purchase: the case started a second after the order and both purchase checks only looked at later orders. Orders up to 2 minutes before the case now count (`WCCR_Purchase_Checker::ORDER_MATCH_WINDOW`).

### Changed

- The plugin **never deletes a WooCommerce order** (nor trashes it, cancels it or changes its status). Before, deleting a recovery item (admin, single or bulk) and the daily cleanup deleted the linked pending/failed order when the plugin had marked it as its own. Now, whenever a recovery row linked to an order is deleted (admin single and bulk delete, daily cleanup of old rows, rows without email and duplicates, and the privacy eraser), the order only gets the meta `_wccr_import_blocked = 1` (WooCommerce order API, HPOS compatible), so neither the periodic sync, the manual import nor the failed-order hook import it again. The "Recovery item and linked unpaid order deleted." notice is gone.
- Lighter Action Scheduler queue:
  - Pending plugin actions are **deleted** instead of cancelled (on purchase, unsubscribe, case closed and plugin deactivation).
  - Every detector run (every 15 min) first deletes all finished plugin actions (email and recurring). They are not deleted at the moment they complete: Action Scheduler reads a recurring action's status afterwards, and deleting an email action on completion made a concurrent manual "Run" of the same action end in a fatal error.
  - `wccr_action_retention_days` now defaults to `0` (was 7). The email log and audit log tables keep the history.
- Recurring actions start staggered: detector at +1 min, unpaid-order sync at +8 min, daily cleanup at 03:00 site time.
- Unsubscribe link asks for confirmation: a click (GET) only shows a question with a button; the unsubscribe happens on the button (POST) or on the standard one-click POST (`List-Unsubscribe=One-Click`). The page is shown in the case language.
- Emails now also send `List-Unsubscribe-Post: List-Unsubscribe=One-Click` (RFC 8058), so Gmail and other clients show their own unsubscribe button.
- The first daily cleanup runs at the next 03:00 site time (today if still ahead), not always tomorrow.
- Admin save messages ("Saving…", "Saved", "Error saving") are now English source strings and translated.
- `readme.txt` Stable tag set to 0.2.6.

### Translations

- `.pot` regenerated. Spanish (`es_ES`), Catalan (`ca_ES`), German (`de_DE`) and English (`en_US`) complete.

## [0.2.5] - 2026-11-26

v2 phases 2–6 (rebuild). Not released yet: pending QA in Local (`tests/qa-checklist.md`).

### Phase 2 · Exact scheduling (no more pile-up of scheduled actions)

- Each recovery email is now one single Action Scheduler action (`wccr_send_step`) at its exact time; at most one pending action per case.
- Recurring jobs reduced to: detector every 15 min, unpaid-order sync every 15 min, daily cleanup. The every-minute queue (`wccr_process_recovery_queue`) is removed on upgrade.
- Detector repairs cases without a scheduled action (imports, upgrades, lost actions). Cases abandoned more than 30 days ago are never started (`wccr_max_case_age_days`).
- Finished plugin actions are purged after 7 days (`wccr_action_retention_days`).
- Per-case lock prevents double sends between "Run now" and scheduled actions.
- Fixed: the queue no longer stalls after 200 finished carts (finished cases are flagged `sequence_done`).
- Admin shows "Next email" and the closing reason; notice recommending a real server cron.

### Phase 3 · Purchase check and partial purchase

- Paid orders (processing, completed, on-hold) close the buyer's open cases immediately; one `wc_get_orders()` safety check runs before each email.
- Full purchase → recovered (or closed as `purchased` if the cart was never abandoned).
- Partial purchase → only remaining lines are kept; one final reminder without coupon after 24 h, or the case is closed if the remainder is under 10 (`wccr_partial_min_remaining`).
- Different products or earlier orders do not stop the sequence.

### Phase 4 · Per-line snapshot and exact restore

- Cart lines are saved as portable snapshots: product, variation, chosen attributes, quantity, safe `cart_item_data` (bookings, add-ons) and line value. WooCommerce internals, objects and stale `_booking_id` are dropped. Legacy payloads are upgraded on read.
- Imported/linked orders keep chosen attributes of "any" variations.
- Restore passes variation attributes and extra data to `add_to_cart()`, never empties the current cart, skips lines already in the cart, does not duplicate on a second click, and lists unavailable products with links.

### Phase 5 · Light capture

- Checkout Blocks: no plugin JavaScript; capture via `woocommerce_store_api_cart_update_customer_from_request` (old script available with `wccr_blocks_js_fallback`).
- Classic checkout: tiny script that sends the email once on change.
- Server-side capture on cart updates once the email is known; writes only when email/name/lines/total change.
- Public AJAX endpoint rate limited (10/min per session, `wccr_capture_rate_limit`).

### Phase 6 · Emails, unsubscribe and privacy

- Unsubscribe link in every email (`{unsubscribe_link}` placeholder, footer link and `List-Unsubscribe` header). Unsubscribed emails are never captured, imported or emailed again.
- Coupon is deleted if the send fails; failed sends retry after 15 min, 1 h and 6 h, then the case is closed (`send_failed`).
- Coupons are revoked when a case is closed.
- WordPress privacy exporter/eraser and suggested privacy policy text.

### Developer

- New unit tests for line snapshots and the partial-purchase rule (16 tests).

## [0.2.0] - 2026-11-26

v2 phase 1: clean base.

### Changed

- Installer and migrations now run only on activation or when the stored `wccr_db_version` is older than the code (`WCCR_Installer::DB_VERSION`). Storefront requests no longer run `dbDelta`, `SHOW TABLES`, the legacy status fix or the PII migration.
- Recurring actions are re-checked only on `admin_init` instead of on every request.
- Legacy one-off fixes (recovered→clicked status fix, plaintext PII encryption) moved to the versioned `0.2.0` migration; PII migration now loops in bounded batches until done.

### Added

- `register_deactivation_hook()` that unschedules all plugin actions.
- HPOS (`custom_order_tables`) and Cart/Checkout Blocks compatibility declarations.
- PHPUnit dev tooling (`composer.json`, `phpunit.xml.dist`, `tests/unit/`).
- Uninstall now also deletes `wccr_db_version` and `wccr_first_activated_at`.

### Build

- Release ZIP now excludes `_dev/`, `tests/`, Composer/PHPUnit files, `.env*` and `.DS_Store`.

## [0.1.48] - 2026-04-09

### Changed

- "Delete selected" button styled red to match individual delete button.
- Removed "This action cannot be undone." from bulk delete warning and confirm dialog.
- Bulk Delete button and filters toolbar order swapped: Bulk Delete now above filters.
- Updated `.pot` and all translation catalogs with `Order date` string.

## [0.1.47] - 2026-04-09

### Fixed

- `abandoned_at_gmt` for imported order-backed carts is now always set to the import time so the email scheduler starts counting from capture, not from the original order date.
- `created_at_gmt` carries the real order date for display purposes only.
- Data migration (`wccr_db_version 0.1.47`) corrects `abandoned_at_gmt` on rows inserted with the wrong date in v0.1.46.

### Changed

- Cart card label "Abandoned at" renamed to "Abandoned cart created".
- Cart card now shows "Order date" (`created_at_gmt`) for imported orders only.
- Introduced `wccr_db_version` option to track and gate future data migrations.
- Added bulk delete: select individual carts or all at once via the checkbox bar and delete them in one action.

## [0.1.46] - 2026-04-08

### Fixed

- Pending/failed orders created before the plugin was activated are no longer auto-imported by the recurring sync task; only orders created after activation are considered. The manual import button still covers the full historical backlog.
- Orders whose customer email has a later completed, processing, or on-hold order are now skipped during import, preventing recovery emails to customers who already purchased.
- When a customer has multiple failed or pending orders, only the oldest eligible one is imported; subsequent orders for the same email are skipped to avoid duplicate recovery flows.
- Imported order-backed carts now use the original order date for `created_at_gmt`, `last_activity_gmt`, and `abandoned_at_gmt` instead of the import timestamp.

## [0.1.45] - 2026-04-08

### Fixed

- Default step settings now switch locale before resolving translated strings, so defaults load in the correct language on fresh installs
- Default discount type for steps 2 and 3 changed to none; removed coupon references from default email body text
- GitHub Release now includes the matching CHANGELOG entry as release body, so the changelog is visible in the WP plugin modal

## [0.1.44] - 2026-04-08

### Fixed

- Strip stale `_booking_id` from WooCommerce Bookings cart items before saving the payload, so a fresh booking is created on recovery instead of failing with a missing/expired booking

## [0.1.43] - 2026-04-08

### Changed

- Improved default email body text for all 3 steps: removed inline coupon dump, replaced with natural 2-3 sentence copy per step
- Updated translations for en_US, es_ES, de_DE, ca_ES

## [0.1.42] - 2026-04-08

### Fixed

- Auto-save now triggers when exclusion chips are added or removed (chip changes do not fire a DOM `change` event).

## [0.1.41] - 2026-04-08

### Fixed

- `get_abandoned_carts()` now includes `clicked` status so steps 2 and 3 are sent after the customer clicks a recovery link without completing the purchase.

## [0.1.40] - 2026-04-08

### Fixed

- Sincroniza expiración del enlace de recuperación con el ajuste `coupon_expiry_days` (antes fijo a 30 días).

### Added

- Settings: auto-guardado AJAX con debounce, sin botón submit. Toast de confirmación.
- Settings: switch toggle reemplaza checkbox en tarjetas de email. Campos deshabilitados (opacity + pointer-events) cuando el step está OFF.
- Settings: layout 2 columnas — idiomas en sidebar izquierda, sub-tabs Email 1/2/3 a la derecha por locale.
- Settings: tab de email deshabilitado cuando su step está OFF.
- Settings: texto de referencia de minutos bajo el campo "Marcar carrito abandonado".

### Improved

- Updater: modal de actualización muestra pestaña "Registro de cambios" con el body del release de GitHub, metadatos `requires` y `requires_php`, y autor con enlace.

## [0.1.38] - 2026-04-08

### Added

- Pre-rellena `billing_email` en checkout con el email del carrito abandonado via sesión WC (`woocommerce_checkout_get_value`).

## [0.1.37] - 2026-04-08

### Fixed

- GitHub updater: `filter_plugin_updates()` acepta `object|false` para evitar fatal error cuando el transient no está inicializado.
- Email CTA: eliminado whitespace entre `<td>` y `<a>` para evitar que `wpautop` inyecte un `<br>` en el botón de recuperación.
- WPML: `get_default_locale()` usa los filtros `wpml_default_language` y `wpml_locale_from_language` en lugar de `get_locale()` para obtener el idioma por defecto del sitio, no el del admin.

### Added

- Botón "Reset to translated defaults" funciona via AJAX sin recargar la página.

## [0.1.36] - 2026-04-08

### Fixed

- GitHub Actions workflow: añadido `permissions: contents: write` para que la Action pueda crear releases.

## [0.1.35] - 2026-04-07

### Fixed

- Carritos con status `clicked` ya se incluyen en la cola — los pasos 2 y 3 se envían aunque el cliente haya clicado sin pagar.
- Los enlaces de recuperación quedan inactivos en cuanto el carrito pasa a `recovered` — ninguno de los 3 pasos funciona tras un pago exitoso.
- Al recuperar un carrito se eliminan todos los cupones generados para ese carrito.
- Admin: botón "Copy URL" generaba token sin `expires` — ahora usa `build_recovery_url()` con token correcto.
- Sesión de WooCommerce no se persistía antes del redirect — usuarios invitado/incógnito llegaban al checkout con carrito vacío.

### Added

- Columna `recovered_total`: guarda el total real pagado (con descuentos) en lugar del total abandonado.
- Estadísticas de ingresos usan `recovered_total` con fallback a `cart_total` para registros anteriores.
- Botón CTA del email usa estructura `<table>` compatible con todos los clientes de email.

## [0.1.34] - 2026-04-07

### Fixed

- Restored admin menu hook registration so the plugin submenu loads again under WooCommerce.
- Dropped the legacy `email` index before `dbDelta()` so schema migrations to `TEXT` no longer fail on existing installs.

## [0.1.33] - 2026-04-07

### Added

- 8 `apply_filters` hooks for extensibility: `wccr_email_subject`, `wccr_email_content`, `wccr_recovery_url`, `wccr_cleanup_days`, `wccr_abandon_after_minutes`, `wccr_coupon_args`, `wccr_email_headers`, `wccr_email_eligibility`.
- `register_setting()` for `wccr_settings` option via Settings API.
- PHPDoc on 14 methods and 2 classes that were missing documentation.

### Changed

- Runtime requirements now verify WooCommerce >= 9.0 (matching plugin header).
- Added return type hints to 11 methods for PHP 8.1 consistency.

## [0.1.32] - 2026-04-07

### Added

- GDPR audit trail: new `wccr_audit_log` table with anonymized IP addresses.
- Audit logging for cart deletion (admin), email sends, and recovery link clicks.
- Automatic cleanup of old audit log entries during scheduled maintenance.

## [0.1.31] - 2026-04-07

### Added

- AES-256-CBC encryption for email and cart payload columns (GDPR Art. 32).
- SHA-256 `email_hash` column for secure email lookups without exposing plaintext.
- Automatic migration of existing plaintext PII on plugin activation.

### Changed

- Recovery tokens now expire after 30 days.
- Session validation prevents reusing a cart row owned by a different logged-in user.
- Error messages in email log sanitized and truncated to 500 characters.

### Fixed

- Deduplication queries now use `email_hash` instead of plaintext email.

## [0.1.30] - 2026-04-07

### Fixed

- **CRITICAL:** SQL injection in `uninstall.php` - Now using `$wpdb->prepare()` with identifier placeholders for DROP TABLE statements.
- **CRITICAL:** SQL injection in `class-installer.php` - Now using `$wpdb->prepare()` with parameterized values for UPDATE query.
- **CRITICAL:** XSS in `class-email-renderer.php` - Email body sanitized with `wp_kses_allowed_html('post')`.
- **CRITICAL:** Weak coupon entropy in `class-coupon-service.php` - Replaced `wp_generate_password(4)` with `bin2hex(random_bytes(6))`.

## [0.1.29] - 2026-04-07

### Changed

- Updated `README.md` with the latest recovery, multilingual and exclusion features.
- Reworked `readme.txt` to match the current plugin behavior and WordPress plugin readme format.

## [0.1.28] - 2026-04-07

### Added

- Added Catalan catalog files (`ca_ES`) for the plugin strings.

### Changed

- Refreshed the translation catalogs (`pot/po/mo`) for Spanish, English and German with the latest admin and email strings.
- Included the current admin CSS refinements in this release.

## [0.1.27] - 2026-04-07

### Added

- Added recovery exclusions for products and taxonomy terms, including autocomplete selectors and multilingual expansion across translated items.

### Changed

- Refined the Cart Recovery admin layout, header, settings cards, stats cards and cart cards for a cleaner responsive WooCommerce-style interface.
- Added per-cart email detail toggles and moved the email details action next to delete in the cart card footer.

### Fixed

- Prevented excluded carts and excluded unpaid orders from being captured or imported into recovery.

## [0.1.26] - 2026-04-07

### Changed

- Skipped recovery steps with discounts when the cart total stays below the configured minimum amount.
- Hid coupon placeholders and discount copy when no coupon is actually generated for the recovery email.
- Refreshed the admin CSS styling bundled in this working tree.

### Fixed

- Stored click tracking per email step so the admin can show step clicks more accurately without relying only on the last clicked step.

## [0.1.25] - 2026-04-07

### Changed

- Switched recurring plugin jobs from custom WP-Cron scheduling to WooCommerce Action Scheduler hooks.
- Updated AGENTS.md communication rules to keep execution output shorter and more direct.

### Fixed

- Fixed WPML cart locale resolution during capture.
- Fixed localized email fallback so empty saved translations no longer block usable defaults.
- Added clearer email failure diagnostics in the carts admin screen.
- Hardened recovery email rendering for serialized cart payloads so product rows no longer break on stored array data.

## [0.1.24] - 2026-04-07

### Added

- Added a per-step, per-language reset action to restore translated default email subject and body values.
- Documented the multilingual email flow and WPML-tested behavior in the README.

### Changed

- Improved locale fallback handling so settings tabs and email rendering can resolve the nearest supported plugin locale before falling back to English or the site default locale.

### Fixed

- Fixed multilingual email defaults so German and other variant locales can resolve the correct plugin translations instead of falling back to Spanish.
- Fixed plugin locale switching so plugin strings reload correctly for translated defaults and locale-aware email sending.

## [0.1.23] - 2026-04-07

### Added

- Added base English and German translation catalogs for plugin defaults.

### Changed

- Improved multilingual email settings tabs to behave like real admin tabs.
- Added translated default fallback for empty email subject/body tabs.

### Fixed

- Fixed WPML locale resolution so the email settings can detect active languages correctly.

## [0.1.22] - 2026-04-07

### Changed

- Moved plugin navigation under WooCommerce into a single Cart Recovery screen with internal Carts and Settings tabs.
- Updated translation files to cover the new admin navigation labels.
- Removed visible borders from the recovery email product and totals tables.

## [0.1.21] - 2026-04-06

### Fixed

- Prevented imported unpaid orders from being re-imported after they were already recovered through the recovery flow.

## [0.1.20] - 2026-04-06

### Added

- Added multilingual email settings with per-locale tabs for each recovery step subject and body.

### Changed

- Recovery emails now resolve subject and body by the cart locale, with fallback to the site default locale.
- Email rendering now switches locale at send time so plugin strings follow the language captured with the cart.
- Discount labels and placeholder comments were updated to keep translation extraction clean.

## [0.1.19] - 2026-04-06

### Changed

- Moved the manual recovery actions to the main Cart Recovery dashboard and displayed them in a responsive two-column layout.
- Reworked recovery emails to use a more WooCommerce-native product table and summary structure based on the active store installation.
- Refreshed translation files to include the latest email and admin strings.

## [0.1.18] - 2026-04-06

### Changed

- Refreshed the translation catalog and compiled language files to include the latest PHP and JavaScript admin strings.

## [0.1.17] - 2026-04-06

### Changed

- Highlighted the resolved email step with the same visual recovery treatment used for recovered states.

## [0.1.16] - 2026-04-06

### Changed

- Reworked the README to document the plugin flow, capture paths, recovery logic and WooCommerce/Blocks integration more clearly.
- Updated the project development rules in `AGENTS.md` with stricter planning, editing and validation guidance.

### Fixed

- Fixed archived statistics so deleting clicked or recovered items no longer inflates abandoned cart totals.
- Fixed admin totals to use a consistent WooCommerce money format across captured and imported cases.
- Fixed per-email resolved tracking so only the email step that actually recovered the purchase is marked as resolved.

## [0.1.15] - 2026-04-06

### Fixed

- Fixed restored checkout capture so recovery sessions no longer create a second abandoned cart with discounted totals.
- Fixed recovery order linking for WooCommerce Blocks checkout and reinforced recovered detection with payment-complete handling.
- Fixed imported and order-backed cases so matching follow-up carts reuse the same recovery case instead of duplicating it.

## [0.1.14] - 2026-04-06

### Fixed

- Fixed recovery attempts so a clicked cart no longer falls back to active when the restored checkout refreshes.
- Fixed paid imported unpaid orders so they can move to recovered through their linked WooCommerce order.
- Fixed recovery identity so a new attempt in the same browser creates a clean case instead of inheriting old email logs and coupons.

## [0.1.13] - 2026-04-06

### Changed

- Refined the recovery card layout with a cleaner two-line summary and per-user saved view mode.
- Reworked email step summaries to show compact inline tracking details and keep copy links attached to each email.

### Fixed

- Removed duplicated or low-value admin fields such as merged, reason, last error and eligible-at from the card view.
- Fixed list and card layouts so badges, summary rows and email blocks align more cleanly in both modes.

## [0.1.12] - 2026-04-06

### Changed

- Added a secondary origin badge in recovery cards to show imported vs captured cases.

### Fixed

- Improved unpaid-order import feedback with reviewed, imported, merged, updated and skipped counts.
- Added a clear notice when no eligible pending or failed orders are found.

## [0.1.11] - 2026-04-06

### Added

- Added archived recovery statistics storage to preserve metrics after operational cleanup.

### Changed

- Marked plugin-managed unpaid WooCommerce orders so cleanup and manual delete can handle them safely.
- Updated cleanup and delete flows to archive metrics before removing recovery rows.

### Fixed

- Fixed cleanup so sent email history is no longer deleted blindly with old operational rows.
- Fixed manual and automatic deletion so only plugin-owned pending or failed orders can be removed.

## [0.1.10] - 2026-04-05

### Added

- Added translation files for the general catalog and `es_ES`.

### Changed

- Localized admin JavaScript labels through WordPress.
- Localized recovery status badges in the admin cards.

## [0.1.9] - 2026-04-05

### Changed

- Added PHPDoc and small WPCS-oriented cleanup across the `domain` layer.

### Fixed

- Hardened recovery request input handling in the recovery service.

## [0.1.8] - 2026-04-05

### Changed

- Changed the plugin text domain to `vfwoo_woocommerce-cart-recovery`.
- Refactored the main recovery admin screen and cart repository into smaller documented methods.
- Documented admin JavaScript and key PHP services with inline PHPDoc/JSDoc.

### Fixed

- Hardened admin delete handling with explicit capability checks and nonce validation.
- Tightened admin sorting and duplicate cleanup structure to better follow WordPress-safe patterns.

## [0.1.7] - 2026-04-05

### Changed

- Improved recovery coupon codes to use clearer labels in the generated code itself.
- Improved email subject and body variable rendering with better customer name fallback.

### Fixed

- Fixed duplicate recovery rows caused by re-capturing the same open cart.
- Fixed recovery carts so unchanged clicked or abandoned carts do not restart their timing.
- Fixed recovery coupons for checkout flow by removing email-restriction conflicts.

## [0.1.6] - 2026-04-05

### Added

- Added recovery view helpers for coupon code and copy URL actions.
- Added admin JavaScript for copying recovery URLs.

### Changed

- Updated the recovery list to hide active carts.
- Improved clicked status display with clear Yes/No output and date when available.

### Fixed

- Simplified the recovery list so it focuses on abandoned, clicked and recovered carts only.

## [0.1.5] - 2026-04-05

### Added

- Added a shared email eligibility service for queue and admin diagnostics.
- Added admin diagnostics for step, eligible time and send reason.
- Added repository helpers for abandoned-cart queue inspection.

### Changed

- Unified abandoned-email eligibility logic between admin and scheduler.
- Allowed `1` minute as the minimum value in abandoned cart settings.

### Fixed

- Fixed fatal email rendering error in WooCommerce mail wrapper usage.
- Fixed scheduler error handling so send failures are logged instead of crashing the process.
- Fixed early textdomain initialization notice.

## [0.1.4] - 2026-04-05

### Added

- Initial working plugin structure for WooCommerce Cart Recovery.
- Admin pages for settings, cart list, and statistics.
- Capture flow for classic checkout and WooCommerce Checkout Blocks.
- Abandoned cart detection, email queue, recovery links, and coupon generation.
- WPML/Polylang locale resolver support with WordPress fallback.
- Order recovery tracking with click vs real purchase separation.
- Git repository setup with `main` and `dev` workflow.

### Changed

- Improved recovery logic so `recovered` only applies to real completed/processing orders.
- Updated email rendering to better match WooCommerce email styling.
- Tightened capture rules so carts without a valid email are not persisted.

### Fixed

- Fixed stats rendering for recovered revenue output.
- Fixed recovery flow so restored carts do not block future captures in the same session.
- Fixed timing issues around cron frequency and manual `Run now` behavior.
