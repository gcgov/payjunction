<?php
namespace gcgov\payjunction\core;


use andrewsauder\jsonDeserialize\exceptions\jsonDeserializeException;
use gcgov\payjunction\exceptions\connectException;
use gcgov\payjunction\exceptions\payjunctionException;
use JetBrains\PhpStorm\Pure;

class api {

	public const PRODUCTION_URL  = 'https://api.payjunction.com';

	public const DEVELOPMENT_URL = 'https://api.payjunctionlabs.com';

	public const DEFAULT_TIMEOUT = 5;

	protected \gcgov\payjunction\config $config;

	private string                      $url = self::PRODUCTION_URL;

	private \GuzzleHttp\ClientInterface $client;


	/**
	 * @param  \gcgov\payjunction\config         $config
	 * @param  \GuzzleHttp\ClientInterface|null  $client Optional Guzzle client. Default: a new client with a 5 second timeout.
	 */
	#[Pure]
	public function __construct( \gcgov\payjunction\config $config, ?\GuzzleHttp\ClientInterface $client = null ) {
		$this->config = $config;
		$this->client = $client ?? new \GuzzleHttp\Client( [ 'timeout' => self::DEFAULT_TIMEOUT ] );

		if( $this->config->isDevelopment() ) {
			$this->url = self::DEVELOPMENT_URL;
		}
	}


	/**
	 * @return string The base URL of the PayJunction API that this instance calls
	 */
	public function getUrl() : string {
		return $this->url;
	}


	/**
	 * @param  string  $urlPath
	 * @param  string  $method
	 * @param  array{headers?: array<string, string>, form_params?: array<string, scalar|null>, body?: string}  $options Guzzle request options
	 *
	 * @return \Psr\Http\Message\ResponseInterface
	 *
	 * @throws \gcgov\payjunction\exceptions\connectException
	 * @throws \gcgov\payjunction\exceptions\payjunctionException
	 */
	protected function call( string $urlPath, string $method = 'GET', array $options = [] ) : \Psr\Http\Message\ResponseInterface {
		$url = rtrim( $this->url, '/' ) . '/' . ltrim( $urlPath, '/' );

		//add required basic auth
		$options[ 'auth' ] = [
			$this->config->getUsername(),
			$this->config->getPassword()
		];

		//add application key to headers
		//generate headers if none provided
		if( !isset( $options[ 'headers' ] ) ) {
			$options[ 'headers' ] = [];
		}
		$options[ 'headers' ][ 'X-PJ-Application-Key' ] = $this->config->getApiKey();

		try {
			return $this->client->request( $method, $url, $options );
		}
		catch( \Psr\Http\Client\NetworkExceptionInterface $e ) {
			//Guzzle 7: ConnectException. Guzzle 8: NetworkException and its subclasses (connect and timeout failures with no response)
			throw new connectException( 'There was a problem connecting to the gateway.', $e->getCode(), $e );
		}
		catch( \GuzzleHttp\Exception\RequestException $e ) {
			throw self::toPayjunctionException( $e );
		}
		catch( \GuzzleHttp\Exception\GuzzleException $e ) {
			throw new payjunctionException( $e->getMessage(), $e->getCode(), $e );
		}
	}


	/**
	 * Convert a JSON response body to one response object.
	 *
	 * @template T of \andrewsauder\jsonDeserialize\jsonDeserialize
	 *
	 * @param  class-string<T>                      $class
	 * @param  \Psr\Http\Message\ResponseInterface  $response
	 *
	 * @return T
	 *
	 * @throws \gcgov\payjunction\exceptions\payjunctionException
	 */
	protected function deserialize( string $class, \Psr\Http\Message\ResponseInterface $response ) : object {
		try {
			$result = $class::jsonDeserialize( (string) $response->getBody() );
		}
		catch( jsonDeserializeException $e ) {
			throw new payjunctionException( $e->getMessage(), $e->getCode(), $e );
		}

		if( !$result instanceof $class ) {
			throw new payjunctionException( 'Unexpected response from PayJunction: expected one ' . $class . ' object', 500 );
		}

		return $result;
	}


	/**
	 * Convert a Guzzle request exception to a PayJunction exception. Use the errors that PayJunction returns in the response body, when there are any.
	 */
	private static function toPayjunctionException( \GuzzleHttp\Exception\RequestException $e ) : payjunctionException {
		$response = self::getExceptionResponse( $e );
		$errors   = $response === null ? [] : self::parseErrors( (string) $response->getBody() );

		if( count( $errors ) === 0 ) {
			return new payjunctionException( $e->getMessage(), $e->getCode(), $e );
		}

		$message   = $errors[ 0 ][ 'message' ] !== '' ? $errors[ 0 ][ 'message' ] : $e->getMessage();
		$exception = new payjunctionException( $message, $e->getCode(), $e );
		foreach( $errors as $error ) {
			$exception->addError( $error[ 'message' ], $error[ 'parameter' ], $error[ 'type' ] );
		}

		return $exception;
	}


	/**
	 * Read the errors from a PayJunction error response body: {"errors": [{"message": "", "parameter": "", "type": ""}]}
	 *
	 * @return list<array{message: string, parameter: string, type: string}>
	 */
	private static function parseErrors( string $body ) : array {
		$json = json_decode( $body );
		if( !$json instanceof \stdClass || !isset( $json->errors ) || !is_array( $json->errors ) ) {
			return [];
		}

		$errors = [];
		foreach( $json->errors as $error ) {
			if( !$error instanceof \stdClass ) {
				continue;
			}
			$errors[] = [
				'message'   => self::stringProperty( $error, 'message' ),
				'parameter' => self::stringProperty( $error, 'parameter' ),
				'type'      => self::stringProperty( $error, 'type' )
			];
		}

		return $errors;
	}


	private static function stringProperty( \stdClass $object, string $name ) : string {
		$value = $object->$name ?? '';

		return is_scalar( $value ) ? (string) $value : '';
	}


	/**
	 * Get the response from a Guzzle exception, if it has one.
	 *
	 * Guzzle 7: RequestException::getResponse() returns the response or null.
	 * Guzzle 8: only ResponseException (a RequestException subclass) has getResponse().
	 */
	private static function getExceptionResponse( \Throwable $e ) : ?\Psr\Http\Message\ResponseInterface {
		if( !method_exists( $e, 'getResponse' ) ) {
			return null;
		}
		$response = $e->getResponse();

		return $response instanceof \Psr\Http\Message\ResponseInterface ? $response : null;
	}

}
