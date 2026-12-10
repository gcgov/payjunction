<?php

namespace gcgov\payjunction\tests;

use gcgov\payjunction\config;
use gcgov\payjunction\exceptions\configException;
use gcgov\payjunction\exceptions\connectException;
use gcgov\payjunction\exceptions\payjunctionException;
use gcgov\payjunction\smartTerminal;
use gcgov\payjunction\smartTerminal\params\requestPayment;
use gcgov\payjunction\tests\support\apiTestCase;
use GuzzleHttp\Exception\ConnectException as guzzleConnectException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;

final class smartTerminalTest extends apiTestCase {

	public function testRequiresTheTerminalAndMerchantIds() : void {
		$cases = [
			'Terminal and merchant ids are required in the PayJunction config to use the smart terminals module' => new config( 'user', 'pass', 'key' ),
			'Terminal id is required in the PayJunction config to use the smart terminals module'                => new config( 'user', 'pass', 'key', '', 'M1' ),
			'Merchant id is required in the PayJunction config to use the smart terminals module'                => new config( 'user', 'pass', 'key', 'T1' )
		];

		foreach( $cases as $message => $config ) {
			try {
				new smartTerminal( $config );
				self::fail( 'Expected a configException: ' . $message );
			}
			catch( configException $e ) {
				self::assertSame( $message, $e->getMessage() );
				self::assertSame( 400, $e->getCode() );
			}
		}
	}


	public function testAcceptsAConfigWithTerminalAndMerchantIds() : void {
		$smartTerminal = new smartTerminal( $this->config() );

		self::assertSame( \gcgov\payjunction\core\api::PRODUCTION_URL, $smartTerminal->getUrl() );
	}


	public function testResetPostsToTheMainScreen() : void {
		$smartTerminal = new smartTerminal( $this->config(), $this->mockClient( new Response( 204 ) ) );

		self::assertTrue( $smartTerminal->reset() );

		$request = $this->lastRequest();
		self::assertSame( 'POST', $request->getMethod() );
		self::assertSame( '/smartterminals/T1/main', $request->getUri()->getPath() );
	}


	public function testRequestSignature() : void {
		$smartTerminal = new smartTerminal( $this->config(), $this->mockClient( self::jsonResponse( [ 'requestId' => 'R1' ] ) ) );

		$result = $smartTerminal->requestSignature( 'I agree & accept.' );

		self::assertSame( 'R1', $result->requestId );

		$request = $this->lastRequest();
		self::assertSame( 'POST', $request->getMethod() );
		self::assertSame( '/smartterminals/T1/request-signature', $request->getUri()->getPath() );
		self::assertSame( [ 'terminalId' => 'M1', 'terms' => 'I agree & accept.' ], $this->lastFormFields() );
	}


	public function testRequestPrompt() : void {
		$smartTerminal = new smartTerminal( $this->config(), $this->mockClient( self::jsonResponse( [ 'requestId' => 'R2' ] ) ) );

		$result = $smartTerminal->requestPrompt( 'Fish & chips + tea?', [ 'Yes & go', 'No+1' ] );

		self::assertSame( 'R2', $result->requestId );

		$request = $this->lastRequest();
		self::assertSame( 'POST', $request->getMethod() );
		self::assertSame( '/smartterminals/T1/request-prompt', $request->getUri()->getPath() );
		self::assertSame( 'app-key', $request->getHeaderLine( 'X-PJ-Application-Key' ) );
		self::assertSame(
			[
				'terminalId' => 'M1',
				'text'       => 'Fish &amp; chips + tea?',
				'buttons'    => [ 'Yes & go', 'No+1' ]
			],
			$this->lastFormFields()
		);
		self::assertStringContainsString( 'buttons%5B%5D=Yes+%26+go&buttons%5B%5D=No%2B1', (string) $request->getBody() );
	}


	public function testRequestPromptWithoutButtons() : void {
		$smartTerminal = new smartTerminal( $this->config(), $this->mockClient( self::jsonResponse( [ 'requestId' => 'R3' ] ) ) );

		$smartTerminal->requestPrompt( 'Wait', [] );

		self::assertSame( [ 'terminalId' => 'M1', 'text' => 'Wait' ], $this->lastFormFields() );
	}


	public function testRequestPaymentWithoutParams() : void {
		$smartTerminal = new smartTerminal( $this->config(), $this->mockClient( self::jsonResponse( [ 'requestPaymentId' => 'P1' ] ) ) );

		$result = $smartTerminal->requestPayment( 100.25 );

		self::assertSame( 'P1', $result->requestPaymentId );

		$request = $this->lastRequest();
		self::assertSame( 'POST', $request->getMethod() );
		self::assertSame( '/smartterminals/T1/request-payment', $request->getUri()->getPath() );
		self::assertSame( [ 'terminalId' => 'M1', 'amountBase' => '100.25' ], $this->lastFormFields() );
	}


	public function testRequestPaymentWithParams() : void {
		$smartTerminal = new smartTerminal( $this->config(), $this->mockClient( self::jsonResponse( [ 'requestPaymentId' => 'P2' ] ) ) );

		$params                    = new requestPayment();
		$params->action            = 'CHARGE';
		$params->amountShipping    = 5.5;
		$params->allowTips         = true;
		$params->showReceiptPrompt = false;
		$params->invoiceNumber     = 42;
		$params->note              = 'Permit fee';

		$smartTerminal->requestPayment( 10, $params );

		self::assertSame(
			[
				'terminalId'        => 'M1',
				'amountBase'        => '10',
				'action'            => 'CHARGE',
				'amountShipping'    => '5.5',
				'showReceiptPrompt' => '0',
				'allowTips'         => '1',
				'invoiceNumber'     => '42',
				'note'              => 'Permit fee'
			],
			$this->lastFormFields()
		);
	}


	public function testRequestPaymentWithEmptyParams() : void {
		$smartTerminal = new smartTerminal( $this->config(), $this->mockClient( self::jsonResponse( [ 'requestPaymentId' => 'P3' ] ) ) );

		$smartTerminal->requestPayment( 1, new requestPayment() );

		self::assertSame( [ 'terminalId' => 'M1', 'amountBase' => '1' ], $this->lastFormFields() );
	}


	public function testStatus() : void {
		$body          = [
			'status'        => 'COMPLETE',
			'signatureId'   => 'S1',
			'transactionId' => '123',
			'paymentId'     => 'PAY1',
			'promptButton'  => 'Yes'
		];
		$smartTerminal = new smartTerminal( $this->config(), $this->mockClient( self::jsonResponse( $body ) ) );

		$result = $smartTerminal->status( 'R1' );

		self::assertSame( \gcgov\payjunction\constants::TERMINAL_STATUS_COMPLETE, $result->status );
		self::assertSame( 'S1', $result->signatureId );
		self::assertSame( '123', $result->transactionId );
		self::assertSame( 'PAY1', $result->paymentId );
		self::assertSame( 'Yes', $result->promptButton );

		$request = $this->lastRequest();
		self::assertSame( 'GET', $request->getMethod() );
		self::assertSame( '/smartterminals/requests/R1', $request->getUri()->getPath() );
	}


	public function testStatusUsesDefaultsForMissingFields() : void {
		$smartTerminal = new smartTerminal( $this->config(), $this->mockClient( self::jsonResponse( [ 'status' => 'BUSY' ] ) ) );

		$result = $smartTerminal->status( 'R1' );

		self::assertSame( 'BUSY', $result->status );
		self::assertSame( '', $result->signatureId );
		self::assertSame( '', $result->transactionId );
	}


	public function testSignatureImage() : void {
		$png           = "\x89PNG\r\n\x1a\nimage-bytes";
		$smartTerminal = new smartTerminal( $this->config(), $this->mockClient( new Response( 200, [ 'Content-Type' => 'image/png' ], $png ) ) );

		$result = $smartTerminal->signatureImage( 'S1' );

		self::assertSame( 'data:image/png;base64,' . base64_encode( $png ), $result );

		$request = $this->lastRequest();
		self::assertSame( 'GET', $request->getMethod() );
		self::assertSame( '/smartterminals/signatures/S1/image', $request->getUri()->getPath() );
	}


	public function testThrowsForMalformedJson() : void {
		$smartTerminal = new smartTerminal( $this->config(), $this->mockClient( new Response( 200, [], 'not json' ) ) );

		$this->expectException( payjunctionException::class );
		$this->expectExceptionMessage( 'Malformed JSON' );

		$smartTerminal->requestPayment( 1 );
	}


	public function testThrowsThePayjunctionErrors() : void {
		$body          = [ 'errors' => [ [ 'message' => 'Terminal is offline.', 'parameter' => 'terminalId', 'type' => 'invalid' ] ] ];
		$smartTerminal = new smartTerminal( $this->config(), $this->mockClient( self::jsonResponse( $body, 400 ) ) );

		try {
			$smartTerminal->requestSignature( 'Terms' );
			self::fail( 'Expected a payjunctionException.' );
		}
		catch( payjunctionException $e ) {
			self::assertSame( 'Terminal is offline.', $e->getMessage() );
			self::assertCount( 1, $e->getErrors() );
		}
	}


	public function testThrowsAConnectExceptionWhenTheGatewayCannotBeReached() : void {
		$smartTerminal = new smartTerminal( $this->config(), $this->mockClient( new guzzleConnectException( 'Timed out', new Request( 'GET', '/' ) ) ) );

		$this->expectException( connectException::class );

		$smartTerminal->status( 'R1' );
	}

}
