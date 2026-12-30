---
title: Settings
slug: settings
description: Times, exclusions, the three emails, their texts and the cleanup of carts and orders.
categoria: Cart Recovery
---

# Settings

When you change something, the **There are unsaved changes** bar appears at the bottom: press **Save changes**. It saves without reloading the page and shows **Settings saved.** The order cleanup periods are saved apart, with their own button.

## General settings

| Option | What it does | Default |
|---|---|---|
| Mark cart as abandoned after (minutes) | Time with no activity before a cart counts as abandoned. | 60 |
| Delete data after (days) | How long old carts and plugin records are kept. | 90 |
| Coupon expiry (days) | How long the coupon and the recovery link are valid. | 7 |

For reference: 2 hours is 120 minutes, 1 day is 1440 and 10 days is 14400.

Minimums: 1 minute for abandonment and 1 day for the coupon; if you leave the field empty or enter less, the minimum is saved. For the cleanup, empty or 0 means **90 days**, and 1 to 6 are saved as **7**.

![The general settings](../img/ajustes-general-noche.webp)

## Delete WooCommerce carts without activity

WooCommerce keeps by itself the saved cart of every customer with an account and the guest sessions, and it never deletes the saved cart. With this option, once a day (around 03:30):

- the **saved cart is emptied** for customers with an account who have not been active for the last **X days**;
- **guest sessions that expired more than X days ago** are deleted (WooCommerce already deletes expired ones, so there is rarely anything here).

**Never touched:** the carts the plugin is following (waiting, abandoned or in the email sequence), orders and customers. Customers without a last-activity date are skipped.

| Option | Initial value |
|---|---|
| **Delete WooCommerce carts without activity** switch | **On** in a new installation; **off** if you update from an earlier version (you turn it on). |
| Delete after (days without activity) | 30 (minimum 7; empty or 0 means 30) |

There is no preview of how many would be deleted. On a multisite network it only affects the current site, and the last activity of a customer is shared by the whole network.

## Recovery exclusions

If a cart or unpaid order contains an excluded product, it does not enter recovery.

- **Excluded products:** type the name and pick it from the list. For now the list is not filtered by what you type: look for it there.
- **Excluded taxonomy terms:** the same with product categories or tags.

With WPML or Polylang, translations are excluded too.

![The searches for excluded products and terms](../img/ajustes-exclusiones-dia.webp)

## The three emails

Each email (**Email 1**, **Email 2**, **Email 3**) is a folding block: open it to change it. It is turned on or off with its switch, and the label in its header says whether it is **Enabled** or **Disabled**.

| Option | What it does |
|---|---|
| Delay (minutes) | When it is sent, counted from **abandonment**, not from the previous email. If an email goes out late, the next one keeps the distance so they do not arrive one after another. |
| Discount type | **None**, **Percentage** or **Fixed cart discount**. |
| Discount amount | The percentage or the amount. |
| Minimum cart total | Only with a discount: if the cart is worth less, that email is not sent and reminders end. |

By default they are sent after 60 minutes, 24 hours (1440) and 48 hours (2880).

The minimum delay is 1 minute and the discount percentage does not go above 100.

Coupons are **single use**. If the customer buys or the cart is closed, unused ones go to the trash; those used in an order are kept.

![The block of one email open, with its delay and discount](../img/ajustes-email-noche.webp)

## Email texts

Each email has its own tab, with a **Subject** and **Body**; if the shop has several languages, each language has its own tab too. Customers get it in the language they were browsing in.

You can use these variables:

| Variable | Replaced with |
|---|---|
| `{customer_name}` | Customer name |
| `{site_name}` | Store name |
| `{cart_total}` | Cart total |
| `{coupon_code}` | Coupon code |
| `{coupon_label}` | Discount text |
| `{recovery_link}` | Link that recovers the cart |

The email adds the product table, the coupon (if any), the button to recover the cart and the unsubscribe link on its own.

**Reset to translated defaults** puts the original texts for that language in that email, after asking you. They stay when you press **Save changes**.

![The subject and body of each email](../img/ajustes-textos-dia.webp)

## Cleaning up old orders (WooCommerce)

This cleanup belongs to **WooCommerce**, not to the plugin: once a day it moves to the trash **pending**, **failed** and **cancelled** orders older than the period set. You edit the three periods in the **WooCommerce order cleanup periods** card, each with its own number and unit (days, weeks, months or years). They are **the same settings as in WooCommerce > Settings > Accounts & Privacy**: changing them here changes them there, and the other way round. An empty period turns that cleanup off. **They are saved apart**: change the numbers and press **Save periods** in that same card (no confirmation window). **Save changes** of the other settings never touches these periods.

If any period is empty, a notice appears with the **Activate 30 days** button, which fills in only the empty ones. Nothing is activated without your confirmation.

Bear in mind:

- It also affects old orders and orders that never went through the plugin. If you **lower** a period, WooCommerce may move many existing orders to the trash on its next pass.
- An order cancelled by hand is included even if it had been paid before.
- The trash empties itself (usually after 30 days) and the deletion is then permanent. If the trash is disabled on your site (`EMPTY_TRASH_DAYS` is 0), the card warns that WooCommerce would delete the orders permanently.
- The plugin never deletes orders. If WooCommerce moves to the trash the order of a cart the plugin is following, that cart does not change.

![The order cleanup periods, with their own button](../img/ajustes-plazos-noche.webp)
