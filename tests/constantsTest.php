<?php

namespace gcgov\payjunction\tests;

use gcgov\payjunction\constants;
use PHPUnit\Framework\TestCase;

final class constantsTest extends TestCase {

	public function testTerminalStatusValues() : void {
		self::assertSame( 'COMPLETE', constants::TERMINAL_STATUS_COMPLETE );
		self::assertSame( 'CANCELLED', constants::TERMINAL_STATUS_CANCELLED );
		self::assertSame( 'CONNECTING', constants::TERMINAL_STATUS_CONNECTING );
		self::assertSame( 'NO_CONNECTION', constants::TERMINAL_STATUS_NO_CONNECTION );
		self::assertSame( 'IN_PROGRESS', constants::TERMINAL_STATUS_IN_PROGRESS );
		self::assertSame( 'BUSY', constants::TERMINAL_STATUS_BUSY );
	}

}
