# PayJunction PHP SDK
[![CI](https://github.com/gcgov/payjunction/actions/workflows/ci.yml/badge.svg)](https://github.com/gcgov/payjunction/actions/workflows/ci.yml)

See https://developer.payjunction.com/ for full PayJunction API documentation. This package is not affiliated with or supported by PayJunction.

## Requirements
* PHP 8.3 or later
* Guzzle 7.9 or later, or Guzzle 8

## SmartTerminals
```php
$config = new \gcgov\payjunction\config( 'username', 'password', 'apiKey', 'terminalId', 'merchantId' );
$smartTerminalApi = new \gcgov\payjunction\smartTerminal( $config );

//Methods available for interacting with Smart Terminal
$smartTerminalApi->reset();
$smartTerminalApi->status( 'request-id-from-response');
$smartTerminalApi->requestPayment( 100.25 );
$smartTerminalApi->requestSignature( 'Terms and conditions to display on screen');
$smartTerminalApi->signatureImage( 'signature-id-from-response');
```


## Transactions
### Get One
```php
$config = new \gcgov\payjunction\config( 'username', 'password', 'apiKey', 'terminalId', 'merchantId' );
$transactionApi = new \gcgov\payjunction\transaction( $config );

//Get one transaction by its id
$transactionApi->getTransaction( $transactionId );
```


## Errors
Each method throws one of these exceptions:

* `\gcgov\payjunction\exceptions\connectException` when the SDK cannot reach PayJunction, for example on a connection failure or a timeout.
* `\gcgov\payjunction\exceptions\payjunctionException` when PayJunction returns an error. `getErrors()` returns the errors from the PayJunction response.
* `\gcgov\payjunction\exceptions\configException` when the config is missing a value that the module needs.

`connectException` and `configException` extend `payjunctionException`.

## Custom HTTP client
By default, each module makes a Guzzle client with a 5 second timeout. To set your own Guzzle options, pass your own client as the second argument:

```php
$client = new \GuzzleHttp\Client( [ 'timeout' => 30 ] );
$smartTerminalApi = new \gcgov\payjunction\smartTerminal( $config, $client );
```

The SDK adds the PayJunction authentication and the application key to every request.

## Development
Install the dependencies:

```bash
composer install
```

Run all the checks: the coding standard, the static analysis, and the tests.

```bash
composer check
```

Run each check on its own:

| Command | Tool |
| --- | --- |
| `composer test` | PHPUnit |
| `composer analyse` | PHPStan at level `max` |
| `composer cs-check` | PHP CS Fixer, report only |
| `composer cs-fix` | PHP CS Fixer, fix the files |

GitHub Actions runs the tests on PHP 8.3 to 8.5 with Guzzle 7 and Guzzle 8. It also runs PHPStan and PHP CS Fixer on every push and pull request.
