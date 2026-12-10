<?php
namespace gcgov\payjunction\smartTerminal\responses;

/**
 * @method static requestPayment|requestPayment[] jsonDeserialize( string|\stdClass|array<mixed> $json )
 */
class requestPayment extends \andrewsauder\jsonDeserialize\jsonDeserialize {

	public string $requestPaymentId = '';

}
