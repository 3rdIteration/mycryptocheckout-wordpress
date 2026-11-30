<?php

namespace mycryptocheckout\api\v2\wordpress;

use mycryptocheckout\api\v2\Exception;

/**
	@brief		Liason between Wordpress and the API.
	@since		2018-10-08 19:51:25
**/
class API
	extends \mycryptocheckout\api\v2\API
{
	/**
		@brief		Output this string to the debug log.
		@details	Optimally, run the arguments through an sprintf.
		@since		2018-10-13 11:48:29
	**/
	public function debug( $string )
	{
		return call_user_func_array( [ MyCryptoCheckout(), 'debug' ], func_get_args() );
	}

	/**
		@brief		Let the plugin react to new account data (enabling / disabling wallets).
		@since		2026-11-30
	**/
	public function account_data_updated()
	{
		do_action( 'mycryptocheckout_account_data_updated', $this->account() );
	}

	/**
		@brief		Return the API url.
		@details	Priority: the MYCRYPTOCHECKOUT_API_URL constant, then the API endpoint setting.
		@since		2026-11-30
	**/
	public static function get_api_url()
	{
		if ( defined( 'MYCRYPTOCHECKOUT_API_URL' ) )
			return MYCRYPTOCHECKOUT_API_URL;
		$url = trim( (string) MyCryptoCheckout()->get_site_option( 'api_url' ) );
		if ( $url == '' )
			return '';
		return trailingslashit( $url );
	}

	/**
		@brief		Return the IPs allowed to send us messages: the constant plus the API endpoint setting.
		@since		2026-11-30
	**/
	public function get_allowed_callback_ips()
	{
		$ips = parent::get_allowed_callback_ips();
		$setting = MyCryptoCheckout()->get_site_option( 'api_callback_ips' );
		if ( $setting === false || $setting === null )
			$setting = '127.0.0.1, ::1';
		foreach( preg_split( '/[\s,]+/', (string) $setting ) as $ip )
			if ( filter_var( $ip, FILTER_VALIDATE_IP ) )
				$ips []= $ip;
		return array_values( array_unique( $ips ) );
	}

	/**
		@brief		Return the full URL for this API call, or throw if no endpoint is configured.
		@since		2026-11-30
	**/
	public function get_api_call_url( $url )
	{
		$base = static::get_api_url();
		if ( $base == '' )
			throw new Exception( 'No API endpoint is configured. Set one in the MyCryptoCheckout API endpoint settings.' );
		return $base . $url;
	}

	/**
		@brief		Delete this data from persistent storage.
		@since		2018-10-14 15:09:47
	**/
	public function delete_data( $key )
	{
		MyCryptoCheckout()->delete_site_option( $key );
		return $this;
	}

	/**
		@brief		Return data from storage.
		@since		2018-10-08 20:14:21
	**/
	public function get_data( $key, $default = false )
	{
		return MyCryptoCheckout()->get_site_option( $key );
	}

	/**
		@brief		Return the name of the server we are on.
		@details	We are the _client_ to the API.
		@since		2018-10-13 11:46:01
	**/
	public function get_client_url()
	{
		if ( defined( 'MYCRYPTOCHECKOUT_CLIENT_URL' ) )
			return MYCRYPTOCHECKOUT_CLIENT_URL;
		return MyCryptoCheckout()->get_client_url();
	}

	/**
		@brief		Test basic communication with the client in realtime.
		@since		2019-11-15 23:04:31
	**/
	public function get_test_communication_parameters()
	{
		return [
			'plugin_version' => MYCRYPTOCHECKOUT_PLUGIN_VERSION,
		];
	}

	/**
		@brief		Return the standard WP Remote Get/Post args.
		@since		2017-12-21 23:32:33
	**/
	public function get_wp_remote_args( $args = [] )
	{
		$r = array_merge( [
			'sslverify' => ( ! defined( 'MYCRYPTOCHECKOUT_API_NOSSLVERIFY' ) ),
			'timeout' => 60,
		], $args );
		return $r;
	}

	/**
		@brief		Create a new Account component.
		@since		2018-10-08 19:52:37
	**/
	public function new_account()
	{
		$r = new Account( $this );
		// Allow other plugins to modify the account data.
		$r = apply_filters( 'mycryptocheckout_api_account', $r );
		return $r;
	}

	/**
		@brief		Create a new Payments component.
		@since		2018-10-08 19:53:34
	**/
	public function new_payments()
	{
		return new Payments( $this );
	}

	/**
		@brief		Save this data.
		@since		2018-10-08 19:54:38
	**/
	public function save_data( $key, $data )
	{
		MyCryptoCheckout()->update_site_option( $key, $data );
		return $this;
	}

	/**
		@brief		Send a GET request to the api server.
		@since		2017-12-11 20:12:04
	**/
	public function send_get( $url )
	{
		$url = $this->get_api_call_url( $url );
		$r = wp_remote_get( $url, static::get_wp_remote_args() );
		return $this->parse_response( $r );
	}

	/**
		@brief		Send a POST url.
		@since		2017-12-21 23:33:36
	**/
	public function send_post( $url, $data )
	{
		$url = $this->get_api_call_url( $url );
		$data = ( array ) $data ;		// Allow for CURL to serialize.
		$r = wp_remote_post( $url, static::get_wp_remote_args( [
			'body' => $data,
		] ) );
		return $this->parse_response( $r );
	}
}
