<?php

namespace mycryptocheckout\ecommerce;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
	@brief		Base ecommerce class.
	@since		2018-01-06 16:14:25
**/
class Ecommerce
	extends \plainview\sdk_mcc\wordpress\base
{
	/**
		@brief		Find all post IDs with this payment ID and apply the action on them.
		@since		2018-01-06 16:03:22
	**/
	public function do_with_payment_action( $action, $function )
	{
		$payment = $action->payment;
		$switched_blog = 0;
		if ( isset( $payment->data ) )
		{
			$data = json_decode( $payment->data );
			if ( $data )
			{
				if ( isset( $data->site_id ) )
				{
					$switched_blog = $data->site_id;
					switch_to_blog( $switched_blog );
				}
			}
		}

		// Find the orders with this payment ID.
		foreach( static::find_orders_by_mcc_payment_id( $payment->payment_id ) as $order_id )
			$function( $action, $order_id );

		if ( $switched_blog > 0 )
			restore_current_blog();
	}

	/**
		@brief		Return the IDs of orders whose _mcc_payment_id meta has this value.
		@details	Looks in postmeta (EDD, and WooCommerce with legacy order storage) and in WooCommerce's HPOS order
					meta table. Searching only postmeta meant payments for HPOS orders were never marked complete.
		@since		2026-11-30
	**/
	public static function find_orders_by_mcc_payment_id( $payment_id )
	{
		global $wpdb;
		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared -- prepared, and no API exists for this lookup.
		$results = $wpdb->get_col( $wpdb->prepare( "SELECT `post_id` FROM %i WHERE `meta_key` = '_mcc_payment_id' AND `meta_value` = %s",
			$wpdb->postmeta, (string) $payment_id ) );

		$hpos_table = $wpdb->prefix . 'wc_orders_meta';
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $hpos_table ) ) === $hpos_table )
			$results = array_merge( $results, $wpdb->get_col( $wpdb->prepare( "SELECT `order_id` FROM %i WHERE `meta_key` = '_mcc_payment_id' AND `meta_value` = %s",
				$hpos_table, (string) $payment_id ) ) );
		// phpcs:enable

		return array_values( array_unique( array_map( 'intval', $results ) ) );
	}
}
