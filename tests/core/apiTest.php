<?php

namespace gcgov\payjunction\tests\core;

use gcgov\payjunction\core\api;
use gcgov\payjunction\exceptions\connectException;
use gcgov\payjunction\exceptions\payjunctionException;
use gcgov\payjunction\smartTerminal\responses\requestPayment;
use gcgov\payjunction\tests\support\apiTestCase;
use gcgov\payjunction\tests\support\testApi;
use GuzzleHttp\Exception\ConnectException as guzzleConnectException;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Psr\Http\Client\NetworkExceptionInterface;
use Psr\Http\Message\RequestInterface;

final class apiTest extends apiTestCase {

	public function testUsesTheProductionUrlByDefault() : void {
		$api = new testApi( $this->config(), $this->mockClient( new Response( 200 ) ) );

		self::assertSame( api::PRODUCTION_URL, $api->getUrl() );

		$api->send( '/transactions/1' );
		self::assertSame( 'https://api.payjunction.com/transactions/1', (string) $this->lastRequest()->getUri() );
	}


	public function testUsesTheDevelopmentUrlInDevelopment() : void {
		$api = new testApi( $this->config( true ), $this->mockClient( new Response( 200 ) ) );

		self::assertSame( api::DEVELOPMENT_URL, $api->getUrl() );

		$api->send( '/transactions/1' );
		self::assertSame( 'https://api.payjunctionlabs.com/transactions/1', (string) $this->lastRequest()->getUri() );
	}


	public function testJoinsThePathWithOneSlash() : void {
		$api = new testApi( $this->config(), $this->mockClient( new Response( 200 ), new Response( 200 ) ) );

		$api->send( 'transactions/1' );
		self::assertSame( 'https://api.payjunction.com/transactions/1', (string) $this->lastRequest()->getUri() );

		$api->send( '///transactions/2' );
		self::assertSame( 'https://api.payjunction.com/transactions/2', (string) $this->lastRequest()->getUri() );
	}


	public function testSendsTheMethod() : void {
		$api = new testApi( $this->config(), $this->mockClient( new Response( 200 ), new Response( 200 ) ) );

		$api->send( '/a' );
		self::assertSame( 'GET', $this->lastRequest()->getMethod() );

		$api->send( '/b', 'POST' );
		self::assertSame( 'POST', $this->lastRequest()->getMethod() );
	}


	public function testSendsBasicAuth() : void {
		$api = new testApi( $this->config(), $this->mockClient( new Response( 200 ) ) );

		$api->send( '/transactions/1' );

		self::assertSame( 'Basic ' . base64_encode( 'user:pass' ), $this->lastRequest()->getHeaderLine( 'Authorization' ) );
	}


	public function testSendsTheApplicationKey() : void {
		$api = new testApi( $this->config(), $this->mockClient( new Response( 200 ) ) );

		$api->send( '/transactions/1' );

		self::assertSame( 'app-key', $this->lastRequest()->getHeaderLine( 'X-PJ-Application-Key' ) );
	}


	public function testKeepsTheHeadersOfTheCaller() : void {
		$api = new testApi( $this->config(), $this->mockClient( new Response( 200 ) ) );

		$api->send( '/transactions/1', 'GET', [ 'headers' => [ 'Accept' => 'application/json' ] ] );

		$request = $this->lastRequest();
		self::assertSame( 'application/json', $request->getHeaderLine( 'Accept' ) );
		self::assertSame( 'app-key', $request->getHeaderLine( 'X-PJ-Application-Key' ) );
	}


	public function testReplacesAnApplicationKeyFromTheCaller() : void {
		$api = new testApi( $this->config(), $this->mockClient( new Response( 200 ) ) );

		$api->send( '/transactions/1', 'GET', [ 'headers' => [ 'X-PJ-Application-Key' => 'other' ] ] );

		self::assertSame( 'app-key', $this->lastRequest()->getHeaderLine( 'X-PJ-Application-Key' ) );
	}


	public function testReturnsTheResponse() : void {
		$api = new testApi( $this->config(), $this->mockClient( new Response( 200, [], 'body' ) ) );

		$response = $api->send( '/transactions/1' );

		self::assertSame( 200, $response->getStatusCode() );
		self::assertSame( 'body', (string) $response->getBody() );
		self::assertSame( 1, $this->requestCount() );
	}


	public function testMakesADefaultClientWithATimeout() : void {
		$api = new testApi( $this->config() );

		$client = ( new \ReflectionProperty( api::class, 'client' ) )->getValue( $api );

		self::assertInstanceOf( \GuzzleHttp\Client::class, $client );
		self::assertSame( api::DEFAULT_TIMEOUT, $client->getConfig( 'timeout' ) );
	}


	public function testConvertsAConnectExceptionToAConnectException() : void {
		$guzzleException = new guzzleConnectException( 'Could not resolve host', new Request( 'GET', 'https://api.payjunction.com' ) );
		$api             = new testApi( $this->config(), $this->mockClient( $guzzleException ) );

		try {
			$api->send( '/transactions/1' );
			self::fail( 'Expected a connectException.' );
		}
		catch( connectException $e ) {
			self::assertSame( 'There was a problem connecting to the gateway.', $e->getMessage() );
			self::assertSame( $guzzleException, $e->getPrevious() );
			self::assertSame( [], $e->getErrors() );
		}
	}


	public function testConvertsAnyNetworkExceptionToAConnectException() : void {
		//Guzzle 8 throws NetworkException subclasses, such as NetworkTimeoutException, for failures with no response
		$networkException = new class( 'Timed out' ) extends \RuntimeException implements NetworkExceptionInterface {

			public function getRequest() : RequestInterface {
				return new Request( 'GET', 'https://api.payjunction.com' );
			}

		};
		$api = new testApi( $this->config(), $this->mockClient( $networkException ) );

		$this->expectException( connectException::class );
		$this->expectExceptionMessage( 'There was a problem connecting to the gateway.' );

		$api->send( '/transactions/1' );
	}


	public function testReadsThePayjunctionErrorsFromAnErrorResponse() : void {
		$body = [
			'errors' => [
				[ 'message' => 'Amount is invalid.', 'parameter' => 'amountBase', 'type' => 'invalid' ],
				[ 'message' => 'Terminal is busy.', 'parameter' => 'terminalId', 'type' => 'conflict' ]
			]
		];
		$api  = new testApi( $this->config(), $this->mockClient( self::jsonResponse( $body, 400 ) ) );

		try {
			$api->send( '/smartterminals/T1/request-payment', 'POST' );
			self::fail( 'Expected a payjunctionException.' );
		}
		catch( payjunctionException $e ) {
			self::assertNotInstanceOf( connectException::class, $e );
			self::assertSame( 'Amount is invalid.', $e->getMessage() );
			self::assertSame( 400, $e->getCode() );
			self::assertInstanceOf( RequestException::class, $e->getPrevious() );

			$errors = $e->getErrors();
			self::assertCount( 2, $errors );
			self::assertSame( 'Amount is invalid.', $errors[ 0 ]->message );
			self::assertSame( 'amountBase', $errors[ 0 ]->parameter );
			self::assertSame( 'invalid', $errors[ 0 ]->type );
			self::assertSame( 'Terminal is busy.', $errors[ 1 ]->message );
			self::assertSame( 'terminalId', $errors[ 1 ]->parameter );
			self::assertSame( 'conflict', $errors[ 1 ]->type );
		}
	}


	public function testUsesEmptyStringsForMissingErrorFields() : void {
		$body = [ 'errors' => [ [ 'message' => 'Not found.' ], [ 'parameter' => 'id', 'type' => 404 ] ] ];
		$api  = new testApi( $this->config(), $this->mockClient( self::jsonResponse( $body, 404 ) ) );

		try {
			$api->send( '/transactions/1' );
			self::fail( 'Expected a payjunctionException.' );
		}
		catch( payjunctionException $e ) {
			self::assertSame( 'Not found.', $e->getMessage() );
			self::assertSame( 404, $e->getCode() );

			$errors = $e->getErrors();
			self::assertCount( 2, $errors );
			self::assertSame( '', $errors[ 0 ]->parameter );
			self::assertSame( '', $errors[ 0 ]->type );
			self::assertSame( '', $errors[ 1 ]->message );
			self::assertSame( 'id', $errors[ 1 ]->parameter );
			self::assertSame( '404', $errors[ 1 ]->type );
		}
	}


	public function testUsesTheGuzzleMessageWhenTheFirstErrorHasNoMessage() : void {
		$body = [ 'errors' => [ [ 'parameter' => 'id' ] ] ];
		$api  = new testApi( $this->config(), $this->mockClient( self::jsonResponse( $body, 400 ) ) );

		try {
			$api->send( '/transactions/1' );
			self::fail( 'Expected a payjunctionException.' );
		}
		catch( payjunctionException $e ) {
			self::assertStringContainsString( '400 Bad Request', $e->getMessage() );
			self::assertCount( 1, $e->getErrors() );
		}
	}


	public function testSkipsErrorsThatAreNotObjects() : void {
		$body = [ 'errors' => [ 'text', 12, [ 'message' => 'Real error.' ] ] ];
		$api  = new testApi( $this->config(), $this->mockClient( self::jsonResponse( $body, 400 ) ) );

		try {
			$api->send( '/transactions/1' );
			self::fail( 'Expected a payjunctionException.' );
		}
		catch( payjunctionException $e ) {
			self::assertSame( 'Real error.', $e->getMessage() );
			self::assertCount( 1, $e->getErrors() );
		}
	}


	public function testUsesTheGuzzleMessageForAnErrorResponseWithoutErrors() : void {
		$bodies = [
			'not JSON'           => new Response( 400, [], 'Bad request' ),
			'empty errors'       => self::jsonResponse( [ 'errors' => [] ], 400 ),
			'errors not a list'  => self::jsonResponse( [ 'errors' => 'Bad request' ], 400 ),
			'no errors property' => self::jsonResponse( [ 'message' => 'Bad request' ], 400 ),
			'JSON list'          => self::jsonResponse( [ 1, 2 ], 400 ),
			'all errors skipped' => self::jsonResponse( [ 'errors' => [ 'text' ] ], 400 )
		];

		foreach( $bodies as $case => $response ) {
			$api = new testApi( $this->config(), $this->mockClient( $response ) );

			try {
				$api->send( '/transactions/1' );
				self::fail( 'Expected a payjunctionException for the case: ' . $case );
			}
			catch( payjunctionException $e ) {
				self::assertStringContainsString( '400 Bad Request', $e->getMessage(), $case );
				self::assertSame( 400, $e->getCode(), $case );
				self::assertSame( [], $e->getErrors(), $case );
				self::assertInstanceOf( RequestException::class, $e->getPrevious(), $case );
			}
		}
	}


	public function testConvertsAServerError() : void {
		$api = new testApi( $this->config(), $this->mockClient( new Response( 500, [], 'Server error' ) ) );

		try {
			$api->send( '/transactions/1' );
			self::fail( 'Expected a payjunctionException.' );
		}
		catch( payjunctionException $e ) {
			self::assertNotInstanceOf( connectException::class, $e );
			self::assertStringContainsString( '500 Internal Server Error', $e->getMessage() );
			self::assertSame( 500, $e->getCode() );
			self::assertSame( [], $e->getErrors() );
		}
	}


	public function testConvertsARequestExceptionWithoutAResponse() : void {
		$guzzleException = new RequestException( 'The request failed', new Request( 'GET', 'https://api.payjunction.com' ) );
		$api             = new testApi( $this->config(), $this->mockClient( $guzzleException ) );

		try {
			$api->send( '/transactions/1' );
			self::fail( 'Expected a payjunctionException.' );
		}
		catch( payjunctionException $e ) {
			self::assertNotInstanceOf( connectException::class, $e );
			self::assertSame( 'The request failed', $e->getMessage() );
			self::assertSame( $guzzleException, $e->getPrevious() );
			self::assertSame( [], $e->getErrors() );
		}
	}


	public function testConvertsAnyOtherGuzzleException() : void {
		$guzzleException = new class( 'Something else failed', 7 ) extends \RuntimeException implements GuzzleException {
		};
		$api = new testApi( $this->config(), $this->mockClient( $guzzleException ) );

		try {
			$api->send( '/transactions/1' );
			self::fail( 'Expected a payjunctionException.' );
		}
		catch( payjunctionException $e ) {
			self::assertNotInstanceOf( connectException::class, $e );
			self::assertSame( 'Something else failed', $e->getMessage() );
			self::assertSame( 7, $e->getCode() );
			self::assertSame( $guzzleException, $e->getPrevious() );
		}
	}


	public function testDeserializesAResponse() : void {
		$api = new testApi( $this->config() );

		$result = $api->decode( requestPayment::class, self::jsonResponse( [ 'requestPaymentId' => 'P1' ] ) );

		self::assertSame( 'P1', $result->requestPaymentId );
	}


	public function testDeserializeReadsTheBodyFromTheStart() : void {
		$api      = new testApi( $this->config() );
		$response = self::jsonResponse( [ 'requestPaymentId' => 'P1' ] );
		$response->getBody()->getContents();

		self::assertSame( 'P1', $api->decode( requestPayment::class, $response )->requestPaymentId );
	}


	public function testDeserializeThrowsForMalformedJson() : void {
		$api = new testApi( $this->config() );

		try {
			$api->decode( requestPayment::class, new Response( 200, [], '{not json' ) );
			self::fail( 'Expected a payjunctionException.' );
		}
		catch( payjunctionException $e ) {
			self::assertStringContainsString( 'Malformed JSON', $e->getMessage() );
			self::assertInstanceOf( \andrewsauder\jsonDeserialize\exceptions\jsonDeserializeException::class, $e->getPrevious() );
		}
	}


	public function testDeserializeThrowsForAJsonList() : void {
		$api = new testApi( $this->config() );

		$this->expectException( payjunctionException::class );
		$this->expectExceptionMessage( 'Unexpected response from PayJunction: expected one ' . requestPayment::class . ' object' );

		$api->decode( requestPayment::class, self::jsonResponse( [ [ 'requestPaymentId' => 'P1' ] ] ) );
	}

}
