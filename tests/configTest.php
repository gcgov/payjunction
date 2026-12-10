<?php

namespace gcgov\payjunction\tests;

use gcgov\payjunction\config;
use PHPUnit\Framework\TestCase;

final class configTest extends TestCase {

	public function testDefaults() : void {
		$config = new config();

		self::assertSame( '', $config->getUsername() );
		self::assertSame( '', $config->getPassword() );
		self::assertSame( '', $config->getApiKey() );
		self::assertSame( '', $config->getTerminalId() );
		self::assertSame( '', $config->getMerchantId() );
		self::assertFalse( $config->isDevelopment() );
	}


	public function testConstructorSetsTheValues() : void {
		$config = new config( 'user', 'pass', 'key', 'T1', 'M1' );

		self::assertSame( 'user', $config->getUsername() );
		self::assertSame( 'pass', $config->getPassword() );
		self::assertSame( 'key', $config->getApiKey() );
		self::assertSame( 'T1', $config->getTerminalId() );
		self::assertSame( 'M1', $config->getMerchantId() );
		self::assertFalse( $config->isDevelopment() );
	}


	public function testSettersChangeTheValues() : void {
		$config = new config( 'user', 'pass', 'key', 'T1', 'M1' );

		$config->setUsername( 'user2' );
		$config->setPassword( 'pass2' );
		$config->setApiKey( 'key2' );
		$config->setTerminalId( 'T2' );
		$config->setMerchantId( 'M2' );
		$config->setDevelopment( true );

		self::assertSame( 'user2', $config->getUsername() );
		self::assertSame( 'pass2', $config->getPassword() );
		self::assertSame( 'key2', $config->getApiKey() );
		self::assertSame( 'T2', $config->getTerminalId() );
		self::assertSame( 'M2', $config->getMerchantId() );
		self::assertTrue( $config->isDevelopment() );

		$config->setDevelopment( false );
		self::assertFalse( $config->isDevelopment() );
	}

}
