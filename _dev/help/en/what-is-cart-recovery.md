---
title: Cart Recovery
slug: what-is-cart-recovery
description: What Cart Recovery does, how it recovers an abandoned cart and what data it stores.
categoria: Cart Recovery
---

# Cart Recovery

It saves the cart of anyone who types their email at checkout and does not buy, sends them up to 3 reminders with a link that brings the cart back (with a coupon, if you like) and stops as soon as they buy.

You will find it under **WooCommerce → Cart Recovery**. The menu on the left leads to its three sections: **Carts**, **Settings** and **License**. It is folded, so you only see the icons: it opens when you move the mouse over it, and the button at the top keeps it open.

![The plugin menu open, with its three sections](../img/general-menu-dia.webp)

## Guides

| Guide | What for |
|---|---|
| [Installation and first steps](installation-and-first-steps.md) | Install, activate the license and run the first test |
| [Carts](carts.md) | The figures, the list and what you can do with each cart |
| [Settings](settings.md) | Times, exclusions, the three emails and the cleanup |
| [License](license.md) | Activate the key, update and move to another site |
| [Questions and common problems](common-questions.md) | What to check when something does not go as expected |
| [What's new in 1.1.0](whats-new-1-1-0.md) | What changes if you come from an earlier version |

## How it works

1. **Capture.** The customer adds products and types their email at checkout (or is already logged in). The cart is saved with its sizes, colours and extras.
2. **Abandonment.** If the time you set goes by with no activity, the cart becomes **Abandoned**. This is checked every 15 minutes.
3. **Reminders.** The emails you have enabled are sent, each one at its own time.
4. **Recovery.** The link in the email brings back the cart, applies the coupon and takes the customer to checkout.
5. **End.** If they buy, they get no more emails.

## What happens when the customer buys

**Processing**, **Completed** and **On hold** orders count. Pending, failed and cancelled orders do not.

| What they bought | What happens |
|---|---|
| The whole cart | The cart is **Recovered**. No more emails, and its unused coupons go to the trash. |
| Part of it, and what is left is worth 10 or more | 24 hours later they get one last email, without a coupon, with what is left. |
| Part of it, and what is left is worth less than 10 | The cart is closed with no more emails. |
| Different products | It does not count: reminders carry on. |

A guest who buys with **a different email** cannot be detected.

## Unpaid orders

**Pending** and **Failed** orders also enter recovery:

- **Automatically:** every 15 minutes, orders created after the plugin was installed or updated are added.
- **By hand:** **Import unpaid orders** also adds older ones.

The plugin **never deletes an order** or changes its status.

## Privacy

- Email, name, language, cart contents and dates are stored. The email and the cart are encrypted.
- Everything is deleted automatically after 90 days (you can change this).
- Every email has a link to stop receiving them.
- Customers can ask for their data, or for it to be erased, with the WordPress privacy tools.
