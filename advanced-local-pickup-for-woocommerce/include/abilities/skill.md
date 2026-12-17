---
name: advanced-local-pickup-local-pickup
description: See local pickup activity on a WooCommerce store with Advanced Local Pickup for WooCommerce. Use to see what is waiting for pickup, list pickup orders and locations, check one order's pickup details and read the pickup settings. Changing orders or settings belongs to Advanced Local Pickup PRO.
---

# Advanced Local Pickup for WooCommerce

Advanced Local Pickup for WooCommerce lets customers collect orders from the store's pickup location, with a Ready for Pickup and Picked Up workflow. Use its tools for the work below. Tool names may carry a prefix, for example `advanced-local-pickup-list-pickup-orders`. All of this plugin's tools are view-only.

| Tool | Use it to | Changes anything |
|---|---|---|
| `get-pickup-summary` | See headline counts of pickup orders by status | No |
| `list-pickup-orders` | List pickup orders, filtered by status | No |
| `get-order-pickup-details` | See one order's pickup location and status | No |
| `list-pickup-locations` | See the pickup location, its hours and options | No |
| `get-pickup-settings` | See the pickup settings and their current values | No |

If a tool is not available, the connection may be read-only or may not include it. Say so and do not look for another way to make the change. If names, emails or phone numbers come back as `[masked]`, the connection hides customer data. Say so, and do not try to work around it.

## How a pickup order moves

A local pickup order goes Processing → **Ready for Pickup** → **Picked Up**. The store moves orders between statuses from the WordPress admin; this plugin registers no tools that change anything. Marking orders ready or picked up over MCP, and changing settings over MCP, belong to Advanced Local Pickup PRO.

## When a tool returns an error

| Error | What to do |
|---|---|
| This tool requires store-manager access | The agent's permissions do not cover this tool, or the connected account is not a store manager. Tell the person. |
| This order does not use local pickup | The order ships; the pickup tools do not apply to it. |

## What these tools cannot do

Send the person to **WooCommerce > Local Pickup** in the WordPress admin for these:

- Marking an order Ready for Pickup or Picked Up: the order list (or Advanced Local Pickup PRO for the MCP tools).
- Changing any pickup setting, or the pickup location and its hours: the Settings and Pickup Location tabs.
- Editing the text or design of the status emails: the email settings.
- Refunding, cancelling or deleting orders: the WooCommerce Edit Order page.
