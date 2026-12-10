<?php

namespace gcgov\payjunction\tests\exceptions;

use gcgov\payjunction\exceptions\configException;
use gcgov\payjunction\exceptions\connectException;
use gcgov\payjunction\exceptions\payjunctionException;
use gcgov\payjunction\responses\error;
use PHPUnit\Framework\TestCase;

final class exceptionsTest extends TestCase {

	public function testPayjunctionExceptionKeepsTheMessageCodeAndPrevious() : void {
		$previous  = new \RuntimeException( 'cause' );
		$exception = new payjunctionException( 'Failed', 402, $previous );

		self::assertSame( 'Failed', $exception->getMessage() );
		self::assertSame( 402, $exception->getCode() );
		self::assertSame( $previous, $exception->getPrevious() );
		self::assertInstanceOf( \LogicException::class, $exception );
	}


	public function testPayjunctionExceptionAcceptsAnErrorAsPrevious() : void {
		$previous  = new \TypeError( 'cause' );
		$exception = new payjunctionException( 'Failed', 0, $previous );

		self::assertSame( $previous, $exception->getPrevious() );
	}


	public function testPayjunctionExceptionDefaults() : void {
		$exception = new payjunctionException( 'Failed' );

		self::assertSame( 0, $exception->getCode() );
		self::assertNull( $exception->getPrevious() );
		self::assertSame( [], $exception->getErrors() );
	}


	public function testAddErrorAddsErrorsInOrder() : void {
		$exception = new payjunctionException( 'Failed' );
		$exception->addError( 'First', 'amountBase', 'invalid' );
		$exception->addError( 'Second', 'terminalId', 'conflict' );

		$errors = $exception->getErrors();

		self::assertCount( 2, $errors );
		self::assertSame( 'First', $errors[ 0 ]->message );
		self::assertSame( 'amountBase', $errors[ 0 ]->parameter );
		self::assertSame( 'invalid', $errors[ 0 ]->type );
		self::assertSame( 'Second', $errors[ 1 ]->message );
		self::assertSame( 'terminalId', $errors[ 1 ]->parameter );
		self::assertSame( 'conflict', $errors[ 1 ]->type );
	}


	public function testConfigAndConnectExceptionsArePayjunctionExceptions() : void {
		$previous = new \RuntimeException( 'cause' );

		foreach( [ new configException( 'Config', 400, $previous ), new connectException( 'Connect', 0, $previous ) ] as $exception ) {
			self::assertInstanceOf( payjunctionException::class, $exception );
			self::assertSame( $previous, $exception->getPrevious() );
		}

		self::assertSame( 'Config', ( new configException( 'Config', 400 ) )->getMessage() );
		self::assertSame( 400, ( new configException( 'Config', 400 ) )->getCode() );
		self::assertSame( 'Connect', ( new connectException( 'Connect' ) )->getMessage() );
	}


	public function testErrorDefaultsAndValues() : void {
		$empty = new error();
		self::assertSame( '', $empty->message );
		self::assertSame( '', $empty->parameter );
		self::assertSame( '', $empty->type );

		$error = new error( 'Message', 'parameter', 'type' );
		self::assertSame( 'Message', $error->message );
		self::assertSame( 'parameter', $error->parameter );
		self::assertSame( 'type', $error->type );
	}

}
