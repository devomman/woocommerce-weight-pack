<?php
/**
 * Plugin Name: Woocommerce Weight Pack
 * Plugin URI: https://github.com/omman/woocommerce-weight-pack
 * Description: Woocommerce Weight Pack For KG, Support For All the pages Ex, Shop, Cart, Checkout, Review, My Account, Email.
 * Version: 1.0
 * Author: Muhmmad Omman Parvez (devomman)
 * Author URI: https://github.com/omman/
 */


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
'description' => __( 'Enter the Product Unit Price For /Kg ', 'ctwc_up_kg' ),
);
woocommerce_wp_text_input( $args );
}
add_action( 'woocommerce_product_options_general_product_data', 'cfwc_up_kg_create_custom_field' );
/**
* Saves the custom field data to product meta data
*/
function cfwc_up_kg_save_custom_field( $post_id ) {
$product = wc_get_product( $post_id );
$title = isset( $_POST['unit_price'] ) ? $_POST['unit_price'] : '';
$product->update_meta_data( 'unit_price', sanitize_text_field( $title ) );
$product->save();
}
add_action( 'woocommerce_process_product_meta', 'cfwc_up_kg_save_custom_field' );

// Change the shop / product prices if a unit_price is set
function qtf_change_product_html( $price_html, $product ) {
  $unit_price = qtf_get_product_unit_price( $product );
  if ( '' !== $unit_price ) {
    $price_html = '<span class="amount">' . wc_price( $unit_price ) . ' /Kg </span>';
  }
  return $price_html;
}
add_filter( 'woocommerce_get_price_html', 'qtf_change_product_html', 10, 2 );
// For Variationn Price Not Test If Need This Code Enable
// add_filter( 'woocommerce_get_variation_price_html', 'qtf_change_product_html', 10, 2 );

// Change the cart prices if a unit_price is set
function qtf_change_product_price_cart( $price, $cart_item, $cart_item_key ) {
  $product = ( isset( $cart_item['data'] ) && $cart_item['data'] instanceof WC_Product ) ? $cart_item['data'] : null;
  $unit_price = qtf_get_product_unit_price( $product );
  if ( '' === $unit_price && ! empty( $cart_item['product_id'] ) && function_exists( 'wc_get_product' ) ) {
    $unit_price = qtf_get_product_unit_price( wc_get_product( $cart_item['product_id'] ) );
  }
  if ( '' !== $unit_price ) {
    $price = wc_price( $unit_price ) . ' /Kg ';
  }
  return $price;
} 
add_filter( 'woocommerce_cart_item_price', 'qtf_change_product_price_cart', 10, 3 );

// Change the checkput prices with $unit_price kg amount
function qtf_change_checkout_review ( $quantity, $cart_item, $cart_item_key ) {
  $unit_price = get_post_meta( $cart_item['product_id'], 'unit_price', true );
  if ( ! empty( $unit_price ) ) {
	$unit_price = ' <strong class="product-quantity">' . sprintf( '&times; %s', $cart_item['quantity'] ) . ' Kg </strong>';
	return $unit_price;
  }
 return $quantity;
}
add_filter( 'woocommerce_checkout_cart_item_quantity', 'qtf_change_checkout_review', 10, 3 );


// Change the My account woocommerce_order_item_quantity_html 
function qtf_change_filter_woocommerce_order_item_quantity_html( $item_qty, $item ) { 
  $unit_price = get_post_meta( $item['product_id'], 'unit_price', true );
  if ( ! empty( $unit_price ) ) {
  $unit_price = ' <strong class="product-quantity">' . sprintf( '&times; %s', $item['quantity'] ) . ' Kg </strong>';
  return $unit_price;
  }
  return $item_qty; 
} 
add_filter( 'woocommerce_order_item_quantity_html', 'qtf_change_filter_woocommerce_order_item_quantity_html', 10, 2 ); 


// Change the Email Order woocommerce_email_order_item_quantity callback 
function qtf_change_filter_woocommerce_email_order_item_quantity( $item_qty, $item ) { 
  $unit_price = get_post_meta( $item['product_id'], 'unit_price', true );
  if ( ! empty( $unit_price ) ) {
  $unit_price = ' <strong class="product-quantity">' . sprintf( '&times; %s', $item['quantity'] ) . ' Kg </strong>';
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

/**
 * Numeric per-kilogram price for a product, or an empty string when unset.
 *
 * Variations use their own unit price when one is stored and otherwise inherit
 * the parent product. Product data is read through getters because the id
 * property is protected and its legacy magic getter is deprecated.
 *
 * @param mixed $product Product object.
 * @return string
 */
function qtf_get_product_unit_price( $product ) {
	if ( ! $product instanceof WC_Product ) {
		return '';
	}

	$unit_price = qtf_normalize_unit_price( $product->get_meta( 'unit_price', true ) );
	if ( '' !== $unit_price ) {
		return $unit_price;
	}

	if ( $product->is_type( 'variation' ) && function_exists( 'wc_get_product' ) ) {
		$parent_id = $product->get_parent_id();
		$parent    = $parent_id ? wc_get_product( $parent_id ) : null;
		if ( $parent instanceof WC_Product ) {
			return qtf_normalize_unit_price( $parent->get_meta( 'unit_price', true ) );
		}
	}

	return '';
}

/**
 * @param mixed $value Raw meta value.
 * @return string Normalized price, or an empty string when the value cannot be charged.
 */
function qtf_normalize_unit_price( $value ) {
	if ( is_string( $value ) ) {
		$value = trim( $value );
	}
	if ( ! is_numeric( $value ) || (float) $value < 0 ) {
		return '';
	}
	return (string) $value;
}

/**
 * Charge the per-kilogram price shown in the shop and cart.
 *
 * Price HTML was replaced with unit_price, but line totals still multiplied
 * the product's regular or sale price by quantity.
 *
 * @param WC_Cart $cart Cart being totaled.
 */
function qtf_apply_unit_price_to_cart( $cart ) {
	if ( ! $cart instanceof WC_Cart ) {
		return;
	}

	// set_price() can cause calculate_totals() to run this hook again.
	static $running = false;
	if ( $running ) {
		return;
	}

	$running = true;
	try {
		foreach ( $cart->get_cart() as $cart_item ) {
			if ( empty( $cart_item['data'] ) || ! $cart_item['data'] instanceof WC_Product ) {
				continue;
			}
			$unit_price = qtf_get_product_unit_price( $cart_item['data'] );
			if ( '' === $unit_price ) {
				continue;
			}
			$cart_item['data']->set_price( $unit_price );
		}
	} finally {
		$running = false;
	}
}
add_action( 'woocommerce_before_calculate_totals', 'qtf_apply_unit_price_to_cart', 20 );

/**
 * Orders are read through WooCommerce order-item objects, and the unit price
 * is product meta, so High-Performance Order Storage does not change this plugin.
 */
function qtf_declare_woocommerce_feature_compatibility() {
	if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
	}
}
add_action( 'before_woocommerce_init', 'qtf_declare_woocommerce_feature_compatibility' );

