---
name: ast-pro-shipment-tracking
description: Manage WooCommerce shipment tracking with AST PRO. Use to find orders waiting to ship, to add, check, correct or remove tracking numbers, or to report what shipped and by which carrier.
---

# AST PRO shipment tracking

AST PRO stores the carrier, tracking number and shipped date on WooCommerce orders. Use its tools for the work below. Tool names may carry a prefix, for example `ast-pro-get-tracking`.

| Tool | Use it to | Changes the order |
|---|---|---|
| `get-tracking` | See the tracking on one order | No |
| `get-orders-missing-tracking` | List orders waiting to ship that have no tracking | No |
| `get-shipments` | List and count orders that have tracking, by carrier or date | No |
| `add-tracking` | Add a tracking number to an order | Yes |
| `delete-tracking` | Remove a tracking number from an order | Yes |

Use the order number the way the store shows it. If a tool is not available, the connection may be read-only or may not include it. Say so and do not look for another way to make the change.

## Add tracking

1. Get the order number, carrier and tracking number. Ask for anything missing. Never guess a carrier or make up a number.
2. Check the order with `get-tracking`. If it already has tracking, ask whether the new number is an extra shipment or a correction.
3. Decide whether the customer should be told now:
   - `mark_shipped: true` moves the order to its shipped status, which emails the customer. If the order is already shipped, the email is sent again. Use it only when the person asks for this.
   - `mark_shipped: false` saves the tracking and leaves the order status alone.
   - Leave it out to follow the store's own setting. The store may then mark the order as shipped and email the customer.
4. Call `add-tracking`. The shipped date is today unless you give `date_shipped` as YYYY-MM-DD.
5. Report the order number, carrier, tracking number and the order status that came back.

For several orders, show the full list of order numbers, carriers and tracking numbers and get a yes before you start. Add them one at a time, then list any that failed and why.

## Correct a wrong tracking number

1. Use `get-tracking` to find the wrong entry.
2. Confirm the old and new numbers with the person.
3. Ask whether the customer should get a new email with the correct number.
4. Remove the wrong entry with `delete-tracking`, giving its tracking number. Do this first, so a new email does not include it.
5. Add the correct number with `add-tracking`. Set `mark_shipped` to `true` to send the email, or `false` to send nothing.
6. If adding fails, say that the order now has no correct tracking, and fix that before anything else.

## Remove tracking

- Always confirm the order and tracking number first. A removed entry cannot be restored, only added again.
- If the order has more than one shipment, say which one by tracking number.
- Removing tracking does not change the order status or tell the customer. Mention this if the order is still marked as shipped.

## Find orders waiting to ship

- Use `get-orders-missing-tracking`. It looks at the order statuses chosen for the store's Fulfillment page.
- It returns 20 orders unless you set `limit` (up to 100). Use `page` to see more.
- `count` is the number on that page, not the total. Keep paging before you give a total.

## Report on shipments

- Use `get-shipments` with `carrier`, `shipped_after` and `shipped_before`. Dates are YYYY-MM-DD, and both days are included.
- For totals, use `total_orders`, `total_shipments` and `carriers`. One order can have several shipments.
- Say which dates and carrier the numbers cover.

Both lists check the store's 2,000 most recent orders. If the result has a `note`, pass it on: the answer may not cover older orders.

## When a tool returns an error

| Error | What to do |
|---|---|
| No order was found | Check the order number with the person. |
| No shipping carrier with that name | Ask for the exact name shown under Shipping Carriers in AST PRO. |
| That tracking number is already on this order | Nothing to add. Show the existing tracking. |
| The shipped date could not be understood | Send the date again as YYYY-MM-DD. |
| This order has several shipments | Ask which tracking number to remove. |
| This connection is not allowed | Tell the person that the connection needs permission for orders. |

## What these tools cannot do

Send the person to the WordPress admin for these:

- Shipping only some of an order's items: **WooCommerce > Fulfillment**, or the order's own page.
- Importing tracking from a CSV file or FTP, adding carriers, or changing emails and settings: **WooCommerce > Shipment Tracking**.

These tools record that a parcel was sent. They do not show where it is now. For that, share the `tracking_link` from `get-tracking`.
