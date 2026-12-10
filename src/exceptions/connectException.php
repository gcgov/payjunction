<?php

namespace gcgov\payjunction\exceptions;


class connectException
	extends
	payjunctionException {

	public function __construct( string $message, int $code = 0, ?\Throwable $previous = null ) {
		parent::__construct( $message, $code, $previous );
	}

}
