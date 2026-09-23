# WooCommerce Lease & Purchase Pricing

Adds unlimited lease/purchase pricing rows to WooCommerce simple products, so a single product can be bought outright or rented over a chosen number of months — with the correct price, description, and order records following through cart, checkout, and order history automatically.

- **Version:** 1.0.0
- **Author:** Mahbubur Rahman
- **Requires:** WordPress, WooCommerce (active)
- **Text Domain:** `woocommerce-lease-purchase-pricing`

## What it does

- Adds a **Lease Pricing** tab to the WooCommerce Product Data panel (simple products only) where you define any number of rental terms — months, regular price, discount price, description, and an enabled/disabled toggle.
- On the single product page, renders a pricing box letting the customer choose **Purchase** (the product's own live WooCommerce price/sale price) or one of the enabled **Rent** terms. The Add to Cart button label and price update live as the customer switches options.
- Applies the selected option's price to the cart item at calculation time (coupons, taxes, and shipping all run against the correct price) without ever touching the underlying product's stored price.
- Copies the selected pricing option onto the order line item as readable meta, so it shows automatically on the admin Edit Order screen, the customer's My Account order view, the Thank You page, and order emails.
- Adds a **My Rentals** tab under My Account listing the customer's own rented products across all their orders.
- Adds a **WooCommerce → Lease Orders** admin page listing every rented line item across all orders, with search and pagination.
- Registers a `[wclp_price_box]` shortcode: a standalone, self-contained price box (Dutch-language "Huurprijs / Koopprijs" style) with month-term pills, standard bullet points, a "Direct bestellen" (order now) button, and an "Offerte aanvragen" (request quote) action that can open an Elementor Pro popup or fall back to a `mailto:` link.
- Optionally shows a fixed set of "standard bullet points" beneath the pricing box on the product page (toggle per product; copy is shared/hardcoded across all products).

## How it works

### Data model

Each product stores its lease pricing rows as a single serialized array in post meta:

- `_wc_lease_pricing` — array of rows, each: `type` (always `rent`), `months`, `regular_price`, `discount_price`, `description`, `enabled` (`yes`/`no`).
- `_wclp_show_bullet_points` — `yes`/`no`, controls whether the fixed bullet list renders on the product page.

There is no configurable "Purchase" row anymore — Purchase is synthesized on the fly from the product's own regular/sale price (`WCLP_Frontend::get_purchase_row()`), so it always reflects the product's actual current price.

### Selection flow

1. The product page renders one radio per enabled pricing option (Purchase + each enabled Rent row), plus a hidden `wclp_pricing_option` field holding the selected row's index. `assets/js/frontend.js` keeps the hidden field and button text in sync as the customer picks an option.
2. `WCLP_Cart::add_cart_item_data()` reads `wclp_pricing_option` on add-to-cart and attaches the chosen row's data to the cart item (skipped entirely for `purchase`, which is a sentinel for "use the product's normal WooCommerce price").
3. `WCLP_Cart::apply_cart_item_price()` overrides the cart item's in-memory price on every totals calculation (cart, checkout, order review, AJAX cart-fragment refresh) using the row's discount price (or regular price if no discount).
4. `WCLP_Order::add_order_item_meta()` copies the pricing data onto the order line item at checkout, both as hidden `_wclp_*` meta (for programmatic lookups) and as human-readable meta WooCommerce displays automatically.

### Rentals queries

`WCLP_Rentals` is the shared data-access helper: it queries WooCommerce's own `woocommerce_order_items` / `woocommerce_order_itemmeta` tables directly for line items with `_wclp_pricing_type = rent` (no custom table, HPOS-safe), and hydrates each row into an order + display fields. Both the admin **Lease Orders** list table and the customer-facing **My Rentals** tab consume this same helper.

## File structure

```
woocommerce-lease-purchase-pricing.php        Plugin bootstrap: constants, activation/deactivation hooks
includes/
  class-wclp-plugin.php                       Singleton bootstrap; loads includes, checks WooCommerce is active
  class-wclp-install.php                      Registers/flushes the "my-rentals" rewrite endpoint on (de)activation
  class-wclp-rentals.php                      Shared query/hydration helper for rented order items
  class-wclp-frontend.php                     Renders the pricing box, bullet points, hidden field, and button text on the product page
  class-wclp-cart.php                         Attaches selected pricing to cart items and overrides cart item price
  class-wclp-order.php                        Copies selected pricing onto order line item meta at checkout
  class-wclp-my-account.php                   "My Rentals" My Account tab/endpoint
  class-wclp-price-box-shortcode.php          [wclp_price_box] shortcode implementation
  admin/
    class-wclp-admin-product.php              "Lease Pricing" Product Data tab: renders/saves pricing rows + bullet point toggle
    class-wclp-admin-lease-orders.php         WooCommerce → Lease Orders admin submenu page
    class-wclp-lease-orders-list-table.php    WP_List_Table listing all rented line items
assets/
  css/admin.css                               Lease Pricing tab table styling
  css/frontend.css                            Product page pricing box styling
  css/account.css                             My Rentals table styling
  js/admin.js                                 Lease Pricing repeater (add/remove rows)
  js/frontend.js                              Keeps hidden field + Add to Cart button in sync with the selected option
```

## Key hooks used

| Hook | Purpose |
|---|---|
| `woocommerce_product_data_tabs` / `woocommerce_product_data_panels` | Registers the Lease Pricing tab |
| `woocommerce_process_product_meta` | Saves pricing rows on product save |
| `woocommerce_single_product_summary` | Renders the pricing box and bullet points |
| `woocommerce_before_add_to_cart_button` | Renders the hidden selected-option field |
| `woocommerce_add_cart_item_data` | Attaches selected pricing to the cart item |
| `woocommerce_before_calculate_totals` | Overrides the cart item price |
| `woocommerce_get_item_data` | Displays the selected option on cart/checkout |
| `woocommerce_checkout_create_order_line_item` | Copies pricing onto the order line item |
| `woocommerce_account_menu_items` / `woocommerce_account_{endpoint}_endpoint` | "My Rentals" My Account tab |
| `admin_menu` | "Lease Orders" admin submenu |

## Shortcode: `[wclp_price_box]`

Renders a self-contained pricing box for the current product (reuses the same Lease Pricing rows configured in the admin tab).

```
[wclp_price_box]
[wclp_price_box popup_id="2278"]
```

- `popup_id` (optional) — ID of an Elementor Pro Popup template to open when "Offerte aanvragen" is clicked; falls back to a `mailto:` link (to the site's admin email) if omitted or Elementor Pro isn't active.
- Falls back to the current post ID if `$product` isn't set (useful inside Elementor Theme Builder widgets).
- Outputs nothing (an HTML comment) if the product has no enabled Lease Pricing rows.

## Notes

- The Lease Pricing tab only applies to **simple** products; switching a product away from `simple` clears its pricing rows and bullet-point toggle on save.
- A pricing row with no regular price entered is treated as empty and dropped on save.
- The bullet points list is fixed, translatable copy shared across every product (`WCLP_Admin_Product::get_bullet_points()`) — only the per-product toggle is configurable.
- All rental order queries read directly from WooCommerce's native order item tables — no custom database table is created, and it works with both HPOS and legacy post-based order storage.
