# Examples

The repository has three example extensions. Each one is a package in `pkg/`, with tests that run on all supported PHP versions.

| Example | Shows |
| --- | --- |
| [`pkg/hello`](../pkg/hello) | Functions, an optional parameter, errors for wrong arguments |
| [`pkg/money`](../pkg/money) | A readonly class, a static method, operators, comparison, an exception class |
| [`pkg/search`](../pkg/search) | A practical extension: a full-text index that stays in Blood memory |

Build an example, then load it:

```bash
sh pkg/php/build.sh search
php -d extension="$PWD/out/search.so" -a
```

`pkg/types` is not an example. It has functions and classes only for the tests.

## hello

```php
echo blood_hello();                   // Hello, world!
echo blood_levenshtein('żółw', 'lew'); // 3
blood_count_byte('banana', 300);      // ValueError
```

`blood_levenshtein` counts characters and not bytes. For the first steps, see [Your first extension](first-extension.md).

## money

```php
use Example\Money;

$price = Money::parse('12.50 EUR');
echo $price * 3 - new Money(50, 'EUR');  // 37.00 EUR
echo implode(', ', $price->split(3));    // 4.17 EUR, 4.17 EUR, 4.16 EUR
var_dump($price > Money::parse('9.99 EUR')); // true
$price + Money::parse('1.00 USD');       // Example\CurrencyMismatch
```

- PHP code cannot define operators. An extension can. See [Operators](operators.md).
- The amount and the currency are PHP properties. So `clone`, `serialize`, `json_encode` and `var_dump` work without more code. As for other PHP classes, `unserialize` does not call the constructor and its checks.
- A result that does not fit in an int throws `OverflowException`.

## search

```php
$index = new Example\SearchIndex;
$index->add('a', 'A fast goat.');
$index->add('b', 'The goat and the cow live on a farm.');
foreach ($index->search('goat farm', limit: 5) as $row) {
    printf("%s %.2f\n", $row['id'], $row['score']); // first b, then a
}
```

- The index is a Blood struct with maps, in a [Blood value](native-data.md) of the object. PHP does not copy it for a call.
- The order comes from the BM25 formula, which many search engines use.
- The search ignores the case of the letters A to Z. For other letters, such as `Ż`, the case is important.
- `clone` copies the index. The index stays only for one request, because PHP frees all objects at the end of a request.

## The structure of an example

`pkg/money` and `pkg/search` have two files with code:

1. One file describes the extension and converts the values of PHP.
2. The other file has the logic. It does not use PHP, so `blood test` can test it alone.

Use the same structure for your extension.
