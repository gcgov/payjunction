<?php
namespace gcgov\payjunction\smartTerminal\responses;

/**
 * @method static requestSignature|requestSignature[] jsonDeserialize( string|\stdClass|array<mixed> $json )
 */
class requestSignature extends \andrewsauder\jsonDeserialize\jsonDeserialize {

	public string $requestId = '';

}
