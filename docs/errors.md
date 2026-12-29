# Errors

| Blood | PHP |
| --- | --- |
| `.BadArg { arg: 0u32, message: "must not be empty" }` | `ValueError`, with the names of the function and the argument |
| `.Error("The file is not valid")` | `Error` with your message |
| A trap | `Error` with the function, the cause and the place in the source |

Use `.BadArg` and `.Error` for problems that you expect. For other exception classes, see [Exceptions](exceptions.md). For a warning that does not stop the function, see [Warnings](calls.md#warnings-notices-and-deprecations).

## Traps

Blood stops a function with a trap if the code has a defect. Examples are a failed `assert`, an integer overflow, and an index outside a list.

The message of the PHP `Error` shows the PHP function, the cause, the Blood function, the file and the line:

```text
demo_sum(): Blood trap: integer_overflow in demo:demo.sum at pkg/demo/demo.blood:12
```

If the place is in `php.blood`, your code used the package in a wrong way. The cause shows the problem:

- `assertion_failed`: your code read a value with the wrong type. For example, it used `args.int(0)` for a string.
- `bounds_check`: the argument does not exist. For example, your code used `args.int(5)` in a function with one parameter.

A trap in a function or a method does not stop PHP. PHP gets an `Error` that it can catch, and then continues. But the memory of that call stays in use until the process ends. In the tests, one trap costs about 0.5 KB.

For PHP-FPM, set `pm.max_requests`, so that PHP-FPM starts new workers from time to time.

## Errors at the start

If a signature or a constant is wrong, PHP cannot load the extension. PHP shows the cause and stops:

```text
Fatal error: The extension did not start: class Broken: "n()": the result type is missing
```

PHP also stops if `describe` traps. The message then shows the place of the trap.

## Wrong values from the extension

The package compares the values from your code with the types that you declared. If they are different, PHP gets an `Error`:

| Defect | Message |
| --- | --- |
| The function returns a value of a different type | `types_wrong_result(): The extension returned a value of a wrong type` |
| The method sets a property to a value of a different type | `BloodBag::break_type(): The extension set property $open to a value of a wrong type` |
| A property contains an array with too many levels | `BloodBag::put(): Property $items must not contain more than 256 levels of arrays` |
