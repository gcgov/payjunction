<?php

namespace gcgov\payjunction;

use gcgov\payjunction\exceptions\configException;
use gcgov\payjunction\transaction\responses;

class transaction
	extends
	core\api {

	/**
	 * @param \gcgov\payjunction\config $config
	 * @param  \GuzzleHttp\ClientInterface|null  $client Optional Guzzle client. Default: a new client with a 5 second timeout.
	 *
	 * @throws \gcgov\payjunction\exceptions\configException
	 */
	public function __construct( \gcgov\payjunction\config $config, ?\GuzzleHttp\ClientInterface $client = null ) {
		parent::__construct( $config, $client );

		if( $this->config->getMerchantId() == '' ) {
			throw new configException( 'Merchant id is required in the PayJunction config to use the transactions module', 400 );
		}
	}


	/**
	 * @param string|int $transactionId
	 *
	 * @return \gcgov\payjunction\transaction\responses\transaction
	 * @throws \gcgov\payjunction\exceptions\connectException
	 * @throws \gcgov\payjunction\exceptions\payjunctionException
	 */
	public function getTransaction( string|int $transactionId ) : responses\transaction {

		$guzzleResponse = $this->call( '/transactions/' . $transactionId, 'GET' );

		return $this->deserialize( responses\transaction::class, $guzzleResponse );
	}

}
