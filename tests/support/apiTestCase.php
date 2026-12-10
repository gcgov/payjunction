<?php

namespace gcgov\payjunction\tests\support;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;

/**
 * Base class for tests that send requests through a Guzzle client with a mock handler.
 */
abstract class apiTestCase extends TestCase {

	/**
	 * Every request that the mock client sent, in order.
	 *
	 * @var list<RequestInterface>
	 */
	private array $requests = [];


	/**
	 * Make a Guzzle client that answers with the queued responses or exceptions, in order.
	 */
	protected function mockClient( Response|\Throwable ...$queue ) : Client {
		$this->requests = [];

		$stack = HandlerStack::create( new MockHandler( array_values( $queue ) ) );

		//push last, so that this middleware runs closest to the handler and records the final request
		$stack->push( function( callable $handler ) : callable {
			return function( RequestInterface $request, array $options ) use ( $handler ) : mixed {
				$this->requests[] = $request;

				return $handler( $request, $options );
			};
		} );

		return new Client( [ 'handler' => $stack ] );
	}


	protected function config( bool $development = false ) : \gcgov\payjunction\config {
		$config = new \gcgov\payjunction\config( 'user', 'pass', 'app-key', 'T1', 'M1' );
		$config->setDevelopment( $development );

		return $config;
	}


	/**
	 * @param  array<mixed>|object  $body
	 * @param  int                  $status
	 */
	protected static function jsonResponse( array|object $body, int $status = 200 ) : Response {
		return new Response( $status, [ 'Content-Type' => 'application/json' ], json_encode( $body, JSON_THROW_ON_ERROR ) );
	}


	protected function requestCount() : int {
		return count( $this->requests );
	}


	protected function lastRequest() : RequestInterface {
		$last = end( $this->requests );
		self::assertNotFalse( $last, 'The mock client did not send a request.' );

		return $last;
	}


	/**
	 * @return array<int|string, mixed>
	 */
	protected function lastFormFields() : array {
		$request = $this->lastRequest();
		self::assertSame( 'application/x-www-form-urlencoded', $request->getHeaderLine( 'Content-Type' ) );
		parse_str( (string) $request->getBody(), $fields );

		return $fields;
	}

}
