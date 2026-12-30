---
title: Questions and common problems
slug: common-questions
description: What to check when carts are not saved, emails do not arrive or something looks off.
categoria: Cart Recovery
---

# Questions and common problems

## No carts are being saved

Check that an email was typed at checkout, that the product is not in [the exclusions](settings.md) and that this email has not unsubscribed. Try another email.

## The cart does not become Abandoned

Not enough time has passed (it is checked every 15 minutes) or scheduled actions are not running. Click **Run now** in [Carts](carts.md).

## Emails arrive late or not at all

Scheduled actions depend on visits to the site. Ask for a server cron (see [Installation](installation-and-first-steps.md)).

## The customer does not receive the email

Open **View email details** in the cart's record and look for an error. If it shows as sent, the problem is with your site's email or the spam folder.

## A reminder was not sent

It may be turned off, or it has a discount and the cart does not reach the **Minimum cart total**.

## The link in the email does nothing

The link has expired (see **Coupon expiry (days)**) or the cart has already been recovered.

## A product is missing after recovery

It was deleted, sold out, or the booking date is already taken. The rest of the cart is recovered and the customer sees a notice with links to what is missing.

## Is the customer's current cart emptied?

No. What is missing is added, without duplicates.

## Someone who had already bought received a reminder

Check the order status: pending and failed do not count as a purchase. A guest who bought with a different email cannot be detected.

## No emails go out for old carts

Carts abandoned more than 30 days ago get no reminders.

## Does the plugin delete orders?

No. Deleting a cart only removes the plugin's record. The cleanup of old orders belongs to WooCommerce and only works if you activate it (see [Settings](settings.md)).

## What happens when a customer unsubscribes?

The link asks whether they want to stop receiving reminders. Once confirmed, the cart is closed. If the request fails, they see an error page asking them to try again.

## After moving the site, the data can no longer be read

Encryption depends on the security keys in `wp-config.php`. If they change, stored data cannot be recovered: keep the original ones when you migrate.

## I can only see the license

The panel is locked: the license is not activated yet, has expired or was deactivated. Cart capture and emails keep working. What to do in each case: [License](license.md).

## Before asking for help

Have ready the versions of the plugin, WooCommerce, WordPress and PHP, whether you use the classic or the block checkout, and a screenshot of the affected cart's record. We will never ask you for passwords. Write to us from [Support](https://22mw.online/soporte/#/create).
