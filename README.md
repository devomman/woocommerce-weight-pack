# WooCommerce Weight Pack

WooCommerce Weight Pack adds a per-kilogram price to a product and labels that product's quantity as kilograms on the pages where customers see it.

The quantity field is the weight. The plugin does not read the shipping weight stored on the product. A quantity of `2` is shown as `× 2 Kg`.

## Requirements

- WordPress
- WooCommerce (active)
- PHP 7.4 or newer

## Installation

1. Install and activate WooCommerce.
2. Copy this plugin into its own directory:

   `wp-content/plugins/woocommerce-weight-pack/woocommerce-weight-pack.php`

   Cloning this repository into `wp-content/plugins/woocommerce-weight-pack` does the same thing.
3. In **Plugins**, activate **Woocommerce Weight Pack**.

WordPress also accepts the file directly in `wp-content/plugins/`. Keeping it in a directory matches the layout of this repository.

## Set a per-kilogram price

1. Open **Products → All Products** and edit a product.
2. Open the **Product data** box and stay on **General**.
3. Enter **Unit Price For /Kg**. Use the same decimal separator as your other WooCommerce prices.
4. Click **Update**.

The field is part of the classic product editor. If the new product editor is enabled and the field is missing, turn the new editor off for that product (the WooCommerce product editor setting) and edit it with the classic Product data box.

Clear the field and update the product to remove the per-kilogram label.

## Where the unit price is shown

When the field has a value:

| Screen | What changes |
| --- | --- |
| Shop and product pages | The price is shown as the unit price followed by `/Kg`. |
| Cart | The item price column uses the same unit price and `/Kg` suffix. |
| Checkout | The line quantity is labeled in kilograms, for example `× 1.5 Kg`. |
| My Account → Orders | The order line quantity uses the same kilogram label. |
| Order emails | The emailed line quantity uses the same kilogram label. |

An empty unit price leaves WooCommerce's normal price and quantity text in place.

## Translations and WPML

Customer-facing strings use the `cfwc_up_kg` text domain.

On a site running WooCommerce Multilingual, the plugin locks the `unit_price` field (`wcml_js_lock_fields_ids`). In WPML → Custom fields, set `unit_price` to **Copy** so every translation keeps the original product's unit price.

## Check PHP syntax

GitHub Actions runs `php -l` on every PHP file under PHP 7.4, 8.2, 8.3, and 8.4. The same check locally:

```bash
find . -path './vendor' -prune -o -name '*.php' -print0 | xargs -0 -n1 php -l
```
