---
title: Installation and first steps
slug: installation-and-first-steps
description: Requirements, installation, activation and a first recovery test.
categoria: Cart Recovery
---

# Installation and first steps

## Requirements

- WordPress 6.7 or later.
- PHP 8.1 or later.
- WooCommerce 9.0 or later.

It works with both the classic checkout and the block checkout. With WPML or Polylang you can write the emails in each language.

## Install

1. In **Plugins → Add New → Upload Plugin**, choose the ZIP file.
2. Click **Install Now** and then **Activate**.
3. Go to **WooCommerce → Cart Recovery**. The first time you only see the license.
4. Paste your **Activation key** and click **Activate** (see [License](license.md)). **Carts** and **Settings** open.

Administrators and shop managers can use it.

## First steps

1. In [Settings](settings.md), decide after how many minutes a cart counts as abandoned.
2. Open the **Email 1**, **Email 2** and **Email 3** blocks and check them: when each one is sent and whether it has a discount.
3. Check the subject and body of each email, in every language of your store.
4. Exclude the products you do not want to send reminders about.
5. Run a test: add a product, type your email at checkout and leave without buying.

## Sending emails on time

Reminders use WooCommerce scheduled actions, which normally only run when someone visits the site. If your store gets little traffic, ask your hosting provider for a **server cron** every 5 minutes.

Also make sure your site sends email properly. An SMTP plugin helps keep messages out of spam.

## Updating

- Updates show up on the **Plugins** screen. You need an active license to install them.
- If you come from 0.2.8 or earlier, read [what's new](whats-new-1-1-0.md) first: the panel asks for a license.
- Back up your database before updating from a 0.1 version.
- After updating from 0.1, carts abandoned more than 30 days ago are still listed but get no emails.
