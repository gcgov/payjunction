<?php

namespace gcgov\payjunction\tests;

use gcgov\payjunction\config;
use gcgov\payjunction\exceptions\configException;
use gcgov\payjunction\exceptions\payjunctionException;
use gcgov\payjunction\tests\support\apiTestCase;
use gcgov\payjunction\transaction;
use GuzzleHttp\Psr7\Response;

final class transactionTest extends apiTestCase {

	public function testRequiresTheMerchantId() : void {
		$this->expectException( configException::class );
		$this->expectExceptionMessage( 'Merchant id is required in the PayJunction config to use the transactions module' );
		$this->expectExceptionCode( 400 );

		new transaction( new config( 'user', 'pass', 'key', 'T1' ) );
	}


	public function testDoesNotRequireTheTerminalId() : void {
		$transaction = new transaction( new config( 'user', 'pass', 'key', '', 'M1' ) );

		self::assertSame( \gcgov\payjunction\core\api::PRODUCTION_URL, $transaction->getUrl() );
	}


	public function testGetTransactionSendsAGetRequest() : void {
		$transaction = new transaction( $this->config(), $this->mockClient( self::jsonResponse( [ 'transactionId' => '10' ] ), self::jsonResponse( [ 'transactionId' => 'abc' ] ) ) );

		self::assertSame( '10', $transaction->getTransaction( 10 )->transactionId );

		$request = $this->lastRequest();
		self::assertSame( 'GET', $request->getMethod() );
		self::assertSame( '/transactions/10', $request->getUri()->getPath() );

		self::assertSame( 'abc', $transaction->getTransaction( 'abc' )->transactionId );
		self::assertSame( '/transactions/abc', $this->lastRequest()->getUri()->getPath() );
	}


	public function testGetTransactionReadsEveryField() : void {
		$address = [ 'address' => '203 S 4th St', 'city' => 'Oakland', 'state' => 'MD', 'country' => 'US', 'zip' => '21550' ];
		$body    = [
			'transactionId'       => '5000',
			'uri'                 => 'https://api.payjunction.com/transactions/5000',
			'terminalId'          => '1',
			'action'              => 'CHARGE',
			'amountBase'          => 100.25,
			'amountShipping'      => 1,
			'amountTip'           => 2.5,
			'amountSurcharge'     => 3,
			'amountTotal'         => 106.75,
			'surcharge'           => [ 'percentage' => 3.5, 'status' => 'APPLIED' ],
			'custom1'             => 'custom',
			'invoiceId'           => 'INV-1',
			'invoiceNumber'       => '1001',
			'purchaseOrderNumber' => 'PO-1',
			'method'              => 'SWIPE',
			'service'             => 'CREDIT',
			'status'              => 'CAPTURE',
			'signatureStatus'     => 'SIGNED',
			'created'             => '2026-12-01T10:15:30.000Z',
			'lastModified'        => '2026-12-02T11:00:00.000Z',
			'response'            => [
				'approved'  => true,
				'code'      => '00',
				'message'   => 'Approved',
				'processor' => [
					'authorized'   => true,
					'approvalCode' => 'A1B2',
					'avs'          => [ 'status' => 'ADDRESS_AND_ZIP', 'requested' => 'ADDRESS_OR_ZIP', 'match' => [ 'ZIP' => true, 'ADDRESS' => false ] ],
					'cvv'          => [ 'status' => 'MATCH' ]
				]
			],
			'settlement'          => [ 'settled' => true, 'settlementId' => 77 ],
			'vault'               => [ 'type' => 'CARD', 'accountType' => 'VISA', 'lastFour' => '4242' ],
			'billing'             => [ 'firstName' => 'Pat', 'lastName' => 'Lee', 'email' => 'pat@example.com', 'address' => $address ],
			'shipping'            => [ 'companyName' => 'Example Inc.', 'address' => $address ]
		];

		$transaction = new transaction( $this->config(), $this->mockClient( self::jsonResponse( $body ) ) );
		$result      = $transaction->getTransaction( 5000 );

		self::assertSame( '5000', $result->transactionId );
		self::assertSame( 'https://api.payjunction.com/transactions/5000', $result->uri );
		self::assertSame( '1', $result->terminalId );
		self::assertSame( 'CHARGE', $result->action );
		self::assertSame( 100.25, $result->amountBase );
		self::assertSame( 1.0, $result->amountShipping );
		self::assertSame( 2.5, $result->amountTip );
		self::assertSame( 3.0, $result->amountSurcharge );
		self::assertSame( 106.75, $result->amountTotal );
		self::assertSame( 'custom', $result->custom1 );
		self::assertSame( 'INV-1', $result->invoiceId );
		self::assertSame( '1001', $result->invoiceNumber );
		self::assertSame( 'PO-1', $result->purchaseOrderNumber );
		self::assertSame( 'SWIPE', $result->method );
		self::assertSame( 'CREDIT', $result->service );
		self::assertSame( 'CAPTURE', $result->status );
		self::assertSame( 'SIGNED', $result->signatureStatus );

		self::assertNotNull( $result->created );
		self::assertSame( '2026-12-01 10:15:30', $result->created->format( 'Y-m-d H:i:s' ) );
		self::assertNotNull( $result->lastModified );
		self::assertSame( '2026-12-02 11:00:00', $result->lastModified->format( 'Y-m-d H:i:s' ) );

		self::assertNotNull( $result->surcharge );
		self::assertSame( 3.5, $result->surcharge->percentage );
		self::assertSame( 'APPLIED', $result->surcharge->status );

		self::assertNotNull( $result->response );
		self::assertTrue( $result->response->approved );
		self::assertSame( '00', $result->response->code );
		self::assertSame( 'Approved', $result->response->message );
		self::assertNotNull( $result->response->processor );
		self::assertTrue( $result->response->processor->authorized );
		self::assertSame( 'A1B2', $result->response->processor->approvalCode );
		self::assertNotNull( $result->response->processor->avs );
		self::assertSame( 'ADDRESS_AND_ZIP', $result->response->processor->avs->status );
		self::assertSame( 'ADDRESS_OR_ZIP', $result->response->processor->avs->requested );
		self::assertNotNull( $result->response->processor->avs->match );
		self::assertTrue( $result->response->processor->avs->match->ZIP );
		self::assertFalse( $result->response->processor->avs->match->ADDRESS );
		self::assertNotNull( $result->response->processor->cvv );
		self::assertSame( 'MATCH', $result->response->processor->cvv->status );

		self::assertNotNull( $result->settlement );
		self::assertTrue( $result->settlement->settled );
		self::assertSame( 77, $result->settlement->settlementId );

		self::assertNotNull( $result->vault );
		self::assertSame( 'CARD', $result->vault->type );
		self::assertSame( 'VISA', $result->vault->accountType );
		self::assertSame( '4242', $result->vault->lastFour );

		self::assertNotNull( $result->billing );
		self::assertSame( 'Pat', $result->billing->firstName );
		self::assertSame( 'Lee', $result->billing->lastName );
		self::assertSame( 'pat@example.com', $result->billing->email );
		self::assertSame( '', $result->billing->middleName );
		self::assertNotNull( $result->billing->address );
		self::assertSame( '203 S 4th St', $result->billing->address->address );
		self::assertSame( 'Oakland', $result->billing->address->city );
		self::assertSame( 'MD', $result->billing->address->state );
		self::assertSame( 'US', $result->billing->address->country );
		self::assertSame( '21550', $result->billing->address->zip );

		self::assertNotNull( $result->shipping );
		self::assertSame( 'Example Inc.', $result->shipping->companyName );
		self::assertNotNull( $result->shipping->address );
		self::assertSame( '21550', $result->shipping->address->zip );
	}


	public function testGetTransactionUsesDefaultsForMissingFields() : void {
		$transaction = new transaction( $this->config(), $this->mockClient( self::jsonResponse( [ 'transactionId' => '1' ] ) ) );

		$result = $transaction->getTransaction( 1 );

		self::assertSame( '1', $result->transactionId );
		self::assertSame( '', $result->status );
		self::assertNull( $result->created );
		self::assertNull( $result->response );
		self::assertNull( $result->billing );
	}


	public function testGetTransactionThrowsForMalformedJson() : void {
		$transaction = new transaction( $this->config(), $this->mockClient( new Response( 200, [], '<html>' ) ) );

		$this->expectException( payjunctionException::class );
		$this->expectExceptionMessage( 'Malformed JSON' );

		$transaction->getTransaction( 1 );
	}


	public function testGetTransactionThrowsThePayjunctionErrors() : void {
		$body        = [ 'errors' => [ [ 'message' => 'Transaction not found.', 'parameter' => 'transactionId', 'type' => 'invalid' ] ] ];
		$transaction = new transaction( $this->config(), $this->mockClient( self::jsonResponse( $body, 404 ) ) );

		try {
			$transaction->getTransaction( 99 );
			self::fail( 'Expected a payjunctionException.' );
		}
		catch( payjunctionException $e ) {
			self::assertSame( 'Transaction not found.', $e->getMessage() );
			self::assertSame( 404, $e->getCode() );
			self::assertSame( 'transactionId', $e->getErrors()[ 0 ]->parameter );
		}
	}

}
