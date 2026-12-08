# Settings

[← Back to the index](index.md)

Changes **are saved automatically**: there is no save button. Wait for the **Saved** message.

## General settings

| Option | What it does | Default |
|---|---|---|
| Mark cart as abandoned after (minutes) | Time with no activity before a cart counts as abandoned. | 60 |
| Delete data after (days) | How long old carts and plugin records are kept. | 90 |
| Coupon expiry (days) | How long the coupon and the recovery link are valid. | 7 |

For reference: 2 hours is 120 minutes, 1 day is 1440 and 10 days is 14400.

Minimums: 1 minute for abandonment and 1 day for the coupon; if you leave the field empty or enter less, the minimum is saved. For the cleanup, empty or 0 means **90 days**, and 1 to 6 are saved as **7**.

## Recovery exclusions

If a cart or unpaid order contains an excluded product, it does not enter recovery.

- **Excluded products:** type the name and pick it from the list.
- **Excluded taxonomy terms:** the same with product categories or tags.

With WPML or Polylang, translations are excluded too.

## The three emails

Each card (**Email 1**, **Email 2**, **Email 3**) is turned on or off with its switch.

| Option | What it does |
|---|---|
| Delay (minutes) | When it is sent, counted from **abandonment**, not from the previous email. If an email goes out late, the next one keeps the distance so they do not arrive one after another. |
| Discount type | **None**, **Percentage** or **Fixed cart discount**. |
| Discount amount | The percentage or the amount. |
| Minimum cart total | Only with a discount: if the cart is worth less, that email is not sent and reminders end. |

By default they are sent after 60 minutes, 24 hours (1440) and 48 hours (2880).

The minimum delay is 1 minute and the discount percentage does not go above 100.

Coupons are **single use**. If the customer buys or the cart is closed, unused ones go to the trash; those used in an order are kept.

## Email texts

Each language has its own tab, with a **Subject** and **Body** for each email. Customers get it in the language they were browsing in.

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

**Reset to translated defaults** brings back the original texts for that language.

## Cleaning up old orders (WooCommerce)

This cleanup belongs to **WooCommerce**, not to the plugin: once a day it moves to the trash **pending**, **failed** and **cancelled** orders older than the period set. At the top of this tab, the **WooCommerce order cleanup** line shows your current periods ("no period" if one is empty); **Change** takes you to the WooCommerce settings.

If any period is empty, a notice appears with the **Activate 30 days** button, which fills in only the empty ones. Nothing is activated without your confirmation.

Before you activate it, bear in mind:

- It also affects old orders and orders that never went through the plugin.
- An order cancelled by hand is included even if it had been paid before.
- The trash empties itself (usually after 30 days) and the deletion is then permanent.
