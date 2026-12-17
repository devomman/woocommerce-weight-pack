<?php
/**
 * Plugin Name: Woocommerce Weight Pack
 * Plugin URI: https://github.com/omman/woocommerce-weight-pack
 * Description: Woocommerce Weight Pack For KG, Support For All the pages Ex, Shop, Cart, Checkout, Review, My Account, Email.
 * Version: 1.0
 * Author: Muhmmad Omman Parvez (devomman)
 * Author URI: https://github.com/omman/
 * Requires at least: 6.5
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * Tested up to: 7.2
 * WC requires at least: 8.2
 * WC tested up to: 11.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Set Per KG Or Box Create a Custom field from "Add New Custom Field:" "unit_price" = Custom Price For this Level
/**
* Displays the custom text field input field in the WooCommerce product data meta box
*/
function cfwc_up_kg_create_custom_field() {
$args = array(
'id' => 'unit_price',
'label' => __( 'Unit Price For /Kg', 'cfwc_up_kg' ),
'class' => 'cfwc-up-kg-custom-field',
'desc_tip' => true,
'description' => __( 'Enter the Product Unit Price For /Kg ', 'cfwc_up_kg' ),
);
woocommerce_wp_text_input( $args );
}
add_action( 'woocommerce_product_options_general_product_data', 'cfwc_up_kg_create_custom_field' );
/**
 * Saves the unit price onto the product object WooCommerce is about to store.
 *
 * The classic product meta box already verified the request before this runs.
 * Checking the nonce and capability again keeps the callback safe if another
 * caller fires the hook. The field is written onto that same product object
 * so a second product save cannot clobber the rest of the edit.
 *
 * @param WC_Product $product Product being saved.
 */
function cfwc_up_kg_save_custom_field( $product ) {
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}

	if ( ! $product instanceof WC_Product ) {
		return;
	}

	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonce values are verified, not sanitized.
	$nonce = isset( $_POST['woocommerce_meta_nonce'] ) ? wp_unslash( $_POST['woocommerce_meta_nonce'] ) : '';
	if ( ! is_string( $nonce ) || ! wp_verify_nonce( $nonce, 'woocommerce_save_data' ) ) {
		return;
	}

	if ( ! current_user_can( 'edit_post', $product->get_id() ) ) {
		return;
	}

	// Quick edit, imports, and the block product editor do not post this field.
	// Leaving it unset must not erase a price that was saved earlier.
	if ( ! isset( $_POST['unit_price'] ) || is_array( $_POST['unit_price'] ) ) {
		return;
	}

	$raw = trim( (string) wc_clean( wp_unslash( $_POST['unit_price'] ) ) );
	if ( '' === $raw ) {
		$product->delete_meta_data( 'unit_price' );
		return;
	}

	// Digits and the store's price separators only. Anything else (HTML that
	// survived cleaning, letters, a leading minus) keeps the previously saved price.
	$thousand    = function_exists( 'wc_get_price_thousand_separator' ) ? (string) wc_get_price_thousand_separator() : ',';
	$decimal_sep = function_exists( 'wc_get_price_decimal_separator' ) ? (string) wc_get_price_decimal_separator() : '.';
	$allowed     = preg_quote( $thousand, '/' ) . preg_quote( $decimal_sep, '/' );
	if ( ! preg_match( '/^[0-9' . $allowed . '\s]+$/u', $raw ) ) {
		return;
	}

	$decimal = wc_format_decimal( $raw );
	if ( '' === $decimal || ! is_numeric( $decimal ) || (float) $decimal < 0 ) {
		return;
	}

	$product->update_meta_data( 'unit_price', $decimal );
}
add_action( 'woocommerce_admin_process_product_object', 'cfwc_up_kg_save_custom_field' );

// Change the shop / product prices if a unit_price is set
function qtf_change_product_html( $price_html, $product ) {
  $unit_price = get_post_meta( $product->id, 'unit_price', true );
  if ( ! empty( $unit_price ) ) {
    $price_html = '<span class="amount">' . wc_price( $unit_price ) . ' /Kg </span>'; 
  }
  return $price_html;
}
add_filter( 'woocommerce_get_price_html', 'qtf_change_product_html', 10, 2 );
// For Variationn Price Not Test If Need This Code Enable
// add_filter( 'woocommerce_get_variation_price_html', 'qtf_change_product_html', 10, 2 );

// Change the cart prices if a unit_price is set
function qtf_change_product_price_cart( $price, $cart_item, $cart_item_key ) {
  $unit_price = get_post_meta( $cart_item['product_id'], 'unit_price', true );
  if ( ! empty( $unit_price ) ) {
    $price = wc_price( $unit_price ) . ' /Kg '; 
  }
  return $price;
} 
add_filter( 'woocommerce_cart_item_price', 'qtf_change_product_price_cart', 10, 3 );

// Change the checkput prices with $unit_price kg amount
function qtf_change_checkout_review ( $quantity, $cart_item, $cart_item_key ) {
  $product_id = isset( $cart_item['product_id'] ) ? absint( $cart_item['product_id'] ) : 0;
  $unit_price = $product_id ? get_post_meta( $product_id, 'unit_price', true ) : '';
  if ( is_scalar( $unit_price ) && '' !== (string) $unit_price ) {
	$ordered_qty = isset( $cart_item['quantity'] ) ? $cart_item['quantity'] : '';
	$unit_price = ' <strong class="product-quantity">' . sprintf( '&times; %s', esc_html( $ordered_qty ) ) . ' Kg </strong>';
	return $unit_price;
  }
 return $quantity;
}
add_filter( 'woocommerce_checkout_cart_item_quantity', 'qtf_change_checkout_review', 10, 3 );


// Change the My account woocommerce_order_item_quantity_html 
function qtf_change_filter_woocommerce_order_item_quantity_html( $item_qty, $item ) { 
  $product_id = isset( $item['product_id'] ) ? absint( $item['product_id'] ) : 0;
  $unit_price = $product_id ? get_post_meta( $product_id, 'unit_price', true ) : '';
  if ( is_scalar( $unit_price ) && '' !== (string) $unit_price ) {
  $ordered_qty = isset( $item['quantity'] ) ? $item['quantity'] : '';
  $unit_price = ' <strong class="product-quantity">' . sprintf( '&times; %s', esc_html( $ordered_qty ) ) . ' Kg </strong>';
  return $unit_price;
  }
  return $item_qty; 
} 
add_filter( 'woocommerce_order_item_quantity_html', 'qtf_change_filter_woocommerce_order_item_quantity_html', 10, 2 ); 


// Change the Email Order woocommerce_email_order_item_quantity callback 
function qtf_change_filter_woocommerce_email_order_item_quantity( $item_qty, $item ) { 
  $product_id = isset( $item['product_id'] ) ? absint( $item['product_id'] ) : 0;
  $unit_price = $product_id ? get_post_meta( $product_id, 'unit_price', true ) : '';
  if ( is_scalar( $unit_price ) && '' !== (string) $unit_price ) {
  $ordered_qty = isset( $item['quantity'] ) ? $item['quantity'] : '';
  $unit_price = ' <strong class="product-quantity">' . sprintf( '&times; %s', esc_html( $ordered_qty ) ) . ' Kg </strong>';
  return $unit_price;
  }
  return $item_qty; 
}
add_filter( 'woocommerce_email_order_item_quantity', 'qtf_change_filter_woocommerce_email_order_item_quantity', 10, 2 ); 


// Translation - Add Wpml Lock Field and select copy in custom field type so that it synchornize
add_filter( 'wcml_js_lock_fields_ids', 'add_js_lock_fields_unit_price' );
function add_js_lock_fields_unit_price( $ids ){
    $ids[] = 'unit_price';
    return $ids;
}

