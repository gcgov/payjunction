<?php

namespace gcgov\payjunction\tests\support;

use Psr\Http\Message\ResponseInterface;

/**
 * Concrete API class that makes the protected methods of the base API class public, for tests.
 */
final class testApi extends \gcgov\payjunction\core\api {

	/**
	 * @param  array{headers?: array<string, string>, form_params?: array<string, scalar|null>, body?: string}  $options
	 */
	public function send( string $urlPath, string $method = 'GET', array $options = [] ) : ResponseInterface {
		return $this->call( $urlPath, $method, $options );
	}


	/**
	 * @template T of \andrewsauder\jsonDeserialize\jsonDeserialize
	 *
	 * @param  class-string<T>  $class
	 *
	 * @return T
	 */
	public function decode( string $class, ResponseInterface $response ) : object {
		return $this->deserialize( $class, $response );
	}

}
