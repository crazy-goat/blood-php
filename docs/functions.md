# Functions

`m.function(name, parameters, result, run)` adds a PHP function. `run` is a Blood function that gets `php.Args` and gives a `php.Value`.

## Types

| PHP type | Parameter | Optional parameter | Read the argument | Result type | Result value |
| --- | --- | --- | --- | --- | --- |
| `int` | `php.int("n")` | `php.int_or("n", 1)` | `args.int(0)` | `.Int` | `.Int(5)` |
| `float` | `php.float("x")` | `php.float_or("x", 1.5)` | `args.float(0)` | `.Float` | `.Float(0.5)` |
| `bool` | `php.bool("b")` | `php.bool_or("b", true)` | `args.bool(0)` | `.Bool` | `.Bool(true)` |
| `string` | `php.string("s")` | `php.string_or("s", "x")` | `args.bytes(0)` | `.Str` | `.Str(bytes)` |
| `array` | `php.array("a")` | `php.array_or_empty("a")` | `args.array(0)` | `.Array` | `.Array(array)` |
| `void` | | | | `.Void` | `.Null` |

Arguments have numbers from 0.

PHP converts arguments with its usual rules. For example, `"12"` becomes `12` for an `int` parameter. With `declare(strict_types=1)`, PHP throws `TypeError`.

## Strings are bytes

A PHP string can hold any bytes, so Blood gets bytes and not text. To get text, use `std.text.from_utf8_lossy(args.bytes(0))`.

## Null

- `php.int("n").nullable()` also accepts `null`.
- `php.int("n").or_null()` is optional and has the default value `null`.
- Use `args.is_null(0)` before you read an argument that can be `null`.
- The result types `.MaybeInt`, `.MaybeFloat`, `.MaybeBool`, `.MaybeStr` and `.MaybeArray` also accept `.Null`.

## Optional parameters

Put optional parameters after the required ones. Your function always gets all arguments, because the package adds the default values. Named arguments also work.
