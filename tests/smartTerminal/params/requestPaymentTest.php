<?php

namespace gcgov\payjunction\tests\smartTerminal\params;

use gcgov\payjunction\smartTerminal\params\requestPayment;
use PHPUnit\Framework\TestCase;

final class requestPaymentTest extends TestCase {

	public function testEmptyParamsGiveAnEmptyArray() : void {
		$params = new requestPayment();

		self::assertSame( [], $params->toArray() );
		self::assertSame( [], $params->jsonSerialize() );
		self::assertSame( '[]', json_encode( $params ) );
	}


	public function testLeavesOutNullValuesAndKeepsFalseAndZero() : void {
		$params                      = new requestPayment();
		$params->action              = 'CHARGE';
		$params->amountShipping      = 0.0;
		$params->amountSurcharge     = 1.5;
		$params->showReceiptPrompt   = false;
		$params->showSignaturePrompt = true;
		$params->invoiceNumber       = 0;
		$params->billingEmail        = '';

		self::assertSame(
			[
				'action'              => 'CHARGE',
				'amountShipping'      => 0.0,
				'amountSurcharge'     => 1.5,
				'showReceiptPrompt'   => false,
				'showSignaturePrompt' => true,
				'invoiceNumber'       => 0,
				'billingEmail'        => ''
			],
			$params->toArray()
		);
	}


	public function testCutsLongTextToThePayjunctionLimits() : void {
		$limits = [
			'purchaseOrderNumber' => 32,
			'billingIdentifier'   => 64,
			'billingEmail'        => 125,
			'shippingIdentifier'  => 64,
			'shippingEmail'       => 128,
			'note'                => 2048
		];

		$params = new requestPayment();
		foreach( $limits as $property => $limit ) {
			$params->$property = str_repeat( 'a', $limit ) . 'overflow';
		}

		$values = $params->toArray();

		foreach( $limits as $property => $limit ) {
			self::assertSame( str_repeat( 'a', $limit ), $values[ $property ], $property );
			self::assertSame( str_repeat( 'a', $limit ), $params->$property, $property );
		}
	}


	public function testKeepsTextAtThePayjunctionLimits() : void {
		$params                      = new requestPayment();
		$params->purchaseOrderNumber = str_repeat( 'p', 32 );
		$params->note                = str_repeat( 'n', 2048 );
		$params->keyed               = str_repeat( 'k', 3000 );

		$values = $params->toArray();

		self::assertSame( str_repeat( 'p', 32 ), $values[ 'purchaseOrderNumber' ] );
		self::assertSame( str_repeat( 'n', 2048 ), $values[ 'note' ] );
		self::assertSame( str_repeat( 'k', 3000 ), $values[ 'keyed' ], 'A field with no limit is not cut.' );
	}


	public function testJsonSerializeMatchesToArray() : void {
		$params            = new requestPayment();
		$params->allowTips = true;
		$params->note      = 'Note';

		self::assertSame( $params->toArray(), $params->jsonSerialize() );
		self::assertSame( '{"allowTips":true,"note":"Note"}', json_encode( $params ) );
	}

}
