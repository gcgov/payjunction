<?php
namespace gcgov\payjunction\smartTerminal\responses;

/**
 * @method static requestPrompt|requestPrompt[] jsonDeserialize( string|\stdClass|array<mixed> $json )
 */
class requestPrompt extends \andrewsauder\jsonDeserialize\jsonDeserialize {

	public string $requestId = '';

}
