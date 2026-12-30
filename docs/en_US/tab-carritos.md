# Carts

[← Back to the index](index.md)

Here you see the results and every saved cart.

## The figures

| Figure | What it counts |
|---|---|
| Abandoned carts | Carts marked as abandoned. |
| Recovery clicks | Clicks on the link in the emails. |
| Recovered carts | Carts that ended in a purchase. |
| Recovery rate | Percentage of recovered carts. |
| Recovered revenue | What was actually paid, after discounts. |
| Emails sent | Reminders sent. |

<!-- captura: carritos-cifras · The figures and the task blocks of the Carts section -->

## Actions

- **Run now:** checks abandoned carts and unpaid orders right away, and sends the emails that are due. Handy for testing.
- **Import unpaid orders:** adds pending and failed orders, including old ones. **Those customers may receive emails.** When it finishes, it tells you how many it reviewed, imported and skipped. It reviews up to 200 per click.
- **Deleting several at once:** tick each cart's box (or **Select all**), choose **Delete** in **Bulk actions** and click **Apply**. It asks you to confirm.

A deleted cart gets no more emails. If it came from an order, **the order is left untouched** and is not imported again.

<!-- captura: carritos-borrar · The question before deleting the ticked carts -->

## Sorting and changing the view

Choose **Sort by** and **View** (**Cards** or **List**): the list changes as soon as you choose. The view is remembered. The list is split into pages of 20 carts; the page numbers are under the list. When sorting by status, **Waiting** carts come last.

<!-- captura: carritos-lista · The carts in the List view -->

## A cart's record

It shows the customer, the total, where it comes from (**Captured** at checkout or **Imported** from an order), the dates, the **Next email**, the linked order and the last sending error, if there was one.

- **View email details:** shows what happened with each reminder: whether it was sent, when, whether it was clicked and which coupon it had. In the **List** view it also opens the cart's data under its row.
- **Copy URL:** copies the recovery link of that email, to test it or send it yourself.
- **Delete:** removes that cart, after asking you.

<!-- captura: carritos-ficha · The record of a cart with its email details open -->

## Statuses

| Status | What it means |
|---|---|
| Waiting | Saved; the customer may still be shopping. Nothing is sent and it does not count in the figures. Becomes Abandoned when the time is up. |
| Abandoned | Receiving reminders. |
| Clicked | Clicked the link but has not bought. Reminders carry on. |
| Recovered | Bought, with or without the link. |
| Closed | Ended without being recovered. The record gives the reason. |

## Closing reasons

| Reason | What happened |
|---|---|
| Bought before abandoning | Bought before the cart was marked as abandoned. |
| Bought part of the cart | Bought part of it and there are no reminders left. |
| Customer unsubscribed | Asked to receive no more. |
| Email could not be sent (3 attempts) | Check your site's email. |
| Cart cannot be recovered | It cannot be rebuilt. |
