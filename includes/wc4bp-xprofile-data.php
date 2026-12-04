<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function wc4bp_xprofile_conditional_visibility_enabled( $object_id, $object_type ) {
	$enabled = bp_xprofile_get_meta( $object_id, $object_type, 'bf_xprofile_conditional_visibility_enabled' );

	return $enabled == '1';
}

function wc4bp_xprofile_conditional_visibility_products( $object_id, $object_type, $default = false ) {
	$product_ids = bp_xprofile_get_meta( $object_id, $object_type, 'bf_xprofile_conditional_visibility_products' );
	if ( empty( $product_ids ) ) {
		return $default;
	}

	return explode( ',', $product_ids );
}

function wc4bp_xprofile_conditional_visibility_categories( $object_id, $object_type, $default = false ) {
	$category_ids = bp_xprofile_get_meta( $object_id, $object_type, 'bf_xprofile_conditional_visibility_categories' );
	if ( empty( $category_ids ) ) {
		return $default;
	}

	return explode( ',', $category_ids );
}

/**
 * Tell whether a profile field is one of the WooBuddy billing or shipping address fields.
 *
 * WooBuddy keeps the IDs of its address fields in the wc4bp_billing_address_ids and
 * wc4bp_shipping_address_ids options, together with the ID of their profile group under the
 * group_id key. Only the field entries are compared, and strictly, so a field whose ID matches
 * the billing or shipping group ID is not taken for an address field.
 *
 * @param int|string $field_id Profile field ID.
 *
 * @return string|false 'billing' or 'shipping' for an address field, false for any other field.
 */
function wc4bp_xprofile_address_field_type( $field_id ) {
	foreach ( array( 'billing', 'shipping' ) as $type ) {
		$address_ids = bp_get_option( 'wc4bp_' . $type . '_address_ids' );

		// The IDs are missing when the WooBuddy profile sync is turned off.
		if ( ! is_array( $address_ids ) ) {
			continue;
		}

		unset( $address_ids['group_id'] );

		if ( in_array( (int) $field_id, array_map( 'intval', $address_ids ), true ) ) {
			return $type;
		}
	}

	return false;
}
