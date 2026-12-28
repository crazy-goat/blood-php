# Functions

`m.function(signature, run)` adds a PHP function. `run` is a Blood function that gets `php.Args` and gives a `php.Value`.

## Signatures

A signature has the syntax of PHP:

```text
repeat(string text, int times = 2): string
```

- Leave out the `$` before a name. In a Blood string, `$` has a special meaning. If you want to write it, write `$$text`.
- The result type is necessary. For a function without a result, write `: void`.
- The name of a function can have a namespace: `"Demo\\repeat(string text): string"`.
- Put optional parameters after the required ones.

If a signature is wrong, PHP does not start. It shows the signature and the problem:

```text
Fatal error: The extension did not start: "demo_repeat(strin text): string": the package does not know the type strin here
```

## Types

| PHP type | Read the argument | Result value | Default values |
| --- | --- | --- | --- |
| `int` | `args.int(0)` | `.Int(5)` | `5`, `-1`, `PHP_INT_MAX`, `PHP_INT_MIN` |
| `float` | `args.float(0)` | `.Float(0.5)` | `1.5`, `2`, `1e-3`, `INF`, `-INF`, `NAN` |
| `bool` | `args.bool(0)` | `.Bool(true)` | `true`, `false` |
| `string` | `args.bytes(0)` | `.Str(bytes)` | `'text'`, `"line\n"` |
| `array` | `args.array(0)` | `.Array(array)` | `[]` |
| `void` | | `.Null` | |

Arguments have numbers from 0. Write a number as a decimal number. Constants of your module and expressions cannot be default values.

PHP converts arguments with its usual rules. For example, `"12"` becomes `12` for an `int` parameter. With `declare(strict_types=1)`, PHP throws `TypeError`.

## Strings are bytes

A PHP string can hold any bytes, so Blood gets bytes and not text. To get text, use `std.text.from_utf8_lossy(args.bytes(0))`.

## Null

- `?int n` also accepts `null`. `?int n = null` is also optional.
- Use `args.is_null(0)` before you read an argument that can be `null`.
- A function with the result type `?int` can also give `.Null`.

## Optional parameters

Your function always gets all arguments, because the package adds the default values. Named arguments also work.
